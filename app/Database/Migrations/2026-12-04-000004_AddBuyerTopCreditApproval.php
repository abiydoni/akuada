<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBuyerTopCreditApproval extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('companies')) {
            return;
        }

        $fields = [];
        if (!$this->db->fieldExists('top_approved', 'companies')) {
            $fields['top_approved'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'is_verified',
            ];
        }
        if (!$this->db->fieldExists('max_unpaid_notes', 'companies')) {
            $fields['max_unpaid_notes'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'after'      => 'top_approved',
            ];
        }
        if (!$this->db->fieldExists('top_approved_at', 'companies')) {
            $fields['top_approved_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('top_approved_by', 'companies')) {
            $fields['top_approved_by'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ];
        }
        if (!$this->db->fieldExists('top_kyb_checklist', 'companies')) {
            $fields['top_kyb_checklist'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('top_verification_notes', 'companies')) {
            $fields['top_verification_notes'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('power_of_attorney_file', 'companies')) {
            $fields['power_of_attorney_file'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }
        if (!$this->db->fieldExists('director_ktp_file', 'companies')) {
            $fields['director_ktp_file'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }
        if (!$this->db->fieldExists('pic_selfie_file', 'companies')) {
            $fields['pic_selfie_file'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('companies', $fields);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('companies')) {
            return;
        }

        $cols = [
            'pic_selfie_file', 'director_ktp_file', 'power_of_attorney_file',
            'top_verification_notes', 'top_kyb_checklist', 'top_approved_by',
            'top_approved_at', 'max_unpaid_notes', 'top_approved',
        ];
        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'companies')) {
                $this->forge->dropColumn('companies', $col);
            }
        }
    }
}
