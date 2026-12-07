<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>
<?php
$allowedTopTerms    = get_allowed_top_terms();
$minTopDays         = get_min_top_days();
$maxTopDays         = get_max_top_days();
$shipAmt            = (float)($shippingAmount ?? get_system_setting('default_shipping_amount', 0));
$freeRegion         = get_system_setting('free_shipping_region', 'Corporate Jabodetabek');

$defaultCreditLimit = (float)get_system_setting('default_credit_limit', 100000000);
$creditLimit        = (float)(!empty($buyerCompany['credit_limit_top']) && $buyerCompany['credit_limit_top'] > 0 
                        ? $buyerCompany['credit_limit_top'] 
                        : ($creditLimit ?? $defaultCreditLimit));
$creditUsed         = (float)($buyerCompany['credit_used_top'] ?? ($creditUsed ?? 0));
$availableCredit    = max(0, $creditLimit - $creditUsed);
$isNotesSufficient  = isset($isNotesSufficient) ? $isNotesSufficient : ($unpaidNotesCount < $maxUnpaidLimit);
$isAmountSufficient = isset($isAmountSufficient) ? $isAmountSufficient : ($grandTotal <= $availableCredit);
$isSufficientCredit = !empty($isRegistered) && $isNotesSufficient && $isAmountSufficient;
$creditShortfall    = max(0, $grandTotal - $availableCredit);
?>

