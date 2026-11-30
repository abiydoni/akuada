<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductVariants extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('product_variants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'color' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'material' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'variant_label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'sku' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'price_regular' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                ],
                'stock' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 100,
                ],
                'image_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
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
            $this->forge->addKey('product_id');
            $this->forge->createTable('product_variants', true);
        }

        if ($this->db->tableExists('order_items')) {
            $fieldsToAdd = [];
            if (!$this->db->fieldExists('variant_id', 'order_items')) {
                $fieldsToAdd['variant_id'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'product_id',
                ];
            }
            if (!$this->db->fieldExists('variant_label', 'order_items')) {
                $fieldsToAdd['variant_label'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                    'null'       => true,
                    'after'      => 'product_name',
                ];
            }
            if (!empty($fieldsToAdd)) {
                $this->forge->addColumn('order_items', $fieldsToAdd);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('product_variants')) {
            $this->forge->dropTable('product_variants', true);
        }

        if ($this->db->tableExists('order_items')) {
            $cols = [];
            if ($this->db->fieldExists('variant_id', 'order_items')) {
                $cols[] = 'variant_id';
            }
            if ($this->db->fieldExists('variant_label', 'order_items')) {
                $cols[] = 'variant_label';
            }
            if (!empty($cols)) {
                $this->forge->dropColumn('order_items', $cols);
            }
        }
    }
}
