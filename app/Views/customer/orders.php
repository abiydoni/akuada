<?= $this->extend('layouts/customer') ?>

<?= $this->section('customer_content') ?>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-pink-800 text-[10px] font-bold uppercase tracking-wider">Pengadaan Korporat</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Daftar Purchase Order (PO) & Dokumen BAST</h1>
            <p class="text-xs text-slate-500 mt-0.5">Seluruh arsip surat pesanan resmi, termin pembayaran TOP tempo, dan pengesahan BAST serah terima.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <a href="<?= base_url('customer/orders/export-excel') ?>" class="px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-xs flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[17px]">download</span>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a href="<?= base_url('products') ?>" class="btn-akuada-primary text-xs px-4 py-2.5 shadow-md flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">add_shopping_cart</span>
                <span>+ Buat Pengadaan Baru</span>
            </a>
        </div>
    </div>

    <!-- Orders Table Card - Fits 100% width with NO horizontal scroll -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-pink-600"></span>
                <h3 class="font-bold text-slate-800 text-sm">Riwayat Purchase Order Saya</h3>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px]"><?= count($orders) ?> Pesanan</span>
            </div>
        </div>

        <div class="akuada-table-scroll">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-3.5 py-3">No. PO &amp; Tgl</th>
                        <th class="px-3.5 py-3">Vendor</th>
                        <th class="px-3.5 py-3 text-right">Total Tagihan</th>
                        <th class="px-3.5 py-3 text-center">Status</th>
                        <th class="px-3.5 py-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <span class="material-symbols-outlined text-4xl mb-2 text-slate-300">receipt_long</span>
                                    <p class="font-semibold text-slate-600">Belum ada purchase order diterbitkan</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Pilih barang dari katalog marketplace untuk menerbitkan PO resmi.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($orders as $o): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- PO & Date (Compact) -->
                            <td class="px-3.5 py-3 align-top">
                                <a href="<?= base_url('customer/orders/' . $o['id']) ?>" 
                                   class="font-mono font-bold text-purple-700 hover:text-purple-900 hover:underline block whitespace-nowrap text-xs">
                                    <?= esc($o['po_number'] ?? $o['order_number']) ?>
                                </a>
                                <span class="text-[10px] text-slate-400 font-mono block mt-0.5"><?= date('d/m/Y', strtotime($o['created_at'])) ?></span>
                            </td>

                            <!-- Vendor -->
                            <td class="px-3.5 py-3 align-top">
                                <div class="font-bold text-slate-900 leading-snug"><?= esc(get_company_masked_name($o['vendor_company_id'] ?? 0, 'vendor')) ?></div>
                                <div class="mt-1"><?= badge_payment_method($o['payment_method']) ?></div>
                            </td>

                            <!-- Total & Cashback -->
                            <td class="px-3.5 py-3 align-top text-right font-mono">
                                <div class="font-black text-slate-900 text-xs"><?= format_rupiah($o['total_amount']) ?></div>
                                <?php
                                    $cbRate = (float)(($o['cashback_percent'] ?? 0) > 0 ? $o['cashback_percent'] : get_buyer_cashback_rate((int)($o['customer_company_id'] ?? 0)));
                                    $cbVal = (float)(($o['cashback_amount'] ?? 0) > 0 ? $o['cashback_amount'] : round(((float)($o['subtotal'] ?? 0) * $cbRate) / 100, 2));
                                ?>
                                <?php if ($cbVal > 0): ?>
                                    <?php $isPaid = ($o['payment_status'] ?? '') === 'paid'; ?>
                                    <div class="mt-0.5 text-[10px] font-bold inline-flex items-center gap-0.5 <?= $isPaid ? 'text-pink-700' : 'text-slate-400' ?>" title="<?= $isPaid ? 'Cashback telah masuk ke saldo' : 'Estimasi cashback saat pembayaran lunas' ?>">
                                        <span class="material-symbols-outlined text-[11px] <?= $isPaid ? 'text-pink-600' : 'text-slate-400' ?>">savings</span>
                                        <span><?= $isPaid ? '+' . format_rupiah($cbVal) : 'Est. +' . format_rupiah($cbVal) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3.5 align-top text-center">
                                <?= badge_order_status($o['order_status']) ?>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 align-top text-center">
                                <div class="flex flex-col gap-1.5">
                                    <?php if ($o['order_status'] === 'shipped'): ?>
                                        <a href="<?= base_url('customer/orders/' . $o['id']) ?>" 
                                            class="w-full px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] transition inline-flex items-center justify-center gap-1 shadow-sm">
                                            <span class="material-symbols-outlined text-[13px]">where_to_vote</span>
                                            <span>Terima Barang</span>
                                        </a>
                                    <?php elseif ($o['order_status'] === 'delivered'): ?>
                                        <a href="<?= base_url('customer/orders/' . $o['id']) ?>" 
                                            class="w-full px-2 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-extrabold text-[11px] transition inline-flex items-center justify-center gap-1 shadow-sm">
                                            <span class="material-symbols-outlined text-[13px]">verified</span>
                                            <span>Sahkan BAST</span>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (empty($o['has_review']) && in_array($o['order_status'], ['delivered', 'bast_signed', 'completed'])): ?>
                                        <a href="<?= base_url('customer/orders/' . $o['id'] . '#reviewSection') ?>" 
                                            class="w-full px-2 py-0.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-[10px] transition inline-flex items-center justify-center gap-1 border border-amber-300">
                                            <span class="material-symbols-outlined material-symbols-fill text-[12px] text-amber-500">star</span>
                                            <span>Beri Bintang</span>
                                        </a>
                                    <?php endif; ?>

                                    <?php
                                        $rowStatus = $o['order_status'] ?? 'pending_payment';
                                        $rowIsPo = in_array($rowStatus, ['pending_payment', 'po_issued', 'pending_vendor', 'confirmed', 'processing'], true);
                                        $rowIsShipped = in_array($rowStatus, ['shipped', 'delivered', 'bast_signed', 'completed'], true);
                                        $rowIsTop = str_starts_with($o['payment_method'] ?? '', 'top_');
                                        $rowIsPaid = ($o['payment_status'] ?? '') === 'paid';

                                        if ($rowIsPo) {
                                            $poBtnLabel = 'Detail Lembar PO';
                                            $poBtnIcon  = 'assignment';
                                            $poBtnTitle = 'Lihat Lembar Purchase Order (PO) Resmi';
                                        } elseif (in_array($rowStatus, ['bast_signed', 'completed'], true)) {
                                            $poBtnLabel = 'PO & BAST Sah';
                                            $poBtnIcon  = 'verified';
                                            $poBtnTitle = 'Lihat Arsip PO & BAST Serah Terima Selesai';
                                        } else {
                                            $poBtnLabel = 'PO & Surat Jalan';
                                            $poBtnIcon  = 'local_shipping';
                                            $poBtnTitle = 'Lihat Status Pengiriman & Surat Jalan';
                                        }

                                        if ($rowIsPaid || in_array($rowStatus, ['bast_signed', 'completed'], true)) {
                                            $invLabel = 'Faktur Resmi';
                                        } elseif ($rowIsTop) {
                                            $invLabel = 'Proforma PO';
                                        } else {
                                            $invLabel = 'Tagihan PO';
                                        }
                                    ?>

                                    <a href="<?= base_url('customer/orders/' . $o['id']) ?>" 
                                       class="w-full px-2.5 py-1.5 rounded-lg bg-pink-50 hover:bg-pink-100 text-pink-700 font-bold text-xs transition inline-flex items-center justify-center gap-1 border border-pink-200 shadow-sm" 
                                       title="<?= esc($poBtnTitle) ?>">
                                        <span class="material-symbols-outlined text-[14px]"><?= $poBtnIcon ?></span>
                                        <span><?= esc($poBtnLabel) ?></span>
                                    </a>

                                    <a href="<?= base_url('customer/orders/invoice/' . $o['id']) ?>" target="_blank" 
                                       class="w-full px-2.5 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold text-xs transition inline-flex items-center justify-center gap-1 border border-purple-200" 
                                       title="Cetak <?= esc($invLabel) ?> AkuAda">
                                        <span class="material-symbols-outlined text-[14px]">receipt_long</span>
                                        <span><?= esc($invLabel) ?></span>
                                    </a>

                                    <form action="<?= base_url('customer/orders/reorder/' . $o['id']) ?>" method="POST" class="w-full">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="w-full px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center justify-center gap-1 border border-blue-200"
                                                title="Masukkan kembali seluruh item PO ini ke keranjang pengadaan">
                                            <span class="material-symbols-outlined text-[13px]">replay</span>
                                            <span>Pesan Ulang</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>