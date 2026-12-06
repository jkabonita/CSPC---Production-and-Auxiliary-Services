<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStudentIdOfficePending extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();
        if (!$this->db->fieldExists('student_id_office_pending_at', 'student_profiles')) {
            $this->forge->addColumn('student_profiles', [
                'student_id_office_pending_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }
    }

    public function down()
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('student_id_office_pending_at', 'student_profiles')) {
            $this->forge->dropColumn('student_profiles', 'student_id_office_pending_at');
        }
    }
}
