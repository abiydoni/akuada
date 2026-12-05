<?php

namespace App\Controllers;

use App\Models\RfqModel;
use App\Models\RfqItemModel;
use App\Models\CompanyModel;
use App\Models\ProductModel;
use App\Models\UserModel;

class RfqController extends BaseController
{
    public function index()
    {
        $rfqModel = new RfqModel();
        $companyId = session('company_id');
        $role = session('user_role') ?? 'customer';

        $rfqs = $rfqModel->getDetailedRfqs($companyId, $role);

        return view('rfq/index', [
            'title' => 'Daftar Permintaan Penawaran Resmi (RFQ) - AkuAda B2B',
            'rfqs'  => $rfqs,
            'role'  => $role
        ]);
    }

    public function create()
    {
        if (!session('is_logged_in') || session('user_role') !== 'customer' || empty(session('company_id'))) {
            session()->setFlashdata('error', 'Permintaan & Surat Penawaran Harga Resmi (RFQ / Quotation) hanya dapat diajukan oleh perusahaan atau Corporate Buyer yang sudah terdaftar. Silakan daftarkan perusahaan Anda terlebih dahulu.');
            return redirect()->to('/auth/register');
        }

        $companyModel = new CompanyModel();
        $buyerComp = $companyModel->find((int)session('company_id'));
        if (!$buyerComp || (int)($buyerComp['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Data legalitas perusahaan Anda sedang menunggu verifikasi Superadmin AkuAda. Pengajuan & pembukaan Surat Penawaran Harga Resmi baru dapat dilakukan setelah data perusahaan Anda diverifikasi.');
            return redirect()->to('/customer/company-profile');
        }

        $productModel = new ProductModel();

        $vendors = $companyModel->getVendors();
        $products = $productModel->where('status', 'active')->findAll();

        return view('rfq/create', [
            'title'    => 'Buat Permintaan Penawaran Resmi (RFQ) - AkuAda B2B',
            'vendors'  => $vendors,
            'products' => $products
        ]);
    }

    public function store()
    {
        if (!session('is_logged_in') || session('user_role') !== 'customer' || empty(session('company_id'))) {
            session()->setFlashdata('error', 'Permintaan & Surat Penawaran Harga Resmi (RFQ / Quotation) hanya dapat diajukan oleh perusahaan atau Corporate Buyer yang sudah terdaftar. Silakan daftarkan perusahaan Anda terlebih dahulu.');
            return redirect()->to('/auth/register');
        }

        $companyModel = new CompanyModel();
        $buyerComp = $companyModel->find((int)session('company_id'));
        if (!$buyerComp || (int)($buyerComp['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Data legalitas perusahaan Anda sedang menunggu verifikasi Superadmin AkuAda. Pengajuan & pembukaan Surat Penawaran Harga Resmi baru dapat dilakukan setelah data perusahaan Anda diverifikasi.');
            return redirect()->to('/customer/company-profile');
        }

        $title = $this->request->getPost('title');
        $vendorId = $this->request->getPost('vendor_company_id') ?: null;
        $notes = $this->request->getPost('notes');
        $targetDate = $this->request->getPost('target_delivery_date') ?: date('Y-m-d', strtotime('+14 days'));
        $designSpecs = trim((string)$this->request->getPost('design_specs'));

        $designFileBuyer = null;
        $fileDesign = $this->request->getFile('design_file');
        if ($fileDesign && $fileDesign->isValid() && !$fileDesign->hasMoved()) {
            $designFileBuyer = save_validated_public_upload(
                $fileDesign,
                'designs',
                'design_rfq',
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                10
            );
        }
        $designStatus = (!empty($designSpecs) || !empty($designFileBuyer)) ? 'forwarded_to_vendor' : 'none';
        
        $itemNames = $this->request->getPost('item_name') ?? [];
        $qtys = $this->request->getPost('qty') ?? [];
        $uoms = $this->request->getPost('uom') ?? [];
        $targetPrices = $this->request->getPost('target_unit_price') ?? [];
        $itemNotes = $this->request->getPost('item_notes') ?? [];

        $buyerCompanyId = ensure_role_session('customer');
        $rfqNumber = 'RFQ-' . date('Ym') . '-' . sprintf('%04d', rand(100, 9999));
        $now = date('Y-m-d H:i:s');

        $totalEstimate = 0;
        foreach ($qtys as $i => $q) {
            $price = (float)($targetPrices[$i] ?? 0);
            $totalEstimate += ((int)$q * $price);
        }

        $rfqModel = new RfqModel();
        $rfqId = $rfqModel->insert([
            'rfq_number'           => $rfqNumber,
            'customer_company_id'  => $buyerCompanyId,
            'vendor_company_id'    => $vendorId,
            'title'                => $title,
            'notes'                => $notes,
            'target_delivery_date' => $targetDate,
            'status'               => 'submitted',
            'total_estimate'       => $totalEstimate,
            'design_file_buyer'    => $designFileBuyer,
            'design_file_vendor'   => $designFileBuyer,
            'design_specs'         => $designSpecs ?: null,
            'design_status'        => $designStatus,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        $rfqItemModel = new RfqItemModel();
        foreach ($itemNames as $i => $name) {
            if (!empty(trim($name))) {
                $rfqItemModel->insert([
                    'rfq_id'            => $rfqId,
                    'product_id'        => null,
                    'item_name'         => $name,
                    'qty'               => max(1, (int)($qtys[$i] ?? 1)),
                    'uom'               => $uoms[$i] ?? 'Pcs',
                    'target_unit_price' => !empty($targetPrices[$i]) ? (float)$targetPrices[$i] : null,
                    'notes'             => $itemNotes[$i] ?? '',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
        }

        session()->setFlashdata('success', 'Permintaan Penawaran (RFQ) #' . $rfqNumber . ' berhasil dikirim ke vendor!');
        return redirect()->to('/rfq/' . $rfqId);
    }

    public function detail($id)
    {
        $isLoggedIn = !empty(session('is_logged_in')) && !empty(session('user_id'));
        $userRole   = session('user_role') ?: (session('role') ?: '');
        $companyId  = (int)session('company_id');

        if (!$isLoggedIn || !in_array($userRole, ['customer', 'vendor', 'admin'], true)) {
            session()->setFlashdata('error', 'Silakan masuk dengan akun resmi untuk melihat detail RFQ.');
            return redirect()->to('/auth/login');
        }

        $rfqModel = new RfqModel();
        $rfq = $rfqModel->getRfqWithItems($id);

        if (!$rfq) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('RFQ tidak ditemukan');
        }

        if ($userRole === 'customer' && (int)$rfq['customer_company_id'] !== $companyId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk membuka dokumen RFQ ini.');
            return redirect()->to('/customer/rfqs');
        }
        if ($userRole === 'vendor' && !empty($rfq['vendor_company_id']) && (int)$rfq['vendor_company_id'] !== $companyId) {
            session()->setFlashdata('error', 'Dokumen RFQ ini ditujukan untuk vendor lain.');
            return redirect()->to('/vendor/rfqs');
        }

        return view('rfq/detail', [
            'title' => 'Detail RFQ #' . $rfq['rfq_number'] . ' - AkuAda B2B',
            'rfq'   => $rfq
        ]);
    }

    /**
     * Download Surat Penawaran Resmi dari RFQ yang diajukan
     */
    public function quotation($id)
    {
        $isLoggedIn = !empty(session('is_logged_in')) && !empty(session('user_id'));
        $userRole = session('user_role') ?: (session('role') ?: '');
        if (!$isLoggedIn || !in_array($userRole, ['customer', 'admin', 'vendor'], true) || ($userRole === 'customer' && empty(session('company_id')))) {
            session()->setFlashdata('error', 'Surat Penawaran Harga Resmi (Quotation) hanya dapat diakses oleh perusahaan atau Corporate Buyer yang sudah terdaftar. Silakan daftarkan perusahaan Anda terlebih dahulu.');
            return redirect()->to('/auth/register');
        }

        if ($userRole === 'customer') {
            $compCheck = (new CompanyModel())->find((int)session('company_id'));
            if (!$compCheck || (int)($compCheck['is_verified'] ?? 0) !== 1) {
                session()->setFlashdata('error', 'Data legalitas perusahaan Anda sedang menunggu verifikasi Superadmin AkuAda. Surat Penawaran Harga Resmi baru dapat dibuka setelah data perusahaan Anda diverifikasi.');
                return redirect()->to('/customer/company-profile');
            }
        }

        $rfqModel = new RfqModel();
        $rfq = $rfqModel->getRfqWithItems($id);

        if (!$rfq) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('RFQ tidak ditemukan');
        }

        $sessionCompanyId = (int)session('company_id');
        if ($userRole === 'customer' && (int)$rfq['customer_company_id'] !== $sessionCompanyId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk membuka Surat Penawaran RFQ ini.');
            return redirect()->to('/customer/rfqs');
        }
        if ($userRole === 'vendor' && !empty($rfq['vendor_company_id']) && (int)$rfq['vendor_company_id'] !== $sessionCompanyId) {
            session()->setFlashdata('error', 'Surat Penawaran RFQ ini milik vendor lain.');
            return redirect()->to('/vendor/rfqs');
        }

        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($rfq['customer_company_id']);
        $vendor = $rfq['vendor_company_id'] ? $companyModel->find($rfq['vendor_company_id']) : null;

        $quotationItems = [];
        $subtotal = 0;
        $ppnTotal = 0;

        foreach ($rfq['items'] as $item) {
            $unitPrice = (float)($item['offered_unit_price'] ?? $item['target_unit_price'] ?? 0);
            $qty = (int)$item['qty'];
            $itemSubtotal = $unitPrice * $qty;
            $itemPpn = round($itemSubtotal * (get_ppn_rate() / 100), 2);

            $quotationItems[] = [
                'product_id'   => $item['product_id'],
                'name'         => $item['item_name'],
                'sku'          => 'SKU-RFQ-' . str_pad((string)$item['id'], 4, '0', STR_PAD_LEFT),
                'brand'        => 'Custom / Standard',
                'spec_details' => $item['notes'] ?? '',
                'uom'          => $item['uom'] ?? 'Pcs',
                'qty'          => $qty,
                'unit_price'   => $unitPrice,
                'subtotal'     => $itemSubtotal,
                'ppn_amount'   => $itemPpn,
                'vendor_name'  => $vendor['company_name'] ?? 'Mitra Vendor AkuAda',
                'image_url'    => '',
            ];

            $subtotal += $itemSubtotal;
            $ppnTotal += $itemPpn;
        }

        $shippingAmount = (float)get_system_setting('default_shipping_amount', 0);
        $grandTotal = $subtotal + $ppnTotal + $shippingAmount;

        $quotationNumber = 'QUO-RFQ/' . date('Ym', strtotime($rfq['created_at'])) . '/' . str_replace('RFQ-', '', $rfq['rfq_number']);
        $validUntil = date('Y-m-d', strtotime($rfq['created_at'] . ' +14 days'));

        $buyerAddress = '';
        if ($buyer) {
            $addrParts = array_filter([
                $buyer['address'] ?? '',
                $buyer['city'] ?? '',
                $buyer['province'] ?? '',
            ], function($v) { return !empty(trim((string)$v)); });
            
            $buyerAddress = implode(', ', $addrParts);
        }
        if (empty($buyerAddress)) {
            $buyerAddress = 'Alamat kantor / gudang belum dikonfigurasi di Profil Perusahaan';
        }

        $userModel = new UserModel();
        $user = null;
        if (!empty($rfq['user_id'])) {
            $user = $userModel->find($rfq['user_id']);
        } elseif (session('user_id')) {
            $user = $userModel->find(session('user_id'));
        }

        if (!$vendor) {
            $vendor = $companyModel->where('type', 'vendor')->first();
        }
        $vendorDisplayName = $vendor 
            ? ((!empty($vendor['legal_type']) ? $vendor['legal_type'] . ' ' : '') . ($vendor['company_name'] ?? 'Mitra Vendor Pemasok AkuAda'))
            : 'Mitra Vendor Pemasok AkuAda';

        return view('marketplace/quotation', [
            'title'           => 'Surat Penawaran Harga RFQ #' . $rfq['rfq_number'] . ' - AkuAda B2B',
            'quotationNumber' => $quotationNumber,
            'quotationDate'   => date('Y-m-d', strtotime($rfq['created_at'])),
            'validUntil'      => $validUntil,
            'rfqRef'          => $rfq['rfq_number'],
            'items'           => $quotationItems,
            'subtotal'        => $subtotal,
            'ppnTotal'        => $ppnTotal,
            'shippingAmount'  => $shippingAmount,
            'grandTotal'      => $grandTotal,
            'vendor'          => [
                'id'           => $vendor['id'] ?? null,
                'company_name' => $vendorDisplayName,
                'city'         => $vendor['city'] ?? '',
                'province'     => $vendor['province'] ?? '',
                'address'      => $vendor['address'] ?? '',
            ],
            'buyer'           => [
                'company_name' => $buyer['company_name'] ?? 'Perusahaan Pembeli',
                'pic_name'     => $user['name'] ?? ($buyer['pic_name'] ?? 'Bpk/Ibu Pimpinan'),
                'position'     => $user['position'] ?? 'PIC Procurement',
                'phone'        => 'Live Chat Web Resmi (Terverifikasi)',
                'email'        => $buyer['email'] ?? ($user['email'] ?? '-'),
                'address'      => $buyerAddress,
            ],
        ]);
    }
}
