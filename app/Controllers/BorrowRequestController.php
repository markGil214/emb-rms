<?php

namespace App\Controllers;

use App\Models\BorrowTransactionModel;
use App\Models\FolderModel;
use App\Models\UserModel;
use CodeIgniter\I18n\Time;

class BorrowRequestController extends BaseController
{
    protected $borrowModel;
    protected $folderModel;
    protected $userModel;

    public function __construct()
    {
        $this->borrowModel = new BorrowTransactionModel();
        $this->folderModel = new FolderModel();
        $this->userModel = new UserModel();
    }

    /**
     * List all borrow requests
     */
    public function index()
    {
        $userId = auth_user()['user_id'];

        // Permission-based filtering: Users with approve_borrow_requests see everything
        // Users with only view_borrow see only their records
        if (!can('approve_borrow_requests')) {
            $borrows = $this->borrowModel->getUserBorrows($userId);
        } else {
            $borrows = $this->borrowModel->getAllByLatestActivity();
        }

        // Calculate dynamic status for each borrow
        foreach ($borrows as &$borrow) {
            $borrow['status'] = $this->borrowModel->calculateStatus($borrow);
        }

        // Build folder lookup for readable folder display in list view
        $folderMap = [];
        $folderIds = array_values(array_unique(array_filter(array_column($borrows, 'folder_id'))));
        if (!empty($folderIds)) {
            $folders = $this->folderModel->whereIn('folder_id', $folderIds)->findAll();
            foreach ($folders as $folder) {
                $folderMap[$folder['folder_id']] = [
                    'file_code' => $folder['file_code'] ?? '',
                    'company_name' => $folder['company_name'] ?? '',
                ];
            }
        }

        return view('borrow/index', [
            'title' => 'Borrow Management',
            'borrows' => $borrows,
            'folderMap' => $folderMap,
            'totalPending' => count(array_filter($borrows, function($b) { return $b['status'] === 'Pending'; })),
            'totalBorrowed' => count(array_filter($borrows, function($b) { return $b['status'] === 'Borrowed'; })),
            'totalOverdue' => count(array_filter($borrows, function($b) { return $this->borrowModel->isOverdue($b); })),
        ]);
    }

    /**
     * Show create form
     */
    public function create()
    {
        // Check permission
        if (!can('request_borrow')) {
            return redirect()->to('/dashboard')->with('error', 'You do not have permission to request borrows');
        }

        $folders = $this->folderModel
            ->select('folder_id, file_code, company_name, status')
            ->whereNotIn('status', ['Archived', 'Declined'])
            ->orderBy('status', 'ASC')
            ->orderBy('company_name', 'ASC')
            ->findAll();

        // The picker needs to know which folders have files, since digital
        // access is only possible for folders with scanned files attached.
        $fileCounts = $this->viewableFileCounts(array_column($folders, 'folder_id'));
        foreach ($folders as &$f) {
            $f['file_count'] = $fileCounts[(int) $f['folder_id']] ?? 0;
            $f['digital_ok'] = $f['file_count'] > 0 && in_array($f['status'], self::DIGITAL_FOLDER_STATUSES, true);
        }
        unset($f);

        // Optional pre-selection, e.g. from the catalog's request buttons.
        $accessType = $this->request->getGet('access_type') === 'digital' ? 'digital' : 'physical';
        $preselect = null;
        $preselectId = (int) $this->request->getGet('folder_id');
        foreach ($folders as $f) {
            if ((int) $f['folder_id'] === $preselectId) {
                $preselect = $f;
            }
        }

        return view('borrow/create', [
            'title' => 'Request Borrow',
            'folders' => $folders,
            'borrower' => $this->borrowerDefaults(),
            'accessType' => old('access_type') ?? $accessType,
            'preselect' => $preselect,
        ]);
    }

    /**
     * Folder statuses for which digital access can be requested: the
     * record exists and is in use, even if the physical folder is out.
     */
    public const DIGITAL_FOLDER_STATUSES = ['Available', 'Borrowed', 'Pending Update'];

    private function viewableFileCounts(array $folderIds): array
    {
        return model(\App\Models\FolderFileModel::class)->countViewableByFolders($folderIds);
    }

    /**
     * Borrower details pre-filled from the logged-in account.
     *
     * Employees can only request for themselves, so their name is locked,
     * and so is their email when the account has a valid one (HRIS imports
     * may not, in which case they type it in).
     *
     * @return array{name: string, email: string, lockName: bool, lockEmail: bool}
     */
    private function borrowerDefaults(): array
    {
        $userId = (int) auth_user()['user_id'];
        $user = model(\App\Models\UserModel::class)
            ->select('username, first_name, last_name, email')
            ->find($userId) ?? [];

        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($name === '') {
            $name = (string) ($user['username'] ?? '');
        }
        $email = trim((string) ($user['email'] ?? ''));
        $validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

        $isEmployee = service('permissionService')->getUserRole($userId) === 'employee';

        return [
            'name'      => $name,
            'email'     => $validEmail ? $email : '',
            'lockName'  => $isEmployee && $name !== '',
            'lockEmail' => $isEmployee && $validEmail,
        ];
    }

