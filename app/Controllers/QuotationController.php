<?php

namespace App\Controllers;

use App\Models\CompanyModel;
use App\Models\OrderModel;
use App\Models\QuotationItemModel;
use App\Models\QuotationModel;
use App\Models\UserModel;

class QuotationController extends BaseController
{
    private function resolveAuthContext(): array
    {
        $isLoggedIn = !empty(session('is_logged_in')) && !empty(session('user_id'));
        $role = (string)(session('user_role') ?: (session('role') ?: ''));
        $companyId = (int)(session('company_id') ?: 0);

        if ($isLoggedIn && !$companyId && $role === 'customer') {
            $u = (new UserModel())->find((int)session('user_id'));
            if ($u && !empty($u['company_id'])) {
                $companyId = (int)$u['company_id'];
            }
        }

        return [
            'is_logged_in' => $isLoggedIn,
            'role'         => $role,
            'user_id'      => (int)(session('user_id') ?: 0),
            'company_id'   => $companyId,
        ];
    }

    private function findAuthorizedQuotation(int $id, array $ctx): ?array
    {
        $quotationModel = new QuotationModel();
        $quotation = $quotationModel->find($id);
        if (!$quotation) {
            return null;
        }

        if ($ctx['role'] === 'admin') {
            return $quotation;
        }

        if ($ctx['role'] === 'customer' && $ctx['company_id'] > 0 && (int)$quotation['customer_company_id'] === $ctx['company_id']) {
            return $quotation;
        }

        return null;
    }

