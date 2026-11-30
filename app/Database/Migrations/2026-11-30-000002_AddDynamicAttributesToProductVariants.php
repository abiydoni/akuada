<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDynamicAttributesToProductVariants extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('product_variants')) {
            if (!$this->db->fieldExists('attributes_json', 'product_variants')) {
                $this->forge->addColumn('product_variants', [
                    'attributes_json' => [
                        'type'  => 'TEXT',
                        'null'  => true,
                        'after' => 'variant_label',
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('product_variants') && $this->db->fieldExists('attributes_json', 'product_variants')) {
            $this->forge->dropColumn('product_variants', 'attributes_json');
        }
    }
}
