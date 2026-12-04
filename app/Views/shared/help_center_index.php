<?php
    $isVendor = ($portalRole === 'vendor');
    $accentBtn = $isVendor ? 'bg-blue-600 hover:bg-blue-700' : 'bg-purple-700 hover:bg-purple-800';
    $accentBadge = $isVendor ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-purple-100 text-purple-800 border-purple-200';
    $preselectedCat = (string)($_GET['cat'] ?? '');
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-11 h-11 rounded-2xl <?= $isVendor ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?> flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">support_agent</span>
            </div>
            <div>
                <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider <?= $accentBadge ?>">AkuAda Care &bull; Di Luar Live Chat</span>
                <h1 class="text-lg sm:text-xl font-black text-slate-900 mt-1">Pusat Bantuan &amp; Tiket Resolusi AkuAda</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Saluran resmi khusus komunikasi dengan Tim AkuAda untuk bantuan pembayaran/TOP, faktur pajak, pencairan dana, verifikasi akun, dan pusat resolusi komplain.
                </p>
            </div>
        </div>
        <button type="button" onclick="document.getElementById('createTicketPanel').classList.toggle('hidden')"
                class="px-4 py-2.5 rounded-xl <?= $accentBtn ?> text-white font-bold text-xs shadow-md inline-flex items-center justify-center gap-1.5 transition cursor-pointer flex-shrink-0">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>+ Buat Tiket Bantuan Baru</span>
        </button>
    </div>

    <!-- Form Buat Tiket Baru -->
    <div id="createTicketPanel" class="<?= ($preselectedCat !== '' || empty($tickets)) ? '' : 'hidden' ?> bg-white rounded-2xl border border-purple-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Ajukan Tiket Bantuan / Pusat Resolusi</h2>
                <p class="text-[11px] text-slate-500">Tim AkuAda akan menindaklanjuti dan membalas resmi langsung di halaman detail tiket Anda.</p>
            </div>
            <span class="text-[10px] px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">Tercatat dengan No. Tiket</span>
        </div>

        <form action="<?= base_url($basePath . '/store') ?>" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Bantuan *</label>
                    <select name="category" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white">
                        <?php foreach ($categories as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $preselectedCat === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tautkan Nomor PO (Opsional)</label>
                    <select name="order_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Tidak terkait PO tertentu --</option>
                        <?php foreach (($orders ?? []) as $ord): ?>
                            <option value="<?= (int)$ord['id'] ?>">
                                <?= esc($ord['po_number'] ?: $ord['order_number']) ?> (<?= esc($ord['order_status']) ?> - <?= format_rupiah($ord['total_amount']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tingkat Prioritas</label>
                    <select name="priority" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white">
                        <option value="normal">Normal</option>
                        <option value="high">Tinggi (Kendala Pengiriman / Tagihan)</option>
                        <option value="urgent">Mendesak (Komplain / Sengketa PO)</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1">Judul / Subjek Kendala *</label>
                    <input type="text" name="subject" required placeholder="Contoh: Mohon verifikasi bukti transfer PO #PO-2026-0012 / Pengajuan bantuan resolusi barang rusak"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>

                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1">Kronologi / Detail Permintaan Bantuan *</label>
                    <textarea name="description" rows="4" required placeholder="Jelaskan kronologi lengkap, nomor dokumen terkait, dan harapan penyelesaian..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600"></textarea>
                </div>

                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1">Lampiran Bukti / Dokumen Pendukung (Opsional, maks. 10MB)</label>
                    <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.doc,.docx,.xls,.xlsx"
                           class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl <?= $accentBtn ?> text-white font-bold shadow-md inline-flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>Kirim Tiket ke Tim AkuAda</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Tiket Saya -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-extrabold text-slate-900">Riwayat Tiket Bantuan Saya (<?= count($tickets) ?>)</h2>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <?php foreach (['all' => 'Semua', 'open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup'] as $stKey => $stLbl): ?>
                    <a href="<?= base_url($basePath . '?status=' . $stKey) ?>"
                       class="px-2.5 py-1 rounded-lg font-bold transition <?= ($statusFilter ?? 'all') === $stKey ? ($accentBtn . ' text-white') : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' ?>">
                        <?= $stLbl ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($tickets)): ?>
            <div class="p-10 text-center text-xs text-slate-400 space-y-1.5">
                <span class="material-symbols-outlined text-4xl text-slate-300">confirmation_number</span>
                <p class="font-semibold text-slate-600">Belum ada tiket bantuan.</p>
                <p>Gunakan formulir di atas bila membutuhkan bantuan resmi dari Tim AkuAda.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($tickets as $t): ?>
                    <?php $stMeta = \App\Models\SupportTicketModel::getStatusMeta($t['status'] ?? 'open'); ?>
                    <a href="<?= base_url($basePath . '/' . (int)$t['id']) ?>" class="block p-4 hover:bg-slate-50/80 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-extrabold text-xs text-purple-700">#<?= esc($t['ticket_number']) ?></span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $stMeta['class'] ?>"><?= esc($stMeta['label']) ?></span>
                                    <span class="text-[10px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">
                                        <?= esc($categories[$t['category']] ?? $t['category']) ?>
                                    </span>
                                    <?php if (!empty($t['po_number']) || !empty($t['order_number'])): ?>
                                        <span class="text-[10px] font-mono text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded">PO: <?= esc($t['po_number'] ?: $t['order_number']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900 truncate"><?= esc($t['subject']) ?></h3>
                                <p class="text-[11px] text-slate-500 line-clamp-1"><?= esc($t['description']) ?></p>
                            </div>
                            <div class="flex sm:flex-col items-end justify-between gap-1 text-[10px] text-slate-400 flex-shrink-0">
                                <span class="font-mono"><?= date('d M Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])) ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold">
                                    <?= (int)($t['reply_count'] ?? 0) ?> balasan
                                </span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