<div class="bg-slate-100 py-6 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-extrabold text-slate-900 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600 text-3xl">verified</span>
            Penerbitan Purchase Order (PO) & Checkout B2B
        </h1>
        <p class="text-xs text-slate-500 mt-1">
            Lengkapi data legalitas perusahaan, nomor PO internal, metode pembayaran tempo (TOP <?= $minTopDays ?>-<?= $maxTopDays ?> hari), dan instruksi serah terima barang (BAST).
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <form action="<?= base_url('checkout/process') ?>" method="POST" enctype="multipart/form-data" id="checkoutForm">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Form: Company Details & Payment Terms (8 Cols) -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- 1. Corporate Identity Verification -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-purple-600">domain</span>
                            <h2 class="text-sm font-bold text-slate-800">1. Identitas Perusahaan Pembeli (Corporate Buyer)</h2>
                        </div>
                        <?php if (!empty($hasCompany) && !empty($isVerified) && !empty($isTopApproved)): ?>
                            <span class="px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">verified</span> Terverifikasi &amp; Fasilitas Kredit TOP Aktif
                            </span>
                        <?php elseif (!empty($hasCompany) && !empty($isVerified)): ?>
                            <span class="px-2.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">verified</span> Legalitas Terverifikasi (Mode Tunai / VA)
                            </span>
                        <?php elseif (!empty($hasCompany) && empty($isVerified)): ?>
                            <span class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">hourglass_top</span> Akun Terdaftar (Menunggu Verifikasi Legalitas)
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">person</span> Pembelian Tamu (Non-Kredit)
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($hasCompany)): ?>
                        <?php if (empty($isVerified)): ?>
                            <!-- Alert for Registered Buyer Pending Legal Verification -->
                            <div class="p-4 rounded-xl bg-amber-50/90 border border-amber-300 text-xs text-amber-950 flex items-start gap-3">
                                <span class="material-symbols-outlined text-amber-600 text-[24px] mt-0.5 flex-shrink-0">info</span>
                                <div class="space-y-1">
                                    <strong class="font-extrabold text-amber-950 block text-[13px]">Legalitas Perusahaan Sedang Ditinjau Admin AkuAda</strong>
                                    <p class="text-amber-900 leading-relaxed">
                                        Dokumen legalitas (NPWP, NIB, Akta Perusahaan) akun <strong><?= esc($buyerCompany['company_name'] ?? 'Perusahaan Anda') ?></strong> sedang dalam proses verifikasi oleh tim Compliance AkuAda.
                                    </p>
                                    <p class="text-amber-800 leading-relaxed font-medium">
                                        &bull; <strong>Tetap Bisa Bertransaksi:</strong> Anda dapat melanjutkan transaksi penerbitan PO ini menggunakan metode pembayaran <strong>Corporate Virtual Account (Non-Kredit)</strong>.<br>
                                        &bull; <strong>Fasilitas Kredit Tempo (TOP <?= $minTopDays ?>–<?= $maxTopDays ?> Hari):</strong> Dapat diaktifkan khusus oleh Admin AkuAda setelah verifikasi legalitas &amp; kunjungan langsung (survei on-site) ke perusahaan Anda.
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Registered Company Profile (Read-Only) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div>
                                <label class="block text-slate-500 mb-1">Nama Perusahaan Resmi:</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['company_name'] ?? '') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">Bentuk Legalitas:</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['legal_type'] ?? 'PT') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">NPWP Perusahaan (16 Digit):</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['npwp'] ?? '-') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">Nomor Induk Berusaha (NIB):</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['nib'] ?? '-') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">PIC Procurement:</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['pic_name'] ?? session('user_name') ?? '-') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">Email Resmi Pengiriman PO & e-Invoice:</label>
                                <input type="text" readonly value="<?= esc($buyerCompany['email'] ?? session('user_email') ?? '-') ?>" 
                                       class="w-full bg-slate-50 font-bold text-slate-800 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Alert for Unregistered Guest Buyer -->
                        <div class="p-4 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                            <span class="material-symbols-outlined text-amber-600 text-[22px] mt-0.5">info</span>
                            <div class="space-y-1">
                                <strong class="font-bold text-amber-950 block">Pemesanan Tanpa Login (Non-Kredit):</strong>
                                <p class="text-amber-800 leading-relaxed">
                                    Sesuai SOP AkuAda, pembayaran PO dengan <strong>Fasilitas Kredit Tempo (TOP <?= $minTopDays ?>-<?= $maxTopDays ?> Hari)</strong> hanya dapat digunakan oleh perusahaan yang telah diverifikasi dan dibuatkan akun resmi oleh AkuAda. Untuk transaksi ini, Anda dapat melanjutkan pemesanan dengan pembayaran langsung (<strong>Bank Virtual Account</strong>).
                                </p>
                            </div>
                        </div>

                        <!-- Guest Company Form Inputs -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="md:col-span-2">
                                <label class="block font-bold text-slate-700 mb-1">Nama Perusahaan Pembeli: <span class="text-rose-500">*</span></label>
                                <input type="text" name="guest_company_name" required placeholder="Contoh: PT Multi Sinergi Utama" 
                                       class="w-full font-bold text-slate-900 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Bentuk Legalitas: <span class="text-rose-500">*</span></label>
                                <select name="guest_legal_type" class="w-full bg-white font-bold text-slate-800 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                                    <option value="PT">PT (Perseroan Terbatas)</option>
                                    <option value="CV">CV (Commanditaire Vennootschap)</option>
                                    <option value="PT Tbk">PT Tbk (Perusahaan Terbuka)</option>
                                    <option value="BUMN">BUMN / BUMD</option>
                                    <option value="Yayasan">Yayasan / Lembaga</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">NPWP Perusahaan (16 Digit):</label>
                                <input type="text" name="guest_npwp" placeholder="01.234.567.8-901.000" 
                                       class="w-full font-mono text-slate-800 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap PIC Procurement: <span class="text-rose-500">*</span></label>
                                <input type="text" name="guest_pic_name" required placeholder="Nama PIC Purchasing" 
                                       class="w-full text-slate-800 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nomor WhatsApp / HP PIC: <span class="text-rose-500">*</span></label>
                                <input type="text" name="guest_phone" required placeholder="081234567890" 
                                       class="w-full text-slate-800 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block font-bold text-slate-700 mb-1">Email Resmi Kantor (Untuk Pengiriman Invoice): <span class="text-rose-500">*</span></label>
                                <input type="email" name="guest_email" required placeholder="purchasing@perusahaan.co.id" 
                                       class="w-full text-slate-800 rounded-xl border border-slate-300 focus:border-purple-600 px-3.5 py-2.5">
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Internal PO Number -->
                    <div class="pt-2">
                        <label for="po_number" class="block text-xs font-bold text-slate-800 mb-1">
                            Nomor Purchase Order (PO) Internal Perusahaan Anda: <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="po_number" name="po_number" required placeholder="Contoh: PO/CORP/<?= date('Y/m') ?>/0091" 
                               value="PO/CORP/<?= date('Ym') ?>/<?= rand(100, 999) ?>"
                               class="w-full font-mono font-bold text-sm text-purple-900 bg-purple-50/50 rounded-xl border border-purple-300 focus:border-purple-600 focus:ring-4 focus:ring-purple-100 px-4 py-2.5">
                        <p class="text-[11px] text-slate-400 mt-1">Nomor PO ini akan tercetak otomatis pada e-Invoice, Surat Jalan, dan BAST.</p>
                    </div>
                </div>

                <!-- 2. B2B Payment Methods (Dynamic TOP from Settings, Over-Limit Option, VA, PO) -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-blue-600">payments</span>
                            <h2 class="text-sm font-bold text-slate-800">2. Metode Pembayaran & Termin Kredit (TOP)</h2>
                        </div>
                        <?php if (!empty($isTopApproved) && empty($hasOverdue)): ?>
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="text-slate-500">Kuota Kredit TOP:</span>
                                <strong class="px-2 py-0.5 rounded font-mono <?= $isSufficientCredit ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                    <?= (int)($unpaidNotesCount ?? 0) ?> / <?= (int)($maxUnpaidLimit ?? 0) ?> Nota (Sisa: <?= (int)($remainingNotes ?? 0) ?> Nota)
                                </strong>
                            </div>
                        <?php elseif (!empty($isTopApproved) && !empty($hasOverdue)): ?>
                            <span class="text-[11px] text-rose-700 font-extrabold flex items-center gap-1 bg-rose-50 px-2.5 py-0.5 rounded border border-rose-300">
                                <span class="material-symbols-outlined text-[15px]">lock</span> TOP Dibekukan (<?= (int)$overdueCount ?> Tagihan Jatuh Tempo)
                            </span>
                        <?php elseif (!empty($isVerified)): ?>
                            <span class="text-[11px] text-indigo-700 font-bold flex items-center gap-1 bg-indigo-50 px-2.5 py-0.5 rounded border border-indigo-200">
                                <span class="material-symbols-outlined text-[15px]">shield_lock</span> Mode Tunai / VA (TOP Khusus Approval Admin)
                            </span>
                        <?php elseif (!empty($hasCompany)): ?>
                            <span class="text-[11px] text-amber-700 font-bold flex items-center gap-1 bg-amber-50 px-2.5 py-0.5 rounded border border-amber-200">
                                <span class="material-symbols-outlined text-[15px]">hourglass_top</span> Kredit Pending Verifikasi Legalitas
                            </span>
                        <?php else: ?>
                            <span class="text-[11px] text-rose-600 font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">block</span> Kredit Tidak Tersedia (Belum Terdaftar)
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Auto-Lock Overdue Banner -->
                    <?php if (!empty($isTopApproved) && !empty($hasOverdue)): ?>
                        <div class="p-4 rounded-2xl bg-rose-50 border-2 border-rose-300 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-rose-600 text-2xl mt-0.5">gpp_bad</span>
                                <div class="space-y-0.5">
                                    <strong class="text-rose-950 font-extrabold block">Fasilitas Kredit TOP Dibekukan Otomatis</strong>
                                    <p class="text-rose-800 leading-relaxed"><?= esc($topCheck['block_reason'] ?? '') ?></p>
                                </div>
                            </div>
                            <a href="<?= base_url('customer/payables') ?>" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] flex-shrink-0">
                                Lunasi Tunggakan &rarr;
                            </a>
                        </div>
                    <?php elseif (!empty($isVerified) && empty($isTopApproved)): ?>
                        <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-indigo-600 text-xl mt-0.5">verified_user</span>
                                <div>
                                    <strong class="text-indigo-950 font-extrabold block">Transaksi Aman via Escrow / Bank Virtual Account</strong>
                                    <p class="text-indigo-800/90 text-[11px] leading-relaxed">
                                        Akun legalitas Anda terverifikasi. Untuk keamanan transaksi B2B, fasilitas <strong>Kredit TOP</strong> diaktifkan secara khusus oleh Admin setelah verifikasi &amp; kunjungan langsung (survei on-site) tim AkuAda ke perusahaan Anda serta riwayat transaksi tunai lancar.
                                    </p>
                                </div>
                            </div>
                            <a href="<?= base_url('customer/company-profile') ?>" class="px-3 py-1.5 rounded-xl bg-white hover:bg-indigo-100 text-indigo-800 border border-indigo-300 font-bold text-[11px] flex-shrink-0">
                                Lihat Profil Perusahaan &rarr;
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Visual Indicator Box When TOP-Approved Buyer Has Insufficient Credit (Notes Limit or Amount Limit) -->
                    <?php if (!empty($isTopApproved) && empty($hasOverdue) && !$isSufficientCredit): ?>
                        <div class="p-4 rounded-2xl bg-rose-50/90 border-2 border-rose-300 text-xs space-y-3">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-rose-600 text-2xl mt-0.5">warning</span>
                                <div class="flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <?php if (!$isNotesSufficient): ?>
                                            <strong class="text-rose-950 font-extrabold text-sm">Batas Kredit Nota Tercapai (<?= (int)$unpaidNotesCount ?> dari <?= (int)$maxUnpaidLimit ?> Nota Belum Lunas)</strong>
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-mono font-bold text-[11px]">
                                                Maksimal <?= (int)$maxUnpaidLimit ?> Nota / Bulan
                                            </span>
                                        <?php else: ?>
                                            <strong class="text-rose-950 font-extrabold text-sm">Plafon Kredit Nominal Tidak Mencukupi (Sisa Plafon: <?= format_rupiah($availableCredit) ?>)</strong>
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-mono font-bold text-[11px]">
                                                Total Tagihan: <?= format_rupiah($grandTotal) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-rose-800 leading-relaxed">
                                        <?php if (!$isNotesSufficient): ?>
                                            Sesuai kebijakan kredit tempo AkuAda, batas kredit diatur maksimal <strong><?= (int)$maxUnpaidLimit ?> nota yang belum terbayarkan dalam sebulan</strong>. Perusahaan Anda saat ini memiliki <strong><?= (int)$unpaidNotesCount ?> nota aktif yang belum lunas</strong>.
                                        <?php else: ?>
                                            Total nilai tagihan pengadaan saat ini (<strong><?= format_rupiah($grandTotal) ?></strong>) melebihi sisa plafon kredit aktif perusahaan Anda (<strong><?= format_rupiah($availableCredit) ?></strong> dari total limit <?= format_rupiah($creditLimit) ?>).
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-rose-200/80 text-[11px]">
                                <div class="p-2.5 rounded-xl bg-white border border-rose-200">
                                    <span class="text-slate-400 block">Nota Belum Lunas:</span>
                                    <strong class="font-mono text-rose-900"><?= (int)$unpaidNotesCount ?> Nota</strong>
                                </div>
                                <div class="p-2.5 rounded-xl bg-white border border-rose-200">
                                    <span class="text-slate-400 block">Batas Maksimal:</span>
                                    <strong class="font-mono text-slate-800"><?= (int)$maxUnpaidLimit ?> Nota / Bulan</strong>
                                </div>
                                <div class="p-2.5 rounded-xl bg-rose-100/80 border border-rose-300">
                                    <span class="text-rose-700 font-semibold block">Sisa Kuota Kredit:</span>
                                    <strong class="font-mono text-rose-900"><?= (int)$remainingNotes ?> Nota</strong>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <span class="text-[11px] text-rose-800 font-medium">
                                    Pilih <strong>"Tetap Open PO (Pengajuan Over-Limit)"</strong> di bawah, atau selesaikan pelunasan tagihan PO sebelumnya:
                                </span>
                                <div class="flex items-center gap-2">
                                    <a href="<?= base_url('customer/payables') ?>" class="px-3 py-1.5 rounded-lg bg-white hover:bg-rose-100 text-rose-800 border border-rose-300 font-bold text-[11px] flex items-center gap-1 transition">
                                        <span class="material-symbols-outlined text-[14px]">payments</span> Lunasi Tagihan Sebelumnya
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-3">
                        <?php
                        $defaultTopChecked = in_array(14, $allowedTopTerms) ? 14 : ($allowedTopTerms[0] ?? 14);
                        $creditShortfall = max(0, (float)($grandTotal ?? 0) - (float)($availableCredit ?? 0));
                        foreach ($allowedTopTerms as $topDay):
                            $isDefTop = ($topDay === $defaultTopChecked);
                        ?>
                            <?php if (!empty($isTopApproved) && empty($hasOverdue) && $isSufficientCredit): ?>
                                <label class="payment-method-option flex items-start gap-3 p-4 rounded-xl <?= $isDefTop ? 'border-2 border-purple-500 bg-purple-50/40' : 'border border-slate-200 hover:border-purple-300' ?> cursor-pointer transition hover:bg-purple-50/70">
                                    <input type="radio" name="payment_method" value="top_<?= $topDay ?>" <?= $isDefTop ? 'checked' : '' ?> onchange="toggleOverlimitBox()" class="mt-1 text-purple-600 focus:ring-purple-500">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-900 text-xs">Term of Payment <?= $topDay ?> Hari (TOP <?= $topDay ?>)<?= $isDefTop ? ' - Direkomendasikan' : '' ?></span>
                                            <span class="badge-top text-[10px]">Tempo <?= $topDay ?> Hari • Sisa Kuota (<?= (int)$remainingNotes ?> Nota)</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Pembayaran maksimal <?= $topDay ?> hari kalender setelah BAST sah. <strong>Pengiriman dikunci ke alamat resmi PT terdaftar.</strong></p>
                                    </div>
                                </label>
                            <?php elseif (!empty($isTopApproved) && empty($hasOverdue) && !$isSufficientCredit): ?>
                                <!-- Visual Locked Indicator when Insufficient Credit -->
                                <div class="flex items-start gap-3 p-3.5 rounded-xl border border-rose-200 bg-rose-50/40 opacity-75 cursor-not-allowed">
                                    <input type="radio" disabled class="mt-1 text-rose-300 cursor-not-allowed">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="font-bold text-slate-500 text-xs line-through">Term of Payment <?= $topDay ?> Hari (TOP <?= $topDay ?> Reguler)</span>
                                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-300 text-[10px] font-bold">
                                                <?php if (!$isNotesSufficient): ?>
                                                    ⚠️ Batas <?= (int)$maxUnpaidLimit ?> Nota Tercapai (<?= (int)$unpaidNotesCount ?> Belum Lunas)
                                                <?php else: ?>
                                                    ⚠️ Melebihi Plafon (Defisit <?= format_rupiah($creditShortfall) ?>)
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-rose-600/80 mt-0.5">Gunakan opsi <strong>Tetap Open PO (Pengajuan Over-Limit)</strong> di bawah atau bayar via Bank Virtual Account.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 opacity-60 cursor-not-allowed">
                                    <input type="radio" disabled class="mt-1 text-slate-300 cursor-not-allowed">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-500 text-xs line-through">Term of Payment <?= $topDay ?> Hari (TOP <?= $topDay ?>)</span>
                                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                                <?= !empty($hasOverdue) ? '🔒 Terkunci Tunggakan Overdue' : '🔒 Khusus Persetujuan TOP Admin' ?>
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-0.5"><?= esc($topCheck['block_reason'] ?? 'Fasilitas kredit tempo hanya aktif setelah disetujui khusus oleh Admin AkuAda.') ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <!-- SPECIAL OPTION WHEN OVER-LIMIT: Hanya untuk buyer yang SUDAH disetujui TOP dan TIDAK overdue -->
                        <?php if (!empty($canOverlimit)): ?>
                            <div class="rounded-2xl border-2 border-amber-500 bg-amber-50/50 p-4 space-y-3 shadow-sm">
                                <label class="flex items-start gap-3 cursor-pointer">
                                    <input type="radio" name="payment_method" value="overlimit_top" id="radioOverlimitTop" checked onchange="toggleOverlimitBox()" class="mt-1 text-amber-600 focus:ring-amber-500">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-extrabold text-amber-950 text-xs flex items-center gap-1.5">
                                                <span class="material-symbols-outlined text-[16px] text-amber-600">bolt</span>
                                                Tetap Open PO dengan Pengajuan Over-Limit TOP (Menunggu Approval Plafon Admin)
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-extrabold">
                                                Tetap Bisa Open PO
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-amber-900 mt-1 leading-relaxed">
                                            PO Anda <strong>tetap diterbitkan sekarang</strong> dan masuk ke antrean prioritas Superadmin AkuAda untuk persetujuan penambahan kuota kredit nota di atas batas <?= (int)$maxUnpaidLimit ?> nota.
                                        </p>
                                    </div>
                                </label>

                                <!-- Overlimit Tenor & Reason Inputs -->
                                <div id="overlimitDetailBox" class="pl-7 pt-2 border-t border-amber-200/80 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                    <div>
                                        <label class="block font-bold text-amber-950 mb-1 text-[11px]">Pilih Tenor TOP yang Diajukan:</label>
                                        <select name="overlimit_top_days" class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white font-bold text-slate-900">
                                            <?php foreach ($allowedTopTerms as $tDay): ?>
                                                 <option value="<?= $tDay ?>" <?= $tDay === $defaultTopChecked ? 'selected' : '' ?>>TOP <?= $tDay ?> Hari Kalender</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block font-bold text-amber-950 mb-1 text-[11px]">Catatan / Alasan Pengajuan Over-Limit ke Admin:</label>
                                        <input type="text" name="overlimit_reason" value="Kebutuhan pengadaan operasional mendesak, mohon persetujuan ekstra plafon TOP."
                                               placeholder="Contoh: Proyek tender baru / pelunasan invoice sebelumnya sedang diproses finance..."
                                               class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white text-slate-800 font-medium">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Bank Virtual Account (Always available — default bila TOP tidak aktif/overdue) -->
                        <?php $defaultVaChecked = empty($isTopApproved) || !empty($hasOverdue); ?>
                        <label class="payment-method-option flex items-start gap-3 p-4 rounded-xl <?= $defaultVaChecked ? 'border-2 border-purple-500 bg-purple-50/40 shadow-sm' : 'border border-slate-200 hover:border-purple-300' ?> cursor-pointer transition">
                            <input type="radio" name="payment_method" value="bank_va" <?= $defaultVaChecked ? 'checked' : '' ?> onchange="toggleOverlimitBox()" class="mt-1 text-purple-600 focus:ring-purple-500">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <?php
                                        $checkoutBanks = get_akuada_bank_accounts();
                                        $checkoutBankNames = !empty($checkoutBanks)
                                            ? implode(', ', array_column($checkoutBanks, 'name'))
                                            : 'Transfer Bank Escrow AkuAda';
                                    ?>
                                    <span class="font-bold text-slate-900 text-xs">Transfer Bank / Virtual Account (<?= esc($checkoutBankNames) ?>)</span>
                                    <span class="px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Langsung Aktif & Bisa Digunakan (Non-Kredit)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Bayar langsung melalui corporate internet banking tanpa memotong kuota kredit TOP perusahaan Anda. PO dan Faktur tetap diterbitkan resmi.</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 3. Shipping & Delivery Instruction -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <span class="material-symbols-outlined text-pink-600">local_shipping</span>
                        <h2 class="text-sm font-bold text-slate-800">3. Alamat Pengiriman Kantor / Gudang Logistik</h2>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <label class="block text-slate-600 font-semibold">Alamat Lengkap Pengiriman Kantor:</label>
                                <span id="shippingAddressLockBadge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-bold inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">lock</span>
                                    Terkunci ke Alamat Resmi PT (Khusus Kredit TOP)
                                </span>
                            </div>
                            <?php
                                $shippingValue = !empty($defaultShippingAddress) 
                                    ? $defaultShippingAddress 
                                    : (!empty($buyerCompany['address']) ? $buyerCompany['address'] : '');
                            ?>
                            <textarea id="checkoutShippingAddress" name="shipping_address" data-official-address="<?= esc($officialAddress ?? $shippingValue) ?>" rows="3" required placeholder="Tuliskan alamat lengkap kantor, cabang, atau gudang perusahaan Anda tempat barang akan diantar..." class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:ring-2 focus:ring-purple-100 focus:border-purple-600"><?= esc($shippingValue) ?></textarea>
                            <p id="shippingAddressHint" class="text-[11px] text-slate-500 mt-1">Alamat pengiriman dibuat default sesuai alamat kantor pembeli yang terdaftar di profil perusahaan. Untuk pembayaran Bank VA, Anda bebas mengubah ke gudang/cabang lain; untuk Kredit TOP, alamat dikunci ke alamat resmi PT.</p>
                        </div>

                        <div>
                            <label class="block text-slate-600 font-semibold mb-1">Instruksi Khusus untuk Vendor / Logistik Pengiriman:</label>
                            <textarea name="customer_notes" rows="2" placeholder="Contoh: Harap lampirkan BAST 3 rangkap bermeterai, kirim pada hari kerja jam 09.00 - 16.00 WIB." class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:ring-2 focus:ring-purple-100 focus:border-purple-600"></textarea>
                        </div>

                        <!-- Faktur Pajak Toggle -->
                        <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="tax_invoice_required" name="tax_invoice_required" value="1" checked class="rounded text-blue-600 focus:ring-blue-500">
                                <label for="tax_invoice_required" class="font-bold text-blue-900 cursor-pointer">
                                    Terbitkan e-Faktur Pajak PPN <?= esc(format_tax_rate()) ?> Resmi DJP
                                </label>
                            </div>
                            <span class="text-[11px] text-blue-700 font-semibold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">shield</span> Tercatat ke NPWP Badan untuk Kredit Pajak Masukan
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 4. Custom Design & Specification Upload (Mediated by AkuAda) -->
                <div class="bg-white rounded-2xl p-6 border border-purple-200 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-purple-600">palette</span>
                            <h2 class="text-sm font-bold text-slate-800">4. Detail Desain & Spesifikasi Custom Barang (Opsional)</h2>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold flex items-center gap-1">
                            <span class="material-symbols-outlined text-[13px]">shield_lock</span> Langsung ke Mitra Supplier (Dimonitor AkuAda)
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-purple-50/70 border border-purple-200 text-xs text-purple-950 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-purple-600 text-[20px] mt-0.5 flex-shrink-0">verified_user</span>
                        <div class="space-y-0.5 leading-relaxed">
                            <strong class="font-bold block">Koordinasi Desain Custom Langsung dengan Mitra Supplier:</strong>
                            <p class="text-[11px] text-purple-800">
                                Jika barang yang dipesan membutuhkan cetak logo, seragam custom, kemasan khusus, atau blueprint teknis, unggah file dan detailnya di bawah ini. Spesifikasi langsung diterima oleh Mitra Supplier untuk menyiapkan <strong>Mockup Pra-Produksi</strong> agar bisa langsung Anda ACC sebelum produksi massal.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block text-slate-700 font-bold mb-1">Unggah File Desain / Logo / Blueprint Teknis (Opsional):</label>
                            <input type="file" name="design_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.rar,.ai,.cdr,.psd,.svg"
                                   class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3.5 py-2 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-600 file:text-white hover:file:bg-purple-700 cursor-pointer">
                            <p class="text-[10px] text-slate-400 mt-1">Format didukung: PDF, PNG, JPG, ZIP, AI, CDR, PSD, SVG (Maks. 10MB). Anda juga dapat menyusulkan file desain setelah PO terbit atau melalui Live Chat AkuAda.</p>
                        </div>

                        <div>
                            <label class="block text-slate-700 font-bold mb-1">Rincian Spesifikasi Desain (Ukuran, Warna Pantone/CMYK, Bahan, Posisi Logo):</label>
                            <textarea name="design_specs" rows="3" placeholder="Contoh: Cetak logo perusahaan 2 warna (Biru Navy #1E3A8A & Putih) di bagian dada kiri ukuran lebar 8cm, bahan bordir komputer rapat, sertakan sample mockup sebelum produksi." class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:ring-2 focus:ring-purple-100 focus:border-purple-600"></textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Order PO Summary & Submit (4 Cols) -->
            <div class="lg:col-span-4 bg-white rounded-2xl p-6 border border-purple-200 shadow-xl shadow-purple-900/5 space-y-5 sticky top-24">
                <div class="pb-3 border-b border-slate-100 space-y-1.5">
                    <h3 class="text-sm font-bold text-slate-900">Rincian Dokumen PO</h3>
                    <?php if (!empty($checkoutVendor)): ?>
                        <div class="flex items-center gap-2 text-[11px] bg-purple-50 border border-purple-100 rounded-xl px-2.5 py-1.5 text-purple-900">
                            <span class="material-symbols-outlined text-[15px] text-purple-600 flex-shrink-0">storefront</span>
                            <div class="min-w-0">
                                <strong class="block truncate"><?= esc(is_admin_session() ? ((!empty($checkoutVendor['legal_type']) ? $checkoutVendor['legal_type'] . ' ' : '') . $checkoutVendor['company_name']) : get_company_masked_name($checkoutVendor['id'] ?? 0, 'vendor')) ?></strong>
                                <span class="text-[10px] text-purple-700">Pengiriman dari <?= esc($checkoutVendor['city'] ?? 'Indonesia') ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="space-y-3 text-xs max-h-60 overflow-y-auto pr-1">
                    <?php foreach ($cart as $item): ?>
                        <div class="flex justify-between items-start text-slate-700 pb-2 border-b border-slate-100">
                            <div>
                                <span class="font-bold block"><?= esc($item['name']) ?></span>
                                <?php if (!empty($item['variant_label'])): ?>
                                    <span class="inline-block text-[10px] font-semibold text-purple-700 bg-purple-50 border border-purple-200 rounded px-1.5 py-0.5 my-0.5">
                                        <?= esc($item['variant_label']) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-[11px] text-slate-400 block"><?= $item['qty'] ?> <?= esc($item['uom']) ?> × <?= format_rupiah($item['unit_price']) ?></span>
                            </div>
                            <span class="font-bold"><?= format_rupiah($item['subtotal']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-200 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Barang:</span>
                        <span class="font-bold text-slate-800"><?= format_rupiah($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PPN <?= esc(format_tax_rate()) ?> (e-Faktur DJP):</span>
                        <span class="font-bold text-blue-700"><?= format_rupiah($ppnTotal) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Kirim Logistik:</span>
                        <span class="font-bold text-emerald-600"><?= $shipAmt > 0 ? format_rupiah($shipAmt) : 'Rp 0 (' . esc($freeRegion) . ')' ?></span>
                    </div>
                    <div class="border-t border-slate-200 pt-3 flex justify-between items-baseline font-bold">
                        <span class="text-sm text-slate-900">Total Nilai Tagihan:</span>
                        <span class="text-xl text-purple-900 font-extrabold"><?= format_rupiah($grandTotal) ?></span>
                    </div>
                </div>

                <button type="submit" class="w-full btn-akuada-primary py-3.5 text-sm flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                    <span>Konfirmasi & Terbitkan PO Resmi</span>
                </button>

                <p class="text-[11px] text-slate-400 text-center leading-normal">
                    Dengan menerbitkan PO, Anda menyetujui syarat & ketentuan pengadaan B2B AkuAda serta verifikasi dokumen Berita Acara Serah Terima (BAST).
                </p>
            </div>

        </div>
    </form>
</div>

<script>
function toggleOverlimitBox() {
    const box = document.getElementById('overlimitDetailBox');
    const radio = document.getElementById('radioOverlimitTop');
    if (box && radio) {
        if (radio.checked) {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    // Sinkronkan highlight border aktif pada opsi metode pembayaran
    document.querySelectorAll('.payment-method-option').forEach(function(lbl) {
        const inp = lbl.querySelector('input[name="payment_method"]');
        if (!inp) return;
        if (inp.checked) {
            lbl.classList.remove('border', 'border-slate-200');
            lbl.classList.add('border-2', 'border-purple-500', 'bg-purple-50/40');
        } else {
            lbl.classList.remove('border-2', 'border-purple-500', 'bg-purple-50/40', 'shadow-sm');
            lbl.classList.add('border', 'border-slate-200');
        }
    });

    // Kunci alamat pengiriman ke alamat resmi PT jika metode pembayaran adalah Kredit TOP
    const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'bank_va';
    const isTopSelected = selectedMethod.startsWith('top_') || selectedMethod === 'overlimit_top';
    const addrEl = document.getElementById('checkoutShippingAddress');
    const lockBadge = document.getElementById('shippingAddressLockBadge');
    const hintEl = document.getElementById('shippingAddressHint');

    if (addrEl) {
        if (isTopSelected) {
            const official = addrEl.getAttribute('data-official-address') || '';
            if (official.trim() !== '') {
                addrEl.value = official;
            }
            addrEl.readOnly = true;
            addrEl.classList.add('bg-amber-50/50', 'border-amber-300', 'text-slate-700', 'cursor-not-allowed');
            if (lockBadge) lockBadge.classList.remove('hidden');
            if (hintEl) hintEl.textContent = 'Demi keamanan anti-penyalahgunaan kredit, pesanan TOP wajib dikirimkan ke alamat kantor/gudang resmi PT yang terdaftar & terverifikasi Admin.';
        } else {
            addrEl.readOnly = false;
            addrEl.classList.remove('bg-amber-50/50', 'border-amber-300', 'text-slate-700', 'cursor-not-allowed');
            if (lockBadge) lockBadge.classList.add('hidden');
            if (hintEl) hintEl.textContent = 'Alamat pengiriman default mengikuti alamat kantor terdaftar. Untuk pembayaran Bank VA (Non-Kredit), Anda dapat mengubahnya jika barang dikirim ke gudang/cabang lain.';
        }
    }
}

document.addEventListener('DOMContentLoaded', toggleOverlimitBox);
</script>

<?= $this->endSection() ?>
