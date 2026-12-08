<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <?= view('shared/chat_center', [
        'threads'   => $threads,
        'companies' => $companies ?? [],
        'orders'    => $orders ?? [],
    ]) ?>

    <?php
        $vLogs  = $violationLogs ?? [];
        $vStats = $violationStats ?? ['total' => 0, 'today' => 0, 'top_offenders' => []];
    ?>
    <!-- Panel Pengawasan Log Pelanggaran Anti-Bypass Chat -->
    <div class="bg-white rounded-3xl border border-rose-200 shadow-sm overflow-hidden">
        <div class="p-5 bg-gradient-to-r from-rose-50 via-amber-50/60 to-white border-b border-rose-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-600 text-white flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-[22px]">shield_lock</span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-black text-slate-900">Log Pelanggaran Filter Anti-Bypass Chat</h2>
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-extrabold border border-rose-200">
                            Hari Ini: <?= (int)$vStats['today'] ?> | Total: <?= (int)$vStats['total'] ?>
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500">Rekaman otomatis setiap percobaan pengiriman No. HP/WA, email, link/web serupa, rekening, atau nama perusahaan asli yang diblokir sistem.</p>
                </div>
            </div>

            <a href="<?= base_url('admin/settings#tab-chat-security') ?>" class="px-3.5 py-2 rounded-xl bg-white hover:bg-purple-50 text-purple-800 border border-purple-200 font-bold text-xs inline-flex items-center gap-1.5 shadow-2xs transition">
                <span class="material-symbols-outlined text-[16px]">tune</span>
                <span>Atur Daftar Kata / Web Terlarang</span>
            </a>
        </div>

        <?php if (!empty($vStats['top_offenders'])): ?>
            <div class="px-5 py-3 bg-slate-50 border-b border-slate-100 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="font-bold text-slate-600 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px] text-amber-600">warning</span>
                    Perlu Perhatian:
                </span>
                <?php foreach ($vStats['top_offenders'] as $off): ?>
                    <span class="px-2.5 py-1 rounded-full bg-white border border-rose-200 text-rose-800 font-bold">
                        <?= esc($off['sender_company_name'] ?: ('Company #' . $off['sender_company_id'])) ?>
                        <span class="text-[10px] text-slate-400 font-normal">(<?= esc($off['sender_role']) ?>)</span>:
                        <?= (int)$off['violation_count'] ?>x
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($vLogs)): ?>
            <div class="p-8 text-center text-xs text-slate-400">
                <span class="material-symbols-outlined text-3xl text-emerald-400 block mb-1">verified_user</span>
                Belum ada percobaan pelanggaran anti-bypass yang tercatat. Seluruh percakapan berjalan aman.
            </div>
        <?php else: ?>
            <div class="akuada-table-scroll">
                <table class="w-full min-w-[860px] text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Pengirim &amp; Perusahaan</th>
                            <th class="px-4 py-3">Kategori Pelanggaran</th>
                            <th class="px-4 py-3">Isi Pesan Asli (Diblokir)</th>
                            <th class="px-4 py-3">Terdeteksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($vLogs as $log): ?>
                            <?php $matchedArr = json_decode((string)($log['matched_terms'] ?? '[]'), true) ?: []; ?>
                            <tr class="hover:bg-rose-50/30">
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                    <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= esc($log['sender_company_name'] ?: '-') ?></div>
                                    <div class="text-[10px] text-slate-500">
                                        <?= esc($log['sender_name'] ?: '-') ?> &bull;
                                        <span class="uppercase font-bold <?= $log['sender_role'] === 'vendor' ? 'text-blue-700' : 'text-purple-700' ?>"><?= esc($log['sender_role']) ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 font-bold text-[10px] border border-rose-200">
                                        <?= esc($log['violation_types']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 max-w-md">
                                    <div class="text-slate-800 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] break-words">
                                        <?= esc($log['original_message']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[10px] text-rose-700">
                                    <?= esc(implode(', ', array_slice($matchedArr, 0, 5))) ?>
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
