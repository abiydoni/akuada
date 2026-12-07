<?= $this->extend('layouts/customer') ?>

<?= $this->section('customer_content') ?>
<?php
$maxTopDays     = get_max_top_days();
$allowedTerms   = get_allowed_top_terms();
$maxCreditLimit = (float)get_system_setting('max_credit_limit', 500000000);
$creditStep     = (float)get_system_setting('credit_step_amount', 25000000);
$topEval        = get_buyer_top_eligibility($company ?? null, 0.0);
$limit          = (float)$topEval['credit_limit'];
$used           = (float)$topEval['credit_used'];
$remaining      = (float)$topEval['available_credit'];
$unpaidNotes    = (int)$topEval['unpaid_notes'];
$maxNotes       = (int)$topEval['max_notes'];
$percentage     = $limit > 0 ? round(($used / $limit) * 100) : 0;
?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Plafon Kredit Term of Payment (TOP)</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kelola batas kredit pengadaan tempo tanpa bunga hingga <?= $maxTopDays ?> hari untuk perusahaan Anda.</p>
    </div>

    <!-- Status Card -->
    <?php if (!empty($pendingRequest) && ($pendingRequest['status'] ?? '') === 'pending'): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-900 flex items-start gap-3 shadow-sm text-xs">
            <span class="material-symbols-outlined text-amber-600 text-2xl mt-0.5">pending_actions</span>
            <div class="space-y-0.5">
                <strong class="font-bold text-slate-900 block">Pengajuan Kenaikan Plafon Sedang Ditinjau:</strong>
                <p>
                    Anda telah mengajukan kenaikan plafon kredit menjadi <strong class="font-mono text-purple-900 font-bold"><?= format_rupiah($pendingRequest['requested_limit'] ?? 0) ?></strong> (Termin Net <?= (int)($pendingRequest['preferred_top'] ?? 30) ?> Hari) pada <?= date('d M Y, H:i', strtotime($pendingRequest['requested_at'] ?? 'now')) ?>. Tim Credit Risk Analyst AkuAda sedang memproses evaluasi kelayakan.
                </p>
            </div>
        </div>
    <?php endif; ?>
    <div class="bg-gradient-to-br from-purple-900 via-indigo-900 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
        <div class="max-w-xl space-y-4 relative z-10">
            <span class="px-3 py-1 rounded-full bg-white/20 text-white text-[11px] font-bold uppercase tracking-wider backdrop-blur">
                Fasilitas Pembiayaan B2B <?= esc(get_system_setting('app_name', 'AkuAda')) ?>
            </span>
            <div>
                <span class="text-xs text-purple-200 block">Sisa Plafon Kredit Pengadaan Tersedia:</span>
                <span class="text-3xl sm:text-4xl font-black text-white"><?= format_rupiah($remaining) ?></span>
            </div>
            
            <div class="space-y-1.5 pt-2">
                <div class="flex justify-between text-xs text-purple-200">
                    <span>Terpakai: <strong><?= format_rupiah($used) ?> (<?= $percentage ?>%)</strong></span>
                    <span>Total Plafon: <strong><?= format_rupiah($limit) ?></strong></span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-3 overflow-hidden p-0.5">
                    <div class="bg-gradient-to-r from-pink-500 to-purple-400 h-2 rounded-full" style="width: <?= min(100, $percentage) ?>%"></div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 text-[11px] text-purple-200">
                    <span>Kuota Nota TOP Aktif: <strong class="text-white"><?= $unpaidNotes ?> / <?= $maxNotes ?> Nota</strong></span>
                    <?php if (empty($topEval['top_approved'])): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 font-bold">TOP Belum Aktif · Wajib Bayar Penuh via VA</span>
                    <?php elseif (!empty($topEval['has_overdue'])): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500/30 border border-rose-300/50 text-rose-100 font-bold">TOP Dibekukan (Ada Tunggakan Overdue)</span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/20 border border-emerald-300/40 text-emerald-200 font-bold">TOP Aktif &middot; Tanpa DP</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Limit Increase Form -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4 text-xs">
        <div class="pb-3 border-b border-slate-100 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600">trending_up</span>
            <h2 class="text-sm font-bold text-slate-800">Ajukan Kenaikan Plafon Kredit Pengadaan (TOP)</h2>
        </div>

        <form action="<?= base_url('customer/credit-limit/request') ?>" method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nominal Plafon Baru yang Diinginkan (Rp): <span class="text-rose-500">*</span></label>
                    <input type="number" name="requested_limit" required value="<?= min($maxCreditLimit, $limit + ($creditStep * 4)) ?>" step="<?= (int)$creditStep ?>" max="<?= (int)$maxCreditLimit ?>"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-extrabold text-base text-purple-900">
                    <p class="text-[10px] text-slate-400 mt-1">Kelipatan <?= format_rupiah($creditStep) ?> (Maksimal <?= format_rupiah($maxCreditLimit) ?> per PT).</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilihan Termin yang Diperlukan:</label>
                    <select name="preferred_top" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 bg-white font-semibold">
                        <?php foreach ($allowedTerms as $termDay): ?>
                            <option value="<?= $termDay ?>" <?= $termDay === 60 ? 'selected' : '' ?>>Net <?= $termDay ?> Hari Kalender</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Alasan / Rencana Pengadaan:</label>
                    <textarea name="notes" rows="3" placeholder="Contoh: Kenaikan volume pengadaan kantor cabang baru semester depan dan proyek infrastruktur kantor." 
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600"></textarea>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-akuada-primary px-6 py-2.5 text-xs">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>Kirim Pengajuan Kenaikan Plafon</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
