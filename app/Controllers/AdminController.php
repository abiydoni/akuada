<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\OrderStatusLogModel;
use App\Models\CompanyModel;
use App\Models\ProductModel;
use App\Models\ProductPriceTierModel;
use App\Models\ProductVariantModel;
use App\Models\CategoryModel;
use App\Models\RfqModel;
use App\Models\RfqItemModel;
use App\Models\SettingModel;
use App\Models\UserModel;
use App\Models\OrderReviewModel;
use App\Models\OrderMessageModel;
use App\Models\OrderReturnModel;
use App\Models\BuyerWithdrawalModel;
use App\Models\BuyerCashbackMutationModel;
use App\Libraries\ProductExcelHelper;

class AdminController extends BaseController
{
    public function dashboard()
    {
        $orderModel = new OrderModel();
        $companyModel = new CompanyModel();
        $productModel = new ProductModel();
        $rfqModel = new RfqModel();

        sync_orders_with_system_settings();
        $activeOrderFilter = fn($m) => $m->where('order_status !=', 'cancelled');

        $totalSubtotal     = (float)($activeOrderFilter(new OrderModel())->selectSum('subtotal')->first()['subtotal'] ?? 0);
        $totalPpn          = (float)($activeOrderFilter(new OrderModel())->selectSum('ppn_amount')->first()['ppn_amount'] ?? 0);
        $totalGmv          = (float)($activeOrderFilter(new OrderModel())->selectSum('total_amount')->first()['total_amount'] ?? 0);
        $totalPlatformFee  = (float)($activeOrderFilter(new OrderModel())->selectSum('total_vendor_fee')->first()['total_vendor_fee'] ?? 0);
        $totalVendorPayout = (float)($activeOrderFilter(new OrderModel())->selectSum('vendor_net_payout')->first()['vendor_net_payout'] ?? 0);

        $totalCashbackAwarded = (float)($activeOrderFilter(new OrderModel())
            ->where('is_cashback_awarded', 1)
            ->selectSum('cashback_amount')
            ->first()['cashback_amount'] ?? 0);
        $totalCashbackPending = (float)($activeOrderFilter(new OrderModel())
            ->groupStart()
                ->where('is_cashback_awarded', 0)
                ->orWhere('is_cashback_awarded IS NULL', null, false)
            ->groupEnd()
            ->selectSum('cashback_amount')
            ->first()['cashback_amount'] ?? 0);
        $totalBuyerCashback = $totalCashbackAwarded + $totalCashbackPending;

        $feeCalcBasis         = get_system_setting('vendor_fee_calc_basis', 'dpp');
        $feeBasisAmount       = ($feeCalcBasis === 'gross') ? ($totalSubtotal + $totalPpn) : $totalSubtotal;
        $defaultFeeRate       = get_default_vendor_fee_rate();
        $effectiveFeePercent  = $feeBasisAmount > 0 ? round(($totalPlatformFee / $feeBasisAmount) * 100, 2) : $defaultFeeRate;
        $effectiveCbPercent   = $totalSubtotal > 0 ? round(($totalBuyerCashback / $totalSubtotal) * 100, 2) : (float)get_system_setting('buyer_cashback_percent', 1.0);
        $netPlatformProfit    = $totalPlatformFee - $totalBuyerCashback;
        $netMarginVsGmv       = $totalGmv > 0 ? round(($netPlatformProfit / $totalGmv) * 100, 2) : 0.0;
        $netMarginVsBasis     = $feeBasisAmount > 0 ? round(($netPlatformProfit / $feeBasisAmount) * 100, 2) : 0.0;
        $netMarginVsFee       = $totalPlatformFee > 0 ? round(($netPlatformProfit / $totalPlatformFee) * 100, 2) : 0.0;

        $totalOrders = $orderModel->countAllResults();
        $totalVendors = $companyModel->where('type', 'vendor')->countAllResults();
        $totalBuyers = $companyModel->where('type', 'buyer')->countAllResults();
        $totalProducts = $productModel->countAllResults();
        $totalRfqs = $rfqModel->countAllResults();

        $recentOrders = $orderModel->getDetailedOrders();
        $vendors = $companyModel->getVendors();
        $buyers = $companyModel->getBuyers();

        return view('admin/dashboard', [
            'title'               => 'Dashboard Utama - Admin AkuAda',
            'totalGmv'            => $totalGmv,
            'totalPlatformFee'    => $totalPlatformFee,
            'totalBuyerCashback'  => $totalBuyerCashback,
            'netPlatformProfit'   => $netPlatformProfit,
            'totalVendorPayout'   => $totalVendorPayout,
            'totalOrders'         => $totalOrders,
            'totalVendors'        => $totalVendors,
            'totalBuyers'         => $totalBuyers,
            'totalProducts'       => $totalProducts,
            'totalRfqs'           => $totalRfqs,
            'recentOrders'        => array_slice($recentOrders, 0, 5),
            'vendors'             => $vendors,
            'buyers'              => $buyers,
        ]);
    }

