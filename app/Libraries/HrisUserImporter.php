<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Imports user accounts from the HRIS database (carhris.users).
 *
 * Imported accounts skip the email invitation / OTP activation flow:
 * they are created Active (or Inactive, mirroring HRIS) and keep their
 * HRIS bcrypt password hash, so users sign in with their HRIS password.
 */
class HrisUserImporter
{
    public const STATE_READY    = 'ready';
    public const STATE_IMPORTED = 'imported';
    public const STATE_BLOCKED  = 'blocked';

    protected BaseConnection $db;
    protected ?BaseConnection $hris = null;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Lazily connect so a missing/misconfigured HRIS DB surfaces as a
     * catchable exception on the page instead of breaking construction.
     */
    protected function hris(): BaseConnection
    {
        if ($this->hris === null) {
            $this->hris = Database::connect('hris');
            $this->hris->initialize();
        }

        return $this->hris;
    }

    /**
     * Every HRIS user, annotated with whether it can be imported.
     *
     * @return array<int, array<string, mixed>>
     */
    public function candidates(): array
    {
        $rows = $this->fetchHrisRows();

        // Local lookups, done once (the two DBs use different collations,
        // so these are compared in PHP rather than with a cross-DB join).
        $local = $this->db->table('users')->select('user_id, hris_id, username, email')->get()->getResultArray();
        $byHrisId = [];
        $localUsernames = [];
        $localEmails = [];
        foreach ($local as $u) {
            if ($u['hris_id'] !== null) {
                $byHrisId[(int) $u['hris_id']] = (int) $u['user_id'];
            }
            $localUsernames[strtolower($u['username'])] = (int) $u['user_id'];
            if (trim((string) $u['email']) !== '') {
                $localEmails[strtolower(trim($u['email']))] = true;
            }
        }

        $emailCounts = [];
        foreach ($rows as $r) {
            $e = strtolower(trim((string) $r['Email']));
            if ($e !== '') {
                $emailCounts[$e] = ($emailCounts[$e] ?? 0) + 1;
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $hrisId = (int) $r['id'];
            $email = strtolower(trim((string) $r['Email']));
            $notes = [];

            if (isset($byHrisId[$hrisId])) {
                $state = self::STATE_IMPORTED;
                $localUserId = $byHrisId[$hrisId];
            } else {
                $localUserId = null;
                $block = $this->blockReason($r, $localUsernames);
                $state = $block === null ? self::STATE_READY : self::STATE_BLOCKED;
                if ($block !== null) {
                    $notes[] = $block;
                }
            }

            if ($email === '') {
                $notes[] = 'No email in HRIS';
            } elseif (($emailCounts[$email] ?? 0) > 1) {
                $notes[] = 'Email shared by ' . $emailCounts[$email] . ' HRIS accounts';
            } elseif ($state === self::STATE_READY && isset($localEmails[$email])) {
                $notes[] = 'Email already used by a local account';
            }

            $out[] = [
                'hris_id'       => $hrisId,
                'username'      => (string) $r['username'],
                'first_name'    => trim((string) $r['FirstName']),
                'last_name'     => trim((string) $r['LastName']),
                'middle_name'   => trim((string) $r['MiddleName']),
                'email'         => trim((string) $r['Email']),
                'designation'   => trim((string) ($r['Designation'] ?? '')),
                'hris_active'   => (int) $r['ActiveStatus'] === 1,
                'state'         => $state,
                'local_user_id' => $localUserId,
                'notes'         => $notes,
            ];
        }

        return $out;
    }

    /**
     * Import the given HRIS ids with one role.
     *
     * @param int[] $hrisIds
     * @return array{imported: int, skipped: array<int, string>}
     */
    public function import(array $hrisIds, int $roleId, ?int $adminId): array
    {
        $hrisIds = array_values(array_unique(array_filter(array_map('intval', $hrisIds))));
        $result = ['imported' => 0, 'skipped' => []];
        if (empty($hrisIds)) {
            return $result;
        }

        $rows = $this->fetchHrisRows($hrisIds);

        $local = $this->db->table('users')->select('user_id, hris_id, username')->get()->getResultArray();
        $importedIds = [];
        $localUsernames = [];
        foreach ($local as $u) {
            if ($u['hris_id'] !== null) {
                $importedIds[(int) $u['hris_id']] = true;
            }
            $localUsernames[strtolower($u['username'])] = (int) $u['user_id'];
        }

        $permissionService = service('permissionService');
        $now = date('Y-m-d H:i:s');
        $newUserIds = [];
        $legacyRole = $this->legacyRoleName($roleId);

        $this->db->transStart();

        foreach ($rows as $r) {
            $hrisId = (int) $r['id'];
            $label = (string) $r['username'];

            if (isset($importedIds[$hrisId])) {
                $result['skipped'][$hrisId] = "{$label}: already imported";
                continue;
            }

            $block = $this->blockReason($r, $localUsernames);
            if ($block !== null) {
                $result['skipped'][$hrisId] = "{$label}: {$block}";
                continue;
            }

            $active = (int) $r['ActiveStatus'] === 1;

            // Query builder on purpose: UserModel would re-hash the
            // already-hashed password and enforce unique emails, which
            // HRIS shared office addresses would fail.
            $this->db->table('users')->insert([
                'hris_id'     => $hrisId,
                'username'    => $r['username'],
                'first_name'  => trim((string) $r['FirstName']) ?: null,
                'last_name'   => trim((string) $r['LastName']) ?: null,
                'email'       => trim((string) $r['Email']),
                'password'    => $r['password'],
                'role'        => $legacyRole,
                'status'      => $active ? 'Active' : 'Inactive',
                'inactive_at' => $active ? null : $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $userId = (int) $this->db->insertID();
            $permissionService->assignRole($userId, $roleId, $adminId);

            $localUsernames[strtolower($r['username'])] = $userId;
            $importedIds[$hrisId] = true;
            $newUserIds[] = $userId;
            $result['imported']++;
        }

        foreach (array_diff($hrisIds, array_map('intval', array_column($rows, 'id'))) as $missing) {
            $result['skipped'][$missing] = "HRIS id {$missing}: not found";
        }

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Import failed and was rolled back. Check the logs for details.');
        }

        if ($result['imported'] > 0) {
            model('AuditlogModel')->log(
                'users_imported_from_hris',
                'user',
                null,
                null,
                ['count' => $result['imported'], 'role_id' => $roleId, 'user_ids' => $newUserIds],
                $adminId
            );
        }

        return $result;
    }

    protected function fetchHrisRows(array $ids = []): array
    {
        $builder = $this->hris()->table('users')
            ->select('id, username, password, FirstName, LastName, MiddleName, Email, Designation, ActiveStatus')
            ->orderBy('LastName', 'ASC')
            ->orderBy('FirstName', 'ASC');

        if (!empty($ids)) {
            $builder->whereIn('id', $ids);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Why a row can't be imported, or null if it can.
     */
    protected function blockReason(array $r, array $localUsernames): ?string
    {
        $username = trim((string) $r['username']);
        if ($username === '') {
            return 'No username in HRIS';
        }

        if (isset($localUsernames[strtolower($username)])) {
            return 'Username already taken by a local account';
        }

        // Only carry over real bcrypt hashes; anything else would either
        // never verify or be a plain-text password.
        $hash = (string) $r['password'];
        if (strlen($hash) !== 60 || !preg_match('/^\$2[aby]\$\d{2}\$/', $hash)) {
            return 'HRIS password is not a valid hash';
        }

        return null;
    }

    protected function legacyRoleName(int $roleId): string
    {
        $role = $this->db->table('roles')->where('role_id', $roleId)->get()->getRowArray();
        $map = [
            'super_admin'     => 'SuperAdmin',
            'admin'           => 'Admin',
            'records_officer' => 'RecordsOfficer',
            'employee'        => 'Employee',
        ];

        return $map[strtolower($role['role_name'] ?? '')] ?? 'Employee';
    }
}
