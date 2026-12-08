<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Mediasi &amp; Resolusi B2B</span>
            <h1 class="text-2xl font-extrabold text-slate-900">Klaim Retur &amp; Pengembalian Barang</h1>
            <p class="text-xs text-slate-500 mt-0.5">Pantau pengajuan retur sebagian (partial) maupun retur penuh, pengiriman pengganti, serta penerbitan Credit Note.</p>
        </div>
        <a href="<?= base_url('admin/transactions') ?>" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-xs self-start">
            <span class="material-symbols-outlined text-[16px]">receipt_long</span>
            <span>Semua Transaksi PO</span>
        </a>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Total Klaim Retur</span>
            <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)($stats['total'] ?? 0) ?></div>
            <span class="text-[11px] text-slate-500">Retur Sebagian: <strong><?= (int)($stats['partial'] ?? 0) ?></strong> &middot; Penuh: <strong><?= (int)($stats['full'] ?? 0) ?></strong></span>
        </div>
        <div class="bg-amber-50/70 rounded-2xl border border-amber-200 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-amber-800 uppercase">Menunggu Respon Vendor</span>
            <div class="text-2xl font-black text-amber-900 mt-1"><?= (int)($stats['pending'] ?? 0) ?></div>
            <span class="text-[11px] text-amber-700">Perlu tindak lanjut segera</span>
        </div>
        <div class="bg-purple-50/70 rounded-2xl border border-purple-200 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-purple-800 uppercase">Retur Sebagian (Partial)</span>
            <div class="text-2xl font-black text-purple-900 mt-1"><?= (int)($stats['partial'] ?? 0) ?></div>
            <span class="text-[11px] text-purple-700">Sisa item PO tetap sah BAST</span>
        </div>
        <div class="bg-emerald-50/70 rounded-2xl border border-emerald-200 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-800 uppercase">Total Credit Note Diterapkan</span>
            <div class="text-xl font-black font-mono text-emerald-900 mt-1"><?= format_rupiah((float)($stats['credit_total'] ?? 0)) ?></div>
            <span class="text-[11px] text-emerald-700">Otomatis sinkron ke tagihan &amp; GL</span>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
        <?php
            $tabs = [
                'all'       => 'Semua Klaim',
                'pending'   => 'Menunggu Respon',
                'approved'  => 'Pengganti Dikirim',
                'completed' => 'Selesai (Credit Note)',
                'rejected'  => 'Ditolak Vendor',
            ];
        ?>
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= base_url('admin/returns' . ($key === 'all' ? '' : '?status=' . $key)) ?>"
               class="px-3.5 py-2 rounded-xl transition border <?= ($currentFilter === $key) ? 'bg-purple-600 text-white border-purple-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="akuada-table-scroll">
            <table class="w-full min-w-[1040px] text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">No. Retur &amp; PO</th>
                        <th class="py-3.5 px-5">Buyer &amp; Vendor</th>
                        <th class="py-3.5 px-5">Tipe &amp; Rincian Item Diretur</th>
                        <th class="py-3.5 px-5 text-right">Nilai Retur</th>
                        <th class="py-3.5 px-5 text-center">Solusi &amp; Status</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($returns)): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl text-slate-300 block mb-1">assignment_turned_in</span>
                                <strong class="text-slate-600 block">Belum ada pengajuan klaim retur</strong>
                                <span class="text-[11px]">Seluruh pengiriman berjalan normal tanpa komplain retur.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($returns as $r): ?>
                            <?php
                                $statusMap = [
                                    'pending'   => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'label' => 'Menunggu Vendor'],
                                    'approved'  => ['bg' => 'bg-sky-100 text-sky-900 border-sky-300', 'label' => 'Pengganti Dikirim'],
                                    'completed' => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'label' => 'Credit Note Selesai'],
                                    'rejected'  => ['bg' => 'bg-rose-100 text-rose-900 border-rose-300', 'label' => 'Ditolak Vendor'],
                                ];
                                $st = $statusMap[$r['status'] ?? 'pending'] ?? ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => ucfirst((string)$r['status'])];
                            ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-4 px-5">
                                    <div class="font-mono font-extrabold text-rose-700"><?= esc($r['return_number']) ?></div>
                                    <a href="<?= base_url('admin/orders/' . $r['order_id']) ?>" class="font-mono text-[11px] font-bold text-purple-700 hover:underline block mt-0.5">
                                        PO: <?= esc($r['po_number'] ?? $r['order_number']) ?>
                                    </a>
                                    <span class="text-[10px] text-slate-400"><?= !empty($r['created_at']) ? date('d M Y, H:i', strtotime($r['created_at'])) : '-' ?></span>
                                </td>
                                <td class="py-4 px-5">
                                    <div class="font-bold text-slate-900"><?= esc($r['buyer_name'] ?? 'Buyer') ?></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Vendor: <strong class="text-slate-700"><?= esc($r['vendor_name'] ?? 'Vendor') ?></strong></div>
                                </td>
                                <td class="py-4 px-5 max-w-xs">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold <?= ($r['return_type'] ?? 'partial') === 'partial' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-900' ?>">
                                            <?= ($r['return_type'] ?? 'partial') === 'partial' ? 'RETUR SEBAGIAN' : 'RETUR PENUH' ?>
                                        </span>
                                        <?php if (!empty($r['credit_note_number'])): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-mono text-[9px] font-bold"><?= esc($r['credit_note_number']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="font-semibold text-slate-800 line-clamp-2"><?= esc($r['item_description'] ?: 'Seluruh item PO') ?></div>
                                    <div class="text-[10px] text-slate-500 italic line-clamp-1 mt-0.5">"<?= esc($r['damage_description']) ?>"</div>
                                </td>
                                <td class="py-4 px-5 text-right font-mono">
                                    <div class="font-black text-slate-900"><?= format_rupiah((float)($r['returned_total'] ?? 0)) ?></div>
                                    <div class="text-[10px] text-slate-500">DPP: <?= format_rupiah((float)($r['returned_dpp'] ?? 0)) ?></div>
                                </td>
                                <td class="py-4 px-5 text-center space-y-1">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[10px] font-bold <?= $st['bg'] ?>">
                                        <?= esc($st['label']) ?>
                                    </span>
                                    <div class="text-[10px] text-slate-500 font-semibold">
                                        <?= ($r['resolution_requested'] ?? '') === 'replacement' ? '🔄 Ganti Barang' : '💰 Credit Note' ?>
                                    </div>
                                </td>
                                <td class="py-4 px-5 text-center">
                                    <a href="<?= base_url('admin/orders/' . $r['order_id']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold text-[11px] border border-purple-200 transition">
                                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                                        <span>Rincian PO</span>
                                    </a>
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
