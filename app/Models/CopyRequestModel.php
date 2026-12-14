<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * One-time requests for downloadable copies of a folder's scanned files.
 *
 * Pending -> Approved | Declined. Approval is final: there is no due date
 * and nothing to return; the requester can download the approved files
 * from then on, and every download is logged.
 */
class CopyRequestModel extends Model
{
    protected $table         = 'copy_requests';
    protected $primaryKey    = 'request_id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'folder_id', 'requested_by', 'purpose', 'status',
        'reviewed_by', 'reviewed_at', 'review_remarks',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';

    public const STATUSES = ['Pending', 'Approved', 'Declined'];

    /**
     * Folder statuses for which copies can be requested: the record is in
     * use, even if the physical folder is out.
     */
    public const FOLDER_STATUSES = ['Available', 'Borrowed', 'Pending Update'];

    /**
     * Requests with folder and people details, newest first.
     *
     * @param array{requested_by?: int, status?: string, request_id?: int} $filters
     */
    public function listWithDetails(array $filters = []): array
    {
        $builder = $this->db->table('copy_requests cr')
            ->select("cr.*, f.file_code, f.company_name,
                TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS requester_name,
                u.username AS requester_username, u.email AS requester_email,
                TRIM(CONCAT(COALESCE(r.first_name, ''), ' ', COALESCE(r.last_name, ''))) AS reviewer_name,
                r.username AS reviewer_username,
                (SELECT COUNT(*) FROM copy_request_files crf WHERE crf.request_id = cr.request_id) AS file_count", false)
            ->join('folders f', 'f.folder_id = cr.folder_id', 'left')
            ->join('users u', 'u.user_id = cr.requested_by', 'left')
            ->join('users r', 'r.user_id = cr.reviewed_by', 'left');

        if (!empty($filters['requested_by'])) {
            $builder->where('cr.requested_by', (int) $filters['requested_by']);
        }
        if (!empty($filters['status'])) {
            $builder->where('cr.status', $filters['status']);
        }
        if (!empty($filters['request_id'])) {
            $builder->where('cr.request_id', (int) $filters['request_id']);
        }

        return $builder->orderBy('cr.created_at', 'DESC')
            ->orderBy('cr.request_id', 'DESC')
            ->get()->getResultArray();
    }

    public function findWithDetails(int $requestId): ?array
    {
        return $this->listWithDetails(['request_id' => $requestId])[0] ?? null;
    }

    /**
     * Per folder, the user's newest pending and newest approved request.
     *
     * @param int[] $folderIds
     * @return array<int, array{pending?: int, approved?: int}>
     */
    public function userStatesByFolder(int $userId, array $folderIds): array
    {
        if (empty($folderIds)) {
            return [];
        }

        $rows = $this->select('request_id, folder_id, status')
            ->where('requested_by', $userId)
            ->whereIn('folder_id', $folderIds)
            ->whereIn('status', ['Pending', 'Approved'])
            ->orderBy('request_id', 'ASC')
            ->findAll();

        $state = [];
        foreach ($rows as $r) {
            // Ascending order, so later (newer) requests win.
            $state[(int) $r['folder_id']][strtolower($r['status'])] = (int) $r['request_id'];
        }

        return $state;
    }

    /**
     * Moves a Pending request to Approved or Declined. The status check is
     * part of the UPDATE, so two reviewers can't both act on it.
     */
    public function review(int $requestId, string $status, int $reviewerId, ?string $remarks): bool
    {
        $this->db->table($this->table)
            ->where('request_id', $requestId)
            ->where('status', 'Pending')
            ->update([
                'status'         => $status,
                'reviewed_by'    => $reviewerId,
                'reviewed_at'    => date('Y-m-d H:i:s'),
                'review_remarks' => $remarks,
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() === 1;
    }
}