    /**
     * Store new borrow request
     */
    public function store()
    {
        if (!can('request_borrow')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        // Employees always borrow as themselves: ignore whatever was posted
        // for the locked borrower fields and use their own account details.
        $borrower = $this->borrowerDefaults();
        if ($borrower['lockName'] || $borrower['lockEmail']) {
            $post = $this->request->getPost();
            if ($borrower['lockName']) {
                $post['borrower_name'] = $borrower['name'];
            }
            if ($borrower['lockEmail']) {
                $post['borrower_email'] = $borrower['email'];
            }
            // Validation reads the combined request data (getVar), not just
            // POST, so both must carry the overridden values.
            $this->request->setGlobal('post', $post);
            $this->request->setGlobal('request', array_merge((array) $this->request->getGet(), $post));
        }

        if (!$this->validate($this->borrowModel->validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // ✅ SECURITY: Validate folder exists and is available (prevent double borrowing)
        $folder = $this->folderModel->find($this->request->getPost('folder_id'));
        if (!$folder) {
            return redirect()->back()->withInput()->with('errors', [
                'folder_id' => 'Folder not found',
            ]);
        }
        $accessType = $this->request->getPost('access_type') === 'digital' ? 'digital' : 'physical';
        $userId = (int) auth_user()['user_id'];

        if ($accessType === 'physical' && $folder['status'] !== 'Available') {
            return redirect()->back()->withInput()->with('errors', [
                'folder_id' => 'This folder is not available for borrowing. You can request digital access instead if it has scanned files.',
            ]);
        }

        if ($accessType === 'digital') {
            if (!in_array($folder['status'], self::DIGITAL_FOLDER_STATUSES, true)) {
                return redirect()->back()->withInput()->with('errors', [
                    'folder_id' => "Digital access isn't available for folders with status '{$folder['status']}'.",
                ]);
            }
            if (($this->viewableFileCounts([$folder['folder_id']])[(int) $folder['folder_id']] ?? 0) === 0) {
                return redirect()->back()->withInput()->with('errors', [
                    'folder_id' => 'This folder has no scanned files, so only the physical folder can be requested.',
                ]);
            }
            $active = $this->borrowModel->findActiveDigitalAccess($userId, (int) $folder['folder_id']);
            if ($active) {
                return redirect()->to('/borrows/' . $active['transaction_id'])
                    ->with('success', 'You already have digital access to this folder until ' . date('M d, Y', strtotime($active['expected_return_date'])) . '.');
            }
        }

        // One pending request per user, folder and access type.
        $pending = $this->borrowModel->where('created_by', $userId)
            ->where('folder_id', $folder['folder_id'])
            ->where('access_type', $accessType)
            ->where('status', 'Pending')
            ->first();
        if ($pending) {
            return redirect()->to('/borrows/' . $pending['transaction_id'])
                ->with('error', 'You already have a pending ' . $accessType . ' request for this folder.');
        }

        $notes = $this->request->getPost('notes');
        $data = [
            'folder_id' => $this->request->getPost('folder_id'),
            'access_type' => $accessType,
            'borrower_name' => $this->request->getPost('borrower_name'),
            'borrower_email' => $this->request->getPost('borrower_email'),
            'purpose' => $notes ?: 'General request',
            'expected_return_date' => $this->request->getPost('expected_return_date'),
            'status' => 'Pending',  // ✅ Status is Pending, not Borrowed
            'notes' => $notes ?: null,
            'created_by' => auth_user()['user_id'],
        ];

        try {
            // ✅ Model-level validation happens in beforeInsert hook
            if (!$this->borrowModel->save($data)) {
                log_message('error', "Failed to save borrow request: " . json_encode($this->borrowModel->errors) . " [User: " . auth_user()['user_id'] . "]");
                return redirect()->back()->withInput()->with('errors',
                    $this->borrowModel->errors() ?: ['general' => 'Failed to create borrow request']
                );
            }

            // Log to audit
            log_message('info', "User " . auth_user()['user_id'] . " created borrow request for folder " . $data['folder_id']);

            return redirect()->to('/borrows')->with('success', 'Borrow request created successfully');
        } catch (\InvalidArgumentException $e) {
            // Model validation failed through beforeInsert hook
            log_message('error', "Borrow request validation failed: " . $e->getMessage() . " [User: " . auth_user()['user_id'] . "]");
            return redirect()->back()->withInput()->with('errors', [
                'general' => 'Validation failed. Please review the provided values.',
            ]);
        }
    }

    /**
     * Show borrow details
     */
    public function show(int $transactionId)
    {
        $borrow = $this->borrowModel->find($transactionId);

        if (!$borrow) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Checked on the stored status, before it is replaced for display.
        $digitalActive = $this->borrowModel->hasActiveDigitalAccess($borrow);

        // Calculate dynamic status
        $borrow['status'] = $this->borrowModel->calculateStatus($borrow);

        // IDOR Check: Permission-based access control
        // Users can view own records OR if authorized to view all
        $userId = auth_user()['user_id'];
        $isOwner = (int) $borrow['created_by'] === (int) $userId;
        if (!$isOwner && !can('approve_borrow_requests')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $folder = $this->folderModel->find($borrow['folder_id']);

        // Only the requester opens files through digital access; staff
        // already reach files through Document Records.
        $files = [];
        if (BorrowTransactionModel::isDigital($borrow)) {
            $files = model(\App\Models\FolderFileModel::class)->getViewableByFolder((int) $borrow['folder_id']);
        }

        return view('borrow/show', [
            'title' => 'Borrow Details',
            'borrow' => $borrow,
            'folder' => $folder,
            'files' => $files,
            'canOpenFiles' => $digitalActive && $isOwner,
        ]);
    }

    /**
     * Watermarked, view-only page for one file under active digital access.
     */
    public function viewFile(int $transactionId, int $fileId)
    {
        [$borrow, $file] = $this->authorizeDigitalFile($transactionId, $fileId);

        if (!is_file(WRITEPATH . $file['file_path'])) {
            log_message('error', 'Digital access: file missing on disk: ' . WRITEPATH . $file['file_path']);
            return redirect()->to('/borrows/' . $transactionId)
                ->with('error', "\"{$file['file_name']}\" is missing from storage. Please let the records office know.");
        }

        $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
        $kind = $ext === 'pdf' ? 'pdf' : (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'image' : 'other');

        model('AuditlogModel')->log(
            'digital_file_viewed',
            'folder_file',
            (int) $file['file_id'],
            null,
            ['transaction_id' => (int) $borrow['transaction_id'], 'folder_id' => (int) $borrow['folder_id'], 'file_name' => $file['file_name']]
        );

        $user = auth_user();
        $viewer = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['username'] ?? '');

        return view('borrow/viewer', [
            'title' => $file['file_name'],
            'borrow' => $borrow,
            'file' => $file,
            'folder' => $this->folderModel->find($borrow['folder_id']),
            'kind' => $kind,
            'streamUrl' => site_url("borrows/{$transactionId}/files/{$fileId}/stream"),
            'watermark' => $viewer . ' · ' . date('M d, Y H:i') . ' · Request #' . $borrow['transaction_id'],
        ]);
    }

    /**
     * Raw bytes for the viewer. Same checks as the viewer page.
     */
    public function streamFile(int $transactionId, int $fileId)
    {
        [, $file] = $this->authorizeDigitalFile($transactionId, $fileId);

        $fullPath = WRITEPATH . $file['file_path'];
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            log_message('error', 'Digital access: file missing on disk: ' . $fullPath);
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', mime_content_type($fullPath) ?: 'application/octet-stream')
            // inline + no filename hint: meant for the viewer, not for saving.
            ->setHeader('Content-Disposition', 'inline')
            ->setHeader('Content-Length', (string) filesize($fullPath))
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($fullPath));
    }

    /**
     * The transaction must be the current user's own, digital, approved,
     * not ended or expired, and the file must belong to its folder and
     * not be disposed. Anything else is a 404, so nothing leaks.
     *
     * @return array{0: array, 1: array}
     */
    private function authorizeDigitalFile(int $transactionId, int $fileId): array
    {
        $borrow = $this->borrowModel->find($transactionId);
        if (
            !$borrow
            || (int) $borrow['created_by'] !== (int) auth_user()['user_id']
            || !$this->borrowModel->hasActiveDigitalAccess($borrow)
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        foreach (model(\App\Models\FolderFileModel::class)->getViewableByFolder((int) $borrow['folder_id']) as $file) {
            if ((int) $file['file_id'] === $fileId) {
                return [$borrow, $file];
            }
        }

        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    /**
     * ✅ APPROVE BORROW REQUEST AND RELEASE ITEM
     * 
     * Delegates to BorrowService for atomic operation
     * Controller is now thin (HTTP concerns only)
     */
    public function approve(int $transactionId)
    {
        if (!can('approve_borrow_requests')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        $adminId = auth_user()['user_id'];
        $borrowService = new \App\Libraries\BorrowService();

        try {
            // ✅ Service handles: validation, atomicity, logging, error handling
            $borrowService->approve($transactionId, $adminId);

            return redirect()->to('/borrows')->with('success', 'Borrow request approved');

        } catch (\DomainException $e) {
            // ✅ Business rule violated (already logged by service)
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // ✅ Unexpected error (already logged by service)
            return redirect()->back()->with('error', 'An unexpected error occurred. Please contact support.');
        }
    }

    /**
     * ✅ RETURN BORROWED ITEM
     * 
     * Delegates to BorrowService for atomic operation
     * Controller is now thin (HTTP concerns only)
     */
    public function return(int $transactionId)
    {
        if (!can('approve_borrow_requests')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        $userId = auth_user()['user_id'];
        $userRole = service('permissionService')->getUserRole($userId);
        $borrowService = new \App\Libraries\BorrowService();

        try {
            // ✅ Service handles: security checks, validation, atomicity, logging, error handling
            $returned = $borrowService->return($transactionId, $userId, $userRole);

            return redirect()->back()->with('success', BorrowTransactionModel::isDigital($returned ?? [])
                ? 'Digital access ended'
                : 'Document returned successfully');

        } catch (\DomainException $e) {
            // ✅ Business rule violated or IDOR attempt (already logged by service)
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // ✅ Unexpected error (already logged by service)
            return redirect()->back()->with('error', 'An unexpected error occurred. Please contact support.');
        }
    }

    /**
     * Manually send overdue reminder to borrower for one transaction.
     */
    public function notify(int $transactionId)
    {
        if (!can('approve_borrow_requests')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        $notificationService = new \App\Libraries\OverdueNotificationService();
        $result = $notificationService->sendSingleBorrowerNotification($transactionId);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * ✅ DECLINE BORROW REQUEST
     * 
     * Updates status from Pending to Declined
     */
    public function decline(int $transactionId)
    {
        if (!can('approve_borrow_requests')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        $borrow = $this->borrowModel->find($transactionId);
        
        if (!$borrow) {
            return redirect()->back()->with('error', 'Borrow request not found');
        }

        if ($borrow['status'] !== 'Pending') {
            return redirect()->back()->with('error', 'Only pending requests can be declined');
        }

        try {
            // Update status to Declined
            $this->borrowModel->update($transactionId, [
                'status' => 'Declined',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            log_message('info', "User " . auth_user()['user_id'] . " declined borrow request {$transactionId}");

            return redirect()->to('/borrows')->with('success', 'Borrow request declined');

        } catch (\Throwable $e) {
            log_message('error', "Failed to decline borrow request {$transactionId}: " . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while declining the request');
        }
    }

    /**
     * List pending requests for approval
     */
    public function pending()
    {
        if (!can('approve_borrow_requests')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        // Get all pending borrows that haven't been returned yet
        $pending = $this->borrowModel->where('actual_return_date IS NULL')
                                      ->where('status', 'Pending')
                                      ->orderBy('created_at', 'DESC')
                                      ->orderBy('transaction_id', 'DESC')
                                      ->findAll();

        // Add borrower names
        foreach ($pending as &$borrow) {
        }

        return view('borrow/pending', [
            'title' => 'Pending Borrow Requests',
            'pending' => $pending,
        ]);
    }

    /**
     * List overdue items
     */
    public function overdue()
    {
        if (!can('view_pending_returns')) {
            return redirect()->back()->with('error', 'Permission denied');
        }

        // Get all borrowed items that haven't been returned yet
        $allBorrows = $this->borrowModel->where('actual_return_date IS NULL')
                                         ->findAll();

        // Filter to only overdue items (due date has passed)        
        $overdue = array_filter($allBorrows, function($borrow) {
            return $this->borrowModel->isOverdue($borrow);
        });

        // Add borrower names
        foreach ($overdue as &$borrow) {
        }

        return view('borrow/overdue', [
            'title' => 'Overdue Items',
            'overdue' => $overdue,
        ]);
    }

    /**
     * List currently borrowed items (approved and in use)
     */
    public function borrowed()
    {
        // Get all currently borrowed items (status = Borrowed, not yet returned)
        $query = $this->borrowModel->where('actual_return_date IS NULL')
                                   ->where('access_type', 'physical')
                                   ->where('status', 'Borrowed');

        // Requesters (e.g. employees) only see their own borrowed items.
        if (!can('approve_borrow_requests')) {
            $query->where('created_by', auth_user()['user_id']);
        }

        $borrowed = $query->orderBy('borrowed_at', 'DESC')
                          ->orderBy('transaction_id', 'DESC')
                          ->findAll();

        return view('borrow/borrowed', [
            'title' => 'Currently Borrowed Items',
            'borrowed' => $borrowed,
        ]);
    }
}
