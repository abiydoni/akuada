<?= $this->extend('layouts/vendor') ?>

<?= $this->section('vendor_content') ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Layanan Purna Jual Mitra</span>
            <h1 class="text-2xl font-extrabold text-slate-900">Klaim Retur &amp; Pengembalian Barang</h1>
            <p class="text-xs text-slate-500 mt-0.5">Tanggapi komplain retur sebagian (partial) atau retur penuh dari Corporate Buyer — kirim unit pengganti atau terbitkan Credit Note.</p>
        </div>
        <a href="<?= base_url('vendor/orders') ?>" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-xs self-start">
            <span class="material-symbols-outlined text-[16px]">local_shipping</span>
            <span>Semua Pesanan PO</span>
        </a>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Total Klaim Retur Masuk</span>
            <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)($stats['total'] ?? 0) ?></div>
            <span class="text-[11px] text-slate-500">Termasuk <?= (int)($stats['partial'] ?? 0) ?> retur sebagian</span>
        </div>
        <div class="bg-rose-50/70 rounded-2xl border border-rose-200 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-rose-800 uppercase">Menunggu Tanggapan Anda</span>
            <div class="text-2xl font-black text-rose-900 mt-1"><?= (int)($stats['pending'] ?? 0) ?></div>
            <span class="text-[11px] text-rose-700">Segera proses agar BAST cepat selesai</span>
        </div>
        <div class="bg-emerald-50/70 rounded-2xl border border-emerald-200 p-4 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-800 uppercase">Total Credit Note Disetujui</span>
            <div class="text-xl font-black font-mono text-emerald-900 mt-1"><?= format_rupiah((float)($stats['credit_total'] ?? 0)) ?></div>
            <span class="text-[11px] text-emerald-700">Otomatis menyesuaikan nilai tagihan PO</span>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
        <?php
            $tabs = [
                'all'       => 'Semua Klaim',
                'pending'   => 'Perlu Ditanggapi',
                'approved'  => 'Pengganti Dikirim',
                'completed' => 'Selesai (Credit Note)',
                'rejected'  => 'Ditolak',
            ];
        ?>
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= base_url('vendor/returns' . ($key === 'all' ? '' : '?status=' . $key)) ?>"
               class="px-3.5 py-2 rounded-xl transition border <?= ($currentFilter === $key) ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="akuada-table-scroll">
            <table class="w-full min-w-[1000px] text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">No. Retur &amp; PO</th>
                        <th class="py-3.5 px-5">Corporate Buyer</th>
                        <th class="py-3.5 px-5">Tipe &amp; Rincian Item Diretur</th>
                        <th class="py-3.5 px-5 text-right">Nilai Retur</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        <th class="py-3.5 px-5 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($returns)): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl text-emerald-300 block mb-1">verified</span>
                                <strong class="text-slate-600 block">Tidak ada klaim retur pada filter ini</strong>
                                <span class="text-[11px]">Kualitas pengiriman Anda terjaga dengan baik.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($returns as $r): ?>
                            <?php
                                $statusMap = [
                                    'pending'   => ['bg' => 'bg-rose-100 text-rose-900 border-rose-300', 'label' => 'Perlu Tanggapan'],
                                    'approved'  => ['bg' => 'bg-sky-100 text-sky-900 border-sky-300', 'label' => 'Pengganti Dikirim'],
                                    'completed' => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'label' => 'Credit Note Selesai'],
                                    'rejected'  => ['bg' => 'bg-slate-100 text-slate-700 border-slate-300', 'label' => 'Ditolak'],
                                ];
                                $st = $statusMap[$r['status'] ?? 'pending'] ?? ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => ucfirst((string)$r['status'])];
                            ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-4 px-5">
                                    <div class="font-mono font-extrabold text-rose-700"><?= esc($r['return_number']) ?></div>
                                    <a href="<?= base_url('vendor/orders/' . $r['order_id']) ?>" class="font-mono text-[11px] font-bold text-blue-700 hover:underline block mt-0.5">
                                        PO: <?= esc($r['po_number'] ?? $r['order_number']) ?>
                                    </a>
                                    <span class="text-[10px] text-slate-400"><?= !empty($r['created_at']) ? date('d M Y, H:i', strtotime($r['created_at'])) : '-' ?></span>
                                </td>
                                <td class="py-4 px-5">
                                    <div class="font-bold text-slate-900"><?= esc(get_company_masked_name((int)($r['customer_company_id'] ?? 0), 'buyer')) ?></div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Diminta: <?= ($r['resolution_requested'] ?? '') === 'replacement' ? 'Ganti Barang Baru' : 'Potong Tagihan (Credit Note)' ?></div>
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
                                <td class="py-4 px-5 text-center">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[10px] font-bold <?= $st['bg'] ?>">
                                        <?= esc($st['label']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-center">
                                    <a href="<?= base_url('vendor/orders/' . $r['order_id']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl <?= ($r['status'] ?? '') === 'pending' ? 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs' : 'bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200' ?> font-bold text-[11px] transition">
                                        <span class="material-symbols-outlined text-[15px]"><?= ($r['status'] ?? '') === 'pending' ? 'rate_review' : 'visibility' ?></span>
                                        <span><?= ($r['status'] ?? '') === 'pending' ? 'Tanggapi Klaim' : 'Lihat Detail' ?></span>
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
