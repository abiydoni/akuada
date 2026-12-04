<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSupportTickets extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('support_tickets')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'ticket_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'unique'     => true,
                ],
                'company_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'requester_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'requester_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'requester_company' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'order_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'default'    => 'order_issue',
                ],
                'priority' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'normal',
                ],
                'subject' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'description' => [
                    'type' => 'TEXT',
                ],
                'attachment_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'open',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('company_id');
            $this->forge->addKey('status');
            $this->forge->createTable('support_tickets', true);
        }

        if (!$this->db->tableExists('support_ticket_replies')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'ticket_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'sender_user_id' => [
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
                ],
                'message' => [
                    'type' => 'TEXT',
                ],
                'attachment_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->createTable('support_ticket_replies', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('support_ticket_replies')) {
            $this->forge->dropTable('support_ticket_replies', true);
        }
        if ($this->db->tableExists('support_tickets')) {
            $this->forge->dropTable('support_tickets', true);
        }
    }
}
