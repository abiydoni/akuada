<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table = 'password_resets';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'email', 'token_hash', 'expires_at', 'used_at', 'ip_address', 'created_at'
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
            if (!$this->db->tableExists('password_resets')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `password_resets` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `email` VARCHAR(191) NOT NULL,
                    `token_hash` CHAR(64) NOT NULL,
                    `expires_at` DATETIME NOT NULL,
                    `used_at` DATETIME NULL DEFAULT NULL,
                    `ip_address` VARCHAR(64) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_token_hash` (`token_hash`),
                    KEY `idx_email` (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Buat token reset password aman (berlaku 60 menit) & nonaktifkan token lama untuk email yang sama.
     */
    public function createToken(string $email, string $ipAddress = ''): string
    {
        $email = strtolower(trim($email));
        $now = date('Y-m-d H:i:s');

        // Tandai token lama yang belum terpakai agar tidak bisa dipakai lagi
        $this->where('email', $email)
             ->where('used_at IS NULL', null, false)
             ->set(['used_at' => $now])
             ->update();

        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+60 minutes'));

        $this->insert([
            'email'      => $email,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'used_at'    => null,
            'ip_address' => substr($ipAddress, 0, 64),
            'created_at' => $now,
        ]);

        return $rawToken;
    }

    /**
     * Validasi raw token: harus ada, belum terpakai, dan belum kedaluwarsa.
     */
    public function verifyToken(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if (strlen($rawToken) < 32) {
            return null;
        }
        $tokenHash = hash('sha256', $rawToken);
        $row = $this->where('token_hash', $tokenHash)->first();
        if (!$row) {
            return null;
        }
        if (!empty($row['used_at'])) {
            return null;
        }
        if (strtotime((string)$row['expires_at']) < time()) {
            return null;
        }
        return $row;
    }

    public function markUsed(int $id): void
    {
        $this->update($id, ['used_at' => date('Y-m-d H:i:s')]);
    }
}
