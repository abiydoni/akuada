<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold uppercase tracking-wider">Keamanan &amp; Kepatuhan GCG</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Audit Trail &amp; Jejak Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500 mt-0.5">Rekam jejak permanen seluruh aktivitas penting: transaksi PO, perubahan status, verifikasi pembayaran, TOP, dan keamanan akun.</p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a href="<?= base_url('admin/audit-logs/export-excel?' . http_build_query(['q' => $q ?? '', 'role' => $roleFilter ?? ''])) ?>"
               class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form action="<?= base_url('admin/audit-logs') ?>" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex flex-wrap items-end gap-3 text-xs">
        <div class="flex-1 min-w-[220px]">
            <label class="block font-bold text-slate-700 mb-1">Cari Aksi / Pengguna / Deskripsi:</label>
            <input type="text" name="q" value="<?= esc($q ?? '') ?>" placeholder="Contoh: order, payment, forgot_password, admin..."
                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-purple-600">
        </div>
        <div class="w-44">
            <label class="block font-bold text-slate-700 mb-1">Filter Role:</label>
            <select name="role" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
                <option value="">Semua Role</option>
                <option value="admin" <?= ($roleFilter ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="vendor" <?= ($roleFilter ?? '') === 'vendor' ? 'selected' : '' ?>>Vendor</option>
                <option value="customer" <?= ($roleFilter ?? '') === 'customer' ? 'selected' : '' ?>>Buyer / Customer</option>
                <option value="guest" <?= ($roleFilter ?? '') === 'guest' ? 'selected' : '' ?>>Guest / System</option>
            </select>
        </div>
        <button type="submit" class="btn-akuada-primary px-5 py-2.5 text-xs">Filter</button>
        <?php if (!empty($q) || !empty($roleFilter)): ?>
            <a href="<?= base_url('admin/audit-logs') ?>" class="px-3.5 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Audit Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between text-xs">
            <strong class="text-slate-800">Riwayat Audit Terbaru (Maks. 200 Entri)</strong>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold"><?= count($logs) ?> Log</span>
        </div>
        <div class="akuada-table-scroll">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pelaku (User &amp; Role)</th>
                        <th class="px-4 py-3">Aksi &amp; Entitas</th>
                        <th class="px-4 py-3">Rincian Aktivitas</th>
                        <th class="px-4 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl text-slate-300 block mb-2">policy</span>
                                Belum ada catatan audit trail yang cocok.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <?php
                                $r = strtolower((string)($log['user_role'] ?? 'guest'));
                                $roleBadge = match ($r) {
                                    'admin'    => 'bg-purple-100 text-purple-800 border-purple-200',
                                    'vendor'   => 'bg-blue-100 text-blue-800 border-blue-200',
                                    'customer' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    default    => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                    <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= esc($log['user_name']) ?></div>
                                    <span class="inline-block mt-0.5 px-2 py-0.2 rounded-full border text-[10px] font-bold uppercase <?= $roleBadge ?>">
                                        <?= esc($r) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-purple-800 block"><?= esc($log['action']) ?></span>
                                    <span class="text-[10px] text-slate-500 uppercase">
                                        <?= esc($log['entity_type']) ?><?= !empty($log['entity_id']) ? (' #' . (int)$log['entity_id']) : '' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700 max-w-md leading-relaxed">
                                    <?= esc($log['description'] ?: '-') ?>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                    <?= esc($log['ip_address'] ?: '-') ?>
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
