<?php

if (!function_exists('generate_unique_number')) {
    /**
     * Generate nomor dokumen unik berbasis database sequence + microsecond.
     * Menghindari duplikat nomor order/invoice dibanding rand().
     *
     * @param string $prefix Prefix dokumen: ORD, INV, VINV, BAST
     * @param string $table  Tabel database untuk hitung sequence bulan ini
     * @return string Contoh: ORD-202611-00001842
     */
    function generate_unique_number(string $prefix, string $table = 'orders'): string
    {
        $db = \Config\Database::connect();
        $yearMonth = date('Ym');
        $count = (int)$db->table($table)
            ->where("DATE_FORMAT(created_at, '%Y%m')", $yearMonth)
            ->countAllResults() + 1;
        // 3 digit microsecond suffix untuk anti-collision di concurrent request
        $micro = str_pad((string)((int)(microtime(true) * 1000) % 1000), 3, '0', STR_PAD_LEFT);
        return $prefix . '-' . $yearMonth . '-' . sprintf('%04d', $count) . $micro;
    }
}

if (!function_exists('format_rupiah')) {
    /**
     * Format number to Indonesian Rupiah currency
     */
    function format_rupiah($amount, bool $withPrefix = true): string
    {
        $formatted = number_format((float)$amount, 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('get_system_setting')) {
    /**
     * Get system setting value from database or config fallback
     */
    function get_system_setting(string $key, $default = null, bool $forceReload = false)
    {
        static $cachedSettings = null;
        if ($cachedSettings === null || $forceReload) {
            $db = \Config\Database::connect();
            $rows = $db->table('system_settings')->get()->getResultArray();
            $cachedSettings = [];
            foreach ($rows as $r) {
                $cachedSettings[$r['setting_key']] = $r['setting_value'];
            }
        }

        return $cachedSettings[$key] ?? $default;
    }
}

if (!function_exists('get_ppn_rate')) {
    /**
     * Get active PPN tax rate (%) from system settings
     */
    function get_ppn_rate(): float
    {
        $setting = get_system_setting('ppn_rate');
        if ($setting !== null && is_numeric($setting)) {
            return (float)$setting;
        }
        $config = config('AkuAda');
        return (float)($config->ppnRate ?? 11.0);
    }
}

if (!function_exists('get_pph_22_rate')) {
    /**
     * Get active PPh 22 tax rate (%) from system settings
     */
    function get_pph_22_rate(): float
    {
        $setting = get_system_setting('pph_22_rate');
        if ($setting !== null && is_numeric($setting)) {
            return (float)$setting;
        }
        $config = config('AkuAda');
        return (float)($config->pph22Rate ?? 1.5);
    }
}

if (!function_exists('format_tax_rate')) {
    /**
     * Format tax percentage cleanly (e.g. 11 -> "11%", 11.5 -> "11.5%")
     */
    function format_tax_rate($rate = null): string
    {
        $val = ($rate !== null && is_numeric($rate)) ? (float)$rate : get_ppn_rate();
        $formatted = rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
        return ($formatted === '' ? '0' : $formatted) . '%';
    }
}

if (!function_exists('badge_order_status')) {
    /**
     * Generate HTML badge for B2B order status (5-stage simplified pipeline + legacy compatibility)
     */
    function badge_order_status(string $status): string
    {
        $badges = [
            'po_issued'           => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'label' => 'PO Diterbitkan', 'icon' => 'receipt_long'],
            'pending_po_approval' => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'label' => 'PO Diterbitkan', 'icon' => 'receipt_long'],
            'po_approved'         => ['bg' => 'bg-purple-100 text-purple-900 border-purple-300', 'label' => 'Diproses & Disiapkan', 'icon' => 'inventory_2'],
            'in_production'       => ['bg' => 'bg-purple-100 text-purple-900 border-purple-300', 'label' => 'Diproses & Disiapkan', 'icon' => 'inventory_2'],
            'processing'          => ['bg' => 'bg-purple-100 text-purple-900 border-purple-300', 'label' => 'Diproses & Disiapkan', 'icon' => 'inventory_2'],
            'quality_control'     => ['bg' => 'bg-purple-100 text-purple-900 border-purple-300', 'label' => 'Diproses & Disiapkan', 'icon' => 'inventory_2'],
            'packaging'           => ['bg' => 'bg-purple-100 text-purple-900 border-purple-300', 'label' => 'Diproses & Disiapkan', 'icon' => 'inventory_2'],
            'shipped'             => ['bg' => 'bg-sky-100 text-sky-900 border-sky-300', 'label' => 'Dalam Pengiriman', 'icon' => 'local_shipping'],
            'delivered'           => ['bg' => 'bg-violet-100 text-violet-900 border-violet-300', 'label' => 'Tiba di Tujuan', 'icon' => 'where_to_vote'],
            'bast_signed'         => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'label' => 'Selesai (BAST Sah)', 'icon' => 'check_circle'],
            'completed'           => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'label' => 'Selesai (BAST Sah)', 'icon' => 'check_circle'],
            'return_requested'    => ['bg' => 'bg-orange-100 text-orange-900 border-orange-300', 'label' => 'Klaim Retur Diajukan', 'icon' => 'assignment_return'],
            'return_approved'     => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'label' => 'Retur Disetujui', 'icon' => 'published_with_changes'],
            'replacement_shipped' => ['bg' => 'bg-sky-100 text-sky-900 border-sky-300', 'label' => 'Pengganti Dikirim', 'icon' => 'local_shipping'],
            'return_completed'    => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'label' => 'Retur Selesai', 'icon' => 'task_alt'],
            'return_rejected'     => ['bg' => 'bg-rose-100 text-rose-900 border-rose-300', 'label' => 'Retur Ditolak', 'icon' => 'cancel'],
            'cancelled'           => ['bg' => 'bg-rose-100 text-rose-900 border-rose-300', 'label' => 'Dibatalkan', 'icon' => 'cancel'],
        ];

        $b = $badges[$status] ?? ['bg' => 'bg-slate-100 text-slate-800 border-slate-200', 'label' => ucfirst($status), 'icon' => 'info'];
        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full border ' . $b['bg'] . '"><span class="material-symbols-outlined text-[14px] leading-none">' . $b['icon'] . '</span>' . $b['label'] . '</span>';
    }
}

