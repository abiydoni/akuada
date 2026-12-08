<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<?php
    $isNetPositive = ($netPlatformProfit >= 0);
    $basisLabel    = ($feeCalcBasis === 'gross') ? 'Gross (DPP + PPN)' : 'DPP (Subtotal Barang)';
    $basisShort    = ($feeCalcBasis === 'gross') ? 'Gross' : 'DPP';
?>

<div class="space-y-6">

    <!-- Page Header -->
    <div class="bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 rounded-2xl p-6 text-white shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1 max-w-3xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold border border-emerald-400/30 uppercase tracking-wider">Audit Margin Platform</span>
                <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-purple-200 text-[10px] font-bold border border-white/15">
                    Basis Fee: <?= esc($basisLabel) ?> &middot; Basis Cashback: DPP Barang
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">Kroscek Pendapatan &amp; Laba Bersih AkuAda</h1>
            <p class="text-xs text-slate-300 leading-relaxed">
                Rekonsiliasi utuh aliran dana: <strong>Buyer bayar (DPP + PPN + Ongkir)</strong> &rarr; <strong>Hak Vendor (DPP &minus; Fee)</strong> &rarr; <strong>Fee AkuAda &minus; Cashback Buyer (dari DPP) = Laba Bersih AkuAda</strong>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto print:hidden">
            <a href="<?= base_url('admin/settings') ?>" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">percent</span>
                <span>Atur % Fee &amp; Cashback</span>
            </a>
            <a href="<?= base_url('admin/accounting/income-statement') ?>" class="px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[16px]">monitoring</span>
                <span>Laporan R/L</span>
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Cetak</span>
            </button>
        </div>
    </div>

    <!-- Compact 4-Step Formula Summary -->
    <div class="bg-white rounded-2xl border <?= $isNetPositive ? 'border-emerald-200' : 'border-rose-300' ?> shadow-sm p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-11 gap-3 items-stretch">
            <!-- 1. DPP & Rincian Bayar Buyer -->
            <div class="xl:col-span-3 p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">1. DPP (Harga Barang)</span>
                    <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 text-[10px] font-black font-mono">
                        &times; <?= number_format($effectiveFeePercent, 2, ',', '.') ?>%
                    </span>
                </div>
                <div class="text-lg font-black text-slate-900 font-mono tracking-tight break-words">
                    <?= format_rupiah($totalSubtotal) ?>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-200/80 text-[10px] text-slate-600 space-y-0.5 font-mono">
                    <div class="flex justify-between">
                        <span class="font-sans text-slate-500">+ PPN <?= esc(format_tax_rate()) ?>:</span>
                        <span><?= format_rupiah($totalPpn) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-sans text-slate-500">+ Ongkir:</span>
                        <span><?= format_rupiah($totalShipping) ?></span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-slate-200 font-bold text-slate-800">
                        <span class="font-sans">Total Dibayar Buyer:</span>
                        <span><?= format_rupiah($totalGmv) ?></span>
                    </div>
                    <div class="flex justify-between text-indigo-700 font-bold">
                        <span class="font-sans">Hak Vendor (+ Ongkir):</span>
                        <span><?= format_rupiah($totalVendorPayout + $totalShipping) ?></span>
                    </div>
                </div>
            </div>

            <!-- = -->
            <div class="hidden xl:flex xl:col-span-1 items-center justify-center">
                <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-slate-500 font-black text-base flex items-center justify-center">=</div>
            </div>

            <!-- 2. Fee Platform -->
            <div class="xl:col-span-2 p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-1 mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">2. Fee Platform</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black font-mono">
                        <?= number_format($effectiveFeePercent, 2, ',', '.') ?>%
                    </span>
                </div>
                <div class="text-lg font-black text-emerald-800 font-mono tracking-tight break-words">
                    <?= format_rupiah($totalPlatformFee) ?>
                </div>
                <div class="mt-2 pt-2 border-t border-emerald-200/70 text-[10px] text-emerald-900/90 leading-relaxed">
                    Dipotong dari DPP Vendor (<strong class="font-mono"><?= format_rupiah($totalSubtotal) ?> &minus; <?= format_rupiah($totalPlatformFee) ?> = <?= format_rupiah($totalVendorPayout) ?></strong>).
                </div>
            </div>

            <!-- - -->
            <div class="hidden xl:flex xl:col-span-1 items-center justify-center">
                <div class="w-8 h-8 rounded-full bg-rose-50 border border-rose-200 text-rose-600 font-black text-lg flex items-center justify-center">&minus;</div>
            </div>

            <!-- 3. Cashback Buyer -->
            <div class="xl:col-span-2 p-4 rounded-xl bg-pink-50/70 border border-pink-200 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-1 mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-pink-950">3. Cashback Buyer</span>
                    <span class="px-1.5 py-0.5 rounded bg-pink-100 text-pink-800 text-[10px] font-black font-mono">
                        <?= number_format($effectiveCbPercent, 2, ',', '.') ?>% DPP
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
                        <span>Estimasi Belum Lunas:</span>
                        <span class="font-mono font-semibold"><?= format_rupiah($totalCashbackPending) ?></span>
                    </div>
                </div>
            </div>

            <!-- 4. Laba Bersih -->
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
                        <span>Net % dari DPP:</span>
                        <strong class="font-mono"><?= number_format($netMarginVsDpp, 2, ',', '.') ?>%</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Net % dari GMV:</span>
                        <strong class="font-mono"><?= number_format($netMarginVsGmv, 2, ',', '.') ?>%</strong>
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
                <span class="px-2 py-0.5 rounded bg-pink-50 border border-pink-200 text-rose-700 font-bold"><?= format_rupiah($totalBuyerCashback) ?> (<?= number_format($effectiveCbPercent, 2, ',', '.') ?>% DPP)</span>
                <span>=</span>
                <span class="px-2 py-0.5 rounded <?= $isNetPositive ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' ?> font-black"><?= ($netPlatformProfit < 0 ? '-' : '') . format_rupiah(abs($netPlatformProfit)) ?> (<?= number_format($netMarginVsDpp, 2, ',', '.') ?>% DPP)</span>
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

    <!-- Filter Bar -->
    <form method="GET" action="<?= base_url('admin/platform-revenue') ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 print:hidden">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cari No. PO / Buyer / Vendor</label>
                <input type="text" name="q" value="<?= esc($search) ?>" placeholder="Contoh: PO/CORP/... atau nama PT"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Pembayaran</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
                    <option value="all" <?= $paymentFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Lunas (Paid)</option>
                    <option value="unpaid" <?= $paymentFilter === 'unpaid' ? 'selected' : '' ?>>Belum Lunas</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="<?= esc($dateFrom) ?>"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="<?= esc($dateTo) ?>"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
            </div>
            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition shadow-xs">
                    Filter
                </button>
                <a href="<?= base_url('admin/platform-revenue') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- Main Cross-Check Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Kroscek Pendapatan AkuAda per Transaksi</h2>
                    <p class="text-[11px] text-slate-500">Menampilkan aliran dana lengkap: DPP + PPN + Ongkir (Total Buyer), Hak Vendor, Fee Platform, Cashback Buyer, hingga Laba Bersih AkuAda.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-purple-50 text-purple-800 border border-purple-200 text-xs font-bold">
                <?= count($orders) ?> Transaksi Ditampilkan
            </span>
        </div>

        <div class="akuada-table-scroll">
            <table class="w-full min-w-[1140px] text-xs text-left border-collapse">
                <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3.5 w-8 text-center">#</th>
                        <th class="px-3 py-3.5">No. PO &amp; Pihak</th>
                        <th class="px-3 py-3.5 text-right">DPP &amp; Total Buyer</th>
                        <th class="px-3 py-3.5 text-right">Hak Vendor</th>
                        <th class="px-3 py-3.5 text-right">Fee Platform</th>
                        <th class="px-3 py-3.5 text-right">Cashback Buyer</th>
                        <th class="px-3 py-3.5 text-right">Laba Bersih AkuAda</th>
                        <th class="px-3 py-3.5 text-center">Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada transaksi yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $idx => $mo): ?>
                            <?php
                                $moSub       = (float)($mo['subtotal'] ?? 0);
                                $moPpn       = (float)($mo['ppn_amount'] ?? 0);
                                $moShip      = (float)($mo['shipping_amount'] ?? 0);
                                $moGmv       = (float)($mo['total_amount'] ?? 0);
                                $moBasis     = ($feeCalcBasis === 'gross') ? ($moSub + $moPpn) : $moSub;
                                $moFee       = (float)($mo['total_vendor_fee'] ?? 0);
                                $moVNet      = (float)($mo['vendor_net_payout'] ?? max(0, $moSub - $moFee));
                                $moFeePct    = $moBasis > 0 ? round(($moFee / $moBasis) * 100, 2) : 0;
                                $moCb        = (float)($mo['cashback_amount'] ?? 0);
                                $moCbPct     = $moSub > 0 ? round(($moCb / $moSub) * 100, 2) : (float)($mo['cashback_percent'] ?? 0);
                                $moNet       = $moFee - $moCb;
                                $moNetDppPct = $moSub > 0 ? round(($moNet / $moSub) * 100, 2) : 0;
                                $moPaid      = (($mo['payment_status'] ?? '') === 'paid');
                                $moCbAwarded = !empty($mo['is_cashback_awarded']);
                            ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-3 py-3.5 align-top text-center font-mono text-slate-400 font-bold"><?= $idx + 1 ?></td>
                                <td class="px-3 py-3.5 align-top">
                                    <a href="<?= base_url('admin/orders/' . $mo['id']) ?>" class="font-mono font-bold text-purple-700 hover:text-purple-900 hover:underline block text-xs">
                                        <?= esc($mo['po_number'] ?? $mo['order_number']) ?>
                                    </a>
                                    <div class="font-bold text-slate-900 text-[11px] mt-0.5 leading-snug"><?= esc($mo['buyer_name'] ?? '-') ?></div>
                                    <div class="text-[10px] text-slate-500 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px] text-slate-400">store</span>
                                        <span><?= esc($mo['vendor_name'] ?? '-') ?></span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-mono block mt-0.5"><?= date('d/m/Y H:i', strtotime($mo['created_at'])) ?></span>
                                </td>
                                <td class="px-3 py-3.5 align-top text-right font-mono">
                                    <div class="font-black text-slate-900">DPP: <?= format_rupiah($moSub) ?></div>
                                    <div class="text-[10px] text-blue-600">+ PPN: <?= format_rupiah($moPpn) ?></div>
                                    <?php if ($moShip > 0): ?>
                                        <div class="text-[10px] text-slate-500">+ Ongkir: <?= format_rupiah($moShip) ?></div>
                                    <?php endif; ?>
                                    <div class="text-[10px] text-slate-700 font-bold border-t border-slate-100 pt-0.5 mt-0.5">Buyer: <?= format_rupiah($moGmv) ?></div>
                                </td>
                                <td class="px-3 py-3.5 align-top text-right font-mono">
                                    <div class="font-bold text-indigo-800"><?= format_rupiah($moVNet) ?></div>
                                    <div class="text-[10px] text-slate-400">DPP &minus; Fee</div>
                                    <?php if ($moShip > 0): ?>
                                        <div class="text-[10px] text-indigo-600 font-semibold">+ Ongkir: <?= format_rupiah($moShip) ?></div>
                                        <div class="text-[10px] text-indigo-900 font-bold border-t border-slate-100 pt-0.5 mt-0.5">Total: <?= format_rupiah($moVNet + $moShip) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3.5 align-top text-right font-mono">
                                    <div class="font-bold text-emerald-700">+ <?= format_rupiah($moFee) ?></div>
                                    <div class="text-[10px] text-emerald-600 font-semibold"><?= number_format($moFeePct, 2, ',', '.') ?>% <?= esc($basisShort) ?></div>
                                </td>
                                <td class="px-3 py-3.5 align-top text-right font-mono">
                                    <div class="font-bold text-rose-600">&minus; <?= format_rupiah($moCb) ?></div>
                                    <div class="text-[10px] text-slate-500">
                                        <?= number_format($moCbPct, 2, ',', '.') ?>% DPP
                                        &middot;
                                        <span class="<?= $moCbAwarded ? 'text-emerald-600 font-bold' : 'text-amber-600 font-semibold' ?>">
                                            <?= $moCbAwarded ? 'Cair' : 'Estimasi' ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 align-top text-right font-mono">
                                    <div class="inline-flex flex-col items-end">
                                        <span class="px-2.5 py-0.5 rounded-lg font-black text-xs <?= $moNet >= 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
                                            <?= ($moNet < 0 ? '-' : '') . format_rupiah(abs($moNet)) ?>
                                        </span>
                                        <span class="text-[10px] text-slate-500 mt-0.5"><?= number_format($moNetDppPct, 2, ',', '.') ?>% DPP</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 align-top text-center">
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <?php if ($moPaid): ?>
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200">Lunas</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-200">Belum Lunas</span>
                                        <?php endif; ?>
                                        <span class="text-[10px] text-slate-400"><?= badge_payment_method($mo['payment_method']) ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($orders)): ?>
                    <tfoot class="bg-slate-900 text-white font-mono text-xs">
                        <tr>
                            <td colspan="2" class="px-3 py-3.5 font-sans font-extrabold uppercase tracking-wider text-[11px]">
                                Total Keseluruhan (<?= count($orders) ?> PO)
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="font-bold">DPP: <?= format_rupiah($totalSubtotal) ?></div>
                                <div class="text-[10px] text-slate-300">Buyer: <?= format_rupiah($totalGmv) ?></div>
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="font-bold text-indigo-300"><?= format_rupiah($totalVendorPayout) ?></div>
                                <?php if ($totalShipping > 0): ?>
                                    <div class="text-[10px] text-indigo-200">+ Ongkir: <?= format_rupiah($totalShipping) ?></div>
                                <?php else: ?>
                                    <div class="text-[10px] text-slate-300">Hak Vendor</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="font-bold text-emerald-300">+ <?= format_rupiah($totalPlatformFee) ?></div>
                                <div class="text-[10px] text-emerald-200/80"><?= number_format($effectiveFeePercent, 2, ',', '.') ?>% <?= esc($basisShort) ?></div>
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="font-bold text-rose-300">&minus; <?= format_rupiah($totalBuyerCashback) ?></div>
                                <div class="text-[10px] text-rose-200/80"><?= number_format($effectiveCbPercent, 2, ',', '.') ?>% DPP</div>
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="font-black text-sm <?= $isNetPositive ? 'text-emerald-300' : 'text-rose-300' ?>">
                                    <?= ($netPlatformProfit < 0 ? '-' : '') . format_rupiah(abs($netPlatformProfit)) ?>
                                </div>
                                <div class="text-[10px] text-slate-300"><?= number_format($netMarginVsDpp, 2, ',', '.') ?>% DPP</div>
                            </td>
                            <td class="px-3 py-3.5 text-center font-sans text-[10px] text-slate-300">Net</td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