    /**
     * Tampilkan dokumen Surat Penawaran Harga Resmi (Quotation PDF) dari snapshot database
     * sekaligus evaluasi perubahan harga katalog & masa berlaku secara real-time (Opsi C).
     */
    public function view(int $id)
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || !in_array($ctx['role'], ['customer', 'admin'], true)) {
            session()->setFlashdata('error', 'Silakan login sebagai Corporate Buyer terverifikasi untuk melihat Surat Penawaran Resmi.');
            return redirect()->to('/auth/login');
        }

        $quotation = $this->findAuthorizedQuotation($id, $ctx);
        if (!$quotation) {
            session()->setFlashdata('error', 'Dokumen Surat Penawaran tidak ditemukan atau Anda tidak memiliki akses.');
            return redirect()->to($ctx['role'] === 'admin' ? '/admin/quotations' : '/customer/quotations');
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();
        $companyModel   = new CompanyModel();

        $rawItems = $itemModel->where('quotation_id', $id)->orderBy('id', 'ASC')->findAll();
        $vendorComp = !empty($quotation['vendor_company_id'])
            ? $companyModel->find((int)$quotation['vendor_company_id'])
            : null;

        $vendorDisplayName = 'Mitra Vendor Pemasok AkuAda';
        if ($vendorComp && !empty($vendorComp['company_name'])) {
            $vendorDisplayName = ($ctx['role'] === 'admin')
                ? ((!empty($vendorComp['legal_type']) ? $vendorComp['legal_type'] . ' ' : '') . $vendorComp['company_name'])
                : get_company_masked_name((int)$vendorComp['id'], 'vendor');
        }

        $liveCheck = $quotationModel->evaluateLiveCatalog($quotation, $rawItems);

        // Format items untuk tabel PDF (memakai harga snapshot asli pada dokumen)
        $displayItems = [];
        foreach ($liveCheck['items'] as $it) {
            $displayItems[] = [
                'product_id'         => (int)$it['product_id'],
                'variant_id'         => $it['variant_id'],
                'variant_label'      => $it['variant_label'],
                'name'               => $it['product_name'],
                'sku'                => $it['sku'],
                'brand'              => $it['brand'],
                'spec_details'       => $it['spec_details'],
                'uom'                => $it['uom'],
                'qty'                => (int)$it['qty'],
                'unit_price'         => (float)$it['unit_price'],
                'subtotal'           => (float)$it['subtotal'],
                'ppn_amount'         => (float)$it['ppn_amount'],
                'vendor_name'        => $vendorDisplayName,
                'image_url'          => $it['image_url'] ?? '',
                'current_unit_price' => (float)$it['current_unit_price'],
                'current_subtotal'   => (float)$it['current_subtotal'],
                'price_diff'         => (float)$it['price_diff'],
                'price_changed'      => (bool)$it['price_changed'],
                'is_available'       => (bool)$it['is_available'],
                'unavailable_reason' => $it['unavailable_reason'],
            ];
        }

        $convertedOrder = null;
        if (!empty($quotation['converted_order_id'])) {
            $convertedOrder = (new OrderModel())->find((int)$quotation['converted_order_id']);
        }

        $revisionOf = !empty($quotation['revision_of_id'])
            ? $quotationModel->find((int)$quotation['revision_of_id'])
            : null;

        $newerRevision = $quotationModel->where('revision_of_id', $id)
            ->orderBy('id', 'DESC')
            ->first();

        return view('marketplace/quotation', [
            'title'            => 'Surat Penawaran Harga Resmi #' . $quotation['quotation_number'] . ' - AkuAda B2B',
            'quotation'        => $quotation,
            'quotationId'      => (int)$quotation['id'],
            'quotationNumber'  => $quotation['quotation_number'],
            'quotationDate'    => $quotation['quotation_date'],
            'validityDays'     => (int)($quotation['validity_days'] ?? 14),
            'validUntil'       => $quotation['valid_until'],
            'items'            => $displayItems,
            'subtotal'         => (float)$quotation['subtotal'],
            'ppnTotal'         => (float)$quotation['ppn_amount'],
            'ppnRateSnapshot'  => (float)$quotation['ppn_rate'],
            'shippingAmount'   => (float)$quotation['shipping_amount'],
            'grandTotal'       => (float)$quotation['grand_total'],
            'liveCheck'        => $liveCheck,
            'convertedOrder'   => $convertedOrder,
            'revisionOf'       => $revisionOf,
            'newerRevision'    => $newerRevision,
            'viewerRole'       => $ctx['role'],
            'vendor'           => [
                'id'           => $vendorComp['id'] ?? $quotation['vendor_company_id'],
                'company_name' => $vendorDisplayName,
                'city'         => $vendorComp['city'] ?? '',
                'province'     => $vendorComp['province'] ?? '',
            ],
            'buyer'            => [
                'company_name' => $quotation['buyer_company_name'],
                'pic_name'     => $quotation['buyer_pic_name'],
                'position'     => $quotation['buyer_position'],
                'email'        => $quotation['buyer_email'],
                'address'      => $quotation['buyer_address'],
            ],
        ]);
    }

    /**
     * Terbitkan Surat Penawaran Revisi baru dengan harga katalog & masa berlaku terbaru.
     */
    public function revise(int $id)
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || !in_array($ctx['role'], ['customer', 'admin'], true)) {
            return redirect()->to('/auth/login');
        }

        $oldQuotation = $this->findAuthorizedQuotation($id, $ctx);
        if (!$oldQuotation) {
            session()->setFlashdata('error', 'Surat Penawaran tidak ditemukan.');
            return redirect()->to($ctx['role'] === 'admin' ? '/admin/quotations' : '/customer/quotations');
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();

        $oldItems = $itemModel->where('quotation_id', $id)->orderBy('id', 'ASC')->findAll();
        if (empty($oldItems)) {
            session()->setFlashdata('error', 'Item penawaran tidak ditemukan.');
            return redirect()->to('/quotations/view/' . $id);
        }

        $liveCheck = $quotationModel->evaluateLiveCatalog($oldQuotation, $oldItems);
        if ($liveCheck['has_unavailable']) {
            $reasons = [];
            foreach ($liveCheck['items'] as $it) {
                if (!$it['is_available']) {
                    $reasons[] = $it['product_name'] . ' (' . $it['unavailable_reason'] . ')';
                }
            }
            session()->setFlashdata('error', 'Tidak dapat menerbitkan revisi karena sebagian barang tidak tersedia: ' . implode('; ', $reasons));
            return redirect()->to('/quotations/view/' . $id);
        }

        $validityDays = max(1, (int)get_system_setting('inv_quotation_validity_days', 14));
        $newNumber    = $quotationModel->generateQuotationNumber();
        $today        = date('Y-m-d');
        $validUntil   = date('Y-m-d', strtotime('+' . $validityDays . ' days'));

        $newId = $quotationModel->insert([
            'quotation_number'    => $newNumber,
            'revision_of_id'      => $id,
            'customer_company_id' => $oldQuotation['customer_company_id'],
            'vendor_company_id'   => $oldQuotation['vendor_company_id'],
            'created_by_user_id'  => $ctx['user_id'] ?: $oldQuotation['created_by_user_id'],
            'buyer_company_name'  => $oldQuotation['buyer_company_name'],
            'buyer_pic_name'      => $oldQuotation['buyer_pic_name'],
            'buyer_position'      => $oldQuotation['buyer_position'],
            'buyer_email'         => $oldQuotation['buyer_email'],
            'buyer_address'       => $oldQuotation['buyer_address'],
            'quotation_date'      => $today,
            'validity_days'       => $validityDays,
            'valid_until'         => $validUntil,
            'ppn_rate'            => $liveCheck['live_ppn_rate'],
            'subtotal'            => $liveCheck['current_subtotal'],
            'ppn_amount'          => $liveCheck['current_ppn'],
            'shipping_amount'     => $liveCheck['current_shipping'],
            'grand_total'         => $liveCheck['current_grand_total'],
            'status'              => 'active',
        ]);

        foreach ($liveCheck['items'] as $it) {
            $itemModel->insert([
                'quotation_id'  => $newId,
                'product_id'    => (int)$it['product_id'],
                'variant_id'    => !empty($it['variant_id']) ? (int)$it['variant_id'] : null,
                'variant_label' => $it['variant_label'],
                'sku'           => $it['current_sku'] ?: $it['sku'],
                'product_name'  => $it['product_name'],
                'brand'         => $it['brand'],
                'spec_details'  => $it['spec_details'],
                'uom'           => $it['uom'],
                'qty'           => (int)$it['qty'],
                'unit_price'    => (float)$it['current_unit_price'],
                'is_taxable'    => (int)$it['current_is_taxable'],
                'ppn_amount'    => (float)$it['current_ppn'],
                'subtotal'      => (float)$it['current_subtotal'],
                'image_url'     => $it['current_image_url'] ?: $it['image_url'],
            ]);
        }

        if ($oldQuotation['status'] !== 'converted') {
            $quotationModel->update($id, ['status' => 'superseded']);
        }

        session()->setFlashdata('toast', 'Surat Penawaran Revisi #' . $newNumber . ' berhasil diterbitkan sesuai harga katalog terbaru!');
        return redirect()->to('/quotations/view/' . $newId);
    }

    /**
     * Konversi Quotation tersimpan ke Checkout PO.
     * Mengecek harga katalog & stok secara real-time sebelum masuk checkout.
     */
    public function convertToPo(int $id)
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || !in_array($ctx['role'], ['customer', 'admin'], true)) {
            session()->setFlashdata('error', 'Silakan login terlebih dahulu untuk menerbitkan PO dari Surat Penawaran.');
            return redirect()->to('/auth/login');
        }

        $quotation = $this->findAuthorizedQuotation($id, $ctx);
        if (!$quotation) {
            session()->setFlashdata('error', 'Surat Penawaran tidak ditemukan atau Anda tidak memiliki akses.');
            return redirect()->to($ctx['role'] === 'admin' ? '/admin/quotations' : '/customer/quotations');
        }

        if ($quotation['status'] === 'converted' && !empty($quotation['converted_order_id'])) {
            session()->setFlashdata('toast', 'Surat Penawaran ini sudah pernah diterbitkan menjadi PO.');
            $orderPath = $ctx['role'] === 'admin'
                ? '/admin/orders/' . (int)$quotation['converted_order_id']
                : '/customer/orders/' . (int)$quotation['converted_order_id'];
            return redirect()->to($orderPath);
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();
        $rawItems       = $itemModel->where('quotation_id', $id)->orderBy('id', 'ASC')->findAll();

        if (empty($rawItems)) {
            session()->setFlashdata('error', 'Item penawaran kosong.');
            return redirect()->to('/quotations/view/' . $id);
        }

        $liveCheck = $quotationModel->evaluateLiveCatalog($quotation, $rawItems);

        if ($liveCheck['has_unavailable']) {
            $reasons = [];
            foreach ($liveCheck['items'] as $it) {
                if (!$it['is_available']) {
                    $reasons[] = $it['product_name'] . ' (' . $it['unavailable_reason'] . ')';
                }
            }
            session()->setFlashdata('error', 'PO belum dapat diterbitkan karena sebagian barang tidak tersedia atau stok kurang: ' . implode('; ', $reasons));
            return redirect()->to('/quotations/view/' . $id);
        }

        $acceptLatest = $this->request->getPost('accept_latest_price') === '1';
        if (($liveCheck['has_price_change'] || $liveCheck['is_expired']) && !$acceptLatest) {
            session()->setFlashdata('error', 'Terdeteksi perubahan harga katalog atau masa berlaku penawaran telah berakhir. Silakan tinjau tabel perbandingan harga di bawah lalu klik "Lanjut PO dengan Harga Terbaru" atau "Cetak Ulang Revisi".');
            return redirect()->to('/quotations/view/' . $id);
        }

        // Muat item ke session cart menggunakan harga katalog aktif terbaru
        $cart = session('cart') ?? [];
        $selectedKeys = [];

        foreach ($liveCheck['items'] as $it) {
            $cartKey = (string)$it['cart_key'];
            $baseName = (string)$it['product_name'];
            if (!empty($it['variant_label'])) {
                $suffix = ' [' . $it['variant_label'] . ']';
                if (str_ends_with($baseName, $suffix)) {
                    $baseName = substr($baseName, 0, -strlen($suffix));
                }
            }

            $cart[$cartKey] = [
                'cart_key'           => $cartKey,
                'product_id'         => (int)$it['product_id'],
                'variant_id'         => !empty($it['variant_id']) ? (int)$it['variant_id'] : null,
                'variant_label'      => $it['variant_label'],
                'name'               => $baseName,
                'sku'                => $it['current_sku'] ?: $it['sku'],
                'uom'                => $it['uom'],
                'moq'                => (int)$it['current_moq'],
                'vendor_company_id'  => (int)$quotation['vendor_company_id'],
                'image_url'          => $it['current_image_url'] ?: $it['image_url'],
                'regular_price'      => (float)$it['current_regular_price'],
                'qty'                => (int)$it['qty'],
                'unit_price'         => (float)$it['current_unit_price'],
                'ppn_percent'        => (float)$liveCheck['live_ppn_rate'],
                'ppn_amount'         => (float)$it['current_ppn'],
                'subtotal'           => (float)$it['current_subtotal'],
                'vendor_fee_percent' => (float)$it['vendor_fee_percent'],
            ];
            $selectedKeys[] = $cartKey;
        }

        session()->set('cart', $cart);
        session()->set('active_quotation_id', $id);

        if ($liveCheck['has_price_change']) {
            session()->setFlashdata('toast', 'Item dari Penawaran #' . $quotation['quotation_number'] . ' telah dimuat ke Checkout dengan harga katalog terbaru.');
        } else {
            session()->setFlashdata('toast', 'Item dari Penawaran #' . $quotation['quotation_number'] . ' siap diterbitkan menjadi PO.');
        }

        return redirect()->to('/checkout?items=' . implode(',', array_map('urlencode', $selectedKeys)));
    }

    /**
     * Hapus Surat Penawaran dari Riwayat (hanya diizinkan jika belum diterbitkan menjadi PO).
     */
    public function delete(int $id)
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || !in_array($ctx['role'], ['customer', 'admin'], true)) {
            return redirect()->to('/auth/login');
        }

        $backUrl = $ctx['role'] === 'admin' ? '/admin/quotations' : '/customer/quotations';
        $quotation = $this->findAuthorizedQuotation($id, $ctx);
        if (!$quotation) {
            session()->setFlashdata('error', 'Surat Penawaran tidak ditemukan atau Anda tidak memiliki akses.');
            return redirect()->to($backUrl);
        }

        if (($quotation['status'] ?? '') === 'converted' || !empty($quotation['converted_order_id'])) {
            session()->setFlashdata('error', 'Surat Penawaran yang sudah diterbitkan menjadi PO tidak dapat dihapus demi jejak audit transaksi.');
            return redirect()->to($backUrl);
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();

        // Lepaskan tautan revision_of_id pada revisi anak (jika ada)
        $quotationModel->where('revision_of_id', $id)->set(['revision_of_id' => null])->update();
        $itemModel->where('quotation_id', $id)->delete();
        $quotationModel->delete($id);

        session()->setFlashdata('toast', 'Surat Penawaran #' . $quotation['quotation_number'] . ' berhasil dihapus dari riwayat.');
        return redirect()->to($backUrl);
    }

    /**
     * Halaman Riwayat Surat Penawaran (Quotation) di Portal Corporate Buyer.
     */
    public function customerIndex()
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || $ctx['role'] !== 'customer') {
            return redirect()->to('/auth/login');
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();
        $orderModel     = new OrderModel();

        $rows = [];
        if ($ctx['company_id'] > 0) {
            $rows = $quotationModel->where('customer_company_id', $ctx['company_id'])
                ->orderBy('id', 'DESC')
                ->findAll();
        }

        $filter = (string)($this->request->getGet('status') ?? 'all');
        $counts = [
            'all'           => count($rows),
            'active'        => 0,
            'price_changed' => 0,
            'expired'       => 0,
            'converted'     => 0,
        ];

        $enriched = [];
        foreach ($rows as $q) {
            $items = $itemModel->where('quotation_id', $q['id'])->orderBy('id', 'ASC')->findAll();
            $live  = $quotationModel->evaluateLiveCatalog($q, $items);

            $eff = $live['effective_status'];
            if ($eff === 'active') $counts['active']++;
            elseif ($eff === 'price_changed' || $eff === 'unavailable') $counts['price_changed']++;
            elseif ($eff === 'expired') $counts['expired']++;
            elseif ($eff === 'converted') $counts['converted']++;

            $convertedOrder = !empty($q['converted_order_id'])
                ? $orderModel->select('id, po_number, status')->find((int)$q['converted_order_id'])
                : null;

            $q['items']           = $items;
            $q['item_count']      = count($items);
            $q['vendor_masked']   = get_company_masked_name((int)$q['vendor_company_id'], 'vendor');
            $q['live']            = $live;
            $q['effective_status']= $eff;
            $q['converted_order'] = $convertedOrder;

            if ($filter === 'all'
                || ($filter === 'active' && $eff === 'active')
                || ($filter === 'price_changed' && in_array($eff, ['price_changed', 'unavailable'], true))
                || ($filter === 'expired' && $eff === 'expired')
                || ($filter === 'converted' && $eff === 'converted')
            ) {
                $enriched[] = $q;
            }
        }

        return view('customer/quotations', [
            'title'      => 'Riwayat Surat Penawaran (Quotation) - Portal Corporate Buyer',
            'quotations' => $enriched,
            'counts'     => $counts,
            'filter'     => $filter,
        ]);
    }

    /**
     * Halaman Monitoring Riwayat Surat Penawaran (Quotation) di Portal Admin Platform.
     */
    public function adminIndex()
    {
        $ctx = $this->resolveAuthContext();
        if (!$ctx['is_logged_in'] || $ctx['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        $quotationModel = new QuotationModel();
        $itemModel      = new QuotationItemModel();
        $companyModel   = new CompanyModel();
        $orderModel     = new OrderModel();

        $rows = $quotationModel->orderBy('id', 'DESC')->findAll();
        $filter = (string)($this->request->getGet('status') ?? 'all');

        $counts = [
            'all'           => count($rows),
            'active'        => 0,
            'price_changed' => 0,
            'expired'       => 0,
            'converted'     => 0,
        ];

        $vendorCache = [];
        $enriched = [];

        foreach ($rows as $q) {
            $vid = (int)$q['vendor_company_id'];
            if (!isset($vendorCache[$vid])) {
                $vc = $companyModel->find($vid);
                $vendorCache[$vid] = $vc
                    ? ((!empty($vc['legal_type']) ? $vc['legal_type'] . ' ' : '') . $vc['company_name'])
                    : 'Vendor #' . $vid;
            }

            $items = $itemModel->where('quotation_id', $q['id'])->orderBy('id', 'ASC')->findAll();
            $live  = $quotationModel->evaluateLiveCatalog($q, $items);
            $eff   = $live['effective_status'];

            if ($eff === 'active') $counts['active']++;
            elseif ($eff === 'price_changed' || $eff === 'unavailable') $counts['price_changed']++;
            elseif ($eff === 'expired') $counts['expired']++;
            elseif ($eff === 'converted') $counts['converted']++;

            $convertedOrder = !empty($q['converted_order_id'])
                ? $orderModel->select('id, po_number, status')->find((int)$q['converted_order_id'])
                : null;

            $q['items']            = $items;
            $q['item_count']       = count($items);
            $q['vendor_real_name'] = $vendorCache[$vid];
            $q['live']             = $live;
            $q['effective_status'] = $eff;
            $q['converted_order']  = $convertedOrder;

            if ($filter === 'all'
                || ($filter === 'active' && $eff === 'active')
                || ($filter === 'price_changed' && in_array($eff, ['price_changed', 'unavailable'], true))
                || ($filter === 'expired' && $eff === 'expired')
                || ($filter === 'converted' && $eff === 'converted')
            ) {
                $enriched[] = $q;
            }
        }

        return view('admin/quotations', [
            'title'      => 'Riwayat Surat Penawaran (Quotation) - Admin AkuAda',
            'quotations' => $enriched,
            'counts'     => $counts,
            'filter'     => $filter,
        ]);
    }
}
