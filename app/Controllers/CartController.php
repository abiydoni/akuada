<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\ProductPriceTierModel;
use App\Models\ProductVariantModel;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\CompanyModel;
use App\Models\UserModel;

class CartController extends BaseController
{
    public function index()
    {
        $cart = session('cart') ?? [];
        $subtotal = 0;
        $ppnTotal = 0;

        $companyModel = new CompanyModel();
        $vendorIds = [];
        foreach ($cart as $item) {
            $vid = (int)($item['vendor_company_id'] ?? 0);
            if ($vid > 0) {
                $vendorIds[] = $vid;
            }
            $subtotal += $item['subtotal'];
            $ppnTotal += round($item['subtotal'] * (get_ppn_rate() / 100), 2);
        }

        $vendorMap = [];
        $uniqueVendorIds = array_values(array_unique($vendorIds));
        if (!empty($uniqueVendorIds)) {
            $vendors = $companyModel->whereIn('id', $uniqueVendorIds)->findAll();
            foreach ($vendors as $v) {
                $vendorMap[(int)$v['id']] = $v;
            }
        }

        // Kelompokkan item keranjang berdasarkan vendor agar pengiriman & checkout PO terpisah per vendor
        $groupedCart = [];
        foreach ($cart as $cartKey => $item) {
            $vid = (int)($item['vendor_company_id'] ?? 0);
            if (!isset($groupedCart[$vid])) {
                $vData = $vendorMap[$vid] ?? null;
                $groupedCart[$vid] = [
                    'vendor_id'   => $vid,
                    'vendor_name' => is_admin_session()
                        ? ($vData ? ((!empty($vData['legal_type']) ? $vData['legal_type'] . ' ' : '') . $vData['company_name']) : 'Mitra Vendor AkuAda')
                        : get_company_masked_name($vid, 'vendor'),
                    'vendor_city' => $vData['city'] ?? 'Indonesia',
                    'is_verified' => !empty($vData['is_verified']),
                    'items'       => [],
                ];
            }
            $groupedCart[$vid]['items'][$cartKey] = $item;
        }

        $shippingAmount = (float)get_system_setting('default_shipping_amount', 0);
        $grandTotal = $subtotal + $ppnTotal + $shippingAmount;

        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->response->setHeader('Pragma', 'no-cache');

        return view('marketplace/cart', [
            'title'          => 'Keranjang Pengadaan PO - AkuAda B2B',
            'cart'           => $cart,
            'groupedCart'    => $groupedCart,
            'subtotal'       => $subtotal,
            'ppnTotal'       => $ppnTotal,
            'shippingAmount' => $shippingAmount,
            'grandTotal'     => $grandTotal,
        ]);
    }

    public function add()
    {
        $productId = (int)$this->request->getPost('product_id');
        $variantId = (int)($this->request->getPost('variant_id') ?? 0);
        $qty = max(1, (int)$this->request->getPost('qty'));

        $productModel = new ProductModel();
        $product = $productModel->find($productId);

        if (!$product || ($product['status'] ?? 'active') !== 'active') {
            session()->setFlashdata('error', 'Produk tidak ditemukan atau sedang tidak aktif.');
            return redirect()->back();
        }

        // Resolve product variant if applicable
        $variantModel = new ProductVariantModel();
        $variant = null;
        if ($variantId > 0) {
            $variant = $variantModel->where('id', $variantId)
                                    ->where('product_id', $productId)
                                    ->where('is_active', 1)
                                    ->first();
            if (!$variant) {
                session()->setFlashdata('error', 'Varian produk yang dipilih tidak tersedia.');
                return redirect()->back();
            }
        } else {
            $activeVariants = $variantModel->getByProduct($productId, true);
            if (!empty($activeVariants)) {
                $variant = $activeVariants[0];
                $variantId = (int)$variant['id'];
            }
        }

        // MOQ check
        if ($qty < $product['moq']) {
            session()->setFlashdata('error', 'Jumlah pesanan minimal (MOQ) adalah ' . $product['moq'] . ' ' . $product['uom']);
            return redirect()->back();
        }

        // Stock check
        $availableStock = $variant ? (int)($variant['stock'] ?? 0) : (int)($product['stock'] ?? 0);
        if ($availableStock <= 0) {
            session()->setFlashdata('error', 'Maaf, stok barang ini sedang habis.');
            return redirect()->back();
        }
        if ($qty > $availableStock) {
            session()->setFlashdata('error', 'Stok tersedia hanya ' . number_format($availableStock) . ' ' . $product['uom'] . '. Silakan sesuaikan jumlah pesanan.');
            return redirect()->back();
        }

        $effectiveRegularPrice = $variant ? (float)$variant['price_regular'] : (float)$product['price_regular'];
        $effectiveSku = ($variant && !empty($variant['sku'])) ? $variant['sku'] : $product['sku'];
        $effectiveImage = ($variant && !empty($variant['image_url'])) ? $variant['image_url'] : $product['image_url'];
        $variantLabel = $variant ? (string)$variant['variant_label'] : null;

        // Calculate Tier Pricing (preserving discount ratio for variants with custom prices)
        $tierModel = new ProductPriceTierModel();
        $unitPrice = $tierModel->getPriceForQuantity($productId, $qty, $effectiveRegularPrice, (float)$product['price_regular']);

        $ppnRate = get_ppn_rate();
        $ppnAmount = $product['is_taxable'] ? round($unitPrice * $qty * ($ppnRate / 100), 2) : 0;
        $subtotal = $unitPrice * $qty;

        // Get vendor company agreed commission rate
        $companyModel = new CompanyModel();
        $vendorComp = $companyModel->find($product['vendor_company_id']);
        $agreedRate = (float)($vendorComp['commission_rate'] ?? get_default_vendor_fee_rate());
        $effectiveFee = ($product['vendor_fee_percent'] !== null && $product['vendor_fee_percent'] !== '') 
            ? (float)$product['vendor_fee_percent'] 
            : $agreedRate;

        $cart = session('cart') ?? [];
        $cartKey = $variantId > 0 ? ($productId . '_' . $variantId) : (string)$productId;

        $cart[$cartKey] = [
            'cart_key'           => $cartKey,
            'product_id'         => $productId,
            'variant_id'         => $variantId > 0 ? $variantId : null,
            'variant_label'      => $variantLabel,
            'name'               => $product['name'],
            'sku'                => $effectiveSku,
            'uom'                => $product['uom'],
            'moq'                => $product['moq'],
            'vendor_company_id'  => $product['vendor_company_id'],
            'image_url'          => $effectiveImage,
            'regular_price'      => $effectiveRegularPrice,
            'qty'                => $qty,
            'unit_price'         => $unitPrice,
            'ppn_percent'        => $ppnRate,
            'ppn_amount'         => $ppnAmount,
            'subtotal'           => $subtotal,
            'vendor_fee_percent' => $effectiveFee,
        ];

        session()->set('cart', $cart);

        $redirectTo = trim((string)($this->request->getPost('redirect_to') ?? ''));
        if ($redirectTo === 'quotation') {
            return redirect()->to('/cart/quotation?items=' . urlencode($cartKey));
        }

        session()->setFlashdata('toast', 'Barang' . ($variantLabel ? ' (' . $variantLabel . ')' : '') . ' ditambahkan ke Keranjang Pengadaan PO!');
        return redirect()->to('/cart');
    }

