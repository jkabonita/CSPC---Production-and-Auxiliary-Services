<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

class VehiclePassSubmissionHistory
{
    private const TABLE = 'vehicle_pass_submissions';

    public function __construct(private BaseConnection $db) {}

    /** Initialize before the status transaction: MySQL DDL implicitly commits. */
    public function initialize(): void
    {
        if ($this->db->tableExists(self::TABLE)) return;
        if ($this->db->transDepth > 0) throw new RuntimeException('Submission history must be initialized before the transaction.');
        $forge = Database::forge($this->db);
        $forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'vehicle_pass_id' => ['type' => 'INT', 'unsigned' => true],
            'submission_number' => ['type' => 'INT', 'unsigned' => true],
            'or_document' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cr_document' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'id_document' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'student_id_scan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 50],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'reviewed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $forge->addKey('id', true);
        $forge->addUniqueKey(['vehicle_pass_id', 'submission_number']);
        if (!$forge->createTable(self::TABLE, true, $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [])) {
            throw new RuntimeException('Could not initialize submission history.');
        }
    }

    /** Called in the same transaction as the status update, after locking its row. */
    public function record(array $application, int $reviewedBy, ?string $remarks): void
    {
        $result = $this->db->table(self::TABLE)->where('vehicle_pass_id', $application['id'])
            ->selectMax('submission_number')->get();
        if ($result === false) throw new RuntimeException('Could not read submission history.');
        $number = (int) ($result->getRowArray()['submission_number'] ?? 0) + 1;
        $data = [
            'vehicle_pass_id' => $application['id'],
            'submission_number' => $number,
            'status' => 'resubmission_required',
            'remarks' => $remarks,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        foreach (VehiclePassDocumentStorage::FIELDS as $field) $data[$field] = $application[$field] ?? null;
        if (!$this->db->table(self::TABLE)->insert($data)) throw new RuntimeException('Could not save submission history.');
    }
}
