<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductVariantModel extends Model
{
    protected $table = 'product_variants';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'product_id', 'color', 'material', 'variant_label', 'attributes_json', 'sku',
        'price_regular', 'stock', 'image_url', 'is_active',
        'created_at', 'updated_at',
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
            if (!$this->db->tableExists('product_variants')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `product_variants` (
                    `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `product_id` INT(11) UNSIGNED NOT NULL,
                    `color` VARCHAR(100) NULL DEFAULT NULL,
                    `material` VARCHAR(100) NULL DEFAULT NULL,
                    `variant_label` VARCHAR(255) NOT NULL,
                    `attributes_json` TEXT NULL DEFAULT NULL,
                    `sku` VARCHAR(100) NULL DEFAULT NULL,
                    `price_regular` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `stock` INT(11) NOT NULL DEFAULT 100,
                    `image_url` VARCHAR(255) NULL DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    INDEX `idx_pv_product_id` (`product_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            } else {
                if (!$this->db->fieldExists('attributes_json', 'product_variants')) {
                    $this->db->query("ALTER TABLE `product_variants` ADD COLUMN `attributes_json` TEXT NULL DEFAULT NULL AFTER `variant_label`");
                }
            }

            if ($this->db->tableExists('order_items')) {
                if (!$this->db->fieldExists('variant_id', 'order_items')) {
                    $this->db->query("ALTER TABLE `order_items` ADD COLUMN `variant_id` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `product_id`");
                }
                if (!$this->db->fieldExists('variant_label', 'order_items')) {
                    $this->db->query("ALTER TABLE `order_items` ADD COLUMN `variant_label` VARCHAR(255) NULL DEFAULT NULL AFTER `product_name`");
                }
            }
        } catch (\Throwable $e) {
            // Ignore if already migrated
        }
    }

    /**
     * Normalisasi array atribut dinamis [NamaAtribut => Nilai].
     */
    public static function normalizeAttributes(array $attrs): array
    {
        $clean = [];
        foreach ($attrs as $key => $val) {
            $k = trim((string)$key);
            $v = trim((string)$val);
            if ($k !== '' && $v !== '') {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }

    /**
     * Parse teks bebas menjadi atribut dinamis, misalnya:
     * "Warna: Putih; Bahan: Terry; Ukuran: L; Ketebalan: 5mm"
     * atau pemisah "|", atau nilai tunggal tanpa ":" ("Putih").
     */
    public static function parseAttributesString(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        // Jika valid JSON object
        if (str_starts_with($text, '{')) {
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                return self::normalizeAttributes($decoded);
            }
        }

        $attrs = [];
        $segments = preg_split('/[;|]+/', $text) ?: [];
        $unnamedIdx = 1;

        foreach ($segments as $seg) {
            $seg = trim($seg);
            if ($seg === '') {
                continue;
            }
            if (strpos($seg, ':') !== false) {
                [$k, $v] = explode(':', $seg, 2);
                $k = trim($k);
                $v = trim($v);
                if ($k !== '' && $v !== '') {
                    $attrs[$k] = $v;
                }
            } elseif (strpos($seg, '=') !== false) {
                [$k, $v] = explode('=', $seg, 2);
                $k = trim($k);
                $v = trim($v);
                if ($k !== '' && $v !== '') {
                    $attrs[$k] = $v;
                }
            } else {
                $labelKey = $unnamedIdx === 1 ? 'Varian' : ('Varian ' . $unnamedIdx);
                $attrs[$labelKey] = $seg;
                $unnamedIdx++;
            }
        }

        return $attrs;
    }

    /**
     * Ambil map atribut dari sebuah row product_variants (mendukung attributes_json & kolom legacy color/material).
     */
    public static function extractAttributes(array $variantRow): array
    {
        if (!empty($variantRow['attributes_json'])) {
            $decoded = json_decode((string)$variantRow['attributes_json'], true);
            if (is_array($decoded)) {
                $clean = self::normalizeAttributes($decoded);
                if (!empty($clean)) {
                    return $clean;
                }
            }
        }

        $attrs = [];
        $color = trim((string)($variantRow['color'] ?? ''));
        $material = trim((string)($variantRow['material'] ?? ''));
        if ($color !== '') {
            $attrs['Warna'] = $color;
        }
        if ($material !== '') {
            $attrs['Bahan'] = $material;
        }

        if (empty($attrs) && !empty($variantRow['variant_label'])) {
            $attrs['Varian'] = trim((string)$variantRow['variant_label']);
        }

        return $attrs;
    }

    /**
     * Format atribut menjadi label ringkas untuk badge/invoice, cth: "Putih • Terry • 5mm".
     */
    public static function buildVariantLabelFromAttributes(array $attrs, ?string $fallback = null): string
    {
        $clean = self::normalizeAttributes($attrs);
        if (!empty($clean)) {
            return implode(' • ', array_values($clean));
        }
        $fallback = trim((string)$fallback);
        return $fallback !== '' ? $fallback : 'Varian Standar';
    }

    public static function buildVariantLabel(?string $color, ?string $material, ?string $fallback = null): string
    {
        $attrs = [];
        if (trim((string)$color) !== '') {
            $attrs['Warna'] = trim((string)$color);
        }
        if (trim((string)$material) !== '') {
            $attrs['Bahan'] = trim((string)$material);
        }
        return self::buildVariantLabelFromAttributes($attrs, $fallback);
    }

    /**
     * Ekstrak nilai legacy color/material (jika ada di atribut) untuk backward compatibility.
     */
    public static function extractLegacyColorMaterial(array $attrs): array
    {
        $color = null;
        $material = null;
        foreach ($attrs as $k => $v) {
            $lk = mb_strtolower(trim((string)$k));
            if ($color === null && in_array($lk, ['warna', 'color', 'colour'], true)) {
                $color = $v;
            }
            if ($material === null && in_array($lk, ['bahan', 'material', 'bahan / material'], true)) {
                $material = $v;
            }
        }
        return ['color' => $color, 'material' => $material];
    }

    public function getByProduct(int $productId, bool $activeOnly = true): array
    {
        $builder = $this->where('product_id', $productId);
        if ($activeOnly) {
            $builder->where('is_active', 1);
        }

        $rows = $builder->orderBy('id', 'ASC')->findAll();
        foreach ($rows as &$row) {
            $row['attributes'] = self::extractAttributes($row);
        }
        unset($row);

        return $rows;
    }

    public function getVariantStatsByProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($ids)) {
            return [];
        }

        $stats = [];
        try {
            $rows = $this->select('product_id, COUNT(id) as variant_count, MIN(price_regular) as min_price, MAX(price_regular) as max_price')
                         ->whereIn('product_id', $ids)
                         ->where('is_active', 1)
                         ->groupBy('product_id')
                         ->findAll();

            foreach ($rows as $row) {
                $stats[(int)$row['product_id']] = [
                    'count'     => (int)$row['variant_count'],
                    'min_price' => (float)$row['min_price'],
                    'max_price' => (float)$row['max_price'],
                ];
            }
        } catch (\Throwable $e) {
            // Fallback empty
        }

        return $stats;
    }
}
