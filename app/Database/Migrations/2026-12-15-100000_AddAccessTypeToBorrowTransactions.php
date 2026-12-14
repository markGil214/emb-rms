<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Borrow requests can now be for the physical folder (the original
 * behaviour) or for time-limited digital access to the folder's scanned
 * files. Existing requests are all physical.
 */
class AddAccessTypeToBorrowTransactions extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('access_type', 'borrow_transactions')) {
            return;
        }

        // borrow_transactions.created_at/updated_at have legacy
        // '0000-00-00 00:00:00' defaults that strict SQL modes reject on
        // ALTER TABLE; relax only the zero-date checks for this session.
        $this->withZeroDatesAllowed(function () {
            $this->forge->addColumn('borrow_transactions', [
                'access_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'null'       => false,
                    'default'    => 'physical',
                    'after'      => 'folder_id',
                ],
            ]);
        });
    }

    public function down()
    {
        if (!$this->db->fieldExists('access_type', 'borrow_transactions')) {
            return;
        }

        $this->withZeroDatesAllowed(function () {
            $this->forge->dropColumn('borrow_transactions', 'access_type');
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
}
