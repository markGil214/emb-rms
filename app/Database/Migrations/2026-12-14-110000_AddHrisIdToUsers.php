<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Links a local user to the HRIS (carhris.users.id) record it was imported
 * from, so the import page can tell who is already in the system.
 */
class AddHrisIdToUsers extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('hris_id', 'users')) {
            return;
        }

        // users.updated_at has a legacy '0000-00-00 00:00:00' default, which
        // strict SQL modes reject on any ALTER TABLE. Relax only the zero-date
        // checks for this session; the column itself is left untouched.
        $this->withZeroDatesAllowed(function () {
            $this->forge->addColumn('users', [
                'hris_id' => [
                    'type'       => 'BIGINT',
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'user_id',
                ],
            ]);

            $this->db->query('CREATE UNIQUE INDEX users_hris_id_unique ON users (hris_id)');
        });
    }

    private function withZeroDatesAllowed(callable $fn): void
    {
        $original = $this->db->query('SELECT @@SESSION.sql_mode AS m')->getRow()->m;
        $relaxed = implode(',', array_diff(explode(',', $original), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES']));
        $this->db->query('SET SESSION sql_mode = ' . $this->db->escape($relaxed));

        try {
            $fn();
        } finally {
            $this->db->query('SET SESSION sql_mode = ' . $this->db->escape($original));
        }
    }

    public function down()
    {
        if (!$this->db->fieldExists('hris_id', 'users')) {
            return;
        }

        $this->withZeroDatesAllowed(function () {
            $this->db->query('DROP INDEX users_hris_id_unique ON users');
            $this->forge->dropColumn('users', 'hris_id');
        });
    }
}
