<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\RfqModel;
use App\Models\CompanyModel;
use App\Models\OrderReviewModel;
use App\Models\OrderMessageModel;
use App\Models\OrderReturnModel;
use App\Models\SettingModel;
use App\Models\UserModel;

class CustomerController extends BaseController
{
    private function getBuyerCompanyId()
    {
        return ensure_role_session('customer');
    }

    public function dashboard()
    {
        $buyerId = $this->getBuyerCompanyId();
        // Sinkronkan segera semua cashback dari pesanan yang sudah berstatus paid sebelum merender dashboard
        sync_buyer_pending_cashback((int)$buyerId);

        $orderModel = new OrderModel();
        $rfqModel = new RfqModel();
        $companyModel = new CompanyModel();

        $company = $companyModel->find($buyerId);
        $orders = $orderModel->getDetailedOrders($buyerId, 'customer');
        $rfqs = $rfqModel->getDetailedRfqs($buyerId, 'customer');

        $totalSpending = 0;
        $activeOrders = 0;
        foreach ($orders as $o) {
            $totalSpending += (float)$o['total_amount'];
            if (in_array($o['order_status'], ['processing', 'shipped', 'delivered', 'pending_po_approval'])) {
                $activeOrders++;
            }
        }

        return view('customer/dashboard', [
            'title'         => 'Dashboard Pengadaan Korporat - AkuAda B2B',
            'company'       => $company,
            'orders'        => $orders,
            'rfqs'          => $rfqs,
            'totalSpending' => $totalSpending,
            'activeOrders'  => $activeOrders,
            'recentOrders'  => array_slice($orders, 0, 5),
        ]);
    }

    public function orders()
    {
        $buyerId = $this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $orders = $orderModel->getDetailedOrders($buyerId, 'customer');

        return view('customer/orders', [
            'title'  => 'Daftar Purchase Order (PO) & BAST - AkuAda B2B',
            'orders' => $orders
        ]);
    }

