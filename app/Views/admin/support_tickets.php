<?= $this->extend('layouts/admin') ?>
<?= $this->section('admin_content') ?>
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4 shadow-2xs">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold uppercase tracking-wider">AkuAda Care &bull; Komunikasi Resmi di Luar Chat</span>
            <h1 class="text-xl font-black text-slate-900 mt-1">Pusat Resolusi &amp; Tiket Bantuan Pengguna</h1>
            <p class="text-xs text-slate-500 mt-0.5">Seluruh permintaan bantuan, komplain, konfirmasi TOP/faktur, dan resolusi dari Corporate Buyer maupun Mitra Vendor ditangani terstruktur di sini.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-bold">
                Menunggu: <span class="text-sm font-black"><?= (int)($counts['open'] ?? 0) ?></span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 font-bold">
                Diproses: <span class="text-sm font-black"><?= (int)($counts['in_progress'] ?? 0) ?></span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 font-bold">
                Selesai: <span class="text-sm font-black"><?= (int)($counts['resolved'] ?? 0) + (int)($counts['closed'] ?? 0) ?></span>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-xs font-extrabold text-slate-800">Daftar Tiket Masuk (<?= count($tickets) ?>)</span>
                <form action="<?= base_url('admin/support-tickets') ?>" method="GET" class="flex items-center gap-1.5 text-xs">
                    <input type="hidden" name="status" value="<?= esc($statusFilter ?? 'all') ?>">
                    <input type="text" name="search" value="<?= esc($search ?? '') ?>" placeholder="Cari No. Tiket / PO / Email / Nama..."
                           class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px] w-56 focus:border-purple-600">
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-purple-700 text-white font-bold text-[11px] cursor-pointer">Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="<?= base_url('admin/support-tickets?status=' . urlencode($statusFilter ?? 'all')) ?>" class="text-[11px] text-rose-600 hover:underline font-bold">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px]">
                <?php foreach (['all' => 'Semua', 'open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'] as $k => $lbl): ?>
                    <a href="<?= base_url('admin/support-tickets?status=' . $k . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>"
                       class="px-2.5 py-1 rounded-lg font-bold transition <?= ($statusFilter ?? 'all') === $k ? 'bg-purple-700 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' ?>">
                        <?= $lbl ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($tickets)): ?>
            <div class="p-12 text-center text-xs text-slate-400">
                <span class="material-symbols-outlined text-4xl text-slate-300 block mb-1">support_agent</span>
                Belum ada tiket bantuan pada filter ini.
            </div>
        <?php else: ?>
            <div class="akuada-table-scroll">
                <table class="w-full min-w-[880px] text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">No. Tiket &amp; Waktu</th>
                            <th class="px-4 py-3">Pengaju (Buyer / Vendor / Publik)</th>
                            <th class="px-4 py-3">Kategori &amp; Subjek</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($tickets as $t): ?>
                            <?php $stMeta = \App\Models\SupportTicketModel::getStatusMeta($t['status'] ?? 'open'); ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-mono font-extrabold text-purple-700">#<?= esc($t['ticket_number']) ?></div>
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></div>
                                    <?php if (!empty($t['po_number']) || !empty($t['order_number'])): ?>
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono text-[10px]">PO: <?= esc($t['po_number'] ?: $t['order_number']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <?php
                                        $reqRole = $t['requester_role'] ?? 'customer';
                                        $roleLabel = $reqRole === 'vendor' ? 'Vendor' : ($reqRole === 'guest' ? 'Publik / Tamu' : 'Buyer');
                                        $roleClass = $reqRole === 'vendor' ? 'text-blue-700' : ($reqRole === 'guest' ? 'text-emerald-700' : 'text-pink-700');
                                    ?>
                                    <div class="font-bold text-slate-900"><?= esc($t['requester_company'] ?: 'Pengunjung Publik') ?></div>
                                    <div class="text-[11px] text-slate-500">
                                        <?= esc($t['requester_name']) ?> &bull;
                                        <span class="uppercase font-bold <?= $roleClass ?>"><?= esc($roleLabel) ?></span>
                                    </div>
                                    <?php if (!empty($t['requester_email']) || !empty($t['requester_phone'])): ?>
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                            <?= esc($t['requester_email'] ?? '') ?><?= (!empty($t['requester_email']) && !empty($t['requester_phone'])) ? ' • ' : '' ?><?= esc($t['requester_phone'] ?? '') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="text-[10px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold"><?= esc($categories[$t['category']] ?? $t['category']) ?></span>
                                    <div class="font-bold text-slate-900 mt-1"><?= esc($t['subject']) ?></div>
                                    <div class="text-[11px] text-slate-500 line-clamp-1"><?= esc($t['description']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-center">
                                    <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold <?= $stMeta['class'] ?>"><?= esc($stMeta['label']) ?></span>
                                    <div class="text-[10px] text-slate-400 mt-1"><?= (int)($t['reply_count'] ?? 0) ?> balasan</div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-center">
                                    <a href="<?= base_url('admin/support-tickets/' . (int)$t['id']) ?>"
                                       class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px] inline-flex items-center gap-1">
                                        <span>Tangani</span>
                                        <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