    public function update()
    {
        $cartKey = (string)($this->request->getPost('cart_key') ?? $this->request->getPost('product_id') ?? '');
        $qty = max(1, (int)$this->request->getPost('qty'));

        $cart = session('cart') ?? [];
        if ($cartKey === '' || !isset($cart[$cartKey])) {
            return redirect()->to('/cart');
        }

        $productId = (int)($cart[$cartKey]['product_id'] ?? $cartKey);
        $variantId = (int)($cart[$cartKey]['variant_id'] ?? 0);

        $productModel = new ProductModel();
        $product = $productModel->find($productId);

        if (!$product || ($product['status'] ?? 'active') !== 'active') {
            unset($cart[$cartKey]);
            session()->set('cart', $cart);
            session()->setFlashdata('error', 'Produk sudah tidak tersedia dan telah dihapus dari keranjang.');
            return redirect()->to('/cart');
        }

        if ($qty < $product['moq']) {
            session()->setFlashdata('error', 'Minimal order (MOQ) untuk barang ini adalah ' . $product['moq'] . ' ' . $product['uom']);
            return redirect()->to('/cart');
        }

        $effectiveRegularPrice = (float)$product['price_regular'];
        $availableStock = (int)($product['stock'] ?? 0);
        if ($variantId > 0) {
            $variantModel = new ProductVariantModel();
            $variant = $variantModel->where('id', $variantId)
                                    ->where('product_id', $productId)
                                    ->where('is_active', 1)
                                    ->first();
            if (!$variant) {
                session()->setFlashdata('error', 'Varian produk sudah tidak tersedia.');
                return redirect()->to('/cart');
            }
            $effectiveRegularPrice = (float)$variant['price_regular'];
            $availableStock = (int)($variant['stock'] ?? 0);
        }

        if ($qty > $availableStock) {
            session()->setFlashdata('error', 'Jumlah melebihi stok tersedia (' . number_format($availableStock) . ' ' . $product['uom'] . ').');
            return redirect()->to('/cart');
        }

        $tierModel = new ProductPriceTierModel();
        $unitPrice = $tierModel->getPriceForQuantity($productId, $qty, $effectiveRegularPrice, (float)$product['price_regular']);

        $ppnRate = get_ppn_rate();
        $ppnAmount = $product['is_taxable'] ? round($unitPrice * $qty * ($ppnRate / 100), 2) : 0;
        $subtotal = $unitPrice * $qty;

        $cart[$cartKey]['qty'] = $qty;
        $cart[$cartKey]['unit_price'] = $unitPrice;
        $cart[$cartKey]['ppn_amount'] = $ppnAmount;
        $cart[$cartKey]['subtotal'] = $subtotal;

        session()->set('cart', $cart);
        session()->setFlashdata('toast', 'Jumlah pesanan berhasil diperbarui!');
        return redirect()->to('/cart');
    }

    public function remove($cartKey)
    {
        $cart = session('cart') ?? [];
        unset($cart[(string)$cartKey]);
        if (is_numeric($cartKey)) {
            unset($cart[(int)$cartKey]);
        }
        session()->set('cart', $cart);
        session()->setFlashdata('toast', 'Barang dihapus dari keranjang.');
        return redirect()->to('/cart');
    }