if (!function_exists('render_order_progress_stepper')) {
    /**
     * Render responsive 5-Stage B2B Order Progress Stepper / Timeline
     */
    function render_order_progress_stepper(string $currentStatus): string
    {
        $steps = [
            'po_issued'     => ['title' => 'PO Diterbitkan', 'sub' => 'Pesanan Masuk', 'icon' => 'receipt_long', 'rank' => 1],
            'in_production' => ['title' => 'Diproses & Disiapkan', 'sub' => 'Produksi & Kemas', 'icon' => 'inventory_2', 'rank' => 2],
            'shipped'       => ['title' => 'Dalam Pengiriman', 'sub' => 'Surat Jalan / Resi', 'icon' => 'local_shipping', 'rank' => 3],
            'delivered'     => ['title' => 'Tiba di Tujuan', 'sub' => 'Bukti Serah Terima', 'icon' => 'where_to_vote', 'rank' => 4],
            'completed'     => ['title' => 'Selesai (BAST Sah)', 'sub' => 'Konfirmasi Buyer', 'icon' => 'check_circle', 'rank' => 5],
        ];

        // Map legacy statuses seamlessly into the 5-stage pipeline
        $statusAliases = [
            'pending_po_approval' => 'po_issued',
            'po_approved'         => 'in_production',
            'processing'          => 'in_production',
            'quality_control'     => 'in_production',
            'packaging'           => 'in_production',
            'bast_signed'         => 'completed',
            'return_requested'    => 'delivered',
            'return_approved'     => 'delivered',
            'replacement_shipped' => 'shipped',
            'return_completed'    => 'completed',
            'return_rejected'     => 'delivered',
        ];
        $normStatus = $statusAliases[$currentStatus] ?? $currentStatus;
        $currentRank = $steps[$normStatus]['rank'] ?? 1;

        if ($currentStatus === 'cancelled') {
            return '<div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-xs font-bold flex items-center gap-2"><span class="material-symbols-outlined text-rose-600">cancel</span> Pesanan PO Dibatalkan.</div>';
        }

        $html = '<div class="w-full py-2">';
        $html .= '<div class="grid grid-cols-2 sm:grid-cols-5 gap-3 relative">';

        foreach ($steps as $key => $s) {
            $isPast = $s['rank'] < $currentRank;
            $isCurrent = $s['rank'] === $currentRank;

            if ($isPast) {
                $circleBg = 'bg-emerald-600 text-white shadow-sm ring-4 ring-emerald-50';
                $textColor = 'text-slate-800 font-bold';
                $subColor = 'text-emerald-700 font-medium';
                $icon = 'check_circle';
            } elseif ($isCurrent) {
                $circleBg = 'bg-gradient-to-tr from-purple-700 via-blue-600 to-pink-500 text-white shadow-lg shadow-purple-500/30 ring-4 ring-purple-100 animate-pulse';
                $textColor = 'text-purple-950 font-black';
                $subColor = 'text-purple-700 font-bold';
                $icon = $s['icon'];
            } else {
                $circleBg = 'bg-slate-100 text-slate-400 border border-slate-200';
                $textColor = 'text-slate-400 font-semibold';
                $subColor = 'text-slate-400';
                $icon = $s['icon'];
            }

            $html .= '<div class="flex flex-col items-center text-center p-2 rounded-xl transition ' . ($isCurrent ? 'bg-purple-50/60 border border-purple-200' : '') . '">';
            $html .= '  <div class="w-10 h-10 rounded-full flex items-center justify-center text-lg ' . $circleBg . ' mb-2">';
            $html .= '      <span class="material-symbols-outlined text-[20px]">' . $icon . '</span>';
            $html .= '  </div>';
            $html .= '  <span class="text-xs leading-tight ' . $textColor . '">' . $s['title'] . '</span>';
            $html .= '  <span class="text-[10px] mt-0.5 ' . $subColor . '">' . $s['sub'] . '</span>';
            if ($isCurrent) {
                $html .= '  <span class="mt-1 px-1.5 py-0.5 rounded bg-pink-500 text-white text-[9px] font-bold uppercase tracking-wider">Proses Ini</span>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }
}

if (!function_exists('get_allowed_top_terms')) {
    /**
     * Return array of allowed TOP day integers from system settings (e.g. [14, 30, 60, 90])
     */
    function get_allowed_top_terms(): array
    {
        $raw = (string)get_system_setting('allowed_top_terms', '14,30,60,90');
        $parts = array_filter(array_map('intval', explode(',', $raw)), fn($v) => $v > 0);
        if (empty($parts)) {
            return [14, 30, 60, 90];
        }
        sort($parts);
        return array_values(array_unique($parts));
    }
}

if (!function_exists('get_max_top_days')) {
    function get_max_top_days(): int
    {
        $terms = get_allowed_top_terms();
        return !empty($terms) ? max($terms) : 90;
    }
}

if (!function_exists('get_min_top_days')) {
    function get_min_top_days(): int
    {
        $terms = get_allowed_top_terms();
        return !empty($terms) ? min($terms) : 14;
    }
}

if (!function_exists('get_navbar_categories')) {
    /**
     * Get categories dynamically from database for navbar popover & footer links
     */
    function get_navbar_categories(): array
    {
        static $cats = null;
        if ($cats === null) {
            try {
                $db = \Config\Database::connect();
                $cats = $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray();
            } catch (\Throwable $e) {
                $cats = [];
            }
        }
        return $cats;
    }
}

if (!function_exists('get_active_buyer_credit_info')) {
    /**
     * Get live credit limit, used credit, and company name from DB for customer layout sidebar
     */
    function get_active_buyer_credit_info(): array
    {
        $defaultLimit = (float)get_system_setting('default_credit_limit', 100000000);
        try {
            $companyId = session('company_id');
            $companyModel = new \App\Models\CompanyModel();
            $comp = null;
            if ($companyId) {
                $candidate = $companyModel->find($companyId);
                if ($candidate && ($candidate['type'] ?? '') === 'buyer') {
                    $comp = $candidate;
                }
            }
            if (!$comp) {
                $comp = $companyModel->where('type', 'buyer')->orderBy('id', 'ASC')->first();
            }
            if ($comp) {
                // Pastikan semua pesanan berstatus paid milik buyer ini sudah dikreditkan cashback-nya sebelum menampilkan saldo
                if (function_exists('sync_buyer_pending_cashback') && sync_buyer_pending_cashback((int)$comp['id']) > 0) {
                    $comp = $companyModel->find((int)$comp['id']) ?: $comp;
                }
                return [
                    'id'               => (int)$comp['id'],
                    'type'             => 'buyer',
                    'company_name'     => $comp['company_name'],
                    'address'          => $comp['address'] ?? '',
                    'city'             => $comp['city'] ?? '',
                    'province'         => $comp['province'] ?? '',
                    'credit_limit_top' => (float)($comp['credit_limit_top'] ?? 0),
                    'credit_used_top'  => (float)($comp['credit_used_top'] ?? 0),
                    'cashback_balance' => (float)($comp['cashback_balance'] ?? 0),
                    'is_verified'      => (int)($comp['is_verified'] ?? 0),
                    'top_approved'     => (int)($comp['top_approved'] ?? 0),
                    'max_unpaid_notes' => (int)($comp['max_unpaid_notes'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return [
            'id'               => 0,
            'type'             => 'buyer',
            'company_name'     => session('company_name') ?? 'Perusahaan Pembeli',
            'address'          => '',
            'city'             => '',
            'province'         => '',
            'credit_limit_top' => (float)(session('credit_limit_top') ?? $defaultLimit),
            'credit_used_top'  => (float)(session('credit_used_top') ?? 0),
            'cashback_balance' => 0.0,
            'is_verified'      => 0,
            'top_approved'     => 0,
            'max_unpaid_notes' => 0,
        ];
    }
}

if (!function_exists('sync_buyer_pending_cashback')) {
    /**
     * Pastikan setiap pesanan buyer yang sudah berstatus `paid` namun belum `is_cashback_awarded = 1`
     * langsung dikreditkan ke `cashback_balance` perusahaan tanpa menunggu buyer membuka detail PO.
     */
    function sync_buyer_pending_cashback(int $buyerCompanyId): int
    {
        static $syncedInRequest = [];
        if ($buyerCompanyId <= 0 || isset($syncedInRequest[$buyerCompanyId])) {
            return 0;
        }
        $syncedInRequest[$buyerCompanyId] = true;

        try {
            $db = \Config\Database::connect();
            $pendingOrders = $db->table('orders')
                ->select('id')
                ->where('customer_company_id', $buyerCompanyId)
                ->where('payment_status', 'paid')
                ->where('order_status !=', 'cancelled')
                ->groupStart()
                    ->where('is_cashback_awarded', 0)
                    ->orWhere('is_cashback_awarded IS NULL', null, false)
                ->groupEnd()
                ->get()->getResultArray();

            $awardedCount = 0;
            foreach ($pendingOrders as $po) {
                $cb = process_buyer_order_cashback((int)$po['id']);
                if ($cb !== null) {
                    $awardedCount++;
                }
            }
            return $awardedCount;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('get_buyer_cashback_rate')) {
    /**
     * Ambil persentase cashback saldo pembeli (bisa berbeda-beda per-buyer, fallback ke setting admin)
     */
    function get_buyer_cashback_rate(?int $buyerCompanyId = null): float
    {
        if ($buyerCompanyId) {
            $companyModel = new \App\Models\CompanyModel();
            $company = $companyModel->find($buyerCompanyId);
            if ($company && isset($company['cashback_rate']) && $company['cashback_rate'] !== null && $company['cashback_rate'] !== '') {
                return (float)$company['cashback_rate'];
            }
        }
        return (float)get_system_setting('buyer_cashback_percent', 1.0);
    }
}

if (!function_exists('get_max_unpaid_notes_limit')) {
    /**
     * Ambil batas maksimal nota belum terbayarkan dalam sebulan dari setting admin (normalnya 3 nota)
     */
    function get_max_unpaid_notes_limit(): int
    {
        return max(1, (int)get_system_setting('max_unpaid_notes_limit', 3));
    }
}

if (!function_exists('get_buyer_unpaid_notes_count')) {
    /**
     * Hitung jumlah nota/PO kredit TOP yang belum terbayarkan oleh buyer (tidak termasuk pesanan dibatalkan)
     */
    function get_buyer_unpaid_notes_count(int $buyerCompanyId, bool $currentMonthOnly = false): int
    {
        try {
            $orderModel = new \App\Models\OrderModel();
            $builder = $orderModel->where('customer_company_id', $buyerCompanyId)
                                  ->where('payment_status !=', 'paid')
                                  ->where('order_status !=', 'cancelled')
                                  ->groupStart()
                                      ->like('payment_method', 'top_', 'after')
                                      ->orWhere('payment_method', 'corporate_po')
                                  ->groupEnd();
            if ($currentMonthOnly) {
                $builder->where('YEAR(created_at)', date('Y'))
                        ->where('MONTH(created_at)', date('m'));
            }
            return $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('get_buyer_overdue_notes_count')) {
    /**
     * Hitung jumlah tagihan TOP buyer yang sudah melewati tanggal jatuh tempo (overdue).
     */
    function get_buyer_overdue_notes_count(int $buyerCompanyId): int
    {
        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d');
            return $db->table('orders')
                ->where('customer_company_id', $buyerCompanyId)
                ->where('payment_status !=', 'paid')
                ->where('order_status !=', 'cancelled')
                ->groupStart()
                    ->like('payment_method', 'top_', 'after')
                    ->orWhere('payment_method', 'corporate_po')
                ->groupEnd()
                ->groupStart()
                    ->where('payment_status', 'overdue')
                    ->orGroupStart()
                        ->where('due_date IS NOT NULL', null, false)
                        ->where('due_date <', $today)
                    ->groupEnd()
                ->groupEnd()
                ->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('get_buyer_paid_cbd_count')) {
    /**
     * Hitung jumlah transaksi tunai / Bank VA yang sudah lunas oleh buyer (indikator track record KYB).
     */
    function get_buyer_paid_cbd_count(int $buyerCompanyId): int
    {
        try {
            $db = \Config\Database::connect();
            return $db->table('orders')
                ->where('customer_company_id', $buyerCompanyId)
                ->where('payment_status', 'paid')
                ->where('order_status !=', 'cancelled')
                ->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('get_buyer_official_address')) {
    /**
     * Alamat kantor/gudang resmi perusahaan buyer yang dikunci untuk transaksi Kredit TOP.
     */
    function get_buyer_official_address(?array $company): string
    {
        if (!$company) {
            return '';
        }
        $parts = array_filter([
            trim((string)($company['address'] ?? '')),
            trim((string)($company['city'] ?? '')),
            trim((string)($company['province'] ?? '')),
        ], static fn($v) => $v !== '');
        return implode(', ', $parts);
    }
}

if (!function_exists('get_buyer_top_kyb_checklist_items')) {
    /**
     * 5 Checklist KYB Anti-Fraud wajib sebelum Admin menyetujui fasilitas Kredit TOP untuk buyer.
     */
    function get_buyer_top_kyb_checklist_items(): array
    {
        return [
            'nib_qr_valid'        => 'QR Code NIB OSS sudah di-scan & cocok dengan data resmi oss.go.id',
            'ahu_director_match'  => 'Nama PT & Susunan Direksi sudah dicocokkan dengan Akta / AHU Online (ahu.go.id)',
            'poa_ktp_selfie_ok'   => 'Kunjungan langsung (survei on-site) ke kantor/gudang perusahaan & verifikasi fisik PIC sudah dilakukan',
            'office_callback_ok'  => 'Call-back ke nomor telepon kantor resmi PT (via Google/Website PT) berhasil dikonfirmasi',
            'bank_pt_or_pks_ok'   => 'Histori transfer dari rekening bank atas nama PT (atau PKS fisik & Bilyet Giro) sudah sah',
        ];
    }
}

if (!function_exists('get_buyer_credit_used_top')) {
    /**
     * Hitung total nominal plafon Kredit TOP yang sedang terpakai secara REAL-TIME dari tabel `orders`
     * (semua PO metode TOP / corporate_po yang belum lunas dan bukan dibatalkan/retur penuh selesai).
     */
    function get_buyer_credit_used_top(int $buyerCompanyId): float
    {
        try {
            $db = \Config\Database::connect();
            $row = $db->table('orders')
                ->selectSum('total_amount', 'used_total')
                ->where('customer_company_id', $buyerCompanyId)
                ->where('payment_status !=', 'paid')
                ->whereNotIn('order_status', ['cancelled', 'return_completed'])
                ->groupStart()
                    ->like('payment_method', 'top_', 'after')
                    ->orWhere('payment_method', 'corporate_po')
                ->groupEnd()
                ->get()
                ->getRowArray();

            return round(max(0.0, (float)($row['used_total'] ?? 0)), 2);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }
}

if (!function_exists('get_buyer_top_eligibility')) {
    /**
     * Evaluasi kelayakan fasilitas Kredit Tempo (TOP) secara ketat:
     * - Tidak ada pembayaran DP; jika belum memenuhi syarat TOP, WAJIB bayar penuh 100% via Bank VA (Escrow).
     * - Plafon & batas nota aktif diambil dari setup khusus Buyer di tabel `companies`, atau otomatis fallback
     *   ke tabel `system_settings` (`default_credit_limit` & `max_unpaid_notes_limit`) jika belum disetup tersendiri.
     * - Pemakaian plafon (`credit_used`) & jumlah nota aktif (`unpaid_notes`) dihitung real-time dari tabel `orders`.
     */
    function get_buyer_top_eligibility($buyerOrId, float $orderTotal = 0.0): array
    {
        $company = null;
        if (is_array($buyerOrId)) {
            $company = $buyerOrId;
        } elseif (is_numeric($buyerOrId) && (int)$buyerOrId > 0) {
            $company = (new \App\Models\CompanyModel())->find((int)$buyerOrId);
        }

        $res = [
            'has_company'          => false,
            'is_verified'          => false,
            'top_approved'         => false,
            'overdue_count'        => 0,
            'has_overdue'          => false,
            'unpaid_notes'         => 0,
            'max_notes'            => 0,
            'remaining_notes'      => 0,
            'credit_limit'         => 0.0,
            'credit_used'          => 0.0,
            'available_credit'     => 0.0,
            'is_notes_sufficient'  => false,
            'is_amount_sufficient' => false,
            'eligible'             => false,
            'can_overlimit'        => false,
            'block_code'           => 'not_registered',
            'block_reason'         => 'Akun perusahaan belum terdaftar. Pembayaran wajib penuh 100% menggunakan Bank Virtual Account (Escrow).',
            'paid_cbd_count'       => 0,
            'official_address'     => '',
        ];

        if (!$company || ($company['type'] ?? '') !== 'buyer') {
            return $res;
        }

        $buyerId = (int)$company['id'];
        $isVerified = ((int)($company['is_verified'] ?? 0) === 1);
        $topApprovedFlag = ((int)($company['top_approved'] ?? 0) === 1);

        // Ambil default global dari tabel `system_settings`, kecuali sudah di-setup tersendiri di tabel `companies`
        $globalDefaultLimit = max(0.0, (float)get_system_setting('default_credit_limit', 100000000));
        $globalMaxNotes     = get_max_unpaid_notes_limit();

        $companyMaxNotes = (int)($company['max_unpaid_notes'] ?? 0);
        $companyLimit    = (float)($company['credit_limit_top'] ?? 0);

        $isTopActive = ($isVerified && $topApprovedFlag);
        $maxNotes    = $isTopActive ? ($companyMaxNotes > 0 ? $companyMaxNotes : $globalMaxNotes) : 0;
        $creditLimit = $isTopActive ? ($companyLimit > 0 ? $companyLimit : $globalDefaultLimit) : 0.0;

        // Hitung pemakaian plafon & jumlah nota aktif secara REAL-TIME dari tabel `orders`
        $creditUsed      = get_buyer_credit_used_top($buyerId);
        $availableCredit = max(0.0, round($creditLimit - $creditUsed, 2));
        $unpaidNotes     = get_buyer_unpaid_notes_count($buyerId, false);
        $overdueCount    = get_buyer_overdue_notes_count($buyerId);
        $paidCbdCount    = get_buyer_paid_cbd_count($buyerId);
        $officialAddress = get_buyer_official_address($company);

        // Sinkronkan kolom cache companies.credit_used_top agar selalu cocok dengan tabel orders
        if (abs((float)($company['credit_used_top'] ?? 0) - $creditUsed) >= 0.01) {
            try {
                \Config\Database::connect()->table('companies')
                    ->where('id', $buyerId)
                    ->update(['credit_used_top' => $creditUsed]);
            } catch (\Throwable $e) {
                // Abaikan jika gagal update cache
            }
        }

        $res['has_company']      = true;
        $res['is_verified']      = $isVerified;
        $res['top_approved']     = ($isTopActive && $maxNotes > 0 && $creditLimit > 0);
        $res['overdue_count']    = $overdueCount;
        $res['has_overdue']      = ($overdueCount > 0);
        $res['unpaid_notes']     = $unpaidNotes;
        $res['max_notes']        = $maxNotes;
        $res['remaining_notes']  = max(0, $maxNotes - $unpaidNotes);
        $res['credit_limit']     = $creditLimit;
        $res['credit_used']      = $creditUsed;
        $res['available_credit'] = $availableCredit;
        $res['paid_cbd_count']   = $paidCbdCount;
        $res['official_address'] = $officialAddress;

        if (!$isVerified) {
            $res['block_code']   = 'not_verified';
            $res['block_reason'] = 'Legalitas perusahaan sedang menunggu verifikasi Admin AkuAda. Pembayaran wajib penuh 100% menggunakan Bank Virtual Account (Escrow).';
            return $res;
        }

        if (!$res['top_approved']) {
            $res['block_code']   = 'top_not_approved';
            $res['block_reason'] = 'Fasilitas Kredit Tempo (TOP) memerlukan persetujuan khusus Admin setelah lulus uji KYB & histori transaksi tunai dari rekening resmi PT. Saat ini pembayaran wajib penuh 100% menggunakan Bank Virtual Account (Escrow).';
            return $res;
        }

        if ($res['has_overdue']) {
            $res['block_code']   = 'overdue_locked';
            $res['block_reason'] = 'Fasilitas Kredit Tempo (TOP) dibekukan otomatis karena terdapat ' . $overdueCount . ' tagihan yang melewati tanggal jatuh tempo. Lunasi tunggakan terlebih dahulu atau bayar penuh 100% via Bank Virtual Account.';
            return $res;
        }

        $isNotesSufficient  = ($unpaidNotes < $maxNotes);
        $isAmountSufficient = ($creditLimit > 0 && $orderTotal <= $availableCredit);

        $res['is_notes_sufficient']  = $isNotesSufficient;
        $res['is_amount_sufficient'] = $isAmountSufficient;
        $res['eligible']             = ($isNotesSufficient && $isAmountSufficient);
        $res['can_overlimit']        = !$res['eligible'];

        if (!$isNotesSufficient) {
            $res['block_code']   = 'quota_exceeded';
            $res['block_reason'] = "Batas kuota kredit nota perusahaan Anda tercapai ({$unpaidNotes} dari {$maxNotes} nota aktif belum lunas).";
        } elseif (!$isAmountSufficient) {
            $res['block_code']   = 'limit_exceeded';
            $res['block_reason'] = 'Nilai PO melebihi sisa plafon kredit TOP perusahaan Anda (' . format_rupiah($availableCredit) . ').';
        } else {
            $res['block_code']   = 'ok';
            $res['block_reason'] = '';
        }

        return $res;
    }
}

if (!function_exists('process_buyer_order_cashback')) {
    /**
     * Otomatis berikan cashback ke saldo buyer saat pembayaran tagihan telah lunas diverifikasi ('paid').
     * Kecuali buyer yang tidak terdaftar / belum terverifikasi (is_verified != 1) tidak menerima apa-apa.
     */
    function process_buyer_order_cashback(int $orderId): ?float
    {
        $orderModel = new \App\Models\OrderModel();
        $order = $orderModel->find($orderId);
        if (!$order) {
            return null;
        }

        // Cashback HANYA diberikan jika pembayaran tagihan telah lunas terverifikasi (paid)
        if (($order['payment_status'] ?? '') !== 'paid') {
            return null;
        }

        // Sudah pernah menerima cashback? Jangan duplikasi
        if (!empty($order['is_cashback_awarded'])) {
            return (float)($order['cashback_amount'] ?? 0);
        }

        $companyModel = new \App\Models\CompanyModel();
        $buyer = $companyModel->find($order['customer_company_id']);

        // Aturan Keras: Kecuali buyer yang tidak terdaftar/terverifikasi, mereka tidak akan menerima apa-apa
        if (!$buyer || ($buyer['type'] ?? '') !== 'buyer' || (int)($buyer['is_verified'] ?? 0) !== 1) {
            $orderModel->update($orderId, [
                'cashback_percent'    => 0.00,
                'cashback_amount'     => 0.00,
                'is_cashback_awarded' => 1,
            ]);
            return 0.0;
        }

        $cbPercent = (float)(($order['cashback_percent'] ?? 0) > 0 ? $order['cashback_percent'] : get_buyer_cashback_rate((int)$buyer['id']));
        // Basis perhitungan cashback buyer: DPP (subtotal barang, sebelum PPN & ongkir) agar konsisten dengan basis Fee Platform
        $dppAmount = (float)($order['subtotal'] ?? 0);
        $cbAmount = (float)(($order['cashback_amount'] ?? 0) > 0 ? $order['cashback_amount'] : round(($dppAmount * $cbPercent) / 100, 2));

        $currentBalance = (float)($buyer['cashback_balance'] ?? 0);
        $newBalance = $currentBalance + $cbAmount;

        // Update saldo buyer
        $companyModel->update($buyer['id'], [
            'cashback_balance' => $newBalance
        ]);

        // Tandai order sudah menerima cashback
        $orderModel->update($orderId, [
            'cashback_percent'    => $cbPercent,
            'cashback_amount'     => $cbAmount,
            'is_cashback_awarded' => 1,
        ]);

        // Catat mutasi kredit saldo cashback
        $mutationModel = new \App\Models\BuyerCashbackMutationModel();
        $poNum = $order['po_number'] ?: $order['order_number'];
        $mutationDesc = "Cashback {$cbPercent}% Transaksi Lunas PO #{$poNum}";

        $mutationModel->recordMutation(
            (int)$buyer['id'],
            'credit',
            $cbAmount,
            $newBalance,
            $mutationDesc,
            $orderId,
            null
        );

        // Catat ke log status pesanan
        $logModel = new \App\Models\OrderStatusLogModel();
        $logModel->logStatus(
            $orderId,
            $order['order_status'],
            'Cashback Saldo Buyer Diberikan',
            "Cashback sebesar " . format_rupiah($cbAmount) . " ({$cbPercent}% dari DPP " . format_rupiah($dppAmount) . ") otomatis ditambahkan ke Saldo Cashback {$buyer['company_name']} setelah pembayaran tagihan lunas terverifikasi.",
            'Sistem Cashback AkuAda'
        );

        // Sinkronkan Jurnal Umum otomatis agar Beban & Titipan Saldo Cashback Buyer langsung tercatat di GL
        try {
            \App\Models\CoaModel::syncOrdersToJournals();
        } catch (\Throwable $e) {
            // Jangan gagalkan proses cashback jika tabel akuntansi belum diinisialisasi
        }

        return $cbAmount;
    }
}

if (!function_exists('badge_payment_method')) {
    /**
     * Render payment method badge
     */
    function badge_payment_method(string $method): string
    {
        $methods = [
            'top_14'       => ['label' => 'TOP 14 Hari', 'color' => 'bg-purple-50 text-purple-700 border-purple-200'],
            'top_30'       => ['label' => 'TOP 30 Hari', 'color' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
            'top_60'       => ['label' => 'TOP 60 Hari', 'color' => 'bg-blue-50 text-blue-700 border-blue-200'],
            'top_90'       => ['label' => 'TOP 90 Hari', 'color' => 'bg-sky-50 text-sky-700 border-sky-200'],
            'corporate_po' => ['label' => 'PO On-Account', 'color' => 'bg-pink-50 text-pink-700 border-pink-200'],
            'bank_va'      => ['label' => 'Virtual Account', 'color' => 'bg-slate-50 text-slate-700 border-slate-200'],
            'escrow'       => ['label' => 'Escrow AkuAda', 'color' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        ];

        $m = $methods[$method] ?? ['label' => strtoupper($method), 'color' => 'bg-gray-100 text-gray-800 border-gray-200'];
        return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border ' . $m['color'] . '">' . $m['label'] . '</span>';
    }
}

if (!function_exists('badge_payment_status')) {
    /**
     * Render payment status badge
     */
    function badge_payment_status(string $status): string
    {
        $statuses = [
            'unpaid'               => ['label' => 'Belum Lunas (Tempo)', 'color' => 'bg-amber-50 text-amber-800 border-amber-200', 'icon' => 'schedule'],
            'pending_approval'     => ['label' => 'Menunggu Verifikasi', 'color' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'hourglass_top'],
            'pending_verification' => ['label' => 'Verifikasi Pembayaran', 'color' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'hourglass_top'],
            'paid'                 => ['label' => 'Lunas', 'color' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'icon' => 'check_circle'],
            'partially_paid'       => ['label' => 'Sebagian Dibayar', 'color' => 'bg-indigo-50 text-indigo-800 border-indigo-200', 'icon' => 'payments'],
            'overdue'              => ['label' => 'Jatuh Tempo', 'color' => 'bg-rose-50 text-rose-800 border-rose-200', 'icon' => 'warning'],
            'refunded'             => ['label' => 'Dikembalikan / Refund', 'color' => 'bg-purple-50 text-purple-800 border-purple-200', 'icon' => 'assignment_return'],
        ];

        $s = $statuses[$status] ?? ['label' => ucfirst($status), 'color' => 'bg-slate-100 text-slate-800 border-slate-200', 'icon' => 'info'];
        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border ' . $s['color'] . '"><span class="material-symbols-outlined text-[13px]">' . $s['icon'] . '</span>' . $s['label'] . '</span>';
    }
}

if (!function_exists('get_default_vendor_fee_rate')) {
    /**
     * Get active vendor fee rate from database settings or config
     */
    function get_default_vendor_fee_rate(): float
    {
        $setting = get_system_setting('vendor_fee_default_percent');
        if ($setting !== null && is_numeric($setting)) {
            return (float)$setting;
        }

        $config = config('AkuAda');
        return $config->defaultVendorFeeRate ?? 2.5;
    }
}

if (!function_exists('calculate_vendor_fee')) {
    /**
     * Calculate marketplace platform fee from vendor for a product item
     */
    function calculate_vendor_fee(float $subtotal, ?float $customPercent = null, float $ppnAmount = 0.0): array
    {
        $percent = ($customPercent !== null && $customPercent >= 0) ? $customPercent : get_default_vendor_fee_rate();
        $basisSetting = get_system_setting('vendor_fee_calc_basis', 'dpp');
        $basisAmount = ($basisSetting === 'gross') ? ($subtotal + $ppnAmount) : $subtotal;
        $feeAmount = round($basisAmount * ($percent / 100), 2);
        
        $minFee = (float)get_system_setting('vendor_fee_min_amount', 0);
        if ($minFee > 0 && $feeAmount < $minFee) {
            $feeAmount = $minFee;
        }

        $netAmount = max(0, $subtotal - $feeAmount);

        return [
            'percent'    => $percent,
            'fee_amount' => $feeAmount,
            'net_amount' => $netAmount,
        ];
    }
}

if (!function_exists('recalculate_order_from_settings')) {
    /**
     * Pertahankan snapshot harga, PPN, ongkir, fee, dan total historis transaksi agar TIDAK pernah berubah
     * ketika harga produk/varian atau pengaturan sistem (PPN, fee, ongkir) diubah di kemudian hari.
     */
    function recalculate_order_from_settings(array $order): array
    {
        $subtotal  = (float)($order['subtotal'] ?? 0);
        $ppnAmount = (float)($order['ppn_amount'] ?? 0);
        $shipAmt   = (float)($order['shipping_amount'] ?? 0);

        // Hitung tarif PPN historis dari snapshot transaksi itu sendiri (bukan tarif aktif terbaru)
        if ($subtotal > 0 && array_key_exists('ppn_amount', $order) && $order['ppn_amount'] !== null) {
            $order['ppn_rate'] = round(($ppnAmount / $subtotal) * 100, 2);
        } else {
            $order['ppn_rate'] = get_ppn_rate();
        }

        if (!empty($order['items']) && is_array($order['items'])) {
            foreach ($order['items'] as &$it) {
                $itSubtotal = isset($it['subtotal'])
                    ? (float)$it['subtotal']
                    : ((float)($it['unit_price'] ?? 0) * (int)($it['qty'] ?? 0));
                $itPpn = isset($it['ppn_amount']) ? (float)$it['ppn_amount'] : 0.0;

                $it['subtotal']    = $itSubtotal;
                $it['ppn_amount']  = $itPpn;
                $it['ppn_percent'] = ($itSubtotal > 0) ? round(($itPpn / $itSubtotal) * 100, 2) : $order['ppn_rate'];
            }
            unset($it);
        }

        // Hanya lengkapi total_amount jika benar-benar kosong/null pada data lama
        if (!isset($order['total_amount']) || $order['total_amount'] === null) {
            $order['total_amount'] = $subtotal + $ppnAmount + $shipAmt;
        }

        return $order;
    }
}

if (!function_exists('sync_orders_with_system_settings')) {
    /**
     * Sinkronkan tarif PPN produk aktif untuk transaksi mendatang dan lengkapi nomor dokumen yang kosong.
     * Transaksi yang sudah terjadi (orders & order_items) TIDAK diubah harga, PPN, ongkir, fee, maupun totalnya.
     */
    function sync_orders_with_system_settings(): void
    {
        // Force reload settings cache
        get_system_setting('ppn_rate', 11, true);
        $ppnRate = get_ppn_rate();

        $db = \Config\Database::connect();

        // 1. Update ppn_percent pada katalog produk untuk transaksi baru ke depan
        $db->table('products')->where('is_taxable', 1)->update(['ppn_percent' => $ppnRate]);

        // 2. Hanya lengkapi nomor dokumen (BAST/Invoice/Faktur) yang masih kosong tanpa mengubah nilai transaksi
        $ordersMissingDocs = $db->table('orders')
            ->select('id, created_at, bast_number, invoice_number, vendor_invoice_number, tax_invoice_number')
            ->groupStart()
                ->where('bast_number IS NULL', null, false)->orWhere('bast_number', '')
                ->orWhere('invoice_number IS NULL', null, false)->orWhere('invoice_number', '')
                ->orWhere('vendor_invoice_number IS NULL', null, false)->orWhere('vendor_invoice_number', '')
                ->orWhere('tax_invoice_number IS NULL', null, false)->orWhere('tax_invoice_number', '')
            ->groupEnd()
            ->get()
            ->getResultArray();

        foreach ($ordersMissingDocs as $ord) {
            $seq = str_pad((string)$ord['id'], 4, '0', STR_PAD_LEFT);
            $ym  = !empty($ord['created_at']) ? date('Ym', strtotime($ord['created_at'])) : date('Ym');
            $updOrder = [];
            if (empty($ord['bast_number'])) {
                $updOrder['bast_number'] = 'BAST/AKUADA/' . $ym . '/' . $seq;
            }
            if (empty($ord['invoice_number'])) {
                $updOrder['invoice_number'] = 'INV/AKUADA/' . $ym . '/' . $seq;
            }
            if (empty($ord['vendor_invoice_number'])) {
                $updOrder['vendor_invoice_number'] = 'VINV/' . $ym . '/' . $seq;
            }
            if (empty($ord['tax_invoice_number'])) {
                $updOrder['tax_invoice_number'] = '010.002-26.' . sprintf('%08d', abs(crc32('order_' . $ord['id'])));
            }
            if (!empty($updOrder)) {
                $db->table('orders')->where('id', $ord['id'])->update($updOrder);
            }
        }
    }
}

if (!function_exists('terbilang')) {
    /**
     * Convert number to Indonesian words
     */
    function terbilang($number): string
    {
        $words = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        $number = abs((float)$number);
        
        if ($number < 12) {
            return " " . $words[(int)$number];
        } elseif ($number < 20) {
            return terbilang($number - 10) . " Belas";
        } elseif ($number < 100) {
            return terbilang(floor($number / 10)) . " Puluh" . terbilang(fmod($number, 10));
        } elseif ($number < 200) {
            return " Seratus" . terbilang($number - 100);
        } elseif ($number < 1000) {
            return terbilang(floor($number / 100)) . " Ratus" . terbilang(fmod($number, 100));
        } elseif ($number < 2000) {
            return " Seribu" . terbilang($number - 1000);
        } elseif ($number < 1000000) {
            return terbilang(floor($number / 1000)) . " Ribu" . terbilang(fmod($number, 1000));
        } elseif ($number < 1000000000) {
            return terbilang(floor($number / 1000000)) . " Juta" . terbilang(fmod($number, 1000000));
        } elseif ($number < 1000000000000) {
            return terbilang(floor($number / 1000000000)) . " Milyar" . terbilang(fmod($number, 1000000000));
        } elseif ($number < 1000000000000000) {
            return terbilang(floor($number / 1000000000000)) . " Triliun" . terbilang(fmod($number, 1000000000000));
        }
        return "";
    }
}

if (!function_exists('terbilang_rupiah')) {
    /**
     * Convert amount to Indonesian Rupiah words
     */
    function terbilang_rupiah($amount): string
    {
        $res = trim(preg_replace('/\s+/', ' ', terbilang($amount)));
        return $res ? $res . ' Rupiah' : 'Nol Rupiah';
    }
}

if (!function_exists('ensure_role_session')) {
    /**
     * Mengambil ID Perusahaan (company_id) aktif dari sesi login resmi.
     * Tidak ada auto-bypass / login otomatis: mengembalikan company_id dari sesi atau 0 jika belum login.
     */
    function ensure_role_session(string $role): int
    {
        $companyType = ($role === 'vendor') ? 'vendor' : 'buyer';
        $companyModel = new \App\Models\CompanyModel();

        if (session('is_logged_in') && session('user_role') === $role && session('company_id')) {
            $existing = $companyModel->find(session('company_id'));
            if ($existing && $existing['type'] === $companyType) {
                return (int)$existing['id'];
            }
        }

        return (int)(session('company_id') ?? 0);
    }
}

if (!function_exists('classify_aging_bucket')) {
    /**
     * Classify an unpaid invoice/payable into Current, 30, 60, 90, or 120+ day aging buckets
     */
    function classify_aging_bucket(?string $dueDate, ?string $referenceDate = null): array
    {
        $ref = $referenceDate ?: date('Y-m-d');
        $due = $dueDate ?: $ref;
        $daysOverdue = (int)floor((strtotime($ref) - strtotime($due)) / 86400);

        if ($daysOverdue <= 0) {
            return [
                'key'          => 'current',
                'label'        => 'Current',
                'sublabel'     => 'Belum Jatuh Tempo',
                'days_overdue' => $daysOverdue,
                'badge_class'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            ];
        } elseif ($daysOverdue <= 30) {
            return [
                'key'          => 'days_30',
                'label'        => '30 Hari',
                'sublabel'     => '1 â€“ 30 Hari',
                'days_overdue' => $daysOverdue,
                'badge_class'  => 'bg-amber-50 text-amber-800 border-amber-300',
            ];
        } elseif ($daysOverdue <= 60) {
            return [
                'key'          => 'days_60',
                'label'        => '60 Hari',
                'sublabel'     => '31 â€“ 60 Hari',
                'days_overdue' => $daysOverdue,
                'badge_class'  => 'bg-orange-50 text-orange-800 border-orange-300',
            ];
        } elseif ($daysOverdue <= 90) {
            return [
                'key'          => 'days_90',
                'label'        => '90 Hari',
                'sublabel'     => '61 â€“ 90 Hari',
                'days_overdue' => $daysOverdue,
                'badge_class'  => 'bg-rose-50 text-rose-800 border-rose-300',
            ];
        }

        return [
            'key'          => 'days_120',
            'label'        => '120 Hari',
            'sublabel'     => '91 â€“ 120+ Hari',
            'days_overdue' => $daysOverdue,
            'badge_class'  => 'bg-red-100 text-red-900 border-red-400',
        ];
    }
}

if (!function_exists('calculate_aging_summary')) {
    /**
     * Build complete AR/AP Aging Schedule (Current, 30, 60, 90, 120 days) and per-company breakdown
     *
     * @param array       $orders       List of orders
     * @param string      $mode         'buyer' (Piutang Buyer -> AkuAda) or 'vendor' (Hutang AkuAda -> Vendor)
     * @param array       $companies    Optional master list of companies to include even if Rp 0
     * @param string|null $groupByField Optional override field ('buyer_name' or 'vendor_name')
     */
    function calculate_aging_summary(array $orders, string $mode = 'buyer', array $companies = [], ?string $groupByField = null): array
    {
        $today = date('Y-m-d');
        $buckets = [
            'current'  => [
                'key'      => 'current',
                'title'    => 'Current',
                'range'    => 'Belum Jatuh Tempo',
                'amount'   => 0.0,
                'count'    => 0,
            ],
            'days_30'  => [
                'key'      => 'days_30',
                'title'    => '30 Hari',
                'range'    => '1 â€“ 30 Hari',
                'amount'   => 0.0,
                'count'    => 0,
            ],
            'days_60'  => [
                'key'      => 'days_60',
                'title'    => '60 Hari',
                'range'    => '31 â€“ 60 Hari',
                'amount'   => 0.0,
                'count'    => 0,
            ],
            'days_90'  => [
                'key'      => 'days_90',
                'title'    => '90 Hari',
                'range'    => '61 â€“ 90 Hari',
                'amount'   => 0.0,
                'count'    => 0,
            ],
            'days_120' => [
                'key'      => 'days_120',
                'title'    => '120 Hari',
                'range'    => '> 90 / 120 Hari',
                'amount'   => 0.0,
                'count'    => 0,
            ],
        ];

        $byEntity = [];
        foreach ($companies as $c) {
            $cName = $c['company_name'] ?? '';
            if ($cName !== '' && !isset($byEntity[$cName])) {
                $byEntity[$cName] = [
                    'name'     => $cName,
                    'current'  => 0.0,
                    'days_30'  => 0.0,
                    'days_60'  => 0.0,
                    'days_90'  => 0.0,
                    'days_120' => 0.0,
                    'total'    => 0.0,
                    'count'    => 0,
                ];
            }
        }

        $totalOutstanding = 0.0;
        $totalCount = 0;

        foreach ($orders as $o) {
            if ($mode === 'vendor') {
                $isPaid = (($o['vendor_payout_status'] ?? 'unpaid') === 'paid');
                $fee = (float)($o['total_vendor_fee'] ?? 0);
                $amount = (float)($o['vendor_net_payout'] ?? ($o['subtotal'] - $fee));
                $dueDate = $o['vendor_payout_due_date'] ?: date('Y-m-d', strtotime($o['created_at'] . ' +7 days'));
                $defaultField = 'vendor_name';
            } else {
                $isPaid = (($o['payment_status'] ?? 'unpaid') === 'paid');
                $amount = (float)($o['total_amount'] ?? 0);
                $dueDate = $o['due_date'] ?: date('Y-m-d', strtotime($o['created_at'] . ' +30 days'));
                $defaultField = 'buyer_name';
            }

            if ($isPaid) {
                continue;
            }

            $field = $groupByField ?: $defaultField;
            $entityName = $o[$field] ?? ($mode === 'vendor' ? 'Mitra Vendor' : 'Corporate Buyer');

            $bucketInfo = classify_aging_bucket($dueDate, $today);
            $bKey = $bucketInfo['key'];

            $buckets[$bKey]['amount'] += $amount;
            $buckets[$bKey]['count']++;
            $totalOutstanding += $amount;
            $totalCount++;

            if (!isset($byEntity[$entityName])) {
                $byEntity[$entityName] = [
                    'name'     => $entityName,
                    'current'  => 0.0,
                    'days_30'  => 0.0,
                    'days_60'  => 0.0,
                    'days_90'  => 0.0,
                    'days_120' => 0.0,
                    'total'    => 0.0,
                    'count'    => 0,
                ];
            }

            $byEntity[$entityName][$bKey] += $amount;
            $byEntity[$entityName]['total'] += $amount;
            $byEntity[$entityName]['count']++;
        }

        foreach ($buckets as &$b) {
            $b['percent'] = $totalOutstanding > 0 ? round(($b['amount'] / $totalOutstanding) * 100, 1) : 0;
        }
        unset($b);

        // Sembunyikan vendor ataupun buyer yang nilainya kosong / Rp 0
        $byEntity = array_filter($byEntity, function ($entity) {
            return (float)($entity['total'] ?? 0) > 0.0;
        });

        // Urutkan entitas berdasarkan total hutang/piutang terbesar
        usort($byEntity, function ($a, $b) {
            return ($b['total'] ?? 0) <=> ($a['total'] ?? 0);
        });

        return [
            'buckets'           => $buckets,
            'by_entity'         => $byEntity,
            'total_outstanding' => $totalOutstanding,
            'total_count'       => $totalCount,
        ];
    }
}

if (!function_exists('render_aging_table')) {
    /**
     * Render standardized Aging Schedule table with columns:
     * Nama Perusahaan | Current | 30 | 60 | 90 | 120 | Total
     */
    function render_aging_table(
        array $aging,
        string $title,
        string $subtitle,
        string $companyColLabel = 'Nama Perusahaan',
        string $accentColor = 'purple'
    ): string {
        $rows = $aging['by_entity'] ?? [];
        $buckets = $aging['buckets'] ?? [];
        $grandTotal = (float)($aging['total_outstanding'] ?? 0);

        // Saring: jika nilainya kosong atau Rp 0, sembunyikan dari daftar vendor ataupun buyer
        $rows = array_values(array_filter($rows, function ($r) {
            return (float)($r['total'] ?? 0) > 0.0;
        }));

        $dotClass = match ($accentColor) {
            'blue'  => 'bg-blue-600',
            'pink'  => 'bg-pink-600',
            default => 'bg-purple-600',
        };

        $html = '<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">';
        $html .= '  <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">';
        $html .= '    <div class="flex items-center gap-2.5">';
        $html .= '      <span class="w-2.5 h-2.5 rounded-full ' . $dotClass . '"></span>';
        $html .= '      <div>';
        $html .= '        <h3 class="font-bold text-slate-900 text-sm">' . esc($title) . '</h3>';
        $html .= '        <p class="text-[11px] text-slate-500">' . esc($subtitle) . '</p>';
        $html .= '      </div>';
        $html .= '    </div>';
        $html .= '    <div class="flex items-center gap-2 text-[11px]">';
        $html .= '      <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">Total Outstanding: <strong class="font-mono text-slate-900">' . format_rupiah($grandTotal) . '</strong></span>';
        $html .= '    </div>';
        $html .= '  </div>';

        $html .= '  <div class="overflow-x-auto">';
        $html .= '    <table class="w-full text-xs text-left border-collapse">';
        $html .= '      <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-wider font-bold">';
        $html .= '        <tr>';
        $html .= '          <th class="px-4 py-3.5">' . esc($companyColLabel) . '</th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-emerald-950/60">Current<span class="block text-[9px] font-normal text-emerald-300 normal-case">Belum Jatuh Tempo</span></th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-amber-950/60">30 Hari<span class="block text-[9px] font-normal text-amber-300 normal-case">1 – 30 Hari</span></th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-orange-950/60">60 Hari<span class="block text-[9px] font-normal text-orange-300 normal-case">31 – 60 Hari</span></th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-rose-950/60">90 Hari<span class="block text-[9px] font-normal text-rose-300 normal-case">61 – 90 Hari</span></th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-red-950/80">120 Hari<span class="block text-[9px] font-normal text-red-300 normal-case">&gt; 90 / 120 Hari</span></th>';
        $html .= '          <th class="px-4 py-3.5 text-right bg-slate-800">Total</th>';
        $html .= '        </tr>';
        $html .= '      </thead>';
        $html .= '      <tbody class="divide-y divide-slate-100 bg-white">';

        if (empty($rows)) {
            $html .= '        <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400 font-medium">Tidak ada saldo aktif pada periode ini (seluruh tagihan telah lunas / saldo Rp 0).</td></tr>';
        } else {
            foreach ($rows as $r) {
                $html .= '        <tr class="hover:bg-slate-50/80 transition-colors">';
                $html .= '          <td class="px-4 py-3.5 font-bold text-slate-900">';
                $html .= '            <div>' . esc($r['name']) . '</div>';
                $html .= '            <span class="text-[10px] font-normal text-slate-400">' . (int)$r['count'] . ' tagihan belum lunas</span>';
                $html .= '          </td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono ' . ($r['current'] > 0 ? 'font-bold text-emerald-700 bg-emerald-50/30' : 'text-slate-400') . '">' . format_rupiah($r['current']) . '</td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono ' . ($r['days_30'] > 0 ? 'font-bold text-amber-700 bg-amber-50/30' : 'text-slate-400') . '">' . format_rupiah($r['days_30']) . '</td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono ' . ($r['days_60'] > 0 ? 'font-bold text-orange-700 bg-orange-50/30' : 'text-slate-400') . '">' . format_rupiah($r['days_60']) . '</td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono ' . ($r['days_90'] > 0 ? 'font-bold text-rose-700 bg-rose-50/30' : 'text-slate-400') . '">' . format_rupiah($r['days_90']) . '</td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono ' . ($r['days_120'] > 0 ? 'font-extrabold text-red-700 bg-red-50/40' : 'text-slate-400') . '">' . format_rupiah($r['days_120']) . '</td>';
                $html .= '          <td class="px-4 py-3.5 text-right font-mono font-black text-slate-900 bg-slate-50/60">' . format_rupiah($r['total']) . '</td>';
                $html .= '        </tr>';
            }
        }

        $cAmt   = (float)($buckets['current']['amount'] ?? 0);
        $d30Amt = (float)($buckets['days_30']['amount'] ?? 0);
        $d60Amt = (float)($buckets['days_60']['amount'] ?? 0);
        $d90Amt = (float)($buckets['days_90']['amount'] ?? 0);
        $d120Amt= (float)($buckets['days_120']['amount'] ?? 0);

        $html .= '      </tbody>';
        $html .= '      <tfoot class="border-t-2 border-slate-900 bg-slate-100/90 font-bold text-xs">';
        $html .= '        <tr>';
        $html .= '          <td class="px-4 py-3.5 font-extrabold text-slate-900 uppercase">Total Aging</td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono text-emerald-800">' . format_rupiah($cAmt) . '<span class="block text-[10px] font-normal text-slate-500">' . ($buckets['current']['percent'] ?? 0) . '%</span></td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono text-amber-800">' . format_rupiah($d30Amt) . '<span class="block text-[10px] font-normal text-slate-500">' . ($buckets['days_30']['percent'] ?? 0) . '%</span></td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono text-orange-800">' . format_rupiah($d60Amt) . '<span class="block text-[10px] font-normal text-slate-500">' . ($buckets['days_60']['percent'] ?? 0) . '%</span></td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono text-rose-800">' . format_rupiah($d90Amt) . '<span class="block text-[10px] font-normal text-slate-500">' . ($buckets['days_90']['percent'] ?? 0) . '%</span></td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono text-red-900">' . format_rupiah($d120Amt) . '<span class="block text-[10px] font-normal text-slate-500">' . ($buckets['days_120']['percent'] ?? 0) . '%</span></td>';
        $html .= '          <td class="px-4 py-3.5 text-right font-mono font-black text-sm text-purple-950 bg-purple-100/60">' . format_rupiah($grandTotal) . '<span class="block text-[10px] font-normal text-purple-700">100%</span></td>';
        $html .= '        </tr>';
        $html .= '      </tfoot>';
        $html .= '    </table>';
        $html .= '  </div>';
        $html .= '</div>';

        return $html;
    }
}

if (!function_exists('get_popular_expeditions')) {
    /**
     * Daftar nama ekspedisi / kurir logistik populer untuk pengiriman pengadaan B2B & umum
     */
    function get_popular_expeditions(): array
    {
        return [
            'JNE'           => 'JNE Express (Reguler, YES, JTR / Trucking)',
            'J&T Express'   => 'J&T Express (EZ / Super)',
            'J&T Cargo'     => 'J&T Cargo (Kargo & Logistik Partai Besar)',
            'SiCepat'       => 'SiCepat Express (GOKIL / Kargo / Reguler)',
            'Anteraja'      => 'Anteraja (Reguler, Next Day, Cargo)',
            'Indah Logistik'=> 'Indah Logistik Cargo (Darat, Laut, Udara, Trucking)',
            'Dakota Cargo'  => 'Dakota Cargo (Logistik & Ekspedisi Partai)',
            'Pos Indonesia' => 'Pos Indonesia (Pos Kilat Khusus / Pos Jumbo)',
            'Lion Parcel'   => 'Lion Parcel (BIGPACK / REPACK)',
            'Wahana'        => 'Wahana Express / Kargo',
            'Ninja Xpress'  => 'Ninja Xpress',
            'ID Express'    => 'ID Express',
            'TIKI'          => 'TIKI (REG, ONS, Trucking)',
            'Sentral Cargo' => 'Sentral Cargo (Kargo Udara / Darat)',
            'Lainnya'       => 'Ekspedisi / Mitra Logistik Lainnya'
        ];
    }
}

if (!function_exists('get_expedition_tracking_url')) {
    /**
     * Dapatkan URL pelacakan resi ekspedisi otomatis (CekResi & link direct)
     */
    function get_expedition_tracking_url(?string $courier, ?string $trackingNumber): string
    {
        if (empty($trackingNumber)) {
            return '#';
        }
        $cleanResi = urlencode(trim($trackingNumber));
        return 'https://cekresi.com/?noresi=' . $cleanResi;
    }
}

if (!function_exists('clear_system_settings_cache')) {
    /**
     * Segarkan cache statis system_settings setelah terjadi perubahan nilai di DB
     */
    function clear_system_settings_cache(): void
    {
        get_system_setting('', null, true);
    }
}

if (!function_exists('record_audit_log')) {
    /**
     * Catat jejak aktivitas sensitif ke tabel audit_logs
     */
    function record_audit_log(string $action, string $entityType = 'system', ?int $entityId = null, string $description = ''): void
    {
        try {
            $auditModel = new \App\Models\AuditLogModel();
            $auditModel->record($action, $entityType, $entityId, $description);
        } catch (\Throwable $e) {
            // Abaikan agar tidak mengganggu transaksi utama
        }
    }
}

/* =====================================================================
 * CONTACT & PIC PRIVACY SHIELD HELPERS
 * Nama PT/Perusahaan ditampilkan untuk kepercayaan B2B, sedangkan kontak langsung
 * (No. HP/WA, Email, Nama PIC pribadi, Rekening, NPWP) tetap ditutup total.
 * Superadmin AkuAda tetap melihat seluruh detail lengkap.
 * ===================================================================== */

if (!function_exists('is_admin_session')) {
    function is_admin_session(): bool
    {
        $role = session('user_role') ?: (session('role') ?: '');
        return $role === 'admin';
    }
}

if (!function_exists('mask_vendor_name')) {
    /**
     * Nama tampilan publik untuk Vendor (fallback bila nama PT kosong).
     */
    function mask_vendor_name($vendorCompanyId, ?string $displayName = null): string
    {
        $name = trim((string)$displayName);
        if ($name !== '') {
            return $name;
        }
        $id = (int)$vendorCompanyId;
        if ($id <= 0) {
            return 'Mitra Supplier Terverifikasi AkuAda';
        }
        return 'Mitra Supplier #' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('mask_buyer_name')) {
    /**
     * Nama tampilan publik untuk Corporate Buyer (fallback bila nama PT kosong).
     */
    function mask_buyer_name($buyerCompanyId, ?string $displayName = null): string
    {
        $name = trim((string)$displayName);
        if ($name !== '') {
            return $name;
        }
        $id = (int)$buyerCompanyId;
        if ($id <= 0) {
            return 'Corporate Buyer Terverifikasi';
        }
        return 'Corporate Buyer #' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('mask_vendor_initials')) {
    function mask_vendor_initials($vendorCompanyId): string
    {
        $name = get_company_masked_name($vendorCompanyId, 'vendor');
        $core = trim(preg_replace('/^(?:pt|cv|ud|pd|fa|tbk|koperasi|yayasan)\.?\s+/i', '', $name));
        $words = preg_split('/\s+/', $core) ?: [];
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        $clean = preg_replace('/[^A-Za-z0-9]/', '', $core);
        if (strlen($clean) >= 2) {
            return strtoupper(substr($clean, 0, 2));
        }
        $id = (int)$vendorCompanyId;
        return 'V' . str_pad((string)max(1, $id), 2, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('mask_vendor_pic')) {
    function mask_vendor_pic($vendorCompanyId): string
    {
        return 'Tim Fulfillment Supplier (Kontak via Live Chat)';
    }
}

if (!function_exists('mask_buyer_pic')) {
    function mask_buyer_pic($buyerCompanyId): string
    {
        return 'PIC Procurement Pembeli (Kontak via Live Chat)';
    }
}

if (!function_exists('get_company_masked_name')) {
    /**
     * Ambil nama perusahaan (Nama PT/CV) dari cache DB.
     * Nama PT ditampilkan untuk kepercayaan B2B, sementara kontak & PIC tetap disembunyikan.
     * Jika Admin secara khusus mengisi `public_alias`, alias tersebut diprioritaskan.
     */
    function get_company_masked_name($companyId, string $type = 'vendor'): string
    {
        static $nameCache = [];
        $id = (int)$companyId;
        if ($id <= 0) {
            return $type === 'vendor' ? mask_vendor_name(0) : mask_buyer_name(0);
        }

        $cacheKey = $type . '_' . $id;
        if (isset($nameCache[$cacheKey])) {
            return $nameCache[$cacheKey];
        }

        $displayName = null;
        try {
            $db = \Config\Database::connect();
            $hasAlias = $db->fieldExists('public_alias', 'companies');
            $select = $hasAlias ? 'company_name, public_alias' : 'company_name';
            $row = $db->table('companies')->select($select)->where('id', $id)->get()->getRowArray();
            if ($row) {
                $customAlias = trim((string)($row['public_alias'] ?? ''));
                $realName = trim((string)($row['company_name'] ?? ''));
                $displayName = ($customAlias !== '') ? $customAlias : ($realName !== '' ? $realName : null);
            }
        } catch (\Throwable $e) {
            // Fallback to default label
        }

        $nameCache[$cacheKey] = ($type === 'vendor')
            ? mask_vendor_name($id, $displayName)
            : mask_buyer_name($id, $displayName);

        return $nameCache[$cacheKey];
    }
}

if (!function_exists('get_default_chat_forbidden_keywords')) {
    function get_default_chat_forbidden_keywords(): string
    {
        return implode(', ', [
            'tokopedia', 'tokped', 'toped', 'shopee', 'sopi', 'shopy',
            'bukalapak', 'lazada', 'blibli', 'olx', 'zalora',
            'indotrading', 'ralali', 'monotaro', 'mbiz', 'mbizmarket',
            'padiumkm', 'bhinneka', 'alibaba', 'aliexpress', 'indonetwork',
            'instagram', 'facebook', 'tiktok', 'telegram', 'whatsapp',
            'watsap', 'japri', 'wechat', 'linkedin', 'carousell'
        ]);
    }
}

if (!function_exists('get_portal_sidebar_badges')) {
    /**
     * Hitung angka notifikasi operasional untuk sidebar Admin, Vendor, dan Buyer.
     * Hanya menghitung item aktif yang perlu tindakan operator agar badge otomatis hilang saat selesai.
     */
    function get_portal_sidebar_badges(string $role, int $companyId = 0): array
    {
        static $cache = [];
        $cacheKey = $role . ':' . $companyId;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $badges = [
            'tickets'         => 0,
            'orders'          => 0,
            'debts'           => 0,
            'deliveries'      => 0,
            'settlements'     => 0,
            'payables'        => 0,
            'rfqs'            => 0,
            'vendors_pending' => 0,
            'buyers_pending'  => 0,
            'withdrawals'     => 0,
        ];

        try {
            $db = \Config\Database::connect();
            $hasPpnRemit = $db->tableExists('orders') && $db->fieldExists('ppn_remitted_status', 'orders');

            if ($role === 'admin') {
                if ($db->tableExists('support_tickets')) {
                    $badges['tickets'] = (int)$db->table('support_tickets')
                        ->whereIn('status', ['open', 'in_progress'])
                        ->countAllResults();
                }

                if ($db->tableExists('orders')) {
                    $badges['orders'] = (int)$db->table('orders')
                        ->whereNotIn('order_status', ['completed', 'cancelled'])
                        ->countAllResults();

                    $buyerUnpaid = (int)$db->table('orders')
                        ->where('order_status !=', 'cancelled')
                        ->where('payment_status !=', 'paid')
                        ->countAllResults();

                    $vendorUnpaid = (int)$db->table('orders')
                        ->where('order_status !=', 'cancelled')
                        ->groupStart()
                            ->where('vendor_payout_status !=', 'paid')
                            ->orWhere('vendor_payout_status IS NULL', null, false)
                        ->groupEnd()
                        ->countAllResults();

                    $ppnUnpaid = 0;
                    if ($hasPpnRemit) {
                        $ppnUnpaid = (int)$db->table('orders')
                            ->where('order_status !=', 'cancelled')
                            ->where('ppn_amount >', 0)
                            ->groupStart()
                                ->where('ppn_remitted_status !=', 'paid')
                                ->orWhere('ppn_remitted_status IS NULL', null, false)
                            ->groupEnd()
                            ->countAllResults();
                    }
                    $badges['debts'] = $buyerUnpaid + $vendorUnpaid + $ppnUnpaid;
                }

                if ($db->tableExists('companies')) {
                    $badges['vendors_pending'] = (int)$db->table('companies')
                        ->where('type', 'vendor')
                        ->where('is_verified', 0)
                        ->countAllResults();

                    $badges['buyers_pending'] = (int)$db->table('companies')
                        ->where('type', 'buyer')
                        ->where('is_verified', 0)
                        ->countAllResults();
                }

                if ($db->tableExists('buyer_withdrawals')) {
                    $badges['withdrawals'] = (int)$db->table('buyer_withdrawals')
                        ->where('status', 'pending')
                        ->countAllResults();
                }

                if ($db->tableExists('rfqs')) {
                    $badges['rfqs'] = (int)$db->table('rfqs')
                        ->whereNotIn('status', ['accepted', 'converted', 'rejected', 'closed', 'cancelled'])
                        ->countAllResults();
                }

                if ($db->tableExists('order_returns')) {
                    $badges['returns'] = (int)$db->table('order_returns')
                        ->where('status', 'pending')
                        ->countAllResults();
                }
            } elseif ($role === 'vendor' && $companyId > 0) {
                if ($db->tableExists('support_tickets')) {
                    $badges['tickets'] = (int)$db->table('support_tickets')
                        ->where('company_id', $companyId)
                        ->whereNotIn('status', ['resolved', 'closed'])
                        ->countAllResults();
                }

                if ($db->tableExists('orders')) {
                    $badges['orders'] = (int)$db->table('orders')
                        ->where('vendor_company_id', $companyId)
                        ->whereNotIn('order_status', ['completed', 'cancelled'])
                        ->countAllResults();

                    $badges['deliveries'] = (int)$db->table('orders')
                        ->where('vendor_company_id', $companyId)
                        ->whereIn('order_status', ['packaging', 'shipped'])
                        ->countAllResults();

                    $badges['settlements'] = (int)$db->table('orders')
                        ->where('vendor_company_id', $companyId)
                        ->where('order_status !=', 'cancelled')
                        ->groupStart()
                            ->where('vendor_payout_status !=', 'paid')
                            ->orWhere('vendor_payout_status IS NULL', null, false)
                        ->groupEnd()
                        ->countAllResults();
                }

                if ($db->tableExists('rfqs')) {
                    $badges['rfqs'] = (int)$db->table('rfqs')
                        ->groupStart()
                            ->where('vendor_company_id', $companyId)
                            ->orWhere('vendor_company_id IS NULL', null, false)
                        ->groupEnd()
                        ->whereIn('status', ['open', 'pending', 'review'])
                        ->countAllResults();
                }

                if ($db->tableExists('order_returns')) {
                    $badges['returns'] = (int)$db->table('order_returns')
                        ->where('vendor_company_id', $companyId)
                        ->where('status', 'pending')
                        ->countAllResults();
                }
            } elseif ($role === 'customer' && $companyId > 0) {
                if ($db->tableExists('support_tickets')) {
                    $badges['tickets'] = (int)$db->table('support_tickets')
                        ->where('company_id', $companyId)
                        ->whereNotIn('status', ['resolved', 'closed'])
                        ->countAllResults();
                }

                if ($db->tableExists('orders')) {
                    $badges['orders'] = (int)$db->table('orders')
                        ->where('customer_company_id', $companyId)
                        ->whereNotIn('order_status', ['completed', 'cancelled'])
                        ->countAllResults();

                    $badges['payables'] = (int)$db->table('orders')
                        ->where('customer_company_id', $companyId)
                        ->where('order_status !=', 'cancelled')
                        ->where('payment_status !=', 'paid')
                        ->countAllResults();
                }

                if ($db->tableExists('rfqs')) {
                    $badges['rfqs'] = (int)$db->table('rfqs')
                        ->where('customer_company_id', $companyId)
                        ->whereNotIn('status', ['accepted', 'converted', 'rejected', 'closed', 'cancelled'])
                        ->countAllResults();
                }
            }
        } catch (\Throwable $e) {
            // Keep default 0 counts on error
        }

        return $cache[$cacheKey] = $badges;
    }
}

if (!function_exists('get_akuada_bank_accounts')) {
    /**
     * Ambil daftar rekening bank resmi AkuAda secara dinamis (0..N rekening).
     * Hanya mengembalikan rekening yang benar-benar terisi (nama atau nomor rekening tidak kosong).
     */
    function get_akuada_bank_accounts(): array
    {
        $rawJson = get_system_setting('inv_bank_accounts', null);

        if ($rawJson !== null && trim((string)$rawJson) !== '') {
            $decoded = json_decode((string)$rawJson, true);
            if (is_array($decoded)) {
                $banks = [];
                foreach ($decoded as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $name     = trim((string)($item['name'] ?? ''));
                    $number   = trim((string)($item['number'] ?? ''));
                    $holder   = trim((string)($item['holder'] ?? ''));
                    $currency = trim((string)($item['currency'] ?? 'IDR')) ?: 'IDR';
                    $label    = trim((string)($item['label'] ?? 'Escrow')) ?: 'Escrow';

                    if ($name === '' && $number === '') {
                        continue;
                    }
                    $banks[] = [
                        'name'     => $name !== '' ? $name : 'Rekening Escrow',
                        'number'   => $number,
                        'holder'   => $holder !== '' ? $holder : get_system_setting('app_name', 'AkuAda'),
                        'currency' => $currency,
                        'label'    => $label,
                    ];
                }
                return $banks;
            }
        }

        // Fallback kompatibilitas legacy inv_bank1_* .. inv_bank3_*
        $hasAnyLegacy = (
            get_system_setting('inv_bank1_name', null) !== null ||
            get_system_setting('inv_bank1_number', null) !== null ||
            get_system_setting('inv_bank2_name', null) !== null ||
            get_system_setting('inv_bank2_number', null) !== null ||
            get_system_setting('inv_bank3_name', null) !== null ||
            get_system_setting('inv_bank3_number', null) !== null
        );

        if (!$hasAnyLegacy) {
            return [
                [
                    'name'     => 'Bank Mandiri (Escrow)',
                    'number'   => '122-00-1122334-5',
                    'holder'   => get_system_setting('app_name', 'AkuAda'),
                    'currency' => 'IDR',
                    'label'    => 'Escrow 1',
                ],
            ];
        }

        $banks = [];
        $legacySlots = [
            ['idx' => 1, 'default_label' => 'Escrow 1'],
            ['idx' => 2, 'default_label' => 'Escrow 2'],
            ['idx' => 3, 'default_label' => 'Virtual Account'],
        ];
        foreach ($legacySlots as $slot) {
            $i        = $slot['idx'];
            $name     = trim((string)get_system_setting("inv_bank{$i}_name", ''));
            $number   = trim((string)get_system_setting("inv_bank{$i}_number", ''));
            $holder   = trim((string)get_system_setting("inv_bank{$i}_holder", ''));
            $currency = trim((string)get_system_setting("inv_bank{$i}_currency", 'IDR')) ?: 'IDR';

            if ($name === '' && $number === '') {
                continue;
            }
            $banks[] = [
                'name'     => $name !== '' ? $name : "Rekening #{$i}",
                'number'   => $number,
                'holder'   => $holder !== '' ? $holder : get_system_setting('app_name', 'AkuAda'),
                'currency' => $currency,
                'label'    => $slot['default_label'],
            ];
        }

        return $banks;
    }
}

if (!function_exists('format_akuada_bank_option')) {
    /**
     * Format 1 item rekening bank AkuAda menjadi teks pilihan dropdown/display.
     */
    function format_akuada_bank_option(array $bank): string
    {
        $parts = [];
        if (!empty($bank['name'])) {
            $parts[] = $bank['name'];
        }
        if (!empty($bank['number'])) {
            $parts[] = $bank['number'];
        }
        $str = implode(' - ', $parts);
        if (!empty($bank['holder'])) {
            $str .= ' a/n ' . $bank['holder'];
        }
        return trim($str);
    }
}

if (!function_exists('save_validated_public_upload')) {
    /**
     * Validasi ketat (ekstensi whitelist, MIME server via finfo, batas ukuran, nama acak kriptografis)
     * sebelum menyimpan file upload ke folder public/uploads/{subDir}.
     */
    function save_validated_public_upload($file, string $subDir, string $prefix, array $allowedExts, array $allowedMimes = [], int $maxMb = 5): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }

        // Blokir keras ekstensi berbahaya/executable/XSS
        $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'cgi', 'pl', 'py', 'sh', 'shtml', 'html', 'htm', 'svg', 'js', 'exe', 'bat', 'cmd'];
        $ext = strtolower((string)$file->getClientExtension());
        if ($ext === '' || in_array($ext, $blockedExts, true) || !in_array($ext, $allowedExts, true)) {
            return null;
        }

        if ($file->getSizeByUnit('mb') > $maxMb) {
            return null;
        }

        if (!empty($allowedMimes)) {
            $realMime = strtolower((string)$file->getMimeType());
            if ($realMime === '' || !in_array($realMime, $allowedMimes, true)) {
                return null;
            }
        }

        $safeSubDir = trim(preg_replace('/[^a-zA-Z0-9_\/-]/', '', $subDir), '/');
        $uploadDir  = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $safeSubDir;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $prefix);
        $newName    = $safePrefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $file->move($uploadDir, $newName);

        return 'uploads/' . $safeSubDir . '/' . $newName;
    }
}

if (!function_exists('save_encrypted_kyb_document')) {
    /**
     * Validasi dokumen legalitas KYB (PDF/JPG/PNG/WEBP, maks 5MB, cek MIME asli),
     * enkripsi isinya menggunakan AES-256-CTR + HMAC (CI4 Encrypter), lalu simpan di luar public/
     * (writable/uploads/kyb_encrypted/{folder}/{filename}.enc).
     * Mengembalikan path route aman: secure-docs/kyb/{folder}/{filename}
     */
    function save_encrypted_kyb_document($file, string $folderKey, string $prefix, int $maxMb = 5): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }

        $allowedExts  = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

        $ext = strtolower((string)$file->getClientExtension());
        if (!in_array($ext, $allowedExts, true)) {
            return null;
        }

        if ($file->getSizeByUnit('mb') > $maxMb) {
            return null;
        }

        $realMime = strtolower((string)$file->getMimeType());
        if (!in_array($realMime, $allowedMimes, true)) {
            return null;
        }

        $rawBytes = @file_get_contents($file->getTempName());
        if ($rawBytes === false || $rawBytes === '') {
            return null;
        }

        try {
            $encrypter  = \Config\Services::encrypter();
            $ciphertext = $encrypter->encrypt($rawBytes);
        } catch (\Throwable $e) {
            return null;
        }

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '_', $folderKey) ?: 'general';
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $prefix) ?: 'doc';
        $targetDir  = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'kyb_encrypted' . DIRECTORY_SEPARATOR . $safeFolder;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0750, true);
        }

        $filename = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $written  = file_put_contents($targetDir . DIRECTORY_SEPARATOR . $filename . '.enc', $ciphertext, LOCK_EX);
        if ($written === false) {
            return null;
        }

        return 'secure-docs/kyb/' . $safeFolder . '/' . $filename;
    }
}

if (!function_exists('resolve_upload_url')) {
    /**
     * Ubah path file upload (relatif seperti `uploads/payments/abc.jpg` maupun URL lama
     * seperti `http://localhost:8080/uploads/payments/abc.jpg`) menjadi URL aktif sesuai base_url saat ini.
     */
    function resolve_upload_url(?string $rawPath): string
    {
        $val = trim((string)$rawPath);
        if ($val === '') {
            return '';
        }
        // Jika URL absolut lama menunjuk ke /uploads/... pada domain lokal/lama, normalisasi ke domain aktif
        if (preg_match('#^https?://[^/]+/(uploads/.+)$#i', $val, $m)) {
            return base_url($m[1]);
        }
        if (preg_match('#^https?://#i', $val)) {
            return $val;
        }
        return base_url(ltrim($val, '/'));
    }
}

if (!function_exists('upload_file_exists')) {
    /**
     * Periksa apakah file upload lokal masih ada secara fisik di folder public/uploads/.
     * Untuk URL eksternal non-uploads (mis. Google Drive), dianggap valid/true.
     */
    function upload_file_exists(?string $rawPath): bool
    {
        $val = trim((string)$rawPath);
        if ($val === '') {
            return false;
        }
        $rel = null;
        if (preg_match('#^https?://[^/]+/(uploads/.+)$#i', $val, $m)) {
            $rel = $m[1];
        } elseif (!preg_match('#^https?://#i', $val)) {
            $rel = ltrim($val, '/');
        } else {
            return true; // URL eksternal valid
        }

        if (str_starts_with($rel, 'secure-docs/')) {
            return true;
        }
        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        return is_file($fullPath);
    }
}


