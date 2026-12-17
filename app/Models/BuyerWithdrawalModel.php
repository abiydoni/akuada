<?php

namespace App\Models;

use CodeIgniter\Model;

class BuyerWithdrawalModel extends Model
{
    protected $table = 'buyer_withdrawals';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'withdrawal_number', 'company_id', 'user_id', 'amount',
        'bank_name', 'bank_account_number', 'bank_account_holder',
        'status', 'buyer_notes', 'admin_notes', 'transfer_proof',
        'processed_by', 'processed_at'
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
            if (!$this->db->tableExists('buyer_withdrawals')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `buyer_withdrawals` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `withdrawal_number` VARCHAR(50) NOT NULL,
                    `company_id` INT(11) UNSIGNED NOT NULL,
                    `user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `bank_name` VARCHAR(100) NOT NULL,
                    `bank_account_number` VARCHAR(100) NOT NULL,
                    `bank_account_holder` VARCHAR(150) NOT NULL,
                    `status` ENUM('pending','completed','rejected') NOT NULL DEFAULT 'pending',
                    `buyer_notes` TEXT NULL DEFAULT NULL,
                    `admin_notes` TEXT NULL DEFAULT NULL,
                    `transfer_proof` VARCHAR(255) NULL DEFAULT NULL,
                    `processed_by` VARCHAR(100) NULL DEFAULT NULL,
                    `processed_at` DATETIME NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_withdrawal_number` (`withdrawal_number`),
                    KEY `idx_company_id` (`company_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Get list of withdrawals with company and user details
     */
    public function getWithdrawalsWithCompany(?int $companyId = null, ?string $status = null)
    {
        $builder = $this->select('buyer_withdrawals.*, companies.company_name, companies.legal_type, companies.cashback_balance, users.name as user_name, users.email as user_email')
                        ->join('companies', 'companies.id = buyer_withdrawals.company_id', 'left')
                        ->join('users', 'users.id = buyer_withdrawals.user_id', 'left');

        if ($companyId !== null) {
            $builder->where('buyer_withdrawals.company_id', $companyId);
        }

        if ($status !== null && in_array($status, ['pending', 'completed', 'rejected'])) {
            $builder->where('buyer_withdrawals.status', $status);
        }

        return $builder->orderBy('buyer_withdrawals.created_at', 'DESC')->findAll();
    }
}