    /**
     * Generate & Download Surat Penawaran Harga Resmi (Official B2B Quotation)
     * Dibuat otomatis berdasarkan item-item yang dipilih oleh Buyer di keranjang.
     * Hanya dapat diakses oleh perusahaan atau buyer yang sudah terdaftar.
     */
    public function quotation()
    {
        $isLoggedIn = !empty(session('is_logged_in')) && !empty(session('user_id'));
        $userRole = session('user_role') ?: (session('role') ?: '');
        $companyModel = new CompanyModel();
        $userModel = new UserModel();

        $buyerCompanyId = (int)(session('company_id') ?: 0);
        if (!$buyerCompanyId && $isLoggedIn) {
            $u = $userModel->find(session('user_id'));
            if ($u && !empty($u['company_id'])) {
                $buyerCompanyId = (int)$u['company_id'];
            }
        }
        $registeredCompany = $buyerCompanyId ? $companyModel->find($buyerCompanyId) : null;

        if (!$isLoggedIn || !in_array($userRole, ['customer', 'admin'], true) || ($userRole === 'customer' && !$registeredCompany)) {
            session()->setFlashdata('error', 'Surat Penawaran Harga Resmi (Quotation) hanya dapat dibuat oleh perusahaan atau Corporate Buyer yang sudah terdaftar. Silakan daftarkan perusahaan Anda terlebih dahulu.');
            return redirect()->to('/auth/register');
        }

        if ($userRole === 'customer' && (int)($registeredCompany['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Data legalitas perusahaan Anda sedang menunggu verifikasi Superadmin AkuAda. Surat Penawaran Harga Resmi (Quotation) & Kontrak Kerjasama baru dapat dibuka setelah data perusahaan Anda resmi diverifikasi.');
            return redirect()->to('/customer/company-profile');
        }

        $cart = session('cart') ?? [];
        if (empty($cart)) {
            session()->setFlashdata('error', 'Keranjang pengadaan Anda masih kosong. Silakan tambahkan barang terlebih dahulu.');
            return redirect()->to('/cart');
        }

        // Selected items can come from POST (array selected_items) or GET (comma-separated string or array)
        $selectedIds = $this->request->getPost('selected_items') ?? $this->request->getGet('items');
        if (is_string($selectedIds)) {
            $selectedIds = explode(',', $selectedIds);
        }
        $selectedIds = is_array($selectedIds) ? array_map('strval', array_filter($selectedIds, static fn($v) => $v !== '' && $v !== null)) : [];

        // Filter cart items
        $quotationItems = [];
        $subtotal = 0;
        $ppnTotal = 0;

        $companyModel = new CompanyModel();
        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $tierModel    = new ProductPriceTierModel();
        $ppnRate      = get_ppn_rate();

        $vendorList = [];
        $vendorIdSet = [];
        $selectedCartKeys = [];
        $primaryVendor = null;

        foreach ($cart as $cartKey => $item) {
            if (empty($selectedIds) || in_array((string)$cartKey, $selectedIds, true)) {
                $itemVendorId = (int)($item['vendor_company_id'] ?? 0);
                $vendorIdSet[$itemVendorId] = true;
                $selectedCartKeys[] = (string)$cartKey;

                $vendorName = 'Mitra Pemasok AkuAda';
                if (!empty($item['vendor_company_id'])) {
                    $vComp = $companyModel->find($item['vendor_company_id']);
                    if ($vComp && !empty($vComp['company_name'])) {
                        $vendorName = ($userRole === 'admin')
                            ? ((!empty($vComp['legal_type']) ? $vComp['legal_type'] . ' ' : '') . $vComp['company_name'])
                            : get_company_masked_name((int)$vComp['id'], 'vendor');
                        if (!$primaryVendor) {
                            $primaryVendor = $vComp;
                        }
                        $vendorList[$vComp['id']] = $vendorName;
                    }
                }

                $actualProductId = (int)($item['product_id'] ?? $cartKey);
                $variantId = !empty($item['variant_id']) ? (int)$item['variant_id'] : 0;
                $qty = max(1, (int)$item['qty']);

                $pData = $productModel->find($actualProductId);
                $vData = $variantId > 0 ? $variantModel->find($variantId) : null;

                $brand = $pData['brand'] ?? 'Generic';
                $spec = $pData['spec_details'] ?? '';
                $isTaxable = $pData ? (!empty($pData['is_taxable']) ? 1 : 0) : 1;

                // Pastikan snapshot penawaran memakai harga katalog aktif saat ini
                if ($pData) {
                    $effectiveRegular = $vData ? (float)$vData['price_regular'] : (float)$pData['price_regular'];
                    $unitPrice = (float)$tierModel->getPriceForQuantity(
                        $actualProductId,
                        $qty,
                        $effectiveRegular,
                        (float)$pData['price_regular']
                    );
                } else {
                    $unitPrice = (float)$item['unit_price'];
                }

                $itemSubtotal = round($unitPrice * $qty, 2);
                $itemPpn = $isTaxable ? round($itemSubtotal * ($ppnRate / 100), 2) : 0.0;
                $displayName = $item['name'] . (!empty($item['variant_label']) ? ' [' . $item['variant_label'] . ']' : '');

                $quotationItems[] = [
                    'product_id'    => $actualProductId,
                    'variant_id'    => $variantId > 0 ? $variantId : null,
                    'variant_label' => $item['variant_label'] ?? null,
                    'name'          => $displayName,
                    'sku'           => ($vData && !empty($vData['sku'])) ? $vData['sku'] : ($item['sku'] ?? ($pData['sku'] ?? '')),
                    'brand'         => $brand,
                    'spec_details'  => $spec,
                    'uom'           => $item['uom'] ?? ($pData['uom'] ?? 'Pcs'),
                    'qty'           => $qty,
                    'unit_price'    => $unitPrice,
                    'is_taxable'    => $isTaxable,
                    'subtotal'      => $itemSubtotal,
                    'ppn_amount'    => $itemPpn,
                    'vendor_name'   => $vendorName,
                    'image_url'     => ($vData && !empty($vData['image_url'])) ? $vData['image_url'] : ($item['image_url'] ?? ($pData['image_url'] ?? '')),
                ];

                $subtotal += $itemSubtotal;
                $ppnTotal += $itemPpn;
            }
        }

        if (empty($quotationItems)) {
            session()->setFlashdata('error', 'Pilih minimal satu barang di keranjang untuk membuat Surat Penawaran Resmi.');
            return redirect()->to('/cart');
        }

        if (count($vendorIdSet) > 1) {
            session()->setFlashdata('error', 'Surat Penawaran Harga Resmi (Quotation) hanya dapat diterbitkan untuk 1 Mitra Vendor per dokumen agar item dan harga sesuai dengan PO. Silakan pilih item dari 1 vendor saja di keranjang.');
            return redirect()->to('/cart');
        }

        $shippingAmount = (float)get_system_setting('default_shipping_amount', 0);
        $grandTotal = $subtotal + $ppnTotal + $shippingAmount;

        // Buyer Info dari tabel companies & session
        $buyer = null;
        $buyerCompanyId = (int)(session('company_id') ?: 0);
        if (!$buyerCompanyId && session('user_id')) {
            $userModel = new UserModel();
            $u = $userModel->find(session('user_id'));
            if ($u && !empty($u['company_id'])) {
                $buyerCompanyId = (int)$u['company_id'];
            }
        }
        if ($buyerCompanyId) {
            $buyer = $companyModel->find($buyerCompanyId);
        }

        $userModel = new UserModel();
        $user = session('user_id') ? $userModel->find(session('user_id')) : null;

        $buyerName = $this->request->getPost('buyer_company_name') 
            ?: ($buyer['company_name'] ?? session('company_name') ?? 'Perusahaan Pembeli');

        // Nama & Gelar Penandatangan diambil murni dari tabel users.name (atau companies.pic_name)
        $picName = $this->request->getPost('buyer_pic_name') 
            ?: ($user['name'] ?? ($buyer['pic_name'] ?? session('user_name') ?? 'Bpk/Ibu Pimpinan'));

        // Jabatan Penandatangan diambil murni dari tabel users.position
        $picPosition = $this->request->getPost('buyer_position') 
            ?: ($user['position'] ?? 'PIC Procurement');

        // Email Pemesan diambil murni dari tabel companies atau tabel users
        $buyerEmail = $this->request->getPost('buyer_email') 
            ?: ($buyer['email'] ?? ($user['email'] ?? session('user_email') ?? '-'));

        // Alamat Pengiriman Kebutuhan: ambil data riil dari tabel companies (address, city, province)
        $buyerAddress = '';
        if ($buyer) {
            $addrParts = array_filter([
                $buyer['address'] ?? '',
                $buyer['city'] ?? '',
                $buyer['province'] ?? '',
            ], function($v) { return !empty(trim((string)$v)); });
            
            $buyerAddress = implode(', ', $addrParts);
        }

        // Jika di profil belum ada alamat, gunakan alamat pengiriman terakhir dari tabel orders
        if (empty($buyerAddress) && !empty($buyer['id'])) {
            $orderModel = new OrderModel();
            $lastOrder = $orderModel->where('customer_company_id', $buyer['id'])
                                   ->where('shipping_address IS NOT NULL')
                                   ->where("shipping_address != ''")
                                   ->orderBy('id', 'DESC')
                                   ->first();
            if ($lastOrder && !empty($lastOrder['shipping_address'])) {
                $buyerAddress = $lastOrder['shipping_address'];
            }
        }

        if ($this->request->getPost('buyer_address')) {
            $buyerAddress = trim((string)$this->request->getPost('buyer_address'));
        }

        if (empty($buyerAddress)) {
            $buyerAddress = 'Alamat kantor / gudang belum dikonfigurasi di Profil Perusahaan (Silakan lengkapi di Menu Profil Legalitas)';
        }

        if (!$primaryVendor) {
            $primaryVendor = $companyModel->where('type', 'vendor')->first();
        }
        $primaryVendorId = (int)($primaryVendor['id'] ?? (array_key_first($vendorIdSet) ?: 0));

        // Simpan snapshot Surat Penawaran Resmi ke tabel quotations & quotation_items (Opsi C)
        $quotationModel     = new \App\Models\QuotationModel();
        $quotationItemModel = new \App\Models\QuotationItemModel();

        // Deduplikasi otomatis: jika sudah ada penawaran aktif & identik, buka kembali yang ada
        $existingQuotation = $quotationModel->findIdenticalActiveQuotation(
            $buyerCompanyId > 0 ? $buyerCompanyId : null,
            $primaryVendorId,
            session('user_id') ? (int)session('user_id') : null,
            $quotationItems,
            round($grandTotal, 2),
            (float)$ppnRate,
            round($shippingAmount, 2)
        );

        if ($existingQuotation) {
            session()->setFlashdata('toast', 'Menampilkan Surat Penawaran Resmi #' . $existingQuotation['quotation_number'] . ' yang sudah tersedia untuk item & harga yang sama.');
            return redirect()->to('/quotations/view/' . $existingQuotation['id']);
        }

        $validityDays    = max(1, (int)get_system_setting('inv_quotation_validity_days', 14));
        $quotationNumber = $quotationModel->generateQuotationNumber();
        $quotationDate   = date('Y-m-d');
        $validUntil      = date('Y-m-d', strtotime('+' . $validityDays . ' days'));

        $quotationId = $quotationModel->insert([
            'quotation_number'    => $quotationNumber,
            'revision_of_id'      => null,
            'customer_company_id' => $buyerCompanyId > 0 ? $buyerCompanyId : null,
            'vendor_company_id'   => $primaryVendorId,
            'created_by_user_id'  => session('user_id') ? (int)session('user_id') : null,
            'buyer_company_name'  => $buyerName,
            'buyer_pic_name'      => $picName,
            'buyer_position'      => $picPosition,
            'buyer_email'         => $buyerEmail,
            'buyer_address'       => $buyerAddress,
            'quotation_date'      => $quotationDate,
            'validity_days'       => $validityDays,
            'valid_until'         => $validUntil,
            'ppn_rate'            => $ppnRate,
            'subtotal'            => round($subtotal, 2),
            'ppn_amount'          => round($ppnTotal, 2),
            'shipping_amount'     => round($shippingAmount, 2),
            'grand_total'         => round($grandTotal, 2),
            'status'              => 'active',
        ]);

        foreach ($quotationItems as $qItem) {
            $quotationItemModel->insert([
                'quotation_id'  => $quotationId,
                'product_id'    => (int)$qItem['product_id'],
                'variant_id'    => $qItem['variant_id'],
                'variant_label' => $qItem['variant_label'],
                'sku'           => $qItem['sku'],
                'product_name'  => $qItem['name'],
                'brand'         => $qItem['brand'],
                'spec_details'  => $qItem['spec_details'],
                'uom'           => $qItem['uom'],
                'qty'           => (int)$qItem['qty'],
                'unit_price'    => (float)$qItem['unit_price'],
                'is_taxable'    => (int)($qItem['is_taxable'] ?? 1),
                'ppn_amount'    => (float)$qItem['ppn_amount'],
                'subtotal'      => (float)$qItem['subtotal'],
                'image_url'     => $qItem['image_url'],
            ]);
        }

        // Redirect (PRG) agar refresh halaman cetak PDF tidak menggandakan record penawaran
        return redirect()->to('/quotations/view/' . $quotationId);
    }

    public function checkout()
    {
        $fullCart = session('cart') ?? [];
        if (empty($fullCart)) {
            session()->setFlashdata('error', 'Keranjang pengadaan Anda masih kosong.');
            return redirect()->to('/');
        }

        // Filter hanya item yang dicentang dari halaman /cart (jika parameter items dikirim)
        $itemsParam = $this->request->getGet('items');
        $cart = $fullCart;
        if ($itemsParam !== null && trim((string)$itemsParam) !== '') {
            $selectedKeys = array_values(array_filter(array_map('trim', explode(',', (string)$itemsParam)), static fn($v) => $v !== ''));
            $cart = [];
            foreach ($fullCart as $k => $item) {
                if (in_array((string)$k, $selectedKeys, true)) {
                    $cart[$k] = $item;
                }
            }
            if (empty($cart)) {
                session()->setFlashdata('error', 'Silakan pilih minimal 1 barang di keranjang untuk melanjutkan ke Checkout PO.');
                return redirect()->to('/cart');
            }
            session()->set('checkout_selected_items', array_map('strval', array_keys($cart)));
        } else {
            session()->remove('checkout_selected_items');
        }

        // Pastikan checkout hanya untuk 1 vendor karena pengiriman & PO terpisah per vendor
        $vendorIdsInCheckout = array_values(array_unique(array_map(
            static fn($it) => (int)($it['vendor_company_id'] ?? 0),
            $cart
        )));
        if (count($vendorIdsInCheckout) > 1) {
            session()->setFlashdata('error', 'Checkout hanya dapat dilakukan untuk 1 vendor per PO karena pengiriman & surat jalan (BAST) berbeda tiap vendor. Silakan centang item dari 1 vendor saja atau klik "Checkout Vendor Ini".');
            return redirect()->to('/cart');
        }

        $companyModel = new CompanyModel();
        $checkoutVendor = !empty($vendorIdsInCheckout[0]) ? $companyModel->find($vendorIdsInCheckout[0]) : null;

        $subtotal = 0;
        $ppnTotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['subtotal'];
            $ppnTotal += round($item['subtotal'] * (get_ppn_rate() / 100), 2);
        }
        $shippingAmount = (float)get_system_setting('default_shipping_amount', 0);
        $grandTotal = $subtotal + $ppnTotal + $shippingAmount;

        // Identify buyer company from session
        $isLoggedInCustomer = !empty(session('user_id')) && (session('user_role') === 'customer' || session('role') === 'customer');
        $buyerCompanyId = $isLoggedInCustomer ? (int)session('company_id') : null;
        $buyerCompany = null;
        $hasCompany = false;
        $isVerified = false;

        $defaultCreditLimit = (float)get_system_setting('default_credit_limit', 100000000);
        $maxUnpaidLimit = get_max_unpaid_notes_limit();
        $unpaidNotesCount = 0;
        $remainingNotes = $maxUnpaidLimit;
        $creditLimit = $defaultCreditLimit;
        $creditUsed = 0.0;
        $availableCredit = $defaultCreditLimit;
        $isNotesSufficient = true;
        $isAmountSufficient = true;
        $isSufficientCredit = true;

        if ($buyerCompanyId) {
            $buyerCompany = $companyModel->find($buyerCompanyId);
            if ($buyerCompany && $buyerCompany['type'] === 'buyer') {
                $hasCompany = true;
            }
        }

        $topCheck = get_buyer_top_eligibility($buyerCompany, $grandTotal);
        $isVerified         = $topCheck['is_verified'];
        $isTopApproved      = $topCheck['top_approved'];
        $hasOverdue         = $topCheck['has_overdue'];
        $overdueCount       = $topCheck['overdue_count'];
        $maxUnpaidLimit     = $topCheck['max_notes'];
        $unpaidNotesCount   = $topCheck['unpaid_notes'];
        $remainingNotes     = $topCheck['remaining_notes'];
        $creditLimit        = $topCheck['credit_limit'];
        $creditUsed         = $topCheck['credit_used'];
        $availableCredit    = $topCheck['available_credit'];
        $isNotesSufficient  = $topCheck['is_notes_sufficient'];
        $isAmountSufficient = $topCheck['is_amount_sufficient'];
        $isSufficientCredit = $topCheck['eligible'];
        $canOverlimit       = $topCheck['can_overlimit'];

        $isRegistered = $isVerified;

        // Alamat pengiriman kantor dibuat default sesuai alamat lengkap resmi buyer
        $defaultShippingAddress = $topCheck['official_address'];
        if (empty($defaultShippingAddress) && !empty($buyerCompanyId)) {
            $orderModel = new OrderModel();
            $lastOrder = $orderModel->where('customer_company_id', $buyerCompanyId)
                                   ->where('shipping_address IS NOT NULL')
                                   ->where("shipping_address != ''")
                                   ->orderBy('id', 'DESC')
                                   ->first();
            if ($lastOrder && !empty($lastOrder['shipping_address'])) {
                $defaultShippingAddress = $lastOrder['shipping_address'];
            }
        }

        return view('marketplace/checkout', [
            'title'                  => 'Checkout Pengadaan B2B - AkuAda',
            'cart'                   => $cart,
            'checkoutVendor'         => $checkoutVendor,
            'subtotal'               => $subtotal,
            'ppnTotal'               => $ppnTotal,
            'shippingAmount'         => $shippingAmount,
            'grandTotal'             => $grandTotal,
            'buyerCompany'           => $buyerCompany,
            'hasCompany'             => $hasCompany,
            'isVerified'             => $isVerified,
            'isTopApproved'          => $isTopApproved,
            'hasOverdue'             => $hasOverdue,
            'overdueCount'           => $overdueCount,
            'topCheck'               => $topCheck,
            'isRegistered'           => $isRegistered,
            'defaultShippingAddress' => $defaultShippingAddress,
            'officialAddress'        => $topCheck['official_address'],
            'maxUnpaidLimit'         => $maxUnpaidLimit,
            'unpaidNotesCount'       => $unpaidNotesCount,
            'remainingNotes'         => $remainingNotes,
            'creditLimit'            => $creditLimit,
            'creditUsed'             => $creditUsed,
            'availableCredit'        => $availableCredit,
            'isNotesSufficient'      => $isNotesSufficient,
            'isAmountSufficient'     => $isAmountSufficient,
            'isSufficientCredit'     => $isSufficientCredit,
            'canOverlimit'           => $canOverlimit,
        ]);
    }

