<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds the 'employee' role: a requester-only account that can submit
 * borrow requests and track its own, but cannot see document records,
 * approve anything, or use any other module.
 */
class AddEmployeeRole extends Migration
{
    private const ROLE_NAME = 'employee';

    private const PERMISSIONS = ['view_borrow', 'request_borrow'];

    public function up()
    {
        if (!$this->db->tableExists('roles') || !$this->db->tableExists('role_permissions')) {
            return;
        }

        $role = $this->db->table('roles')->where('role_name', self::ROLE_NAME)->get()->getRowArray();

        if ($role) {
            $roleId = (int) $role['role_id'];
        } else {
            $this->db->table('roles')->insert([
                'role_name'      => self::ROLE_NAME,
                'description'    => 'Employee - Can only request to borrow documents and track own requests',
                'is_system_role' => 1,
            ]);
            $roleId = (int) $this->db->insertID();
        }

        foreach (self::PERMISSIONS as $key) {
            $exists = $this->db->table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_key', $key)
                ->countAllResults();

            if (!$exists) {
                $this->db->table('role_permissions')->insert([
                    'role_id'        => $roleId,
                    'permission_key' => $key,
                ]);
            }
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('roles')) {
            return;
        }

        $role = $this->db->table('roles')->where('role_name', self::ROLE_NAME)->get()->getRowArray();
        if (!$role) {
            return;
        }

        $inUse = $this->db->tableExists('user_roles')
            && $this->db->table('user_roles')->where('role_id', $role['role_id'])->countAllResults() > 0;
        if ($inUse) {
            // Don't orphan users; reassign them first, then roll back.
            throw new \RuntimeException('Cannot remove the employee role while users are assigned to it.');
        }

        $this->db->table('role_permissions')->where('role_id', $role['role_id'])->delete();
        $this->db->table('roles')->where('role_id', $role['role_id'])->delete();
    }
}