    public function platformRevenue()
    {
        sync_orders_with_system_settings();
        $orderModel = new OrderModel();
        $allOrders = $orderModel->getDetailedOrders();

        $search        = trim((string)$this->request->getGet('q'));
        $paymentFilter = (string)($this->request->getGet('payment_status') ?? 'all');
        $dateFrom      = trim((string)$this->request->getGet('date_from'));
        $dateTo        = trim((string)$this->request->getGet('date_to'));

        $feeCalcBasis   = get_system_setting('vendor_fee_calc_basis', 'dpp');
        $defaultFeeRate = get_default_vendor_fee_rate();

        $filteredOrders = array_values(array_filter($allOrders, static function (array $o) use ($search, $paymentFilter, $dateFrom, $dateTo): bool {
            if (($o['order_status'] ?? '') === 'cancelled') {
                return false;
            }
            if ($paymentFilter === 'paid' && ($o['payment_status'] ?? '') !== 'paid') {
                return false;
            }
            if ($paymentFilter === 'unpaid' && ($o['payment_status'] ?? '') === 'paid') {
                return false;
            }
            $createdDate = !empty($o['created_at']) ? substr((string)$o['created_at'], 0, 10) : '';
            if ($dateFrom !== '' && $createdDate !== '' && $createdDate < $dateFrom) {
                return false;
            }
            if ($dateTo !== '' && $createdDate !== '' && $createdDate > $dateTo) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $o['po_number'] ?? '',
                    $o['order_number'] ?? '',
                    $o['buyer_name'] ?? '',
                    $o['vendor_name'] ?? '',
                ]));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        }));

        $totalSubtotal        = 0.0;
        $totalPpn             = 0.0;
        $totalShipping        = 0.0;
        $totalGmv             = 0.0;
        $feeBasisAmount       = 0.0;
        $totalPlatformFee     = 0.0;
        $totalVendorPayout    = 0.0;
        $totalCashbackAwarded = 0.0;
        $totalCashbackPending = 0.0;

        foreach ($filteredOrders as $o) {
            $sub   = (float)($o['subtotal'] ?? 0);
            $ppn   = (float)($o['ppn_amount'] ?? 0);
            $ship  = (float)($o['shipping_amount'] ?? 0);
            $gmv   = (float)($o['total_amount'] ?? 0);
            $fee   = (float)($o['total_vendor_fee'] ?? 0);
            $vNet  = (float)($o['vendor_net_payout'] ?? max(0, $sub - $fee));
            $cb    = (float)($o['cashback_amount'] ?? 0);

            $totalSubtotal     += $sub;
            $totalPpn          += $ppn;
            $totalShipping     += $ship;
            $totalGmv          += $gmv;
            $feeBasisAmount    += ($feeCalcBasis === 'gross') ? ($sub + $ppn) : $sub;
            $totalPlatformFee  += $fee;
            $totalVendorPayout += $vNet;

            if (!empty($o['is_cashback_awarded'])) {
                $totalCashbackAwarded += $cb;
            } else {
                $totalCashbackPending += $cb;
            }
        }

        $totalBuyerCashback  = $totalCashbackAwarded + $totalCashbackPending;
        $effectiveFeePercent = $feeBasisAmount > 0 ? round(($totalPlatformFee / $feeBasisAmount) * 100, 2) : $defaultFeeRate;
        $effectiveCbPercent  = $totalSubtotal > 0 ? round(($totalBuyerCashback / $totalSubtotal) * 100, 2) : (float)get_system_setting('buyer_cashback_percent', 1.0);
        $netPlatformProfit   = $totalPlatformFee - $totalBuyerCashback;
        $netMarginVsDpp      = $totalSubtotal > 0 ? round(($netPlatformProfit / $totalSubtotal) * 100, 2) : 0.0;
        $netMarginVsGmv      = $totalGmv > 0 ? round(($netPlatformProfit / $totalGmv) * 100, 2) : 0.0;
        $netMarginVsFee      = $totalPlatformFee > 0 ? round(($netPlatformProfit / $totalPlatformFee) * 100, 2) : 0.0;

        return view('admin/platform_revenue', [
            'title'                => 'Kroscek Pendapatan & Laba Bersih AkuAda - Admin',
            'orders'               => $filteredOrders,
            'search'               => $search,
            'paymentFilter'        => $paymentFilter,
            'dateFrom'             => $dateFrom,
            'dateTo'               => $dateTo,
            'feeCalcBasis'         => $feeCalcBasis,
            'defaultFeeRate'       => $defaultFeeRate,
            'totalSubtotal'        => $totalSubtotal,
            'totalPpn'             => $totalPpn,
            'totalShipping'        => $totalShipping,
            'totalGmv'             => $totalGmv,
            'feeBasisAmount'       => $feeBasisAmount,
            'effectiveFeePercent'  => $effectiveFeePercent,
            'totalPlatformFee'     => $totalPlatformFee,
            'totalVendorPayout'    => $totalVendorPayout,
            'totalCashbackAwarded' => $totalCashbackAwarded,
            'totalCashbackPending' => $totalCashbackPending,
            'totalBuyerCashback'   => $totalBuyerCashback,
            'effectiveCbPercent'   => $effectiveCbPercent,
            'netPlatformProfit'    => $netPlatformProfit,
            'netMarginVsDpp'       => $netMarginVsDpp,
            'netMarginVsGmv'       => $netMarginVsGmv,
            'netMarginVsFee'       => $netMarginVsFee,
        ]);
    }

    public function transactions()
    {
        $orderModel = new OrderModel();
        $orders = $orderModel->getDetailedOrders();

        return view('admin/transactions', [
            'title'        => 'Manajemen Transaksi & Purchase Order B2B - Admin AkuAda',
            'orders'       => $orders,
            'feeCalcBasis' => get_system_setting('vendor_fee_calc_basis', 'dpp'),
        ]);
    }

    public function invoiceCustomer($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Invoice pelanggan tidak ditemukan');
        }

        return view('customer/invoice', [
            'title'   => '[Admin] Faktur Penjualan AkuAda ke Pelanggan - ' . ($order['invoice_number'] ?? $order['po_number']),
            'order'   => $order,
            'isAdmin' => true,
            'backUrl' => base_url('admin/transactions')
        ]);
    }

    public function invoiceVendor($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Invoice vendor tidak ditemukan');
        }

        return view('vendor/invoice', [
            'title'   => '[Admin] Faktur Penagihan Vendor ke AkuAda - ' . ($order['vendor_invoice_number'] ?? $order['po_number']),
            'order'   => $order,
            'isAdmin' => true,
            'backUrl' => base_url('admin/transactions')
        ]);
    }

    public function returns()
    {
        $returnModel = new \App\Models\OrderReturnModel();
        $filter = trim((string)($this->request->getGet('status') ?? 'all'));
        $allReturns = $returnModel->getDetailedReturns(null, 'all');
        $returns    = ($filter === 'all' || $filter === '')
            ? $allReturns
            : array_values(array_filter($allReturns, fn($r) => ($r['status'] ?? '') === $filter));

        $stats = [
            'total'        => count($allReturns),
            'pending'      => 0,
            'partial'      => 0,
            'full'         => 0,
            'credit_total' => 0.0,
        ];
        foreach ($allReturns as $r) {
            if (($r['status'] ?? '') === 'pending') $stats['pending']++;
            if (($r['return_type'] ?? 'partial') === 'partial') $stats['partial']++; else $stats['full']++;
            if (!empty($r['credit_note_applied'])) $stats['credit_total'] += (float)($r['returned_total'] ?? 0);
        }

        return view('admin/returns', [
            'title'         => 'Klaim Retur & Pengembalian Barang - Superadmin AkuAda',
            'returns'       => $returns,
            'stats'         => $stats,
            'currentFilter' => $filter,
        ]);
    }

    public function updateOrderStatus()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $status = $this->request->getPost('order_status');
        $paymentStatus = $this->request->getPost('payment_status');

        $bastNumber       = $this->request->getPost('bast_number');
        $taxInvoiceNumber = $this->request->getPost('tax_invoice_number');

        $orderModel = new OrderModel();
        $existingOrder = $orderModel->find($orderId);
        if (!$existingOrder) {
            session()->setFlashdata('error', 'Data pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $isPaid      = (($existingOrder['payment_status'] ?? '') === 'paid');
        $isPaidOut   = in_array($existingOrder['vendor_payout_status'] ?? '', ['paid', 'paid_out'], true);
        $isCompleted = in_array($existingOrder['order_status'] ?? '', ['completed', 'bast_signed'], true);

        // Proteksi integritas akuntansi: PO yang sudah lunas / payout vendor tidak boleh dibatalkan atau dimundurkan statusnya
        if ($status === 'cancelled' && ($isPaid || $isPaidOut)) {
            session()->setFlashdata('error', 'PO tidak dapat dibatalkan karena pembayaran Buyer sudah LUNAS atau dana Vendor sudah dicairkan (demi menjaga keutuhan pembukuan & jurnal GL).');
            return redirect()->back();
        }
        if ($isCompleted && ($isPaid || $isPaidOut) && !empty($status) && !in_array($status, ['completed', 'bast_signed'], true)) {
            session()->setFlashdata('error', 'Status PO yang sudah Selesai (BAST Sah) dan Lunas/Dicairkan telah dikunci permanen dan tidak dapat dimundurkan kembali.');
            return redirect()->back();
        }

        $data = ['order_status' => $status ?: $existingOrder['order_status']];
        if ($paymentStatus)    { $data['payment_status']      = $paymentStatus; }
        if ($bastNumber)       { $data['bast_number']         = $bastNumber; }
        if ($taxInvoiceNumber) { $data['tax_invoice_number']  = $taxInvoiceNumber; }
        $shippingAmount = $this->request->getPost('shipping_amount');
        if ($shippingAmount !== null && $shippingAmount !== '') {
            $data['shipping_amount'] = max(0, (float)$shippingAmount);
        }

        $wasCancelled = (($existingOrder['order_status'] ?? '') === 'cancelled');
        $orderModel->update($orderId, $data);

        // Jika PO baru saja dibatalkan, kembalikan stok barang & pulihkan pemakaian kredit TOP buyer
        if ($status === 'cancelled' && !$wasCancelled) {
            try {
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
                foreach ($orderItems as $oi) {
                    $restoreQty = max(0, (int)($oi['qty'] ?? 0));
                    if ($restoreQty <= 0) {
                        continue;
                    }
                    if (!empty($oi['variant_id'])) {
                        $db->query('UPDATE product_variants SET stock = stock + ? WHERE id = ?', [$restoreQty, (int)$oi['variant_id']]);
                    } elseif (!empty($oi['product_id'])) {
                        $db->query('UPDATE products SET stock = stock + ? WHERE id = ?', [$restoreQty, (int)$oi['product_id']]);
                    }
                }
                if (str_starts_with((string)($existingOrder['payment_method'] ?? ''), 'top_') && !empty($existingOrder['customer_company_id'])) {
                    $compModel = new CompanyModel();
                    $buyerComp = $compModel->find((int)$existingOrder['customer_company_id']);
                    if ($buyerComp) {
                        $restoredUsed = max(0.0, (float)($buyerComp['credit_used_top'] ?? 0) - (float)($existingOrder['total_amount'] ?? 0));
                        $compModel->update((int)$buyerComp['id'], ['credit_used_top' => $restoredUsed]);
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika gagal memulihkan stok opsional
            }
        }

        sync_orders_with_system_settings();

        // Langsung cairkan cashback ke saldo buyer jika pembayaran diset lunas (paid)
        if ($paymentStatus === 'paid') {
            process_buyer_order_cashback($orderId);
        }

        // Sinkronkan Jurnal Umum otomatis (termasuk pembersihan jurnal jika PO dibatalkan)
        try {
            \App\Models\CoaModel::syncOrdersToJournals();
        } catch (\Throwable $e) {}

        $statusLabels = [
            'po_issued'           => 'PO Diterbitkan',
            'po_approved'         => 'Diproses & Disiapkan',
            'in_production'       => 'Diproses & Disiapkan',
            'quality_control'     => 'Diproses & Disiapkan',
            'packaging'           => 'Diproses & Disiapkan',
            'shipped'             => 'Dalam Pengiriman',
            'delivered'           => 'Tiba di Tujuan',
            'bast_signed'         => 'Selesai (BAST Sah)',
            'completed'           => 'Selesai (BAST Sah)',
            'return_requested'    => 'Klaim Retur Diajukan Buyer',
            'return_approved'     => 'Klaim Retur Disetujui Vendor',
            'replacement_shipped' => 'Barang Pengganti Dikirim Vendor',
            'return_completed'    => 'Klaim Retur Selesai',
            'return_rejected'     => 'Klaim Retur Ditolak Vendor',
            'cancelled'           => 'Pesanan Dibatalkan',
        ];
        $statusTitle = $statusLabels[$status] ?? ucfirst($status);

        $logModel = new OrderStatusLogModel();
        $logModel->logStatus($orderId, $status, $statusTitle, 'Status diperbarui oleh Superadmin Platform AkuAda.', session('user_name') ?? 'Superadmin');
        record_audit_log('admin.order_update', 'order', $orderId, 'Status PO #' . ($existingOrder['po_number'] ?? $orderId) . ' diubah menjadi ' . $statusTitle . ($paymentStatus ? ' (Payment: ' . $paymentStatus . ')' : ''));

        session()->setFlashdata('success', 'Status PO dan Transaksi berhasil diperbarui menjadi: ' . $statusTitle);
        return redirect()->back();
    }

    public function vendors()
    {
        $companyModel = new CompanyModel();
        $vendors = $companyModel->getVendors();

        return view('admin/vendors', [
            'title'   => 'Verifikasi & Manajemen Mitra Vendor - Admin AkuAda',
            'vendors' => $vendors
        ]);
    }

    public function createVendor()
    {
        return view('admin/vendor_create', [
            'title'      => 'Daftarkan Mitra Vendor Baru - Superadmin AkuAda',
            'defaultFee' => get_default_vendor_fee_rate(),
        ]);
    }

    public function storeVendor()
    {
        $companyName = $this->request->getPost('company_name');
        $legalType = $this->request->getPost('legal_type') ?? 'PT';
        $npwp = $this->request->getPost('npwp');
        $nib = $this->request->getPost('nib');
        $address = $this->request->getPost('address');
        $city = $this->request->getPost('city');
        $province = $this->request->getPost('province') ?? 'DKI Jakarta';
        $phone = $this->request->getPost('phone');
        $email = $this->request->getPost('email');
        $picName = $this->request->getPost('pic_name');
        $picPhone = $this->request->getPost('pic_phone');
        $picEmail = $this->request->getPost('pic_email') ?: $email;
        $commissionRate = (float)$this->request->getPost('commission_rate');
        $password = $this->request->getPost('password') ?: get_system_setting('default_account_password', 'admin123');
        $isVerified = $this->request->getPost('is_verified') ? 1 : 1;

        $now = date('Y-m-d H:i:s');

        $companyModel = new CompanyModel();
        $companyId = $companyModel->insert([
            'type'             => 'vendor',
            'company_name'     => $companyName,
            'legal_type'       => $legalType,
            'npwp'             => $npwp,
            'nib'              => $nib,
            'address'          => $address,
            'city'             => $city,
            'province'         => $province,
            'phone'            => $phone,
            'email'            => $email,
            'pic_name'         => $picName,
            'pic_phone'        => $picPhone,
            'pic_email'        => $picEmail,
            'credit_limit_top' => 0.00,
            'credit_used_top'  => 0.00,
            'commission_rate'  => $commissionRate,
            'is_verified'      => $isVerified,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        $userModel = new UserModel();
        $userModel->insert([
            'name'       => $picName . ' (' . $companyName . ')',
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'role'       => 'vendor',
            'phone'      => $picPhone,
            'company_id' => $companyId,
            'position'   => 'Supplier Lead',
            'avatar'     => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        session()->setFlashdata('success', 'Mitra Vendor ' . $companyName . ' berhasil didaftarkan dengan tarif kesepakatan komisi ' . number_format($commissionRate, 1) . '%! Vendor dapat login dengan email: ' . $email);
        return redirect()->to('/admin/vendors');
    }

    public function updateVendorFee()
    {
        $vendorId = (int)$this->request->getPost('vendor_id');
        $commissionRate = (float)$this->request->getPost('commission_rate');
        $syncProducts = $this->request->getPost('sync_products') ? true : false;

        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($vendorId);

        if ($vendor) {
            $companyModel->update($vendorId, [
                'commission_rate' => $commissionRate,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

            if ($syncProducts) {
                $productModel = new ProductModel();
                $productModel->where('vendor_company_id', $vendorId)
                             ->set(['vendor_fee_percent' => $commissionRate])
                             ->update();
            }

            session()->setFlashdata('success', 'Tarif fee kesepakatan untuk ' . $vendor['company_name'] . ' berhasil diperbarui menjadi ' . number_format($commissionRate, 1) . '%!');
        }

        return redirect()->back();
    }

    public function toggleVendorVerification($id)
    {
        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($id);
        if ($vendor) {
            $newStatus = $vendor['is_verified'] ? 0 : 1;
            $companyModel->update($id, ['is_verified' => $newStatus]);
            session()->setFlashdata('toast', 'Status verifikasi legalitas vendor berhasil diubah.');
        }
        return redirect()->back();
    }

    public function vendorContract($id)
    {
        $companyModel = new CompanyModel();
        $company = $companyModel->find((int)$id);

        if (!$company || $company['type'] !== 'vendor') {
            session()->setFlashdata('error', 'Data perusahaan vendor tidak ditemukan.');
            return redirect()->to('/admin/vendors');
        }

        if ((int)($company['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Mitra Vendor ' . $company['company_name'] . ' belum diverifikasi. Silakan klik tombol "Verif" terlebih dahulu untuk menerbitkan Kontrak PKS Vendor.');
            return redirect()->to('/admin/vendors');
        }

        $userModel = new UserModel();
        $user = $userModel->where('company_id', (int)$id)->first();

        return view('vendor/contract', [
            'title'       => 'Kontrak PKS Kemitraan Vendor: ' . $company['company_name'] . ' - Superadmin AkuAda',
            'company'     => $company,
            'user'        => $user,
            'isAdminView' => true,
        ]);
    }

    public function editVendor(int $id)
    {
        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($id);

        if (!$vendor || $vendor['type'] !== 'vendor') {
            session()->setFlashdata('error', 'Mitra Vendor tidak ditemukan.');
            return redirect()->to('/admin/vendors');
        }

        $userModel = new UserModel();
        $user = $userModel->where('company_id', $id)->first();

        return view('admin/vendor_edit', [
            'title'  => 'Edit Data Mitra Vendor: ' . $vendor['company_name'] . ' - Superadmin AkuAda',
            'vendor' => $vendor,
            'user'   => $user,
        ]);
    }

    public function updateVendor(int $id)
    {
        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($id);

        if (!$vendor || $vendor['type'] !== 'vendor') {
            session()->setFlashdata('error', 'Mitra Vendor tidak ditemukan.');
            return redirect()->to('/admin/vendors');
        }

        $companyName    = trim((string)$this->request->getPost('company_name'));
        $legalType      = $this->request->getPost('legal_type') ?? 'PT';
        $npwp           = $this->request->getPost('npwp');
        $nib            = $this->request->getPost('nib');
        $address        = $this->request->getPost('address');
        $city           = $this->request->getPost('city');
        $province       = $this->request->getPost('province') ?? 'DKI Jakarta';
        $phone          = $this->request->getPost('phone');
        $email          = $this->request->getPost('email');
        $website        = $this->request->getPost('website');
        $picName        = $this->request->getPost('pic_name');
        $picPhone       = $this->request->getPost('pic_phone');
        $picEmail       = $this->request->getPost('pic_email') ?: $email;
        $bankName       = $this->request->getPost('bank_name');
        $bankNumber     = $this->request->getPost('bank_account_number');
        $bankHolder     = $this->request->getPost('bank_account_holder');
        $commissionRate = (float)$this->request->getPost('commission_rate');
        $isVerified     = $this->request->getPost('is_verified') ? 1 : 0;
        $password       = $this->request->getPost('password');

        $now = date('Y-m-d H:i:s');

        $companyModel->update($id, [
            'company_name'        => $companyName,
            'legal_type'          => $legalType,
            'npwp'                => $npwp,
            'nib'                 => $nib,
            'address'             => $address,
            'city'                => $city,
            'province'            => $province,
            'phone'               => $phone,
            'email'               => $email,
            'website'             => $website,
            'pic_name'            => $picName,
            'pic_phone'           => $picPhone,
            'pic_email'           => $picEmail,
            'bank_name'           => $bankName,
            'bank_account_number' => $bankNumber,
            'bank_account_holder' => $bankHolder,
            'commission_rate'     => $commissionRate,
            'is_verified'         => $isVerified,
            'updated_at'          => $now,
        ]);

        // Update user account associated with this vendor
        $userModel = new UserModel();
        $user = $userModel->where('company_id', $id)->first();
        if ($user) {
            $userUpdateData = [
                'name'       => $picName . ' (' . $companyName . ')',
                'email'      => $email,
                'phone'      => $picPhone,
                'updated_at' => $now,
            ];
            if (!empty($password)) {
                $userUpdateData['password'] = password_hash($password, PASSWORD_BCRYPT);
            }
            $userModel->update($user['id'], $userUpdateData);
        }

        session()->setFlashdata('success', 'Data Mitra Vendor ' . $companyName . ' (ID: ' . $id . ') berhasil diperbarui.');
        return redirect()->to('/admin/vendors');
    }

    public function deleteVendor(int $id)
    {
        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($id);

        if (!$vendor || $vendor['type'] !== 'vendor') {
            session()->setFlashdata('error', 'Mitra Vendor tidak ditemukan.');
            return redirect()->to('/admin/vendors');
        }

        $orderModel = new OrderModel();
        $activeOrders = $orderModel->where('vendor_company_id', $id)->countAllResults();

        if ($activeOrders > 0) {
            session()->setFlashdata('error', 'Tidak dapat menghapus vendor ' . $vendor['company_name'] . ' karena memiliki ' . $activeOrders . ' riwayat transaksi PO. Silakan cabut akses/nonaktifkan status akun untuk mencegah transaksi baru.');
            return redirect()->to('/admin/vendors');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $productModel = new ProductModel();
        $productModel->where('vendor_company_id', $id)->delete();

        $db->table('rfqs')->where('vendor_company_id', $id)->delete();

        $userModel = new UserModel();
        $userModel->where('company_id', $id)->delete();

        $companyModel->delete($id);

        $db->transComplete();

        session()->setFlashdata('success', 'Mitra Vendor ' . $vendor['company_name'] . ' beserta akun pengguna terkait berhasil dihapus.');
        return redirect()->to('/admin/vendors');
    }

    public function toggleBuyerVerification($id)
    {
        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($id);
        if ($buyer && $buyer['type'] === 'buyer') {
            $newStatus = $buyer['is_verified'] ? 0 : 1;
            $updateData = [
                'is_verified' => $newStatus,
                'updated_at'  => date('Y-m-d H:i:s'),
            ];
            if (!$newStatus) {
                // Jika legalitas dicabut, otomatis bekukan juga fasilitas Kredit TOP
                $updateData['top_approved'] = 0;
                $updateData['max_unpaid_notes'] = 0;
            }
            $companyModel->update($id, $updateData);
            $msg = $newStatus
                ? 'Status legalitas ' . $buyer['company_name'] . ' berhasil diverifikasi! Transaksi aktif dalam mode Bayar di Muka (VA/Escrow). Gunakan tombol "Approval TOP" jika ingin mengaktifkan kredit tempo secara terpisah.'
                : 'Status verifikasi legalitas & akses Kredit TOP untuk ' . $buyer['company_name'] . ' telah dinonaktifkan.';
            session()->setFlashdata('success', $msg);
        }
        return redirect()->back();
    }

    /**
     * Persetujuan / Pencabutan Fasilitas Kredit TOP secara Manual & Terpisah dari Verifikasi Legalitas
     * Memerlukan 5 Checklist KYB Anti-Fraud wajib sebelum TOP dapat diaktifkan.
     */
    public function updateBuyerTopApproval()
    {
        $companyId = (int)$this->request->getPost('company_id');
        $action    = trim((string)($this->request->getPost('action') ?: 'approve'));

        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($companyId);
        if (!$buyer || $buyer['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Perusahaan buyer tidak ditemukan.');
            return redirect()->back();
        }

        $now = date('Y-m-d H:i:s');
        $adminName = session('user_name') ?: 'Superadmin AkuAda';
        $notes = trim((string)$this->request->getPost('top_verification_notes'));

        if ($action === 'revoke') {
            $companyModel->update($companyId, [
                'top_approved'           => 0,
                'max_unpaid_notes'       => 0,
                'top_verification_notes' => $notes !== '' ? $notes : trim(($buyer['top_verification_notes'] ?? '') . "\n[{$now}] Kredit TOP dinonaktifkan oleh {$adminName}."),
                'updated_at'             => $now,
            ]);
            session()->setFlashdata('success', 'Fasilitas Kredit TOP untuk ' . $buyer['company_name'] . ' telah DINONAKTIFKAN. Buyer kini hanya dapat bertransaksi via Bayar di Muka (Bank VA/Escrow).');
            return redirect()->back();
        }

        if ((int)($buyer['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Legalitas ' . $buyer['company_name'] . ' belum diverifikasi. Sahkan legalitas terlebih dahulu sebelum menyetujui Kredit TOP.');
            return redirect()->back();
        }

        // Validasi 5 Checklist KYB Anti-Fraud Wajib
        $requiredItems = array_keys(get_buyer_top_kyb_checklist_items());
        $checkedItems = $this->request->getPost('kyb_checklist') ?? [];
        if (!is_array($checkedItems)) {
            $checkedItems = [];
        }
        $missing = array_diff($requiredItems, $checkedItems);
        if (!empty($missing)) {
            session()->setFlashdata('error', 'Persetujuan Kredit TOP ditolak: Seluruh 5 poin Checklist KYB Anti-Fraud wajib diverifikasi & dicentang terlebih dahulu untuk mencegah penyalahgunaan PT palsu.');
            return redirect()->back();
        }

        $rawMaxNotes = (int)$this->request->getPost('max_unpaid_notes');
        $rawLimit    = (float)$this->request->getPost('credit_limit_top');
        $maxNotes    = ($rawMaxNotes > 0) ? min(20, $rawMaxNotes) : get_max_unpaid_notes_limit();
        $creditLimit = ($rawLimit > 0) ? $rawLimit : (float)get_system_setting('default_credit_limit', 100000000);

        $companyModel->update($companyId, [
            'top_approved'           => 1,
            'max_unpaid_notes'       => $maxNotes,
            'credit_limit_top'       => $creditLimit,
            'top_approved_at'        => $now,
            'top_approved_by'        => $adminName,
            'top_kyb_checklist'      => json_encode(array_values($checkedItems)),
            'top_verification_notes' => $notes,
            'updated_at'             => $now,
        ]);

        // Clear any pending limit increase request for this buyer
        try {
            $settingModel = new \App\Models\SystemSettingModel();
            $settingModel->where('setting_key', 'credit_req_company_' . $companyId)->delete();
            clear_system_settings_cache();
        } catch (\Throwable $e) {
            // Ignore
        }

        session()->setFlashdata('success', 'Fasilitas Kredit TOP untuk ' . $buyer['company_name'] . ' berhasil DIAKTIFKAN (' . $maxNotes . ' Nota aktif, Plafon: ' . ($creditLimit > 0 ? format_rupiah($creditLimit) : 'Sesuai Batas Nota') . '). Alamat pengiriman untuk PO TOP dikunci ke alamat resmi PT.');
        return redirect()->back();
    }

    public function buyers()
    {
        $companyModel = new CompanyModel();
        $buyers = $companyModel->getBuyers();

        return view('admin/buyers', [
            'title'  => 'Manajemen Perusahaan Buyer & Plafon Kredit TOP - Admin AkuAda',
            'buyers' => $buyers
        ]);
    }

    public function buyerContract($id)
    {
        $companyModel = new CompanyModel();
        $company = $companyModel->find((int)$id);

        if (!$company || $company['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Data perusahaan buyer tidak ditemukan.');
            return redirect()->to('/admin/buyers');
        }

        if ((int)($company['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Perusahaan ' . $company['company_name'] . ' belum diverifikasi. Silakan klik tombol "Verif" terlebih dahulu untuk menerbitkan Kontrak Kerjasama & Benefit.');
            return redirect()->to('/admin/buyers');
        }

        $userModel = new UserModel();
        $user = $userModel->where('company_id', (int)$id)->first();

        return view('customer/contract', [
            'title'       => 'Kontrak Kerjasama B2B & Benefit: ' . $company['company_name'] . ' - Superadmin AkuAda',
            'company'     => $company,
            'user'        => $user,
            'isAdminView' => true,
        ]);
    }

    public function createBuyer()
    {
        $defaultCredit = (float)get_system_setting('default_credit_limit', 100000000);
        return view('admin/buyer_create', [
            'title'         => 'Daftarkan Perusahaan Buyer Baru & Alokasi Kredit - Superadmin AkuAda',
            'defaultCredit' => $defaultCredit,
        ]);
    }

    public function storeBuyer()
    {
        $companyName = $this->request->getPost('company_name');
        $legalType = $this->request->getPost('legal_type') ?? 'PT';
        $npwp = $this->request->getPost('npwp');
        $nib = $this->request->getPost('nib');
        $address = $this->request->getPost('address');
        $city = $this->request->getPost('city') ?? 'Jakarta Selatan';
        $province = $this->request->getPost('province') ?? 'DKI Jakarta';
        $phone = $this->request->getPost('phone');
        $website = $this->request->getPost('website');
        $businessField = $this->request->getPost('business_field') ?: 'Perdagangan Umum & Jasa';
        $email = $this->request->getPost('email');
        $picName = $this->request->getPost('pic_name');
        $picPhone = $this->request->getPost('pic_phone');
        $picEmail = $this->request->getPost('pic_email') ?: $email;
        $creditLimit = (float)$this->request->getPost('credit_limit_top');
        $cashbackRateInput = $this->request->getPost('cashback_rate');
        $cashbackRate = ($cashbackRateInput !== null && $cashbackRateInput !== '') ? (float)$cashbackRateInput : null;
        $password = $this->request->getPost('password') ?: get_system_setting('default_account_password', 'admin123');
        $position = $this->request->getPost('position') ?: 'Procurement Manager';

        $slug = url_title($companyName, '-', true);
        $npwpPath   = $this->saveUploadedFile('npwp_file', 'npwp', $slug);
        $nibPath    = $this->saveUploadedFile('nib_file', 'nib', $slug);
        $deedPath   = $this->saveUploadedFile('deed_file', 'akta', $slug);
        $idCardPath = $this->saveUploadedFile('id_card_file', 'ktp', $slug);
        $sppkpPath     = $this->saveUploadedFile('sppkp_file', 'sppkp', $slug);
        $surveyPksPath = $this->saveUploadedFile('survey_pks_file', 'survei_pks', $slug);

        $now = date('Y-m-d H:i:s');

        $companyModel = new CompanyModel();
        $companyId = $companyModel->insert([
            'type'             => 'buyer',
            'company_name'     => $companyName,
            'legal_type'       => $legalType,
            'npwp'             => $npwp,
            'nib'              => $nib,
            'business_field'   => $businessField,
            'address'          => $address,
            'city'             => $city,
            'province'         => $province,
            'phone'            => $phone,
            'website'          => $website,
            'email'            => $email,
            'pic_name'         => $picName,
            'pic_phone'        => $picPhone,
            'pic_email'        => $picEmail,
            'credit_limit_top' => $creditLimit,
            'credit_used_top'  => 0.00,
            'cashback_rate'    => $cashbackRate,
            'cashback_balance' => 0.00,
            'commission_rate'  => 0.00,
            'is_verified'      => 1,
            'npwp_file'        => $npwpPath,
            'nib_file'         => $nibPath,
            'deed_file'        => $deedPath,
            'id_card_file'     => $idCardPath,
            'sppkp_file'       => $sppkpPath,
            'survey_pks_file'  => $surveyPksPath,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        $userModel = new UserModel();
        $userModel->insert([
            'name'       => $picName . ' (' . $companyName . ')',
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'role'       => 'customer',
            'phone'      => $picPhone,
            'company_id' => $companyId,
            'position'   => $position,
            'avatar'     => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=200&q=80',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        session()->setFlashdata('success', 'Perusahaan Buyer ' . $companyName . ' berhasil didaftarkan dengan fasilitas kredit TOP sebesar ' . format_rupiah($creditLimit) . '! Tim procurement dapat login dengan email: ' . $email);
        return redirect()->to('/admin/buyers');
    }

    public function updateBuyerLimit()
    {
        $companyId = (int)$this->request->getPost('company_id');
        $newLimit = (float)$this->request->getPost('credit_limit_top');

        $companyModel = new CompanyModel();
        $companyModel->update($companyId, ['credit_limit_top' => $newLimit]);

        session()->setFlashdata('success', 'Plafon Kredit TOP berhasil diperbarui menjadi ' . format_rupiah($newLimit));
        return redirect()->back();
    }

    public function updateBuyerCashbackRate()
    {
        $companyId = (int)$this->request->getPost('company_id');
        $cashbackRateInput = $this->request->getPost('cashback_rate');

        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($companyId);

        if (!$buyer || $buyer['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Perusahaan buyer tidak ditemukan.');
            return redirect()->back();
        }

        $rateValue = ($cashbackRateInput === '' || $cashbackRateInput === null) ? null : max(0.0, (float)$cashbackRateInput);

        $companyModel->update($companyId, [
            'cashback_rate' => $rateValue,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $displayRate = ($rateValue !== null) ? number_format($rateValue, 2) . '%' : 'Default Sistem (' . get_system_setting('buyer_cashback_rate', 1.0) . '%)';
        session()->setFlashdata('success', 'Persentase cashback untuk ' . $buyer['company_name'] . ' berhasil diperbarui menjadi: ' . $displayRate);

        return redirect()->back();
    }

    public function editBuyer(int $id)
    {
        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($id);

        if (!$buyer || $buyer['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Perusahaan Buyer tidak ditemukan.');
            return redirect()->to('/admin/buyers');
        }

        $userModel = new UserModel();
        $user = $userModel->where('company_id', $id)->first();

        return view('admin/buyer_edit', [
            'title' => 'Edit Perusahaan Buyer: ' . $buyer['company_name'] . ' - Superadmin AkuAda',
            'buyer' => $buyer,
            'user'  => $user,
        ]);
    }

    public function updateBuyer(int $id)
    {
        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($id);

        if (!$buyer || $buyer['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Perusahaan Buyer tidak ditemukan.');
            return redirect()->to('/admin/buyers');
        }

        $companyName       = trim((string)$this->request->getPost('company_name'));
        $legalType         = $this->request->getPost('legal_type') ?? 'PT';
        $npwp              = $this->request->getPost('npwp');
        $nib               = $this->request->getPost('nib');
        $address           = $this->request->getPost('address');
        $city              = $this->request->getPost('city') ?? 'Jakarta Selatan';
        $province          = $this->request->getPost('province') ?? 'DKI Jakarta';
        $phone             = $this->request->getPost('phone');
        $website           = $this->request->getPost('website');
        $businessField     = $this->request->getPost('business_field') ?: 'Perdagangan Umum & Jasa';
        $email             = $this->request->getPost('email');
        $picName           = $this->request->getPost('pic_name');
        $picPhone          = $this->request->getPost('pic_phone');
        $picEmail          = $this->request->getPost('pic_email') ?: $email;
        $creditLimit       = (float)$this->request->getPost('credit_limit_top');
        $cashbackRateInput = $this->request->getPost('cashback_rate');
        $cashbackRate      = ($cashbackRateInput !== null && $cashbackRateInput !== '') ? (float)$cashbackRateInput : null;
        $isVerified        = $this->request->getPost('is_verified') ? 1 : 0;
        $password          = $this->request->getPost('password');
        $position          = $this->request->getPost('position') ?: 'Procurement Manager';

        $slug = url_title($companyName, '-', true);
        $npwpPath   = $this->saveUploadedFile('npwp_file', 'npwp', $slug) ?: ($buyer['npwp_file'] ?? null);
        $nibPath    = $this->saveUploadedFile('nib_file', 'nib', $slug) ?: ($buyer['nib_file'] ?? null);
        $deedPath   = $this->saveUploadedFile('deed_file', 'akta', $slug) ?: ($buyer['deed_file'] ?? null);
        $idCardPath = $this->saveUploadedFile('id_card_file', 'ktp', $slug) ?: ($buyer['id_card_file'] ?? null);
        $sppkpPath     = $this->saveUploadedFile('sppkp_file', 'sppkp', $slug) ?: ($buyer['sppkp_file'] ?? null);
        $surveyPksPath = $this->saveUploadedFile('survey_pks_file', 'survei_pks', $slug) ?: ($buyer['survey_pks_file'] ?? null);

        $now = date('Y-m-d H:i:s');

        $companyModel->update($id, [
            'company_name'     => $companyName,
            'legal_type'       => $legalType,
            'npwp'             => $npwp,
            'nib'              => $nib,
            'business_field'   => $businessField,
            'address'          => $address,
            'city'             => $city,
            'province'         => $province,
            'phone'            => $phone,
            'website'          => $website,
            'email'            => $email,
            'pic_name'         => $picName,
            'pic_phone'        => $picPhone,
            'pic_email'        => $picEmail,
            'credit_limit_top' => $creditLimit,
            'cashback_rate'    => $cashbackRate,
            'is_verified'      => $isVerified,
            'npwp_file'        => $npwpPath,
            'nib_file'         => $nibPath,
            'deed_file'        => $deedPath,
            'id_card_file'     => $idCardPath,
            'sppkp_file'       => $sppkpPath,
            'survey_pks_file'  => $surveyPksPath,
            'updated_at'       => $now,
        ]);

        $userModel = new UserModel();
        $user = $userModel->where('company_id', $id)->first();
        if ($user) {
            $userUpdateData = [
                'name'       => $picName . ' (' . $companyName . ')',
                'email'      => $email,
                'phone'      => $picPhone,
                'position'   => $position,
                'updated_at' => $now,
            ];
            if (!empty($password)) {
                $userUpdateData['password'] = password_hash($password, PASSWORD_BCRYPT);
            }
            $userModel->update($user['id'], $userUpdateData);
        }

        session()->setFlashdata('success', 'Data Perusahaan Buyer ' . $companyName . ' (ID: ' . $id . ') berhasil diperbarui.');
        return redirect()->to('/admin/buyers');
    }

    public function deleteBuyer(int $id)
    {
        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($id);

        if (!$buyer || $buyer['type'] !== 'buyer') {
            session()->setFlashdata('error', 'Perusahaan Buyer tidak ditemukan.');
            return redirect()->to('/admin/buyers');
        }

        $orderModel = new OrderModel();
        $activeOrders = $orderModel->where('customer_company_id', $id)->countAllResults();

        if ($activeOrders > 0) {
            session()->setFlashdata('error', 'Tidak dapat menghapus buyer ' . $buyer['company_name'] . ' karena memiliki ' . $activeOrders . ' riwayat transaksi PO. Silakan cabut akses/nonaktifkan status akun untuk mencegah pesanan baru.');
            return redirect()->to('/admin/buyers');
        }

        $db = \Config\Database::connect();
        $withdrawalCount = $db->table('buyer_withdrawals')->where('company_id', $id)->countAllResults();
        if ($withdrawalCount > 0) {
            session()->setFlashdata('error', 'Tidak dapat menghapus buyer ' . $buyer['company_name'] . ' karena memiliki riwayat penarikan dana cashback. Silakan cabut status verifikasi untuk menonaktifkan akun.');
            return redirect()->to('/admin/buyers');
        }

        $db->transStart();

        $userModel = new UserModel();
        $userModel->where('company_id', $id)->delete();

        $db->table('buyer_cashback_mutations')->where('company_id', $id)->delete();
        $db->table('rfqs')->where('customer_company_id', $id)->delete();

        $companyModel->delete($id);

        $db->transComplete();

        session()->setFlashdata('success', 'Perusahaan Buyer ' . $buyer['company_name'] . ' beserta akun pengguna terkait berhasil dihapus.');
        return redirect()->to('/admin/buyers');
    }

    public function buyerWithdrawals()
    {
        $withdrawalModel = new BuyerWithdrawalModel();
        $withdrawals = $withdrawalModel->getWithdrawalsWithCompany();

        $companyModel = new CompanyModel();
        $totalCashbackAllBuyers = (float)($companyModel->where('type', 'buyer')->selectSum('cashback_balance')->first()['cashback_balance'] ?? 0);

        $pendingCount = 0;
        $totalPending = 0.0;
        $totalCompleted = 0.0;

        foreach ($withdrawals as $w) {
            if ($w['status'] === 'pending') {
                $pendingCount++;
                $totalPending += (float)$w['amount'];
            } elseif ($w['status'] === 'completed') {
                $totalCompleted += (float)$w['amount'];
            }
        }

        return view('admin/buyer_withdrawals', [
            'title'                  => 'Pencairan Saldo Cashback Buyer - Admin AkuAda',
            'withdrawals'            => $withdrawals,
            'pendingCount'           => $pendingCount,
            'totalPending'           => $totalPending,
            'totalCompleted'         => $totalCompleted,
            'totalCashbackAllBuyers' => $totalCashbackAllBuyers,
        ]);
    }

    public function processBuyerWithdrawal()
    {
        $withdrawalId = (int)$this->request->getPost('withdrawal_id');
        $action = $this->request->getPost('action'); // 'approve' or 'reject'
        $adminNotes = trim((string)$this->request->getPost('admin_notes'));
        $transferProof = trim((string)$this->request->getPost('transfer_proof'));

        $withdrawalModel = new BuyerWithdrawalModel();
        $withdrawal = $withdrawalModel->find($withdrawalId);

        if (!$withdrawal) {
            session()->setFlashdata('error', 'Data pengajuan penarikan dana tidak ditemukan.');
            return redirect()->to('/admin/buyer-withdrawals');
        }

        if ($withdrawal['status'] !== 'pending') {
            session()->setFlashdata('warning', 'Pengajuan penarikan ini sudah diproses sebelumnya.');
            return redirect()->to('/admin/buyer-withdrawals');
        }

        $companyModel = new CompanyModel();
        $company = $companyModel->find($withdrawal['company_id']);

        if (!$company) {
            session()->setFlashdata('error', 'Perusahaan buyer tidak ditemukan.');
            return redirect()->to('/admin/buyer-withdrawals');
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $currentAdminName = session('user_name') ?: 'Finance Admin';

        if ($action === 'approve') {
            $amount = (float)$withdrawal['amount'];
            $currentBalance = (float)($company['cashback_balance'] ?? 0);

            if ($currentBalance < $amount) {
                session()->setFlashdata('error', 'Gagal memproses penarikan: Saldo cashback buyer saat ini (' . format_rupiah($currentBalance) . ') kurang dari nominal penarikan (' . format_rupiah($amount) . ').');
                return redirect()->to('/admin/buyer-withdrawals');
            }

            $db->transStart();

            $newBalance = $currentBalance - $amount;
            $companyModel->update($withdrawal['company_id'], [
                'cashback_balance' => $newBalance,
                'updated_at'       => $now,
            ]);

            $withdrawalModel->update($withdrawalId, [
                'status'         => 'completed',
                'admin_notes'    => $adminNotes ?: 'Transfer penarikan cashback telah berhasil diproses ke rekening buyer.',
                'transfer_proof' => $transferProof ?: 'TRF-' . date('YmdHis'),
                'processed_by'   => $currentAdminName,
                'processed_at'   => $now,
                'updated_at'     => $now,
            ]);

            $mutationModel = new BuyerCashbackMutationModel();
            $mutationModel->recordMutation(
                (int)$withdrawal['company_id'],
                'debit',
                $amount,
                $newBalance,
                'Penarikan cashback #' . $withdrawal['withdrawal_number'] . ' ke ' . $withdrawal['bank_name'] . ' ' . $withdrawal['bank_account_number'] . ' a/n ' . $withdrawal['bank_account_holder'] . ' (Ref: ' . ($transferProof ?: '-') . ')',
                null,
                $withdrawalId
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                session()->setFlashdata('error', 'Terjadi kesalahan sistem saat memproses transaksi penarikan.');
            } else {
                try {
                    \App\Models\CoaModel::syncOrdersToJournals();
                } catch (\Throwable $e) {}
                session()->setFlashdata('success', 'Pencairan cashback #' . $withdrawal['withdrawal_number'] . ' sebesar ' . format_rupiah($amount) . ' untuk ' . $company['company_name'] . ' berhasil disetujui! Saldo buyer telah otomatis terpotong.');
            }
        } elseif ($action === 'reject') {
            $withdrawalModel->update($withdrawalId, [
                'status'         => 'rejected',
                'admin_notes'    => $adminNotes ?: 'Pengajuan penarikan dana ditolak oleh finance.',
                'processed_by'   => $currentAdminName,
                'processed_at'   => $now,
                'updated_at'     => $now,
            ]);

            session()->setFlashdata('success', 'Pengajuan penarikan dana #' . $withdrawal['withdrawal_number'] . ' telah ditolak. Saldo buyer tetap utuh.');
        }

        return redirect()->to('/admin/buyer-withdrawals');
    }

    public function approveOverlimit()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if ($order) {
            $companyModel = new CompanyModel();
            $buyer = $companyModel->find($order['customer_company_id']);
            if ($buyer) {
                $neededLimit = max((float)$buyer['credit_limit_top'], (float)$buyer['credit_used_top']);
                $step = max(1000000, (float)get_system_setting('credit_step_amount', 25000000));
                $newApprovedLimit = ceil($neededLimit / $step) * $step;
                $companyModel->update($buyer['id'], ['credit_limit_top' => $newApprovedLimit]);
            }

            $cleanNotes = preg_replace('/\[OVER-LIMIT REQUEST:[^\]]+\]\s*/', '[OVER-LIMIT DISETUJUI ADMIN] ', (string)($order['customer_notes'] ?? ''));
            $orderModel->update($orderId, [
                'order_status'   => ($order['order_status'] === 'po_issued') ? 'in_production' : $order['order_status'],
                'customer_notes' => $cleanNotes,
            ]);

            $logModel = new OrderStatusLogModel();
            $logModel->logStatus($orderId, 'in_production', 'Persetujuan Over-Limit Plafon Kredit TOP', 'Superadmin menyetujui pengajuan Over-Limit PO dan menaikkan plafon kredit buyer.', session('user_name') ?? 'Superadmin');

            session()->setFlashdata('success', 'Pengajuan Over-Limit PO berhasil disetujui dan plafon kredit perusahaan buyer telah dinaikkan secara otomatis!');
        }
        return redirect()->back();
    }

    protected function _unusedPlaceholder()
    {
        return redirect()->back();
    }

    public function products()
    {
        $productModel = new ProductModel();
        $products = $productModel->getAllProductsForAdmin(100);

        return view('admin/products', [
            'title'    => 'Pengawasan Master Barang Pengadaan - Admin AkuAda',
            'products' => $products
        ]);
    }

    public function downloadTemplateCsv()
    {
        $format = strtolower((string)($this->request->getGet('format') ?? 'xlsx'));
        if ($format === 'csv') {
            $csvContent = ProductExcelHelper::generateCsvTemplate(true);
            $filename = 'template_import_produk_superadmin_' . date('Ymd_His') . '.csv';

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($csvContent));
            header('Cache-Control: max-age=0');
            header('Pragma: public');
            header('Expires: 0');

            echo $csvContent;
            exit;
        }

        $xlsxContent = ProductExcelHelper::generateTemplate(true);
        $filename = 'template_import_produk_superadmin_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($xlsxContent));
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        header('Expires: 0');

        echo $xlsxContent;
        exit;
    }

    public function importCsv()
    {
        $file = $this->request->getFile('csv_file');

        if (!$file || !$file->isValid()) {
            session()->setFlashdata('error', 'File tidak ditemukan atau gagal diunggah.');
            return redirect()->to('/admin/products');
        }

        $extension = strtolower($file->getClientExtension());
        if (!in_array($extension, ['xlsx', 'csv', 'txt'])) {
            session()->setFlashdata('error', 'Format file harus berekstensi Excel (.xlsx) atau CSV (.csv).');
            return redirect()->to('/admin/products');
        }

        $tempPath = $file->getTempName();
        $rows = ProductExcelHelper::parseUploadedFile($tempPath, $extension);

        if (empty($rows)) {
            session()->setFlashdata('error', 'File kosong atau tidak memiliki data yang dapat dibaca.');
            return redirect()->to('/admin/products');
        }

        $headerRow = array_shift($rows);
        $headerMap = [];
        foreach ($headerRow as $colIdx => $colName) {
            $cleanName = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-', '(', ')', '/', '='], '_', $colName))));
            $headerMap[$cleanName] = $colIdx;
        }

        $companyModel = new CompanyModel();
        $allVendors = $companyModel->where('type', 'vendor')->findAll();
        $defaultVendor = !empty($allVendors) ? $allVendors[0] : null;

        $categoryModel = new CategoryModel();
        $allCategories = $categoryModel->findAll();
        $defaultCategory = !empty($allCategories) ? $allCategories[0] : null;

        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $now = date('Y-m-d H:i:s');
        $importedCount = 0;
        $importedVariantCount = 0;
        $skippedCount = 0;
        $importedProductMap = [];

        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($rows as $row) {
            if (empty(array_filter($row, fn($v) => trim((string)$v) !== ''))) {
                continue;
            }

            $getVal = function(array $aliases, $default = '') use ($headerMap, $row) {
                foreach ($aliases as $alias) {
                    if (isset($headerMap[$alias]) && isset($row[$headerMap[$alias]])) {
                        $val = trim((string)$row[$headerMap[$alias]]);
                        if ($val !== '') {
                            return $val;
                        }
                    }
                }
                return $default;
            };

            $name = $getVal(['nama_barang_wajib', 'nama_barang', 'name', 'nama']);
            if (empty($name)) {
                $skippedCount++;
                continue;
            }

            // Vendor Matching (Mendukung ID Angka atau Nama PT)
            $vendorIdentifier = $getVal(['vendor_id_wajib_angka', 'vendor_id_angka_wajib', 'vendor_id', 'vendor_id_nama_pt', 'vendor', 'vendor_name', 'nama_vendor', 'id_vendor']);
            $matchedVendor = null;
            if (!empty($vendorIdentifier)) {
                if (is_numeric($vendorIdentifier)) {
                    foreach ($allVendors as $v) {
                        if ((int)$v['id'] === (int)$vendorIdentifier) {
                            $matchedVendor = $v;
                            break;
                        }
                    }
                }
                if (!$matchedVendor) {
                    foreach ($allVendors as $v) {
                        if (strcasecmp($v['company_name'], $vendorIdentifier) === 0 || stripos($v['company_name'], $vendorIdentifier) !== false || stripos($vendorIdentifier, $v['company_name']) !== false) {
                            $matchedVendor = $v;
                            break;
                        }
                    }
                }
            }

            if (!$matchedVendor && $defaultVendor) {
                $matchedVendor = $defaultVendor;
            }

            if (!$matchedVendor) {
                $skippedCount++;
                continue;
            }

            // Category Matching (mendukung ID Angka atau Teks)
            $rawCat = $getVal(['kategori_id_id_angka_teks', 'kategori_id_angka_teks', 'kategori_id', 'kategori', 'category', 'category_id', 'id_kategori']);
            $matchedCategoryId = ProductExcelHelper::resolveCategoryId($rawCat, $allCategories, $defaultCategory['id'] ?? 1);

            // Sanitasi Harga Regular
            $rawPrice = $getVal(['harga_b2b_regular_rp', 'harga_b2b', 'price_regular', 'harga'], '0');
            $cleanPrice = (float)str_replace(['Rp', 'rp', '.', ' '], '', str_replace(',', '.', $rawPrice));
            if ($cleanPrice <= 0) {
                $skippedCount++;
                continue;
            }

            // SKU & Barcode: Jika kosong otomatis dibuatkan sistem
            $rawSku = $getVal(['sku_kosong_otomatis', 'sku']);
            $sku = !empty($rawSku) ? $rawSku : ('SKU-AKU-' . strtoupper(substr(md5(uniqid($name . microtime(), true)), 0, 8)));

            $rawBarcode = $getVal(['barcode_kosong_otomatis', 'barcode']);
            $barcode = !empty($rawBarcode) ? $rawBarcode : ('899' . str_pad((string)rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT));

            $brand = $getVal(['merk_brand', 'merk', 'brand'], 'Generic');
            
            // Satuan UOM (mendukung Kode Angka 1-12 atau Teks Pcs/Box dll)
            $rawUom = $getVal(['satuan_uom_kode_angka_teks', 'satuan_uom', 'uom', 'satuan']);
            $uom = ProductExcelHelper::resolveUom($rawUom);

            // Stok, MOQ, Berat, Lead Time dengan nilai default yang aman
            $rawStock = $getVal(['stok_kosong_100', 'stok', 'stock']);
            $stock = ($rawStock !== '' && is_numeric(str_replace(['.', ','], '', $rawStock))) ? max(0, (int)str_replace(['.', ','], '', $rawStock)) : 100;

            $rawMoq = $getVal(['moq_min_order_kosong_1', 'moq']);
            $moq = ($rawMoq !== '' && is_numeric(str_replace(['.', ','], '', $rawMoq))) ? max(1, (int)str_replace(['.', ','], '', $rawMoq)) : 1;

            $rawWeight = $getVal(['berat_gram_kosong_500', 'berat_gram', 'weight']);
            $weight = ($rawWeight !== '' && is_numeric(str_replace(['.', ','], '', $rawWeight))) ? max(1, (int)str_replace(['.', ','], '', $rawWeight)) : 500;

            $rawLeadTime = $getVal(['lead_time_hari_kosong_2', 'lead_time_hari', 'lead_time']);
            $leadTime = ($rawLeadTime !== '' && is_numeric(str_replace(['.', ','], '', $rawLeadTime))) ? max(1, (int)str_replace(['.', ','], '', $rawLeadTime)) : 2;

            $tkdn = (float)str_replace(',', '.', $getVal(['tkdn_persen_kosong_0', 'tkdn_persen', 'tkdn'], '0'));

            // PPN & Sample (1 = Ya, 0 = Tidak)
            $rawPpn = strtolower($getVal(['kena_ppn_1ya_0tidak', 'kena_ppn', 'is_taxable'], '1'));
            $isTaxable = in_array($rawPpn, ['0', 'tidak', 'no', 'false']) ? 0 : 1;

            $rawSample = strtolower($getVal(['bisa_sample_1ya_0tidak', 'bisa_sample', 'is_sample_available'], '1'));
            $isSample = in_array($rawSample, ['0', 'tidak', 'no', 'false']) ? 0 : 1;

            $desc = $getVal(['deskripsi_barang', 'deskripsi', 'description'], 'Pengadaan ' . $name . ' berkualitas untuk kebutuhan korporat.');
            $spec = $getVal(['spesifikasi_teknis', 'spesifikasi', 'spec_details'], '');
            $imageUrl = $getVal(['url_foto_barang', 'gambar_url', 'image_url'], 'https://images.unsplash.com/photo-1589330694653-dad6d3240e2b?auto=format&fit=crop&w=600&q=80');
            $contractFee = (float)($matchedVendor['commission_rate'] ?? get_default_vendor_fee_rate());
            $targetVendorId = (int)$matchedVendor['id'];
            $variantAttrs = ProductExcelHelper::extractVariantAttributesFromRow($headerRow, $headerMap, $row);

            if (!empty($variantAttrs)) {
                $groupKey = $targetVendorId . '||' . mb_strtolower(trim($name));
                if (!isset($importedProductMap[$groupKey])) {
                    $existingParent = $productModel->where('vendor_company_id', $targetVendorId)
                                                   ->where('name', $name)
                                                   ->first();
                    if ($existingParent) {
                        $importedProductMap[$groupKey] = [
                            'id'  => (int)$existingParent['id'],
                            'sku' => (string)$existingParent['sku'],
                            'seq' => (int)$variantModel->where('product_id', (int)$existingParent['id'])->countAllResults(),
                        ];
                    } else {
                        $slug = url_title($name, '-', true) . '-' . rand(1000, 9999);
                        $newParentId = $productModel->insert([
                            'vendor_company_id'   => $targetVendorId,
                            'category_id'         => $matchedCategoryId,
                            'name'                => $name,
                            'slug'                => $slug,
                            'sku'                 => $sku,
                            'barcode'             => $barcode,
                            'brand'               => $brand,
                            'uom'                 => $uom,
                            'description'         => $desc,
                            'spec_details'        => $spec,
                            'price_regular'       => $cleanPrice,
                            'moq'                 => $moq,
                            'stock'               => $stock,
                            'weight_gram'         => $weight,
                            'lead_time_days'      => $leadTime,
                            'is_taxable'          => $isTaxable,
                            'ppn_percent'         => get_ppn_rate(),
                            'vendor_fee_percent'  => $contractFee,
                            'tkdn_percent'        => $tkdn,
                            'is_sample_available' => $isSample,
                            'image_url'           => $imageUrl,
                            'status'              => 'active',
                            'created_at'          => $now,
                            'updated_at'          => $now,
                        ]);
                        $importedCount++;
                        $importedProductMap[$groupKey] = [
                            'id'  => (int)$newParentId,
                            'sku' => $sku,
                            'seq' => 0,
                        ];
                    }
                }

                $importedProductMap[$groupKey]['seq']++;
                $parentInfo = $importedProductMap[$groupKey];
                $vSku = !empty($rawSku) ? $rawSku : ($parentInfo['sku'] . '-V' . $parentInfo['seq']);
                $legacy = ProductVariantModel::extractLegacyColorMaterial($variantAttrs);

                $variantModel->insert([
                    'product_id'      => $parentInfo['id'],
                    'color'           => $legacy['color'],
                    'material'        => $legacy['material'],
                    'variant_label'   => ProductVariantModel::buildVariantLabelFromAttributes($variantAttrs),
                    'attributes_json' => json_encode($variantAttrs, JSON_UNESCAPED_UNICODE),
                    'sku'             => $vSku,
                    'price_regular'   => $cleanPrice,
                    'stock'           => $stock,
                    'image_url'       => $getVal(['url_foto_barang', 'gambar_url', 'image_url']) ?: null,
                    'is_active'       => 1,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $importedVariantCount++;
            } else {
                $slug = url_title($name, '-', true) . '-' . rand(1000, 9999);

                $productModel->insert([
                    'vendor_company_id'   => $targetVendorId,
                    'category_id'         => $matchedCategoryId,
                    'name'                => $name,
                    'slug'                => $slug,
                    'sku'                 => $sku,
                    'barcode'             => $barcode,
                    'brand'               => $brand,
                    'uom'                 => $uom,
                    'description'         => $desc,
                    'spec_details'        => $spec,
                    'price_regular'       => $cleanPrice,
                    'moq'                 => $moq,
                    'stock'               => $stock,
                    'weight_gram'         => $weight,
                    'lead_time_days'      => $leadTime,
                    'is_taxable'          => $isTaxable,
                    'ppn_percent'         => get_ppn_rate(),
                    'vendor_fee_percent'  => $contractFee,
                    'tkdn_percent'        => $tkdn,
                    'is_sample_available' => $isSample,
                    'image_url'           => $imageUrl,
                    'status'              => 'active',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);

                $importedCount++;
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            session()->setFlashdata('error', 'Terjadi kesalahan pada database saat memproses import barang.');
        } else {
            $msg = "Superadmin berhasil mengimpor $importedCount master barang" . ($importedVariantCount > 0 ? " dan $importedVariantCount varian" : '') . " ke katalog B2B!";
            if ($skippedCount > 0) {
                $msg .= " ($skippedCount baris dilewati karena format tidak sesuai/vendor tidak ditemukan)";
            }
            session()->setFlashdata('success', $msg);
        }

        return redirect()->to('/admin/products');
    }

    public function toggleProductStatus($id)
    {
        $productModel = new ProductModel();
        $product = $productModel->find($id);
        if ($product) {
            $newStatus = ($product['status'] === 'active') ? 'inactive' : 'active';
            $productModel->update($id, ['status' => $newStatus]);
            session()->setFlashdata('success', 'Status produk "' . $product['name'] . '" diubah menjadi ' . strtoupper($newStatus));
        }
        return redirect()->back();
    }

    public function deleteProduct($id)
    {
        $productModel = new ProductModel();
        $product = $productModel->find($id);
        if ($product) {
            $productModel->update($id, ['status' => 'inactive']);
            session()->setFlashdata('toast', 'Barang "' . $product['name'] . '" dinonaktifkan dari katalog.');
        }
        return redirect()->back();
    }

    public function orderDetail($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan');
        }

        // Jika pembayaran tagihan telah lunas tapi belum terhitung cashback-nya, kreditkan sekarang
        if (($order['payment_status'] ?? '') === 'paid' && empty($order['is_cashback_awarded'])) {
            process_buyer_order_cashback((int)$id);
            $order = $orderModel->getOrderWithItems($id);
        }

        $reviewModel = new OrderReviewModel();
        $review = $reviewModel->getByOrder((int)$id);

        $returnModel = new OrderReturnModel();
        $returns = $returnModel->getReturnsByOrder((int)$id);
        $latestReturn = !empty($returns) ? $returns[0] : null;

        $companyModel = new CompanyModel();
        $vendorCompany = $companyModel->find($order['vendor_company_id']);

        return view('admin/order_detail', [
            'title' => 'Detail PO & Audit Log Transaksi #' . ($order['po_number'] ?? $order['order_number']) . ' - Superadmin AkuAda',
            'order'  => $order,
            'vendorCompany' => $vendorCompany,
            'review'       => $review,
            'returns'      => $returns,
            'latestReturn' => $latestReturn,
        ]);
    }

    public function statusLogs()
    {
        $logModel = new OrderStatusLogModel();
        $logs = $logModel->select('order_status_logs.*, orders.po_number, orders.order_number, orders.delivery_proof_photo, orders.recipient_name, buyer.company_name as buyer_name, vendor.company_name as vendor_name')
                         ->join('orders', 'orders.id = order_status_logs.order_id', 'left')
                         ->join('companies as buyer', 'buyer.id = orders.customer_company_id', 'left')
                         ->join('companies as vendor', 'vendor.id = orders.vendor_company_id', 'left')
                         ->orderBy('order_status_logs.id', 'DESC')
                         ->findAll(100);

        return view('admin/status_logs', [
            'title' => 'Audit Log Status Transaksi B2B (Timeline History) - Admin AkuAda',
            'logs'  => $logs
        ]);
    }

    public function categories()
    {
        $catModel = new CategoryModel();
        $categories = $catModel->getWithCount();

        return view('admin/categories', [
            'title'      => 'Manajemen Kategori Pengadaan B2B - Admin AkuAda',
            'categories' => $categories,
        ]);
    }

    public function storeCategory()
    {
        $name = $this->request->getPost('name');
        $slug = $this->request->getPost('slug') ?: url_title($name, '-', true);
        $icon = $this->request->getPost('icon') ?: 'category';
        $desc = $this->request->getPost('description');
        $order = (int)($this->request->getPost('sort_order') ?? 0);

        $catModel = new CategoryModel();
        $catModel->insert([
            'name'        => $name,
            'slug'        => $slug,
            'icon'        => $icon,
            'description' => $desc,
            'sort_order'  => $order,
        ]);

        session()->setFlashdata('success', 'Kategori baru "' . $name . '" berhasil ditambahkan!');
        return redirect()->to('/admin/categories');
    }

    public function updateCategory($id)
    {
        $name = $this->request->getPost('name');
        $slug = $this->request->getPost('slug') ?: url_title($name, '-', true);
        $icon = $this->request->getPost('icon') ?: 'category';
        $desc = $this->request->getPost('description');
        $order = (int)($this->request->getPost('sort_order') ?? 0);

        $catModel = new CategoryModel();
        $catModel->update($id, [
            'name'        => $name,
            'slug'        => $slug,
            'icon'        => $icon,
            'description' => $desc,
            'sort_order'  => $order,
        ]);

        session()->setFlashdata('success', 'Data kategori "' . $name . '" berhasil diperbarui!');
        return redirect()->to('/admin/categories');
    }

    public function deleteCategory($id)
    {
        $prodModel = new ProductModel();
        $count = $prodModel->where('category_id', $id)->countAllResults();

        if ($count > 0) {
            session()->setFlashdata('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $count . ' produk pengadaan.');
            return redirect()->to('/admin/categories');
        }

        $catModel = new CategoryModel();
        $cat = $catModel->find($id);
        $catModel->delete($id);

        session()->setFlashdata('success', 'Kategori "' . ($cat['name'] ?? '') . '" berhasil dihapus.');
        return redirect()->to('/admin/categories');
    }

    public function rfqDetail($id)
    {
        $rfqModel = new RfqModel();
        $rfq = $rfqModel->getRfqWithItems($id);

        if (!$rfq) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('RFQ tidak ditemukan');
        }

        return view('admin/rfq_detail', [
            'title' => 'Detail RFQ Pengadaan #' . $rfq['rfq_number'] . ' - Superadmin AkuAda',
            'rfq'   => $rfq
        ]);
    }

    public function updateRfqStatus()
    {
        $rfqId = (int)$this->request->getPost('rfq_id');
        $status = $this->request->getPost('status');

        $rfqModel = new RfqModel();
        $rfqModel->update($rfqId, [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        session()->setFlashdata('success', 'Status RFQ #' . $rfqId . ' berhasil diperbarui menjadi ' . strtoupper($status));
        return redirect()->back();
    }

    public function users()
    {
        $userModel = new UserModel();
        $companyModel = new CompanyModel();

        $roleFilter = $this->request->getGet('role');
        $searchQuery = trim((string)$this->request->getGet('q'));
        $users = $userModel->getAllUsersWithCompany($roleFilter, $searchQuery);
        $companies = $companyModel->orderBy('company_name', 'ASC')->findAll();

        return view('admin/users', [
            'title'       => 'Manajemen Akun Pengguna (Users) - Superadmin AkuAda',
            'users'       => $users,
            'companies'   => $companies,
            'roleFilter'  => $roleFilter,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function deleteUser($id)
    {
        $userModel = new UserModel();
        $user = $userModel->find($id);

        if (!$user) {
            session()->setFlashdata('error', 'Akun pengguna tidak ditemukan.');
            return redirect()->to('/admin/users');
        }

        // Jangan izinkan hapus akun Superadmin ID 1 atau user yang sedang login
        if ((int)$id === 1 || (int)$id === (int)session('user_id')) {
            session()->setFlashdata('error', 'Tidak dapat menghapus akun Superadmin utama atau akun yang sedang aktif digunakan.');
            return redirect()->to('/admin/users');
        }

        $userName = $user['name'];
        $userEmail = $user['email'];
        $userModel->delete($id);

        session()->setFlashdata('success', 'Akun pengguna "' . $userName . '" (' . $userEmail . ') berhasil dihapus secara permanen.');
        return redirect()->to('/admin/users');
    }

    public function storeUser()
    {
        $name = $this->request->getPost('name');
        $email = $this->request->getPost('email');
        $phone = $this->request->getPost('phone');
        $role = $this->request->getPost('role') ?? 'customer';
        $companyId = $this->request->getPost('company_id') ?: null;
        $position = $this->request->getPost('position') ?: 'Staff';
        $password = $this->request->getPost('password') ?: get_system_setting('default_account_password', 'admin123');
        $status = $this->request->getPost('status') ?: 'active';

        $now = date('Y-m-d H:i:s');
        $userModel = new UserModel();
        $userModel->insert([
            'name'       => $name,
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'role'       => $role,
            'phone'      => $phone,
            'company_id' => $companyId,
            'position'   => $position,
            'status'     => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        session()->setFlashdata('success', 'Pengguna baru ' . $name . ' (' . strtoupper($role) . ') berhasil dibuat!');
        return redirect()->to('/admin/users');
    }

    public function updateUser($id)
    {
        $name = $this->request->getPost('name');
        $email = $this->request->getPost('email');
        $phone = $this->request->getPost('phone');
        $role = $this->request->getPost('role');
        $companyId = $this->request->getPost('company_id') ?: null;
        $position = $this->request->getPost('position');
        $status = $this->request->getPost('status');

        $data = [
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'role'       => $role,
            'company_id' => $companyId,
            'position'   => $position,
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $userModel = new UserModel();
        $userModel->update($id, $data);

        session()->setFlashdata('success', 'Data pengguna ' . $name . ' berhasil diperbarui.');
        return redirect()->to('/admin/users');
    }

    public function toggleUserStatus($id)
    {
        $userModel = new UserModel();
        $user = $userModel->find($id);
        if ($user) {
            $newStatus = ($user['status'] === 'active') ? 'suspended' : 'active';
            $userModel->update($id, ['status' => $newStatus]);
            session()->setFlashdata('toast', 'Status akun ' . $user['name'] . ' diubah menjadi ' . strtoupper($newStatus));
        }
        return redirect()->back();
    }

    public function resetUserPassword($id)
    {
        $userModel = new UserModel();
        $user = $userModel->find($id);
        $newPassword = $this->request->getPost('new_password') ?: get_system_setting('default_account_password', 'admin123');

        if ($user) {
            $userModel->update($id, [
               'password'   => password_hash($newPassword, PASSWORD_BCRYPT),
               'updated_at' => date('Y-m-d H:i:s'),
            ]);
            session()->setFlashdata('success', 'Kata sandi untuk ' . $user['email'] . ' berhasil direset menjadi: ' . $newPassword);
        }
        return redirect()->back();
    }

    public function rfqs()
    {
        $rfqModel = new RfqModel();
        $rfqs = $rfqModel->getDetailedRfqs();

        return view('admin/rfqs', [
            'title' => 'Pengawasan Permintaan Penawaran (RFQ) - Admin AkuAda',
            'rfqs'  => $rfqs
        ]);
    }

    public function settings()
    {
        $settingModel = new SettingModel();
        $settings = $settingModel->getGrouped();

        return view('admin/settings', [
            'title'    => 'Pengaturan Terpusat Sistem & Pajak - Admin AkuAda',
            'settings' => $settings
        ]);
    }

    public function updateSettings()
    {
        $settingModel = new SettingModel();
        $posts = $this->request->getPost();

        $orderId = (int)($posts['order_id'] ?? 0);
        $orderShipAmt = $posts['order_shipping_amount'] ?? null;
        $activeTab = $posts['active_tab'] ?? '';
        $bankSubmitted = !empty($posts['bank_accounts_submitted']);
        $bankNames      = is_array($posts['bank_name'] ?? null) ? $posts['bank_name'] : [];
        $bankNumbers    = is_array($posts['bank_number'] ?? null) ? $posts['bank_number'] : [];
        $bankHolders    = is_array($posts['bank_holder'] ?? null) ? $posts['bank_holder'] : [];
        $bankCurrencies = is_array($posts['bank_currency'] ?? null) ? $posts['bank_currency'] : [];
        $bankLabels     = is_array($posts['bank_label'] ?? null) ? $posts['bank_label'] : [];

        unset(
            $posts['order_id'],
            $posts['order_shipping_amount'],
            $posts['active_tab'],
            $posts['bank_accounts_submitted'],
            $posts['bank_name'],
            $posts['bank_number'],
            $posts['bank_holder'],
            $posts['bank_currency'],
            $posts['bank_label']
        );

        foreach ($posts as $key => $value) {
            if ($key !== 'csrf_test_name' && !is_array($value)) {
                $group = 'general';
                $type = 'string';

                if (str_starts_with($key, 'vendor_fee_') || in_array($key, ['buyer_cashback_percent', 'vendor_payout_days'])) {
                    $group = 'fee';
                    if (is_numeric($value)) $type = 'number';
                } elseif (in_array($key, ['ppn_rate', 'pph_22_rate', 'tax_nsfp_prefix'])) {
                    $group = 'tax';
                    $type = 'number';
                } elseif (in_array($key, ['max_unpaid_notes_limit', 'allowed_top_terms', 'default_shipping_amount', 'free_shipping_region', 'default_credit_limit', 'max_credit_limit', 'credit_step_amount'])) {
                    $group = 'payment';
                    if (in_array($key, ['max_unpaid_notes_limit', 'default_shipping_amount', 'default_credit_limit', 'max_credit_limit', 'credit_step_amount'])) $type = 'number';
                } elseif (str_starts_with($key, 'inv_')) {
                    $group = 'invoice';
                } elseif (str_starts_with($key, 'chat_')) {
                    $group = 'chat_security';
                }

                $settingModel->updateValue($key, $value, $group, $type);
            }
        }

        // Simpan daftar rekening bank AkuAda dinamis (opsional 0..N rekening) & sinkronkan legacy + COA Bank
        if ($bankSubmitted) {
            $cleanBanks = [];
            $maxRows = max(count($bankNames), count($bankNumbers), count($bankHolders));
            for ($i = 0; $i < $maxRows; $i++) {
                $bName     = trim((string)($bankNames[$i] ?? ''));
                $bNumber   = trim((string)($bankNumbers[$i] ?? ''));
                $bHolder   = trim((string)($bankHolders[$i] ?? ''));
                $bCurrency = trim((string)($bankCurrencies[$i] ?? 'IDR')) ?: 'IDR';
                $bLabel    = trim((string)($bankLabels[$i] ?? '')) ?: ('Escrow ' . (count($cleanBanks) + 1));

                // Abaikan baris kosong sepenuhnya (bank bersifat opsional)
                if ($bName === '' && $bNumber === '') {
                    continue;
                }
                $cleanBanks[] = [
                    'name'     => $bName !== '' ? $bName : ('Rekening #' . (count($cleanBanks) + 1)),
                    'number'   => $bNumber,
                    'holder'   => $bHolder !== '' ? $bHolder : get_system_setting('app_name', 'AkuAda'),
                    'currency' => $bCurrency,
                    'label'    => $bLabel,
                ];
            }

            $settingModel->updateValue('inv_bank_accounts', json_encode($cleanBanks, JSON_UNESCAPED_UNICODE), 'invoice', 'json');

            // Sinkronisasi legacy inv_bank1..3 agar kode lama tetap konsisten (kosongkan slot yang tidak dipakai)
            for ($slot = 1; $slot <= 3; $slot++) {
                $b = $cleanBanks[$slot - 1] ?? null;
                $settingModel->updateValue("inv_bank{$slot}_name", $b ? $b['name'] : '', 'invoice', 'string');
                $settingModel->updateValue("inv_bank{$slot}_number", $b ? $b['number'] : '', 'invoice', 'string');
                $settingModel->updateValue("inv_bank{$slot}_holder", $b ? $b['holder'] : '', 'invoice', 'string');
                $settingModel->updateValue("inv_bank{$slot}_currency", $b ? $b['currency'] : 'IDR', 'invoice', 'string');
            }

            if (function_exists('clear_system_settings_cache')) {
                clear_system_settings_cache();
            }
            try {
                \App\Models\CoaModel::syncBankCoaNamesWithSettings(\Config\Database::connect());
            } catch (\Throwable $e) {}
        }

        // Sinkronisasi otomatis alamat kantor pusat AkuAda ke seluruh dokumen & footer
        if (!empty($posts['inv_issuer_address_1']) || !empty($posts['inv_issuer_address_2'])) {
            $fullAddr = trim(($posts['inv_issuer_address_1'] ?? '') . ', ' . ($posts['inv_issuer_address_2'] ?? ''), ', ');
            $settingModel->updateValue('inv_issuer_address', $fullAddr, 'invoice');
            $settingModel->updateValue('office_address', $fullAddr, 'general');
        }

        if ($orderId > 0 && $orderShipAmt !== null && $orderShipAmt !== '') {
            $orderModel = new OrderModel();
            $targetOrd = $orderModel->find($orderId);
            if ($targetOrd) {
                $newShip = max(0, (float)$orderShipAmt);
                $orderModel->update($orderId, [
                    'shipping_amount' => $newShip,
                    'total_amount'    => (float)$targetOrd['subtotal'] + (float)$targetOrd['ppn_amount'] + $newShip,
                ]);
            }
        }
        sync_orders_with_system_settings();
        if ($activeTab) {
            session()->setFlashdata('active_tab', $activeTab);
        }
        session()->setFlashdata('success', 'Pengaturan sistem, invoice (pembayaran & penandatangan), tarif fee, dan pajak berhasil disimpan!');
        return redirect()->back();
    }

    public function debts()
    {
        $orderModel = new OrderModel();
        $companyModel = new CompanyModel();
        $orders = $orderModel->getDetailedOrders();
        $buyers = $companyModel->getBuyers();
        $vendors = $companyModel->getVendors();

        $buyerUnpaidTotal = 0;
        $buyerUnpaidCount = 0;
        $buyerOverdueTotal = 0;
        $buyerPaidTotal = 0;

        $vendorUnpaidTotal = 0;
        $vendorUnpaidCount = 0;
        $vendorOverdueTotal = 0;
        $vendorPaidTotal = 0;

        $ppnUnpaidTotal = 0;
        $ppnUnpaidCount = 0;
        $ppnPaidTotal   = 0;

        $buyerPendingTotal = 0;
        $buyerPendingCount = 0;
        $today = date('Y-m-d');

        foreach ($orders as $o) {
            if (($o['order_status'] ?? '') === 'cancelled') {
                continue;
            }
            $buyerAmt = (float)$o['total_amount'];
            $buyerDue = $o['due_date'] ?: date('Y-m-d', strtotime($o['created_at'] . ' +30 days'));
            if ($o['payment_status'] === 'paid') {
                $buyerPaidTotal += $buyerAmt;
            } elseif ($o['payment_status'] === 'pending_approval') {
                $buyerPendingTotal += $buyerAmt;
                $buyerPendingCount++;
                $buyerUnpaidTotal += $buyerAmt;
                $buyerUnpaidCount++;
            } else {
                $buyerUnpaidTotal += $buyerAmt;
                $buyerUnpaidCount++;
                if ($buyerDue < $today || $o['payment_status'] === 'overdue') {
                    $buyerOverdueTotal += $buyerAmt;
                }
            }

            $fee = (float)($o['total_vendor_fee'] ?? 0);
            $shipAmt = (float)($o['shipping_amount'] ?? 0);
            $vendorNet = (float)($o['vendor_net_payout'] ?? ($o['subtotal'] - $fee)) + $shipAmt;
            $vendorDue = $o['vendor_payout_due_date'] ?: date('Y-m-d', strtotime($o['created_at'] . ' +7 days'));
            if (($o['vendor_payout_status'] ?? 'unpaid') === 'paid') {
                $vendorPaidTotal += $vendorNet;
            } else {
                $vendorUnpaidTotal += $vendorNet;
                $vendorUnpaidCount++;
                if ($vendorDue < $today) {
                    $vendorOverdueTotal += $vendorNet;
                }
            }

            $ppnAmt = (float)($o['ppn_amount'] ?? 0);
            if ($ppnAmt > 0) {
                if (($o['ppn_remitted_status'] ?? 'unpaid') === 'paid') {
                    $ppnPaidTotal += $ppnAmt;
                } else {
                    $ppnUnpaidTotal += $ppnAmt;
                    $ppnUnpaidCount++;
                }
            }
        }

        $buyerAging = calculate_aging_summary($orders, 'buyer', $buyers, 'buyer_name');
        $vendorAging = calculate_aging_summary($orders, 'vendor', $vendors, 'vendor_name');

        $coaModel = new \App\Models\CoaModel();
        $bankAccounts = $coaModel->where('is_cash_bank', 1)->where('is_active', 1)->orderBy('account_code', 'ASC')->findAll();

        return view('admin/debts', [
            'title'              => 'Manajemen Hutang Piutang TOP, Vendor & PPN - Admin AkuAda',
            'orders'             => $orders,
            'bankAccounts'       => $bankAccounts,
            'buyerUnpaidTotal'   => $buyerUnpaidTotal,
            'buyerUnpaidCount'   => $buyerUnpaidCount,
            'buyerPendingTotal'  => $buyerPendingTotal,
            'buyerPendingCount'  => $buyerPendingCount,
            'buyerOverdueTotal'  => $buyerOverdueTotal,
            'buyerPaidTotal'     => $buyerPaidTotal,
            'vendorUnpaidTotal'  => $vendorUnpaidTotal,
            'vendorUnpaidCount'  => $vendorUnpaidCount,
            'vendorOverdueTotal' => $vendorOverdueTotal,
            'vendorPaidTotal'    => $vendorPaidTotal,
            'ppnUnpaidTotal'     => $ppnUnpaidTotal,
            'ppnUnpaidCount'     => $ppnUnpaidCount,
            'ppnPaidTotal'       => $ppnPaidTotal,
            'buyerAging'         => $buyerAging,
            'vendorAging'        => $vendorAging,
        ]);
    }

    public function confirmBuyerPayment()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $paymentBank = $this->request->getPost('payment_bank') ?: 'Bank Mandiri Escrow AkuAda';
        $paymentRef = $this->request->getPost('payment_ref') ?: ('VERIF-AR-' . date('YmdHis'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if ($order && $order['payment_status'] !== 'paid') {
            $now = date('Y-m-d H:i:s');
            $orderModel->update($orderId, [
                'payment_status'           => 'paid',
                'buyer_paid_at'            => !empty($order['buyer_paid_at']) ? $order['buyer_paid_at'] : $now,
                'buyer_payment_bank'       => $paymentBank,
                'buyer_payment_ref'        => $paymentRef,
                'payment_rejection_reason' => null,
                'updated_at'               => $now,
            ]);

            $companyModel = new CompanyModel();
            $company = $companyModel->find($order['customer_company_id']);
            if ($company) {
                $newUsed = max(0, (float)$company['credit_used_top'] - (float)$order['total_amount']);
                $companyModel->update($company['id'], ['credit_used_top' => $newUsed]);
            }

            \App\Models\CoaModel::syncOrdersToJournals();

            $logModel = new OrderStatusLogModel();
            $logModel->logStatus(
                $orderId,
                $order['order_status'],
                'Verifikasi Pelunasan Piutang Buyer oleh Admin',
                'Pelunasan tagihan sebesar ' . format_rupiah($order['total_amount']) . ' via ' . $paymentBank . ' (Ref: ' . $paymentRef . ') telah diverifikasi lunas & plafon TOP buyer dipulihkan.',
                session('user_name') ?? 'Superadmin AkuAda'
            );

            // Langsung cairkan reward cashback ke saldo buyer begitu pembayaran diverifikasi lunas
            $cbAmount = process_buyer_order_cashback($orderId);
            $cbMsg = ($cbAmount && $cbAmount > 0) ? ' & Cashback ' . format_rupiah($cbAmount) . ' langsung dikreditkan ke saldo buyer!' : '';
        }

        session()->setFlashdata('success', 'Pelunasan piutang dari Buyer berhasil dikonfirmasi & plafon kredit TOP buyer telah dipulihkan!' . ($cbMsg ?? ''));
        return redirect()->to('/admin/debts');
    }

    public function payVendorDebt()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $payoutBank = $this->request->getPost('payout_bank') ?: 'Transfer Bank Corporate';
        $payoutRef = $this->request->getPost('payout_ref') ?: ('SETTLE-AP-' . date('YmdHis'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order) {
            session()->setFlashdata('error', 'Pesanan tidak ditemukan.');
            return redirect()->back();
        }

        // Validasi Keras: Pencairan hutang ke vendor HANYA BOLEH dilakukan setelah barang diterima & BAST disahkan
        if (!in_array($order['order_status'], ['delivered', 'bast_signed', 'completed'], true)) {
            session()->setFlashdata('error', 'Pencairan dana hak vendor belum dapat dilakukan! Barang pesanan PO #' . ($order['po_number'] ?? $order['id']) . ' belum diserahterimakan ke pembeli (Status: ' . $order['order_status'] . ') dan BAST fisik belum disahkan.');
            return redirect()->back();
        }

        if (($order['vendor_payout_status'] ?? 'unpaid') !== 'paid') {
            $now = date('Y-m-d H:i:s');
            $fee = (float)($order['total_vendor_fee'] ?? 0);
            $shipAmt = (float)($order['shipping_amount'] ?? 0);
            $netDpp = (float)($order['vendor_net_payout'] ?? ($order['subtotal'] - $fee));
            $totalTransfer = $netDpp + $shipAmt;

            $orderModel->update($orderId, [
                'vendor_payout_status' => 'paid',
                'vendor_paid_at'       => $now,
                'vendor_payout_bank'   => $payoutBank,
                'vendor_payout_ref'    => $payoutRef,
                'updated_at'           => $now,
            ]);

            \App\Models\CoaModel::syncOrdersToJournals();

            $logModel = new OrderStatusLogModel();
            $logModel->logStatus(
                $orderId,
                $order['order_status'],
                'Pencairan Settlement Hutang AkuAda ke Vendor',
                'AkuAda telah mencairkan total ' . format_rupiah($totalTransfer) . ' (Hak Barang ' . format_rupiah($netDpp) . ($shipAmt > 0 ? ' + Titipan Ongkir ' . format_rupiah($shipAmt) : '') . ') ke rekening ' . $payoutBank . ' (No. Ref: ' . $payoutRef . '). Jurnal otomatis JRN/AP telah diposting.',
                session('user_name') ?? 'Superadmin Finance AkuAda'
            );
        }

        session()->setFlashdata('success', 'Pembayaran settlement ke Mitra Vendor berhasil dicairkan & jurnal otomatis (JRN/AP) telah tercatat!');
        return redirect()->to('/admin/debts?tab=vendor');
    }

    public function remitPpn()
    {
        $orderModel = new OrderModel();
        $remitAll   = (int)$this->request->getPost('remit_all') === 1;
        $orderId    = (int)$this->request->getPost('order_id');
        $ppnBank    = trim((string)$this->request->getPost('ppn_bank')) ?: 'Bank Mandiri (Escrow)';
        $ppnRef     = trim((string)$this->request->getPost('ppn_ref')) ?: ('NTPN-' . date('YmdHis'));
        $now        = date('Y-m-d H:i:s');

        $targets = [];
        if ($remitAll) {
            $targets = $orderModel
                ->where('order_status !=', 'cancelled')
                ->where('ppn_amount >', 0)
                ->groupStart()
                    ->where('ppn_remitted_status !=', 'paid')
                    ->orWhere('ppn_remitted_status IS NULL', null, false)
                ->groupEnd()
                ->findAll();
        } elseif ($orderId > 0) {
            $ord = $orderModel->find($orderId);
            if ($ord && ($ord['order_status'] ?? '') !== 'cancelled' && (float)($ord['ppn_amount'] ?? 0) > 0) {
                $targets[] = $ord;
            }
        }

        if (empty($targets)) {
            session()->setFlashdata('warning', 'Tidak ada titipan PPN yang perlu disetor.');
            return redirect()->to('/admin/debts?tab=ppn');
        }

        $totalRemitted = 0.0;
        $countRemitted = 0;
        $logModel = new OrderStatusLogModel();

        foreach ($targets as $ord) {
            if (($ord['ppn_remitted_status'] ?? 'unpaid') === 'paid') {
                continue;
            }
            $oid    = (int)$ord['id'];
            $ppnAmt = (float)($ord['ppn_amount'] ?? 0);
            $orderModel->update($oid, [
                'ppn_remitted_status' => 'paid',
                'ppn_remitted_at'     => $now,
                'ppn_remitted_ref'    => $ppnRef,
                'ppn_remitted_bank'   => $ppnBank,
                'updated_at'          => $now,
            ]);

            $logModel->logStatus(
                $oid,
                $ord['order_status'],
                'Setoran / Pembayaran Titipan PPN',
                'Titipan PPN sebesar ' . format_rupiah($ppnAmt) . ' telah dibayarkan/disetorkan via ' . $ppnBank . ' (NTPN/Ref: ' . $ppnRef . '). Jurnal otomatis JRN/TAX telah diposting.',
                session('user_name') ?? 'Superadmin Finance AkuAda'
            );

            $totalRemitted += $ppnAmt;
            $countRemitted++;
        }

        \App\Models\CoaModel::syncOrdersToJournals();

        session()->setFlashdata(
            'success',
            'Setoran PPN untuk ' . $countRemitted . ' PO sebesar ' . format_rupiah($totalRemitted) . ' (Ref: ' . $ppnRef . ') berhasil dicatat & jurnal otomatis (JRN/TAX) telah diposting ke General Ledger!'
        );
        return redirect()->to('/admin/debts?tab=ppn');
    }

    public function rejectBuyerPayment()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $reason = trim((string)$this->request->getPost('rejection_reason')) ?: 'Mutasi dana belum masuk di rekening escrow / bukti transfer tidak valid.';

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if ($order) {
            $now = date('Y-m-d H:i:s');
            $orderModel->update($orderId, [
                'payment_status'           => 'unpaid',
                'payment_rejection_reason' => $reason,
                'updated_at'               => $now,
            ]);

            $logModel = new OrderStatusLogModel();
            $logModel->logStatus(
                $orderId,
                $order['order_status'],
                'Bukti Pembayaran Ditolak oleh Admin Finance',
                'Konfirmasi pembayaran tagihan ditolak dengan alasan: ' . $reason . '. Buyer diminta mengunggah ulang bukti transfer yang valid.',
                session('user_name') ?? 'Superadmin Finance'
            );

            session()->setFlashdata('error', 'Bukti pembayaran PO ' . ($order['po_number'] ?? $order['order_number']) . ' telah ditolak. Alasan penolakan telah diteruskan ke Buyer.');
        }

        return redirect()->back();
    }

    public function confirmBuyerPaymentDirect()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order) {
            session()->setFlashdata('error', 'Pesanan tidak ditemukan.');
            return redirect()->back();
        }

        $now = date('Y-m-d H:i:s');
        $paymentBank = $this->request->getPost('payment_bank') ?: ($order['buyer_payment_bank'] ?: 'Bank Mandiri (Escrow) AkuAda');
        $paymentRef = $this->request->getPost('payment_ref') ?: ($order['buyer_payment_ref'] ?: ('VERIFIED-' . date('YmdHis')));

        $orderModel->update($orderId, [
            'payment_status'           => 'paid',
            'buyer_paid_at'            => !empty($order['buyer_paid_at']) ? $order['buyer_paid_at'] : $now,
            'buyer_payment_bank'       => $paymentBank,
            'buyer_payment_ref'        => $paymentRef,
            'payment_rejection_reason' => null,
            'updated_at'               => $now,
        ]);

        $companyModel = new CompanyModel();
        $company = $companyModel->find($order['customer_company_id']);
        if ($company && (float)$company['credit_used_top'] > 0) {
            $newUsed = max(0, (float)$company['credit_used_top'] - (float)$order['total_amount']);
            $companyModel->update($company['id'], ['credit_used_top' => $newUsed]);
        }

        \App\Models\CoaModel::syncOrdersToJournals();

        $logModel = new OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Verifikasi Pelunasan Pembayaran Buyer Lunas',
            'Pembayaran sebesar ' . format_rupiah($order['total_amount']) . ' via ' . $paymentBank . ' (Ref: ' . $paymentRef . ') telah diverifikasi sah & lunas oleh Tim Finance AkuAda.',
            session('user_name') ?? 'Superadmin Finance AkuAda'
        );

        $cbAmount = process_buyer_order_cashback($orderId);
        $cbMsg = ($cbAmount && $cbAmount > 0) ? ' & Cashback ' . format_rupiah($cbAmount) . ' otomatis dikreditkan ke saldo buyer!' : '';

        session()->setFlashdata('success', 'Pembayaran Buyer sebesar ' . format_rupiah($order['total_amount']) . ' berhasil disahkan LUNAS!' . $cbMsg);
        return redirect()->back();
    }

    public function rejectBuyerPaymentDirect()
    {
        return $this->rejectBuyerPayment();
    }

    public function payoutVendorDirect()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order) {
            session()->setFlashdata('error', 'Pesanan tidak ditemukan.');
            return redirect()->back();
        }

        $companyModel = new CompanyModel();
        $vendor = $companyModel->find($order['vendor_company_id']);

        $vendorBank = $this->request->getPost('payout_bank') ?: ($vendor['bank_name'] ?? 'Bank BCA Corporate');
        $vendorAcc = $this->request->getPost('payout_account') ?: ($vendor['bank_account_number'] ?? '-');
        $vendorHolder = $this->request->getPost('payout_holder') ?: ($vendor['bank_account_holder'] ?? ($vendor['company_name'] ?? 'Mitra Vendor'));
        $payoutRef = $this->request->getPost('payout_ref') ?: ('PAYOUT-' . date('YmdHis'));

        $now = date('Y-m-d H:i:s');
        $fee = (float)($order['total_vendor_fee'] ?? 0);
        $shipAmt = (float)($order['shipping_amount'] ?? 0);
        $netDpp = (float)($order['vendor_net_payout'] ?? ($order['subtotal'] - $fee));
        $netTotal = $netDpp + $shipAmt;

        $orderModel->update($orderId, [
            'vendor_payout_status' => 'paid',
            'vendor_paid_at'       => $now,
            'vendor_payout_bank'   => $vendorBank . ' (' . $vendorAcc . ' a/n ' . $vendorHolder . ')',
            'vendor_payout_ref'    => $payoutRef,
            'updated_at'           => $now,
        ]);

        \App\Models\CoaModel::syncOrdersToJournals();

        $logModel = new OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Pencairan Dana Settlement ke Rekening Vendor',
            'AkuAda telah mentransfer total ' . format_rupiah($netTotal) . ' (Hak Barang ' . format_rupiah($netDpp) . ($shipAmt > 0 ? ' + Titipan Ongkir ' . format_rupiah($shipAmt) : '') . ') ke ' . $vendorBank . ' Rek. ' . $vendorAcc . ' a/n ' . $vendorHolder . ' (No. Ref: ' . $payoutRef . '). Jurnal otomatis JRN/AP telah diposting.',
            session('user_name') ?? 'Superadmin Finance AkuAda'
        );

        session()->setFlashdata('success', 'Dana settlement vendor sebesar ' . format_rupiah($netTotal) . ' berhasil dicairkan & jurnal otomatis (JRN/AP) telah tercatat!');
        return redirect()->back();
    }

    public function bast($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Dokumen BAST tidak ditemukan');
        }

        return view('shared/bast_document', [
            'title' => 'Berita Acara Serah Terima (BAST) & Surat Jalan ' . ($order['bast_number'] ?? $order['po_number']),
            'order' => $order,
        ]);
    }

    public function taxInvoice($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Faktur Pajak tidak ditemukan');
        }

        return view('shared/tax_invoice_document', [
            'title' => 'e-Faktur Pajak PPN ' . ($order['tax_invoice_number'] ?? $order['po_number']),
            'order' => $order,
        ]);
    }

    public function chatCenter()
    {
        $messageModel = new OrderMessageModel();
        $threads = $messageModel->getConversationsList('admin', null);
        $companies = (new \App\Models\CompanyModel())->findAll();
        $orders = (new \App\Models\OrderModel())->orderBy('id', 'DESC')->findAll(30);

        $violationModel = new \App\Models\ChatViolationLogModel();
        $violationLogs  = $violationModel->getRecentLogs(50);
        $violationStats = $violationModel->getViolationStats();

        return view('admin/chat', [
            'title'          => 'Pusat Pesan, Pantau Chat & Anti-Bypass - Superadmin AkuAda',
            'threads'        => $threads,
            'companies'      => $companies,
            'orders'         => $orders,
            'violationLogs'  => $violationLogs,
            'violationStats' => $violationStats,
        ]);
    }

    private function saveUploadedFile(string $field, string $prefix, string $slug): ?string
    {
        $file = $this->request->getFile($field);
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $safeSlug = preg_replace('/[^a-z0-9_-]/i', '_', substr($slug, 0, 25)) ?: 'buyer';
            return save_encrypted_kyb_document($file, $safeSlug, $prefix, 5);
        }
        return null;
    }

    private function _unusedSettingsStub() {
        return redirect()->back();
    }

    public function forwardRfqDesignToVendor()
    {
        $rfqId = (int)$this->request->getPost('rfq_id');
        $designSpecs = trim((string)$this->request->getPost('design_specs'));

        $rfqModel = new RfqModel();
        $rfq = $rfqModel->find($rfqId);
        if (!$rfq) {
            session()->setFlashdata('error', 'Data RFQ tidak ditemukan.');
            return redirect()->back();
        }

        $designFileVendor = $rfq['design_file_vendor'] ?: ($rfq['design_file_buyer'] ?? null);
        $file = $this->request->getFile('design_file_vendor');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedDesign = save_validated_public_upload(
                $file,
                'designs',
                'rfq_vendor_design_' . $rfqId,
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                15
            );
            if ($savedDesign) {
                $designFileVendor = $savedDesign;
            }
        }

        $rfqModel->update($rfqId, [
            'design_specs'       => $designSpecs ?: $rfq['design_specs'],
            'design_file_vendor' => $designFileVendor,
            'design_status'      => 'forwarded_to_vendor',
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata('success', 'Spesifikasi & file desain untuk RFQ #' . $rfq['rfq_number'] . ' berhasil dikurasi dan diteruskan ke Mitra Vendor!');
        return redirect()->back();
    }

    public function forwardDesignToVendor()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $designNotesVendor = trim((string)$this->request->getPost('design_notes_vendor'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $designFileVendor = $order['design_file_vendor'] ?: ($order['design_file_buyer'] ?? null);
        $file = $this->request->getFile('design_file_vendor');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedDesign = save_validated_public_upload(
                $file,
                'designs',
                'po_vendor_design_' . $orderId,
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                15
            );
            if ($savedDesign) {
                $designFileVendor = $savedDesign;
            }
        }

        $orderModel->update($orderId, [
            'design_file_vendor'  => $designFileVendor,
            'design_notes_vendor' => $designNotesVendor ?: ($order['design_specs'] ?? ''),
            'design_status'       => 'forwarded_to_vendor',
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        $logModel = new OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Kurasi & Penerusan Desain dari AkuAda ke Vendor',
            'Superadmin AkuAda telah memverifikasi dan meneruskan spesifikasi desain custom kepada Mitra Vendor untuk pembuatan sample/mockup pra-produksi.',
            session('user_name') ?? 'Superadmin AkuAda'
        );

        // Kirim notifikasi ke ruang chat personal Vendor <-> AkuAda
        if (!empty($order['vendor_company_id'])) {
            $msgModel = new OrderMessageModel();
            $msgModel->addMessage(
                $orderId,
                (int)session('user_id'),
                'Sistem Pengadaan AkuAda',
                'admin',
                'Sistem Platform AkuAda',
                "🎨 [Update Sistem Desain PO #{$order['po_number']}] File & spesifikasi desain resmi telah tersedia di halaman Detail PO. Silakan unggah hasil Mockup/Dummy sebelum produksi massal.\nInstruksi: " . ($designNotesVendor ?: ($order['design_specs'] ?? '-')),
                $designFileVendor,
                'order_' . (int)$orderId,
                null,
                (int)$order['vendor_company_id'],
                'vendor',
                'Instruksi Desain PO #' . $order['po_number']
            );
        }

        session()->setFlashdata('success', 'Desain & spesifikasi custom berhasil diteruskan ke Mitra Vendor!');
        return redirect()->back();
    }

    public function forwardMockupToBuyer()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $mockupNotes = trim((string)$this->request->getPost('mockup_notes'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $mockupFileBuyer = $order['mockup_file_buyer'] ?: ($order['mockup_file_vendor'] ?? null);
        $file = $this->request->getFile('mockup_file_buyer');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedMockup = save_validated_public_upload(
                $file,
                'designs',
                'po_buyer_mockup_' . $orderId,
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                15
            );
            if ($savedMockup) {
                $mockupFileBuyer = $savedMockup;
            }
        }

        $orderModel->update($orderId, [
            'mockup_file_buyer' => $mockupFileBuyer,
            'mockup_notes'      => $mockupNotes ?: ($order['mockup_notes'] ?? 'Silakan tinjau hasil mockup pra-produksi ini dan klik ACC Desain jika sudah sesuai.'),
            'design_status'     => 'mockup_sent_to_buyer',
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        $logModel = new OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Pengiriman Mockup Pra-Produksi ke Buyer oleh AkuAda',
            'Tim AkuAda telah meneruskan preview Mockup Pra-Produksi kepada Corporate Buyer untuk mendapatkan persetujuan (ACC Desain) sebelum produksi massal.',
            session('user_name') ?? 'Superadmin AkuAda'
        );

        // Kirim notifikasi sistem ke ruang chat PO
        if (!empty($order['customer_company_id'])) {
            $msgModel = new OrderMessageModel();
            $msgModel->addMessage(
                $orderId,
                (int)session('user_id'),
                'Sistem Pengadaan AkuAda',
                'admin',
                'Sistem Platform AkuAda',
                "✨ [Update Sistem Mockup PO #{$order['po_number']}] Hasil Mockup Pra-Produksi telah tersedia. Silakan buka halaman Detail PO untuk meninjau dan klik 'Setujui Desain (ACC Produksi)'.\nCatatan: " . ($mockupNotes ?: '-'),
                $mockupFileBuyer,
                'order_' . (int)$orderId,
                null,
                (int)$order['customer_company_id'],
                'customer',
                'Mockup Desain PO #' . $order['po_number']
            );
        }

        session()->setFlashdata('success', 'Mockup Pra-Produksi berhasil diteruskan ke Corporate Buyer untuk persetujuan (ACC)!');
        return redirect()->back();
    }

    /**
     * Halaman Monitoring Audit Trail & Jejak Aktivitas Sistem
     */
    public function auditLogs()
    {
        $auditModel = new \App\Models\AuditLogModel();
        $q          = trim((string)($this->request->getGet('q') ?? ''));
        $roleFilter = trim((string)($this->request->getGet('role') ?? ''));

        $builder = $auditModel->orderBy('id', 'DESC');
        if ($roleFilter !== '') {
            $builder->where('user_role', $roleFilter);
        }
        if ($q !== '') {
            $builder->groupStart()
                    ->like('action', $q)
                    ->orLike('user_name', $q)
                    ->orLike('entity_type', $q)
                    ->orLike('description', $q)
                    ->groupEnd();
        }

        $logs = $builder->findAll(200);

        return view('admin/audit_logs', [
            'title'      => 'Audit Trail & Jejak Aktivitas - Admin AkuAda',
            'logs'       => $logs,
            'q'          => $q,
            'roleFilter' => $roleFilter,
        ]);
    }

    /**
     * Ekspor Audit Trail ke Excel (.xlsx)
     */
    public function exportAuditLogsExcel()
    {
        $auditModel = new \App\Models\AuditLogModel();
        $q          = trim((string)($this->request->getGet('q') ?? ''));
        $roleFilter = trim((string)($this->request->getGet('role') ?? ''));

        $builder = $auditModel->orderBy('id', 'DESC');
        if ($roleFilter !== '') {
            $builder->where('user_role', $roleFilter);
        }
        if ($q !== '') {
            $builder->groupStart()
                    ->like('action', $q)
                    ->orLike('user_name', $q)
                    ->orLike('entity_type', $q)
                    ->orLike('description', $q)
                    ->groupEnd();
        }

        $logs = $builder->findAll(1000);
        $headers = ['ID', 'Waktu', 'User ID', 'Nama Pengguna', 'Role', 'Aksi', 'Entitas', 'ID Entitas', 'Deskripsi', 'IP Address'];
        $rows = [];
        foreach ($logs as $l) {
            $rows[] = [
                (int)$l['id'],
                $l['created_at'],
                $l['user_id'] ? (int)$l['user_id'] : '-',
                $l['user_name'],
                strtoupper((string)$l['user_role']),
                $l['action'],
                $l['entity_type'],
                $l['entity_id'] ? (int)$l['entity_id'] : '-',
                $l['description'] ?? '-',
                $l['ip_address'] ?? '-',
            ];
        }

        record_audit_log('admin.export_audit_logs', 'system', null, 'Admin mengekspor ' . count($rows) . ' baris Audit Trail ke Excel.');
        return \App\Libraries\ReportExcelHelper::download($this->response, 'Audit_Trail_AkuAda_' . date('Ymd_His') . '.xlsx', [
            ['name' => 'Audit Trail', 'headers' => $headers, 'rows' => $rows],
        ]);
    }

    /**
     * Ekspor Rekap Transaksi & Purchase Order ke Excel (.xlsx)
     */
    public function exportTransactionsExcel()
    {
        $orderModel = new OrderModel();
        $orders = $orderModel->getDetailedOrders();

        $headers = [
            'No. PO', 'No. Order', 'Tanggal PO', 'Corporate Buyer', 'Mitra Vendor',
            'Metode Bayar', 'Status Pesanan', 'Status Pembayaran', 'Jatuh Tempo',
            'DPP / Subtotal (Rp)', 'PPN (Rp)', 'Ongkir (Rp)', 'Total Tagihan (Rp)',
            'Fee Platform (Rp)', 'Net Payout Vendor (Rp)', 'Cashback Buyer (Rp)',
            'No. Invoice', 'No. e-Faktur', 'No. BAST', 'Ekspedisi & Resi'
        ];
        $rows = [];
        foreach ($orders as $o) {
            $rows[] = [
                $o['po_number'] ?? $o['order_number'],
                $o['order_number'] ?? '-',
                !empty($o['created_at']) ? date('Y-m-d H:i', strtotime($o['created_at'])) : '-',
                $o['buyer_name'] ?? '-',
                $o['vendor_name'] ?? '-',
                strtoupper((string)($o['payment_method'] ?? '')),
                strtoupper((string)($o['order_status'] ?? '')),
                strtoupper((string)($o['payment_status'] ?? '')),
                $o['due_date'] ?? '-',
                (float)($o['subtotal'] ?? 0),
                (float)($o['ppn_amount'] ?? 0),
                (float)($o['shipping_amount'] ?? 0),
                (float)($o['total_amount'] ?? 0),
                (float)($o['total_vendor_fee'] ?? 0),
                (float)($o['vendor_net_payout'] ?? 0),
                (float)($o['cashback_amount'] ?? 0),
                $o['invoice_number'] ?? '-',
                $o['tax_invoice_number'] ?? '-',
                $o['bast_number'] ?? '-',
                !empty($o['tracking_number']) ? (($o['courier_name'] ?? 'Ekspedisi') . ' - ' . $o['tracking_number']) : '-',
            ];
        }

        record_audit_log('admin.export_transactions', 'order', null, 'Admin mengekspor ' . count($rows) . ' transaksi PO ke Excel.');
        return \App\Libraries\ReportExcelHelper::download($this->response, 'Rekap_Transaksi_PO_' . date('Ymd_His') . '.xlsx', [
            ['name' => 'Rekap Transaksi PO', 'headers' => $headers, 'rows' => $rows],
        ]);
    }

    /**
     * Ekspor Laporan Hutang Piutang TOP & Settlement Vendor ke Excel (.xlsx)
     */
    public function exportDebtsExcel()
    {
        $orderModel = new OrderModel();
        $orders = $orderModel->getDetailedOrders();

        $arRows = [];
        $apRows = [];
        foreach ($orders as $o) {
            if (($o['order_status'] ?? '') === 'cancelled') {
                continue;
            }
            $arRows[] = [
                $o['po_number'] ?? $o['order_number'],
                $o['buyer_name'] ?? '-',
                strtoupper((string)($o['payment_method'] ?? '')),
                $o['due_date'] ?? '-',
                strtoupper((string)($o['payment_status'] ?? '')),
                (float)($o['total_amount'] ?? 0),
                $o['buyer_paid_at'] ?? '-',
                $o['buyer_payment_ref'] ?? '-',
            ];
            $apRows[] = [
                $o['po_number'] ?? $o['order_number'],
                $o['vendor_name'] ?? '-',
                $o['vendor_payout_due_date'] ?? '-',
                strtoupper((string)($o['vendor_payout_status'] ?? 'unpaid')),
                (float)($o['subtotal'] ?? 0),
                (float)($o['total_vendor_fee'] ?? 0),
                (float)($o['vendor_net_payout'] ?? 0),
                $o['vendor_paid_at'] ?? '-',
                $o['vendor_payout_ref'] ?? '-',
            ];
        }

        record_audit_log('admin.export_debts', 'order', null, 'Admin mengekspor laporan Hutang Piutang TOP & Settlement Vendor ke Excel.');
        return \App\Libraries\ReportExcelHelper::download($this->response, 'Laporan_Hutang_Piutang_' . date('Ymd_His') . '.xlsx', [
            [
                'name'    => 'Piutang Buyer (AR)',
                'headers' => ['No. PO', 'Corporate Buyer', 'Metode', 'Jatuh Tempo', 'Status Bayar', 'Total Tagihan (Rp)', 'Tanggal Lunas', 'No. Ref Bayar'],
                'rows'    => $arRows,
            ],
            [
                'name'    => 'Hutang Vendor (AP)',
                'headers' => ['No. PO', 'Mitra Vendor', 'Jatuh Tempo Payout', 'Status Settlement', 'Subtotal (Rp)', 'Fee Platform (Rp)', 'Net Payout Vendor (Rp)', 'Tanggal Cair', 'No. Ref Payout'],
                'rows'    => $apRows,
            ],
        ]);
    }
}
