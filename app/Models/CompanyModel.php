<?php

namespace App\Models;

use CodeIgniter\Model;

class CompanyModel extends Model
{
    protected $table = 'companies';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'type', 'company_name', 'public_alias', 'legal_type', 'npwp', 'nib', 'address',
        'city', 'province', 'business_field', 'phone', 'website', 'email', 'pic_name', 'pic_phone',
        'pic_email', 'bank_name', 'bank_account_number', 'bank_account_holder',
        'credit_limit_top', 'credit_used_top', 'cashback_balance', 'cashback_rate', 'commission_rate', 'is_verified',
        'top_approved', 'max_unpaid_notes', 'top_approved_at', 'top_approved_by',
        'top_kyb_checklist', 'top_verification_notes',
        'npwp_file', 'nib_file', 'deed_file', 'id_card_file', 'sppkp_file', 'survey_pks_file',
        'power_of_attorney_file', 'director_ktp_file', 'pic_selfie_file',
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
            if (!$this->db->tableExists('companies')) {
                return;
            }
            $alter = [];
            if (!$this->db->fieldExists('top_approved', 'companies')) {
                $alter[] = "ADD COLUMN `top_approved` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_verified`";
            }
            if (!$this->db->fieldExists('max_unpaid_notes', 'companies')) {
                $alter[] = "ADD COLUMN `max_unpaid_notes` INT(11) NOT NULL DEFAULT 0";
            }
            if (!$this->db->fieldExists('top_approved_at', 'companies')) {
                $alter[] = "ADD COLUMN `top_approved_at` DATETIME NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('top_approved_by', 'companies')) {
                $alter[] = "ADD COLUMN `top_approved_by` VARCHAR(150) NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('top_kyb_checklist', 'companies')) {
                $alter[] = "ADD COLUMN `top_kyb_checklist` TEXT NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('top_verification_notes', 'companies')) {
                $alter[] = "ADD COLUMN `top_verification_notes` TEXT NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('survey_pks_file', 'companies')) {
                $alter[] = "ADD COLUMN `survey_pks_file` VARCHAR(255) NULL DEFAULT NULL AFTER `sppkp_file`";
            }
            if (!$this->db->fieldExists('power_of_attorney_file', 'companies')) {
                $alter[] = "ADD COLUMN `power_of_attorney_file` VARCHAR(255) NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('director_ktp_file', 'companies')) {
                $alter[] = "ADD COLUMN `director_ktp_file` VARCHAR(255) NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('pic_selfie_file', 'companies')) {
                $alter[] = "ADD COLUMN `pic_selfie_file` VARCHAR(255) NULL DEFAULT NULL";
            }
            if (!$this->db->fieldExists('cashback_balance', 'companies')) {
                $alter[] = "ADD COLUMN `cashback_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00";
            }
            if (!$this->db->fieldExists('cashback_rate', 'companies')) {
                $alter[] = "ADD COLUMN `cashback_rate` DECIMAL(5,2) NULL DEFAULT NULL";
            }
            if (!empty($alter)) {
                $this->db->query("ALTER TABLE `companies` " . implode(', ', $alter));
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public function getVendors()
    {
        return $this->where('type', 'vendor')->orderBy('company_name', 'ASC')->findAll();
    }

    public function getBuyers()
    {
        return $this->where('type', 'buyer')->orderBy('company_name', 'ASC')->findAll();
    }
}
