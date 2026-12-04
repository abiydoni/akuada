<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChatAntiBypassAndAliases extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('chat_violation_logs')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'conversation_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'order_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'sender_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'sender_company_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'sender_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'sender_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'sender_company_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'original_message' => [
                    'type' => 'TEXT',
                ],
                'violation_types' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'matched_terms' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'action_taken' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'blocked',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('sender_company_id');
            $this->forge->addKey('created_at');
            $this->forge->createTable('chat_violation_logs', true);
        }

        if ($this->db->tableExists('companies') && !$this->db->fieldExists('public_alias', 'companies')) {
            $this->forge->addColumn('companies', [
                'public_alias' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'company_name',
                ],
            ]);
        }

        if ($this->db->tableExists('order_messages') && !$this->db->fieldExists('product_id', 'order_messages')) {
            $this->forge->addColumn('order_messages', [
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'order_id',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('chat_violation_logs')) {
            $this->forge->dropTable('chat_violation_logs', true);
        }
        if ($this->db->tableExists('companies') && $this->db->fieldExists('public_alias', 'companies')) {
            $this->forge->dropColumn('companies', 'public_alias');
        }
        if ($this->db->tableExists('order_messages') && $this->db->fieldExists('product_id', 'order_messages')) {
            $this->forge->dropColumn('order_messages', 'product_id');
        }
    }
}
