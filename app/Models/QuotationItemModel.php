<?php

namespace App\Models;

use CodeIgniter\Model;

class QuotationItemModel extends Model
{
    protected $table            = 'quotation_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'quotation_id',
        'product_id',
        'variant_id',
        'variant_label',
        'sku',
        'product_name',
        'brand',
        'spec_details',
        'uom',
        'qty',
        'unit_price',
        'is_taxable',
        'ppn_amount',
        'subtotal',
        'image_url',
    ];
}
