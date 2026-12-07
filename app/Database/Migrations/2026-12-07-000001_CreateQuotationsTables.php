<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateQuotationsTables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('quotations')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'quotation_number'    => ['type' => 'VARCHAR', 'constraint' => 60],
                'revision_of_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'customer_company_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'vendor_company_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'created_by_user_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'buyer_company_name'  => ['type' => 'VARCHAR', 'constraint' => 255],
                'buyer_pic_name'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'buyer_position'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'buyer_email'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'buyer_address'       => ['type' => 'TEXT', 'null' => true],
                'quotation_date'      => ['type' => 'DATE'],
                'validity_days'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 14],
                'valid_until'         => ['type' => 'DATE'],
                'ppn_rate'            => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11.00],
                'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'ppn_amount'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'shipping_amount'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'grand_total'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
                'converted_order_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'converted_at'        => ['type' => 'DATETIME', 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('quotation_number');
            $this->forge->addKey(['customer_company_id', 'created_at']);
            $this->forge->addKey('vendor_company_id');
            $this->forge->addKey('converted_order_id');
            $this->forge->createTable('quotations', true);
        }

        if (!$this->db->tableExists('quotation_items')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'quotation_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'product_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'variant_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'variant_label' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'sku'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'product_name'  => ['type' => 'VARCHAR', 'constraint' => 255],
                'brand'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'spec_details'  => ['type' => 'TEXT', 'null' => true],
                'uom'           => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Pcs'],
                'qty'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'is_taxable'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'ppn_amount'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00],
                'image_url'     => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('quotation_id');
            $this->forge->addKey('product_id');
            $this->forge->createTable('quotation_items', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('quotation_items', true);
        $this->forge->dropTable('quotations', true);
    }
}
