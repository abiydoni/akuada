<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Berita Acara Serah Terima (BAST) & Surat Jalan') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .print-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 py-8 px-4">
<?php
$appName        = get_system_setting('app_name', 'AkuAda');
$issuerName     = get_system_setting('inv_issuer_name') ?: $appName;
$issuerSubtitle = get_system_setting('inv_issuer_subtitle', 'Marketplace B2B & Solusi Pengadaan Terpadu');
$issuerNpwp     = trim((string)get_system_setting('inv_issuer_npwp', ''));
$hqAddress      = get_system_setting('inv_issuer_address')
    ?: trim(get_system_setting('inv_issuer_address_1', '') . ', ' . get_system_setting('inv_issuer_address_2', ''), ', ')
    ?: get_system_setting('office_address', '');
$hqPhone        = get_system_setting('inv_billing_phone') ?: get_system_setting('contact_phone', '');
$akuadaSigner   = get_system_setting('inv_sign_name') ?: $issuerName;
$akuadaTitle    = get_system_setting('inv_sign_title') ?: get_system_setting('inv_sign_division', 'Operations & Fulfillment');
$akuadaSealText = trim(get_system_setting('inv_seal_text', $appName) . ' · ' . get_system_setting('inv_seal_subtext', 'OFFICIAL SEAL'));
$bastNo         = $order['bast_number'] ?: ('BAST/' . strtoupper($appName) . '/' . date('Ym', strtotime($order['created_at'])) . '/' . str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT));
$doNo           = 'DO/' . date('Ym', strtotime($order['created_at'])) . '/' . str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT);
$poNo           = $order['po_number'] ?? $order['order_number'];
$isBastSigned   = in_array($order['order_status'], ['bast_signed', 'completed'], true);

$viewerRoleBast = session('user_role') ?: (session('role') ?: 'customer');
$isVendorView   = ($viewerRoleBast === 'vendor');
$isAdminView    = ($viewerRoleBast === 'admin');

