<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    
    <!-- Welcome Header Card -->
    <div class="bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-900 rounded-2xl p-6 text-white shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="space-y-1 max-w-3xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-purple-500/30 text-purple-200 text-[11px] font-bold border border-purple-400/30 uppercase tracking-wider">Superadmin Platform</span>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-semibold border border-emerald-400/30">Sistem Aktif & Terpantau</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">Dashboard Pengawasan Ekosistem B2B AkuAda</h1>
            <p class="text-xs text-purple-200 leading-relaxed">
                Pemantauan real-time transaksi purchase order (PO) korporat, penerbitan faktur pajak e-Faktur PPN <?= esc(format_tax_rate()) ?>, dan fasilitas plafon kredit TOP.
            </p>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0 self-start md:self-auto">
            <a href="<?= base_url('admin/settings') ?>" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[18px]">tune</span>
                <span>Pengaturan Sistem & Pajak</span>
            </a>
        </div>
    </div>

    <!-- Metric Cards Grid - Fully responsive, no text clipping -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
        <!-- Card 1: GMV -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs text-slate-500 font-semibold">Total GMV Pengadaan</span>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-xl">account_balance_wallet</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-lg font-black text-slate-900 font-mono tracking-tight break-words"><?= format_rupiah($totalGmv) ?></div>
                <div class="flex items-center gap-1 text-[11px] text-emerald-600 font-bold">
                    <span class="material-symbols-outlined text-[14px]">trending_up</span>
                    <span>Volume Belanja B2B</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Fee Platform AkuAda -->
        <div class="bg-gradient-to-br from-emerald-50/70 via-white to-purple-50/50 rounded-2xl p-5 border-2 border-emerald-300 shadow-sm flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs text-emerald-950 font-bold">Fee Platform AkuAda</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                    <span class="material-symbols-outlined text-xl">monetization_on</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-lg font-black text-emerald-900 font-mono tracking-tight break-words"><?= format_rupiah($totalPlatformFee) ?></div>
                <div class="text-[11px] text-purple-800 font-semibold">
                    Komisi Kesepakatan PKS Vendor
                </div>
            </div>
        </div>

        <!-- Card 3: Purchase Orders -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs text-slate-500 font-semibold">Purchase Order (PO)</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-xl">receipt_long</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-lg font-black text-slate-900 font-mono tracking-tight"><?= $totalOrders ?> Transaksi</div>
                <div class="text-[11px] text-blue-600 font-semibold">
                    Terhubung e-Faktur & BAST
                </div>
            </div>
        </div>

        <!-- Card 4: Corporate Buyers -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs text-slate-500 font-semibold">Corporate Buyers</span>
                <div class="w-10 h-10 rounded-xl bg-pink-50 text-pink-600 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-xl">corporate_fare</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-lg font-black text-slate-900 font-mono tracking-tight"><?= $totalBuyers ?> Perusahaan</div>
                <div class="text-[11px] text-pink-600 font-semibold">
                    Fasilitas TOP Plafon Aktif
                </div>
            </div>
        </div>

        <!-- Card 5: Vendors -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs text-slate-500 font-semibold">Mitra Supplier</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-xl">store</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-lg font-black text-slate-900 font-mono tracking-tight"><?= $totalVendors ?> Vendor</div>
                <div class="text-[11px] text-slate-500 break-words font-medium">
                    Hak Vendor: <span class="text-slate-800 font-bold"><?= format_rupiah($totalVendorPayout) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Perhitungan Laba Bersih AkuAda (Net Platform Margin) -->
    <?php
        $isNetPositive = ($netPlatformProfit >= 0);
        $basisLabel    = ($feeCalcBasis === 'gross') ? 'Gross (DPP + PPN)' : 'DPP (Subtotal Barang)';
    ?>
    <div class="bg-white rounded-2xl border <?= $isNetPositive ? 'border-emerald-200' : 'border-rose-300' ?> shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl <?= $isNetPositive ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' ?> flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[22px]">calculate</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-black tracking-tight text-white">Ringkasan Laba Bersih AkuAda (Net Margin Platform)</h2>
                        <span class="px-2 py-0.5 rounded-full bg-white/10 text-purple-200 text-[10px] font-bold border border-white/15">
                            Basis Fee: <?= esc($basisLabel) ?>
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-300 mt-0.5">
                        Alur perhitungan otomatis: Total Transaksi &times; % Fee Platform &minus; Total Cashback Buyer = Laba Bersih AkuAda.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <a href="<?= base_url('admin/settings') ?>" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-white text-[11px] font-bold transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px]">percent</span>
                    <span>Atur % Fee &amp; Cashback</span>
                </a>
                <a href="<?= base_url('admin/accounting/income-statement') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition flex items-center gap-1 shadow-xs">
                    <span class="material-symbols-outlined text-[15px]">monitoring</span>
                    <span>Laporan R/L</span>
                </a>
            </div>
        </div>

        <div class="p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-11 gap-3 items-stretch">
                <!-- Step 1: Basis Transaksi x % Fee -->
                <div class="xl:col-span-3 p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">1. Transaksi &times; % Fee</span>
                        <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 text-[10px] font-black font-mono">
                            &times; <?= number_format($effectiveFeePercent, 2, ',', '.') ?>%
                        </span>
                    </div>
                    <div class="text-lg font-black text-slate-900 font-mono tracking-tight break-words">
                        <?= format_rupiah($feeBasisAmount) ?>
                    </div>
                    <div class="mt-2 pt-2 border-t border-slate-200/80 text-[11px] text-slate-500 space-y-0.5">
                        <div class="flex justify-between">
                            <span>Basis <?= esc($feeCalcBasis === 'gross' ? 'Gross' : 'DPP') ?>:</span>
                            <span class="font-mono font-bold text-slate-700"><?= format_rupiah($feeBasisAmount) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total GMV (incl. PPN):</span>
                            <span class="font-mono font-semibold text-slate-600"><?= format_rupiah($totalGmv) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Operator = -->
                <div class="hidden xl:flex xl:col-span-1 items-center justify-center">
                    <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-slate-500 font-black text-base flex items-center justify-center">=</div>
                </div>

                <!-- Step 2: Total Fee Platform -->
                <div class="xl:col-span-2 p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">2. Fee Platform</span>
                        <span class="material-symbols-outlined text-[16px] text-emerald-600">add_circle</span>
                    </div>
                    <div class="text-lg font-black text-emerald-800 font-mono tracking-tight break-words">
                        <?= format_rupiah($totalPlatformFee) ?>
                    </div>
                    <div class="mt-2 pt-2 border-t border-emerald-200/70 text-[11px] text-emerald-800/90">
                        Tarif rata-rata <strong class="font-mono"><?= number_format($effectiveFeePercent, 2, ',', '.') ?>%</strong> dari <?= esc($feeCalcBasis === 'gross' ? 'Gross' : 'DPP') ?> (default <?= number_format($defaultFeeRate, 1, ',', '.') ?>%).
                    </div>
                </div>

                <!-- Operator - -->
                <div class="hidden xl:flex xl:col-span-1 items-center justify-center">
                    <div class="w-8 h-8 rounded-full bg-rose-50 border border-rose-200 text-rose-600 font-black text-lg flex items-center justify-center">&minus;</div>
                </div>

                <!-- Step 3: Total Cashback Buyer -->
                <div class="xl:col-span-2 p-4 rounded-xl bg-pink-50/70 border border-pink-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-pink-950">3. Cashback Buyer</span>
                        <span class="px-1.5 py-0.5 rounded bg-pink-100 text-pink-800 text-[10px] font-black font-mono">
                            <?= number_format($effectiveCbPercent, 2, ',', '.') ?>%
                        </span>
                    </div>
                    <div class="text-lg font-black text-rose-700 font-mono tracking-tight break-words">
                        &minus; <?= format_rupiah($totalBuyerCashback) ?>
                    </div>
                    <div class="mt-2 pt-2 border-t border-pink-200/70 text-[10px] text-pink-900 space-y-0.5">
                        <div class="flex justify-between">
                            <span>Sudah Cair:</span>
                            <span class="font-mono font-bold"><?= format_rupiah($totalCashbackAwarded) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Estimasi Berjalan:</span>
                            <span class="font-mono font-semibold"><?= format_rupiah($totalCashbackPending) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Laba Bersih AkuAda -->
                <div class="xl:col-span-2 p-4 rounded-xl <?= $isNetPositive ? 'bg-gradient-to-br from-emerald-600 to-teal-700 text-white border border-emerald-500' : 'bg-gradient-to-br from-rose-600 to-red-700 text-white border border-rose-500' ?> shadow-md flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-white/90">Laba Bersih</span>
                        <span class="material-symbols-outlined text-[18px] text-white/90"><?= $isNetPositive ? 'trending_up' : 'warning' ?></span>
                    </div>
                    <div class="text-xl font-black text-white font-mono tracking-tight break-words">
                        <?= ($netPlatformProfit < 0 ? '-' : '') . format_rupiah(abs($netPlatformProfit)) ?>
                    </div>
                    <div class="mt-2 pt-2 border-t border-white/20 text-[10px] text-white/90 space-y-0.5">
                        <div class="flex justify-between">
                            <span>Margin vs GMV:</span>
                            <strong class="font-mono"><?= number_format($netMarginVsGmv, 2, ',', '.') ?>%</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Margin vs <?= esc($feeCalcBasis === 'gross' ? 'Gross' : 'DPP') ?>:</span>
                            <strong class="font-mono"><?= number_format($netMarginVsBasis, 2, ',', '.') ?>%</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Retensi Fee:</span>
                            <strong class="font-mono"><?= number_format($netMarginVsFee, 1, ',', '.') ?>%</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formula Bar -->
            <div class="mt-3 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                <div class="flex flex-wrap items-center gap-1.5 font-mono">
                    <span class="font-sans font-bold text-slate-700">Rumus:</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-800 font-semibold"><?= format_rupiah($feeBasisAmount) ?> &times; <?= number_format($effectiveFeePercent, 2, ',', '.') ?>%</span>
                    <span>=</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold"><?= format_rupiah($totalPlatformFee) ?></span>
                    <span>&minus;</span>
                    <span class="px-2 py-0.5 rounded bg-pink-50 border border-pink-200 text-rose-700 font-bold"><?= format_rupiah($totalBuyerCashback) ?></span>
                    <span>=</span>
                    <span class="px-2 py-0.5 rounded <?= $isNetPositive ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' ?> font-black"><?= ($netPlatformProfit < 0 ? '-' : '') . format_rupiah(abs($netPlatformProfit)) ?></span>
                </div>
                <?php if (!$isNetPositive): ?>
                    <span class="text-rose-700 font-bold flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">warning</span>
                        Perhatian: Total cashback buyer melebihi fee platform!
                    </span>
                <?php else: ?>
                    <span class="text-slate-500">Hanya menghitung PO aktif &amp; selesai (tidak termasuk PO batal).</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Daftar Perhitungan Laba Bersih per Transaksi -->
        <div class="border-t border-slate-200/80">
            <div class="px-6 py-3 bg-slate-50/80 border-b border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px] text-purple-700">receipt_long</span>
                    <span class="text-xs font-extrabold text-slate-800">Rincian Fee &amp; Laba Bersih per Transaksi</span>
                    <span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">
                        <?= count($marginOrders ?? []) ?> Transaksi
                    </span>
                </div>
                <span class="text-[11px] text-slate-500">Setiap baris menampilkan: Basis Transaksi &times; % Fee &minus; Cashback Buyer = Laba Bersih AkuAda</span>
            </div>

            <div class="w-full overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">No. PO &amp; Pihak</th>
                            <th class="px-4 py-3 text-right">Total Transaksi (<?= esc($feeCalcBasis === 'gross' ? 'Gross' : 'DPP') ?>)</th>
                            <th class="px-4 py-3 text-right">Fee Platform (%)</th>
                            <th class="px-4 py-3 text-right">Cashback Buyer (%)</th>
                            <th class="px-4 py-3 text-right">Laba Bersih AkuAda</th>
                            <th class="px-4 py-3 text-center">Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php if (empty($marginOrders)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                    Belum ada transaksi aktif untuk dihitung.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($marginOrders as $mo): ?>
                                <?php
                                    $moSub   = (float)($mo['subtotal'] ?? 0);
                                    $moPpn   = (float)($mo['ppn_amount'] ?? 0);
                                    $moGmv   = (float)($mo['total_amount'] ?? 0);
                                    $moBasis = ($feeCalcBasis === 'gross') ? ($moSub + $moPpn) : $moSub;
                                    $moFee   = (float)($mo['total_vendor_fee'] ?? 0);
                                    $moFeePct = $moBasis > 0 ? round(($moFee / $moBasis) * 100, 2) : 0;
                                    $moCb    = (float)($mo['cashback_amount'] ?? 0);
                                    $moCbPct = (float)($mo['cashback_percent'] ?? ($moGmv > 0 ? round(($moCb / $moGmv) * 100, 2) : 0));
                                    $moNet   = $moFee - $moCb;
                                    $moNetPct = $moGmv > 0 ? round(($moNet / $moGmv) * 100, 2) : 0;
                                    $moPaid  = (($mo['payment_status'] ?? '') === 'paid');
                                    $moCbAwarded = !empty($mo['is_cashback_awarded']);
                                ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 align-middle">
                                        <a href="<?= base_url('admin/orders/' . $mo['id']) ?>" class="font-mono font-bold text-purple-700 hover:underline text-xs block">
                                            <?= esc($mo['po_number'] ?? $mo['order_number']) ?>
                                        </a>
                                        <div class="text-[11px] text-slate-600 mt-0.5 truncate max-w-xs" title="<?= esc(($mo['buyer_name'] ?? '-') . ' ← ' . ($mo['vendor_name'] ?? '-')) ?>">
                                            <strong class="text-slate-800"><?= esc($mo['buyer_name'] ?? '-') ?></strong>
                                            <span class="text-slate-400">&larr;</span>
                                            <span><?= esc($mo['vendor_name'] ?? '-') ?></span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-mono"><?= date('d/m/Y H:i', strtotime($mo['created_at'])) ?></span>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-right font-mono">
                                        <div class="font-bold text-slate-900"><?= format_rupiah($moBasis) ?></div>
                                        <div class="text-[10px] text-slate-400">GMV: <?= format_rupiah($moGmv) ?></div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-right font-mono">
                                        <div class="font-bold text-emerald-700">+ <?= format_rupiah($moFee) ?></div>
                                        <div class="text-[10px] text-emerald-600 font-semibold">&times; <?= number_format($moFeePct, 2, ',', '.') ?>%</div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-right font-mono">
                                        <div class="font-bold text-rose-600">&minus; <?= format_rupiah($moCb) ?></div>
                                        <div class="text-[10px] text-slate-500">
                                            <?= number_format($moCbPct, 2, ',', '.') ?>%
                                            &middot;
                                            <span class="<?= $moCbAwarded ? 'text-emerald-600 font-bold' : 'text-amber-600 font-semibold' ?>">
                                                <?= $moCbAwarded ? 'Cair' : 'Estimasi' ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-right font-mono">
                                        <div class="inline-flex flex-col items-end">
                                            <span class="px-2 py-0.5 rounded-lg font-black text-xs <?= $moNet >= 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
                                                <?= ($moNet < 0 ? '-' : '') . format_rupiah(abs($moNet)) ?>
                                            </span>
                                            <span class="text-[10px] text-slate-500 mt-0.5">Margin <?= number_format($moNetPct, 2, ',', '.') ?>% GMV</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-center">
                                        <?php if ($moPaid): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Lunas</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Belum Lunas</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($marginOrders)): ?>
                        <tfoot class="bg-slate-900 text-white font-mono text-xs">
                            <tr>
                                <td class="px-4 py-3 font-sans font-extrabold uppercase tracking-wider text-[11px]">
                                    Total Keseluruhan (<?= count($marginOrders) ?> PO)
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="font-bold"><?= format_rupiah($feeBasisAmount) ?></div>
                                    <div class="text-[10px] text-slate-300">GMV: <?= format_rupiah($totalGmv) ?></div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="font-bold text-emerald-300">+ <?= format_rupiah($totalPlatformFee) ?></div>
                                    <div class="text-[10px] text-emerald-200/80">Avg <?= number_format($effectiveFeePercent, 2, ',', '.') ?>%</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="font-bold text-rose-300">&minus; <?= format_rupiah($totalBuyerCashback) ?></div>
                                    <div class="text-[10px] text-rose-200/80">Avg <?= number_format($effectiveCbPercent, 2, ',', '.') ?>%</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="font-black text-sm <?= $isNetPositive ? 'text-emerald-300' : 'text-rose-300' ?>">
                                        <?= ($netPlatformProfit < 0 ? '-' : '') . format_rupiah(abs($netPlatformProfit)) ?>
                                    </div>
                                    <div class="text-[10px] text-slate-300"><?= number_format($netMarginVsGmv, 2, ',', '.') ?>% GMV</div>
                                </td>
                                <td class="px-4 py-3 text-center font-sans text-[10px] text-slate-300">Net</td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table Card - No Horizontal Scroll -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Purchase Order (PO) Terbaru Masuk</h3>
                    <p class="text-[11px] text-slate-500">Daftar PO yang diterbitkan corporate buyer kepada mitra vendor resmi.</p>
                </div>
            </div>
            <a href="<?= base_url('admin/transactions') ?>" class="text-xs font-bold text-purple-700 hover:text-purple-900 transition flex items-center gap-1 self-start sm:self-auto">
                <span>Lihat Semua Transaksi</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

        <div class="w-full">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">No. PO & Tanggal</th>
                        <th class="px-4 py-3.5">Pihak Transaksi (Buyer & Vendor)</th>
                        <th class="px-4 py-3.5 text-right">Nilai Tagihan & Fee</th>
                        <th class="px-4 py-3.5 text-center">Status & Bayar</th>
                        <th class="px-4 py-3.5 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php if (empty($recentOrders)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                Belum ada pesanan terbaru saat ini.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($recentOrders as $ord): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- PO & Date -->
                            <td class="px-4 py-3.5 align-middle">
                                <a href="<?= base_url('admin/orders/' . $ord['id']) ?>" 
                                   class="font-mono font-bold text-purple-700 hover:text-purple-900 hover:underline block text-xs">
                                    <?= esc($ord['po_number'] ?? $ord['order_number']) ?>
                                </a>
                                <span class="text-[11px] text-slate-400 font-mono block mt-0.5"><?= date('d/m/Y H:i', strtotime($ord['created_at'])) ?></span>
                            </td>

                            <!-- Buyer & Vendor -->
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-bold text-slate-900 leading-snug"><?= esc($ord['buyer_name']) ?></div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400">store</span>
                                    <span>Penyedia: <strong class="text-slate-700"><?= esc($ord['vendor_name']) ?></strong></span>
                                </div>
                            </td>

                            <!-- Total & Fee -->
                            <?php
                                $ordFee = (float)($ord['total_vendor_fee'] ?? 0);
                                $ordCb  = (float)($ord['cashback_amount'] ?? 0);
                                $ordNet = $ordFee - $ordCb;
                            ?>
                            <td class="px-4 py-3.5 align-middle text-right font-mono">
                                <div class="font-black text-slate-900 text-sm"><?= format_rupiah($ord['total_amount']) ?></div>
                                <div class="text-[10px] text-emerald-700 font-semibold mt-0.5">
                                    Fee: <?= format_rupiah($ordFee) ?>
                                    <?php if ($ordCb > 0): ?>
                                        <span class="text-rose-600">&minus; CB: <?= format_rupiah($ordCb) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[10px] <?= $ordNet >= 0 ? 'text-purple-800' : 'text-rose-700' ?> font-black">
                                    Net AkuAda: <?= ($ordNet < 0 ? '-' : '') . format_rupiah(abs($ordNet)) ?>
                                </div>
                            </td>

                            <!-- Status & Payment -->
                            <td class="px-4 py-3.5 align-middle text-center">
                                <div class="inline-flex flex-col items-center gap-1">
                                    <?= badge_order_status($ord['order_status']) ?>
                                    <span class="text-[10px] text-slate-500 font-medium"><?= badge_payment_method($ord['payment_method']) ?></span>
                                </div>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-3.5 align-middle text-center">
                                <a href="<?= base_url('admin/orders/' . $ord['id']) ?>" 
                                   class="px-3 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold transition inline-flex items-center gap-1 border border-purple-200"
                                   title="Buka Lembar Kerja Detail PO">
                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
