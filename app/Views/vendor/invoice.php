<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Faktur Penagihan Vendor ke AkuAda') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <style>
        .watermark-lunas {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @media print {
            body { background: white !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .watermark-lunas { opacity: 1 !important; }
            @page { margin: 12mm 15mm; size: A4 portrait; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen py-6 sm:py-10 px-4">

    <div class="max-w-4xl mx-auto mb-6 no-print">
        <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3">
                <a href="<?= !empty($isAdmin) ? ($backUrl ?? base_url('admin/transactions')) : base_url('vendor/orders/' . $order['id']) ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>Kembali</span>
                </a>
                <span class="text-xs text-slate-500 font-mono">Faktur Settlement Vendor: <strong class="text-slate-900"><?= esc($order['vendor_invoice_number'] ?? ('VINV/' . date('Ym') . '/' . str_pad($order['id'], 4, '0', STR_PAD_LEFT))) ?></strong></span>
            </div>
            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition flex items-center gap-2 shadow-md">
                <span class="material-symbols-outlined text-[18px]">print</span>
                <span>Cetak Faktur Penagihan / PDF</span>
            </button>
        </div>
    </div>

    <?php
        $order = recalculate_order_from_settings($order);
        $ppnRateLabel = format_tax_rate(isset($order['ppn_rate']) ? (float)$order['ppn_rate'] : null);
        $feeTotal = (float)($order['total_vendor_fee'] ?? 0);
        $netPayout = (float)($order['vendor_net_payout'] ?? ($order['subtotal'] - $feeTotal));
        $totalSettlement = $netPayout;
        $isVendorSettled = in_array($order['vendor_payout_status'] ?? '', ['paid', 'paid_out'], true);
    ?>

    <div class="relative overflow-hidden max-w-4xl mx-auto bg-white rounded-3xl border border-slate-200 shadow-2xl p-8 sm:p-12 space-y-8">
        <?php if ($isVendorSettled): ?>
            <?php
                $vPaidDate = !empty($order['vendor_paid_at']) ? strtoupper(date('d M Y', strtotime($order['vendor_paid_at']))) : strtoupper(date('d M Y', strtotime($order['updated_at'] ?? 'now')));
                $vPaidRef  = trim((string)($order['vendor_payout_ref'] ?? ''));
            ?>
            <!-- Diagonal Official LUNAS Watermark Stamp (Vendor Settlement) -->
            <div aria-hidden="true" class="watermark-lunas pointer-events-none select-none absolute inset-0 z-20 flex items-center justify-center overflow-hidden">
                <div class="-rotate-[22deg] border-[6px] border-emerald-600/20 rounded-3xl p-2 bg-emerald-50/10">
                    <div class="border-2 border-dashed border-emerald-600/25 rounded-2xl px-10 sm:px-14 py-4 sm:py-5 text-center">
                        <div class="text-[10px] sm:text-xs font-extrabold uppercase tracking-[0.28em] text-emerald-700/35">
                            SETTLEMENT VENDOR TERBAYAR
                        </div>
                        <div class="text-6xl sm:text-8xl font-black uppercase tracking-[0.22em] text-emerald-600/20 leading-none my-1">
                            LUNAS
                        </div>
                        <div class="text-[10px] sm:text-xs font-mono font-bold tracking-[0.18em] text-emerald-700/35">
                            <?= esc($vPaidDate) ?><?= $vPaidRef !== '' ? (' &middot; ' . esc($vPaidRef)) : '' ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <!-- Header: Vendor as Issuer -->
        <div class="flex flex-col sm:flex-row justify-between items-start gap-6 pb-6 border-b-2 border-slate-900">
            <div class="space-y-1.5">
                <span class="inline-block px-2.5 py-0.5 rounded bg-blue-100 text-blue-800 font-bold text-[10px] uppercase tracking-wider">Diterbitkan Oleh Mitra Supplier</span>
                <h2 class="text-xl font-black text-slate-900"><?= esc($order['vendor_name']) ?></h2>
                <div class="text-xs text-slate-600 space-y-0.5">
                    <p><?= esc($order['vendor_address'] ?? 'Indonesia') ?> - <?= esc($order['vendor_city'] ?? '') ?></p>
                    <p class="font-mono">NPWP Vendor: <strong><?= esc($order['vendor_npwp'] ?? '-') ?></strong> | NIB: <strong><?= esc($order['vendor_nib'] ?? '-') ?></strong></p>
                    <p>PIC: <?= esc($order['vendor_pic'] ?? '-') ?> (<?= esc($order['vendor_phone'] ?? '-') ?>)</p>
                </div>
            </div>

            <div class="text-left sm:text-right space-y-1">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-extrabold text-xs uppercase tracking-wider border border-emerald-200">
                    Faktur Penagihan Settlement Vendor
                </span>
                <h1 class="text-2xl font-black text-slate-900 font-mono pt-1">
                    <?= esc($order['vendor_invoice_number'] ?? ('VINV/' . date('Ym') . '/' . str_pad($order['id'], 4, '0', STR_PAD_LEFT))) ?>
                </h1>
                <div class="text-xs text-slate-600 space-y-0.5 pt-1">
                    <div>Tanggal PO: <strong><?= date('d F Y', strtotime($order['created_at'])) ?></strong></div>
                    <div>Referensi PO: <strong class="font-mono text-blue-700"><?= esc($order['po_number'] ?? $order['order_number']) ?></strong></div>
                    <div>No. BAST: <strong class="font-mono"><?= esc($order['bast_number'] ?? '-') ?></strong></div>
                </div>
            </div>
        </div>

        <!-- Billed To AkuAda -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
            <div class="space-y-1">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">DITAGIHKAN KEPADA PLATFORM:</span>
                <strong class="text-sm font-black text-slate-900 block"><?= esc(get_system_setting('inv_issuer_name', 'AKUADA')) ?> (E-Procurement Aggregator)</strong>
                <p class="text-slate-600"><?= esc(get_system_setting('inv_issuer_address_1', 'Sahid Sudirman Center Lt. 28, Jl. Jend. Sudirman Kav. 86')) ?>, <?= esc(get_system_setting('inv_issuer_address_2', 'Jakarta Pusat')) ?></p>
                <p class="text-slate-600 font-mono">NPWP: <?= esc(get_system_setting('inv_issuer_npwp', '01.999.888.7-011.000')) ?> | NIB: <?= esc(get_system_setting('inv_issuer_nib', '9120008899112')) ?></p>
                <p class="text-slate-500 pt-1">Untuk Pengadaan Buyer: <strong><?= esc(is_admin_session() ? ($order['buyer_name'] ?? '-') : get_company_masked_name($order['customer_company_id'] ?? 0, 'buyer')) ?></strong></p>
            </div>
            <div class="space-y-1 md:border-l md:border-slate-200 md:pl-6">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">REKENING PENCAIRAN DANA VENDOR:</span>
                <p class="text-slate-700">Bank Tujuan: <strong><?= esc($order['vendor_bank_name'] ?? 'BCA Corporate') ?></strong></p>
                <p class="text-slate-700 font-mono">No. Rekening: <strong><?= esc($order['vendor_bank_account_number'] ?? '8800-1122-3344') ?></strong></p>
                <p class="text-slate-700">Atas Nama: <strong><?= esc($order['vendor_bank_account_holder'] ?? $order['vendor_name']) ?></strong></p>
                <p class="text-emerald-700 font-bold pt-0.5">Jadwal Settlement: <?= esc(get_system_setting('vendor_fee_settlement_term', 'H+3 BAST')) ?></p>
            </div>
        </div>

        <!-- Items & Fee Deduction Table -->
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-900 text-white font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">No</th>
                        <th class="px-4 py-3">Nama Barang</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Qty</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Subtotal DPP</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Potongan Fee Platform</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Hak Bersih Vendor (Net)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($order['items'] as $idx => $it): ?>
                        <tr>
                            <td class="px-3 py-3 text-center font-mono text-slate-400"><?= $idx + 1 ?></td>
                            <td class="px-4 py-3">
                                <strong class="text-slate-900 block"><?= esc($it['product_name']) ?></strong>
                            </td>
                            <td class="px-4 py-3 text-center font-bold whitespace-nowrap"><?= number_format($it['qty']) ?> <?= esc($it['uom']) ?></td>
                            <td class="px-4 py-3 text-right font-mono whitespace-nowrap"><?= format_rupiah($it['subtotal']) ?></td>
                            <td class="px-4 py-3 text-right font-mono text-rose-700 whitespace-nowrap">-<?= format_rupiah($it['vendor_fee_amount']) ?> (<?= (float)$it['vendor_fee_percent'] ?>%)</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap"><?= format_rupiah($it['vendor_net_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t-2 border-slate-900 font-bold bg-slate-50 divide-y divide-slate-200">
                    <tr>
                        <td colspan="5" class="px-4 py-2.5 text-right text-slate-600">Total Penjualan Barang (DPP):</td>
                        <td class="px-4 py-2.5 text-right font-mono whitespace-nowrap"><?= format_rupiah($order['subtotal']) ?></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-4 py-2.5 text-right text-rose-700">Dikurangi Komisi Layanan Platform AkuAda:</td>
                        <td class="px-4 py-2.5 text-right font-mono text-rose-700 whitespace-nowrap">-<?= format_rupiah($feeTotal) ?></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-4 py-2.5 text-right text-emerald-900">Hak Bersih Pokok Barang (Net Payout DPP):</td>
                        <td class="px-4 py-2.5 text-right font-mono text-emerald-800 whitespace-nowrap"><?= format_rupiah($netPayout) ?></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-4 py-2 text-right text-slate-500 italic text-[11px]">PPN <?= esc($ppnRateLabel) ?> (<?= format_rupiah($order['ppn_amount']) ?>) dikelola & disetorkan resmi oleh AkuAda ke Kas Negara (DJP):</td>
                        <td class="px-4 py-2 text-right font-mono text-slate-500 text-[11px] whitespace-nowrap">Disetor AkuAda ke DJP</td>
                    </tr>
                    <tr class="bg-emerald-50 text-sm">
                        <td colspan="5" class="px-4 py-3.5 text-right text-emerald-950 font-black">TOTAL PENCAIRAN KE REKENING VENDOR:</td>
                        <td class="px-4 py-3.5 text-right font-mono text-emerald-900 font-black text-base whitespace-nowrap"><?= format_rupiah($totalSettlement) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 text-xs">
            <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-widest block mb-0.5">Terbilang:</span>
            <p class="font-extrabold text-emerald-950 italic text-sm"># <?= esc(terbilang_rupiah($totalSettlement)) ?> #</p>
        </div>

        <!-- Signatory & Verification Block -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-200 text-xs text-center">
            <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50 space-y-6">
                <div>
                    <span class="text-[10px] text-slate-400 uppercase font-extrabold tracking-wider block">Diajukan Oleh Mitra Vendor,</span>
                    <strong class="text-xs text-slate-900 font-extrabold block"><?= esc($order['vendor_name']) ?></strong>
                </div>
                <div class="pt-4">
                    <strong class="block text-slate-900 font-bold underline text-xs"><?= esc($order['vendor_pic'] ?? 'Finance Dept') ?></strong>
                    <span class="text-[10px] text-slate-500 block">Authorized Vendor Signatory</span>
                </div>
            </div>

            <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50 space-y-3">
                <div>
                    <span class="text-[10px] text-slate-400 uppercase font-extrabold tracking-wider block">Diverifikasi & Disetujui Oleh,</span>
                    <strong class="text-xs text-slate-900 font-extrabold block"><?= esc(get_system_setting('inv_issuer_name', 'AKUADA')) ?></strong>
                    <span class="text-[10px] text-slate-500 block"><?= esc(get_system_setting('inv_sign_division', 'Finance & Corporate Accounting Division')) ?></span>
                </div>
                <div>
                    <strong class="block text-slate-900 font-bold underline text-xs"><?= esc(get_system_setting('inv_sign_name', 'Dra. Maya Anggraini, Ak., CA.')) ?></strong>
                    <span class="text-[10px] text-slate-500 block"><?= esc(get_system_setting('inv_sign_title', 'Finance & Treasury Director')) ?></span>
                </div>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-200 text-center text-[10px] text-slate-400">
            <?= esc(get_system_setting('inv_footer_note', 'Dokumen ini merupakan Faktur Penjualan Sah yang diterbitkan oleh sistem elektronik AkuAda sesuai ketentuan perpajakan dan transaksi elektronik Republik Indonesia.')) ?>
        </div>
    </div>
</body>
</html>
