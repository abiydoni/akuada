<?= $this->extend('layouts/customer') ?>

<?= $this->section('customer_content') ?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Profil Legalitas & NPWP Perusahaan Pembeli</h1>
            <p class="text-xs text-slate-500 mt-0.5">Identitas badan usaha yang tercantum pada seluruh dokumen Purchase Order (PO), Surat Penawaran Resmi, dan Kontrak Kerjasama.</p>
        </div>
        <?php if (!empty($company['is_verified'])): ?>
            <a href="<?= base_url('customer/contract') ?>" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs flex items-center gap-1.5 shadow-md">
                <span class="material-symbols-outlined text-[18px]">gavel</span>
                <span>Buka Kontrak Kerjasama & Benefit Resmi</span>
            </a>
        <?php endif; ?>
    </div>

    <?php
        $topProfile = get_buyer_top_eligibility($company ?? null, 0);
    ?>
    <?php if (empty($company['is_verified'])): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-xs text-amber-950 flex items-start gap-3 shadow-xs">
            <span class="material-symbols-outlined text-amber-600 text-2xl flex-shrink-0 mt-0.5">hourglass_top</span>
            <div class="space-y-1">
                <strong class="font-extrabold text-amber-950 block text-xs">Data Legalitas Sedang Diverifikasi oleh Tim Compliance AkuAda</strong>
                <p class="text-amber-800 text-[11px] leading-relaxed">
                    Anda tetap dapat bertransaksi menggunakan <strong>Bank Virtual Account (Escrow)</strong>. Lengkapi berkas KYB &amp; rekening resmi PT di bawah untuk mempercepat verifikasi.
                </p>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-300 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </div>
                <div>
                    <strong class="font-extrabold text-emerald-950 block">1. Legalitas Perusahaan: Terverifikasi</strong>
                    <p class="text-emerald-800 text-[11px] mt-0.5">Akun resmi dapat mengakses Quotation, Kontrak Kerjasama, dan Cashback <?= esc(get_buyer_cashback_rate((int)($company['id'] ?? 0))) ?>%.</p>
                </div>
            </div>
            <div class="p-4 rounded-2xl <?= $topProfile['top_approved'] ? 'bg-purple-50 border border-purple-300' : 'bg-indigo-50 border border-indigo-200' ?> flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl <?= $topProfile['top_approved'] ? 'bg-purple-700' : 'bg-indigo-600' ?> text-white flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]"><?= $topProfile['top_approved'] ? 'credit_score' : 'shield_lock' ?></span>
                </div>
                <div>
                    <strong class="font-extrabold text-slate-900 block">
                        2. Fasilitas Kredit TOP: <?= $topProfile['top_approved'] ? ('Aktif (' . $topProfile['max_notes'] . ' Nota • Plafon ' . format_rupiah($topProfile['credit_limit']) . ')') : 'Nonaktif (Mode Bayar di Muka / VA)' ?>
                    </strong>
                    <p class="text-slate-600 text-[11px] mt-0.5">
                        <?= $topProfile['top_approved']
                            ? 'Alamat pengiriman untuk transaksi TOP dikunci ke alamat resmi PT. Mengubah alamat kantor akan menonaktifkan TOP sementara untuk verifikasi ulang.'
                            : 'Kredit TOP diaktifkan khusus oleh Admin setelah melengkapi berkas KYB (Surat Kuasa Direksi bermeterai, KTP Direksi, Selfie PIC, Rekening PT) & riwayat transaksi tunai (' . $topProfile['paid_cbd_count'] . ' lunas).' ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- View Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6 text-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-pink-600 via-purple-600 to-indigo-600 text-white flex items-center justify-center font-extrabold text-2xl shadow-md">
                    <?= esc(strtoupper(substr($company['company_name'] ?? 'PT', 0, 2))) ?>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900"><?= esc($company['company_name']) ?></h2>
                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 text-[10px] font-bold flex items-center gap-1">
                            <span class="material-symbols-outlined text-[12px]">verified</span> Corporate Verified
                        </span>
                    </div>
                    <p class="text-slate-500">Legalitas: <strong><?= esc($company['legal_type']) ?></strong> | Terdaftar: <?= date('d M Y', strtotime($company['created_at'])) ?></p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('editProfileBox').classList.toggle('hidden')" class="btn-akuada-primary px-4 py-2 text-xs flex items-center gap-1.5 self-start sm:self-auto">
                <span class="material-symbols-outlined text-[16px]">edit</span>
                <span>Ubah Data Legalitas & Alamat</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-3">
                <span class="font-bold text-slate-700 uppercase tracking-wider text-[11px] block text-purple-900">Data Fiskal & Kepatuhan Perpajakan</span>
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">NPWP Badan:</span>
                        <strong class="font-mono text-slate-800"><?= esc($company['npwp'] ?? '-') ?></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Nomor Induk Berusaha (NIB):</span>
                        <strong class="font-mono text-slate-800"><?= esc($company['nib'] ?? '-') ?></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Saldo Cashback Buyer:</span>
                        <strong class="text-pink-600 font-bold font-mono"><?= format_rupiah($company['cashback_balance'] ?? 0) ?></strong>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <span class="font-bold text-slate-700 uppercase tracking-wider text-[11px] block text-purple-900">Kontak Departemen Pengadaan & Pengiriman</span>
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Alamat Kantor / Gudang:</span>
                        <strong class="text-slate-800 text-right max-w-xs"><?= esc($company['address']) ?></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kota & Provinsi:</span>
                        <strong class="text-slate-800"><?= esc($company['city'] ?? '-') ?>, <?= esc($company['province'] ?? '-') ?></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Lead PIC &amp; Jabatan:</span>
                        <strong class="text-slate-800"><?= esc($company['pic_name']) ?><?= !empty($user['position']) ? ' (' . esc($user['position']) . ')' : '' ?></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Email Resmi:</span>
                        <strong class="text-slate-800"><?= esc($company['email']) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile Form (Hidden by default) -->
        <div id="editProfileBox" class="hidden pt-6 border-t border-slate-200 space-y-4 animate-in fade-in duration-150">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-600">edit_document</span>
                <span>Form Pembaruan Profil Perusahaan Pembeli</span>
            </h3>

            <form action="<?= base_url('customer/company-profile/update') ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Perusahaan *</label>
                        <input type="text" name="company_name" required value="<?= esc($company['company_name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Bentuk Badan Usaha *</label>
                        <select name="legal_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold">
                            <option value="PT" <?= ($company['legal_type'] ?? '') === 'PT' ? 'selected' : '' ?>>PT (Perseroan Terbatas)</option>
                            <option value="CV" <?= ($company['legal_type'] ?? '') === 'CV' ? 'selected' : '' ?>>CV (Commanditaire Vennootschap)</option>
                            <option value="BUMN" <?= ($company['legal_type'] ?? '') === 'BUMN' ? 'selected' : '' ?>>BUMN / BUMD</option>
                            <option value="Yayasan" <?= ($company['legal_type'] ?? '') === 'Yayasan' ? 'selected' : '' ?>>Yayasan / Lembaga</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">NPWP Badan (16 Digit) *</label>
                        <input type="text" name="npwp" required value="<?= esc($company['npwp']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nomor Induk Berusaha (NIB) *</label>
                        <input type="text" name="nib" required value="<?= esc($company['nib']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Alamat Gudang / Kantor Pengiriman *</label>
                        <textarea name="address" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300"><?= esc($company['address']) ?></textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kota *</label>
                        <input type="text" name="city" required value="<?= esc($company['city'] ?? 'Jakarta Selatan') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Provinsi *</label>
                        <input type="text" name="province" required value="<?= esc($company['province'] ?? 'DKI Jakarta') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama PIC &amp; Gelar Penandatangan *</label>
                        <input type="text" name="pic_name" required value="<?= esc($company['pic_name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" placeholder="Contoh: Budi Santoso, S.T., M.M.">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan Resmi PIC / Penandatangan *</label>
                        <input type="text" name="position" required value="<?= esc($user['position'] ?? 'PIC Procurement') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" placeholder="Contoh: PIC Procurement / Direktur Operasional">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. HP / WhatsApp PIC *</label>
                        <input type="text" name="pic_phone" required value="<?= esc($company['pic_phone']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Email Resmi *</label>
                        <input type="email" name="email" required value="<?= esc($company['email']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                    </div>

                    <!-- Rekening Bank Resmi Atas Nama PT (Anti-Fraud Verifikasi KYB) -->
                    <div class="md:col-span-2 pt-2 border-t border-slate-200">
                        <strong class="text-purple-900 font-extrabold block mb-2">Rekening Bank Resmi Atas Nama Perusahaan (Syarat Pengajuan Kredit TOP)</strong>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nama Bank PT</label>
                                <input type="text" name="bank_name" value="<?= esc($company['bank_name'] ?? '') ?>" placeholder="BCA / Mandiri / BNI" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">No. Rekening PT</label>
                                <input type="text" name="bank_account_number" value="<?= esc($company['bank_account_number'] ?? '') ?>" placeholder="Nomor Rekening Giro/PT" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Atas Nama (Sesuai Nama PT)</label>
                                <input type="text" name="bank_account_holder" value="<?= esc($company['bank_account_holder'] ?? ($company['company_name'] ?? '')) ?>" placeholder="PT ..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            </div>
                        </div>
                    </div>

                    <!-- Upload Berkas KYB Anti-Fraud -->
                    <div class="md:col-span-2 pt-2 border-t border-slate-200 space-y-2.5">
                        <strong class="text-purple-900 font-extrabold block">Berkas Legalitas &amp; KYB Pengajuan Kredit TOP (PDF / JPG / PNG, maks. 10MB)</strong>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Surat Kuasa Direksi (Bermeterai)</label>
                                <input type="file" name="power_of_attorney_file" accept=".pdf,.png,.jpg,.jpeg,.webp" class="w-full text-[11px] bg-slate-50 rounded-xl border border-slate-300 p-1.5">
                                <?php if (!empty($company['power_of_attorney_file'])): ?>
                                    <a href="<?= base_url($company['power_of_attorney_file']) ?>" target="_blank" class="text-[10px] text-emerald-700 font-bold hover:underline">✓ Sudah diunggah</a>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">KTP Direksi Penandatangan</label>
                                <input type="file" name="director_ktp_file" accept=".pdf,.png,.jpg,.jpeg,.webp" class="w-full text-[11px] bg-slate-50 rounded-xl border border-slate-300 p-1.5">
                                <?php if (!empty($company['director_ktp_file'])): ?>
                                    <a href="<?= base_url($company['director_ktp_file']) ?>" target="_blank" class="text-[10px] text-emerald-700 font-bold hover:underline">✓ Sudah diunggah</a>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Selfie PIC Memegang KTP</label>
                                <input type="file" name="pic_selfie_file" accept=".pdf,.png,.jpg,.jpeg,.webp" class="w-full text-[11px] bg-slate-50 rounded-xl border border-slate-300 p-1.5">
                                <?php if (!empty($company['pic_selfie_file'])): ?>
                                    <a href="<?= base_url($company['pic_selfie_file']) ?>" target="_blank" class="text-[10px] text-emerald-700 font-bold hover:underline">✓ Sudah diunggah</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('editProfileBox').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold">Batal</button>
                    <button type="submit" class="btn-akuada-primary px-6 py-2 text-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
