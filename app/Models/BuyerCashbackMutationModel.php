<?php

namespace App\Models;

use CodeIgniter\Model;

class BuyerCashbackMutationModel extends Model
{
    protected $table = 'buyer_cashback_mutations';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'company_id', 'order_id', 'withdrawal_id', 'type',
        'amount', 'balance_after', 'description', 'created_at'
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
            if (!$this->db->tableExists('buyer_cashback_mutations')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `buyer_cashback_mutations` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) UNSIGNED NOT NULL,
                    `order_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `withdrawal_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                    `type` ENUM('credit','debit') NOT NULL,
                    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `balance_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `description` VARCHAR(255) NOT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_company_id` (`company_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Record a cashback mutation (credit or debit)
     */
    public function recordMutation(int $companyId, string $type, float $amount, float $balanceAfter, string $description, ?int $orderId = null, ?int $withdrawalId = null)
    {
        return $this->insert([
            'company_id'    => $companyId,
            'order_id'      => $orderId,
            'withdrawal_id' => $withdrawalId,
            'type'          => $type,
            'amount'        => $amount,
            'balance_after' => $balanceAfter,
            'description'   => $description,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get mutation logs for a company
     */
    public function getCompanyMutations(int $companyId, int $limit = 50)
    {
        return $this->where('company_id', $companyId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll($limit);
    }
}

