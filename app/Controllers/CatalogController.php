<?php

namespace App\Controllers;

use App\Models\BorrowTransactionModel;
use App\Models\FolderFileModel;
use App\Models\FolderModel;

/**
 * Document catalog: lets requesters (e.g. employees) find a folder and
 * request it. Shows what a record is, never its contents or shelf
 * location; file contents are only reachable through approved digital
 * access.
 */
class CatalogController extends BaseController
{
    /** Folder statuses that appear in the catalog. */
    private const LISTED_STATUSES = ['Available', 'Borrowed', 'Pending Update', 'Pending Archive'];

    private const PER_PAGE = 20;

    public function index()
    {
        $filters = [
            'q'            => trim((string) $this->request->getGet('q')),
            'category'     => (int) $this->request->getGet('category'),
            'type'         => (int) $this->request->getGet('type'),
            'availability' => (string) $this->request->getGet('availability'),
            'files'        => $this->request->getGet('files') === '1',
        ];

        $folderModel = model(FolderModel::class);
        $builder = $folderModel
            ->select('folders.folder_id, folders.file_code, folders.company_name, folders.company_location, folders.status, folders.created_at, c.category_name, ft.name AS type_name')
            ->join('categories c', 'c.category_id = folders.category_id', 'left')
            ->join('folder_type ft', 'ft.id = folders.folder_type_id', 'left')
            ->whereIn('folders.status', self::LISTED_STATUSES);

        if ($filters['q'] !== '') {
            $builder->groupStart()
                ->like('folders.file_code', $filters['q'])
                ->orLike('folders.company_name', $filters['q'])
                ->orLike('folders.company_location', $filters['q'])
                ->groupEnd();
        }
        if ($filters['category'] > 0) {
            $builder->where('folders.category_id', $filters['category']);
        }
        if ($filters['type'] > 0) {
            $builder->where('folders.folder_type_id', $filters['type']);
        }
        if ($filters['availability'] === 'available') {
            $builder->where('folders.status', 'Available');
        } elseif ($filters['availability'] === 'out') {
            $builder->where('folders.status !=', 'Available');
        }
        if ($filters['files']) {
            $builder->where('EXISTS (SELECT 1 FROM folder_files ff WHERE ff.folder_id = folders.folder_id)', null, false);
        }

        $folders = $builder->orderBy('folders.company_name', 'ASC')
            ->orderBy('folders.file_code', 'ASC')
            ->paginate(self::PER_PAGE, 'catalog');

        $ids = array_map('intval', array_column($folders, 'folder_id'));
        $fileCounts = model(FolderFileModel::class)->countViewableByFolders($ids);
        $myState = $this->myRequestStates($ids);

        foreach ($folders as &$f) {
            $id = (int) $f['folder_id'];
            $f['file_count'] = $fileCounts[$id] ?? 0;
            $f['my'] = $myState[$id] ?? [];
        }
        unset($f);

        return view('catalog/index', [
            'title'      => 'Document Catalog',
            'folders'    => $folders,
            'pager'      => $folderModel->pager,
            'filters'    => $filters,
            'categories' => db_connect()->table('categories')->orderBy('category_name')->get()->getResultArray(),
            'types'      => db_connect()->table('folder_type')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function show(int $folderId)
    {
        $folder = model(FolderModel::class)
            ->select('folders.folder_id, folders.file_code, folders.company_name, folders.company_location, folders.status, folders.created_at, c.category_name, ft.name AS type_name')
            ->join('categories c', 'c.category_id = folders.category_id', 'left')
            ->join('folder_type ft', 'ft.id = folders.folder_type_id', 'left')
            ->where('folders.folder_id', $folderId)
            ->whereIn('folders.status', self::LISTED_STATUSES)
            ->first();

        if (!$folder) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Names and sizes only; contents need approved digital access.
        $files = array_map(static fn ($f) => [
            'file_id'   => (int) $f['file_id'],
            'file_name' => $f['file_name'],
            'file_size' => (int) $f['file_size'],
            'added'     => $f['created_at'],
        ], model(FolderFileModel::class)->getViewableByFolder($folderId));

        $my = $this->myRequestStates([$folderId])[$folderId] ?? [];

        return view('catalog/show', [
            'title'          => $folder['file_code'] ?: $folder['company_name'],
            'folder'         => $folder,
            'files'          => $files,
            'my'             => $my,
            'canPhysical'    => $folder['status'] === 'Available',
            'canDigital'     => !empty($files) && in_array($folder['status'], BorrowRequestController::DIGITAL_FOLDER_STATUSES, true),
        ]);
    }

    /**
     * The current user's open requests and active access per folder, so
     * the catalog can say "Pending" or "Open files" instead of "Request".
     *
     * @param int[] $folderIds
     * @return array<int, array{pending_physical?: int, pending_digital?: int, active_digital?: array}>
     */
    private function myRequestStates(array $folderIds): array
    {
        if (empty($folderIds)) {
            return [];
        }

        $borrowModel = model(BorrowTransactionModel::class);
        $rows = $borrowModel
            ->where('created_by', (int) auth_user()['user_id'])
            ->whereIn('folder_id', $folderIds)
            ->whereIn('status', ['Pending', 'Borrowed'])
            ->where('actual_return_date IS NULL')
            ->findAll();

        $state = [];
        foreach ($rows as $r) {
            $id = (int) $r['folder_id'];
            $type = BorrowTransactionModel::isDigital($r) ? 'digital' : 'physical';

            if ($r['status'] === 'Pending') {
                $state[$id]["pending_{$type}"] = (int) $r['transaction_id'];
            } elseif ($type === 'digital' && $borrowModel->hasActiveDigitalAccess($r)) {
                $state[$id]['active_digital'] = $r;
            } elseif ($type === 'physical') {
                $state[$id]['borrowed_physical'] = (int) $r['transaction_id'];
            }
        }

        return $state;
    }
}
