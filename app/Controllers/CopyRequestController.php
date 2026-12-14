<?php

namespace App\Controllers;

use App\Models\CopyRequestFileModel;
use App\Models\CopyRequestModel;
use App\Models\FolderFileModel;
use App\Models\FolderModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Digital copies: a requester asks once for copies of some of a folder's
 * scanned files; once a reviewer approves, the requester can download
 * them. Nothing is lent out, so there are no due dates or returns. What
 * is tracked is who asked, who approved, and every download.
 *
 * Uses the borrow permissions: request_borrow to request and download,
 * approve_borrow_requests to review.
 */
class CopyRequestController extends BaseController
{
    private CopyRequestModel $requests;
    private CopyRequestFileModel $requestFiles;

    public function __construct()
    {
        $this->requests = model(CopyRequestModel::class);
        $this->requestFiles = model(CopyRequestFileModel::class);
    }

    public function index()
    {
        $isReviewer = can('approve_borrow_requests');
        $status = (string) $this->request->getGet('status');
        if (!in_array($status, CopyRequestModel::STATUSES, true)) {
            $status = '';
        }

        $scope = $isReviewer ? [] : ['requested_by' => $this->userId()];

        $counts = array_fill_keys(CopyRequestModel::STATUSES, 0);
        $countQuery = $this->requests->select('status, COUNT(*) AS n')->groupBy('status');
        if (!$isReviewer) {
            $countQuery->where('requested_by', $this->userId());
        }
        foreach ($countQuery->findAll() as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }

        return view('copies/index', [
            'title'      => 'Digital Copies',
            'requests'   => $this->requests->listWithDetails($scope + ['status' => $status]),
            'status'     => $status,
            'counts'     => $counts,
            'isReviewer' => $isReviewer,
        ]);
    }

    public function create()
    {
        $folderId = (int) $this->request->getGet('folder_id');
        [$folder, $files] = $this->requestableFolder($folderId);
        if (!$folder) {
            return redirect()->to(url_to('catalog.index'))
                ->with('error', 'Choose a record with scanned files from the catalog to request a digital copy.');
        }

        if ($pending = $this->pendingFor($folderId)) {
            return redirect()->to(url_to('copies.show', $pending['request_id']))
                ->with('error', 'You already have a pending copy request for this record.');
        }

        return view('copies/create', [
            'title'  => 'Request Digital Copy',
            'folder' => $folder,
            'files'  => $files,
        ]);
    }

