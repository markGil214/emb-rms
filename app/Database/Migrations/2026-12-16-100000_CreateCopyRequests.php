<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Digital copies replace time-limited digital borrowing.
 *
 * A copy request is a one-time request for downloadable copies of some
 * of a folder's scanned files: once approved, the requester can download
 * them with no due date and nothing to return. Borrowing goes back to
 * being for the physical folder only, so borrow_transactions.access_type
 * is dropped. Any digital borrow requests are carried over as copy
 * requests first.
 */
class CreateCopyRequests extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('copy_requests')) {
            $this->forge->addField([
                'request_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'folder_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'requested_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'purpose'        => ['type' => 'TEXT'],
                'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
                'reviewed_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reviewed_at'    => ['type' => 'DATETIME', 'null' => true],
                'review_remarks' => ['type' => 'TEXT', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('request_id');
            $this->forge->addKey(['requested_by', 'status']);
            $this->forge->addKey(['folder_id', 'status']);
            $this->forge->addForeignKey('folder_id', 'folders', 'folder_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('requested_by', 'users', 'user_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('reviewed_by', 'users', 'user_id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('copy_requests');
        }

        if (!$this->db->tableExists('copy_request_files')) {
            // file_name is kept so the request still says what was asked
            // for if the file itself is later disposed of.
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'request_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'file_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'file_name'          => ['type' => 'VARCHAR', 'constraint' => 255],
                'download_count'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
                'last_downloaded_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['request_id', 'file_id']);
            $this->forge->addForeignKey('request_id', 'copy_requests', 'request_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('file_id', 'folder_files', 'file_id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('copy_request_files');
        }

        if ($this->db->fieldExists('access_type', 'borrow_transactions')) {
            $this->db->transStart();
            $this->convertDigitalBorrows();
            $this->db->transComplete();

            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Could not convert digital borrow requests to copy requests.');
            }

            $this->withZeroDatesAllowed(function () {
                $this->forge->dropColumn('borrow_transactions', 'access_type');
            });
        }
    }

    public function down()
    {
        if (!$this->db->fieldExists('access_type', 'borrow_transactions')) {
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

        $this->forge->dropTable('copy_request_files', true);
        $this->forge->dropTable('copy_requests', true);
    }

    /**
     * Pending stays Pending, Declined stays Declined, and anything that
     * was approved (active, expired or ended) becomes Approved. The copy
     * covers the folder's files that are not disposed of.
     */
    private function convertDigitalBorrows(): void
    {
        $rows = $this->db->table('borrow_transactions')
            ->where('access_type', 'digital')
            ->get()->getResultArray();

        foreach ($rows as $b) {
            if (empty($b['created_by'])) {
                continue;
            }

            $status = match ($b['status']) {
                'Pending'  => 'Pending',
                'Declined' => 'Declined',
                default    => 'Approved',
            };

            $this->db->table('copy_requests')->insert([
                'folder_id'    => $b['folder_id'],
                'requested_by' => $b['created_by'],
                'purpose'      => $b['notes'] ?: ($b['purpose'] ?: 'Digital access request'),
                'status'       => $status,
                'reviewed_by'  => $status === 'Pending' ? null : $b['approved_by'],
                'reviewed_at'  => $status === 'Pending' ? null : ($b['approved_at'] ?: $b['updated_at']),
                'created_at'   => $b['created_at'],
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
            $requestId = $this->db->insertID();

            foreach ((new \App\Models\FolderFileModel())->getViewableByFolder((int) $b['folder_id']) as $f) {
                $this->db->table('copy_request_files')->insert([
                    'request_id' => $requestId,
                    'file_id'    => $f['file_id'],
                    'file_name'  => $f['file_name'],
                ]);
            }
        }

        if (!empty($rows)) {
            $this->db->table('borrow_transactions')->where('access_type', 'digital')->delete();
        }
    }

    private function withZeroDatesAllowed(callable $fn): void
    {
        // borrow_transactions.created_at/updated_at have legacy
        // '0000-00-00 00:00:00' defaults that strict SQL modes reject on
        // ALTER TABLE; relax only the zero-date checks for this session.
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