    public function orderDetail($id)
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Purchase Order tidak ditemukan');
        }

        if (session('user_role') === 'customer' && (int)$order['customer_company_id'] !== $buyerId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk membuka Purchase Order ini.');
            return redirect()->to('/customer/orders');
        }

        // Saring status_logs agar pencairan settlement/payout platform ke vendor tidak bocor ke Buyer
        if (!empty($order['status_logs'])) {
            $logModel = new \App\Models\OrderStatusLogModel();
            $order['status_logs'] = $logModel->filterLogsForBuyer($order['status_logs']);
        }

        // Jika pembayaran tagihan telah lunas tapi belum terhitung cashback-nya, kreditkan sekarang
        if (($order['payment_status'] ?? '') === 'paid' && empty($order['is_cashback_awarded'])) {
            process_buyer_order_cashback((int)$id);
            $order = $orderModel->getOrderWithItems($id);
            if (!empty($order['status_logs'])) {
                $order['status_logs'] = (new \App\Models\OrderStatusLogModel())->filterLogsForBuyer($order['status_logs']);
            }
        }

        $reviewModel = new OrderReviewModel();
        $review = $reviewModel->getByOrder((int)$id);

        $returnModel = new OrderReturnModel();
        $returns = $returnModel->getReturnsByOrder((int)$id);
        $latestReturn = !empty($returns) ? $returns[0] : null;

        return view('customer/order_detail', [
            'title'        => 'Detail PO ' . ($order['po_number'] ?? $order['order_number']) . ' - AkuAda B2B',
            'order'        => $order,
            'review'       => $review,
            'returns'      => $returns,
            'latestReturn' => $latestReturn,
        ]);
    }

    public function invoice($id)
    {
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Invoice tidak ditemukan');
        }

        $companyId = session('company_id');
        if (session('user_role') === 'customer' && $companyId && $order['customer_company_id'] != $companyId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses melihat invoice ini.');
            return redirect()->to(base_url('customer/orders'));
        }

        return view('customer/invoice', [
            'title' => 'Invoice ' . ($order['invoice_number'] ?? $order['po_number']) . ' - AkuAda',
            'order' => $order,
            'isAdmin' => false
        ]);
    }

    public function bast($id)
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Dokumen BAST tidak ditemukan');
        }

        if (session('user_role') === 'customer' && (int)$order['customer_company_id'] !== $buyerId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk membuka dokumen BAST ini.');
            return redirect()->to('/customer/orders');
        }

        return view('shared/bast_document', [
            'title' => 'Berita Acara Serah Terima (BAST) ' . ($order['bast_number'] ?? $order['po_number']) . ' - AkuAda',
            'order' => $order,
        ]);
    }

    public function taxInvoice($id)
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($id);

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Faktur Pajak tidak ditemukan');
        }

        if (session('user_role') === 'customer' && (int)$order['customer_company_id'] !== $buyerId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk membuka Faktur Pajak ini.');
            return redirect()->to('/customer/orders');
        }

        return view('shared/tax_invoice_document', [
            'title' => 'e-Faktur Pajak PPN ' . ($order['tax_invoice_number'] ?? $order['po_number']) . ' - AkuAda',
            'order' => $order,
        ]);
    }

    public function completeOrder()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $signerName = trim((string)$this->request->getPost('signer_name')) ?: (session('user_name') ?? 'PIC Pengadaan Buyer');
        $notes = trim((string)$this->request->getPost('completion_notes')) ?: 'Barang telah dicek dan diterima lengkap dalam kondisi baik. Pesanan resmi dinyatakan selesai.';

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $buyerId = $this->getBuyerCompanyId();
        if ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin') {
            session()->setFlashdata('error', 'Akses penyelesaian pesanan tidak diizinkan.');
            return redirect()->back();
        }

        if (in_array($order['order_status'], ['completed', 'bast_signed', 'cancelled'], true)) {
            session()->setFlashdata('error', 'Pesanan telah diselesaikan atau dibatalkan sebelumnya dan status telah terkunci.');
            return redirect()->back();
        }
        if (!in_array($order['order_status'], ['shipped', 'delivered'], true)) {
            session()->setFlashdata('error', 'Pesanan belum berstatus dikirim atau tiba di lokasi. Penyelesaian & pengesahan BAST hanya dapat dilakukan setelah barang dikirim oleh vendor.');
            return redirect()->back();
        }

        $updateData = [
            'order_status'      => 'completed',
            'delivered_by_name' => $signerName,
            'delivery_notes'    => $notes,
            'updated_at'        => date('Y-m-d H:i:s')
        ];
        if (empty($order['delivered_at'])) {
            $updateData['delivered_at'] = date('Y-m-d H:i:s');
        }

        $orderModel->update($orderId, $updateData);

        // Berikan cashback ke buyer saat pesanan selesai & BAST sah
        $cbAmount = process_buyer_order_cashback($orderId);
        $cbMsg = ($cbAmount && $cbAmount > 0) ? ' & Saldo cashback ' . format_rupiah($cbAmount) . ' otomatis ditambahkan!' : '';

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId, 
            'completed', 
            'Pesanan Dinyatakan Selesai oleh Buyer', 
            "Seluruh barang telah diperiksa dan pesanan resmi dikonfirmasi SELESAI oleh {$signerName}. Catatan: {$notes}", 
            $signerName
        );

        // Notifikasi ke PO Live Chat
        $msgModel = new OrderMessageModel();
        $msgModel->sendMessage(
            $orderId,
            (int)session('user_id'),
            $signerName,
            'customer',
            "✅ Pesanan PO resmi dikonfirmasi SELESAI oleh {$signerName}. Seluruh barang telah diterima dalam kondisi baik. Dokumen BAST sah." . ($cbAmount && $cbAmount > 0 ? " Saldo cashback " . format_rupiah($cbAmount) . " telah dikreditkan ke saldo buyer." : ""),
            session('company_name') ?? 'Corporate Buyer'
        );

        session()->setFlashdata('success', 'Pesanan berhasil diselesaikan oleh ' . $signerName . '!' . $cbMsg . ' Terima kasih telah bertransaksi. Silakan berikan penilaian bintang untuk mitra vendor.');
        return redirect()->back();
    }

    public function signBast()
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderId = (int)$this->request->getPost('order_id');
        $signerName = $this->request->getPost('signer_name') ?: session('user_name');

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order || ((int)$order['customer_company_id'] !== $buyerId && session('user_role') !== 'admin')) {
            session()->setFlashdata('error', 'Akses pengesahan BAST tidak diizinkan.');
            return redirect()->to('/customer/orders');
        }
        if (in_array($order['order_status'], ['completed', 'bast_signed', 'cancelled'], true)) {
            session()->setFlashdata('error', 'Status pesanan sudah dikunci dan tidak dapat diubah lagi.');
            return redirect()->back();
        }
        if (!in_array($order['order_status'], ['shipped', 'delivered'], true)) {
            session()->setFlashdata('error', 'Dokumen BAST hanya dapat disahkan setelah barang berstatus dikirim atau tiba di lokasi Anda.');
            return redirect()->back();
        }

        $orderModel->update($orderId, [
            'order_status' => 'completed',
            'updated_at'   => date('Y-m-d H:i:s')
        ]);

        // Berikan cashback ke buyer saat pesanan selesai & BAST sah
        $cbAmount = process_buyer_order_cashback($orderId);
        $cbMsg = ($cbAmount && $cbAmount > 0) ? ' & Saldo cashback ' . format_rupiah($cbAmount) . ' otomatis ditambahkan ke akun Anda!' : '';

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId, 
            'completed', 
            'Pengesahan BAST & Pesanan Selesai', 
            'Barang telah diterima lengkap di gudang dan dokumen BAST disahkan secara digital oleh ' . $signerName . ' (Senior Procurement Manager). Pesanan selesai.', 
            $signerName
        );

        session()->setFlashdata('success', 'Berita Acara Serah Terima (BAST) berhasil disahkan oleh ' . $signerName . ' dan pesanan resmi SELESAI!' . $cbMsg . ' Periode jatuh tempo Term of Payment berjalan.');
        return redirect()->back();
    }

    public function confirmDelivery()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $receiverName = trim((string)$this->request->getPost('receiver_name')) ?: (session('user_name') ?? 'Penerima Logistik');
        $deliveryNotes = trim((string)$this->request->getPost('delivery_notes')) ?: 'Barang fisik telah sampai di gudang/kantor pemesan dalam kondisi baik dan lengkap sesuai nomor PO.';

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $buyerId = $this->getBuyerCompanyId();
        if ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin') {
            session()->setFlashdata('error', 'Akses konfirmasi penerimaan barang tidak diizinkan.');
            return redirect()->back();
        }

        if (in_array($order['order_status'], ['delivered', 'bast_signed', 'completed', 'cancelled'], true)) {
            session()->setFlashdata('error', 'Barang pesanan telah dikonfirmasi diterima atau dibatalkan sebelumnya dan status telah terkunci.');
            return redirect()->back();
        }
        if ($order['order_status'] !== 'shipped') {
            session()->setFlashdata('error', 'Konfirmasi penerimaan barang hanya dapat dilakukan setelah vendor mengirim pesanan.');
            return redirect()->back();
        }

        $orderModel->update($orderId, [
            'order_status'      => 'delivered',
            'delivered_at'      => date('Y-m-d H:i:s'),
            'delivered_by_name' => $receiverName,
            'delivery_notes'    => $deliveryNotes,
            'updated_at'        => date('Y-m-d H:i:s')
        ]);

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId, 
            'delivered', 
            'Barang Tiba & Diterima Pembeli (Buyer)', 
            "Barang telah sampai dan dikonfirmasi diterima oleh {$receiverName}. Catatan penerimaan: {$deliveryNotes}", 
            $receiverName
        );

        session()->setFlashdata('success', 'Konfirmasi penerimaan barang berhasil disimpan! Barang telah diterima oleh ' . $receiverName . '. Silakan sahkan dokumen BAST dan berikan Penilaian Bintang untuk Vendor.');
        return redirect()->back();
    }

    public function submitReview()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $rating = max(1, min(5, (int)$this->request->getPost('rating')));
        $ratingQuality = max(1, min(5, (int)($this->request->getPost('rating_quality') ?: 5)));
        $ratingDelivery = max(1, min(5, (int)($this->request->getPost('rating_delivery') ?: 5)));
        $ratingService = max(1, min(5, (int)($this->request->getPost('rating_service') ?: 5)));
        $reviewTitle = trim((string)$this->request->getPost('review_title'));
        $reviewText = trim((string)$this->request->getPost('review_text'));

        if (empty($reviewText)) {
            session()->setFlashdata('error', 'Mohon tuliskan ulasan pengalaman Anda terhadap produk dan pelayanan vendor.');
            return redirect()->back();
        }

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $buyerId = $this->getBuyerCompanyId();
        if ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin') {
            session()->setFlashdata('error', 'Akses pengisian ulasan tidak diizinkan.');
            return redirect()->back();
        }

        $reviewModel = new OrderReviewModel();
        $existing = $reviewModel->getByOrder($orderId);
        $buyerName = session('user_name') ?: 'Procurement Team';

        if ($existing) {
            $reviewModel->update($existing['id'], [
                'rating'          => $rating,
                'rating_quality'  => $ratingQuality,
                'rating_delivery' => $ratingDelivery,
                'rating_service'  => $ratingService,
                'review_title'    => $reviewTitle ?: ('Ulasan PO #' . ($order['po_number'] ?? $order['order_number'])),
                'review_text'     => $reviewText,
                'buyer_name'      => $buyerName,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        } else {
            $reviewModel->insert([
                'order_id'            => $orderId,
                'customer_company_id' => (int)$order['customer_company_id'],
                'vendor_company_id'   => (int)$order['vendor_company_id'],
                'user_id'             => session('user_id'),
                'buyer_name'          => $buyerName,
                'rating'              => $rating,
                'rating_quality'      => $ratingQuality,
                'rating_delivery'     => $ratingDelivery,
                'rating_service'      => $ratingService,
                'review_title'        => $reviewTitle ?: ('Ulasan PO #' . ($order['po_number'] ?? $order['order_number'])),
                'review_text'         => $reviewText,
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);
            $orderModel->update($orderId, ['has_review' => 1]);
        }

        session()->setFlashdata('success', 'Terima kasih atas penilaian ' . str_repeat('⭐', $rating) . ' dan ulasan Anda untuk mitra vendor!');
        return redirect()->back();
    }

    public function requestReturn()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $reasonCategory = $this->request->getPost('reason_category') ?: 'damaged';
        $resolutionRequested = $this->request->getPost('resolution_requested') ?: 'replacement';
        $itemDesc = trim((string)$this->request->getPost('item_description'));
        $damageDesc = trim((string)$this->request->getPost('damage_description'));

        if (empty($damageDesc)) {
            session()->setFlashdata('error', 'Mohon isi kronologi atau rincian kerusakan fisik barang.');
            return redirect()->back();
        }

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $buyerId = $this->getBuyerCompanyId();
        if ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin') {
            session()->setFlashdata('error', 'Akses klaim retur tidak diizinkan.');
            return redirect()->back();
        }

        // Validasi tahap PO: retur hanya bisa diajukan setelah barang tiba di tujuan & sebelum BAST disahkan
        if (!in_array($order['order_status'], ['delivered', 'replacement_shipped', 'return_rejected'], true)) {
            session()->setFlashdata('error', 'Klaim retur hanya dapat diajukan saat barang sudah Tiba di Tujuan dan sebelum BAST disahkan.');
            return redirect()->back();
        }

        // Hitung rincian Retur Sebagian (Partial) atau Retur Penuh (Full) berdasarkan qty per item PO
        $itemModel = new OrderItemModel();
        $orderItems = $itemModel->where('order_id', $orderId)->findAll();
        $submittedQtys = $this->request->getPost('return_qty');
        if (!is_array($submittedQtys)) {
            $submittedQtys = [];
        }

        $returnedItems    = [];
        $totalOrderedQty  = 0;
        $totalReturnedQty = 0;
        $returnedDpp      = 0.0;
        $autoDescParts    = [];

        foreach ($orderItems as $oi) {
            $oiId       = (int)$oi['id'];
            $orderedQty = max(0, (int)($oi['qty'] ?? 0));
            $unitPrice  = (float)($oi['unit_price'] ?? 0);
            $totalOrderedQty += $orderedQty;

            $reqQty = isset($submittedQtys[$oiId]) ? (int)$submittedQtys[$oiId] : 0;
            if ($reqQty > $orderedQty) {
                $reqQty = $orderedQty;
            }
            if ($reqQty > 0) {
                $lineSubtotal = round($reqQty * $unitPrice, 2);
                $totalReturnedQty += $reqQty;
                $returnedDpp      += $lineSubtotal;
                $labelName = trim((string)$oi['product_name'] . (!empty($oi['variant_label']) ? ' (' . $oi['variant_label'] . ')' : ''));
                $uom = $oi['uom'] ?: 'Unit';
                $returnedItems[] = [
                    'order_item_id' => $oiId,
                    'product_id'    => (int)($oi['product_id'] ?? 0),
                    'product_name'  => $labelName,
                    'ordered_qty'   => $orderedQty,
                    'return_qty'    => $reqQty,
                    'remaining_qty' => max(0, $orderedQty - $reqQty),
                    'uom'           => $uom,
                    'unit_price'    => $unitPrice,
                    'subtotal'      => $lineSubtotal,
                ];
                $autoDescParts[] = "{$reqQty} {$uom} {$labelName} (dari {$orderedQty} {$uom})";
            }
        }

        if (!empty($orderItems) && $totalReturnedQty <= 0) {
            session()->setFlashdata('error', 'Silakan tentukan minimal 1 unit barang yang akan diretur pada daftar item PO.');
            return redirect()->back();
        }

        $returnType = ($totalOrderedQty > 0 && $totalReturnedQty < $totalOrderedQty) ? 'partial' : 'full';
        $orderSub   = (float)($order['subtotal'] ?? 0);
        $orderTax   = (float)($order['tax_amount'] ?? 0);
        $taxRatio   = ($orderSub > 0 && $orderTax > 0) ? ($orderTax / $orderSub) : 0.0;
        $returnedTax   = round($returnedDpp * $taxRatio, 2);
        $returnedTotal = round($returnedDpp + $returnedTax, 2);

        if (empty($itemDesc) && !empty($autoDescParts)) {
            $itemDesc = implode('; ', $autoDescParts);
        } elseif (!empty($itemDesc) && !empty($autoDescParts)) {
            $itemDesc = implode('; ', $autoDescParts) . ' — ' . $itemDesc;
        }

        // Handle evidence photo upload (tervalidasi ketat: hanya gambar/PDF, maks 5MB)
        $photoUrl = null;
        $file = $this->request->getFile('evidence_photo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedPath = save_validated_public_upload(
                $file,
                'returns',
                'return_' . $orderId,
                ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
                ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                5
            );
            if (!$savedPath) {
                session()->setFlashdata('error', 'Format foto bukti retur tidak valid. Gunakan JPG, PNG, WEBP, atau PDF maksimal 5MB.');
                return redirect()->back();
            }
            $photoUrl = $savedPath;
        } else {
            $fallbackUrl = trim((string)$this->request->getPost('evidence_photo_url'));
            $photoUrl = (preg_match('#^https?://#i', $fallbackUrl) ? $fallbackUrl : null);
        }

        $returnModel = new OrderReturnModel();
        $returnNumber = $returnModel->generateReturnNumber($orderId);

        $returnModel->insert([
            'order_id'             => $orderId,
            'return_number'        => $returnNumber,
            'customer_company_id'  => (int)$order['customer_company_id'],
            'vendor_company_id'    => (int)$order['vendor_company_id'],
            'user_id'              => session('user_id'),
            'requester_name'       => session('user_name') ?: 'Procurement Team',
            'reason_category'      => $reasonCategory,
            'resolution_requested' => $resolutionRequested,
            'return_type'          => $returnType,
            'returned_items_json'  => !empty($returnedItems) ? json_encode($returnedItems, JSON_UNESCAPED_UNICODE) : null,
            'returned_dpp'         => $returnedDpp,
            'returned_tax'         => $returnedTax,
            'returned_total'       => $returnedTotal,
            'item_description'     => $itemDesc,
            'damage_description'   => $damageDesc,
            'evidence_photo'       => $photoUrl,
            'status'               => 'pending',
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        $reasonLabels = [
            'damaged'    => 'Barang Rusak / Pecah saat Pengiriman',
            'defective'  => 'Cacat Produksi / Tidak Berfungsi',
            'wrong_item' => 'Barang / Spesifikasi Tidak Sesuai PO',
            'incomplete' => 'Kuantitas Kurang / Komponen Hilang',
            'expired'    => 'Melewati Masa Kadaluarsa (Expired)',
            'other'      => 'Alasan Khusus Lainnya',
        ];
        $reasonLabel = $reasonLabels[$reasonCategory] ?? $reasonCategory;

        $resLabels = [
            'replacement'   => 'Kirim Barang Pengganti Baru',
            'refund_credit' => 'Potong Tagihan TOP / Pengembalian Dana (Credit Note)',
        ];
        $resLabel = $resLabels[$resolutionRequested] ?? $resolutionRequested;
        $typeLabel = ($returnType === 'partial') ? 'RETUR SEBAGIAN (PARTIAL)' : 'RETUR PENUH (100%)';

        $orderModel->update($orderId, [
            'order_status' => 'return_requested',
            'updated_at'   => date('Y-m-d H:i:s')
        ]);

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            'return_requested',
            'Pengajuan ' . ($returnType === 'partial' ? 'Retur Sebagian' : 'Retur Penuh'),
            "Buyer mengajukan {$typeLabel} No: {$returnNumber}. Item: {$itemDesc}. Nilai Retur: " . format_rupiah($returnedTotal) . " (DPP " . format_rupiah($returnedDpp) . "). Alasan: {$reasonLabel}. Solusi diminta: {$resLabel}. Rincian: {$damageDesc}",
            session('user_name') ?? 'Corporate Buyer'
        );

        // Auto post message into Live Chat PO
        $messageModel = new OrderMessageModel();
        $messageModel->addMessage(
            $orderId,
            session('user_id'),
            session('user_name') ?: 'Corporate Buyer',
            'customer',
            session('company_name') ?: 'Corporate Buyer',
            "⚠️ [KLAIM {$typeLabel} DILAPORKAN]\nNo. Pengajuan: {$returnNumber}\nItem Diretur: {$itemDesc}\nEstimasi Nilai Retur: " . format_rupiah($returnedTotal) . "\nKategori Masalah: {$reasonLabel}\nSolusi yang Diminta: {$resLabel}\nPenjelasan: {$damageDesc}\nMohon pihak vendor segera meninjau permohonan ini."
        );

        session()->setFlashdata('success', 'Permohonan ' . ($returnType === 'partial' ? 'Retur Sebagian' : 'Retur Penuh') . ' (' . $returnNumber . ') berhasil diajukan! Notifikasi resmi telah dikirimkan ke pihak Vendor dan Admin Platform AkuAda.');
        return redirect()->back();
    }

    public function rfqs()
    {
        $buyerId = $this->getBuyerCompanyId();
        $rfqModel = new RfqModel();
        $rfqs = $rfqModel->getDetailedRfqs($buyerId, 'customer');

        return view('customer/rfqs', [
            'title' => 'Permintaan Penawaran (RFQ) Saya - AkuAda B2B',
            'rfqs'  => $rfqs
        ]);
    }

    public function acceptQuote($rfqId)
    {
        $currentBuyerId = (int)$this->getBuyerCompanyId();
        $rfqModel = new RfqModel();
        $rfq = $rfqModel->getRfqWithItems($rfqId);

        if (!$rfq) {
            session()->setFlashdata('error', 'Dokumen RFQ tidak ditemukan.');
            return redirect()->back();
        }

        if (session('user_role') === 'customer' && (int)$rfq['customer_company_id'] !== $currentBuyerId) {
            session()->setFlashdata('error', 'Anda tidak memiliki hak akses untuk menyetujui penawaran RFQ ini.');
            return redirect()->to('/customer/rfqs');
        }

        // Check if PO was already generated for this RFQ
        if (preg_match('/\[PO-ID:(\d+)\]/', (string)($rfq['notes'] ?? ''), $m)) {
            session()->setFlashdata('success', 'Penawaran RFQ ini sudah diterbitkan menjadi Purchase Order.');
            return redirect()->to('/customer/orders/' . (int)$m[1]);
        }

        $buyerId = (int)($rfq['customer_company_id'] ?: $this->getBuyerCompanyId());
        $companyModel = new CompanyModel();
        $buyer = $companyModel->find($buyerId);

        $vendorId = (int)($rfq['vendor_company_id'] ?: 0);
        if ($vendorId <= 0) {
            $firstVendor = $companyModel->where('type', 'vendor')->first();
            $vendorId = (int)($firstVendor['id'] ?? 1);
        }
        $vendor = $companyModel->find($vendorId);
        $vendorCommissionRate = (float)($vendor['commission_rate'] ?? get_default_vendor_fee_rate());
        $ppnRate = get_ppn_rate();

        $subtotal = 0.0;
        $totalVendorFee = 0.0;
        $totalVendorNet = 0.0;
        $totalPpn = 0.0;
        $orderItemsPayload = [];

        foreach (($rfq['items'] ?? []) as $it) {
            $qty = max(1, (int)$it['qty']);
            $unitPrice = (float)($it['vendor_offered_price'] ?: $it['target_unit_price'] ?: 0);
            $lineSubtotal = round($unitPrice * $qty, 2);
            $lineFee = round($lineSubtotal * ($vendorCommissionRate / 100), 2);
            $lineNet = round($lineSubtotal - $lineFee, 2);
            $linePpn = round($lineSubtotal * ($ppnRate / 100), 2);

            $subtotal += $lineSubtotal;
            $totalVendorFee += $lineFee;
            $totalVendorNet += $lineNet;
            $totalPpn += $linePpn;

            $orderItemsPayload[] = [
                'product_id'         => $it['product_id'] ?: null,
                'product_name'       => $it['item_name'],
                'sku'                => 'RFQ-' . $rfqId . '-' . rand(100, 999),
                'uom'                => $it['uom'] ?: 'Unit',
                'qty'                => $qty,
                'unit_price'         => $unitPrice,
                'vendor_fee_percent' => $vendorCommissionRate,
                'vendor_fee_amount'  => $lineFee,
                'vendor_net_amount'  => $lineNet,
                'ppn_amount'         => $linePpn,
                'subtotal'           => $lineSubtotal,
            ];
        }

        $totalAmount = round($subtotal + $totalPpn, 2);
        $now = date('Y-m-d H:i:s');
        $seq = str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);
        $poNumber = 'PO/RFQ/' . date('Ym') . '/' . $seq;
        $orderNumber = 'ORD-' . date('Ymd') . '-' . $seq;
        $invNumber = 'INV/AKUADA/' . date('Ym') . '/' . $seq;
        $vInvNumber = 'VINV/VENDOR/' . date('Ym') . '/' . $seq;
        $bastNumber = 'BAST/AKUADA/' . date('Ym') . '/' . $seq;
        $taxInvNumber = '010.002-' . date('y') . '.' . rand(10000000, 99999999);

        // Check legal verification status
        $isVerifiedBuyer = ((int)($buyer['is_verified'] ?? 0) === 1);

        // Credit evaluation (Hanya berlaku untuk buyer yang sudah diverifikasi legalitasnya)
        $limit = (float)($buyer['credit_limit_top'] ?? 0);
        $used = (float)($buyer['credit_used_top'] ?? 0);
        $available = max(0, $limit - $used);
        $isOverlimit = $isVerifiedBuyer ? ($totalAmount > $available) : false;
        $shortfall = max(0, $totalAmount - $available);

        $topCheck = get_buyer_top_eligibility($buyer, $totalAmount);
        $isTopApproved = $topCheck['top_approved'];
        $isOverlimit = false;
        $shortfall = 0;

        if ($isTopApproved && !$topCheck['has_overdue']) {
            $isOverlimit = !$topCheck['eligible'];
            $shortfall = max(0, $totalAmount - $topCheck['available_credit']);
            $paymentMethod = 'top_30';
            $paymentStatus = $isOverlimit ? 'pending_approval' : 'unpaid';
            $dueDate = date('Y-m-d', strtotime('+30 days'));
            $poNotes = 'Diterbitkan otomatis dari persetujuan Tender RFQ ' . $rfq['rfq_number'] . ' (' . $rfq['title'] . ').';
            if ($isOverlimit) {
                $poNotes = '[OVER-LIMIT REQUEST: ' . $topCheck['block_reason'] . '] ' . $poNotes;
            }
        } else {
            // Default Pilihan 2: Tanpa persetujuan TOP khusus (atau sedang ada tunggakan overdue) -> WAJIB Bank Virtual Account (Bayar di Muka / Escrow)
            $paymentMethod = 'bank_va';
            $paymentStatus = 'unpaid';
            $dueDate = date('Y-m-d', strtotime('+3 days'));
            $poNotes = 'Diterbitkan otomatis dari persetujuan Tender RFQ ' . $rfq['rfq_number'] . ' (' . $rfq['title'] . ') dengan metode pembayaran Bank Virtual Account (Escrow / Non-Kredit).';
        }

        $orderModel = new OrderModel();
        $buyerCashbackRate = get_buyer_cashback_rate($buyerId);
        // Cashback dihitung dari DPP (subtotal barang sebelum PPN & ongkir)
        $estimatedCashback = round(($subtotal * $buyerCashbackRate) / 100, 2);

        $rfqHasDesign = !empty($rfq['design_specs']) || !empty($rfq['design_file_buyer']) || !empty($rfq['design_file_vendor']);
        $rfqDesignFile = $rfq['design_file_vendor'] ?: ($rfq['design_file_buyer'] ?? null);

        $orderId = (int)$orderModel->insert([
            'order_number'           => $orderNumber,
            'po_number'              => $poNumber,
            'customer_company_id'    => $buyerId,
            'vendor_company_id'      => $vendorId,
            'subtotal'               => $subtotal,
            'ppn_amount'             => $totalPpn,
            'total_vendor_fee'       => $totalVendorFee,
            'vendor_net_payout'      => $totalVendorNet,
            'shipping_amount'        => 0,
            'total_amount'           => $totalAmount,
            'cashback_percent'       => $buyerCashbackRate,
            'cashback_amount'        => $estimatedCashback,
            'is_cashback_awarded'    => 0,
            'payment_method'         => $paymentMethod,
            'payment_status'         => $paymentStatus,
            'order_status'           => 'po_issued',
            'tax_invoice_required'   => 1,
            'customer_notes'         => $poNotes,
            'shipping_address'       => $buyer['address'] ?? 'Gudang Penerimaan Buyer',
            'bast_number'            => $bastNumber,
            'invoice_number'         => $invNumber,
            'vendor_invoice_number'  => $vInvNumber,
            'tax_invoice_number'     => $taxInvNumber,
            'due_date'               => $dueDate,
            'vendor_payout_status'   => 'unpaid',
            'vendor_payout_due_date' => date('Y-m-d', strtotime('+7 days')),
            'design_file_buyer'      => $rfq['design_file_buyer'] ?? null,
            'design_file_vendor'     => $rfqDesignFile,
            'design_specs'           => $rfq['design_specs'] ?? null,
            'design_notes_vendor'    => $rfq['design_specs'] ?? null,
            'design_status'          => $rfqHasDesign ? 'forwarded_to_vendor' : 'none',
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        $orderItemModel = new OrderItemModel();
        foreach ($orderItemsPayload as $itemRow) {
            $itemRow['order_id'] = $orderId;
            $itemRow['created_at'] = $now;
            $itemRow['updated_at'] = $now;
            $orderItemModel->insert($itemRow);
        }

        // Update buyer credit used ONLY if TOP approved, not overdue, and within limit
        if ($isTopApproved && !$topCheck['has_overdue'] && !$isOverlimit && $buyer) {
            $newUsed = (float)($buyer['credit_used_top'] ?? 0) + $totalAmount;
            $companyModel->update($buyerId, ['credit_used_top' => $newUsed]);
            if (session('company_id') == $buyerId) {
                session()->set('credit_used_top', $newUsed);
            }
        }

        $logMethodText = ($paymentMethod === 'top_30') ? 'Fasilitas Kredit TOP 30 Hari' : 'Bank Virtual Account (Escrow / Bayar di Muka)';
        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            'po_issued',
            'Purchase Order Diterbitkan dari Konversi RFQ ' . $rfq['rfq_number'],
            'Penawaran harga vendor pada RFQ ' . $rfq['rfq_number'] . ' telah disetujui oleh Buyer dan dikonversi otomatis menjadi Purchase Order resmi ' . $poNumber . ' senilai ' . format_rupiah($totalAmount) . ' dengan metode ' . $logMethodText . '.',
            session('user_name') ?? ($buyer['pic_name'] ?? 'Corporate Buyer')
        );

        $updatedNotes = trim((string)($rfq['notes'] ?? '') . ' [PO-ID:' . $orderId . '|PO-NO:' . $poNumber . ']');
        $rfqModel->update($rfqId, [
            'status'         => 'approved',
            'total_estimate' => $totalAmount,
            'notes'          => $updatedNotes,
            'updated_at'     => $now,
        ]);

        \App\Models\CoaModel::syncOrdersToJournals();

        $successMsg = $isVerifiedBuyer
            ? 'Penawaran RFQ ' . $rfq['rfq_number'] . ' berhasil disetujui & Purchase Order resmi ' . $poNumber . ' telah diterbitkan dengan fasilitas kredit TOP 30!'
            : 'Penawaran RFQ ' . $rfq['rfq_number'] . ' berhasil disetujui & Purchase Order resmi ' . $poNumber . ' telah diterbitkan! Karena legalitas perusahaan masih dalam proses verifikasi, pembayaran menggunakan Corporate Virtual Account (Non-Kredit).';
        session()->setFlashdata('success', $successMsg);
        return redirect()->to('/customer/orders/' . $orderId);
    }

    public function taxInvoices()
    {
        $buyerId = $this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $orders = $orderModel->where('customer_company_id', $buyerId)
                             ->where('tax_invoice_required', 1)
                             ->orderBy('id', 'DESC')
                             ->findAll();

        return view('customer/tax_invoices', [
            'title'  => 'e-Faktur Pajak PPN ' . format_tax_rate() . ' Resmi - AkuAda B2B',
            'orders' => array_map('recalculate_order_from_settings', $orders)
        ]);
    }

    public function cashback()
    {
        $buyerId = $this->getBuyerCompanyId();
        sync_buyer_pending_cashback((int)$buyerId);
        $companyModel = new CompanyModel();
        $company = $buyerId ? $companyModel->find($buyerId) : null;

        $withdrawalModel = new \App\Models\BuyerWithdrawalModel();
        $withdrawals = $buyerId ? $withdrawalModel->getWithdrawalsWithCompany($buyerId) : [];

        $mutationModel = new \App\Models\BuyerCashbackMutationModel();
        $mutations = $buyerId ? $mutationModel->getCompanyMutations($buyerId) : [];

        $cashbackBalance = (float)($company['cashback_balance'] ?? 0);
        $totalEarned = 0;
        $totalWithdrawn = 0;
        $pendingWithdrawal = 0;

        foreach ($mutations as $m) {
            if ($m['type'] === 'credit') {
                $totalEarned += (float)$m['amount'];
            }
        }
        foreach ($withdrawals as $w) {
            if ($w['status'] === 'completed') {
                $totalWithdrawn += (float)$w['amount'];
            } elseif ($w['status'] === 'pending') {
                $pendingWithdrawal += (float)$w['amount'];
            }
        }

        $cashbackRate = get_buyer_cashback_rate($buyerId);

        return view('customer/cashback', [
            'title'             => 'Saldo Cashback & Penarikan Dana - AkuAda B2B',
            'company'           => $company,
            'cashbackBalance'   => $cashbackBalance,
            'totalEarned'       => $totalEarned,
            'totalWithdrawn'    => $totalWithdrawn,
            'pendingWithdrawal' => $pendingWithdrawal,
            'withdrawals'       => $withdrawals,
            'mutations'         => $mutations,
            'cashbackRate'      => $cashbackRate,
        ]);
    }

    public function requestWithdrawal()
    {
        $buyerId = $this->getBuyerCompanyId();
        sync_buyer_pending_cashback((int)$buyerId);
        $companyModel = new CompanyModel();
        $company = $companyModel->find($buyerId);

        // Aturan Keras: Kecuali buyer yang tidak terdaftar, mereka tidak akan menerima apa-apa
        if (!$company || (int)($company['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Fasilitas saldo cashback dan penarikan dana hanya tersedia untuk akun perusahaan pembeli resmi yang telah terdaftar dan diverifikasi oleh AkuAda.');
            return redirect()->to('/customer/cashback');
        }

        $amount = round((float)$this->request->getPost('amount'), 2);
        $currentBalance = (float)($company['cashback_balance'] ?? 0);

        // Cegah double-withdraw: kurangi saldo dengan total pengajuan penarikan yang masih pending
        $withdrawalModel = new \App\Models\BuyerWithdrawalModel();
        $pendingRow = $withdrawalModel
            ->selectSum('amount')
            ->where('company_id', $buyerId)
            ->where('status', 'pending')
            ->first();
        $pendingTotal = (float)($pendingRow['amount'] ?? 0);
        $availableBalance = max(0.0, round($currentBalance - $pendingTotal, 2));

        if ($amount <= 0) {
            session()->setFlashdata('error', 'Nominal penarikan harus lebih besar dari Rp 0.');
            return redirect()->to('/customer/cashback');
        }

        if ($amount > $availableBalance) {
            $extraNote = $pendingTotal > 0
                ? ' (terdapat ' . format_rupiah($pendingTotal) . ' sedang diproses penarikan)'
                : '';
            session()->setFlashdata('error', 'Nominal penarikan (' . format_rupiah($amount) . ') melebihi saldo yang tersedia untuk ditarik (' . format_rupiah($availableBalance) . ')' . $extraNote . '.');
            return redirect()->to('/customer/cashback');
        }

        $bankName = trim((string)$this->request->getPost('bank_name'));
        $accountNumber = trim((string)$this->request->getPost('bank_account_number'));
        $accountHolder = trim((string)$this->request->getPost('bank_account_holder'));
        $notes = trim((string)$this->request->getPost('buyer_notes'));

        if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
            session()->setFlashdata('error', 'Harap lengkapi informasi rekening bank tujuan pencairan.');
            return redirect()->to('/customer/cashback');
        }

        // Simpan sebagai default bank company jika sebelumnya belum ada
        if (empty($company['bank_name']) || empty($company['bank_account_number'])) {
            $companyModel->update($buyerId, [
                'bank_name'           => $bankName,
                'bank_account_number' => $accountNumber,
                'bank_account_holder' => $accountHolder,
            ]);
        }

        $withdrawalNumber = 'WD-' . date('Ym') . '-' . sprintf('%04d', random_int(100, 9999));
        $withdrawalModel->insert([
            'withdrawal_number'   => $withdrawalNumber,
            'company_id'          => $buyerId,
            'user_id'             => session('user_id'),
            'amount'              => $amount,
            'bank_name'           => $bankName,
            'bank_account_number' => $accountNumber,
            'bank_account_holder' => $accountHolder,
            'status'              => 'pending',
            'buyer_notes'         => $notes,
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata('success', 'Permintaan penarikan saldo cashback #' . $withdrawalNumber . ' sebesar ' . format_rupiah($amount) . ' berhasil diajukan! Finance AkuAda akan segera memproses transfer ke rekening ' . $bankName . ' (' . $accountNumber . ' a/n ' . $accountHolder . ').');
        return redirect()->to('/customer/cashback');
    }

    public function creditLimit()
    {
        return redirect()->to('/customer/cashback');
    }

    public function requestLimitIncrease()
    {
        $buyerId = $this->getBuyerCompanyId();
        $requestedLimit = (float)$this->request->getPost('requested_limit');
        $preferredTop = (int)($this->request->getPost('preferred_top') ?: 30);
        $notes = trim((string)$this->request->getPost('notes'));

        $payload = [
            'company_id'      => $buyerId,
            'requested_limit' => $requestedLimit,
            'preferred_top'   => $preferredTop,
            'notes'           => $notes ?: 'Pengajuan peningkatan kapasitas pengadaan korporat B2B.',
            'requested_by'    => session('user_name') ?? 'PIC Procurement Buyer',
            'requested_at'    => date('Y-m-d H:i:s'),
            'status'          => 'pending',
        ];

        $settingModel = new SettingModel();
        $settingModel->updateValue('credit_req_company_' . $buyerId, json_encode($payload), 'credit', 'json', 'Pengajuan kenaikan plafon kredit TOP');
        clear_system_settings_cache();

        session()->setFlashdata('success', 'Pengajuan kenaikan plafon kredit TOP sebesar ' . format_rupiah($requestedLimit) . ' telah dikirim ke Superadmin & Tim Credit Risk Analyst AkuAda!');
        return redirect()->to('/customer/credit-limit');
    }

    public function companyProfile()
    {
        $buyerId = $this->getBuyerCompanyId();
        sync_buyer_pending_cashback((int)$buyerId);
        $companyModel = new CompanyModel();
        $company = $companyModel->find($buyerId);

        $userModel = new UserModel();
        $user = session('user_id') ? $userModel->find(session('user_id')) : null;

        return view('customer/profile', [
            'title'   => 'Profil Legalitas Perusahaan - AkuAda B2B',
            'company' => $company,
            'user'    => $user,
        ]);
    }

    public function updateCompanyProfile()
    {
        $buyerId = $this->getBuyerCompanyId();
        $companyModel = new CompanyModel();
        $existing = $companyModel->find($buyerId);

        $picName  = trim((string)$this->request->getPost('pic_name'));
        $picPhone = trim((string)$this->request->getPost('pic_phone'));
        $email    = trim((string)$this->request->getPost('email'));
        $position = trim((string)$this->request->getPost('position'));
        $npwp     = trim((string)$this->request->getPost('npwp'));
        $nib      = trim((string)$this->request->getPost('nib'));

        // Anti-Duplikasi NPWP / NIB (mencegah penyalahgunaan identitas PT yang sudah terdaftar di akun lain)
        $npwpDigits = preg_replace('/\D/', '', $npwp);
        if (strlen($npwpDigits) >= 15) {
            $dupNpwp = $companyModel->where('id !=', $buyerId)
                ->where("REPLACE(REPLACE(REPLACE(npwp, '.', ''), '-', ''), ' ', '') =", $npwpDigits)
                ->first();
            if ($dupNpwp) {
                session()->setFlashdata('error', 'Nomor NPWP tersebut sudah terdaftar pada akun perusahaan lain. Hubungi Pusat Bantuan AkuAda jika terjadi klaim kepemilikan PT.');
                return redirect()->to('/customer/company-profile');
            }
        }
        $nibDigits = preg_replace('/\D/', '', $nib);
        if (strlen($nibDigits) >= 10) {
            $dupNib = $companyModel->where('id !=', $buyerId)
                ->where("REPLACE(REPLACE(nib, '-', ''), ' ', '') =", $nibDigits)
                ->first();
            if ($dupNib) {
                session()->setFlashdata('error', 'Nomor NIB tersebut sudah terdaftar pada akun perusahaan lain. Hubungi Pusat Bantuan AkuAda jika terjadi kendala.');
                return redirect()->to('/customer/company-profile');
            }
        }

        $updatePayload = [
            'company_name'        => trim((string)$this->request->getPost('company_name')),
            'legal_type'          => trim((string)($this->request->getPost('legal_type') ?: 'PT')),
            'npwp'                => $npwp,
            'nib'                 => $nib,
            'address'             => trim((string)$this->request->getPost('address')),
            'city'                => trim((string)$this->request->getPost('city')),
            'province'            => trim((string)$this->request->getPost('province')),
            'pic_name'            => $picName,
            'pic_phone'           => $picPhone,
            'phone'               => $picPhone,
            'email'               => $email,
            'bank_name'           => trim((string)($this->request->getPost('bank_name') ?? ($existing['bank_name'] ?? ''))),
            'bank_account_number' => trim((string)($this->request->getPost('bank_account_number') ?? ($existing['bank_account_number'] ?? ''))),
            'bank_account_holder' => trim((string)($this->request->getPost('bank_account_holder') ?? ($existing['bank_account_holder'] ?? ''))),
            'updated_at'          => date('Y-m-d H:i:s'),
        ];

        // Upload berkas legalitas & KYB tambahan terenkripsi AES-256 di luar folder public/
        $docFields = [
            'npwp_file', 'nib_file', 'deed_file', 'id_card_file', 'sppkp_file',
            'power_of_attorney_file', 'director_ktp_file', 'pic_selfie_file',
        ];
        foreach ($docFields as $field) {
            $file = $this->request->getFile($field);
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $encRoute = save_encrypted_kyb_document($file, 'c' . (int)$buyerId, $field, 5);
                if ($encRoute) {
                    $updatePayload[$field] = $encRoute;
                }
            }
        }

        // Keamanan: jika buyer yang sudah memiliki TOP mengubah alamat kantor resmi, reset approval TOP agar Admin verifikasi ulang alamat kirimnya
        if ($existing && !empty($existing['top_approved'])) {
            $oldAddr = trim((string)($existing['address'] ?? ''));
            $newAddr = trim((string)$updatePayload['address']);
            if ($oldAddr !== '' && strcasecmp($oldAddr, $newAddr) !== 0) {
                $updatePayload['top_approved'] = 0;
                $updatePayload['top_verification_notes'] = trim(($existing['top_verification_notes'] ?? '') . "\n[" . date('d/m/Y H:i') . "] TOP otomatis dinonaktifkan sementara karena perubahan alamat pengiriman resmi.");
            }
        }

        $companyModel->update($buyerId, $updatePayload);

        // Perbarui juga data pengguna (nama gelar dan jabatan) di tabel users
        if (session('user_id')) {
            $userModel = new UserModel();
            $updateUser = [];
            if ($picName !== '') $updateUser['name'] = $picName;
            if ($position !== '') $updateUser['position'] = $position;
            if ($picPhone !== '') $updateUser['phone'] = $picPhone;
            if (!empty($updateUser)) {
                $userModel->update(session('user_id'), $updateUser);
                session()->set([
                    'user_name' => $picName ?: session('user_name'),
                ]);
            }
        }

        session()->setFlashdata('success', 'Data profil legalitas, berkas KYB, rekening PT, dan alamat pengiriman berhasil diperbarui!');
        return redirect()->to('/customer/company-profile');
    }

    public function contract()
    {
        $buyerId = $this->getBuyerCompanyId();
        $companyModel = new CompanyModel();
        $company = $companyModel->find($buyerId);

        if (!$company || (int)($company['is_verified'] ?? 0) !== 1) {
            session()->setFlashdata('error', 'Kontrak Kerjasama Pengadaan B2B beserta rincian benefit korporat baru dapat dibuka setelah dokumen legalitas perusahaan Anda resmi diverifikasi oleh Superadmin AkuAda.');
            return redirect()->to('/customer/company-profile');
        }

        $userModel = new UserModel();
        $user = session('user_id') ? $userModel->find(session('user_id')) : null;
        if (!$user) {
            $user = $userModel->where('company_id', $buyerId)->first();
        }

        return view('customer/contract', [
            'title'   => 'Kontrak Kerjasama Pengadaan B2B & Benefit Mitra - AkuAda',
            'company' => $company,
            'user'    => $user,
        ]);
    }

    public function payables()
    {
        $buyerId = $this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $companyModel = new CompanyModel();

        $company = $companyModel->find($buyerId);
        $orders = $orderModel->getDetailedOrders($buyerId, 'customer');

        $totalUnpaid = 0;
        $totalOverdue = 0;
        $totalPaid = 0;
        $today = date('Y-m-d');

        foreach ($orders as $o) {
            $amt = (float)$o['total_amount'];
            $dueDate = $o['due_date'] ?: date('Y-m-d', strtotime($o['created_at'] . ' +30 days'));
            if ($o['payment_status'] === 'paid') {
                $totalPaid += $amt;
            } else {
                $totalUnpaid += $amt;
                if ($dueDate < $today || $o['payment_status'] === 'overdue') {
                    $totalOverdue += $amt;
                }
            }
        }

        return view('customer/payables', [
            'title'        => 'Daftar Hutang Tagihan TOP & Pembayaran - AkuAda B2B',
            'company'      => $company,
            'orders'       => $orders,
            'totalUnpaid'  => $totalUnpaid,
            'totalOverdue' => $totalOverdue,
            'totalPaid'    => $totalPaid,
        ]);
    }

    public function payDebt()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $paymentBank = $this->request->getPost('payment_bank') ?: 'Bank Mandiri (Escrow) AkuAda';
        $paymentRef = trim((string)$this->request->getPost('payment_ref')) ?: ('TRF-BUYER-' . date('YmdHis'));
        $senderBank = trim((string)$this->request->getPost('buyer_sender_bank')) ?: 'Bank Mandiri';
        $senderAccName = trim((string)$this->request->getPost('buyer_sender_account_name')) ?: (session('company_name') ?? 'Corporate Buyer');
        $senderAccNo = trim((string)$this->request->getPost('buyer_sender_account_number')) ?: '123-456-7890';
        $transferDate = $this->request->getPost('transfer_date') ?: date('Y-m-d');
        $paymentNotes = trim((string)$this->request->getPost('buyer_payment_notes'));

        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order || ((int)$order['customer_company_id'] !== $buyerId && session('user_role') !== 'admin')) {
            session()->setFlashdata('error', 'Tagihan PO tidak ditemukan atau bukan milik perusahaan Anda.');
            return redirect()->to('/customer/payables');
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            session()->setFlashdata('info', 'Tagihan PO ini sudah berstatus LUNAS.');
            return redirect()->to('/customer/payables');
        }

        // Handle Payment Proof (validasi ketat gambar/PDF maks 5MB)
        $proofUrl = null;
        $file = $this->request->getFile('payment_proof_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedProof = save_validated_public_upload(
                $file,
                'payments',
                'proof_' . $orderId,
                ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
                ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                5
            );
            if (!$savedProof) {
                session()->setFlashdata('error', 'Format bukti transfer tidak valid. Gunakan file JPG, PNG, WEBP, atau PDF maksimal 5MB.');
                return redirect()->back();
            }
            $proofUrl = $savedProof;
        } else {
            $fallbackProof = trim((string)$this->request->getPost('payment_proof_url'));
            $proofUrl = preg_match('#^https?://#i', $fallbackProof) ? $fallbackProof : null;
        }

        if (empty($proofUrl)) {
            session()->setFlashdata('error', 'Wajib mengunggah file bukti transfer resmi (JPG, PNG, WEBP, atau PDF) agar Finance AkuAda dapat memverifikasi pembayaran Anda.');
            return redirect()->back();
        }

        $now = date('Y-m-d H:i:s');
        $paidAt = $transferDate ? ($transferDate . ' ' . date('H:i:s')) : $now;

        $orderModel->update($orderId, [
            'payment_status'              => 'pending_approval',
            'buyer_paid_at'               => $paidAt,
            'buyer_payment_bank'          => $paymentBank,
            'buyer_payment_ref'           => $paymentRef,
            'buyer_sender_bank'           => $senderBank,
            'buyer_sender_account_name'   => $senderAccName,
            'buyer_sender_account_number' => $senderAccNo,
            'buyer_payment_proof'         => $proofUrl,
            'buyer_payment_amount'        => (float)$order['total_amount'],
            'buyer_payment_notes'         => $paymentNotes,
            'payment_rejection_reason'    => null,
            'updated_at'                  => $now,
        ]);

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Pengajuan Konfirmasi Pembayaran Tagihan PO',
            'Buyer mengonfirmasi pelunasan tagihan senilai ' . format_rupiah($order['total_amount']) . ' dari ' . $senderBank . ' (' . $senderAccNo . ' a/n ' . $senderAccName . ') ke ' . $paymentBank . ' dengan No. Ref: ' . $paymentRef . '. Menunggu verifikasi mutasi rekening oleh Admin Finance AkuAda.',
            session('user_name') ?? 'Corporate Buyer'
        );

        session()->setFlashdata('success', 'Konfirmasi pelunasan tagihan PO ' . ($order['po_number'] ?? $order['order_number']) . ' berhasil dikirimkan! Tim Finance AkuAda akan memverifikasi mutasi rekening koran untuk pengesahan status LUNAS & pemulihan plafon TOP.');
        return redirect()->to('/customer/payables');
    }

    public function payOrderDirect()
    {
        $orderId = (int)$this->request->getPost('order_id');
        $paymentBank = $this->request->getPost('payment_bank') ?: 'Bank Mandiri (Escrow) AkuAda';
        $paymentRef = trim((string)$this->request->getPost('payment_ref')) ?: ('TRF-' . date('YmdHis'));
        $senderBank = trim((string)$this->request->getPost('buyer_sender_bank')) ?: 'Transfer Bank / Virtual Account';
        $senderAccName = trim((string)$this->request->getPost('buyer_sender_account_name')) ?: (session('company_name') ?? 'Corporate Buyer');
        $senderAccNo = trim((string)$this->request->getPost('buyer_sender_account_number')) ?: '-';
        $paymentNotes = trim((string)$this->request->getPost('buyer_payment_notes'));

        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order || ((int)$order['customer_company_id'] !== $buyerId && session('user_role') !== 'admin')) {
            session()->setFlashdata('error', 'Tagihan PO tidak ditemukan atau bukan milik perusahaan Anda.');
            return redirect()->to('/customer/orders');
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            session()->setFlashdata('info', 'Tagihan PO ini sudah berstatus LUNAS.');
            return redirect()->to('/customer/orders/' . $orderId);
        }

        $proofUrl = null;
        $file = $this->request->getFile('payment_proof_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedProof = save_validated_public_upload(
                $file,
                'payments',
                'proof_' . $orderId,
                ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
                ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                5
            );
            if (!$savedProof) {
                session()->setFlashdata('error', 'Format bukti transfer tidak valid. Gunakan file JPG, PNG, WEBP, atau PDF maksimal 5MB.');
                return redirect()->back();
            }
            $proofUrl = $savedProof;
        } else {
            $fallbackProof = trim((string)$this->request->getPost('payment_proof_url'));
            $proofUrl = preg_match('#^https?://#i', $fallbackProof) ? $fallbackProof : null;
        }

        if (empty($proofUrl)) {
            session()->setFlashdata('error', 'Wajib mengunggah file bukti transfer resmi (JPG, PNG, WEBP, atau PDF) sebelum mengirim konfirmasi pembayaran.');
            return redirect()->back();
        }

        $now = date('Y-m-d H:i:s');
        $orderModel->update($orderId, [
            'payment_status'              => 'pending_approval',
            'buyer_paid_at'               => $now,
            'buyer_payment_bank'          => $paymentBank,
            'buyer_payment_ref'           => $paymentRef,
            'buyer_sender_bank'           => $senderBank,
            'buyer_sender_account_name'   => $senderAccName,
            'buyer_sender_account_number' => $senderAccNo,
            'buyer_payment_proof'         => $proofUrl,
            'buyer_payment_amount'        => (float)$order['total_amount'],
            'buyer_payment_notes'         => $paymentNotes,
            'payment_rejection_reason'    => null,
            'updated_at'                  => $now,
        ]);

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Konfirmasi Pembayaran Dikirimkan Buyer',
            'Pembeli mengonfirmasi pelunasan tagihan sebesar ' . format_rupiah($order['total_amount']) . ' ke ' . $paymentBank . ' dengan No. Ref: ' . $paymentRef . '. Menunggu verifikasi mutasi oleh Finance AkuAda.',
            session('user_name') ?? 'Corporate Buyer'
        );
        record_audit_log('payment.submitted', 'order', $orderId, 'Buyer mengirim bukti bayar PO #' . ($order['po_number'] ?? $orderId) . ' senilai ' . format_rupiah($order['total_amount']) . ' (Ref: ' . $paymentRef . ')');

        session()->setFlashdata('success', 'Konfirmasi pembayaran PO #' . ($order['po_number'] ?? $order['order_number']) . ' berhasil dikirimkan! Tim Finance AkuAda akan segera memverifikasi mutasi rekening koran.');
        return redirect()->to('/customer/orders/' . $orderId);
    }

    public function simulatePayOrder()
    {
        // Dinonaktifkan secara permanen demi keamanan finansial:
        // Pelunasan hanya sah melalui verifikasi mutasi bank oleh Admin Finance atau callback Payment Gateway resmi.
        session()->setFlashdata('error', 'Fitur simulasi pelunasan instan dinonaktifkan demi keamanan transaksi. Silakan unggah bukti transfer resmi untuk diverifikasi tim Finance AkuAda.');
        return redirect()->to('/customer/orders');
    }

    public function chatCenter()
    {
        $buyerId = $this->getBuyerCompanyId();
        $messageModel = new OrderMessageModel();
        $threads = $messageModel->getConversationsList('customer', $buyerId);
        $orders = (new OrderModel())->where('customer_company_id', $buyerId)->orderBy('id', 'DESC')->findAll(30);

        return view('customer/chat', [
            'title'   => 'Pusat Chat & Bantuan CS AkuAda - AkuAda B2B',
            'threads' => $threads,
            'vendors' => [], // Buyer hanya berkomunikasi dengan AkuAda, vendor disembunyikan
            'orders'  => $orders,
        ]);
    }

    public function uploadOrderDesign()
    {
        $buyerId = $this->getBuyerCompanyId();
        $orderId = (int)$this->request->getPost('order_id');
        $designSpecs = trim((string)$this->request->getPost('design_specs'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order || ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin')) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan atau akses tidak diizinkan.');
            return redirect()->back();
        }

        $designFileBuyer = $order['design_file_buyer'] ?? null;
        $file = $this->request->getFile('design_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $savedDesign = save_validated_public_upload(
                $file,
                'designs',
                'buyer_design_' . $orderId,
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                10
            );
            if ($savedDesign) {
                $designFileBuyer = $savedDesign;
            }
        }

        if (empty($designFileBuyer) && empty($designSpecs)) {
            session()->setFlashdata('error', 'Silakan unggah file desain atau tuliskan rincian spesifikasi desain terlebih dahulu.');
            return redirect()->back();
        }

        $finalSpecs = $designSpecs ?: ($order['design_specs'] ?? '');
        $orderModel->update($orderId, [
            'design_file_buyer'   => $designFileBuyer,
            'design_file_vendor'  => $designFileBuyer,
            'design_specs'        => $finalSpecs,
            'design_notes_vendor' => $finalSpecs,
            'design_status'       => 'forwarded_to_vendor',
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Pengiriman Detail & File Desain oleh Buyer ke Vendor',
            'Buyer telah mengirimkan/memperbarui file desain & spesifikasi custom langsung kepada Mitra Supplier untuk pembuatan mockup pra-produksi.',
            session('user_name') ?? 'PIC Procurement Buyer'
        );

        // Kirim notifikasi ke ruang chat PO Buyer <-> Vendor
        $msgModel = new OrderMessageModel();
        $msgModel->addMessage(
            $orderId,
            (int)session('user_id'),
            session('user_name') ?? 'PIC Procurement Buyer',
            'customer',
            session('company_name') ?? 'Corporate Buyer',
            "🎨 [Update Desain Custom PO #{$order['po_number']}] Kami telah mengunggah file & detail desain pesanan.\nSpesifikasi: " . ($designSpecs ?: '-'),
            $designFileBuyer,
            'order_' . (int)$orderId,
            (int)$buyerId,
            !empty($order['vendor_company_id']) ? (int)$order['vendor_company_id'] : null,
            'vendor',
            'Desain Custom PO #' . $order['po_number']
        );

        session()->setFlashdata('success', 'Detail spesifikasi & file desain berhasil dikirim langsung ke Mitra Supplier untuk dibuatkan mockup pra-produksi!');
        return redirect()->back();
    }

    public function respondDesignMockup()
    {
        $buyerId = $this->getBuyerCompanyId();
        $orderId = (int)$this->request->getPost('order_id');
        $decision = $this->request->getPost('decision'); // 'approve' or 'revision'
        $feedbackNotes = trim((string)$this->request->getPost('feedback_notes'));

        $orderModel = new OrderModel();
        $order = $orderModel->find($orderId);

        if (!$order || ((int)$order['customer_company_id'] !== (int)$buyerId && session('role') !== 'admin')) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan.');
            return redirect()->back();
        }

        $logModel = new \App\Models\OrderStatusLogModel();
        $msgModel = new OrderMessageModel();

        if ($decision === 'approve') {
            $orderModel->update($orderId, [
                'design_status' => 'approved_by_buyer',
                'mockup_notes'  => $feedbackNotes ?: 'Desain/Mockup telah disetujui (ACC) oleh Buyer untuk langsung diproduksi massal.',
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

            $logModel->logStatus(
                $orderId,
                $order['order_status'],
                'Persetujuan Desain (ACC Produksi) oleh Buyer',
                'Corporate Buyer telah menyetujui (ACC) hasil Mockup Pra-Produksi. Pesanan siap diproduksi massal sesuai desain final. Catatan: ' . ($feedbackNotes ?: 'ACC Sesuai Mockup.'),
                session('user_name') ?? 'PIC Procurement Buyer'
            );

            $msgModel->addMessage(
                $orderId,
                (int)session('user_id'),
                session('user_name') ?? 'PIC Procurement Buyer',
                'customer',
                session('company_name') ?? 'Corporate Buyer',
                "✅ [ACC DESAIN FINAL PO #{$order['po_number']}] Kami telah menyetujui hasil Mockup Pra-Produksi. Pesanan siap diproduksi massal sesuai desain final.\nCatatan: " . ($feedbackNotes ?: 'ACC Sesuai Mockup.'),
                null,
                'order_' . (int)$orderId,
                (int)$buyerId,
                !empty($order['vendor_company_id']) ? (int)$order['vendor_company_id'] : null,
                'vendor',
                'ACC Desain PO #' . $order['po_number']
            );

            session()->setFlashdata('success', 'Desain Mockup berhasil di-ACC! Mitra Supplier kini dapat langsung melanjutkan produksi massal.');
        } else {
            $orderModel->update($orderId, [
                'design_status' => 'revision_requested',
                'mockup_notes'  => $feedbackNotes ?: 'Buyer meminta revisi pada mockup desain.',
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

            $logModel->logStatus(
                $orderId,
                $order['order_status'],
                'Permintaan Revisi Mockup Desain oleh Buyer',
                'Buyer mengajukan catatan revisi atas mockup pra-produksi kepada Mitra Supplier: ' . ($feedbackNotes ?: '-'),
                session('user_name') ?? 'PIC Procurement Buyer'
            );

            $msgModel->addMessage(
                $orderId,
                (int)session('user_id'),
                session('user_name') ?? 'PIC Procurement Buyer',
                'customer',
                session('company_name') ?? 'Corporate Buyer',
                "🔄 [Permintaan Revisi Mockup PO #{$order['po_number']}] Mohon revisi pada desain mockup dengan rincian berikut:\n" . ($feedbackNotes ?: '-'),
                null,
                'order_' . (int)$orderId,
                (int)$buyerId,
                !empty($order['vendor_company_id']) ? (int)$order['vendor_company_id'] : null,
                'vendor',
                'Revisi Desain PO #' . $order['po_number']
            );

            session()->setFlashdata('success', 'Permintaan revisi desain telah dikirimkan langsung ke Mitra Supplier!');
        }

        return redirect()->back();
    }

    /**
     * Pesan Ulang 1-Klik (Quick Reorder): Muat ulang item dari PO lama ke keranjang dengan harga & stok terkini
     */
    public function reorder(int $orderId)
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithItems($orderId);

        if (!$order || ((int)$order['customer_company_id'] !== $buyerId && session('user_role') !== 'admin')) {
            session()->setFlashdata('error', 'Pesanan PO tidak ditemukan atau bukan milik perusahaan Anda.');
            return redirect()->to('/customer/orders');
        }

        $items = $order['items'] ?? [];
        if (empty($items)) {
            session()->setFlashdata('error', 'Tidak ada item barang pada PO ini untuk dipesan ulang.');
            return redirect()->to('/customer/orders');
        }

        $productModel = new \App\Models\ProductModel();
        $variantModel = new \App\Models\ProductVariantModel();
        $tierModel    = new \App\Models\ProductPriceTierModel();
        $companyModel = new CompanyModel();
        $ppnRate      = get_ppn_rate();

        $cart = session('cart') ?? [];
        $addedCount = 0;
        $skipped = [];

        foreach ($items as $it) {
            $productId = (int)($it['product_id'] ?? 0);
            $variantId = !empty($it['variant_id']) ? (int)$it['variant_id'] : 0;
            $qty       = max(1, (int)($it['qty'] ?? 1));

            $product = $productModel->find($productId);
            if (!$product || ($product['status'] ?? 'active') !== 'active') {
                $skipped[] = ($it['product_name'] ?? 'Produk #' . $productId) . ' (tidak aktif)';
                continue;
            }

            $variant = null;
            $effectiveRegularPrice = (float)$product['price_regular'];
            $effectiveSku          = (string)$product['sku'];
            $effectiveImage        = $product['image_url'];
            $variantLabel          = null;
            $availableStock        = (int)($product['stock'] ?? 0);

            if ($variantId > 0) {
                $variant = $variantModel->where('id', $variantId)
                                        ->where('product_id', $productId)
                                        ->where('is_active', 1)
                                        ->first();
                if (!$variant) {
                    $skipped[] = ($it['product_name'] ?? $product['name']) . ' (varian tidak tersedia)';
                    continue;
                }
                $effectiveRegularPrice = (float)$variant['price_regular'];
                $effectiveSku          = !empty($variant['sku']) ? (string)$variant['sku'] : $effectiveSku;
                $effectiveImage        = !empty($variant['image_url']) ? $variant['image_url'] : $effectiveImage;
                $variantLabel          = (string)$variant['variant_label'];
                $availableStock        = (int)($variant['stock'] ?? 0);
            }

            if ($availableStock <= 0) {
                $skipped[] = $product['name'] . ' (stok habis)';
                continue;
            }

            $qty = max((int)$product['moq'], min($qty, $availableStock));
            $unitPrice = (float)$tierModel->getPriceForQuantity($productId, $qty, $effectiveRegularPrice, (float)$product['price_regular']);
            $subtotal  = round($unitPrice * $qty, 2);
            $ppnAmount = !empty($product['is_taxable']) ? round($subtotal * ($ppnRate / 100), 2) : 0.0;

            $vendorComp = $companyModel->find((int)$product['vendor_company_id']);
            $agreedRate = (float)($vendorComp['commission_rate'] ?? get_default_vendor_fee_rate());
            $effectiveFee = ($product['vendor_fee_percent'] !== null && $product['vendor_fee_percent'] !== '')
                ? (float)$product['vendor_fee_percent']
                : $agreedRate;

            $cartKey = $variantId > 0 ? ($productId . '_' . $variantId) : (string)$productId;
            $cart[$cartKey] = [
                'cart_key'           => $cartKey,
                'product_id'         => $productId,
                'variant_id'         => $variantId > 0 ? $variantId : null,
                'variant_label'      => $variantLabel,
                'name'               => $product['name'],
                'sku'                => $effectiveSku,
                'uom'                => $product['uom'],
                'moq'                => (int)$product['moq'],
                'vendor_company_id'  => (int)$product['vendor_company_id'],
                'image_url'          => $effectiveImage,
                'regular_price'      => $effectiveRegularPrice,
                'qty'                => $qty,
                'unit_price'         => $unitPrice,
                'ppn_percent'        => $ppnRate,
                'ppn_amount'         => $ppnAmount,
                'subtotal'           => $subtotal,
                'vendor_fee_percent' => $effectiveFee,
            ];
            $addedCount++;
        }

        if ($addedCount === 0) {
            session()->setFlashdata('error', 'Tidak ada item yang dapat dipesan ulang karena produk sudah tidak aktif atau stok habis: ' . implode(', ', $skipped));
            return redirect()->to('/customer/orders');
        }

        session()->set('cart', $cart);
        $msg = $addedCount . ' item dari PO ' . ($order['po_number'] ?? $order['order_number']) . ' berhasil dimasukkan ke keranjang dengan harga katalog terbaru!';
        if (!empty($skipped)) {
            $msg .= ' (Dilewati: ' . implode(', ', $skipped) . ')';
        }
        session()->setFlashdata('toast', $msg);
        return redirect()->to('/cart');
    }

    /**
     * Ekspor Riwayat PO Corporate Buyer ke Excel (.xlsx)
     */
    public function exportOrdersExcel()
    {
        $buyerId = (int)$this->getBuyerCompanyId();
        $orderModel = new OrderModel();
        $orders = $orderModel->getDetailedOrders($buyerId, 'customer');

        $headers = [
            'No. PO', 'No. Order', 'Tanggal PO', 'Vendor', 'Metode Bayar',
            'Status Pesanan', 'Status Pembayaran', 'Jatuh Tempo',
            'DPP / Subtotal (Rp)', 'PPN (Rp)', 'Ongkir (Rp)', 'Total Tagihan (Rp)',
            'Cashback (Rp)', 'No. BAST', 'No. Invoice', 'No. e-Faktur', 'Resi Ekspedisi'
        ];
        $rows = [];
        foreach ($orders as $o) {
            $rows[] = [
                $o['po_number'] ?? $o['order_number'],
                $o['order_number'] ?? '-',
                !empty($o['created_at']) ? date('Y-m-d H:i', strtotime($o['created_at'])) : '-',
                get_company_masked_name((int)($o['vendor_company_id'] ?? 0), 'vendor'),
                strtoupper((string)($o['payment_method'] ?? '')),
                strtoupper((string)($o['order_status'] ?? '')),
                strtoupper((string)($o['payment_status'] ?? '')),
                $o['due_date'] ?? '-',
                (float)($o['subtotal'] ?? 0),
                (float)($o['ppn_amount'] ?? 0),
                (float)($o['shipping_amount'] ?? 0),
                (float)($o['total_amount'] ?? 0),
                (float)($o['cashback_amount'] ?? 0),
                $o['bast_number'] ?? '-',
                $o['invoice_number'] ?? '-',
                $o['tax_invoice_number'] ?? '-',
                !empty($o['tracking_number']) ? (($o['courier_name'] ?? 'Ekspedisi') . ' - ' . $o['tracking_number']) : '-',
            ];
        }

        $filename = 'Riwayat_PO_Buyer_' . date('Ymd_His') . '.xlsx';
        return \App\Libraries\ReportExcelHelper::download($this->response, $filename, [
            ['name' => 'Riwayat PO', 'headers' => $headers, 'rows' => $rows],
        ]);
    }
}
