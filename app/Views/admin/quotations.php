<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-extrabold uppercase tracking-wider inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-[13px]">request_quote</span>
                Monitoring Penawaran Katalog B2B
            </span>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Riwayat Surat Penawaran (Quotation)</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pantau seluruh Surat Penawaran Harga Resmi yang diterbitkan Corporate Buyer, status perubahan harga katalog, dan konversinya menjadi PO.
            </p>
        </div>
        <div class="flex items-center gap-2 text-xs shrink-0">
            <a href="<?= base_url('admin/settings#tab-invoice') ?>" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold transition inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-purple-600">tune</span>
                <span>Masa Berlaku: <?= (int)get_system_setting('inv_quotation_validity_days', 14) ?> Hari</span>
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500">Total Penawaran Terbit</span>
            <p class="text-2xl font-black font-mono text-slate-900 mt-1"><?= (int)($counts['all'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-700">Aktif &amp; Harga Sesuai</span>
            <p class="text-2xl font-black font-mono text-emerald-900 mt-1"><?= (int)($counts['active'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-amber-200 shadow-xs">
            <span class="text-[11px] font-bold text-amber-700">Berubah Harga / Kadaluarsa</span>
            <p class="text-2xl font-black font-mono text-amber-900 mt-1"><?= (int)(($counts['price_changed'] ?? 0) + ($counts['expired'] ?? 0)) ?></p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-blue-200 shadow-xs">
            <span class="text-[11px] font-bold text-blue-700">Terkonversi Jadi PO</span>
            <?php
                $totalQ = (int)($counts['all'] ?? 0);
                $convQ  = (int)($counts['converted'] ?? 0);
                $convRate = $totalQ > 0 ? round(($convQ / $totalQ) * 100) : 0;
            ?>
            <p class="text-2xl font-black font-mono text-blue-900 mt-1">
                <?= $convQ ?> <span class="text-xs font-bold text-blue-600">(<?= $convRate ?>%)</span>
            </p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <?php
            $tabs = [
                'all'           => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
                'active'        => ['label' => 'Aktif', 'count' => $counts['active'] ?? 0],
                'price_changed' => ['label' => 'Harga / Stok Berubah', 'count' => $counts['price_changed'] ?? 0],
                'expired'       => ['label' => 'Kadaluarsa', 'count' => $counts['expired'] ?? 0],
                'converted'     => ['label' => 'Sudah Jadi PO', 'count' => $counts['converted'] ?? 0],
            ];
        ?>
        <?php foreach ($tabs as $key => $tab): ?>
            <?php $isActive = ($filter === $key); ?>
            <a href="<?= base_url('admin/quotations' . ($key === 'all' ? '' : '?status=' . $key)) ?>"
               class="px-3.5 py-2 rounded-xl font-bold transition inline-flex items-center gap-1.5 border <?= $isActive ? 'bg-purple-600 text-white border-purple-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                <span><?= esc($tab['label']) ?></span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black <?= $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>">
                    <?= (int)$tab['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="akuada-table-scroll">
            <table class="w-full min-w-[980px] text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider font-extrabold text-slate-500">
                        <th class="px-4 py-3.5">No. Quotation &amp; Masa Berlaku</th>
                        <th class="px-4 py-3.5">Corporate Buyer</th>
                        <th class="px-4 py-3.5">Mitra Vendor</th>
                        <th class="px-4 py-3.5 text-right">Nilai Penawaran</th>
                        <th class="px-4 py-3.5">Status Live Katalog</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($quotations)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl block mb-1 text-slate-300">request_quote</span>
                                Belum ada Surat Penawaran (Quotation) yang tercatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($quotations as $q): ?>
                            <?php
                                $eff  = $q['effective_status'];
                                $live = $q['live'];
                                $badgeMap = [
                                    'active'        => ['bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'label' => 'Aktif · Harga Sesuai'],
                                    'price_changed' => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'label' => 'Harga Berubah'],
                                    'unavailable'   => ['bg' => 'bg-rose-100 text-rose-800 border-rose-200', 'label' => 'Stok / Item Berubah'],
                                    'expired'       => ['bg' => 'bg-slate-200 text-slate-700 border-slate-300', 'label' => 'Kadaluarsa'],
                                    'converted'     => ['bg' => 'bg-blue-100 text-blue-800 border-blue-200', 'label' => 'Sudah Jadi PO'],
                                    'superseded'    => ['bg' => 'bg-slate-100 text-slate-600 border-slate-200', 'label' => 'Sudah Direvisi'],
                                ];
                                $badge = $badgeMap[$eff] ?? $badgeMap['active'];
                            ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 align-top">
                                    <a href="<?= base_url('quotations/view/' . $q['id']) ?>" target="_blank" class="font-mono font-black text-purple-800 hover:underline block">
                                        <?= esc($q['quotation_number']) ?>
                                    </a>
                                    <span class="text-[10px] text-slate-500 block mt-0.5">
                                        <?= date('d M Y', strtotime($q['quotation_date'])) ?> &rarr; s/d <?= date('d M Y', strtotime($q['valid_until'])) ?>
                                    </span>
                                    <span class="text-[10px] text-slate-400"><?= (int)$q['item_count'] ?> item</span>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <strong class="text-slate-900 block"><?= esc($q['buyer_company_name']) ?></strong>
                                    <span class="text-[11px] text-slate-500"><?= esc($q['buyer_pic_name'] ?: '-') ?></span>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="font-semibold text-slate-800"><?= esc($q['vendor_real_name']) ?></span>
                                </td>
                                <td class="px-4 py-3.5 align-top text-right font-mono">
                                    <strong class="text-slate-900 block"><?= format_rupiah($q['grand_total']) ?></strong>
                                    <?php if ($eff === 'price_changed'): ?>
                                        <?php $diff = (float)$live['grand_total_diff']; ?>
                                        <span class="text-[10px] font-bold <?= $diff >= 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                            Live: <?= format_rupiah($live['current_grand_total']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border <?= $badge['bg'] ?>">
                                        <?= $badge['label'] ?>
                                    </span>
                                    <?php if (!empty($q['converted_order'])): ?>
                                        <a href="<?= base_url('admin/orders/' . $q['converted_order']['id']) ?>" class="block text-[10px] font-mono font-bold text-blue-700 hover:underline mt-1">
                                            &rarr; <?= esc($q['converted_order']['po_number']) ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 align-top text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="<?= base_url('quotations/view/' . $q['id']) ?>" target="_blank"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 font-bold text-[11px] transition">
                                            <span class="material-symbols-outlined text-[14px]">print</span>
                                            <span>PDF</span>
                                        </a>
                                        <?php if ($eff !== 'converted'): ?>
                                            <form action="<?= base_url('quotations/' . $q['id'] . '/delete') ?>" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus Surat Penawaran <?= esc($q['quotation_number']) ?> dari riwayat?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" title="Hapus Penawaran"
                                                        class="inline-flex items-center justify-center p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer">
                                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
