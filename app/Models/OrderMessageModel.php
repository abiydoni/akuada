<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderMessageModel extends Model
{
    protected $table = 'order_messages';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'order_id', 'product_id', 'conversation_key', 'subject', 'sender_user_id',
        'sender_company_id', 'receiver_company_id', 'sender_name',
        'sender_role', 'receiver_role', 'sender_company_name',
        'message', 'attachment_path', 'is_read', 'created_at'
    ];
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
        if (!function_exists('get_company_masked_name')) {
            helper('akuada');
        }
        $this->ensureSchemaExists();
    }

    public function ensureSchemaExists(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!$this->db->tableExists('order_messages')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `order_messages` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `order_id` INT NULL DEFAULT NULL,
                    `product_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `conversation_key` VARCHAR(100) NULL,
                    `subject` VARCHAR(255) NULL,
                    `sender_user_id` INT NULL DEFAULT NULL,
                    `sender_company_id` INT NULL DEFAULT NULL,
                    `receiver_company_id` INT NULL DEFAULT NULL,
                    `sender_name` VARCHAR(150) NOT NULL,
                    `sender_role` VARCHAR(30) NOT NULL,
                    `receiver_role` VARCHAR(30) NULL,
                    `sender_company_name` VARCHAR(150) NULL DEFAULT NULL,
                    `message` TEXT NOT NULL,
                    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
                    `is_read` TINYINT NOT NULL DEFAULT 0,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_order_id` (`order_id`),
                    INDEX `idx_conv_key` (`conversation_key`),
                    INDEX `idx_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            } elseif (!$this->db->fieldExists('product_id', 'order_messages')) {
                $this->db->query("ALTER TABLE `order_messages` ADD COLUMN `product_id` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `order_id`");
            }
            $this->normalizeLegacyOrderKeys();
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Gabungkan semua pesan lama berkunci `order_{id}` menjadi 1 ruang chat per pasangan Buyer <-> Vendor
     * (`direct_b{buyer_id}_v{vendor_id}`) sambil tetap mempertahankan `order_id` sebagai konteks PO.
     */
    public function normalizeLegacyOrderKeys(): void
    {
        try {
            $hasLegacy = $this->db->table('order_messages')
                ->like('conversation_key', 'order_', 'after')
                ->countAllResults();

            if ($hasLegacy > 0) {
                $this->db->query("
                    UPDATE `order_messages` m
                    INNER JOIN `orders` o
                        ON o.id = COALESCE(m.order_id, CAST(SUBSTRING(m.conversation_key, 7) AS UNSIGNED))
                    SET
                        m.conversation_key = CONCAT('direct_b', o.customer_company_id, '_v', o.vendor_company_id),
                        m.order_id = COALESCE(m.order_id, o.id)
                    WHERE m.conversation_key LIKE 'order_%'
                      AND o.customer_company_id IS NOT NULL
                      AND o.vendor_company_id IS NOT NULL
                ");
            }
        } catch (\Throwable $e) {
            // Ignore if orders table not ready yet
        }
    }

    /**
     * Ubah `order_{id}` atau orderId menjadi kunci tunggal pasangan Buyer <-> Vendor (`direct_b{B}_v{V}`)
     * sehingga 1 Buyer & 1 Vendor selalu hanya punya 1 kontak chat (seperti Tokopedia/Shopee).
     */
    public function resolveUnifiedKey(string $key, ?int $orderId = null): string
    {
        if (str_starts_with($key, 'direct_b')) {
            return $key;
        }

        $oid = $orderId;
        if (!$oid && str_starts_with($key, 'order_')) {
            $oid = (int)str_replace('order_', '', $key);
        }

        if ($oid && $oid > 0) {
            $ord = $this->db->table('orders')
                ->select('customer_company_id, vendor_company_id')
                ->where('id', $oid)
                ->get()->getRowArray();
            if ($ord && !empty($ord['customer_company_id']) && !empty($ord['vendor_company_id'])) {
                return 'direct_b' . (int)$ord['customer_company_id'] . '_v' . (int)$ord['vendor_company_id'];
            }
        }

        return $key;
    }

    /**
     * Get messages by conversation key
     */
    public function getMessagesByConversation(string $conversationKey): array
    {
        return $this->where('conversation_key', $conversationKey)
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
    }

    /**
     * Backward-compatible getMessagesByOrder (membaca ruang chat terpadu Buyer <-> Vendor)
     */
    public function getMessagesByOrder(int $orderId): array
    {
        $unifiedKey = $this->resolveUnifiedKey('order_' . $orderId, $orderId);
        return $this->groupStart()
                        ->where('conversation_key', $unifiedKey)
                        ->orWhere('order_id', $orderId)
                        ->orWhere('conversation_key', 'order_' . $orderId)
                    ->groupEnd()
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
    }

    /**
     * Insert a new message into a conversation (selalu disatukan ke direct_b{B}_v{V} untuk Buyer <-> Vendor)
     */
    public function addMessage(
        ?int $orderId,
        ?int $userId,
        string $senderName,
        string $senderRole,
        ?string $companyName,
        string $message,
        ?string $attachment = null,
        ?string $conversationKey = null,
        ?int $senderCompanyId = null,
        ?int $receiverCompanyId = null,
        ?string $receiverRole = null,
        ?string $subject = null,
        ?int $productId = null
    ): array {
        if (!empty($orderId) && (empty($conversationKey) || str_starts_with((string)$conversationKey, 'order_'))) {
            $conversationKey = $this->resolveUnifiedKey('order_' . $orderId, $orderId);
            if (!$senderCompanyId || !$receiverCompanyId) {
                $ord = $this->db->table('orders')->select('customer_company_id, vendor_company_id')->where('id', $orderId)->get()->getRowArray();
                if ($ord) {
                    if ($senderRole === 'customer') {
                        $senderCompanyId = $senderCompanyId ?: (int)$ord['customer_company_id'];
                        $receiverCompanyId = $receiverCompanyId ?: (int)$ord['vendor_company_id'];
                        $receiverRole = $receiverRole ?: 'vendor';
                    } elseif ($senderRole === 'vendor') {
                        $senderCompanyId = $senderCompanyId ?: (int)$ord['vendor_company_id'];
                        $receiverCompanyId = $receiverCompanyId ?: (int)$ord['customer_company_id'];
                        $receiverRole = $receiverRole ?: 'customer';
                    }
                }
            }
        } elseif (!empty($conversationKey) && str_starts_with($conversationKey, 'order_')) {
            $conversationKey = $this->resolveUnifiedKey($conversationKey, $orderId);
        } elseif (empty($conversationKey)) {
            if ($senderCompanyId && $receiverCompanyId && in_array($senderRole, ['customer', 'vendor'], true)) {
                $bId = ($senderRole === 'customer') ? $senderCompanyId : $receiverCompanyId;
                $vId = ($senderRole === 'vendor') ? $senderCompanyId : $receiverCompanyId;
                $conversationKey = 'direct_b' . $bId . '_v' . $vId;
            } else {
                $conversationKey = 'general_' . date('Ymd');
            }
        }

        $data = [
            'order_id'            => $orderId ?: null,
            'product_id'          => $productId ?: null,
            'conversation_key'    => $conversationKey,
            'subject'             => $subject,
            'sender_user_id'      => $userId,
            'sender_company_id'   => $senderCompanyId,
            'receiver_company_id' => $receiverCompanyId,
            'sender_name'         => $senderName,
            'sender_role'         => $senderRole,
            'receiver_role'       => $receiverRole,
            'sender_company_name' => $companyName,
            'message'             => $message,
            'attachment_path'     => $attachment,
            'is_read'             => 0,
            'created_at'          => date('Y-m-d H:i:s'),
        ];

        $this->insert($data);
        $data['id'] = $this->insertID();
        return $data;
    }

    /**
     * Backward-compatible sendMessage
     */
    public function sendMessage(int $orderId, ?int $userId, string $senderName, string $senderRole, string $message, ?string $companyName = null, ?string $attachment = null): array
    {
        return $this->addMessage($orderId, $userId, $senderName, $senderRole, $companyName, $message, $attachment, 'order_' . $orderId);
    }

    /**
     * Mark messages as read for a conversation key
     */
    public function markAsReadByConversation(string $conversationKey, string $currentRole, ?int $currentUserId = null): void
    {
        $builder = $this->where('conversation_key', $conversationKey)
                        ->where('sender_role !=', $currentRole)
                        ->where('is_read', 0);
        if ($currentUserId) {
            $builder->groupStart()
                ->where('sender_user_id IS NULL', null, false)
                ->orWhere('sender_user_id !=', $currentUserId)
            ->groupEnd();
        }
        $builder->set(['is_read' => 1])->update();
    }

    /**
     * Backward compatible markAsRead by orderId
     */
    public function markAsRead(int $orderId, string $currentRole): void
    {
        $this->markAsReadByConversation('order_' . $orderId, $currentRole);
    }

    /**
     * Parse direct_b{buyerId}_v{vendorId} or legacy direct_{c1}_{c2}
     */
    public static function parseDirectKey(string $key): ?array
    {
        if (preg_match('/^direct_b(\d+)_v(\d+)$/', $key, $m)) {
            return ['buyer_id' => (int)$m[1], 'vendor_id' => (int)$m[2]];
        }
        if (preg_match('/^direct_(\d+)_(\d+)$/', $key, $m)) {
            return ['c1' => (int)$m[1], 'c2' => (int)$m[2]];
        }
        return null;
    }

    /**
     * Mask sender display name according to viewer role (Two-Way Blind; Admin sees real names).
     */
    public static function maskSenderForViewer(array $msgRow, string $viewerRole): array
    {
        $senderRole = (string)($msgRow['sender_role'] ?? 'customer');
        $senderCompId = (int)($msgRow['sender_company_id'] ?? 0);

        if ($viewerRole === 'admin') {
            return [
                'sender_name'         => (string)($msgRow['sender_name'] ?? 'Pengguna'),
                'sender_company_name' => (string)($msgRow['sender_company_name'] ?? ''),
            ];
        }

        if ($senderRole === 'admin') {
            return [
                'sender_name'         => 'Official Support AkuAda',
                'sender_company_name' => 'Platform AkuAda',
            ];
        }

        if ($viewerRole === 'customer' && $senderRole === 'vendor') {
            $alias = get_company_masked_name($senderCompId, 'vendor');
            return [
                'sender_name'         => $alias,
                'sender_company_name' => $alias,
            ];
        }

        if ($viewerRole === 'vendor' && ($senderRole === 'customer' || $senderRole === 'buyer')) {
            $alias = get_company_masked_name($senderCompId, 'buyer');
            return [
                'sender_name'         => $alias,
                'sender_company_name' => $alias,
            ];
        }

        return [
            'sender_name'         => (string)($msgRow['sender_name'] ?? 'Anda'),
            'sender_company_name' => (string)($msgRow['sender_company_name'] ?? ''),
        ];
    }

    /**
     * Get all active and potential conversations for a user / role / company
     * Mendukung:
     * 1. order_{id}: Chat langsung Buyer <-> Vendor per PO (identitas tersamar 2 arah, Admin memantau)
     * 2. direct_b{buyer}_v{vendor}: Chat langsung Buyer <-> Vendor pra-pembelian (tanya produk)
     * 3. admin_comp_{id}: Saluran CS & bantuan resmi AkuAda
     * 4. guest_{hash}: Inquiry tamu web ke Admin
     */
    public function getConversationsList(string $role, ?int $companyId = null): array
    {
        $db = $this->db;
        $conversations = [];

        // 1. Fetch existing conversations from order_messages
        $msgRows = $db->table('order_messages')
            ->select('conversation_key, order_id, MAX(id) as last_msg_id, COUNT(id) as total_messages')
            ->groupBy('conversation_key')
            ->orderBy('last_msg_id', 'DESC')
            ->get()->getResultArray();

        $knownKeys = [];

        foreach ($msgRows as $row) {
            $rawKey = (string)($row['conversation_key'] ?? '');
            if ($rawKey === '') {
                continue;
            }

            // Hanya izinkan saluran Buyer <-> Vendor (direct_* atau order_* yang dinormalisasi)
            if (!str_starts_with($rawKey, 'direct_') && !str_starts_with($rawKey, 'order_')) {
                continue;
            }

            $key = $this->resolveUnifiedKey($rawKey, !empty($row['order_id']) ? (int)$row['order_id'] : null);
            if (isset($knownKeys[$key])) {
                continue;
            }

            $lastMsg = $this->find((int)$row['last_msg_id']);
            if (!$lastMsg) {
                continue;
            }

            $parsed = self::parseDirectKey($key);
            if (!$parsed || !isset($parsed['buyer_id'], $parsed['vendor_id'])) {
                continue;
            }

            $bId = (int)$parsed['buyer_id'];
            $vId = (int)$parsed['vendor_id'];

            $hasAccess = false;
            $counterpartyName = '';
            $counterpartyRole = '';
            $counterpartyBadge = '';
            $title = $lastMsg['subject'] ?: 'Diskusi Pembelian B2B';

            // Ambil daftar PO antara pasangan Buyer & Vendor ini (hanya untuk opsi "Sematkan PO" di isi chat)
            $pairOrders = $db->table('orders')
                ->select('id, order_number, po_number, order_status, total_amount, created_at')
                ->where('customer_company_id', $bId)
                ->where('vendor_company_id', $vId)
                ->orderBy('id', 'DESC')
                ->limit(15)
                ->get()->getResultArray();

            $ordersList = [];
            foreach ($pairOrders as $poRow) {
                $ordersList[] = [
                    'id'           => (int)$poRow['id'],
                    'po_number'    => $poRow['po_number'] ?: $poRow['order_number'],
                    'order_status' => $poRow['order_status'] ?? 'po_issued',
                    'total_amount' => (float)($poRow['total_amount'] ?? 0),
                ];
            }

            if ($role === 'customer' && $companyId && $bId === $companyId) {
                $hasAccess = true;
                $counterpartyName = get_company_masked_name($vId, 'vendor');
                $counterpartyRole = 'vendor';
                $counterpartyBadge = 'Mitra Supplier Terverifikasi';
                $title = 'Chat Langsung dengan Mitra Supplier';
            } elseif ($role === 'vendor' && $companyId && $vId === $companyId) {
                $hasAccess = true;
                $counterpartyName = get_company_masked_name($bId, 'buyer');
                $counterpartyRole = 'buyer';
                $counterpartyBadge = 'Corporate Buyer Terverifikasi';
                $title = 'Chat Langsung dengan Corporate Buyer';
            } elseif ($role === 'admin') {
                $hasAccess = true;
                $bComp = $db->table('companies')->select('company_name')->where('id', $bId)->get()->getRowArray();
                $vComp = $db->table('companies')->select('company_name')->where('id', $vId)->get()->getRowArray();
                $bReal = $bComp['company_name'] ?? ('Buyer #' . $bId);
                $vReal = $vComp['company_name'] ?? ('Vendor #' . $vId);
                $counterpartyName = $bReal . ' ↔ ' . $vReal;
                $counterpartyRole = 'direct_watch';
                $counterpartyBadge = 'Monitor Live Chat';
                $title = 'Monitoring Percakapan Buyer ↔ Vendor';
            }

            if ($hasAccess) {
                $unreadCount = $this->where('conversation_key', $key)
                    ->where('sender_role !=', $role)
                    ->where('is_read', 0)
                    ->countAllResults();

                $maskedLastSender = self::maskSenderForViewer($lastMsg, $role);

                $conversations[] = [
                    'key'                => $key,
                    'order_id'           => null,
                    'order_number'       => null,
                    'po_number'          => null,
                    'orders_list'        => $ordersList,
                    'title'              => $title,
                    'counterparty_name'  => $counterpartyName,
                    'counterparty_role'  => $counterpartyRole,
                    'counterparty_badge' => $counterpartyBadge,
                    'last_message'       => $lastMsg['message'],
                    'last_sender'        => $maskedLastSender['sender_name'],
                    'last_sender_role'   => $lastMsg['sender_role'],
                    'last_message_at'    => $lastMsg['created_at'],
                    'time_formatted'     => date('H:i', strtotime($lastMsg['created_at'])),
                    'date_formatted'     => date('d M Y', strtotime($lastMsg['created_at'])),
                    'unread_count'       => $unreadCount,
                ];
                $knownKeys[$key] = true;
            }
        }

        // 2. Tambahkan pasangan Buyer <-> Vendor yang sudah punya PO namun belum pernah chat (tetap 1 kontak per pasangan!)
        if (($role === 'customer' || $role === 'vendor') && $companyId) {
            $orderBuilder = $db->table('orders')->orderBy('id', 'DESC')->limit(30);
            if ($role === 'customer') {
                $orderBuilder->where('customer_company_id', $companyId);
            } else {
                $orderBuilder->where('vendor_company_id', $companyId);
            }
            $recentOrders = $orderBuilder->get()->getResultArray();
            foreach ($recentOrders as $ord) {
                $bId = (int)($ord['customer_company_id'] ?? 0);
                $vId = (int)($ord['vendor_company_id'] ?? 0);
                if ($bId <= 0 || $vId <= 0) {
                    continue;
                }
                $unifiedKey = 'direct_b' . $bId . '_v' . $vId;
                if (isset($knownKeys[$unifiedKey])) {
                    continue;
                }

                $pairOrders = $db->table('orders')
                    ->select('id, order_number, po_number, order_status, total_amount')
                    ->where('customer_company_id', $bId)
                    ->where('vendor_company_id', $vId)
                    ->orderBy('id', 'DESC')
                    ->limit(15)
                    ->get()->getResultArray();
                $ordersList = [];
                foreach ($pairOrders as $poRow) {
                    $ordersList[] = [
                        'id'           => (int)$poRow['id'],
                        'po_number'    => $poRow['po_number'] ?: $poRow['order_number'],
                        'order_status' => $poRow['order_status'] ?? 'po_issued',
                        'total_amount' => (float)($poRow['total_amount'] ?? 0),
                    ];
                }

                if ($role === 'customer') {
                    $cName = get_company_masked_name($vId, 'vendor');
                    $cRole = 'vendor';
                    $cBadge = 'Mitra Supplier Terverifikasi';
                    $cTitle = 'Chat Langsung dengan Mitra Supplier';
                } else {
                    $cName = get_company_masked_name($bId, 'buyer');
                    $cRole = 'buyer';
                    $cBadge = 'Corporate Buyer Terverifikasi';
                    $cTitle = 'Chat Langsung dengan Corporate Buyer';
                }

                $conversations[] = [
                    'key'                => $unifiedKey,
                    'order_id'           => null,
                    'order_number'       => null,
                    'po_number'          => null,
                    'orders_list'        => $ordersList,
                    'title'              => $cTitle,
                    'counterparty_name'  => $cName,
                    'counterparty_role'  => $cRole,
                    'counterparty_badge' => $cBadge,
                    'last_message'       => 'Mulai obrolan langsung terkait produk, spesifikasi, atau pesanan.',
                    'last_sender'        => 'Sistem',
                    'last_sender_role'   => 'admin',
                    'last_message_at'    => $ord['created_at'],
                    'time_formatted'     => 'Siap',
                    'date_formatted'     => !empty($ord['created_at']) ? date('d M Y', strtotime($ord['created_at'])) : date('d M Y'),
                    'unread_count'       => 0,
                ];
                $knownKeys[$unifiedKey] = true;
            }
        }

        // 3. Tidak ada lagi saluran chat langsung ke Admin/CS di Live Chat (komunikasi ke AkuAda khusus lewat Pusat Bantuan & Tiket Resolusi)
        return $conversations;
    }
}
