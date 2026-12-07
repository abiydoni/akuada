<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\OrderMessageModel;
use App\Models\ProductModel;
use App\Models\ChatViolationLogModel;
use App\Libraries\ChatSecurityFilter;

class ChatController extends BaseController
{
    /**
     * Smart routing for Live Chat based on active session role
     */
    public function index()
    {
        $role = session('user_role') ?: (session('role') ?: '');
        if ($role === 'admin') {
            return redirect()->to('/admin/chat');
        } elseif ($role === 'vendor') {
            return redirect()->to('/vendor/chat');
        } elseif ($role === 'customer') {
            return redirect()->to('/customer/chat');
        }

        return redirect()->to('/customer/chat');
    }

    /**
     * Buka / mulai percakapan langsung Buyer -> Vendor (Identitas Tersamar) dari halaman detail produk
     */
    public function startProductChat(int $productId)
    {
        $productModel = new ProductModel();
        $product = $productModel->find($productId);
        if (!$product) {
            session()->setFlashdata('error', 'Produk tidak ditemukan.');
            return redirect()->to('/products');
        }

        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $role = session('user_role') ?: (session('role') ?: '');
        $buyerCompId = (int)session('company_id');

        if (!$isLoggedIn || $role !== 'customer' || $buyerCompId <= 0) {
            session()->setFlashdata('error', 'Silakan masuk menggunakan akun Corporate Buyer terlebih dahulu untuk langsung chat dengan Mitra Supplier mengenai produk ini.');
            return redirect()->to('/auth/login');
        }

        $vendorCompId = (int)($product['vendor_company_id'] ?? 0);
        if ($vendorCompId <= 0) {
            session()->setFlashdata('error', 'Mitra supplier untuk produk ini belum tersedia.');
            return redirect()->back();
        }

        $convKey = 'direct_b' . $buyerCompId . '_v' . $vendorCompId;
        $messageModel = new OrderMessageModel();
        $existing = $messageModel->where('conversation_key', $convKey)->first();

        $productContextMsg = 'Halo, saya ingin menanyakan detail produk "' . $product['name'] . '" (SKU: ' . ($product['sku'] ?? '-') . '). Mohon informasi ketersediaan stok, varian, dan estimasi pengirimannya.';
        $subject = 'Tanya Produk: ' . $product['name'];

        if (!$existing) {
            $messageModel->addMessage(
                null,
                (int)session('user_id'),
                session('user_name') ?: 'PIC Procurement',
                'customer',
                session('company_name') ?: 'Corporate Buyer',
                $productContextMsg,
                null,
                $convKey,
                $buyerCompId,
                $vendorCompId,
                'vendor',
                $subject,
                $productId
            );
        }

        return redirect()->to('/customer/chat?key=' . urlencode($convKey) . '&product_id=' . $productId);
    }

    protected function getGuestKey(): string
    {
        $sessId = session_id();
        if (empty($sessId)) {
            session();
            $sessId = session_id();
        }
        return 'guest_' . substr(md5($sessId ?: 'guest_cookie'), 0, 16);
    }

    /**
     * Verify whether the logged-in user or guest can access this conversation
     */
    protected function checkConversationAccess(string $key, ?int &$extractedOrderId = null): bool
    {
        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $role = session('user_role') ?: (session('role') ?: 'guest');
        $companyId = (int)session('company_id');

        // Admin hanya memiliki akses monitoring (read-only) untuk chat Buyer <-> Vendor
        if ($role === 'admin') {
            if (str_starts_with($key, 'order_')) {
                $extractedOrderId = (int)str_replace('order_', '', $key);
                return true;
            }
            if (str_starts_with($key, 'direct_')) {
                return true;
            }
            return false;
        }

        if (!$isLoggedIn) {
            return false;
        }

        if (str_starts_with($key, 'order_')) {
            $orderId = (int)str_replace('order_', '', $key);
            $extractedOrderId = $orderId;
            $order = (new OrderModel())->find($orderId);
            if (!$order) {
                return false;
            }
            if ($role === 'customer' && (int)$order['customer_company_id'] === $companyId) {
                return true;
            }
            if ($role === 'vendor' && (int)$order['vendor_company_id'] === $companyId) {
                return true;
            }
            return false;
        }

        if (str_starts_with($key, 'direct_')) {
            $parsed = OrderMessageModel::parseDirectKey($key);
            if (!$parsed) {
                return false;
            }
            if (isset($parsed['buyer_id'], $parsed['vendor_id'])) {
                if ($role === 'customer' && $companyId === $parsed['buyer_id']) {
                    return true;
                }
                if ($role === 'vendor' && $companyId === $parsed['vendor_id']) {
                    return true;
                }
                return false;
            }
            if (isset($parsed['c1'], $parsed['c2'])) {
                return ($companyId === $parsed['c1'] || $companyId === $parsed['c2']);
            }
            return false;
        }

        // Saluran admin_comp_ & guest_ ditutup di Live Chat — komunikasi ke AkuAda melalui Pusat Bantuan & Tiket Resolusi
        return false;
    }

