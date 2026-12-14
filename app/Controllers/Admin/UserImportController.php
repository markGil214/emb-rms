<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\HrisUserImporter;
use App\Models\RoleModel;

/**
 * Import user accounts from the HRIS database (carhris.users).
 * Imported users bypass the email invitation / activation step.
 */
class UserImportController extends BaseController
{
    public function index()
    {
        $error = null;
        $candidates = [];

        try {
            $candidates = (new HrisUserImporter())->candidates();
        } catch (\Throwable $e) {
            log_message('error', 'HRIS user import: cannot read HRIS users: ' . $e->getMessage());
            $error = 'Could not read users from the HRIS database. Check the database.hris settings in .env. (' . $e->getMessage() . ')';
        }

        $counts = ['total' => count($candidates), 'ready' => 0, 'imported' => 0, 'blocked' => 0];
        foreach ($candidates as $c) {
            $counts[$c['state']]++;
        }

        $roles = model(RoleModel::class)->orderBy('role_id', 'ASC')->findAll();
        $defaultRoleId = null;
        foreach ($roles as $role) {
            if ($role['role_name'] === 'employee') {
                $defaultRoleId = (int) $role['role_id'];
            }
        }

        return view('users/import', [
            'title'         => 'Import Users from HRIS',
            'candidates'    => $candidates,
            'counts'        => $counts,
            'roles'         => $roles,
            'defaultRoleId' => $defaultRoleId,
            'error'         => $error,
        ]);
    }

    public function store()
    {
        $hrisIds = (array) $this->request->getPost('hris_ids');
        $roleId = (int) $this->request->getPost('role_id');

        if (empty($hrisIds)) {
            return redirect()->to(url_to('users.import'))->with('warning', 'Select at least one user to import.');
        }

        $role = model(RoleModel::class)->find($roleId);
        if (!$role) {
            return redirect()->to(url_to('users.import'))->with('warning', 'Choose a valid role for the imported users.');
        }

        // Granting super_admin in bulk is too easy to do by accident.
        if ($role['role_name'] === 'super_admin') {
            return redirect()->to(url_to('users.import'))->with('warning', 'Super Admin cannot be assigned by bulk import. Import with another role, then change it per user.');
        }

        try {
            $result = (new HrisUserImporter())->import($hrisIds, $roleId, (int) session()->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'HRIS user import failed: ' . $e->getMessage());
            return redirect()->to(url_to('users.import'))->with('warning', 'Import failed, nothing was saved: ' . $e->getMessage());
        }

        $roleLabel = ucwords(str_replace('_', ' ', $role['role_name']));
        $message = "Imported {$result['imported']} user(s) as {$roleLabel}. They can sign in now with their HRIS username and password.";

        if (!empty($result['skipped'])) {
            $list = array_slice(array_values($result['skipped']), 0, 10);
            $more = count($result['skipped']) - count($list);
            $message .= ' Skipped ' . count($result['skipped']) . ': ' . implode('; ', $list) . ($more > 0 ? " (and {$more} more)" : '') . '.';
        }

        return redirect()->to(url_to('users.import'))
            ->with($result['imported'] > 0 ? 'success' : 'warning', $message);
    }
}
