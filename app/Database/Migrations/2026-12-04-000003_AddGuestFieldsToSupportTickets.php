<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGuestFieldsToSupportTickets extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('support_tickets')) {
            return;
        }

        $fields = [];
        if (!$this->db->fieldExists('requester_email', 'support_tickets')) {
            $fields['requester_email'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'requester_company',
            ];
        }
        if (!$this->db->fieldExists('requester_phone', 'support_tickets')) {
            $fields['requester_phone'] = [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'after'      => 'requester_email',
            ];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('support_tickets', $fields);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('support_tickets')) {
            return;
        }

        if ($this->db->fieldExists('requester_phone', 'support_tickets')) {
            $this->forge->dropColumn('support_tickets', 'requester_phone');
        }
        if ($this->db->fieldExists('requester_email', 'support_tickets')) {
            $this->forge->dropColumn('support_tickets', 'requester_email');
        }
    }
}
