<?php

namespace App\Models;

use CodeIgniter\Model;

class SupportTicketModel extends Model
{
    protected $table = 'support_tickets';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'ticket_number', 'company_id', 'user_id', 'requester_role',
        'requester_name', 'requester_company', 'requester_email', 'requester_phone',
        'order_id', 'category', 'priority', 'subject', 'description',
        'attachment_path', 'status', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = true;

    public function __construct()
    {
        parent::__construct();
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
            if (!$this->db->tableExists('support_tickets')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `support_tickets` (
                    `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `ticket_number` VARCHAR(50) NOT NULL UNIQUE,
                    `company_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `requester_role` VARCHAR(30) NOT NULL,
                    `requester_name` VARCHAR(150) NOT NULL,
                    `requester_company` VARCHAR(150) NULL DEFAULT NULL,
                    `requester_email` VARCHAR(150) NULL DEFAULT NULL,
                    `requester_phone` VARCHAR(40) NULL DEFAULT NULL,
                    `order_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `category` VARCHAR(60) NOT NULL DEFAULT 'order_issue',
                    `priority` VARCHAR(20) NOT NULL DEFAULT 'normal',
                    `subject` VARCHAR(255) NOT NULL,
                    `description` TEXT NOT NULL,
                    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'open',
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_st_company` (`company_id`),
                    INDEX `idx_st_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            } else {
                if (!$this->db->fieldExists('requester_email', 'support_tickets')) {
                    $this->db->query("ALTER TABLE `support_tickets` ADD COLUMN `requester_email` VARCHAR(150) NULL DEFAULT NULL AFTER `requester_company`");
                }
                if (!$this->db->fieldExists('requester_phone', 'support_tickets')) {
                    $this->db->query("ALTER TABLE `support_tickets` ADD COLUMN `requester_phone` VARCHAR(40) NULL DEFAULT NULL AFTER `requester_email`");
                }
            }

            if (!$this->db->tableExists('support_ticket_replies')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `support_ticket_replies` (
                    `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `ticket_id` INT(11) UNSIGNED NOT NULL,
                    `sender_user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `sender_role` VARCHAR(30) NOT NULL,
                    `sender_name` VARCHAR(150) NOT NULL,
                    `message` TEXT NOT NULL,
                    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_str_ticket` (`ticket_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            } else {
                if (!$this->db->fieldExists('requester_email', 'support_tickets')) {
                    $this->db->query("ALTER TABLE `support_tickets` ADD COLUMN `requester_email` VARCHAR(150) NULL DEFAULT NULL AFTER `requester_company`");
                }
                if (!$this->db->fieldExists('requester_phone', 'support_tickets')) {
                    $this->db->query("ALTER TABLE `support_tickets` ADD COLUMN `requester_phone` VARCHAR(40) NULL DEFAULT NULL AFTER `requester_email`");
                }
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public static function getCategories(): array
    {
        return [
            'order_issue'          => 'Kendala Pesanan, Pengiriman & BAST',
            'dispute_return'       => 'Pusat Resolusi, Komplain & Retur Barang',
            'payment_top_tax'      => 'Pembayaran, Kredit Tempo (TOP) & e-Faktur Pajak',
            'settlement_payout'    => 'Pencairan Dana, Settlement & Cashback',
            'account_verification' => 'Verifikasi Legalitas Perusahaan & Akun',
            'feedback'             => 'Saran & Masukan Platform',
            'other'                => 'Pertanyaan & Bantuan Umum',
        ];
    }

    public static function getPublicCategories(): array
    {
        return [
            'feedback'             => 'Saran & Masukan Platform',
            'account_verification' => 'Pendaftaran Akun, Legalitas & Kendala Login',
            'payment_top_tax'      => 'Informasi Pembayaran, Kredit TOP & e-Faktur',
            'other'                => 'Pertanyaan & Bantuan Umum',
        ];
    }

    public static function getStatusMeta(string $status): array
    {
        $map = [
            'open'        => ['label' => 'Menunggu Respon', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'in_progress' => ['label' => 'Sedang Diproses', 'class' => 'bg-blue-100 text-blue-800 border-blue-200'],
            'resolved'    => ['label' => 'Terselesaikan', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'closed'      => ['label' => 'Ditutup', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
        ];
        return $map[$status] ?? $map['open'];
    }

    public function generateTicketNumber(): string
    {
        return 'TKT-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    public function getTicketsWithOrder(?int $companyId = null, ?string $role = null, ?string $statusFilter = null, ?string $search = null): array
    {
        $builder = $this->db->table($this->table . ' t')
            ->select('t.*, o.order_number, o.po_number, (SELECT COUNT(*) FROM support_ticket_replies r WHERE r.ticket_id = t.id) as reply_count')
            ->join('orders o', 'o.id = t.order_id', 'left');

        if ($role !== 'admin' && $companyId) {
            $builder->where('t.company_id', $companyId);
            if ($role) {
                $builder->where('t.requester_role', $role);
            }
        }

        if ($statusFilter && $statusFilter !== 'all') {
            $builder->where('t.status', $statusFilter);
        }

        if ($search !== null && trim($search) !== '') {
            $kw = trim($search);
            $builder->groupStart()
                ->like('t.ticket_number', $kw)
                ->orLike('t.subject', $kw)
                ->orLike('t.requester_name', $kw)
                ->orLike('t.requester_company', $kw)
                ->orLike('t.requester_email', $kw)
                ->orLike('o.po_number', $kw)
                ->orLike('o.order_number', $kw)
                ->groupEnd();
        }

        return $builder->orderBy('t.updated_at', 'DESC')->get()->getResultArray();
    }

    public function getTicketByNumberAndEmail(string $ticketNumber, string $email): ?array
    {
        $ticketNumber = strtoupper(trim(ltrim($ticketNumber, '#')));
        $email = strtolower(trim($email));
        if ($ticketNumber === '' || $email === '') {
            return null;
        }

        $row = $this->db->table($this->table . ' t')
            ->select('t.*, o.order_number, o.po_number')
            ->join('orders o', 'o.id = t.order_id', 'left')
            ->where('UPPER(t.ticket_number)', $ticketNumber)
            ->where('LOWER(t.requester_email)', $email)
            ->get()->getRowArray();

        if (!$row) {
            return null;
        }

        $row['replies'] = $this->db->table('support_ticket_replies')
            ->where('ticket_id', (int)$row['id'])
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return $row;
    }

    public function getTicketDetail(int $ticketId): ?array
    {
        $ticket = $this->db->table($this->table . ' t')
            ->select('t.*, o.order_number, o.po_number, o.order_status, o.total_amount')
            ->join('orders o', 'o.id = t.order_id', 'left')
            ->where('t.id', $ticketId)
            ->get()->getRowArray();

        if (!$ticket) {
            return null;
        }

        $ticket['replies'] = $this->db->table('support_ticket_replies')
            ->where('ticket_id', $ticketId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return $ticket;
    }

    public function addReply(int $ticketId, ?int $userId, string $role, string $senderName, string $message, ?string $attachmentPath = null): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('support_ticket_replies')->insert([
            'ticket_id'       => $ticketId,
            'sender_user_id'  => $userId,
            'sender_role'     => $role,
            'sender_name'     => $senderName,
            'message'         => $message,
            'attachment_path' => $attachmentPath,
            'created_at'      => $now,
        ]);

        // Update timestamp & otomatis ubah status dari open ke in_progress jika Admin membalas
        $ticket = $this->find($ticketId);
        $upd = ['updated_at' => $now];
        if ($ticket) {
            if ($role === 'admin' && ($ticket['status'] ?? 'open') === 'open') {
                $upd['status'] = 'in_progress';
            } elseif ($role !== 'admin' && ($ticket['status'] ?? '') === 'resolved') {
                $upd['status'] = 'in_progress';
            }
        }
        $this->update($ticketId, $upd);
    }
}