    public function processCheckout()
    {
        $fullCart = session('cart') ?? [];
        if (empty($fullCart)) {
            return redirect()->to('/');
        }

        $selectedKeys = session('checkout_selected_items');
        if (!empty($selectedKeys) && is_array($selectedKeys)) {
            $cart = [];
            foreach ($fullCart as $k => $item) {
                if (in_array((string)$k, $selectedKeys, true)) {
                    $cart[$k] = $item;
                }
            }
            if (empty($cart)) {
                session()->setFlashdata('error', 'Barang yang dipilih sudah tidak tersedia di keranjang.');
                return redirect()->to('/cart');
            }
        } else {
            $cart = $fullCart;
        }

        // Validasi ketat server-side: 1 PO hanya untuk 1 vendor (pengiriman terpisah)
        $vendorIdsInOrder = array_values(array_unique(array_map(
            static fn($it) => (int)($it['vendor_company_id'] ?? 0),
            $cart
        )));
        if (count($vendorIdsInOrder) > 1) {
            session()->setFlashdata('error', 'Checkout gagal: tidak dapat menggabungkan barang dari vendor berbeda dalam 1 PO karena pengiriman berbeda. Silakan checkout per vendor dari halaman keranjang.');
            return redirect()->to('/cart');
        }

        $poNumber = $this->request->getPost('po_number') ?: generate_unique_number('PO');
        $rawPaymentMethod = trim((string)($this->request->getPost('payment_method') ?: 'bank_va'));
        $allowedTopTerms = function_exists('get_allowed_top_terms') ? get_allowed_top_terms() : [14, 30, 60, 90];
        $allowedPaymentMethods = ['bank_va', 'overlimit_top'];
        foreach ($allowedTopTerms as $termDays) {
            $allowedPaymentMethods[] = 'top_' . (int)$termDays;
        }
        if (!in_array($rawPaymentMethod, $allowedPaymentMethods, true)) {
            session()->setFlashdata('error', 'Metode pembayaran tidak valid. Silakan pilih metode pembayaran yang tersedia.');
            return redirect()->to('/checkout');
        }
        $paymentMethod = $rawPaymentMethod;
        $taxInvoiceRequired = $this->request->getPost('tax_invoice_required') ? 1 : 0;
        $customerNotes = $this->request->getPost('customer_notes');
        $shippingAddress = trim((string)$this->request->getPost('shipping_address'));
        $designSpecs = trim((string)$this->request->getPost('design_specs'));

        $isLoggedInCustomer = !empty(session('user_id')) && (session('user_role') === 'customer' || session('role') === 'customer');
        $buyerCompanyId = $isLoggedInCustomer ? (int)session('company_id') : null;
        $companyModel = new CompanyModel();
        $buyerCompany = null;
        $hasCompany = false;
        $isVerified = false;

        if ($buyerCompanyId) {
            $buyerCompany = $companyModel->find($buyerCompanyId);
            if ($buyerCompany && $buyerCompany['type'] === 'buyer') {
                $hasCompany = true;
                $isVerified = ((int)$buyerCompany['is_verified'] === 1);
            }
        }

        // Fallback default alamat pengiriman kantor jika kosong
        if (empty($shippingAddress) && $buyerCompany) {
            $addrParts = array_filter([
                $buyerCompany['address'] ?? '',
                $buyerCompany['city'] ?? '',
                $buyerCompany['province'] ?? '',
            ], function($v) { return !empty(trim((string)$v)); });
            $shippingAddress = implode(', ', $addrParts);
        }

        // Handle optional design file upload from Buyer (tervalidasi ketat, tanpa SVG)
        $designFileBuyer = null;
        $fileDesign = $this->request->getFile('design_file');
        if ($fileDesign && $fileDesign->isValid() && !$fileDesign->hasMoved()) {
            $designFileBuyer = save_validated_public_upload(
                $fileDesign,
                'designs',
                'design_po',
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                10
            );
        }
        $designStatus = (!empty($designSpecs) || !empty($designFileBuyer)) ? 'forwarded_to_vendor' : 'none';

        // Re-validasi seluruh item langsung ke database (status aktif, MOQ, stok, harga katalog & tier terbaru, is_taxable)
        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $tierModel    = new ProductPriceTierModel();
        $ppnRate      = get_ppn_rate();

        $vendorCompanyId = 0;
        $subtotal = 0;
        $ppnTotal = 0;
        $totalVendorFee = 0;
        $vendorNetPayout = 0;
        $processedItems = [];

        foreach ($cart as $cartKey => $item) {
            $prodId = (int)($item['product_id'] ?? $cartKey);
            $varId  = !empty($item['variant_id']) ? (int)$item['variant_id'] : 0;
            $qty    = max(1, (int)($item['qty'] ?? 1));

            $pData = $productModel->find($prodId);
            if (!$pData || ($pData['status'] ?? 'active') !== 'active') {
                session()->setFlashdata('error', 'Produk "' . ($item['name'] ?? '#' . $prodId) . '" sudah tidak tersedia atau dinonaktifkan. Silakan perbarui keranjang Anda.');
                return redirect()->to('/cart');
            }

            if ($vendorCompanyId === 0) {
                $vendorCompanyId = (int)$pData['vendor_company_id'];
            } elseif ((int)$pData['vendor_company_id'] !== $vendorCompanyId) {
                session()->setFlashdata('error', 'Checkout gagal: tidak dapat menggabungkan barang dari vendor berbeda dalam 1 PO.');
                return redirect()->to('/cart');
            }

            if ($qty < (int)$pData['moq']) {
                session()->setFlashdata('error', 'Minimal order (MOQ) untuk "' . $pData['name'] . '" adalah ' . $pData['moq'] . ' ' . $pData['uom'] . '.');
                return redirect()->to('/cart');
            }

            $vData = null;
            $effectiveRegular = (float)$pData['price_regular'];
            $availableStock   = (int)($pData['stock'] ?? 0);
            $effectiveSku     = (string)$pData['sku'];
            $variantLabel     = null;

            if ($varId > 0) {
                $vData = $variantModel->where('id', $varId)
                                      ->where('product_id', $prodId)
                                      ->where('is_active', 1)
                                      ->first();
                if (!$vData) {
                    session()->setFlashdata('error', 'Varian untuk produk "' . $pData['name'] . '" sudah tidak tersedia.');
                    return redirect()->to('/cart');
                }
                $effectiveRegular = (float)$vData['price_regular'];
                $availableStock   = (int)($vData['stock'] ?? 0);
                if (!empty($vData['sku'])) {
                    $effectiveSku = (string)$vData['sku'];
                }
                $variantLabel = (string)$vData['variant_label'];
            }

            if ($qty > $availableStock) {
                session()->setFlashdata('error', 'Stok untuk "' . $pData['name'] . ($variantLabel ? ' [' . $variantLabel . ']' : '') . '" tidak mencukupi (tersedia: ' . number_format($availableStock) . ' ' . $pData['uom'] . ').');
                return redirect()->to('/cart');
            }

            // Hitung ulang harga satuan dari katalog & tier diskon resmi di DB
            $unitPrice    = (float)$tierModel->getPriceForQuantity($prodId, $qty, $effectiveRegular, (float)$pData['price_regular']);
            $itemSubtotal = round($unitPrice * $qty, 2);
            $isTaxable    = !empty($pData['is_taxable']);
            $itemPpn      = $isTaxable ? round($itemSubtotal * ($ppnRate / 100), 2) : 0.0;

            $subtotal += $itemSubtotal;
            $ppnTotal += $itemPpn;

            // Fee calculation per product item - fallback to vendor company agreed rate
            $vComp = $companyModel->find($vendorCompanyId);
            $agreedRate = (float)($vComp['commission_rate'] ?? get_default_vendor_fee_rate());
            $customFeeRate = ($pData['vendor_fee_percent'] !== null && $pData['vendor_fee_percent'] !== '')
                ? (float)$pData['vendor_fee_percent']
                : $agreedRate;
            $feeCalc = calculate_vendor_fee($itemSubtotal, $customFeeRate, $itemPpn);

            $totalVendorFee  += $feeCalc['fee_amount'];
            $vendorNetPayout += $feeCalc['net_amount'];

            $processedItems[] = [
                'product_id'    => $prodId,
                'variant_id'    => $varId > 0 ? $varId : null,
                'variant_label' => $variantLabel,
                'name'          => $pData['name'],
                'sku'           => $effectiveSku,
                'uom'           => $pData['uom'],
                'qty'           => $qty,
                'unit_price'    => $unitPrice,
                'ppn_amount'    => $itemPpn,
                'subtotal'      => $itemSubtotal,
                'fee_percent'   => $feeCalc['percent'],
                'fee_amount'    => $feeCalc['fee_amount'],
                'net_amount'    => $feeCalc['net_amount'],
            ];
        }
        $shippingAmount = (float)get_system_setting('default_shipping_amount', 0);
        $grandTotal = $subtotal + $ppnTotal + $shippingAmount;

        // Evaluasi ketat kelayakan Kredit TOP (Pilihan 2: Default Tunai, TOP By Approval + Auto-Lock Overdue + Lock Alamat Resmi)
        $topCheck = get_buyer_top_eligibility($buyerCompany, $grandTotal);
        $isVerified         = $topCheck['is_verified'];
        $isTopApproved      = $topCheck['top_approved'];
        $hasOverdue         = $topCheck['has_overdue'];
        $maxUnpaidLimit     = $topCheck['max_notes'];
        $unpaidNotesCount   = $topCheck['unpaid_notes'];
        $isSufficientCredit = $topCheck['eligible'];
        $isRegistered       = $isVerified;

        $isOverlimitRequest = ($paymentMethod === 'overlimit_top');
        if ($isOverlimitRequest) {
            if (!$isTopApproved || $hasOverdue) {
                session()->setFlashdata('error', $topCheck['block_reason']);
                return redirect()->to('/checkout');
            }
            $requestedOverlimitDays = (int)($this->request->getPost('overlimit_top_days') ?: 30);
            $overlimitDays = in_array($requestedOverlimitDays, $allowedTopTerms, true) ? $requestedOverlimitDays : (int)($allowedTopTerms[0] ?? 30);
            $paymentMethod = 'top_' . $overlimitDays;
            $reason = trim((string)($this->request->getPost('overlimit_reason') ?: 'Pengajuan ekstra nota kredit'));
            $customerNotes = trim("[OVER-LIMIT REQUEST: Batas {$maxUnpaidLimit} Nota Tercapai ({$unpaidNotesCount} Nota Belum Lunas) | Alasan: {$reason}] " . $customerNotes);
        } elseif (str_starts_with($paymentMethod, 'top_')) {
            if (!$isTopApproved || $hasOverdue) {
                session()->setFlashdata('error', $topCheck['block_reason']);
                return redirect()->to('/checkout');
            }

            if (!$isSufficientCredit) {
                session()->setFlashdata('error', $topCheck['block_reason'] . ' Silakan lunasi tagihan sebelumnya atau gunakan pembayaran Bank Virtual Account (Escrow).');
                return redirect()->to('/checkout');
            }
        }

        // ANTI-FRAUD PENGALIHAN BARANG: Untuk semua PO Kredit TOP, alamat kirim WAJIB dikunci ke alamat resmi PT yang terverifikasi Admin
        if (str_starts_with($paymentMethod, 'top_') || $paymentMethod === 'corporate_po') {
            $officialAddr = $topCheck['official_address'];
            if ($officialAddr === '') {
                session()->setFlashdata('error', 'Alamat kantor/gudang resmi perusahaan belum lengkap di profil. Lengkapi alamat resmi perusahaan terlebih dahulu sebelum menggunakan fasilitas Kredit TOP.');
                return redirect()->to('/customer/company-profile');
            }
            $shippingAddress = $officialAddr;
        }

        // Jika buyer belum terdaftar resmi dan membayar dengan Bank VA (Non-Kredit)
        $isGuestCheckout = false;
        $guestEmail = '';
        $guestCompanyName = '';
        $guestLegalType = 'PT';
        $guestNpwp = null;
        $guestPhone = '';
        $guestPicName = '';
        if (!$buyerCompanyId) {
            $isGuestCheckout = true;
            $guestCompanyName = trim((string)($this->request->getPost('guest_company_name') ?: ''));
            if (empty($guestCompanyName)) {
                $guestCompanyName = 'Perusahaan Pembeli Baru (Non-Kredit)';
            }
            $guestLegalType = trim((string)($this->request->getPost('guest_legal_type') ?: 'PT'));
            $guestNpwp = trim((string)($this->request->getPost('guest_npwp') ?: '')) ?: null;
            $guestEmail = strtolower(trim((string)($this->request->getPost('guest_email') ?: '')));
            $guestPhone = trim((string)($this->request->getPost('guest_phone') ?: ''));
            $guestPicName = trim((string)($this->request->getPost('guest_pic_name') ?: 'PIC Purchasing'));

            if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
                session()->setFlashdata('error', 'Mohon masukkan alamat email perusahaan yang valid untuk melanjutkan checkout.');
                return redirect()->to('/checkout');
            }

            // KEAMANAN: Cegah Account Takeover — jika email sudah terdaftar, wajib login terlebih dahulu
            $userModelCheck = new UserModel();
            if ($userModelCheck->where('email', $guestEmail)->first()) {
                session()->setFlashdata('error', 'Email "' . $guestEmail . '" sudah terdaftar di AkuAda. Demi keamanan akun Anda, silakan login terlebih dahulu sebelum melanjutkan checkout.');
                return redirect()->to('/auth/login');
            }
        }

