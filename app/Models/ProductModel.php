<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'vendor_company_id', 'category_id', 'name', 'slug', 'sku', 'barcode',
        'brand', 'uom', 'description', 'spec_details', 'price_regular',
        'moq', 'weight_gram', 'stock', 'lead_time_days', 'is_taxable',
        'ppn_percent', 'vendor_fee_percent', 'tkdn_percent', 'is_sample_available', 'image_url', 'status'
    ];
    protected $useTimestamps = true;

    public function getAllProductsForAdmin($limit = 100)
    {
        $products = $this->select('products.*, companies.company_name as vendor_name, companies.is_verified as vendor_verified, categories.name as category_name')
                         ->join('companies', 'companies.id = products.vendor_company_id', 'left')
                         ->join('categories', 'categories.id = products.category_id', 'left')
                         ->orderBy('products.id', 'DESC')
                         ->findAll($limit);

        $tierModel = new ProductPriceTierModel();
        foreach ($products as &$p) {
            $p['tiers'] = $tierModel->where('product_id', $p['id'])->orderBy('min_qty', 'ASC')->findAll();
            $p['tier_count'] = count($p['tiers']);
        }

        return $products;
    }

    public function getDetailedProducts($limit = 20, $categoryId = null, $keyword = null)
    {
        $builder = $this->select('products.*, companies.company_name as vendor_name, companies.is_verified as vendor_verified, categories.name as category_name')
                        ->join('companies', 'companies.id = products.vendor_company_id', 'left')
                        ->join('categories', 'categories.id = products.category_id', 'left')
                        ->where('products.status', 'active');

        if ($categoryId) {
            $builder->where('products.category_id', $categoryId);
        }

        if ($keyword) {
            $builder->groupStart()
                    ->like('products.name', $keyword)
                    ->orLike('products.brand', $keyword)
                    ->orLike('products.sku', $keyword)
                    ->orLike('products.description', $keyword)
                    ->groupEnd();
        }

        $products = $builder->orderBy('products.id', 'DESC')->findAll($limit);

        if (!empty($products)) {
            $vendorIds = array_column($products, 'vendor_company_id');
            $reviewModel = new OrderReviewModel();
            $ratingSummaries = $reviewModel->getVendorRatingSummaries($vendorIds);

            $productIds = array_column($products, 'id');
            $variantModel = new ProductVariantModel();
            $variantStats = $variantModel->getVariantStatsByProducts($productIds);

            foreach ($products as &$p) {
                $vid = (int)($p['vendor_company_id'] ?? 0);
                $pid = (int)($p['id'] ?? 0);
                $p['rating_avg']        = $ratingSummaries[$vid]['average'] ?? 5.0;
                $p['rating_count']      = $ratingSummaries[$vid]['total'] ?? 0;
                $p['variant_count']     = $variantStats[$pid]['count'] ?? 0;
                $p['min_variant_price'] = $variantStats[$pid]['min_price'] ?? null;
                $p['max_variant_price'] = $variantStats[$pid]['max_price'] ?? null;
            }
            unset($p);
        }

        return $products;
    }

    public function getProductBySlug($slug)
    {
        $product = $this->select('products.*, companies.company_name as vendor_name, companies.legal_type as vendor_legal_type, companies.npwp as vendor_npwp, companies.city as vendor_city, companies.is_verified as vendor_verified, categories.name as category_name, categories.slug as category_slug')
                        ->join('companies', 'companies.id = products.vendor_company_id', 'left')
                        ->join('categories', 'categories.id = products.category_id', 'left')
                        ->where('products.slug', $slug)
                        ->first();

        if ($product) {
            $tierModel = new ProductPriceTierModel();
            $product['price_tiers'] = $tierModel->where('product_id', $product['id'])
                                                ->orderBy('min_qty', 'ASC')
                                                ->findAll();

            $variantModel = new ProductVariantModel();
            $product['variants'] = $variantModel->getByProduct((int)$product['id'], true);
        }

        return $product;
    }
}
