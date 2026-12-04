<?php
    $stMeta = \App\Models\SupportTicketModel::getStatusMeta($ticket['status'] ?? 'open');
    $isAdmin = ($portalRole === 'admin');
    $isClosed = (($ticket['status'] ?? '') === 'closed');
?>

<div class="space-y-5">
    <!-- Top Back Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <a href="<?= base_url($basePath) ?>" class="hover:text-purple-700 font-semibold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                    <?= $isAdmin ? 'Semua Tiket Bantuan' : 'Pusat Bantuan & Tiket' ?>
                </a>
                <span>/</span>
                <span class="font-mono font-bold text-slate-800">#<?= esc($ticket['ticket_number']) ?></span>
            </div>
            <h1 class="text-lg font-black text-slate-900"><?= esc($ticket['subject']) ?></h1>
            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                <span class="px-2.5 py-0.5 rounded-full border font-bold <?= $stMeta['class'] ?>"><?= esc($stMeta['label']) ?></span>
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold"><?= esc($categories[$ticket['category']] ?? $ticket['category']) ?></span>
                <span class="text-slate-400">Dibuat: <?= date('d M Y H:i', strtotime($ticket['created_at'])) ?></span>
                <?php if (!empty($ticket['po_number']) || !empty($ticket['order_number'])): ?>
                    <span class="font-mono font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">
                        Ref PO: <?= esc($ticket['po_number'] ?: $ticket['order_number']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <?php if ($isAdmin): ?>
                <form action="<?= base_url($basePath . '/' . (int)$ticket['id'] . '/status') ?>" method="POST" class="flex items-center gap-2 text-xs">
                    <?= csrf_field() ?>
                    <select name="status" class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold">
                        <option value="open" <?= $ticket['status'] === 'open' ? 'selected' : '' ?>>Menunggu Respon</option>
                        <option value="in_progress" <?= $ticket['status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Diproses</option>
                        <option value="resolved" <?= $ticket['status'] === 'resolved' ? 'selected' : '' ?>>Terselesaikan</option>
                        <option value="closed" <?= $ticket['status'] === 'closed' ? 'selected' : '' ?>>Ditutup</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold cursor-pointer">Simpan Status</button>
                </form>
            <?php elseif (!$isClosed): ?>
                <form action="<?= base_url($basePath . '/' . (int)$ticket['id'] . '/close') ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" data-confirm="Tandai masalah selesai dan tutup tiket ini?" class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-xs cursor-pointer">
                        ✓ Tandai Selesai &amp; Tutup Tiket
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Laporan Awal -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-2xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 text-xs">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-800 font-black flex items-center justify-center">
                    <?= strtoupper(substr($ticket['requester_name'] ?? 'U', 0, 1)) ?>
                </div>
                <div>
                    <strong class="text-slate-900 block"><?= esc($ticket['requester_name']) ?></strong>
                    <?php
                        $reqRoleLabel = ($ticket['requester_role'] === 'vendor')
                            ? 'Mitra Vendor'
                            : (($ticket['requester_role'] === 'guest') ? 'Pengunjung Publik (Tanpa Login)' : 'Corporate Buyer');
                    ?>
                    <span class="text-[11px] text-slate-500">
                        <?= esc($ticket['requester_company'] ?: 'Pengunjung Publik') ?> &bull;
                        <span class="uppercase font-bold"><?= esc($reqRoleLabel) ?></span>
                    </span>
                    <?php if ($isAdmin && (!empty($ticket['requester_email']) || !empty($ticket['requester_phone']))): ?>
                        <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                            <?php if (!empty($ticket['requester_email'])): ?>
                                Email: <span class="font-semibold text-slate-700"><?= esc($ticket['requester_email']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($ticket['requester_phone'])): ?>
                                <?= !empty($ticket['requester_email']) ? ' &bull; ' : '' ?>HP/WA: <span class="font-semibold text-slate-700"><?= esc($ticket['requester_phone']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <span class="text-[11px] font-mono text-slate-400"><?= date('d M Y, H:i', strtotime($ticket['created_at'])) ?></span>
        </div>

        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line"><?= esc($ticket['description']) ?></p>

        <?php if (!empty($ticket['attachment_path'])): ?>
            <div class="pt-2">
                <a href="<?= base_url($ticket['attachment_path']) ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-purple-50 text-purple-800 border border-slate-200 text-xs font-bold">
                    <span class="material-symbols-outlined text-[16px]">attach_file</span>
                    <span>Lihat Lampiran Bukti</span>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Balasan Resmi -->
    <div class="space-y-3">
        <?php foreach (($ticket['replies'] ?? []) as $rep): ?>
            <?php $isAdminReply = ($rep['sender_role'] === 'admin'); ?>
            <div class="rounded-2xl p-4 border text-xs space-y-2 <?= $isAdminReply ? 'bg-purple-50/70 border-purple-200' : 'bg-white border-slate-200' ?>">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <strong class="<?= $isAdminReply ? 'text-purple-950' : 'text-slate-900' ?>"><?= esc($rep['sender_name']) ?></strong>
                        <?php if ($isAdminReply): ?>
                            <span class="px-2 py-0.5 rounded-full bg-purple-700 text-white text-[9px] font-extrabold uppercase">Resmi Tim AkuAda</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[9px] font-bold uppercase"><?= esc($rep['sender_role']) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-[10px] font-mono text-slate-400"><?= date('d M Y, H:i', strtotime($rep['created_at'])) ?></span>
                </div>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line"><?= esc($rep['message']) ?></p>
                <?php if (!empty($rep['attachment_path'])): ?>
                    <a href="<?= base_url($rep['attachment_path']) ?>" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-purple-700 hover:underline">
                        <span class="material-symbols-outlined text-[15px]">attach_file</span> Unduh Lampiran
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Form Balas Tiket -->
    <?php if (!$isClosed || $isAdmin): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <form action="<?= base_url($basePath . '/' . (int)$ticket['id'] . '/reply') ?>" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                <?= csrf_field() ?>
                <label class="block font-bold text-slate-800">
                    <?= $isAdmin ? 'Kirim Tanggapan Resmi Tim AkuAda:' : 'Tambahkan Balasan / Informasi Lanjutan:' ?>
                </label>
                <textarea name="message" rows="3" required placeholder="Tulis balasan resmi Anda di sini..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600"></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.doc,.docx,.xls,.xlsx" class="text-[11px] text-slate-500">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold inline-flex items-center gap-1.5 shadow-md cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">send</span>
                        <span>Kirim Balasan</span>
                    </button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="p-4 rounded-2xl bg-slate-100 border border-slate-200 text-center text-xs text-slate-500">
            Tiket ini telah ditutup. Jika masih ada kendala baru, silakan buat tiket bantuan baru.
        </div>
    <?php endif; ?>
</div>
