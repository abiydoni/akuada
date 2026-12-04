<?php

namespace App\Models;

use CodeIgniter\Model;

class ChatViolationLogModel extends Model
{
    protected $table = 'chat_violation_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'conversation_key', 'order_id', 'sender_user_id', 'sender_company_id',
        'sender_role', 'sender_name', 'sender_company_name',
        'original_message', 'violation_types', 'matched_terms',
        'action_taken', 'created_at',
    ];
    protected $useTimestamps = false;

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
            if (!$this->db->tableExists('chat_violation_logs')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `chat_violation_logs` (
                    `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `conversation_key` VARCHAR(120) NULL DEFAULT NULL,
                    `order_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `sender_user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `sender_company_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `sender_role` VARCHAR(30) NOT NULL,
                    `sender_name` VARCHAR(150) NULL DEFAULT NULL,
                    `sender_company_name` VARCHAR(150) NULL DEFAULT NULL,
                    `original_message` TEXT NOT NULL,
                    `violation_types` VARCHAR(255) NOT NULL,
                    `matched_terms` TEXT NULL DEFAULT NULL,
                    `action_taken` VARCHAR(30) NOT NULL DEFAULT 'blocked',
                    `created_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_cvl_company` (`sender_company_id`),
                    INDEX `idx_cvl_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            }

            if ($this->db->tableExists('companies') && !$this->db->fieldExists('public_alias', 'companies')) {
                $this->db->query("ALTER TABLE `companies` ADD COLUMN `public_alias` VARCHAR(120) NULL DEFAULT NULL AFTER `company_name`");
            }

            if ($this->db->tableExists('order_messages') && !$this->db->fieldExists('product_id', 'order_messages')) {
                $this->db->query("ALTER TABLE `order_messages` ADD COLUMN `product_id` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `order_id`");
            }
        } catch (\Throwable $e) {
            // Ignore if already exists
        }
    }

    public function logViolation(array $data): int
    {
        $payload = [
            'conversation_key'    => $data['conversation_key'] ?? null,
            'order_id'            => !empty($data['order_id']) ? (int)$data['order_id'] : null,
            'sender_user_id'      => !empty($data['sender_user_id']) ? (int)$data['sender_user_id'] : null,
            'sender_company_id'   => !empty($data['sender_company_id']) ? (int)$data['sender_company_id'] : null,
            'sender_role'         => (string)($data['sender_role'] ?? 'unknown'),
            'sender_name'         => $data['sender_name'] ?? null,
            'sender_company_name' => $data['sender_company_name'] ?? null,
            'original_message'    => (string)($data['original_message'] ?? ''),
            'violation_types'     => is_array($data['violation_types'] ?? null)
                ? implode(', ', $data['violation_types'])
                : (string)($data['violation_types'] ?? ''),
            'matched_terms'       => is_array($data['matched_terms'] ?? null)
                ? json_encode(array_values($data['matched_terms']), JSON_UNESCAPED_UNICODE)
                : ($data['matched_terms'] ?? null),
            'action_taken'        => (string)($data['action_taken'] ?? 'blocked'),
            'created_at'          => date('Y-m-d H:i:s'),
        ];

        $this->insert($payload);
        return (int)$this->insertID();
    }

    public function getRecentLogs(int $limit = 100): array
    {
        return $this->orderBy('id', 'DESC')->findAll($limit);
    }

    public function getViolationStats(): array
    {
        $total = $this->countAllResults(false);
        $today = $this->where('DATE(created_at)', date('Y-m-d'))->countAllResults();

        $topOffenders = $this->db->table($this->table)
            ->select('sender_company_id, sender_company_name, sender_role, COUNT(id) as violation_count, MAX(created_at) as last_at')
            ->where('sender_company_id IS NOT NULL', null, false)
            ->groupBy('sender_company_id, sender_company_name, sender_role')
            ->orderBy('violation_count', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return [
            'total'         => (int)$total,
            'today'         => (int)$today,
            'top_offenders' => $topOffenders,
        ];
    }
}
