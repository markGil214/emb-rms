<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * The files covered by a copy request, with their download counts.
 */
class CopyRequestFileModel extends Model
{
    protected $table         = 'copy_request_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['request_id', 'file_id', 'file_name', 'download_count', 'last_downloaded_at'];
    protected $useTimestamps = false;

    /**
     * The request's files, with size and whether each can still be
     * downloaded (still stored and not disposed of).
     */
    public function forRequest(int $requestId, int $folderId): array
    {
        $rows = $this->where('request_id', $requestId)->orderBy('file_name', 'ASC')->findAll();

        $available = [];
        foreach (model(FolderFileModel::class)->getViewableByFolder($folderId) as $f) {
            $available[(int) $f['file_id']] = $f;
        }

        foreach ($rows as &$row) {
            $file = $row['file_id'] !== null ? ($available[(int) $row['file_id']] ?? null) : null;
            $row['file_size'] = $file ? (int) $file['file_size'] : null;
            $row['available'] = $file !== null;
        }
        unset($row);

        return $rows;
    }

    public function recordDownload(int $id): void
    {
        $this->db->table($this->table)
            ->where('id', $id)
            ->set('download_count', 'download_count + 1', false)
            ->set('last_downloaded_at', date('Y-m-d H:i:s'))
            ->update();
    }
}