        // Determine due date according to payment method
        if ($paymentMethod === 'bank_va') {
            $dueDate = date('Y-m-d', strtotime('+3 days'));
        } else {
            $days = str_starts_with($paymentMethod, 'top_') ? max(1, (int)substr($paymentMethod, 4)) : 30;
            if ($paymentMethod === 'top_14') $days = 14;
            if ($paymentMethod === 'top_60') $days = 60;
            if ($paymentMethod === 'top_90') $days = 90;
            $dueDate = date('Y-m-d', strtotime("+$days days"));
        }

        $orderNumber = generate_unique_number('ORD');
        $now = date('Y-m-d H:i:s');
        $db = \Config\Database::connect();
        $orderModel = new OrderModel();
        $orderItemModel = new OrderItemModel();
        $guestAuthUserId = null;

        // Bungkus seluruh proses pembuatan PO & pengurangan stok dalam transaksi database atomik
        $db->transStart();

        if ($isGuestCheckout) {
            $buyerCompanyId = (int)$companyModel->insert([
                'type'             => 'buyer',
                'company_name'     => $guestCompanyName,
                'legal_type'       => $guestLegalType,
                'npwp'             => $guestNpwp,
                'email'            => $guestEmail,
                'phone'            => $guestPhone,
                'pic_name'         => $guestPicName,
                'pic_phone'        => $guestPhone,
                'pic_email'        => $guestEmail,
                'credit_limit_top' => 0.00,
                'credit_used_top'  => 0.00,
                'is_verified'      => 0,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $userModel = new UserModel();
            $tempPassword = bin2hex(random_bytes(8));
            $guestAuthUserId = (int)$userModel->insert([
                'name'       => $guestPicName,
                'email'      => $guestEmail,
                'password'   => password_hash($tempPassword, PASSWORD_DEFAULT),
                'role'       => 'customer',
                'phone'      => $guestPhone,
                'company_id' => $buyerCompanyId,
                'position'   => 'PIC Procurement',
                'status'     => 'active',
            ]);
        }

        $buyerCashbackRate = get_buyer_cashback_rate($buyerCompanyId);
        // Cashback dihitung dari DPP (subtotal barang sebelum PPN & ongkir)
        $estimatedCashback = round(($subtotal * $buyerCashbackRate) / 100, 2);

        $orderId = $orderModel->insert([
            'order_number'         => $orderNumber,
            'po_number'            => $poNumber,
            'customer_company_id'  => $buyerCompanyId,
            'vendor_company_id'    => $vendorCompanyId,
            'subtotal'             => $subtotal,
            'ppn_amount'           => $ppnTotal,
            'total_vendor_fee'     => $totalVendorFee,
            'vendor_net_payout'    => $vendorNetPayout,
            'shipping_amount'      => $shippingAmount,
            'total_amount'         => $grandTotal,
            'cashback_percent'     => $buyerCashbackRate,
            'cashback_amount'      => $estimatedCashback,
            'is_cashback_awarded'  => 0,
            'payment_method'       => $paymentMethod,
            'payment_status'       => $isOverlimitRequest ? 'pending_approval' : 'unpaid',
            'order_status'         => 'po_issued',
            'tax_invoice_required' => $taxInvoiceRequired,
            'customer_notes'       => $customerNotes,
            'shipping_address'     => $shippingAddress,
            'bast_number'          => generate_unique_number('BAST'),
            'invoice_number'       => generate_unique_number('INV'),
            'tax_invoice_number'   => get_system_setting('tax_nsfp_prefix', '010.002-26.') . sprintf('%08d', abs(crc32(uniqid('', true)))),
            'due_date'               => $dueDate,
            'vendor_invoice_number'  => generate_unique_number('VINV'),
            'vendor_payout_status'   => 'unpaid',
            'vendor_payout_due_date' => date('Y-m-d', strtotime('+' . max(1, (int)get_system_setting('vendor_payout_days', 7)) . ' days')),
            'design_file_buyer'      => $designFileBuyer,
            'design_file_vendor'     => $designFileBuyer,
            'design_specs'           => $designSpecs ?: null,
            'design_notes_vendor'    => $designSpecs ?: null,
            'design_status'          => $designStatus,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        foreach ($processedItems as $item) {
            $variantLabel = !empty($item['variant_label']) ? (string)$item['variant_label'] : null;
            $fullItemName = $item['name'] . ($variantLabel ? ' [' . $variantLabel . ']' : '');

            // Pengurangan stok atomik untuk mencegah overselling saat checkout bersamaan
            if (!empty($item['variant_id'])) {
                $db->query(
                    'UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [(int)$item['qty'], (int)$item['variant_id'], (int)$item['qty']]
                );
            } else {
                $db->query(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [(int)$item['qty'], (int)$item['product_id'], (int)$item['qty']]
                );
            }
            if ($db->affectedRows() < 1) {
                $db->transRollback();
                session()->setFlashdata('error', 'Stok untuk "' . $fullItemName . '" baru saja berubah dan tidak mencukupi. Silakan periksa kembali keranjang Anda.');
                return redirect()->to('/cart');
            }

            $orderItemModel->insert([
                'order_id'           => $orderId,
                'product_id'         => $item['product_id'],
                'variant_id'         => !empty($item['variant_id']) ? (int)$item['variant_id'] : null,
                'product_name'       => $fullItemName,
                'variant_label'      => $variantLabel,
                'sku'                => $item['sku'],
                'uom'                => $item['uom'],
                'qty'                => $item['qty'],
                'unit_price'         => $item['unit_price'],
                'vendor_fee_percent' => $item['fee_percent'],
                'vendor_fee_amount'  => $item['fee_amount'],
                'vendor_net_amount'  => $item['net_amount'],
                'ppn_amount'         => $item['ppn_amount'],
                'subtotal'           => $item['subtotal'],
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        }

        // Log initial stage to timeline
        $statusLogModel = new \App\Models\OrderStatusLogModel();
        $statusLogModel->logStatus(
            $orderId,
            'po_issued',
            'Penerbitan Purchase Order (PO)',
            'PO resmi #' . $poNumber . ' berhasil diterbitkan oleh pembeli dengan metode pembayaran ' . strtoupper($paymentMethod) . '.' . ($designStatus === 'forwarded_to_vendor' ? ' Lampiran desain & spesifikasi custom telah diteruskan langsung ke Mitra Supplier.' : ''),
            session('user_name') ?? ($guestPicName ?: 'Procurement Officer')
        );

        // If paying with TOP credit, update credit used on buyer company (only for verified buyer)
        $newCreditUsed = null;
        if ($isVerified && $buyerCompany && str_starts_with($paymentMethod, 'top_')) {
            $newCreditUsed = (float)$buyerCompany['credit_used_top'] + $grandTotal;
            $companyModel->update($buyerCompanyId, ['credit_used_top' => $newCreditUsed]);
        }

        $db->transComplete();

        if ($db->transStatus() === false || empty($orderId)) {
            session()->setFlashdata('error', 'Terjadi kendala saat menyimpan Purchase Order ke database. Tidak ada data yang terpotong, silakan coba lagi.');
            return redirect()->to('/checkout');
        }

        // Aktifkan sesi login guest baru hanya setelah transaksi database sukses di-commit
        if ($isGuestCheckout && $guestAuthUserId) {
            session()->set([
                'is_logged_in'     => true,
                'role'             => 'customer',
                'user_id'          => $guestAuthUserId,
                'user_name'        => $guestPicName,
                'user_email'       => $guestEmail,
                'user_role'        => 'customer',
                'company_id'       => $buyerCompanyId,
                'company_name'     => $guestCompanyName,
                'company_legal'    => $guestLegalType,
                'company_npwp'     => $guestNpwp,
                'commission_rate'  => 0,
                'credit_limit_top' => 0.00,
                'credit_used_top'  => 0.00,
            ]);
        }
        if ($newCreditUsed !== null) {
            session()->set('credit_used_top', $newCreditUsed);
        }

        record_audit_log('order.created', 'order', (int)$orderId, 'PO #' . $poNumber . ' diterbitkan (' . strtoupper($paymentMethod) . ') senilai ' . format_rupiah($grandTotal));

        if ($designStatus === 'forwarded_to_vendor' && $buyerCompanyId) {
            $msgModel = new \App\Models\OrderMessageModel();
            $msgModel->addMessage(
                (int)$orderId,
                session('user_id') ? (int)session('user_id') : null,
                session('user_name') ?? 'PIC Procurement',
                'customer',
                session('company_name') ?? 'Corporate Buyer',
                "🎨 [Permintaan Desain Custom PO #{$poNumber}] Kami telah mengunggah spesifikasi desain barang pesanan untuk diproses.\nSpesifikasi: " . ($designSpecs ?: 'Terlampir di file desain.'),
                $designFileBuyer,
                'order_' . (int)$orderId,
                (int)$buyerCompanyId,
                !empty($vendorCompanyId) ? (int)$vendorCompanyId : null,
                'vendor',
                'Desain Custom PO #' . $poNumber
            );
        }

        // Sinkronkan Jurnal Umum otomatis agar PO baru langsung tercatat di General Ledger (JRN/PO)
        try {
            \App\Models\CoaModel::syncOrdersToJournals();
        } catch (\Throwable $e) {
            // Jangan blokir checkout jika tabel GL belum diinisialisasi
        }

        // Jika PO diterbitkan dari Surat Penawaran (Quotation), tandai statusnya menjadi 'converted'
        $activeQuotationId = (int)(session('active_quotation_id') ?: 0);
        if ($activeQuotationId > 0) {
            try {
                $qModel = new \App\Models\QuotationModel();
                $srcQ = $qModel->find($activeQuotationId);
                if ($srcQ
                    && (int)$srcQ['vendor_company_id'] === (int)$vendorCompanyId
                    && ((int)$srcQ['customer_company_id'] === (int)$buyerCompanyId || session('user_role') === 'admin')
                ) {
                    $qModel->update($activeQuotationId, [
                        'status'             => 'converted',
                        'converted_order_id' => $orderId,
                        'converted_at'       => $now,
                    ]);
                }
            } catch (\Throwable $e) {}
            session()->remove('active_quotation_id');
        }

        // Hapus hanya item yang di-checkout dari keranjang (item yang tidak dicentang tetap tersimpan)
        foreach (array_keys($cart) as $checkedOutKey) {
            unset($fullCart[$checkedOutKey]);
        }
        $remainingCartCount = count($fullCart);
        if (empty($fullCart)) {
            session()->remove('cart');
        } else {
            session()->set('cart', $fullCart);
        }
        session()->remove('checkout_selected_items');

        if ($isOverlimitRequest) {
            $successNotice = 'Purchase Order (PO) #' . $poNumber . ' berhasil diterbitkan dengan status Pengajuan Over-Limit TOP! Superadmin AkuAda akan segera menyetujui penambahan plafon kredit Anda.';
        } elseif ($isGuestCheckout) {
            $successNotice = 'Purchase Order (PO) #' . $poNumber . ' berhasil diterbitkan! Akun portal pengadaan korporat Anda telah aktif. Silakan lakukan pembayaran melalui Virtual Account untuk proses serah terima barang.';
        } elseif (!$isVerified) {
            $successNotice = 'Purchase Order (PO) #' . $poNumber . ' berhasil diterbitkan! Karena legalitas perusahaan Anda masih dalam proses verifikasi, pembayaran dilakukan melalui Bank Virtual Account (Non-Kredit).';
        } else {
            $successNotice = 'Purchase Order (PO) #' . $poNumber . ' Berhasil Diterbitkan! Vendor sedang memproses pesanan dan dokumen serah terima (BAST).';
        }

        if ($remainingCartCount > 0) {
            $successNotice .= ' Masih ada ' . $remainingCartCount . ' item lain di keranjang Anda yang siap di-checkout terpisah.';
        }

        session()->setFlashdata('success', $successNotice);
        return redirect()->to('/customer/orders/' . $orderId);
    }
}

