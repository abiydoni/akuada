<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id', 'user_name', 'user_role', 'action',
        'entity_type', 'entity_id', 'description',
        'ip_address', 'user_agent', 'created_at'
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
            if (!$this->db->tableExists('audit_logs')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `audit_logs` (
                    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `user_name` VARCHAR(150) NOT NULL DEFAULT 'System',
                    `user_role` VARCHAR(30) NOT NULL DEFAULT 'system',
                    `action` VARCHAR(100) NOT NULL,
                    `entity_type` VARCHAR(50) NOT NULL DEFAULT 'system',
                    `entity_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `description` TEXT NULL DEFAULT NULL,
                    `ip_address` VARCHAR(64) NULL DEFAULT NULL,
                    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_action` (`action`),
                    KEY `idx_entity` (`entity_type`, `entity_id`),
                    KEY `idx_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public function record(string $action, string $entityType = 'system', ?int $entityId = null, string $description = ''): void
    {
        try {
            $request = service('request');
            $ip      = $request ? (string)$request->getIPAddress() : '';
            $ua      = $request ? (string)$request->getUserAgent()->getAgentString() : '';

            $this->insert([
                'user_id'     => session('user_id') ? (int)session('user_id') : null,
                'user_name'   => (string)(session('user_name') ?: 'Guest / System'),
                'user_role'   => (string)(session('user_role') ?: (session('role') ?: 'guest')),
                'action'      => substr(trim($action), 0, 100),
                'entity_type' => substr(trim($entityType), 0, 50),
                'entity_id'   => $entityId,
                'description' => $description,
                'ip_address'  => substr($ip, 0, 64),
                'user_agent'  => substr($ua, 0, 255),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Jangan blokir alur utama jika pencatatan audit gagal
        }
    }
}
