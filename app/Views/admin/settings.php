<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>
<?php
    $gen = $settings['general'] ?? [];
    $tax = $settings['tax'] ?? [];
    $pay = $settings['payment'] ?? [];
    $fee = $settings['fee'] ?? [];
    $inv = $settings['invoice'] ?? [];
    $des = $settings['design'] ?? [];
    $chatSec = $settings['chat_security'] ?? [];

    $val = function(array $grp, string $key, string $default = '') {
        return $grp[$key]['setting_value'] ?? get_system_setting($key, $default);
    };
?>

<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold uppercase tracking-wider">Arsitektur Modular Terpusat</span>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Pengaturan Sistem, Invoice, Pajak & Kebijakan B2B</h1>
            <p class="text-xs text-slate-500 mt-0.5">Seluruh halaman marketplace, PO, BAST, e-Faktur, dan Invoice terhubung langsung dengan konfigurasi di bawah ini.</p>
        </div>
    </div>

    <!-- Interactive Tab Navigation Bar -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-sm flex flex-wrap gap-1.5" role="tablist">
        <button type="button" onclick="switchSettingsTab('tab-general')" id="btn-tab-general"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-purple-600 text-white shadow-sm">
            <span class="material-symbols-outlined text-[18px]">domain</span>
            <span>1. Identitas & Kontak</span>
        </button>
        <button type="button" onclick="switchSettingsTab('tab-tax')" id="btn-tab-tax"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100">
            <span class="material-symbols-outlined text-[18px]">receipt</span>
            <span>2. Pajak & e-Faktur</span>
        </button>
        <button type="button" onclick="switchSettingsTab('tab-payment')" id="btn-tab-payment"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100">
            <span class="material-symbols-outlined text-[18px]">event_repeat</span>
            <span>3. Kredit TOP & Logistik</span>
        </button>
        <button type="button" onclick="switchSettingsTab('tab-vendor')" id="btn-tab-vendor"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100">
            <span class="material-symbols-outlined text-[18px]">monetization_on</span>
            <span>4. Fee Vendor & Cashback</span>
        </button>
        <button type="button" onclick="switchSettingsTab('tab-invoice')" id="btn-tab-invoice"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100">
            <span class="material-symbols-outlined text-[18px]">description</span>
            <span>5. Invoice, Bank & TTD</span>
        </button>
        <button type="button" onclick="switchSettingsTab('tab-chat-security')" id="btn-tab-chat-security"
                class="settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100">
            <span class="material-symbols-outlined text-[18px]">shield_lock</span>
            <span>6. Anti-Bypass Chat</span>
        </button>
    </div>

    <form action="<?= base_url('admin/settings/update') ?>" method="POST" class="space-y-6">
        <input type="hidden" name="active_tab" id="active_tab_input" value="tab-general">

        <!-- =========================================================
             TAB 1: IDENTITAS & KONTAK PLATFORM
             ========================================================= -->
        <div id="panel-tab-general" class="settings-tab-panel bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-600">domain</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">1. Identitas Aplikasi, Hero Banner & Layanan Pelanggan B2B</h2>
                        <p class="text-[11px] text-slate-500">Data ini ditampilkan pada navbar, beranda marketplace, halaman informasi, dan footer.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">Profil Platform</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Aplikasi / Brand Utama:</label>
                    <input type="text" name="app_name" value="<?= esc($val($gen, 'app_name', 'AkuAda')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-bold text-purple-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sub-brand Header:</label>
                    <input type="text" name="app_subtitle" value="<?= esc($val($gen, 'app_subtitle', 'B2B E-Procurement')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Website Resmi Platform (URL / Domain Utama):</label>
                    <input type="text" name="app_website" value="<?= esc($val($gen, 'app_website', 'akuada.appsbee.my.id')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono text-purple-900 font-bold"
                           placeholder="akuada.appsbee.my.id">
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Tagline Resmi Platform (Hero & Meta):</label>
                    <input type="text" name="app_tagline" value="<?= esc($val($gen, 'app_tagline', 'Solusi Terlengkap Pengadaan Operasional Perusahaan Anda')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Singkat Platform (Footer):</label>
                    <textarea name="app_description" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600"><?= esc($val($gen, 'app_description', 'AkuAda hadir memastikan setiap kebutuhan operasional perusahaan Anda terpenuhi dengan tepat, cepat, dan transparan. E-Procurement B2B terpercaya di Indonesia dengan fleksibilitas TOP, harga bertingkat grosir korporat, dan kelengkapan faktur pajak resmi.')) ?></textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email Layanan Pengadaan B2B:</label>
                    <input type="email" name="contact_email" value="<?= esc($val($gen, 'contact_email', 'b2b@akuada.co.id')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Call Center Pengadaan Korporat:</label>
                    <input type="text" name="contact_phone" value="<?= esc($val($gen, 'contact_phone', '(021) 5088-9900')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">WhatsApp Dedicated Account:</label>
                    <input type="text" name="contact_whatsapp" value="<?= esc($val($gen, 'contact_whatsapp', '+62 811-9988-2200')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                </div>

                <!-- Alamat Kantor Pusat Operasional AkuAda -->
                <div class="md:col-span-2 p-4 bg-purple-50/60 rounded-2xl border-2 border-purple-200/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-purple-700 text-[20px]">location_on</span>
                            <span class="text-xs font-bold text-slate-900 uppercase tracking-wide">Alamat Kantor Pusat Operasional AkuAda (Head Office & Surat-Menyurat)</span>
                        </div>
                        <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-purple-200 text-purple-900 font-bold">Kop Surat &amp; Footer</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Alamat Gedung / Jalan (Baris 1):</label>
                            <input type="text" name="inv_issuer_address_1" id="gen_inv_issuer_address_1" 
                                   value="<?= esc($val($inv, 'inv_issuer_address_1', 'Randuares Kel. Kumpulrejo, Kec. Argomulyo')) ?>"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 bg-white"
                                   placeholder="Contoh: Randuares Kel. Kumpulrejo, Kec. Argomulyo">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kota &amp; Kode Pos (Baris 2):</label>
                            <input type="text" name="inv_issuer_address_2" id="gen_inv_issuer_address_2" 
                                   value="<?= esc($val($inv, 'inv_issuer_address_2', 'Kota Salatiga 50734')) ?>"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 bg-white"
                                   placeholder="Contoh: Kota Salatiga 50734">
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500">
                        Alamat ini otomatis ditampilkan pada footer website, kop surat resmi penawaran harga (Quotation), Faktur Invoice komersial, Faktur Pajak, Surat Jalan, dan BAST.
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Jam Operasional Layanan B2B:</label>
                    <input type="text" name="contact_hours" value="<?= esc($val($gen, 'contact_hours', 'Senin - Jumat, 08:30 - 17:30 WIB')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Password Default Akun Baru:</label>
                    <input type="text" name="default_account_password" value="<?= esc($val($gen, 'default_account_password', 'admin123')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono font-bold text-purple-800">
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 2: PAJAK & INTEGRASI E-FAKTUR DJP
             ========================================================= -->
        <div id="panel-tab-tax" class="settings-tab-panel hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600">receipt</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">2. Tarif Pajak & Penomoran e-Faktur Resmi DJP</h2>
                        <p class="text-[11px] text-slate-500">Mengubah tarif PPN di sini otomatis menghitung ulang seluruh invoice, PO, keranjang, dan produk.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold">Otomatisasi Fiskal</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/40 space-y-1.5">
                    <label class="block font-bold text-blue-950">Tarif Standar PPN (%):</label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.1" min="0" max="100" name="ppn_rate" value="<?= esc($val($tax, 'ppn_rate', '11')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-blue-300 bg-white focus:border-blue-600 font-black text-base text-blue-900 font-mono">
                        <span class="text-blue-700 font-bold text-sm">%</span>
                    </div>
                    <p class="text-[10px] text-blue-800">Otomatis diterapkan ke semua Invoice Buyer, Faktur Vendor, PO, dan Katalog.</p>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-1.5">
                    <label class="block font-bold text-slate-700">Tarif PPh Pasal 22 (%):</label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.1" min="0" max="100" name="pph_22_rate" value="<?= esc($val($tax, 'pph_22_rate', '1.5')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-blue-600 font-bold text-base text-slate-900 font-mono">
                        <span class="text-slate-500 font-bold text-sm">%</span>
                    </div>
                    <p class="text-[10px] text-slate-500">Berlaku untuk pengadaan instansi pemerintah, BUMN, dan badan usaha tertentu.</p>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-1.5">
                    <label class="block font-bold text-slate-700">Kode Awalan Nomor Seri e-Faktur (NSFP):</label>
                    <input type="text" name="tax_nsfp_prefix" value="<?= esc($val($tax, 'tax_nsfp_prefix', '010.002-26.')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-blue-600 font-mono font-bold text-slate-900">
                    <p class="text-[10px] text-slate-500">Awalan standar penomoran otomatis faktur pajak keluaran DJP.</p>
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 3: KEBIJAKAN KREDIT TEMPO (TOP) & BIAYA LOGISTIK
             ========================================================= -->
        <div id="panel-tab-payment" class="settings-tab-panel hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-600">event_repeat</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">3. Kebijakan Kredit Tempo (Term of Payment / TOP) & Biaya Logistik</h2>
                        <p class="text-[11px] text-slate-500">Mengatur opsi tenor pembayaran saat checkout, plafon kredit perusahaan, dan tarif pengiriman.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">TOP & Pengiriman</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Default Global Kebijakan TOP (Batas Nota + Plafon Kredit) -->
                <div class="p-4 rounded-xl border-2 border-purple-300 bg-purple-50/60 space-y-3 md:col-span-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-black text-purple-950 text-sm flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-purple-700 text-lg">credit_score</span>
                            <span>Standar Default Kredit TOP (Berlaku Bila Belum Diatur Khusus per Buyer)</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-purple-200 text-purple-900 text-[10px] font-extrabold">Fallback Global · Tanpa DP</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="bg-white p-3 rounded-xl border border-purple-200 space-y-1">
                            <label class="block font-bold text-purple-950 text-[11px]">Default Batas Nota TOP Aktif:</label>
                            <div class="flex items-center gap-1.5">
                                <input type="number" min="1" max="20" name="max_unpaid_notes_limit"
                                       value="<?= esc($val($pay, 'max_unpaid_notes_limit', '3')) ?>"
                                       class="w-full px-3 py-2 rounded-lg border border-purple-300 bg-white font-mono font-black text-purple-950 text-sm">
                                <span class="font-bold text-purple-800 text-[11px] whitespace-nowrap">Nota</span>
                            </div>
                            <p class="text-[10px] text-slate-500">Maksimal PO TOP belum lunas secara bersamaan.</p>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-purple-200 space-y-1">
                            <label class="block font-bold text-purple-950 text-[11px]">Default Plafon Kredit TOP (Rp):</label>
                            <input type="number" min="0" step="1000000" name="default_credit_limit"
                                   value="<?= esc($val($pay, 'default_credit_limit', '100000000')) ?>"
                                   class="w-full px-3 py-2 rounded-lg border border-purple-300 bg-white font-mono font-black text-purple-950 text-sm">
                            <p class="text-[10px] text-slate-500">Otomatis dipakai jika plafon buyer belum disetup khusus.</p>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-indigo-200 space-y-1">
                            <label class="block font-bold text-indigo-950 text-[11px]">Plafon Maksimal Pengajuan (Rp):</label>
                            <input type="number" min="0" step="5000000" name="max_credit_limit"
                                   value="<?= esc($val($pay, 'max_credit_limit', '500000000')) ?>"
                                   class="w-full px-3 py-2 rounded-lg border border-indigo-300 bg-white font-mono font-bold text-indigo-950 text-sm">
                            <p class="text-[10px] text-slate-500">Batas atas pengajuan naik plafon oleh Buyer.</p>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-indigo-200 space-y-1">
                            <label class="block font-bold text-indigo-950 text-[11px]">Kelipatan Kenaikan Plafon (Rp):</label>
                            <input type="number" min="1000000" step="1000000" name="credit_step_amount"
                                   value="<?= esc($val($pay, 'credit_step_amount', '25000000')) ?>"
                                   class="w-full px-3 py-2 rounded-lg border border-indigo-300 bg-white font-mono font-bold text-indigo-950 text-sm">
                            <p class="text-[10px] text-slate-500">Langkah kelipatan saat naik plafon / approve over-limit.</p>
                        </div>
                    </div>

                    <p class="text-[10px] text-purple-900 leading-relaxed">
                        <strong>Aturan Sistem:</strong> Jika di menu <a href="<?= base_url('admin/buyers') ?>" class="underline font-bold">Buyer &amp; Saldo Cashback</a> suatu perusahaan sudah diatur plafon &amp; batas nota tersendiri, maka sistem memakai nilai khusus buyer tersebut. Jika belum diisi, otomatis mengambil default di atas. Pembayaran <strong>tidak mengenal DP</strong> — Buyer yang belum memenuhi syarat TOP wajib bayar penuh 100% melalui Bank VA.
                    </p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Opsi Hari TOP yang Diizinkan:</label>
                    <input type="text" name="allowed_top_terms" value="<?= esc($val($pay, 'allowed_top_terms', '14,30,60,90')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono font-bold text-purple-900">
                    <p class="text-[10px] text-slate-400 mt-1">Pisahkan dengan koma (contoh: 14,30,60,90). Otomatis muncul pada opsi tenor checkout.</p>
                </div>

                <div>
                    <label class="block font-bold text-emerald-800 mb-1">Biaya Logistik & Pengiriman Default (Rp):</label>
                    <input type="number" name="default_shipping_amount" value="<?= esc($val($pay, 'default_shipping_amount', '0')) ?>" min="0" step="5000"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/40 focus:border-emerald-600 font-mono font-bold text-emerald-900">
                    <p class="text-[10px] text-slate-400 mt-1">Biaya pengiriman standar pada PO & Invoice (isi 0 jika gratis ongkir).</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Cakupan Wilayah Pengiriman Korporat:</label>
                    <input type="text" name="free_shipping_region" value="<?= esc($val($pay, 'free_shipping_region', 'Jabodetabek & Nasional')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    <p class="text-[10px] text-slate-400 mt-1">Ditampilkan pada informasi pengiriman di katalog & keranjang.</p>
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 4: PENGATURAN FEE VENDOR & CASHBACK BUYER
             ========================================================= -->
        <div id="panel-tab-vendor" class="settings-tab-panel hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">monetization_on</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">4. Pengaturan Fee Vendor, Cashback Buyer & Tenor Pencairan</h2>
                        <p class="text-[11px] text-slate-500">Konfigurasi komisi platform yang dipotong dari vendor, cashback saldo untuk buyer, dan jatuh tempo hutang ke vendor.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Komisi & Cashback</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl border-2 border-purple-300 bg-purple-50/60 space-y-1.5">
                    <label class="block font-bold text-purple-950 flex items-center justify-between">
                        <span>Cashback Saldo Buyer (%):</span>
                        <span class="px-2 py-0.5 rounded bg-purple-200 text-purple-900 text-[10px] font-extrabold">Default 1%</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.1" min="0" max="100" name="buyer_cashback_percent"
                               value="<?= esc($val($fee, 'buyer_cashback_percent', '1.0')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-purple-300 bg-white font-bold text-purple-950 font-mono">
                        <span class="text-purple-700 font-bold">%</span>
                    </div>
                    <p class="text-[10px] text-purple-800 leading-relaxed">Persentase reward cashback dari <strong>DPP (subtotal barang sebelum PPN &amp; ongkir)</strong> PO yang lunas. Masuk ke dompet saldo buyer korporat.</p>
                </div>

                <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 space-y-1.5">
                    <label class="block font-bold text-emerald-950 flex items-center justify-between">
                        <span>Tarif Fee Default Platform (%):</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-200 text-emerald-900 text-[10px] font-extrabold">Default 2.5%</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.1" min="0" max="100" name="vendor_fee_default_percent"
                               value="<?= esc($val($fee, 'vendor_fee_default_percent', '2.5')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-white font-bold text-slate-900 font-mono">
                        <span class="text-emerald-700 font-bold">%</span>
                    </div>
                    <p class="text-[10px] text-emerald-800 leading-relaxed">Komisi standar platform AkuAda yang dipotong dari subtotal penjualan vendor jika belum diatur khusus per mitra.</p>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-1.5">
                    <label class="block font-bold text-slate-700">Tenor Jatuh Tempo Pencairan Vendor (Hari):</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="vendor_payout_days" min="1" max="90"
                               value="<?= esc($val($fee, 'vendor_payout_days', '7')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-mono font-bold text-slate-900">
                        <span class="text-slate-500 font-bold text-xs">Hari</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Jangka waktu standar pelunasan dana ke rekening vendor terhitung sejak pesanan selesai (BAST).</p>
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 5: PENGATURAN INVOICE, REKENING PEMBAYARAN & TTD
             ========================================================= -->
        <div id="panel-tab-invoice" class="settings-tab-panel hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-6 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-600">description</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">5. Pengaturan Invoice AkuAda, Rekening Pembayaran & Pejabat Penandatangan</h2>
                        <p class="text-[11px] text-slate-500">Digunakan pada Invoice Penjualan Buyer, Faktur Settlement Vendor, Dokumen PO/BAST, dan Modal Pembayaran Hutang.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">Dokumen Resmi</span>
            </div>

            <!-- 5A. Rekening Pembayaran -->
            <div class="space-y-3">
                <?php $configuredBanks = get_akuada_bank_accounts(); ?>
                <input type="hidden" name="bank_accounts_submitted" value="1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-blue-600">account_balance</span>
                            <span>A. Rekening Bank Resmi &amp; Instruksi Pembayaran AkuAda</span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Opsional &amp; dinamis: hanya rekening yang diisi yang akan tampil di Invoice, PO, Checkout, dan Penawaran. Anda bisa menambah atau menghapus rekening sesuai kebutuhan.</p>
                    </div>
                    <button type="button" onclick="addSettingsBankCard()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-[16px]">add_circle</span>
                        <span>Tambah Rekening Bank</span>
                    </button>
                </div>

                <div id="settingsBankList" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($configuredBanks as $idx => $bank): ?>
                        <?php
                            $themes = [
                                ['card' => 'border-blue-200 bg-blue-50/40', 'title' => 'text-blue-900', 'input' => 'border-blue-300'],
                                ['card' => 'border-purple-200 bg-purple-50/40', 'title' => 'text-purple-900', 'input' => 'border-purple-300'],
                                ['card' => 'border-emerald-200 bg-emerald-50/40', 'title' => 'text-emerald-900', 'input' => 'border-emerald-300'],
                            ];
                            $t = $themes[$idx % count($themes)];
                        ?>
                        <div class="settings-bank-card p-4 rounded-xl border <?= $t['card'] ?> space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="bank-card-title font-extrabold <?= $t['title'] ?>">Rekening #<?= $idx + 1 ?></span>
                                <div class="flex items-center gap-1.5">
                                    <input type="text" name="bank_label[]" value="<?= esc($bank['label'] ?? ('Escrow ' . ($idx + 1))) ?>" placeholder="Escrow / VA"
                                           class="w-24 px-2 py-0.5 rounded bg-white border <?= $t['input'] ?> text-[10px] font-bold text-slate-700 text-center">
                                    <button type="button" onclick="removeSettingsBankCard(this)" class="btn-remove-bank <?= count($configuredBanks) <= 1 ? 'hidden' : '' ?> p-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 transition" title="Hapus rekening ini">
                                        <span class="material-symbols-outlined text-[14px]">delete</span>
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div class="col-span-2">
                                    <label class="block font-bold text-slate-700 mb-1">Nama Bank:</label>
                                    <input type="text" name="bank_name[]" value="<?= esc($bank['name'] ?? '') ?>" placeholder="Contoh: Bank Mandiri (Escrow)"
                                           class="w-full px-3 py-2 rounded-lg border <?= $t['input'] ?> bg-white font-bold text-slate-900">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Valuta:</label>
                                    <input type="text" name="bank_currency[]" value="<?= esc($bank['currency'] ?? 'IDR') ?>" placeholder="IDR"
                                           class="w-full px-2 py-2 rounded-lg border <?= $t['input'] ?> bg-white font-mono font-bold text-center">
                                </div>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nomor Rekening / VA:</label>
                                <input type="text" name="bank_number[]" value="<?= esc($bank['number'] ?? '') ?>" placeholder="Contoh: 122-00-1122334-5"
                                       class="w-full px-3 py-2 rounded-lg border <?= $t['input'] ?> bg-white font-mono font-bold text-slate-900">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Atas Nama (a/n):</label>
                                <input type="text" name="bank_holder[]" value="<?= esc($bank['holder'] ?? '') ?>" placeholder="Contoh: PT AkuAda Indonesia"
                                       class="w-full px-3 py-2 rounded-lg border <?= $t['input'] ?> bg-white font-semibold text-slate-800">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="settingsBankEmpty" class="<?= empty($configuredBanks) ? '' : 'hidden' ?> p-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-center text-xs text-slate-500">
                    Belum ada rekening bank yang ditambahkan. Klik <strong>+ Tambah Rekening Bank</strong> jika ingin menampilkan rekening di Invoice &amp; halaman pembayaran.
                </div>

                <script>
                function refreshSettingsBankNumbers() {
                    const cards = document.querySelectorAll('#settingsBankList .settings-bank-card');
                    cards.forEach((card, i) => {
                        const title = card.querySelector('.bank-card-title');
                        if (title) title.textContent = 'Rekening #' + (i + 1);
                        const delBtn = card.querySelector('.btn-remove-bank');
                        if (delBtn) delBtn.classList.toggle('hidden', cards.length <= 1);
                    });
                    const emptyBox = document.getElementById('settingsBankEmpty');
                    if (emptyBox) {
                        emptyBox.classList.toggle('hidden', cards.length > 0);
                    }
                }
                function addSettingsBankCard() {
                    const list = document.getElementById('settingsBankList');
                    const count = list.querySelectorAll('.settings-bank-card').length + 1;
                    const div = document.createElement('div');
                    div.className = 'settings-bank-card p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5';
                    div.innerHTML = `
                        <div class="flex items-center justify-between gap-2">
                            <span class="bank-card-title font-extrabold text-slate-800">Rekening #${count}</span>
                            <div class="flex items-center gap-1.5">
                                <input type="text" name="bank_label[]" value="Escrow ${count}" placeholder="Escrow / VA"
                                       class="w-24 px-2 py-0.5 rounded bg-white border border-slate-300 text-[10px] font-bold text-slate-700 text-center">
                                <button type="button" onclick="removeSettingsBankCard(this)" class="btn-remove-bank p-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 transition" title="Hapus rekening ini">
                                    <span class="material-symbols-outlined text-[14px]">delete</span>
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block font-bold text-slate-700 mb-1">Nama Bank:</label>
                                <input type="text" name="bank_name[]" value="" placeholder="Contoh: Bank BCA (Escrow)"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-bold text-slate-900">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Valuta:</label>
                                <input type="text" name="bank_currency[]" value="IDR" placeholder="IDR"
                                       class="w-full px-2 py-2 rounded-lg border border-slate-300 bg-white font-mono font-bold text-center">
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nomor Rekening / VA:</label>
                            <input type="text" name="bank_number[]" value="" placeholder="Contoh: 535-088-9900"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono font-bold text-slate-900">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Atas Nama (a/n):</label>
                            <input type="text" name="bank_holder[]" value="<?= esc(get_system_setting('app_name', 'AkuAda')) ?>" placeholder="Contoh: AkuAda"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800">
                        </div>
                    `;
                    list.appendChild(div);
                    refreshSettingsBankNumbers();
                }
                function removeSettingsBankCard(btn) {
                    const cards = document.querySelectorAll('#settingsBankList .settings-bank-card');
                    if (cards.length <= 1) return;
                    const card = btn.closest('.settings-bank-card');
                    if (!card) return;
                    const nameInput = card.querySelector('input[name="bank_name[]"]');
                    const numInput  = card.querySelector('input[name="bank_number[]"]');
                    const bName = (nameInput ? nameInput.value.trim() : '') || 'rekening ini';
                    const bNum  = numInput ? numInput.value.trim() : '';
                    const label = bNum ? `${bName} (${bNum})` : bName;
                    const doDelete = () => {
                        card.remove();
                        refreshSettingsBankNumbers();
                    };
                    if (typeof AkuAdaAlert !== 'undefined' && typeof AkuAdaAlert.confirm === 'function') {
                        AkuAdaAlert.confirm(
                            'Hapus Rekening Bank?',
                            `Apakah Anda yakin ingin menghapus ${label}? Jangan lupa klik Simpan Pengaturan setelahnya.`,
                            doDelete,
                            null,
                            'Ya, Hapus',
                            'warning'
                        );
                    } else if (window.confirm(`Hapus ${label}?`)) {
                        doDelete();
                    }
                }
                </script>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Catatan Instruksi Pembayaran Invoice:</label>
                        <input type="text" name="inv_payment_note" value="<?= esc($val($inv, 'inv_payment_note', 'Pembayaran dianggap sah apabila ditransfer ke rekening resmi di atas dengan mencantumkan Nomor Invoice pada kolom berita.')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email Konfirmasi Bukti Transfer:</label>
                        <input type="email" name="inv_billing_email" value="<?= esc($val($inv, 'inv_billing_email', 'billing@akuada.id')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                    </div>
                </div>
            </div>

            <!-- 5B. Pejabat Penandatangan & Stempel -->
            <div class="space-y-3 pt-4 border-t border-slate-100">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-purple-600">draw</span>
                    <span>B. Pejabat Penandatangan, Stempel Digital & Jabatan Dokumen PO/BAST</span>
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Salam Penutup Invoice:</label>
                        <input type="text" name="inv_sign_greeting" value="<?= esc($val($inv, 'inv_sign_greeting', 'Hormat Kami,')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Pejabat Penandatangan:</label>
                        <input type="text" name="inv_sign_name" value="<?= esc($val($inv, 'inv_sign_name', 'Dra. Maya Anggraini, Ak., CA.')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan Penandatangan:</label>
                        <input type="text" name="inv_sign_title" value="<?= esc($val($inv, 'inv_sign_title', 'Finance & Treasury Director')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Divisi Penerbit Faktur:</label>
                        <input type="text" name="inv_sign_division" value="<?= esc($val($inv, 'inv_sign_division', 'Finance & Corporate Accounting Division')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Teks Stempel Digital Utama:</label>
                        <input type="text" name="inv_seal_text" value="<?= esc($val($inv, 'inv_seal_text', 'AKUADA')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-bold uppercase">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Sub-teks Stempel Digital:</label>
                        <input type="text" name="inv_seal_subtext" value="<?= esc($val($inv, 'inv_seal_subtext', 'OFFICIAL SEAL')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono uppercase">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan TTD Vendor di PO/BAST:</label>
                        <input type="text" name="inv_vendor_default_title" value="<?= esc($val($inv, 'inv_vendor_default_title', 'Head of Corporate Sales')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan TTD Buyer di PO/BAST:</label>
                        <input type="text" name="inv_buyer_default_title" value="<?= esc($val($inv, 'inv_buyer_default_title', 'Senior Procurement Manager')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Masa Berlaku Surat Penawaran (Hari):</label>
                        <input type="number" min="1" max="90" name="inv_quotation_validity_days" value="<?= esc($val($inv, 'inv_quotation_validity_days', '14')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono font-bold text-purple-900">
                        <span class="text-[10px] text-slate-400">Standar B2B: 7–14 hari kalender sejak tanggal terbit Quotation.</span>
                    </div>
                </div>
            </div>

            <!-- 5C. Identitas Kop Surat, NPWP, NIB & Catatan Kaki -->
            <div class="space-y-3 pt-4 border-t border-slate-100">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-pink-600">verified_user</span>
                    <span>C. Identitas Kop Surat, Alamat Kantor, NPWP, NIB & Catatan Kaki Legal</span>
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Entitas Penerbit (Kop & TTD):</label>
                        <input type="text" name="inv_issuer_name" value="<?= esc($val($inv, 'inv_issuer_name', 'AKUADA')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Sub-judul Kop Surat:</label>
                        <input type="text" name="inv_issuer_subtitle" value="<?= esc($val($inv, 'inv_issuer_subtitle', 'Marketplace B2B & Solusi Pengadaan Terpadu')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Hotline Billing (Kop Invoice):</label>
                        <input type="text" name="inv_billing_phone" value="<?= esc($val($inv, 'inv_billing_phone', '(021) 5088-9900')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                    </div>
                    <div class="md:col-span-2 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs flex items-center justify-between">
                        <div>
                            <span class="font-bold text-slate-800 block">Alamat Kantor Pusat Penerbit (Kop Surat &amp; Footer):</span>
                            <span class="text-slate-600 text-[11px]">
                                <?= esc($val($inv, 'inv_issuer_address_1', 'Randuares Kel. Kumpulrejo, Kec. Argomulyo')) ?>, <?= esc($val($inv, 'inv_issuer_address_2', 'Kota Salatiga 50734')) ?>
                            </span>
                        </div>
                        <button type="button" onclick="switchSettingsTab('tab-general')" class="px-3 py-1.5 rounded-lg bg-purple-100 hover:bg-purple-200 text-purple-800 font-bold text-[11px] flex items-center gap-1 transition">
                            <span class="material-symbols-outlined text-[14px]">edit</span>
                            <span>Ubah di Tab 1</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">NPWP AkuAda:</label>
                            <input type="text" name="inv_issuer_npwp" value="<?= esc($val($inv, 'inv_issuer_npwp', '01.999.888.7-011.000')) ?>"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">NIB AkuAda:</label>
                            <input type="text" name="inv_issuer_nib" value="<?= esc($val($inv, 'inv_issuer_nib', '9120008899112')) ?>"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono">
                        </div>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block font-bold text-slate-700 mb-1">Catatan Kaki Legal (Footer Invoice):</label>
                        <input type="text" name="inv_footer_note" value="<?= esc($val($inv, 'inv_footer_note', 'Dokumen ini merupakan Faktur Penjualan Sah yang diterbitkan oleh sistem elektronik AkuAda sesuai ketentuan perpajakan dan transaksi elektronik Republik Indonesia.')) ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 6: KEAMANAN CHAT, ANTI-BYPASS & KATA/WEB TERLARANG
             ========================================================= -->
        <div id="panel-tab-chat-security" class="settings-tab-panel hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-rose-600">shield_lock</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">6. Proteksi Chat Langsung Buyer &harr; Vendor &amp; Filter Anti-Bypass</h2>
                        <p class="text-[11px] text-slate-500">Mencegah kebocoran nomor HP/WA, email, rekening pribadi, nama perusahaan/PIC asli, serta nama website atau marketplace serupa.</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-bold">Anti-Bypass Contact Guard</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Filter Anti-Bypass Chat:</label>
                    <?php $antiBypassOn = (string)$val($chatSec, 'chat_anti_bypass_enabled', '1'); ?>
                    <select name="chat_anti_bypass_enabled" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-800">
                        <option value="1" <?= $antiBypassOn === '1' ? 'selected' : '' ?>>AKTIF — Blokir otomatis pesan yang mengandung kontak/link/nama web terlarang &amp; catat log</option>
                        <option value="0" <?= $antiBypassOn === '0' ? 'selected' : '' ?>>NONAKTIF (Tidak disarankan)</option>
                    </select>
                </div>
                <div class="p-3.5 rounded-xl bg-purple-50 border border-purple-200 text-[11px] text-purple-900 space-y-1">
                    <strong class="font-bold block">Proteksi Otomatis yang Selalu Berjalan Saat Aktif:</strong>
                    <p class="leading-relaxed">&bull; Deteksi nomor HP/WA (+62, 08xx, spasi/strip, leetspeak, ejaan angka)<br>&bull; Deteksi email, URL/domain eksternal, @username, nomor rekening bank<br>&bull; Deteksi nama PT/CV &amp; nama PIC asli dari database perusahaan</p>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Daftar Nama Web / Marketplace Serupa, Sosmed &amp; Kata Terlarang (Pisahkan dengan koma):</label>
                <textarea name="chat_forbidden_keywords" rows="5" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 font-mono text-xs leading-relaxed"><?= esc($val($chatSec, 'chat_forbidden_keywords', get_default_chat_forbidden_keywords())) ?></textarea>
                <p class="text-[11px] text-slate-500 mt-1">
                    Tambahkan nama marketplace kompetitor, web serupa, aplikasi chat, atau kata kunci lain kapan saja (contoh: <code>tokopedia, shopee, ralali, indotrading, mbiz, instagram, tiktok, telegram</code>).
                </p>
            </div>
        </div>

        <!-- Sticky / Bottom Save Action Bar -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <span class="material-symbols-outlined text-purple-600 text-[18px]">sync</span>
                <span>Perubahan pada tab mana pun akan langsung diterapkan ke seluruh halaman & dokumen saat disimpan.</span>
            </div>
            <button type="submit" class="btn-akuada-primary px-8 py-3 text-xs shadow-lg">
                <span class="material-symbols-outlined text-[18px]">save</span>
                <span>Simpan Seluruh Pengaturan Sistem</span>
            </button>
        </div>

    </form>
</div>

<script>
function switchSettingsTab(tabId) {
    const panels = document.querySelectorAll('.settings-tab-panel');
    const buttons = document.querySelectorAll('.settings-tab-btn');

    panels.forEach(p => {
        if (p.id === 'panel-' + tabId) {
            p.classList.remove('hidden');
        } else {
            p.classList.add('hidden');
        }
    });

    buttons.forEach(b => {
        if (b.id === 'btn-' + tabId) {
            b.className = 'settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-purple-600 text-white shadow-sm';
        } else {
            b.className = 'settings-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 text-slate-600 hover:bg-slate-100';
        }
    });

    const hiddenInput = document.getElementById('active_tab_input');
    if (hiddenInput) hiddenInput.value = tabId;
    if (history.replaceState) {
        history.replaceState(null, null, '#' + tabId);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const flashTab = '<?= esc(session()->getFlashdata('active_tab') ?? '') ?>';
    let hash = flashTab || window.location.hash.replace('#', '');
    if (hash === 'invoice-settings') hash = 'tab-invoice';
    const validTabs = ['tab-general', 'tab-tax', 'tab-payment', 'tab-vendor', 'tab-invoice', 'tab-chat-security'];
    if (validTabs.includes(hash)) {
        switchSettingsTab(hash);
    }
});
</script>

<?= $this->endSection() ?>