// Token & QR Code untuk Akses HP Driver Pengirim
$deliveryToken = $order['delivery_token'] ?? '';
if (empty($deliveryToken) && !empty($order['id'])) {
    $orderModel = new \App\Models\OrderModel();
    $deliveryToken = $orderModel->ensureOrderDeliveryToken((int)$order['id']);
}
$driverDeliveryUrl = base_url('delivery/' . $deliveryToken);
$qrCodeDriverUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($driverDeliveryUrl);
?>

    <?php 
        $isPoStageBast = in_array($order['order_status'] ?? '', ['pending_payment', 'po_issued', 'pending_vendor', 'confirmed', 'processing'], true);
    ?>

    <?php if ($isPoStageBast): ?>
        <div class="max-w-4xl mx-auto mb-4 p-3.5 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 text-xs flex items-center gap-2.5 no-print shadow-xs">
            <span class="material-symbols-outlined text-amber-600 text-2xl flex-shrink-0">warning</span>
            <p>
                <strong>DOKUMEN DRAFT (TAHAP PO):</strong> Pesanan ini masih dalam tahap Purchase Order (PO) dan menunggu proses pengiriman oleh vendor. Dokumen Surat Jalan dan BAST resmi baru berlaku sah secara hukum setelah fisik barang diberangkatkan dan serah terima diperiksa di lokasi pembeli.
            </p>
        </div>
    <?php endif; ?>

    <?php if ($isAdminView && !empty($order['vendor_name'])): ?>
        <div class="max-w-4xl mx-auto mb-3 px-4 py-2.5 rounded-2xl bg-slate-800 text-slate-100 text-[11px] flex flex-wrap items-center justify-between gap-2 no-print shadow-xs">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-amber-400 text-[16px]">admin_panel_settings</span>
                <span><strong>Catatan Internal Admin (Tidak Tercetak di PDF):</strong> Mitra Vendor Pemenuhan adalah <strong class="text-amber-300"><?= esc($order['vendor_name']) ?></strong><?= !empty($order['vendor_pic']) ? ' (PIC: ' . esc($order['vendor_pic']) . ')' : '' ?>. Identitas vendor otomatis disembunyikan pada lembar BAST ini (Anti-Bypass).</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Top Floating Action Bar -->
    <div class="max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-white px-5 py-3.5 rounded-2xl border border-slate-200 shadow-sm no-print">
        <div class="flex items-center gap-2.5 text-xs">
            <span class="px-2.5 py-1 rounded-lg <?= $isPoStageBast ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?> font-extrabold uppercase">
                <?= $isPoStageBast ? 'Draf Acuan Surat Jalan & BAST' : 'Dokumen Legal 3-Way Matching' ?>
            </span>
            <span class="font-mono font-bold text-slate-700"><?= esc($bastNo) ?></span>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.close()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
                Tutup
            </button>
            <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Cetak BAST & Surat Jalan (PDF)</span>
            </button>
        </div>
    </div>

    <!-- Printable Document Sheet -->
    <div class="max-w-4xl mx-auto bg-white rounded-3xl border border-slate-200 shadow-xl p-8 sm:p-12 space-y-7 print-sheet">

        <?php if ($isPoStageBast): ?>
            <div class="p-3 bg-amber-50/90 border border-amber-300 rounded-xl text-amber-950 text-[11px] leading-relaxed">
                <span class="font-bold uppercase tracking-wider block text-[10px] text-amber-800">Status Dokumen: Draft Acuan (Menunggu Pengiriman Vendor)</span>
                Surat Jalan & BAST resmi baru berlaku sah saat barang diserahkan oleh kurir/driver armada vendor dan disahkan oleh penerima barang.
            </div>
        <?php endif; ?>

        <!-- Header Kop Dokumen -->
        <div class="flex flex-col sm:flex-row justify-between items-start gap-4 pb-6 border-b-2 border-slate-900">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <img src="<?= base_url('apple-touch-icon.png') ?>" alt="<?= esc($appName) ?>" class="w-10 h-10 rounded-xl object-contain shadow-sm">
                    <div>
                        <span class="text-xl font-black text-slate-900 tracking-tight font-sans">
                            <?php if (strtolower($appName) === 'akuada'): ?>
                                <span class="text-purple-700">Aku</span><span class="text-blue-600">Ada</span><span class="text-pink-600 font-black">.</span>
                            <?php else: ?>
                                <span class="text-purple-700"><?= esc($appName) ?></span><span class="text-pink-600 font-black">.</span>
                            <?php endif; ?>
                        </span>
                        <span class="block text-[10px] uppercase font-extrabold text-purple-700 tracking-wider"><?= esc($issuerName) ?> — <?= esc($issuerSubtitle) ?></span>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 max-w-md pt-1">
                    <?= esc($hqAddress ?: '-') ?><?= $hqPhone !== '' ? (' | Telp: ' . esc($hqPhone)) : '' ?>
                </p>
            </div>

            <div class="flex items-start sm:items-center gap-3.5 self-stretch sm:self-auto justify-between sm:justify-end">
                <div class="text-left sm:text-right space-y-1">
                    <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded bg-slate-900 text-white text-[10px] font-extrabold uppercase tracking-wider">Berita Acara Serah Terima &amp; Surat Jalan</span>
                    <h1 class="text-base sm:text-lg font-black font-mono text-purple-950 pt-0.5"><?= esc($bastNo) ?></h1>
                    <p class="text-[11px] font-mono text-slate-500">No. Surat Jalan: <strong><?= esc($doNo) ?></strong></p>
                    <p class="text-[11px] font-mono text-slate-500">Ref. Purchase Order: <strong><?= esc($poNo) ?></strong></p>
                </div>

                <!-- QR Code Khusus Kurir / Driver HP Tercetak di Surat Jalan -->
                <div class="p-1.5 bg-white rounded-2xl border-2 border-slate-900 text-center flex flex-col items-center flex-shrink-0 shadow-sm">
                    <img src="<?= $qrCodeDriverUrl ?>" alt="Scan QR HP Driver" class="w-16 h-16 sm:w-20 sm:h-20 object-contain">
                    <span class="text-[7.5px] font-black text-slate-900 uppercase tracking-tight mt-0.5">Scan HP Kurir</span>
                </div>
            </div>
        </div>

        <!-- Pernyataan Pembuka BAST -->
        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs leading-relaxed text-slate-700">
            Pada hari ini, tanggal <strong><?= date('d F Y', strtotime($order['delivered_at'] ?? $order['updated_at'] ?? $order['created_at'])) ?></strong>, bertempat di lokasi gudang/kantor penerima, yang bertanda tangan di bawah ini telah melaksanakan pemeriksaan fisik, uji fungsi/spesifikasi (Quality Control), serta serah terima barang pengadaan korporat berdasarkan Surat Pesanan (Purchase Order) Nomor <strong class="font-mono text-purple-800"><?= esc($poNo) ?></strong> antara:
        </div>

        <?php
            // Anti-Bypass 2 Arah & 100% Data dari Tabel (system_settings, orders, companies):
            // - Tampilan Buyer / Admin (Dokumen Resmi ke Pembeli): PIHAK PERTAMA = AkuAda (dari system_settings), PIHAK KEDUA = Buyer (dari companies/orders). Identitas Vendor 0% tampil.
            // - Tampilan Vendor: PIHAK PERTAMA = Vendor (dari companies), PIHAK KEDUA = AkuAda (mewakili titik pengiriman Buyer yang disamarkan).
            if ($isVendorView) {
                $pihak1Name  = $order['vendor_name'] ?? '-';
                $pihak1Npwp  = !empty($order['vendor_npwp']) ? $order['vendor_npwp'] : '-';
                $pihak1Addr  = trim(($order['vendor_address'] ?? '') . (!empty($order['vendor_city']) ? ', ' . $order['vendor_city'] : ''), ', ') ?: '-';
                $pihak1Pic   = $order['vendor_pic'] ?: '-';
                $pihak1Phone = $order['vendor_phone'] ?: '-';
                $pihak1Title = get_system_setting('inv_vendor_default_title', 'Head of Corporate Sales');

                $pihak2Name  = $issuerName . ' (c.q. ' . get_company_masked_name((int)($order['customer_company_id'] ?? 0), 'buyer') . ')';
                $pihak2Npwp  = $issuerNpwp !== '' ? $issuerNpwp : '-';
                $pihak2Addr  = $order['shipping_address'] ?: ($order['buyer_address'] ?: '-');
                $pihak2Pic   = !empty($order['recipient_name']) ? $order['recipient_name'] : mask_buyer_pic((int)($order['customer_company_id'] ?? 0));
                $pihak2Phone = !empty($order['recipient_phone']) ? $order['recipient_phone'] : ($hqPhone ?: '-');
                $pihak2Title = get_system_setting('inv_buyer_default_title', 'Senior Procurement Manager');
            } else {
                $pihak1Name  = $issuerName;
                $pihak1Npwp  = $issuerNpwp !== '' ? $issuerNpwp : '-';
                $pihak1Addr  = $hqAddress ?: '-';
                $pihak1Pic   = $akuadaSigner;
                $pihak1Phone = $hqPhone ?: '-';
                $pihak1Title = $akuadaTitle;

                $pihak2Name  = $order['buyer_name'] ?? '-';
                $pihak2Npwp  = !empty($order['buyer_npwp']) ? $order['buyer_npwp'] : '-';
                $pihak2Addr  = $order['shipping_address'] ?: ($order['buyer_address'] ?: '-');
                $pihak2Pic   = !empty($order['bast_signed_by'])
                    ? $order['bast_signed_by']
                    : (!empty($order['recipient_name']) ? $order['recipient_name'] : ($order['buyer_pic'] ?? '-'));
                $pihak2Phone = !empty($order['recipient_phone']) ? $order['recipient_phone'] : ($order['buyer_phone'] ?? '-');
                $pihak2Title = get_system_setting('inv_buyer_default_title', 'Senior Procurement Manager');
            }

            $isExpeditionDoc = (($order['delivery_method'] ?? '') === 'expedition') || !empty($order['tracking_number']);
            $courierOrgLabel = $isExpeditionDoc
                ? ($order['courier_name'] ?: 'Ekspedisi / Logistik Kargo')
                : ('Armada Logistik ' . $appName);
            $courierPersonName = $isExpeditionDoc
                ? (!empty($order['delivered_by_name']) ? $order['delivered_by_name'] : ('Kurir ' . ($order['courier_name'] ?: 'Ekspedisi')))
                : (!empty($order['delivered_by_name']) ? $order['delivered_by_name'] : (!empty($order['driver_name']) ? $order['driver_name'] : '( Nama Pengirim / Kurir )'));
            $courierSubInfo = $isExpeditionDoc
                ? trim((!empty($order['expedition_service']) ? $order['expedition_service'] : 'Ekspedisi') . (!empty($order['tracking_number']) ? ' · Resi: ' . $order['tracking_number'] : ''))
                : (!empty($order['vehicle_plate']) ? ('Armada · Plat: ' . $order['vehicle_plate']) : 'Pengiriman Armada Langsung');
        ?>
        <!-- Identitas Pihak Pertama & Pihak Kedua -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div class="p-4 rounded-2xl border border-blue-200 bg-blue-50/40 space-y-1.5">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-800 block">PIHAK PERTAMA (PENYEDIA RESMI):</span>
                <h3 class="text-sm font-black text-slate-900"><?= esc($pihak1Name) ?></h3>
                <?php if ($pihak1Npwp !== '-'): ?>
                    <p class="text-slate-600">NPWP Badan: <strong class="font-mono"><?= esc($pihak1Npwp) ?></strong></p>
                <?php endif; ?>
                <p class="text-slate-600">Alamat: <?= esc($pihak1Addr) ?></p>
                <p class="text-slate-600">Penanggung Jawab: <strong><?= esc($pihak1Pic) ?></strong><?= $pihak1Phone !== '-' ? (' (' . esc($pihak1Phone) . ')') : '' ?></p>
            </div>

            <div class="p-4 rounded-2xl border border-purple-200 bg-purple-50/40 space-y-1.5">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-purple-800 block">PIHAK KEDUA (PEMBELI / PENERIMA BARANG):</span>
                <h3 class="text-sm font-black text-slate-900"><?= esc($pihak2Name) ?></h3>
                <?php if ($pihak2Npwp !== '-'): ?>
                    <p class="text-slate-600">NPWP Badan: <strong class="font-mono"><?= esc($pihak2Npwp) ?></strong></p>
                <?php endif; ?>
                <p class="text-slate-600">Alamat Serah Terima: <strong><?= esc($pihak2Addr) ?></strong></p>
                <p class="text-slate-600">PIC Penerima: <strong><?= esc($pihak2Pic) ?></strong><?= $pihak2Phone !== '-' ? (' (' . esc($pihak2Phone) . ')') : '' ?></p>
            </div>
        </div>

        <!-- Rincian Metode & Jalur Pengiriman -->
        <div class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-purple-700">local_shipping</span>
                <span><strong>Metode Pengiriman:</strong> 
                    <?php if ($isExpeditionDoc): ?>
                        Ekspedisi / Logistik Kargo: <strong class="text-slate-900"><?= esc($order['courier_name'] ?: 'Ekspedisi') ?></strong> <?= !empty($order['expedition_service']) ? '('.esc($order['expedition_service']).')' : '' ?>
                    <?php else: ?>
                        Armada Logistik <?= esc($appName) ?> (Driver: <strong class="text-slate-900"><?= esc($order['driver_name'] ?: '-') ?></strong> | Plat: <strong class="font-mono"><?= esc($order['vehicle_plate'] ?: '-') ?></strong>)
                    <?php endif; ?>
                </span>
            </div>
            <?php if ($isExpeditionDoc && !empty($order['tracking_number'])): ?>
                <div class="flex items-center gap-2">
                    <span class="text-slate-500">Nomor Resi / AWB:</span>
                    <span class="font-mono font-black text-purple-950 px-2 py-0.5 rounded bg-purple-100 border border-purple-200"><?= esc($order['tracking_number']) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tabel Rincian Barang yang Diserahterimakan -->
        <div class="space-y-2">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Daftar Pemeriksaan Fisik & Kuantitas Barang yang Diserahterimakan:</h3>
            <div class="border border-slate-300 rounded-2xl overflow-hidden">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-900 text-white text-[10px] uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-4">Nama Barang & Spesifikasi Teknis</th>
                            <th class="py-3 px-3 w-32">Kode SKU</th>
                            <th class="py-3 px-3 text-center w-28">Qty PO</th>
                            <th class="py-3 px-3 text-center w-28">Qty Diterima</th>
                            <th class="py-3 px-4 text-center w-40">Hasil Inspeksi QC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($order['items'] as $idx => $item): ?>
                            <tr>
                                <td class="py-3 px-3 text-center font-mono text-slate-500"><?= $idx + 1 ?></td>
                                <td class="py-3 px-4 font-bold text-slate-900"><?= esc($item['product_name']) ?></td>
                                <td class="py-3 px-3 font-mono text-[11px] text-purple-800 font-semibold"><?= esc($item['sku'] ?? '-') ?></td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-700"><?= number_format($item['qty']) ?> <?= esc($item['uom']) ?></td>
                                <td class="py-3 px-3 text-center font-mono font-black text-emerald-700"><?= number_format($item['qty']) ?> <?= esc($item['uom']) ?></td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                        ✓ Lengkap & Baik
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Klausul Pengesahan BAST -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1.5 leading-relaxed">
            <strong class="text-slate-900 block uppercase text-[10px] tracking-wider">Ketentuan Berita Acara Serah Terima (BAST):</strong>
            <ol class="list-decimal list-inside space-y-1">
                <li>PIHAK PERTAMA telah menyerahkan seluruh barang tersebut di atas kepada PIHAK KEDUA dalam keadaan baru, baik, lengkap, dan sesuai spesifikasi Purchase Order <strong class="font-mono"><?= esc($poNo) ?></strong>.</li>
                <li>Dengan ditandatanganinya/disahkannya BAST ini, maka risiko atas barang beralih kepada PIHAK KEDUA dan dokumen ini menjadi dasar sah penagihan Faktur (Invoice Nomor: <strong class="font-mono"><?= esc($order['invoice_number']) ?></strong>) serta dimulainya perhitungan jatuh tempo Term of Payment (TOP).</li>
            </ol>
        </div>

        <!-- 3 Kolom Tanda Tangan Resmi (Opsi B: Penyedia · Pengirim/Ekspedisi · Penerima) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-4 text-xs text-center">
            <!-- Kolom 1: PIHAK PERTAMA (Penyedia Resmi — AkuAda dari system_settings) -->
            <div class="border border-slate-200 rounded-2xl p-4 flex flex-col justify-between min-h-[175px]">
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Diserahkan Oleh (PIHAK PERTAMA)</span>
                    <strong class="text-slate-800 text-[11px] block mt-0.5"><?= esc($pihak1Name) ?></strong>
                </div>
                <div class="my-3 flex items-center justify-center">
                    <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-200 font-mono text-[10px] font-bold uppercase">
                        <?= esc($isVendorView ? 'SURAT JALAN TERVERIFIKASI' : $akuadaSealText) ?>
                    </span>
                </div>
                <div>
                    <strong class="underline text-slate-900 block"><?= esc($pihak1Pic) ?></strong>
                    <span class="text-[10px] text-slate-500"><?= esc($pihak1Title) ?></span>
                </div>
            </div>

            <!-- Kolom 2: PENGIRIM / KURIR / EKSPEDISI (Dari tabel orders) -->
            <div class="border border-blue-200 bg-blue-50/20 rounded-2xl p-4 flex flex-col justify-between min-h-[175px]">
                <div>
                    <span class="text-[10px] font-bold uppercase text-blue-700 block">Pengirim / Kurir / Ekspedisi</span>
                    <strong class="text-slate-800 text-[11px] block mt-0.5"><?= esc($courierOrgLabel) ?></strong>
                </div>
                <div class="my-3 flex flex-col items-center justify-center gap-1">
                    <?php if (!empty($order['delivered_at']) || in_array($order['order_status'], ['delivered', 'bast_signed', 'completed'], true)): ?>
                        <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 border border-blue-200 font-mono text-[10px] font-bold">
                            ✓ TELAH DISERAHKAN
                        </span>
                        <?php if (!empty($order['delivered_at'])): ?>
                            <span class="text-[9px] text-slate-500 font-mono"><?= date('d M Y, H:i', strtotime($order['delivered_at'])) ?> WIB</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 border border-dashed border-slate-300 font-mono text-[9.5px] font-semibold">
                            Paraf / Cap Kurir Pengantar
                        </span>
                    <?php endif; ?>
                </div>
                <div>
                    <strong class="underline text-slate-900 block"><?= esc($courierPersonName) ?></strong>
                    <span class="text-[10px] text-slate-500"><?= esc($courierSubInfo) ?></span>
                </div>
            </div>

            <!-- Kolom 3: PIHAK KEDUA (Penerima Barang — Buyer dari companies/orders) -->
            <div class="border-2 <?= $isBastSigned ? 'border-emerald-300 bg-emerald-50/20' : 'border-amber-300 bg-amber-50/20' ?> rounded-2xl p-4 flex flex-col justify-between min-h-[175px]">
                <div>
                    <span class="text-[10px] font-bold uppercase text-purple-800 block">Diterima &amp; Disahkan (PIHAK KEDUA)</span>
                    <strong class="text-slate-800 text-[11px] block mt-0.5"><?= esc($pihak2Name) ?></strong>
                </div>
                <div class="my-3 flex items-center justify-center">
                    <?php if ($isBastSigned): ?>
                        <div class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-300 font-extrabold text-[10px] uppercase tracking-wider">
                            ✓ BAST SAH &amp; TERVERIFIKASI DIGITAL
                        </div>
                    <?php else: ?>
                        <div class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-800 border border-amber-300 font-bold text-[10px] uppercase">
                            Menunggu Tanda Tangan Penerima
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <strong class="underline text-slate-900 block"><?= esc($pihak2Pic) ?></strong>
                    <span class="text-[10px] text-slate-500"><?= esc($pihak2Title) ?></span>
                </div>
            </div>
        </div>

        <!-- Panduan Pengemudi / Kurir HP Tercetak -->
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3 text-[10px] text-slate-600">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px] text-blue-600"><?= $isExpeditionDoc ? 'local_shipping' : 'qr_code_scanner' ?></span>
                <span><strong>Catatan Logistik:</strong> <?= $isExpeditionDoc ? ('Pengiriman diserahkan ke kurir ekspedisi ' . esc($order['courier_name'] ?: 'Logistik') . (!empty($order['tracking_number']) ? ' dengan No. Resi: ' . esc($order['tracking_number']) : '') . '. Serah terima divalidasi saat barang tiba di lokasi pemesan.') : 'Arahkan kamera smartphone ke QR Code di pojok kanan atas lembar ini untuk membuka rute Google Maps, memperbarui status OTW/Tiba, dan mengunggah foto bukti serah terima (POD).' ?></span>
            </div>
            <span class="font-mono text-slate-400 font-bold whitespace-nowrap">ID: #<?= esc($order['id']) ?></span>
        </div>

        <div class="pt-4 border-t border-slate-200 text-center text-[10px] text-slate-400">
            Dokumen Berita Acara Serah Terima (BAST) & Surat Jalan ini diterbitkan secara elektronik melalui sistem e-Procurement <?= esc($appName) ?> dan sah sebagai bukti serah terima barang korporat.
        </div>
    </div>
</body>
</html>

