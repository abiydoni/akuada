<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderReturnModel extends Model
{
    protected $table = 'order_returns';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'order_id', 'return_number', 'customer_company_id', 'vendor_company_id',
        'user_id', 'requester_name', 'reason_category', 'resolution_requested',
        'return_type', 'returned_items_json', 'returned_dpp', 'returned_tax', 'returned_total',
        'credit_note_number', 'credit_note_applied',
        'item_description', 'damage_description', 'evidence_photo',
        'status', 'vendor_response', 'vendor_responded_at', 'admin_notes',
        'replacement_tracking', 'created_at', 'updated_at'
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
            if (!$this->db->tableExists('order_returns')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `order_returns` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `order_id` INT NOT NULL,
                    `return_number` VARCHAR(50) NOT NULL,
                    `customer_company_id` INT NOT NULL,
                    `vendor_company_id` INT NOT NULL,
                    `user_id` INT NULL DEFAULT NULL,
                    `requester_name` VARCHAR(150) NOT NULL,
                    `reason_category` VARCHAR(50) NOT NULL,
                    `resolution_requested` VARCHAR(50) NOT NULL DEFAULT 'replacement',
                    `return_type` VARCHAR(20) NOT NULL DEFAULT 'partial',
                    `returned_items_json` LONGTEXT NULL DEFAULT NULL,
                    `returned_dpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `returned_tax` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `returned_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `credit_note_number` VARCHAR(60) NULL DEFAULT NULL,
                    `credit_note_applied` TINYINT(1) NOT NULL DEFAULT 0,
                    `item_description` TEXT NULL DEFAULT NULL,
                    `damage_description` TEXT NOT NULL,
                    `evidence_photo` VARCHAR(255) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
                    `vendor_response` TEXT NULL DEFAULT NULL,
                    `vendor_responded_at` DATETIME NULL DEFAULT NULL,
                    `admin_notes` TEXT NULL DEFAULT NULL,
                    `replacement_tracking` VARCHAR(150) NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_order_id` (`order_id`),
                    INDEX `idx_customer` (`customer_company_id`),
                    INDEX `idx_vendor` (`vendor_company_id`),
                    INDEX `idx_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            } else {
                // Auto-upgrade tabel lama agar mendukung Retur Sebagian (Partial Return) & Credit Note
                $newCols = [
                    'return_type'         => "ALTER TABLE `order_returns` ADD COLUMN `return_type` VARCHAR(20) NOT NULL DEFAULT 'partial' AFTER `resolution_requested`",
                    'returned_items_json' => "ALTER TABLE `order_returns` ADD COLUMN `returned_items_json` LONGTEXT NULL DEFAULT NULL AFTER `return_type`",
                    'returned_dpp'        => "ALTER TABLE `order_returns` ADD COLUMN `returned_dpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `returned_items_json`",
                    'returned_tax'        => "ALTER TABLE `order_returns` ADD COLUMN `returned_tax` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `returned_dpp`",
                    'returned_total'      => "ALTER TABLE `order_returns` ADD COLUMN `returned_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `returned_tax`",
                    'credit_note_number'  => "ALTER TABLE `order_returns` ADD COLUMN `credit_note_number` VARCHAR(60) NULL DEFAULT NULL AFTER `returned_total`",
                    'credit_note_applied' => "ALTER TABLE `order_returns` ADD COLUMN `credit_note_applied` TINYINT(1) NOT NULL DEFAULT 0 AFTER `credit_note_number`",
                ];
                foreach ($newCols as $col => $sql) {
                    if (!$this->db->fieldExists($col, 'order_returns')) {
                        $this->db->query($sql);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore if exists
        }
    }

    public function getDetailedReturns(?int $vendorCompanyId = null, ?string $statusFilter = null): array
    {
        $builder = $this->db->table('order_returns r')
            ->select('r.*, o.po_number, o.order_number, o.order_status, o.payment_status, o.total_amount as order_total, cb.company_name as buyer_name, cv.company_name as vendor_name')
            ->join('orders o', 'o.id = r.order_id', 'left')
            ->join('companies cb', 'cb.id = r.customer_company_id', 'left')
            ->join('companies cv', 'cv.id = r.vendor_company_id', 'left')
            ->orderBy('r.created_at', 'DESC');

        if ($vendorCompanyId !== null && $vendorCompanyId > 0) {
            $builder->where('r.vendor_company_id', $vendorCompanyId);
        }
        if (!empty($statusFilter) && $statusFilter !== 'all') {
            $builder->where('r.status', $statusFilter);
        }

        return $builder->get()->getResultArray();
    }

    public static function decodeReturnedItems(?array $return): array
    {
        if (empty($return['returned_items_json'])) {
            return [];
        }
        $decoded = json_decode((string)$return['returned_items_json'], true);
        return is_array($decoded) ? $decoded : [];
    }

    public function getReturnsByOrder(int $orderId): array
    {
        return $this->where('order_id', $orderId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    public function getLatestReturn(int $orderId): ?array
    {
        return $this->where('order_id', $orderId)
                    ->orderBy('id', 'DESC')
                    ->first();
    }

    public function generateReturnNumber(int $orderId): string
    {
        return 'RTR/' . date('Ym') . '/' . str_pad($orderId, 4, '0', STR_PAD_LEFT) . '-' . substr(strtoupper(uniqid()), -4);
    }
}