    /**
     * Get JSON list of conversations
     */
    public function getConversations()
    {
        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $role = session('user_role') ?: (session('role') ?: 'guest');
        $companyId = (int)session('company_id');
        $messageModel = new OrderMessageModel();

        if (!$isLoggedIn) {
            return $this->response->setJSON([
                'status'          => 'success',
                'is_logged_in'    => false,
                'help_center_url' => base_url('help-center'),
                'threads'         => [],
            ]);
        }

        $threads = $messageModel->getConversationsList($role, $companyId);

        return $this->response->setJSON([
            'status'       => 'success',
            'is_logged_in' => true,
            'role'         => $role,
            'company_name' => session('company_name'),
            'threads'      => $threads,
        ]);
    }

    /**
     * Get messages for a given conversation key or order_id
     */
    public function getMessages($identifier)
    {
        $key = is_numeric($identifier) ? ('order_' . $identifier) : (string)$identifier;
        $orderId = null;

        if (!$this->checkConversationAccess($key, $orderId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses pesan tidak diizinkan atau sesi telah berakhir.'
            ]);
        }

        $messageModel = new OrderMessageModel();
        $canonicalKey = $messageModel->resolveUnifiedKey($key, $orderId);
        $messages = $messageModel->getMessagesByConversation($canonicalKey);

        if (empty($messages) && $orderId) {
            $messages = $messageModel->getMessagesByOrder($orderId);
        }

        // Mark incoming messages as read (Admin hanya monitoring read-only, tidak menandai pesan buyer/vendor sebagai terbaca)
        $currentRole = session('user_role') ?: (session('role') ?: 'customer');
        $currentUserId = (int)session('user_id');
        if ($currentRole !== 'admin') {
            $messageModel->markAsReadByConversation($canonicalKey, $currentRole, $currentUserId);
        }

        // Preload PO numbers for messages that reference an order_id
        $orderIdsInChat = array_values(array_unique(array_filter(array_map(static fn($r) => !empty($r['order_id']) ? (int)$r['order_id'] : null, $messages))));
        $poMap = [];
        if (!empty($orderIdsInChat)) {
            $ordRows = \Config\Database::connect()->table('orders')
                ->select('id, po_number, order_number')
                ->whereIn('id', $orderIdsInChat)
                ->get()->getResultArray();
            foreach ($ordRows as $or) {
                $poMap[(int)$or['id']] = $or['po_number'] ?: $or['order_number'];
            }
        }

        $formatted = [];
        foreach ($messages as $m) {
            $isMe = false;
            if (session('is_logged_in') || !empty(session('user_id'))) {
                $isMe = ((int)$m['sender_user_id'] === $currentUserId && $m['sender_role'] === $currentRole);
            } else {
                $isMe = ($m['sender_role'] === 'guest' || $m['sender_role'] === 'customer');
            }

            $maskedSender = OrderMessageModel::maskSenderForViewer($m, $currentRole);
            $msgOrderId = !empty($m['order_id']) ? (int)$m['order_id'] : null;
            $safeHtmlMsg = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', nl2br(esc($m['message'])));
            $poBaseRole = in_array($currentRole, ['admin', 'vendor', 'customer'], true) ? $currentRole : 'customer';

            $formatted[] = [
                'id'                  => (int)$m['id'],
                'order_id'            => $msgOrderId,
                'po_number'           => $msgOrderId ? ($poMap[$msgOrderId] ?? null) : null,
                'po_url'              => $msgOrderId ? base_url($poBaseRole . '/orders/' . $msgOrderId) : null,
                'sender_user_id'      => (int)$m['sender_user_id'],
                'sender_name'         => $maskedSender['sender_name'],
                'sender_role'         => $m['sender_role'],
                'sender_company_name' => $maskedSender['sender_company_name'],
                'message'             => $safeHtmlMsg,
                'raw_message'         => $m['message'],
                'attachment_path'     => !empty($m['attachment_path']) ? base_url($m['attachment_path']) : null,
                'is_me'               => $isMe,
                'created_at'          => $m['created_at'],
                'time_formatted'      => date('H:i', strtotime($m['created_at'])),
                'date_formatted'      => date('d M Y', strtotime($m['created_at'])),
            ];
        }