    public function store()
    {
        $folderId = (int) $this->request->getPost('folder_id');
        [$folder, $files] = $this->requestableFolder($folderId);
        if (!$folder) {
            return redirect()->to(url_to('catalog.index'))
                ->with('error', 'This record is not available for digital copies.');
        }

        $rules = [
            'purpose' => [
                'rules'  => 'required|min_length[3]|max_length[1000]',
                'errors' => [
                    'required'   => 'Please state the purpose of your request.',
                    'min_length' => 'Please describe the purpose in a few words.',
                    'max_length' => 'The purpose must be at most 1000 characters.',
                ],
            ],
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Only files that belong to this folder and still exist count.
        $wanted = array_map('intval', (array) $this->request->getPost('file_ids'));
        $chosen = array_values(array_filter($files, static fn ($f) => in_array((int) $f['file_id'], $wanted, true)));
        if (empty($chosen)) {
            return redirect()->back()->withInput()->with('errors', ['file_ids' => 'Select at least one file.']);
        }

        if ($pending = $this->pendingFor($folderId)) {
            return redirect()->to(url_to('copies.show', $pending['request_id']))
                ->with('error', 'You already have a pending copy request for this record.');
        }

        $db = db_connect();
        $db->transStart();

        $this->requests->insert([
            'folder_id'    => $folderId,
            'requested_by' => $this->userId(),
            'purpose'      => trim((string) $this->request->getPost('purpose')),
            'status'       => 'Pending',
        ]);
        $requestId = (int) $this->requests->getInsertID();

        foreach ($chosen as $f) {
            $this->requestFiles->insert([
                'request_id' => $requestId,
                'file_id'    => (int) $f['file_id'],
                'file_name'  => $f['file_name'],
            ]);
        }

        model('AuditlogModel')->log('copy_request_created', 'copy_request', $requestId, null, [
            'folder_id' => $folderId,
            'file_ids'  => array_map(static fn ($f) => (int) $f['file_id'], $chosen),
        ]);

        $db->transComplete();

        if (!$db->transStatus()) {
            log_message('error', 'Failed to create copy request for folder ' . $folderId . ' [User: ' . $this->userId() . ']');
            return redirect()->back()->withInput()->with('error', 'Your request could not be saved. Please try again.');
        }

        return redirect()->to(url_to('copies.show', $requestId))
            ->with('success', 'Request submitted. You can download the files here once it is approved.');
    }

    public function show(int $requestId)
    {
        $request = $this->requests->findWithDetails($requestId);
        if (!$request) {
            throw PageNotFoundException::forPageNotFound();
        }

        $isOwner = (int) $request['requested_by'] === $this->userId();
        $isReviewer = can('approve_borrow_requests');
        if (!$isOwner && !$isReviewer) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('copies/show', [
            'title'       => 'Digital Copy Request #' . $requestId,
            'request'     => $request,
            'files'       => $this->requestFiles->forRequest($requestId, (int) $request['folder_id']),
            'isOwner'     => $isOwner,
            'canDownload' => $isOwner && $request['status'] === 'Approved',
            'canReview'   => $isReviewer && $request['status'] === 'Pending',
        ]);
    }

    public function approve(int $requestId)
    {
        return $this->review($requestId, 'Approved');
    }

    public function decline(int $requestId)
    {
        return $this->review($requestId, 'Declined');
    }

    private function review(int $requestId, string $status)
    {
        $request = $this->requests->find($requestId);
        if (!$request) {
            throw PageNotFoundException::forPageNotFound();
        }

        $remarks = trim((string) $this->request->getPost('remarks'));
        if ($status === 'Declined' && $remarks === '') {
            return redirect()->back()->with('error', 'Please give a reason for declining.');
        }
        if (mb_strlen($remarks) > 1000) {
            return redirect()->back()->with('error', 'Remarks must be at most 1000 characters.');
        }

        if (!$this->requests->review($requestId, $status, $this->userId(), $remarks !== '' ? $remarks : null)) {
            return redirect()->back()->with('error', 'This request has already been reviewed.');
        }

        model('AuditlogModel')->log(
            $status === 'Approved' ? 'copy_request_approved' : 'copy_request_declined',
            'copy_request',
            $requestId,
            ['status' => 'Pending'],
            ['status' => $status, 'remarks' => $remarks !== '' ? $remarks : null]
        );

        return redirect()->to(url_to('copies.show', $requestId))
            ->with('success', $status === 'Approved' ? 'Request approved. The requester can now download the files.' : 'Request declined.');
    }

    /**
     * Sends one approved file to its requester and logs the download.
     */
    public function download(int $requestId, int $fileId)
    {
        $request = $this->requests->find($requestId);
        if (!$request || (int) $request['requested_by'] !== $this->userId() || $request['status'] !== 'Approved') {
            throw PageNotFoundException::forPageNotFound();
        }

        $row = $this->requestFiles->where('request_id', $requestId)->where('file_id', $fileId)->first();
        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $file = null;
        foreach (model(FolderFileModel::class)->getViewableByFolder((int) $request['folder_id']) as $f) {
            if ((int) $f['file_id'] === $fileId) {
                $file = $f;
                break;
            }
        }
        if (!$file) {
            return redirect()->to(url_to('copies.show', $requestId))
                ->with('error', '"' . esc($row['file_name']) . '" is no longer available. It may have been disposed of.');
        }

        $fullPath = WRITEPATH . $file['file_path'];
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            log_message('error', 'Digital copy: file missing on disk: ' . $fullPath);
            return redirect()->to(url_to('copies.show', $requestId))
                ->with('error', '"' . esc($file['file_name']) . '" is missing from storage. Please let the records office know.');
        }

        // Build the response first so a failure here isn't logged as a download.
        $response = $this->response->download($fullPath, null, true)->setFileName($file['file_name']);

        $this->requestFiles->recordDownload((int) $row['id']);
        model('AuditlogModel')->log('digital_copy_downloaded', 'folder_file', $fileId, null, [
            'request_id' => $requestId,
            'folder_id'  => (int) $request['folder_id'],
            'file_name'  => $file['file_name'],
        ]);

        return $response;
    }

    /**
     * The folder and its downloadable files, or [null, []] when copies of
     * it can't be requested (not found, wrong status, or no files).
     *
     * @return array{0: ?array, 1: array}
     */
    private function requestableFolder(int $folderId): array
    {
        $folder = $folderId > 0 ? model(FolderModel::class)->find($folderId) : null;
        if (!$folder || !in_array($folder['status'], CopyRequestModel::FOLDER_STATUSES, true)) {
            return [null, []];
        }

        $files = model(FolderFileModel::class)->getViewableByFolder($folderId);

        return empty($files) ? [null, []] : [$folder, $files];
    }

    private function pendingFor(int $folderId): ?array
    {
        return $this->requests
            ->where('requested_by', $this->userId())
            ->where('folder_id', $folderId)
            ->where('status', 'Pending')
            ->first();
    }

    private function userId(): int
    {
        return (int) auth_user()['user_id'];
    }
}
