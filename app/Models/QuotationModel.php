<?php

namespace App\Models;

use CodeIgniter\Model;

class QuotationModel extends Model
{
    protected $table            = 'quotations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'quotation_number',
        'revision_of_id',
        'customer_company_id',
        'vendor_company_id',
        'created_by_user_id',
        'buyer_company_name',
        'buyer_pic_name',
        'buyer_position',
        'buyer_email',
        'buyer_address',
        'quotation_date',
        'validity_days',
        'valid_until',
        'ppn_rate',
        'subtotal',
        'ppn_amount',
        'shipping_amount',
        'grand_total',
        'status',
        'converted_order_id',
        'converted_at',
    ];

    /**
     * Generate nomor Quotation unik berurutan per bulan: QUO/YYYYMM/0001
     */
    public function generateQuotationNumber(): string
    {
        $prefix = 'QUO/' . date('Ym') . '/';
        $last = $this->like('quotation_number', $prefix, 'after')
                     ->orderBy('id', 'DESC')
                     ->first();

        $nextSeq = 1;
        if ($last && !empty($last['quotation_number'])) {
            $parts = explode('/', $last['quotation_number']);
            $lastNum = (int)end($parts);
            if ($lastNum > 0) {
                $nextSeq = $lastNum + 1;
            }
        }

        $candidate = $prefix . sprintf('%04d', $nextSeq);
        while ($this->where('quotation_number', $candidate)->first()) {
            $nextSeq++;
            $candidate = $prefix . sprintf('%04d', $nextSeq);
        }

        return $candidate;
    }

    /**
     * Cari Surat Penawaran aktif & belum kadaluarsa yang identik (vendor, item, varian, qty, harga, total sama persis)
     * agar klik "Cetak Penawaran" berulang tidak membuat duplikat di Riwayat Penawaran.
     */
    public function findIdenticalActiveQuotation(
        ?int $customerCompanyId,
        int $vendorCompanyId,
        ?int $createdByUserId,
        array $items,
        float $grandTotal,
        float $ppnRate,
        float $shippingAmount
    ): ?array {
        if (empty($items) || $vendorCompanyId <= 0) {
            return null;
        }

        $targetSig = $this->buildItemsSignature($items);

        $builder = $this->where('status', 'active')
            ->where('converted_order_id', null)
            ->where('vendor_company_id', $vendorCompanyId)
            ->where('valid_until >=', date('Y-m-d'));

        if ($customerCompanyId && $customerCompanyId > 0) {
            $builder->where('customer_company_id', $customerCompanyId);
        } else {
            $builder->where('customer_company_id', null);
            if ($createdByUserId && $createdByUserId > 0) {
                $builder->where('created_by_user_id', $createdByUserId);
            }
        }

        $candidates = $builder->orderBy('id', 'DESC')->findAll(20);
        if (empty($candidates)) {
            return null;
        }

        $itemModel = new QuotationItemModel();
        foreach ($candidates as $cand) {
            if (abs((float)$cand['grand_total'] - $grandTotal) >= 1.0) {
                continue;
            }
            if (abs((float)$cand['ppn_rate'] - $ppnRate) >= 0.01) {
                continue;
            }
            if (abs((float)$cand['shipping_amount'] - $shippingAmount) >= 1.0) {
                continue;
            }

            $candItems = $itemModel->where('quotation_id', (int)$cand['id'])->findAll();
            if (count($candItems) !== count($items)) {
                continue;
            }

            if ($this->buildItemsSignature($candItems) === $targetSig) {
                return $cand;
            }
        }

        return null;
    }

    private function buildItemsSignature(array $items): string
    {
        $parts = [];
        foreach ($items as $it) {
            $pid   = (int)($it['product_id'] ?? 0);
            $vid   = (int)($it['variant_id'] ?? 0);
            $qty   = (int)($it['qty'] ?? 0);
            $price = number_format((float)($it['unit_price'] ?? 0), 2, '.', '');
            $parts[] = "{$pid}:{$vid}:{$qty}:{$price}";
        }
        sort($parts, SORT_STRING);
        return implode('|', $parts);
    }

    /**
     * Evaluasi kondisi harga katalog terbaru, ketersediaan stok, dan masa berlaku Quotation (Opsi C).
     * Mengembalikan rincian perbandingan harga lama (snapshot) vs harga katalog aktif saat ini.
     */
    public function evaluateLiveCatalog(array $quotation, array $items): array
    {
        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $tierModel    = new ProductPriceTierModel();
        $companyModel = new CompanyModel();

        $vendorComp = !empty($quotation['vendor_company_id'])
            ? $companyModel->find((int)$quotation['vendor_company_id'])
            : null;
        $agreedVendorRate = (float)($vendorComp['commission_rate'] ?? get_default_vendor_fee_rate());

        $livePpnRate    = get_ppn_rate();
        $liveShipping   = (float)get_system_setting('default_shipping_amount', 0);
        $today          = date('Y-m-d');
        $isExpired      = !empty($quotation['valid_until']) && $today > (string)$quotation['valid_until'];

        $hasPriceChange  = false;
        $hasUnavailable  = false;
        $changedCount    = 0;
        $unavailableCount = 0;

        $currentSubtotalTotal = 0.0;
        $currentPpnTotal      = 0.0;
        $evaluatedItems       = [];

        foreach ($items as $item) {
            $productId  = (int)($item['product_id'] ?? 0);
            $variantId  = !empty($item['variant_id']) ? (int)$item['variant_id'] : 0;
            $qty        = max(1, (int)($item['qty'] ?? 1));
            $quotedUnit = (float)($item['unit_price'] ?? 0);
            $quotedSub  = (float)($item['subtotal'] ?? ($quotedUnit * $qty));

            $product = $productId > 0 ? $productModel->find($productId) : null;
            $variant = $variantId > 0 ? $variantModel->find($variantId) : null;

            $isAvailable = true;
            $unavailableReason = null;
            $currentStock = 0;

            if (!$product || (($product['status'] ?? 'active') !== 'active')) {
                $isAvailable = false;
                $unavailableReason = 'Produk tidak aktif atau dihapus dari katalog';
            } elseif ($variantId > 0 && (!$variant || (int)($variant['product_id'] ?? 0) !== $productId || (int)($variant['is_active'] ?? 1) !== 1)) {
                $isAvailable = false;
                $unavailableReason = 'Varian produk sudah tidak tersedia';
            } else {
                $currentStock = $variant ? (int)($variant['stock'] ?? 0) : (int)($product['stock'] ?? 0);
                if ($currentStock < $qty) {
                    $isAvailable = false;
                    $unavailableReason = 'Stok tersisa ' . number_format($currentStock) . ' ' . ($product['uom'] ?? ($item['uom'] ?? 'Pcs')) . ' (kurang dari ' . number_format($qty) . ')';
                }
            }

            if ($product) {
                $effectiveRegular = $variant ? (float)$variant['price_regular'] : (float)$product['price_regular'];
                $currentUnitPrice = (float)$tierModel->getPriceForQuantity(
                    $productId,
                    $qty,
                    $effectiveRegular,
                    (float)$product['price_regular']
                );
                $isTaxable = !empty($product['is_taxable']) ? 1 : 0;
                $currentSku = ($variant && !empty($variant['sku'])) ? (string)$variant['sku'] : (string)$product['sku'];
                $currentImage = ($variant && !empty($variant['image_url'])) ? (string)$variant['image_url'] : (string)($product['image_url'] ?? ($item['image_url'] ?? ''));
                $currentMoq = (int)($product['moq'] ?? 1);
                $effectiveFee = ($product['vendor_fee_percent'] !== null && $product['vendor_fee_percent'] !== '')
                    ? (float)$product['vendor_fee_percent']
                    : $agreedVendorRate;
            } else {
                $effectiveRegular = $quotedUnit;
                $currentUnitPrice = $quotedUnit;
                $isTaxable = (int)($item['is_taxable'] ?? 1);
                $currentSku = (string)($item['sku'] ?? '');
                $currentImage = (string)($item['image_url'] ?? '');
                $currentMoq = 1;
                $effectiveFee = $agreedVendorRate;
            }

            $currentSub = round($currentUnitPrice * $qty, 2);
            $currentPpn = $isTaxable ? round($currentSub * ($livePpnRate / 100), 2) : 0.0;
            $priceDiff  = round($currentUnitPrice - $quotedUnit, 2);
            $subDiff    = round($currentSub - $quotedSub, 2);
            $priceChanged = abs($priceDiff) >= 1.0;

            if (!$isAvailable) {
                $hasUnavailable = true;
                $unavailableCount++;
            }
            if ($priceChanged) {
                $hasPriceChange = true;
                $changedCount++;
            }

            $currentSubtotalTotal += $currentSub;
            $currentPpnTotal      += $currentPpn;

            $cartKey = $variantId > 0 ? ($productId . '_' . $variantId) : (string)$productId;

            $evaluatedItems[] = array_merge($item, [
                'cart_key'              => $cartKey,
                'current_regular_price' => $effectiveRegular,
                'current_unit_price'    => $currentUnitPrice,
                'current_subtotal'      => $currentSub,
                'current_ppn'           => $currentPpn,
                'current_is_taxable'    => $isTaxable,
                'current_sku'           => $currentSku,
                'current_image_url'     => $currentImage,
                'current_moq'           => $currentMoq,
                'current_stock'         => $currentStock,
                'vendor_fee_percent'    => $effectiveFee,
                'price_diff'            => $priceDiff,
                'subtotal_diff'         => $subDiff,
                'price_changed'         => $priceChanged,
                'is_available'          => $isAvailable,
                'unavailable_reason'    => $unavailableReason,
            ]);
        }

        $currentGrandTotal = round($currentSubtotalTotal + $currentPpnTotal + $liveShipping, 2);
        $quotedGrandTotal  = (float)($quotation['grand_total'] ?? 0);
        $grandTotalDiff    = round($currentGrandTotal - $quotedGrandTotal, 2);

        $rawStatus = (string)($quotation['status'] ?? 'active');
        if ($rawStatus === 'converted' || !empty($quotation['converted_order_id'])) {
            $effectiveStatus = 'converted';
        } elseif ($rawStatus === 'superseded') {
            $effectiveStatus = 'superseded';
        } elseif ($isExpired) {
            $effectiveStatus = 'expired';
        } elseif ($hasUnavailable) {
            $effectiveStatus = 'unavailable';
        } elseif ($hasPriceChange) {
            $effectiveStatus = 'price_changed';
        } else {
            $effectiveStatus = 'active';
        }

        return [
            'is_expired'          => $isExpired,
            'has_price_change'    => $hasPriceChange,
            'has_unavailable'     => $hasUnavailable,
            'changed_count'       => $changedCount,
            'unavailable_count'   => $unavailableCount,
            'live_ppn_rate'       => $livePpnRate,
            'current_subtotal'    => round($currentSubtotalTotal, 2),
            'current_ppn'         => round($currentPpnTotal, 2),
            'current_shipping'    => $liveShipping,
            'current_grand_total' => $currentGrandTotal,
            'grand_total_diff'    => $grandTotalDiff,
            'effective_status'    => $effectiveStatus,
            'items'               => $evaluatedItems,
        ];
    }
}