        return $this->response->setJSON([
            'status'           => 'success',
            'conversation_key' => $canonicalKey,
            'order_id'         => $orderId,
            'current_user_id'  => $currentUserId,
            'current_role'     => $currentRole,
            'messages'         => $formatted,
        ]);
    }

    /**
     * Send a new message (with strict server-side Anti-Bypass & Identity Leak Protection)
     */
    public function sendMessage()
    {
        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $rawKey = trim((string)$this->request->getPost('conversation_key'));
        $rawOrderId = $this->request->getPost('order_id');
        $productId = $this->request->getPost('product_id') ? (int)$this->request->getPost('product_id') : null;
        $message = trim((string)$this->request->getPost('message'));

        if (!$isLoggedIn) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Silakan masuk terlebih dahulu untuk chat langsung dengan Penjual, atau buka Pusat Bantuan AkuAda.'
            ]);
        }

        $companyId = session('company_id') ? (int)session('company_id') : null;
        $userRole = session('user_role') ?: (session('role') ?: 'customer');
        $userId = session('user_id') ? (int)session('user_id') : null;
        $userName = session('user_name') ?: 'Pengguna';
        $companyName = session('company_name') ?: 'Perusahaan';
        $subject = $this->request->getPost('subject') ?: null;

        // Admin hanya bersifat monitoring (read-only) di Live Chat; komunikasi resmi dilakukan di Pusat Bantuan / Tiket Resolusi
        if ($userRole === 'admin') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Mode Monitoring: Admin AkuAda hanya memantau percakapan Buyer & Vendor di Live Chat. Gunakan menu Tiket Bantuan & Resolusi untuk komunikasi resmi dengan pengguna.'
            ]);
        }

        // Tentukan conversation_key yang valid (hanya order_* atau direct_*)
        if (!empty($rawKey)) {
            $key = $rawKey;
        } elseif (!empty($rawOrderId) && is_numeric($rawOrderId)) {
            $key = 'order_' . (int)$rawOrderId;
        } else {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Live Chat khusus untuk diskusi langsung Buyer & Penjual. Untuk menghubungi Tim AkuAda, silakan gunakan menu Pusat Bantuan & Tiket Resolusi.'
            ]);
        }

        if (str_starts_with($key, 'admin_comp_') || str_starts_with($key, 'guest_')) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Tidak dapat chat langsung ke AkuAda di Live Chat. Silakan ajukan pertanyaan atau laporan melalui Pusat Bantuan & Tiket Resolusi AkuAda.'
            ]);
        }

        $orderId = null;
        if (!$this->checkConversationAccess($key, $orderId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses pengiriman pesan tidak diizinkan.'
            ]);
        }

        // Normalisasi ke kunci tunggal direct_b{B}_v{V} agar 1 pasangan Buyer <-> Vendor selalu 1 kontak
        $messageModelForKey = new OrderMessageModel();
        $key = $messageModelForKey->resolveUnifiedKey($key, $orderId);

        // Jika user menyematkan PO tertentu di isi chat (tombol "Sematkan PO"), validasi kepemilikannya
        if (!$orderId && !empty($rawOrderId) && is_numeric($rawOrderId)) {
            $pinnedOrd = (new OrderModel())->find((int)$rawOrderId);
            if ($pinnedOrd) {
                $parsedPair = OrderMessageModel::parseDirectKey($key);
                if (
                    $parsedPair && isset($parsedPair['buyer_id'], $parsedPair['vendor_id']) &&
                    (int)$pinnedOrd['customer_company_id'] === (int)$parsedPair['buyer_id'] &&
                    (int)$pinnedOrd['vendor_company_id'] === (int)$parsedPair['vendor_id']
                ) {
                    $orderId = (int)$pinnedOrd['id'];
                }
            }
        }

        // Tentukan penerima otomatis berdasarkan conversation_key
        $receiverCompanyId = $this->request->getPost('receiver_company_id') ? (int)$this->request->getPost('receiver_company_id') : null;
        $receiverRole = $this->request->getPost('receiver_role') ?: null;

        if ($orderId) {
            $ord = (new OrderModel())->find($orderId);
            if ($ord) {
                if ($userRole === 'customer') {
                    $receiverRole = 'vendor';
                    $receiverCompanyId = (int)$ord['vendor_company_id'];
                } elseif ($userRole === 'vendor') {
                    $receiverRole = 'customer';
                    $receiverCompanyId = (int)$ord['customer_company_id'];
                }
                if (empty($subject)) {
                    $subject = 'Diskusi PO #' . ($ord['po_number'] ?: $ord['order_number']);
                }
            }
        }
        if (str_starts_with($key, 'direct_')) {
            $parsed = OrderMessageModel::parseDirectKey($key);
            if ($parsed && isset($parsed['buyer_id'], $parsed['vendor_id'])) {
                if ($userRole === 'customer') {
                    $receiverRole = 'vendor';
                    $receiverCompanyId = $parsed['vendor_id'];
                } elseif ($userRole === 'vendor') {
                    $receiverRole = 'customer';
                    $receiverCompanyId = $parsed['buyer_id'];
                }
            }
        }

        // === STRICT SERVER-SIDE ANTI-BYPASS & IDENTITY PROTECTION FILTER ===
        // Berlaku untuk semua chat langsung Buyer <-> Vendor (dan seluruh non-admin kecuali jika admin menonaktifkan)
        if ($message !== '' && $userRole !== 'admin') {
            $filterResult = ChatSecurityFilter::inspect($message, [
                'sender_role'         => $userRole,
                'sender_company_id'   => $companyId,
                'receiver_company_id' => $receiverCompanyId,
            ]);

            if (!$filterResult['allowed']) {
                try {
                    $violationModel = new ChatViolationLogModel();
                    $violationModel->logViolation([
                        'conversation_key'    => $key,
                        'order_id'            => $orderId,
                        'sender_user_id'      => $userId,
                        'sender_company_id'   => $companyId,
                        'sender_role'         => $userRole,
                        'sender_name'         => $userName,
                        'sender_company_name' => $companyName,
                        'original_message'    => $message,
                        'violation_types'     => $filterResult['violations'],
                        'matched_terms'       => $filterResult['matched'],
                        'action_taken'        => 'blocked',
                    ]);
                } catch (\Throwable $e) {
                    // Tetap blokir pesan meski log gagal ditulis
                }

                return $this->response->setStatusCode(422)->setJSON([
                    'status'          => 'blocked',
                    'message'         => $filterResult['reason'],
                    'violation_types' => $filterResult['violations'],
                ]);
            }
        }

        $attachmentPath = null;
        $file = $this->request->getFile('attachment');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $attachmentPath = save_validated_public_upload(
                $file,
                'designs',
                'chat_file',
                ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'rar', 'ai', 'cdr', 'psd'],
                [],
                10
            );
        }

        if (empty($message) && !empty($attachmentPath)) {
            $message = '📎 Mengirimkan lampiran file desain / spesifikasi.';
        }

        if (empty($message)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Pesan atau lampiran file tidak boleh kosong.'
            ]);
        }

        $messageModel = new OrderMessageModel();
        $newMessage = $messageModel->addMessage(
            $orderId,
            $userId,
            $userName,
            $userRole,
            $companyName,
            $message,
            $attachmentPath,
            $key,
            $companyId,
            $receiverCompanyId,
            $receiverRole,
            $subject,
            $productId
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => [
                'id'                  => (int)$newMessage['id'],
                'sender_user_id'      => $userId,
                'sender_name'         => $userName,
                'sender_role'         => $userRole,
                'sender_company_name' => $companyName,
                'message'             => nl2br(esc($message)),
                'attachment_path'     => $attachmentPath ? base_url($attachmentPath) : null,
                'is_me'               => true,
                'time_formatted'      => date('H:i'),
                'date_formatted'      => date('d M Y'),
                'created_at'          => $newMessage['created_at'],
            ]
        ]);
    }

    /**
     * Realtime Polling API for Live Notifications & Sound Alerts
     */
    public function realtimeCheck()
    {
        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $role = session('user_role') ?: (session('role') ?: 'guest');
        $companyId = (int)session('company_id');

        // Lepaskan lock file sesi segera & jangan kirim ulang Set-Cookie sesi dari endpoint polling
        // agar tidak pernah menimpa cookie sesi baru saat user baru login atau berpindah halaman.
        session()->close();
        $sessionCookieName = config('Session')->cookieName;
        $cookieStore = $this->response->getCookieStore();
        if ($cookieStore->has($sessionCookieName)) {
            $remaining = $cookieStore->remove($sessionCookieName);
            $cookieStore->clear();
            foreach ($remaining as $cookie) {
                $this->response->setCookie($cookie);
            }
        }

        $db = \Config\Database::connect();

        $unreadCount = 0;
        $latestMessage = null;
        $latestOrder = null;
        $totalOrders = 0;
        $cashbackBalance = null;
        $cashbackBalanceFormatted = null;

        if (!$isLoggedIn) {
            // Tamu tidak menggunakan Live Chat; komunikasi resmi lewat Pusat Bantuan
            $unreadCount = 0;
        } else {
            $messageModel = new OrderMessageModel();
            $threads = $messageModel->getConversationsList($role, $companyId);

            // Admin bersifat Monitoring (Read-Only), tidak memiliki unread chat langsung
            if ($role !== 'admin') {
                foreach ($threads as $t) {
                    $unreadCount += (int)($t['unread_count'] ?? 0);
                }

                if ($unreadCount > 0) {
                    $keys = array_column($threads, 'key');
                    if (!empty($keys)) {
                        $builder = $db->table('order_messages');
                        $builder->where('sender_role !=', $role)
                            ->where('is_read', 0)
                            ->whereIn('conversation_key', $keys);

                        $msgRow = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
                        if ($msgRow) {
                            $maskedSender = OrderMessageModel::maskSenderForViewer($msgRow, $role);
                            $latestMessage = [
                                'id'                  => (int)$msgRow['id'],
                                'sender_name'         => $maskedSender['sender_name'],
                                'sender_role'         => $msgRow['sender_role'],
                                'sender_company_name' => $maskedSender['sender_company_name'],
                                'message'             => $msgRow['message'],
                                'conversation_key'    => $msgRow['conversation_key'] ?? ('order_' . $msgRow['order_id']),
                                'order_id'            => $msgRow['order_id'],
                                'created_at'          => $msgRow['created_at'],
                                'time_formatted'      => date('H:i', strtotime($msgRow['created_at'])),
                            ];
                        }
                    }
                }
            }

            $orderBuilder = $db->table('orders o')
                ->select('o.*, cb.company_name as buyer_name, cv.company_name as vendor_name')
                ->join('companies cb', 'cb.id = o.customer_company_id', 'left')
                ->join('companies cv', 'cv.id = o.vendor_company_id', 'left');

            if ($role === 'vendor' && $companyId) {
                $orderBuilder->where('o.vendor_company_id', $companyId);
            } elseif ($role === 'customer' && $companyId) {
                $orderBuilder->where('o.customer_company_id', $companyId);
            }

            $totalOrders = (clone $orderBuilder)->countAllResults();
            $orderRow = $orderBuilder->orderBy('o.id', 'DESC')->get(1)->getRowArray();

            if ($orderRow) {
                $dispBuyer = ($role === 'vendor')
                    ? get_company_masked_name((int)$orderRow['customer_company_id'], 'buyer')
                    : ($orderRow['buyer_name'] ?? 'Buyer');
                $dispVendor = ($role === 'customer')
                    ? get_company_masked_name((int)$orderRow['vendor_company_id'], 'vendor')
                    : ($orderRow['vendor_name'] ?? 'Vendor');

                $latestOrder = [
                    'id'           => (int)$orderRow['id'],
                    'order_number' => $orderRow['order_number'],
                    'po_number'    => $orderRow['po_number'] ?? $orderRow['order_number'],
                    'buyer_name'   => $dispBuyer,
                    'vendor_name'  => $dispVendor,
                    'total_amount' => (float)$orderRow['total_amount'],
                    'order_status' => $orderRow['order_status'],
                    'created_at'   => $orderRow['created_at'],
                    'updated_at'   => $orderRow['updated_at'],
                ];
            }
            if ($role === 'customer' && $companyId > 0) {
                sync_buyer_pending_cashback($companyId);
                $buyerRow = $db->table('companies')
                    ->select('cashback_balance')
                    ->where('id', $companyId)
                    ->where('type', 'buyer')
                    ->get(1)
                    ->getRowArray();
                if ($buyerRow) {
                    $cashbackBalance = (float)($buyerRow['cashback_balance'] ?? 0);
                    $cashbackBalanceFormatted = format_rupiah($cashbackBalance);
                }
            }
        }

        return $this->response->setJSON([
            'status'                     => 'success',
            'is_logged_in'               => $isLoggedIn,
            'role'                       => $role,
            'unread_chat_count'          => $unreadCount,
            'latest_message'             => $latestMessage,
            'total_orders'               => $totalOrders,
            'latest_order'               => $latestOrder,
            'cashback_balance'           => $cashbackBalance,
            'cashback_balance_formatted' => $cashbackBalanceFormatted,
            'server_time'                => date('Y-m-d H:i:s'),
        ]);
    }
}
