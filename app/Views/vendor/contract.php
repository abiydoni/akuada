<?php
$useAdminLayout = !empty($isAdminView);
?>
<?= $this->extend($useAdminLayout ? 'layouts/admin' : 'layouts/vendor') ?>

<?= $this->section($useAdminLayout ? 'admin_content' : 'vendor_content') ?>
<?php
$issuerCompany  = get_system_setting('inv_issuer_company', 'PT AkuAda Indonesia');
$issuerAddress  = get_system_setting('inv_issuer_address', 'Gedung Cyber Tower Lt. 12, Jl. HR. Rasuna Said, Jakarta Selatan');
$issuerNpwp     = get_system_setting('inv_issuer_npwp', '01.889.776.5-012.000');
$signerName     = get_system_setting('inv_signer_name', 'Hendra Wijaya, S.E., M.B.A.');
$signerPosition = get_system_setting('inv_signer_position', 'Direktur Operasional & Kemitraan B2B');

$vendorLegalName = trim(($company['legal_type'] ?? 'PT') . ' ' . ($company['company_name'] ?? 'Mitra Pemasok'));
if (str_starts_with(strtoupper($company['company_name'] ?? ''), strtoupper(($company['legal_type'] ?? 'PT') . ' '))) {
    $vendorLegalName = $company['company_name'];
}

$contractDate    = !empty($company['updated_at']) ? $company['updated_at'] : ($company['created_at'] ?? date('Y-m-d'));
$contractEndDate = date('Y-m-d', strtotime($contractDate . ' +1 year'));
$contractNumber  = 'PKS/AKUADA-VENDOR/' . date('Y/m', strtotime($contractDate)) . '/' . str_pad((string)$company['id'], 4, '0', STR_PAD_LEFT);

$commissionRate = (float)($company['commission_rate'] ?? get_default_vendor_fee_rate());
$netShareRate   = max(0, 100 - $commissionRate);
$payoutDays     = max(1, (int)get_system_setting('vendor_payout_days', 7));
$picName        = $user['name'] ?? ($company['pic_name'] ?? session('user_name') ?? 'Direktur / Pimpinan Vendor');
$picPosition    = $user['position'] ?? 'Direktur / Kuasa Penjualan B2B';
$vendorEmail    = $company['email'] ?? ($user['email'] ?? '-');
$vendorPhone    = $company['pic_phone'] ?? ($company['phone'] ?? '-');
$bankName       = $company['bank_name'] ?? 'Bank BCA Corporate';
$bankAccNo      = $company['bank_account_number'] ?? '-';
$bankAccHolder  = $company['bank_account_holder'] ?? $vendorLegalName;

$hariIndo = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
];
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$tsContract      = strtotime($contractDate);
$namaHari        = $hariIndo[date('l', $tsContract)] ?? date('l', $tsContract);
$tglIndo         = date('d', $tsContract) . ' ' . ($bulanIndo[(int)date('n', $tsContract)] ?? date('F', $tsContract)) . ' ' . date('Y', $tsContract);
$tglBerakhirIndo = date('d', strtotime($contractEndDate)) . ' ' . ($bulanIndo[(int)date('n', strtotime($contractEndDate))] ?? date('F', strtotime($contractEndDate))) . ' ' . date('Y', strtotime($contractEndDate));
?>

