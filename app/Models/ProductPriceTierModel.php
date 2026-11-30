<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductPriceTierModel extends Model
{
    protected $table = 'product_price_tiers';
    protected $primaryKey = 'id';
    protected $allowedFields = ['product_id', 'min_qty', 'max_qty', 'unit_price'];
    protected $useTimestamps = true;

    public function getPriceForQuantity($productId, $qty, $defaultPrice, $parentRegularPrice = null)
    {
        $tiers = $this->where('product_id', $productId)
                      ->orderBy('min_qty', 'DESC')
                      ->findAll();

        $effectiveDefault = (float)$defaultPrice;
        $baseRef = ($parentRegularPrice !== null && (float)$parentRegularPrice > 0)
            ? (float)$parentRegularPrice
            : $effectiveDefault;

        foreach ($tiers as $tier) {
            if ($qty >= $tier['min_qty']) {
                if ($tier['max_qty'] === null || $qty <= $tier['max_qty']) {
                    $tierPrice = (float)$tier['unit_price'];
                    if (abs($effectiveDefault - $baseRef) > 0.01 && $baseRef > 0) {
                        $ratio = $tierPrice / $baseRef;
                        return round($effectiveDefault * $ratio);
                    }
                    return $tierPrice;
                }
            }
        }

        return $effectiveDefault;
    }
}