<div class="space-y-6">
    <!-- Top Header & Print Button (Hidden on Print) -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 print:hidden">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-extrabold uppercase tracking-wider flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px]">verified</span> Kontrak PKS Vendor Terverifikasi
                </span>
                <span class="font-mono text-xs font-bold text-blue-700"><?= esc($contractNumber) ?></span>
                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold">Masa Berlaku: 1 Tahun (Auto-Renewal)</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Perjanjian Kerjasama Induk Kemitraan Pemasok / Vendor B2B (Master Vendor Agreement)</h1>
            <p class="text-xs text-slate-500 mt-0.5">Naskah hukum kontrak kerjasama pemasok barang &amp; jasa korporat lengkap 17 Pasal beserta rincian benefit dan jaminan pencairan dana dari AkuAda.</p>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <?php if (!empty($isAdminView)): ?>
                <a href="<?= base_url('admin/vendors') ?>" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    <span>Kembali ke Daftar Vendor</span>
                </a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-700 to-indigo-700 hover:from-blue-800 hover:to-indigo-800 text-white font-extrabold text-xs transition flex items-center gap-1.5 shadow-md">
                <span class="material-symbols-outlined text-[18px]">print</span>
                <span>Cetak / Simpan PDF Kontrak PKS</span>
            </button>
        </div>
    </div>

    <!-- BAGIAN 1: RINGKASAN EKSEKUTIF & DETAIL BENEFIT KEMITRAAN VENDOR DARI AKUADA -->
    <div class="bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 rounded-3xl p-6 sm:p-8 text-white shadow-xl space-y-6 print:bg-white print:text-slate-900 print:border-2 print:border-slate-800 print:shadow-none">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-white/15 print:border-slate-300">
            <div class="space-y-1">
                <span class="px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 border border-blue-400/30 text-[10px] font-black uppercase tracking-widest inline-block print:bg-slate-100 print:text-slate-800 print:border-slate-400">
                    Lampiran I — Hak Istimewa &amp; Benefit Mitra Pemasok B2B
                </span>
                <h2 class="text-lg sm:text-xl font-black tracking-tight text-white print:text-slate-900">
                    Detail Benefit &amp; Jaminan Kemitraan AkuAda untuk <?= esc($vendorLegalName) ?>
                </h2>
                <p class="text-xs text-blue-200 print:text-slate-600">
                    Berlaku Efektif: <strong><?= esc($tglIndo) ?> s/d <?= esc($tglBerakhirIndo) ?></strong> (Diperpanjang Otomatis Selama Tidak Ada Pemutusan Tertulis).
                </p>
            </div>
            <div class="bg-white/10 backdrop-blur-md rounded-2xl p-3.5 border border-white/20 text-left md:text-right flex-shrink-0 print:border-slate-300">
                <span class="text-[10px] uppercase font-bold text-blue-200 block print:text-slate-500">Tarif Komisi Kesepakatan PKS</span>
                <strong class="text-sm font-black text-emerald-300 flex items-center md:justify-end gap-1 mt-0.5 print:text-emerald-800">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                    FEE PLATFORM <?= number_format($commissionRate, 1) ?>% (HAK BERSIH <?= number_format($netShareRate, 1) ?>% DPP)
                </strong>
            </div>
        </div>

        <!-- 6 Vendor Benefit Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
            <!-- Benefit 1: Jaminan Pencairan Dana Cepat (Talangan TOP oleh AkuAda) -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/30 text-emerald-200 flex items-center justify-center font-bold print:bg-emerald-100 print:text-emerald-900">
                        <span class="material-symbols-outlined text-[20px]">payments</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-mono font-bold text-[10px] border border-emerald-400/30 print:bg-emerald-100 print:text-emerald-900">
                        SLA &le; <?= $payoutDays ?> Hari Kerja
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">1. Jaminan Pencairan Dana Cepat Setelah BAST</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Meskipun Buyer membeli dengan fasilitas kredit tempo (TOP 30–90 Hari), AkuAda menjamin pencairan hak bersih Anda (<strong><?= number_format($netShareRate, 1) ?>% dari DPP</strong>) dalam waktu <strong>maksimal <?= $payoutDays ?> hari</strong> setelah barang diterima dan BAST disahkan.
                </p>
            </div>

            <!-- Benefit 2: AkuAda Menanggung Risiko Kredit & Penagihan Buyer -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-blue-500/30 text-blue-200 flex items-center justify-center font-bold print:bg-blue-100 print:text-blue-900">
                        <span class="material-symbols-outlined text-[20px]">shield_lock</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-500/30 text-blue-200 font-mono font-bold text-[10px] border border-blue-400/30 print:bg-blue-100 print:text-blue-900">
                        Zero Credit Risk
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">2. Bebas Risiko Piutang Macet &amp; Beban Penagihan</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Seluruh proses uji kelayakan kredit (KYC), penagihan faktur jatuh tempo (<em>collection</em>), hingga risiko keterlambatan bayar dari Corporate Buyer dikelola sepenuhnya oleh Tim Finance &amp; Legal AkuAda.
                </p>
            </div>

            <!-- Benefit 3: Akses Pasar Korporat & Tender RFQ Volume Besar -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-purple-500/30 text-purple-200 flex items-center justify-center font-bold print:bg-purple-100 print:text-purple-900">
                        <span class="material-symbols-outlined text-[20px]">domain</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-purple-500/30 text-purple-200 font-mono font-bold text-[10px] border border-purple-400/30 print:bg-purple-100 print:text-purple-900">
                        Akses Tender B2B
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">3. Akses Jaringan Buyer Korporat &amp; Tender RFQ</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Produk Anda dipasarkan langsung ke jaringan perusahaan terverifikasi (Hotel, BUMN, Pabrik, Rumah Sakit, dan Korporasi) serta mendapatkan akses mengikuti penawaran tender <em>Request for Quotation</em> (RFQ).
                </p>
            </div>

            <!-- Benefit 4: Biaya Akuisisi Transparan (Hanya Saat Terjadi PO) -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-amber-500/30 text-amber-200 flex items-center justify-center font-bold print:bg-amber-100 print:text-amber-900">
                        <span class="material-symbols-outlined text-[20px]">percent</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/30 text-amber-200 font-mono font-bold text-[10px] border border-amber-400/30 print:bg-amber-100 print:text-amber-900">
                        Fee PKS <?= number_format($commissionRate, 1) ?>%
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">4. Tanpa Biaya Sewa Bulanan (Komisi Murni Transaksi)</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Bebas biaya pendaftaran dan biaya langganan bulanan. Potongan komisi platform sebesar <strong><?= number_format($commissionRate, 1) ?>% dari DPP</strong> hanya dikenakan atas pesanan PO yang berhasil terjual dan selesai diserahterimakan.
                </p>
            </div>

            <!-- Benefit 5: Sistem Kurir HP (Mobile POD) & Otomatisasi BAST -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-pink-500/30 text-pink-200 flex items-center justify-center font-bold print:bg-pink-100 print:text-pink-900">
                        <span class="material-symbols-outlined text-[20px]">two_wheeler</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-pink-500/30 text-pink-200 font-mono font-bold text-[10px] border border-pink-400/30 print:bg-pink-100 print:text-pink-900">
                        Mobile Driver POD
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">5. Teknologi Link Kurir HP &amp; Dokumen BAST Otomatis</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Dukungan fitur <strong>Link Pengiriman Kurir HP</strong> (tanpa instal aplikasi) untuk mengunggah foto serah terima barang (POD), pembuatan otomatis Surat Jalan, BAST Digital, dan Faktur Tagihan Vendor.
                </p>
            </div>

            <!-- Benefit 6: Proteksi Desain Custom & Mediasi Sengketa -->
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 space-y-2 print:bg-slate-50 print:border-slate-300">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/30 text-indigo-200 flex items-center justify-center font-bold print:bg-indigo-100 print:text-indigo-900">
                        <span class="material-symbols-outlined text-[20px]">palette</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/30 text-indigo-200 font-mono font-bold text-[10px] border border-indigo-400/30 print:bg-indigo-100 print:text-indigo-900">
                        ACC Pra-Produksi
                    </span>
                </div>
                <h3 class="font-extrabold text-sm text-white print:text-slate-900">6. Perlindungan Produksi Custom via Mockup Approval</h3>
                <p class="text-blue-100/90 text-[11px] leading-relaxed print:text-slate-700">
                    Melindungi Vendor dari klaim sepihak melalui mekanisme <strong>ACC Mockup Pra-Produksi</strong> yang tercatat di sistem sebelum barang kustom diproduksi massal, serta manajemen katalog massal via Import Excel/CSV.
                </p>
            </div>
        </div>
    </div>

    <!-- BAGIAN 2: NASKAH HUKUM KONTRAK KERJASAMA VENDOR LENGKAP (17 PASAL) -->
    <div class="bg-white rounded-3xl border-2 border-slate-200 shadow-xl p-6 sm:p-10 lg:p-14 space-y-8 text-xs leading-relaxed text-slate-800 print:border-none print:shadow-none print:p-0">
        
        <!-- KOP SURAT RESMI KONTRAK KERJASAMA VENDOR -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b-4 border-double border-slate-900">
            <div class="flex items-center gap-3.5">
                <img src="<?= base_url('apple-touch-icon.png') ?>" alt="AkuAda" class="w-14 h-14 rounded-2xl object-contain border border-slate-200 p-1">
                <div>
                    <h2 class="text-xl font-black tracking-tight text-slate-900 uppercase"><?= esc($issuerCompany) ?></h2>
                    <p class="text-[11px] font-bold text-blue-800 uppercase tracking-wider">Platform Agregator &amp; E-Procurement B2B Korporat Terpadu</p>
                    <p class="text-[11px] text-slate-500"><?= esc($issuerAddress) ?> | NPWP: <span class="font-mono"><?= esc($issuerNpwp) ?></span></p>
                </div>
            </div>
            <div class="text-left sm:text-right space-y-1 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">No. Perjanjian Kemitraan Vendor</span>
                <strong class="font-mono text-sm font-black text-blue-900 block"><?= esc($contractNumber) ?></strong>
                <span class="text-[10px] text-emerald-700 font-bold block">Mulai Berlaku: <?= esc($tglIndo) ?></span>
                <span class="text-[10px] text-slate-500 font-semibold block">Masa Berlaku: 1 Tahun (Auto-Renewal)</span>
            </div>
        </div>

        <!-- JUDUL KONTRAK -->
        <div class="text-center space-y-1.5 py-2">
            <h3 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-wide underline decoration-2 underline-offset-4">
                PERJANJIAN KERJASAMA INDUK KEMITRAAN PEMASOK BARANG DAN JASA KORPORAT (B2B VENDOR AGREEMENT)
            </h3>
            <p class="text-xs font-bold text-slate-600">
                NOMOR: <span class="font-mono text-slate-900"><?= esc($contractNumber) ?></span>
            </p>
        </div>

        <!-- KOMPARISI & IDENTITAS PARA PIHAK -->
        <div class="space-y-4 text-justify">
            <p>
                Pada hari ini, <strong><?= esc($namaHari) ?></strong>, tanggal <strong><?= esc($tglIndo) ?></strong>, bertempat di Jakarta, setelah dilakukannya proses audit kelayakan pemasok (<em>Vendor Due Diligence &amp; KYC</em>) dan pengesahan legalitas pada sistem elektronik <strong>AkuAda B2B E-Procurement Hub</strong>, kami yang bertanda tangan di bawah ini:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- PIHAK PERTAMA -->
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-300 space-y-2">
                    <span class="px-2.5 py-0.5 rounded bg-purple-100 text-purple-900 font-extrabold text-[10px] uppercase tracking-wider">I. PIHAK PERTAMA (PENYELENGGARA PLATFORM &amp; AGREGATOR)</span>
                    <h4 class="text-sm font-black text-slate-900 pt-1"><?= esc($issuerCompany) ?></h4>
                    <div class="space-y-1 text-[11px] text-slate-700">
                        <p><strong>Pejabat Penandatangan:</strong> <?= esc($signerName) ?></p>
                        <p><strong>Jabatan Resmi:</strong> <?= esc($signerPosition) ?></p>
                        <p><strong>NPWP Perseroan:</strong> <span class="font-mono"><?= esc($issuerNpwp) ?></span></p>
                        <p><strong>Alamat Kedudukan:</strong> <?= esc($issuerAddress) ?></p>
                    </div>
                    <p class="text-[11px] text-slate-600 pt-1 leading-relaxed">
                        Dalam hal ini bertindak dalam jabatannya tersebut di atas, sah mewakili Direksi untuk dan atas nama <strong><?= esc($issuerCompany) ?></strong>, selanjutnya dalam Perjanjian ini disebut sebagai <strong>"PIHAK PERTAMA"</strong> atau <strong>"AKUADA"</strong>.
                    </p>
                </div>

                <!-- PIHAK KEDUA (VENDOR) -->
                <div class="p-5 rounded-2xl bg-blue-50/40 border border-blue-300 space-y-2">
                    <span class="px-2.5 py-0.5 rounded bg-blue-100 text-blue-900 font-extrabold text-[10px] uppercase tracking-wider">II. PIHAK KEDUA (MITRA VENDOR / PEMASOK RESMI)</span>
                    <h4 class="text-sm font-black text-slate-900 pt-1"><?= esc($vendorLegalName) ?></h4>
                    <div class="space-y-1 text-[11px] text-slate-700">
                        <p><strong>Pejabat / PIC Berwenang:</strong> <?= esc($picName) ?> (<?= esc($picPosition) ?>)</p>
                        <p><strong>NPWP / NIB Badan Usaha:</strong> <span class="font-mono"><?= esc($company['npwp'] ?: '-') ?></span> / <span class="font-mono"><?= esc($company['nib'] ?: '-') ?></span></p>
                        <p><strong>Rekening Bank Settlement:</strong> <?= esc($bankName) ?> — No. Rek: <span class="font-mono font-bold"><?= esc($bankAccNo) ?></span> a/n <?= esc($bankAccHolder) ?></p>
                        <p><strong>Email &amp; Telepon Resmi:</strong> <span class="font-mono"><?= esc($vendorEmail) ?></span> | <span class="font-mono"><?= esc($vendorPhone) ?></span></p>
                        <p><strong>Alamat Kantor / Gudang:</strong> <?= esc($company['address'] ?: '-') ?>, <?= esc($company['city'] ?? '') ?> <?= esc($company['province'] ?? '') ?></p>
                    </div>
                    <p class="text-[11px] text-slate-600 pt-1 leading-relaxed">
                        Dalam hal ini bertindak dalam jabatannya untuk dan atas nama <strong><?= esc($vendorLegalName) ?></strong>, selanjutnya dalam Perjanjian ini disebut sebagai <strong>"PIHAK KEDUA"</strong> atau <strong>"MITRA VENDOR"</strong>.
                    </p>
                </div>
            </div>

            <p>
                PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama selanjutnya disebut sebagai <strong>"PARA PIHAK"</strong>, dan secara sendiri-sendiri disebut sebagai <strong>"PIHAK"</strong>. PARA PIHAK terlebih dahulu menerangkan hal-hal sebagai berikut (<strong>Konsiderans / Premis</strong>):
            </p>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5 text-[11px] text-slate-700">
                <ol class="list-[upper-alpha] pl-5 space-y-1.5">
                    <li><strong>BAHWA</strong>, PIHAK PERTAMA adalah penyelenggara platform agregator pengadaan barang dan jasa korporat (<em>B2B E-Procurement Marketplace</em>) dengan nama <strong>AkuAda</strong> yang melayani pemesanan dari berbagai perusahaan pembeli (<em>Corporate Buyers</em>) dengan fasilitas pembayaran langsung maupun fasilitas kredit tempo (<em>Term of Payment / TOP</em>).</li>
                    <li><strong>BAHWA</strong>, PIHAK KEDUA adalah produsen, distributor resmi, atau pemasok barang/jasa yang memiliki kapasitas stok, fasilitas produksi/kustomisasi, armada/mitra pengiriman logistik, serta kelengkapan izin usaha yang sah untuk memasok barang kebutuhan korporat melalui Platform AkuAda.</li>
                    <li><strong>BAHWA</strong>, PARA PIHAK sepakat untuk menjalin kemitraan strategis dengan skema <strong>Satu Pintu (<em>Single Point of Contact</em>)</strong>, di mana PIHAK PERTAMA memasarkan produk PIHAK KEDUA kepada jaringan Corporate Buyer, memediasi persetujuan desain kustom, menjamin pembayaran pencairan dana (<em>settlement</em>) kepada PIHAK KEDUA dengan potongan komisi platform sebesar <strong><?= number_format($commissionRate, 1) ?>%</strong>, dan PIHAK KEDUA menjamin pemenuhan kualitas serta pengiriman pesanan tepat waktu.</li>
                    <li><strong>BAHWA</strong>, berdasarkan pertimbangan tersebut di atas, PARA PIHAK sepakat untuk mengikatkan diri dalam Perjanjian Kerjasama Induk Kemitraan Pemasok Barang dan Jasa Korporat ini (selanjutnya disebut <strong>"Perjanjian"</strong>) dengan ketentuan-ketentuan yang diatur dalam 17 (tujuh belas) Pasal sebagai berikut:</li>
                </ol>
            </div>
        </div>

        <!-- ISI 17 PASAL KONTRAK KERJASAMA VENDOR -->
        <div class="space-y-6 text-justify">

            <!-- PASAL 1 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 1</h4>
                    <p class="font-bold text-blue-900 text-xs">DEFINISI DAN PENAFSIRAN ISTILAH</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>"Platform AkuAda"</strong> adalah sistem aplikasi web e-procurement B2B yang dikelola oleh PIHAK PERTAMA, termasuk Portal Mitra Vendor untuk mengelola katalog produk, merespon tender RFQ, memproses Purchase Order (PO), mengelola kurir pengiriman, dan mengajukan pencairan dana (<em>settlement</em>).</li>
                    <li><strong>"Corporate Buyer (Pembeli)"</strong> adalah perusahaan atau badan usaha yang membeli barang/jasa yang dipasok oleh PIHAK KEDUA melalui mediasi satu pintu PIHAK PERTAMA.</li>
                    <li><strong>"Harga Jual Dasar (DPP)"</strong> adalah harga barang sebelum Pajak Pertambahan Nilai (PPN) yang ditetapkan oleh PIHAK KEDUA pada katalog produk maupun harga grosir bertingkat (<em>tier pricing</em>) atau penawaran RFQ.</li>
                    <li><strong>"Fee Komisi Platform (<?= number_format($commissionRate, 1) ?>%)"</strong> adalah imbal jasa pengelolaan platform, akuisisi pembeli korporat, penjaminan pembiayaan TOP, dan administrasi dokumen yang menjadi hak PIHAK PERTAMA sebesar <strong><?= number_format($commissionRate, 1) ?>% (<?= number_format($commissionRate, 1) ?> persen)</strong> dari nilai Subtotal DPP Barang yang terjual.</li>
                    <li><strong>"Hak Bersih Vendor (Net Payout)"</strong> adalah nominal bersih yang diterima oleh PIHAK KEDUA atas penjualan barang, yaitu sebesar <strong>Subtotal DPP Barang dikurangi Fee Komisi Platform (<?= number_format($netShareRate, 1) ?>% dari DPP)</strong> ditambah biaya pengiriman logistik (apabila biaya kirim dibebankan pada pesanan dan pengiriman dilakukan oleh armada PIHAK KEDUA).</li>
                    <li><strong>"Proof of Delivery (POD) &amp; BAST"</strong> adalah bukti fisik dan digital bahwa barang pesanan telah diserahkan oleh kurir/logistik PIHAK KEDUA di lokasi Corporate Buyer dalam keadaan lengkap dan baik, serta Berita Acara Serah Terima (BAST) telah disahkan.</li>
                </ol>
            </div>

            <!-- PASAL 2 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 2</h4>
                    <p class="font-bold text-blue-900 text-xs">RUANG LINGKUP KEMITRAAN DAN PRINSIP MEDIASI SATU PINTU</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK PERTAMA menunjuk PIHAK KEDUA sebagai <strong>Mitra Vendor / Pemasok Resmi Terverifikasi</strong> pada ekosistem Platform AkuAda untuk menyediakan barang-barang sesuai kategori usaha PIHAK KEDUA.</li>
                    <li>Seluruh transaksi berjalan dengan prinsip <strong>Satu Pintu (<em>Managed Marketplace</em>)</strong>:
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>PIHAK KEDUA hanya berkomunikasi dan berkoordinasi dengan Tim Pengadaan/Superadmin PIHAK PERTAMA melalui Pusat Chat resmi di Portal Vendor;</li>
                            <li>PIHAK KEDUA dilarang mencantumkan nomor telepon pribadi, kontak WhatsApp langsung, atau brosur promosi transaksi langsung di luar platform ke dalam kemasan barang maupun file mockup desain yang dikirimkan kepada Corporate Buyer;</li>
                            <li>Penagihan pembayaran atas barang yang dikirimkan oleh PIHAK KEDUA ditujukan semata-mata kepada PIHAK PERTAMA (melalui Faktur Tagihan Vendor ke AkuAda / <em>VINV</em>), bukan kepada Corporate Buyer.</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <!-- PASAL 3 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 3</h4>
                    <p class="font-bold text-blue-900 text-xs">PENGELOLAAN KATALOG PRODUK, HARGA GROSIR BERTINGKAT (TIERING), DAN TENDER RFQ</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA wajib mencantumkan informasi produk secara jujur, akurat, dan lengkap pada Portal Vendor (meliputi Nama Barang, SKU, Merk/Brand, Satuan/UOM, Minimum Order Quantity/MOQ, Waktu Pengerjaan/Lead Time, Persentase TKDN, Spesifikasi Teknis, Stok Riil, dan Harga Reguler DPP).</li>
                    <li>PIHAK KEDUA dapat menggunakan fitur <strong>Tabel Harga Grosir Bertingkat (<em>Volume Price Tiering</em>)</strong> serta fitur <strong>Import Massal Excel/CSV</strong> untuk memperbarui harga dan ketersediaan stok secara berkala.</li>
                    <li>Harga yang tercantum pada katalog maupun harga yang ditawarkan oleh PIHAK KEDUA pada saat mengikuti tender <strong>Request for Quotation (RFQ)</strong> bersifat mengikat pada saat Corporate Buyer menerbitkan Purchase Order (PO). PIHAK KEDUA dilarang menaikkan harga secara sepihak atas PO yang telah terbit.</li>
                </ol>
            </div>

            <!-- PASAL 4 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 4</h4>
                    <p class="font-bold text-blue-900 text-xs">HAK DAN KEWAJIBAN MASING-MASING PIHAK</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Kewajiban dan Tanggung Jawab PIHAK KEDUA (MITRA VENDOR):</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Memeriksa dan mengonfirmasi setiap Purchase Order (PO) yang masuk paling lambat <strong>1 &times; 24 jam (Hari Kerja)</strong> sejak PO diterbitkan;</li>
                            <li>Menyiapkan, memproduksi, melakukan pemeriksaan mutu (<em>Quality Control</em>), dan mengemas barang sesuai standar keamanan pengangkutan korporat (paletisasi/master box yang layak);</li>
                            <li>Mengirimkan barang tepat waktu sesuai komitmen <em>Lead Time</em> yang tertera pada katalog atau tanggal target serah terima RFQ;</li>
                            <li>Memperbarui tahapan status pesanan di Portal Vendor secara akurat serta menugaskan kurir pengiriman untuk mengunggah bukti serah terima (POD) saat barang tiba di lokasi Buyer.</li>
                        </ul>
                    </li>
                    <li><strong>Kewajiban dan Tanggung Jawab PIHAK PERTAMA (AKUADA):</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Menyediakan infrastruktur Portal Vendor, sistem manajemen PO, kurasi desain, dan fitur pelacakan kurir HP;</li>
                            <li>Melakukan verifikasi kelayakan Corporate Buyer dan menanggung proses penagihan pembayaran dari Corporate Buyer;</li>
                            <li>Melakukan pembayaran pencairan dana (<em>Settlement Net Payout</em>) ke rekening bank resmi PIHAK KEDUA atas setiap pesanan yang telah selesai dan BAST-nya telah sah.</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <!-- PASAL 5 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 5</h4>
                    <p class="font-bold text-blue-900 text-xs">PROSEDUR PEMENUHAN PESANANCUSTOM DAN PERSETUJUAN MOCKUP PRA-PRODUKSI</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>Apabila suatu PO memiliki instruksi kustomisasi desain (seperti cetak logo, sablon, bordir, atau kemasan khusus), PIHAK KEDUA hanya boleh memproses desain berdasarkan <strong>File Master Desain &amp; Spesifikasi Resmi yang telah dikurasi dan diteruskan oleh Tim AkuAda</strong> pada halaman Detail PO Vendor.</li>
                    <li><strong>Kewajiban Unggah Mockup Pra-Produksi:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Sebelum menjalankan produksi massal, PIHAK KEDUA wajib mengunggah file/gambar <strong>Mockup Pra-Produksi (<em>Sample Preview</em>)</strong> ke panel desain di Detail PO untuk diteruskan oleh PIHAK PERTAMA kepada Corporate Buyer;</li>
                            <li>PIHAK KEDUA <strong>dilarang keras memulai produksi massal sebelum status desain pada sistem berubah menjadi <em>"DESAIN DI-ACC (APPROVED BY BUYER)"</em></strong>;</li>
                            <li>Apabila PIHAK KEDUA memproduksi barang secara sepihak sebelum adanya ACC Desain pada sistem dan terjadi ketidaksesuaian, maka seluruh kerugian bahan dan biaya cetak ulang menjadi tanggung jawab mutlak PIHAK KEDUA.</li>
                        </ul>
                    </li>
                    <li><strong>Toleransi Produksi &amp; Perlindungan Vendor:</strong> Apabila PIHAK KEDUA telah memproduksi barang sesuai dengan Mockup yang telah di-ACC oleh Buyer (dalam batas toleransi warna/ukuran standar industri &plusmn;2% s/d &plusmn;5%), maka PIHAK KEDUA terlindungi dari klaim pembatalan sepihak akibat kesalahan ejaan atau desain yang berasal dari file awal Buyer.</li>
                </ol>
            </div>

            <!-- PASAL 6 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 6</h4>
                    <p class="font-bold text-blue-900 text-xs">STANDAR PENGEMASAN, PENGIRIMAN KURIR HP (MOBILE POD), DAN SERAH TERIMA (BAST)</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA wajib mengemas seluruh barang pesanan dengan kemasan pelindung yang kuat dan aman untuk mencegah kerusakan, basah, atau penyok selama proses transportasi hingga tiba di gudang Corporate Buyer.</li>
                    <li><strong>Penerbitan Surat Jalan &amp; Penugasan Kurir HP:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Saat barang dikirim (status <em>Shipped</em>), PIHAK KEDUA wajib menyertakan lembar cetak <strong>BAST &amp; Surat Jalan Resmi AkuAda</strong>;</li>
                            <li>Apabila pengiriman menggunakan armada internal/kurir lokal, PIHAK KEDUA wajib menggunakan fitur <strong>Link Pengiriman Kurir HP</strong> pada menu <em>Pengiriman Kurir HP</em>, di mana pengemudi/kurir wajib mengisi nama penerima di lokasi Buyer dan mengunggah foto bukti fisik serah terima barang (<em>Proof of Delivery / POD</em>) pada saat barang tiba di lokasi tujuan (<em>Delivered</em>).</li>
                        </ul>
                    </li>
                    <li><strong>Pengesahan BAST:</strong> Status pesanan dinyatakan <strong>Selesai &amp; BAST Sah</strong> apabila Corporate Buyer telah menekan tombol konfirmasi penyelesaian pesanan di sistem, atau apabila telah melewati batas waktu 3 &times; 24 jam sejak kurir mengunggah bukti POD lengkap di lokasi tujuan tanpa adanya pengajuan tiket klaim retur dari Buyer.</li>
                </ol>
            </div>

            <!-- PASAL 7 -->
            <div class="p-5 rounded-2xl bg-emerald-50/50 border-2 border-emerald-300 space-y-2.5">
                <div class="text-center pb-2 border-b border-emerald-200">
                    <h4 class="font-black text-emerald-950 uppercase">PASAL 7</h4>
                    <p class="font-bold text-emerald-900 text-xs">STRUKTUR KOMISI PLATFORM (<?= number_format($commissionRate, 1) ?>%) DAN TATA CARA PENCAIRAN DANA SETTLEMENT VENDOR</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Tarif Komisi Kesepakatan PKS:</strong> PARA PIHAK sepakat bahwa atas setiap transaksi PO yang berhasil diselesaikan, PIHAK PERTAMA berhak atas Fee Komisi Platform sebesar <strong><?= number_format($commissionRate, 1) ?>% (<?= number_format($commissionRate, 1) ?> persen)</strong> yang dihitung dari nilai <strong>Subtotal DPP Barang</strong>.</li>
                    <li><strong>Perhitungan Hak Bersih Vendor (Net Payout):</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Nilai bersih yang dicairkan kepada PIHAK KEDUA adalah: <strong>Hak Bersih = Subtotal DPP Barang &minus; Fee Komisi Platform (<?= number_format($commissionRate, 1) ?>% &times; DPP)</strong>, atau setara dengan <strong><?= number_format($netShareRate, 1) ?>% dari nilai DPP Barang</strong> (ditambah penggantian biaya kirim logistik apabila tercantum pada PO);</li>
                            <li>Komponen Pajak Pertambahan Nilai (PPN) yang dipungut dari Corporate Buyer <strong>tidak termasuk</strong> dalam komponen pencairan kas ke rekening PIHAK KEDUA, karena dana PPN tersebut dikelola dan disetorkan langsung oleh PIHAK PERTAMA ke Kas Negara (Direktorat Jenderal Pajak / DJP) sesuai ketentuan administrasi perpajakan platform.</li>
                        </ul>
                    </li>
                    <li><strong>Syarat &amp; Jadwal Pencairan Dana (Settlement SLA):</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Tombol <strong>"Ajukan Pencairan Dana (Request Payout)"</strong> pada dashboard PIHAK KEDUA aktif secara otomatis segera setelah pesanan berstatus <strong>Tiba di Tujuan / BAST Sah (Completed)</strong> dan tidak sedang dalam sengketa klaim retur aktif;</li>
                            <li>PIHAK PERTAMA menjamin pencairan dana Hak Bersih ke rekening bank terdaftar milik PIHAK KEDUA (<strong><?= esc($bankName) ?> — <?= esc($bankAccNo) ?> a/n <?= esc($bankAccHolder) ?></strong>) dalam waktu paling lambat <strong><?= $payoutDays ?> (<?= $payoutDays === 7 ? 'tujuh' : $payoutDays ?>) Hari Kalender</strong> sejak pengajuan pencairan setelah BAST sah, tanpa mengharuskan PIHAK KEDUA menunggu berakhirnya masa kredit tempo (TOP 30–90 hari) dari pihak Corporate Buyer.</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <!-- PASAL 8 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 8</h4>
                    <p class="font-bold text-blue-900 text-xs">KETENTUAN PERPAJAKAN DAN BUKTI PEMOTONGAN / PEMUNGUTAN PAJAK</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PARA PIHAK wajib mematuhi peraturan perpajakan yang berlaku di Republik Indonesia. Nomor Pokok Wajib Pajak (NPWP) resmi PIHAK KEDUA yang terdaftar dalam Perjanjian ini adalah <span class="font-mono font-bold"><?= esc($company['npwp'] ?: '-') ?></span>.</li>
                    <li>Atas transaksi penjualan barang melalui skema agregator satu pintu AkuAda, PPN dipungut dari Corporate Buyer dan disetorkan ke Kas Negara sesuai ketentuan DJP.</li>
                    <li>Atas potongan Fee Komisi Platform sebesar <?= number_format($commissionRate, 1) ?>%, sistem AkuAda menerbitkan rincian pemotongan komisi resmi pada Faktur Penagihan Vendor (<em>VINV</em>) yang menjadi dokumen sah pembukuan akuntansi bagi kedua belah pihak.</li>
                </ol>
            </div>

            <!-- PASAL 9 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 9</h4>
                    <p class="font-bold text-blue-900 text-xs">JAMINAN KEASLIAN BARANG, STANDAR MUTU (QC), DAN TANGGUNG JAWAB KLAIM RETUR</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA menjamin sepenuhnya bahwa seluruh barang yang dipasok adalah 100% asli (original), baru, tidak kedaluwarsa, bebas dari cacat fisik maupun cacat tersembunyi, memiliki izin edar/SNI/TKDN sesuai yang diklaim pada deskripsi produk, serta tidak melanggar Hak Kekayaan Intelektual pihak mana pun.</li>
                    <li><strong>Kewajiban Penanganan Klaim Retur dari Buyer:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Apabila Corporate Buyer mengajukan Tiket Klaim Retur disertai bukti foto fisik kerusakan, kekurangan kuantitas, atau ketidaksesuaian spesifikasi, maka pencairan dana (<em>settlement</em>) atas PO tersebut ditangguhkan sementara hingga klaim diselesaikan;</li>
                            <li>PIHAK KEDUA wajib memberikan tanggapan resmi melalui panel <strong>Respon Klaim Retur</strong> di halaman Detail PO paling lambat dalam waktu <strong>2 &times; 24 jam (Hari Kerja)</strong>;</li>
                            <li>Apabila klaim terbukti disebabkan oleh kelalaian produksi/pengemasan PIHAK KEDUA, maka PIHAK KEDUA wajib mengirimkan <strong>Barang Pengganti Baru (Replacement)</strong> atas biaya pengiriman PIHAK KEDUA sendiri dalam waktu maksimal 5 (lima) Hari Kerja, atau menyetujui pemotongan nilai tagihan/pengembalian dana (<strong>Credit Note / Refund</strong>).</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <!-- PASAL 10 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 10</h4>
                    <p class="font-bold text-blue-900 text-xs">SERVICE LEVEL AGREEMENT (SLA) DAN SANKSI KETERLAMBATAN / GAGAL PASOK</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA wajib menjaga tingkat pemenuhan pesanan (<em>Order Fulfillment Rate</em>) minimal <strong>98% (sembilan puluh delapan persen)</strong> dan ketepatan waktu pengiriman sesuai <em>Lead Time</em> yang dijanjikan.</li>
                    <li>Apabila PIHAK KEDUA mengalami kendala keterlambatan produksi/pengiriman di luar Keadaan Kahar (<em>Force Majeure</em>), PIHAK KEDUA wajib memberitahukan secara tertulis melalui Live Chat kepada PIHAK PERTAMA minimal 2 (dua) hari sebelum batas waktu pengiriman berakhir.</li>
                    <li>Apabila terjadi keterlambatan pengiriman melampaui 7 (tujuh) Hari Kalender dari jadwal seharusnya tanpa alasan yang sah atau terjadi gagal pasok (<em>default</em>) yang mengakibatkan Corporate Buyer membatalkan PO, maka PIHAK PERTAMA berhak mengalihkan pemenuhan PO tersebut kepada Mitra Vendor lain, memberikan peringatan tertulis, hingga mengenakan denda keterlambatan sebesar 0,1% per hari (maksimal 5% dari nilai PO) yang dipotong dari tagihan settlement apabila denda tersebut dituntut oleh Corporate Buyer.</li>
                </ol>
            </div>

            <!-- PASAL 11 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 11</h4>
                    <p class="font-bold text-blue-900 text-xs">PENYEDIAAN UNIT SAMPEL (SAMPLE REQUEST) DAN JAMINAN HKI</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>Untuk produk yang ditandai <em>"Tersedia Sample Unit"</em> pada katalog, PIHAK KEDUA bersedia menyediakan unit sampel evaluasi pengadaan atas permintaan Corporate Buyer yang telah diverifikasi oleh Tim Account Manager PIHAK PERTAMA.</li>
                    <li>PIHAK KEDUA dilarang menggunakan, memperbanyak, atau memajang produk yang memuat logo/desain eksklusif milik Corporate Buyer untuk dijual kepada pihak lain tanpa izin tertulis.</li>
                </ol>
            </div>

            <!-- PASAL 12 -->
            <div class="p-5 rounded-2xl bg-blue-50/60 border-2 border-blue-300 space-y-2.5">
                <div class="text-center pb-2 border-b border-blue-200">
                    <h4 class="font-black text-blue-950 uppercase">PASAL 12</h4>
                    <p class="font-bold text-blue-800 text-xs">JANGKA WAKTU PERJANJIAN (MASA BERLAKU 1 TAHUN &amp; PERPANJANGAN OTOMATIS) SERTA PENGAKHIRAN</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Masa Berlaku 1 (Satu) Tahun:</strong> Perjanjian Kerjasama Kemitraan Vendor ini berlaku untuk jangka waktu awal selama <strong>1 (satu) tahun</strong>, terhitung efektif mulai tanggal <strong><?= esc($tglIndo) ?></strong> sampai dengan tanggal <strong><?= esc($tglBerakhirIndo) ?></strong>.</li>
                    <li><strong>Perpanjangan Otomatis (<em>Auto-Renewal / Evergreen</em>):</strong> Apabila sampai dengan <strong>30 (tiga puluh) Hari Kalender</strong> sebelum berakhirnya jangka waktu Perjanjian sebagaimana dimaksud pada ayat (1) tidak terdapat pemberitahuan tertulis dari salah satu PIHAK untuk mengakhiri Perjanjian ini, maka Perjanjian ini <strong>secara otomatis diperpanjang untuk periode 1 (satu) tahun berikutnya secara terus-menerus</strong> dengan syarat dan ketentuan yang sama, selama tidak ada pemutusan kerjasama secara tertulis dari salah satu PIHAK.</li>
                    <li><strong>Tata Cara Pemutusan / Pengakhiran Kerjasama:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li>Salah satu PIHAK yang bermaksud mengakhiri Perjanjian ini wajib menyampaikan pemberitahuan tertulis paling lambat <strong>30 (tiga puluh) Hari Kalender</strong> sebelum tanggal efektif pengakhiran;</li>
                            <li>PIHAK PERTAMA berhak mengakhiri Perjanjian dan menonaktifkan katalog PIHAK KEDUA secara seketika apabila PIHAK KEDUA terbukti memasok barang palsu/ilegal, melakukan transaksi pintas (<em>bypass</em>) langsung dengan Corporate Buyer AkuAda, memberikan suap/kickback, atau berulang kali gagal memenuhi PO yang telah diterbitkan.</li>
                        </ul>
                    </li>
                    <li><strong>Penyelesaian Hak &amp; Kewajiban Pasca-Pengakhiran (<em>Survival Clause</em>):</strong> Pengakhiran Perjanjian tidak menghapuskan kewajiban PIHAK KEDUA untuk menuntaskan pengiriman dan garansi retur atas PO yang telah terbit sebelum tanggal pengakhiran, serta tidak menghapuskan kewajiban PIHAK PERTAMA untuk mencairkan seluruh sisa dana <em>Settlement Net Payout</em> yang sah menjadi hak PIHAK KEDUA.</li>
                    <li><strong>Pengesampingan Pasal 1266 dan Pasal 1267 KUHPerdata:</strong> PARA PIHAK sepakat mengesampingkan berlakunya ketentuan Pasal 1266 dan Pasal 1267 Kitab Undang-Undang Hukum Perdata Indonesia sehingga pengakhiran Perjanjian ini tidak memerlukan putusan hakim pengadilan terlebih dahulu.</li>
                </ol>
            </div>

            <!-- PASAL 13 -->
            <div class="p-5 rounded-2xl bg-amber-50/50 border-2 border-amber-300 space-y-2.5">
                <div class="text-center pb-2 border-b border-amber-200">
                    <h4 class="font-black text-amber-950 uppercase">PASAL 13</h4>
                    <p class="font-bold text-amber-900 text-xs">KEADAAN KAHAR (FORCE MAJEURE) — GEMPA BUMI, BENCANA ALAM, DAN KEJADIAN LUAR BIASA</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Cakupan Peristiwa Keadaan Kahar (<em>Force Majeure</em>):</strong> Yang termasuk Keadaan Kahar adalah peristiwa di luar kekuasaan dan kendali wajar PARA PIHAK yang tidak dapat diduga dan tidak dapat dihindari serta secara langsung menghalangi pemenuhan kewajiban produksi/pengiriman maupun operasional sistem, meliputi:
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li><strong>Bencana Alam &amp; Geologis:</strong> Gempa bumi, tsunami, erupsi gunung berapi, likuifaksi, tanah longsor, banjir besar/banjir bandang, angin puting beliung/badai ekstrem, atau kebakaran pabrik/gudang yang tidak disebabkan oleh unsur kesengajaan/kelalaian;</li>
                            <li><strong>Darurat Kesehatan &amp; Karantina:</strong> Epidemi, pandemi penyakit menular, atau pembatasan pergerakan logistik wilayah secara resmi oleh Pemerintah;</li>
                            <li><strong>Kerusuhan, Perang &amp; Gangguan Infrastruktur Nasional:</strong> Perang, pemberontakan, terorisme, sabotase, huru-hara massal, putusnya jembatan/jalur distribusi utama nasional, pemadaman listrik total (<em>blackout</em>), lumpuhnya jaringan internet nasional, atau perubahan peraturan pemerintah yang melarang peredaran barang objek pengadaan.</li>
                        </ul>
                    </li>
                    <li><strong>Prosedur Pemberitahuan &amp; Bukti Resmi:</strong> PIHAK yang mengalami Keadaan Kahar wajib memberitahukan secara tertulis kepada PIHAK lainnya paling lambat <strong>3 &times; 24 (tiga kali dua puluh empat) jam</strong> sejak terjadinya peristiwa tersebut, disertai bukti foto/dokumen surat keterangan resmi dari instansi berwenang (BMKG, BNPB, Kepolisian, atau Pemerintah Daerah) paling lambat dalam <strong>14 (empat belas) Hari Kalender</strong>.</li>
                    <li><strong>Pembebasan Denda &amp; Mitigasi Pasokan:</strong> Selama masa Keadaan Kahar yang sah, PIHAK KEDUA dibebaskan dari sanksi denda keterlambatan pengiriman, dan PARA PIHAK akan merundingkan penjadwalan ulang pengiriman atau pengalihan sebagian kuota PO yang belum diproduksi agar kebutuhan mendesak Corporate Buyer tetap tertangani tanpa merugikan PIHAK KEDUA.</li>
                    <li><strong>Perlindungan Hak Pencairan Dana Settlement:</strong> Terjadinya Keadaan Kahar tidak menghapuskan hak PIHAK KEDUA untuk tetap menerima pembayaran <em>Settlement Net Payout</em> atas seluruh barang yang <strong>telah selesai dikirimkan dan telah diterima sah (BAST)</strong> sebelum terjadinya peristiwa Keadaan Kahar tersebut.</li>
                </ol>
            </div>

            <!-- PASAL 14 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 14</h4>
                    <p class="font-bold text-blue-900 text-xs">KERAHASIAAN DATA (NDA) DAN LARANGAN KERAS TRANSAKSI PINTAS (ANTI-BYPASS)</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA wajib merahasiakan seluruh informasi identitas Corporate Buyer, alamat pengiriman, volume kebutuhan, dokumen desain/blueprint, serta struktur harga B2B yang diperoleh dari Platform AkuAda, baik selama Perjanjian berlaku maupun hingga <strong>2 (dua) tahun</strong> setelah Perjanjian berakhir.</li>
                    <li><strong>Larangan Transaksi Pintas (<em>Anti-Bypass / Non-Circumvention</em>):</strong> PIHAK KEDUA dilarang keras menghubungi Corporate Buyer secara langsung di luar sepengetahuan PIHAK PERTAMA, menawarkan harga langsung untuk memotong jalur platform, ataupun menerima pesanan langsung di luar Platform AkuAda dari Corporate Buyer yang dikenal melalui ekosistem AkuAda. Apabila PIHAK KEDUA terbukti melanggar klausul <em>Anti-Bypass</em> ini, PIHAK PERTAMA berhak menjatuhkan sanksi pemutusan kemitraan permanen (<em>Blacklist</em>) serta memotong/menuntut denda penalti sebesar <strong>3 (tiga) kali lipat dari nilai Fee Komisi Platform</strong> atas transaksi yang di-<em>bypass</em> atau menahan saldo settlement yang sedang berjalan sebagai kompensasi kerugian.</li>
                </ol>
            </div>

            <!-- PASAL 15 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 15</h4>
                    <p class="font-bold text-blue-900 text-xs">INTEGRITAS, TATA KELOLA PERUSAHAAN YANG BAIK (GCG), DAN ANTI-GRATIFIKASI</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>PIHAK KEDUA menjamin tidak akan memberikan uang suap, hadiah, komisi pribadi, atau gratifikasi dalam bentuk apa pun kepada karyawan/pejabat PIHAK PERTAMA maupun kepada staf pengadaan Corporate Buyer untuk memenangkan tender RFQ atau meloloskan barang yang tidak memenuhi standar mutu (QC).</li>
                    <li>Segala bentuk pelanggaran integritas dan penyuapan akan ditindak tegas sesuai hukum pidana yang berlaku di Republik Indonesia.</li>
                </ol>
            </div>

            <!-- PASAL 16 -->
            <div class="p-5 rounded-2xl bg-rose-50/40 border-2 border-rose-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-rose-200">
                    <h4 class="font-black text-rose-950 uppercase">PASAL 16</h4>
                    <p class="font-bold text-rose-900 text-xs">HUKUM YANG BERLAKU, PENYELESAIAN PERSELISIHAN, DAN ALAT BUKTI ELEKTRONIK</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Hukum yang Berlaku:</strong> Perjanjian ini tunduk dan ditafsirkan berdasarkan <strong>Hukum Negara Republik Indonesia</strong>.</li>
                    <li><strong>Mekanisme Penyelesaian Perselisihan Bertahap:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            <li><strong>Tahap Pertama (Musyawarah Mufakat):</strong> Segala perselisihan mengenai kualitas barang, klaim retur, maupun rekonsiliasi nilai settlement akan diselesaikan terlebih dahulu secara musyawarah untuk mufakat antara PARA PIHAK dalam waktu <strong>30 (tiga puluh) Hari Kalender</strong> sejak pemberitahuan tertulis disampaikan;</li>
                            <li><strong>Tahap Kedua (Audit Log &amp; Rekonsiliasi Bukti Sistem):</strong> Penyelesaian musyawarah wajib mengacu pada bukti objektif yang terekam pada sistem AkuAda (meliputi file Mockup yang telah di-ACC, foto POD kurir, catatan BAST, dan riwayat Pusat Chat);</li>
                            <li><strong>Tahap Ketiga (Jalur Hukum &amp; Domisili Pengadilan):</strong> Apabila dalam 30 (tiga puluh) Hari Kalender musyawarah tidak mencapai kata sepakat, maka PARA PIHAK sepakat menyelesaikan sengketa tersebut melalui <strong>Kepaniteraan Pengadilan Negeri Jakarta Selatan</strong> (atau melalui <strong>Badan Arbitrase Nasional Indonesia / BANI</strong> atas kesepakatan tertulis bersama).</li>
                        </ul>
                    </li>
                    <li><strong>Keabsahan Alat Bukti Elektronik (UU ITE):</strong> Sesuai Pasal 5 ayat (1) dan (2) UU Informasi dan Transaksi Elektronik (UU ITE), seluruh log transaksi digital, konfirmasi PO, foto POD kurir HP, persetujuan desain, dan faktur elektronik pada sistem AkuAda merupakan alat bukti hukum yang sah dan mengikat.</li>
                </ol>
            </div>

            <!-- PASAL 17 -->
            <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200 space-y-2.5">
                <div class="text-center pb-2 border-b border-slate-200">
                    <h4 class="font-black text-slate-900 uppercase">PASAL 17</h4>
                    <p class="font-bold text-blue-900 text-xs">KETENTUAN LAIN-LAIN (KETERPISAHAN, ADDENDUM, DAN PENUTUP)</p>
                </div>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li><strong>Keterpisahan (<em>Severability</em>):</strong> Apabila salah satu ketentuan dalam Perjanjian ini dinyatakan tidak berlaku oleh peraturan perundang-undangan, maka ketentuan lainnya tetap berlaku penuh dan mengikat PARA PIHAK.</li>
                    <li><strong>Perubahan Tarif Fee &amp; Addendum:</strong> Setiap perubahan tarif Fee Komisi Kesepakatan PKS maupun perubahan nomor rekening bank settlement yang diperbarui dan disetujui melalui sistem manajemen AkuAda tercatat dalam <em>Audit Log</em> sistem serta berlaku sebagai Addendum yang sah dan mengikat terhadap Perjanjian ini.</li>
                    <li><strong>Penutup:</strong> Demikian Perjanjian Kerjasama Induk Kemitraan Pemasok Barang dan Jasa Korporat (B2B) ini dibuat dan disahkan secara elektronik dengan itikad baik untuk dipatuhi oleh kedua belah pihak.</li>
                </ol>
            </div>

        </div>

        <!-- BLOK TANDA TANGAN PENGESAHAN KONTRAK KERJASAMA VENDOR -->
        <div class="pt-6 border-t-2 border-slate-300 grid grid-cols-1 sm:grid-cols-2 gap-8 text-center">
            <!-- Tanda Tangan Pihak Pertama -->
            <div class="p-6 rounded-2xl border border-slate-200 bg-slate-50/50 flex flex-col justify-between space-y-6">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 block">PIHAK PERTAMA (AKUADA)</span>
                    <strong class="text-sm font-black text-slate-900 block mt-0.5"><?= esc($issuerCompany) ?></strong>
                </div>

                <div class="py-2 flex flex-col items-center justify-center">
                    <div class="px-4 py-2.5 rounded-xl border-2 border-purple-600/70 bg-purple-50/80 text-purple-900 font-mono text-[10px] font-bold shadow-2xs rotate-[-2deg]">
                        ✓ DIGITALLY SIGNED &amp; SEALED<br>
                        AKUADA VENDOR PARTNERSHIP HUB<br>
                        <span class="text-[9px] text-purple-700">Ref: <?= esc($contractNumber) ?></span>
                    </div>
                </div>

                <div>
                    <strong class="text-xs font-black text-slate-900 underline block"><?= esc($signerName) ?></strong>
                    <span class="text-[11px] text-slate-600 block"><?= esc($signerPosition) ?></span>
                </div>
            </div>

            <!-- Tanda Tangan Pihak Kedua (Vendor) -->
            <div class="p-6 rounded-2xl border border-blue-200 bg-blue-50/20 flex flex-col justify-between space-y-6">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700 block">PIHAK KEDUA (MITRA VENDOR)</span>
                    <strong class="text-sm font-black text-slate-900 block mt-0.5"><?= esc($vendorLegalName) ?></strong>
                </div>

                <div class="py-2 flex flex-col items-center justify-center">
                    <div class="px-4 py-2.5 rounded-xl border-2 border-emerald-600/70 bg-emerald-50/80 text-emerald-900 font-mono text-[10px] font-bold shadow-2xs">
                        ✓ MITRA VENDOR RESMI TERVERIFIKASI<br>
                        NPWP: <?= esc($company['npwp'] ?: '-') ?><br>
                        <span class="text-[9px] text-emerald-700">Komisi PKS: <?= number_format($commissionRate, 1) ?>% • NIB: <?= esc($company['nib'] ?: '-') ?></span>
                    </div>
                </div>

                <div>
                    <strong class="text-xs font-black text-slate-900 underline block"><?= esc($picName) ?></strong>
                    <span class="text-[11px] text-slate-600 block"><?= esc($picPosition) ?></span>
                </div>
            </div>
        </div>

    </div>
</div>

<?= $this->endSection() ?>
