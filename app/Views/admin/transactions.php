<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold tracking-wide uppercase">Audit Pengadaan B2B</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Manajemen Transaksi & Purchase Order</h1>
            <p class="text-xs text-slate-500 mt-0.5">Pantau status siklus PO, dokumen serah terima BAST, dan e-Faktur Pajak PPN <?= esc(format_tax_rate()) ?>.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= base_url('admin/transactions/export-excel') ?>" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <span class="px-3 py-1.5 rounded-xl bg-purple-50 text-purple-700 text-xs font-bold border border-purple-200">
                Total: <?= count($orders) ?> Pesanan
            </span>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="akuada-table-scroll">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-3.5 py-3">No. PO &amp; Faktur</th>
                        <th class="px-3.5 py-3">Buyer &amp; Vendor</th>
                        <th class="px-3.5 py-3 text-right">Nilai &amp; Laba</th>
                        <th class="px-3.5 py-3 text-center">Status</th>
                        <th class="px-3.5 py-3 text-center w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <span class="material-symbols-outlined text-4xl mb-2 text-slate-300">receipt_long</span>
                                    <p class="font-semibold text-slate-600">Belum ada transaksi purchase order</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Pesanan dari corporate buyer akan otomatis tercatat di sini.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($orders as $ord): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- No. PO & Invoices -->
                            <td class="px-3.5 py-3 align-top">
                                <a href="<?= base_url('admin/orders/' . $ord['id']) ?>" 
                                   class="font-mono font-bold text-purple-700 hover:text-purple-900 hover:underline inline-flex items-center gap-0.5 text-xs whitespace-nowrap" 
                                   title="Buka Lembar Kerja Detail PO">
                                    <span><?= esc($ord['po_number'] ?? $ord['order_number']) ?></span>
                                </a>
                                <span class="text-[10px] text-slate-400 font-mono block mt-0.5 whitespace-nowrap">
                                    <?= date('d/m/Y H:i', strtotime($ord['created_at'])) ?>
                                </span>
                                <div class="flex items-center gap-1 mt-1.5">
                                    <a href="<?= base_url('admin/orders/invoice-customer/' . $ord['id']) ?>" target="_blank" 
                                       class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-purple-50 hover:bg-purple-100 text-purple-800 font-semibold text-[10px] border border-purple-200 transition" 
                                       title="Faktur Penjualan AkuAda ke Buyer">
                                        <span>INV B</span>
                                    </a>
                                    <a href="<?= base_url('admin/orders/invoice-vendor/' . $ord['id']) ?>" target="_blank" 
                                       class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-blue-800 font-semibold text-[10px] border border-blue-200 transition" 
                                       title="Faktur Penagihan Vendor ke AkuAda">
                                        <span>INV V</span>
                                    </a>
                                </div>
                            </td>

                            <!-- Buyer & Vendor Combined -->
                            <td class="px-3.5 py-3 align-top">
                                <div class="font-bold text-slate-900 leading-snug line-clamp-1" title="<?= esc($ord['buyer_name']) ?>"><?= esc($ord['buyer_name']) ?></div>
                                <div class="text-[11px] text-slate-500 mt-0.5 inline-flex items-center gap-1 max-w-full">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400 shrink-0">store</span>
                                    <span class="truncate" title="<?= esc($ord['vendor_name']) ?>"><?= esc($ord['vendor_name']) ?></span>
                                </div>
                            </td>

                            <!-- Financial Details (Compact: Total + Net Profit, breakdown in tooltip) -->
                            <?php
                                $ordBasis   = (($feeCalcBasis ?? 'dpp') === 'gross')
                                    ? ((float)$ord['subtotal'] + (float)$ord['ppn_amount'])
                                    : (float)$ord['subtotal'];
                                $ordFee     = (float)($ord['total_vendor_fee'] ?? 0);
                                $ordFeePct  = $ordBasis > 0 ? round(($ordFee / $ordBasis) * 100, 2) : 0;
                                $ordCb      = (float)($ord['cashback_amount'] ?? 0);
                                $ordCbPct   = (float)($ord['cashback_percent'] ?? 0);
                                $ordNet     = $ordFee - $ordCb;
                                $finTooltip = 'DPP: ' . format_rupiah($ord['subtotal']) . ' | PPN: ' . format_rupiah($ord['ppn_amount']) . ' | Fee (' . number_format($ordFeePct, 2, ',', '.') . '%): +' . format_rupiah($ordFee) . ' | Cashback (' . number_format($ordCbPct, 2, ',', '.') . '%): -' . format_rupiah($ordCb);
                            ?>
                            <td class="px-3.5 py-3 align-top text-right font-mono" title="<?= esc($finTooltip) ?>">
                                <div class="font-black text-slate-900 text-xs"><?= format_rupiah($ord['total_amount']) ?></div>
                                <div class="text-[10px] text-slate-500 mt-0.5">DPP <?= format_rupiah($ord['subtotal']) ?></div>
                                <div class="mt-1 inline-flex items-center px-1.5 py-0.5 rounded <?= $ordNet >= 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' ?> font-bold text-[10px] border">
                                    Net: <?= ($ordNet < 0 ? '-' : '') . format_rupiah(abs($ordNet)) ?>
                                </div>
                            </td>

                            <!-- Status & Payment Method -->
                            <td class="px-3.5 py-3 align-top text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <?= badge_order_status($ord['order_status']) ?>
                                    <?= badge_payment_method($ord['payment_method']) ?>
                                </div>
                            </td>

                            <!-- Action & Status Update -->
                            <td class="px-3.5 py-3 align-top text-center">
                                <div class="space-y-1.5">
                                    <a href="<?= base_url('admin/orders/' . $ord['id']) ?>" 
                                       class="w-full px-2 py-1 rounded-lg bg-slate-100 hover:bg-purple-100 text-slate-700 hover:text-purple-800 font-bold text-[11px] transition inline-flex items-center justify-center gap-1 border border-slate-200" 
                                       title="Buka Lembar Kerja Detail PO">
                                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                                        <span>Rincian PO</span>
                                    </a>

                                    <?php
                                        $isOrderLocked = in_array($ord['order_status'], ['completed', 'bast_signed', 'cancelled', 'return_completed'], true);
                                    ?>
                                    <?php if ($isOrderLocked): ?>
                                        <div class="w-full py-1 px-2 rounded-lg border text-[10px] font-bold flex items-center justify-center gap-1 select-none whitespace-nowrap <?= $ord['order_status'] === 'cancelled' ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>"
                                             title="Status PO sudah final dan dikunci di daftar transaksi.">
                                            <span class="material-symbols-outlined text-[12px]">lock</span>
                                            <span><?= $ord['order_status'] === 'cancelled' ? 'Batal' : 'Selesai' ?></span>
                                        </div>
                                    <?php else: ?>
                                        <form action="<?= base_url('admin/transactions/update') ?>" method="POST" class="w-full"><?= csrf_field() ?>
                                            <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                            <select name="order_status" 
                                                    data-current="<?= esc($ord['order_status']) ?>"
                                                    class="w-full text-[10px] py-1 px-1.5 rounded-lg border border-slate-300 bg-white font-medium text-slate-700 focus:border-purple-600 focus:ring-1 focus:ring-purple-600 cursor-pointer" 
                                                    onchange="confirmAdminStatusChange(this, '<?= esc($ord['po_number'] ?? $ord['order_number']) ?>')" 
                                                    title="Ganti status langsung">
                                                <option value="po_issued" <?= in_array($ord['order_status'], ['po_issued', 'pending_po_approval']) ? 'selected' : '' ?>>1. PO Terbit</option>
                                                <option value="in_production" <?= in_array($ord['order_status'], ['po_approved', 'in_production', 'processing', 'quality_control', 'packaging']) ? 'selected' : '' ?>>2. Diproses</option>
                                                <option value="shipped" <?= $ord['order_status'] === 'shipped' ? 'selected' : '' ?>>3. Dikirim</option>
                                                <option value="delivered" <?= $ord['order_status'] === 'delivered' ? 'selected' : '' ?>>4. Tiba</option>
                                                <option value="completed" <?= in_array($ord['order_status'], ['bast_signed', 'completed']) ? 'selected' : '' ?>>5. Selesai (BAST)</option>
                                                <option value="return_requested" <?= $ord['order_status'] === 'return_requested' ? 'selected' : '' ?>>Retur Diajukan</option>
                                                <option value="return_approved" <?= $ord['order_status'] === 'return_approved' ? 'selected' : '' ?>>Retur Disetujui</option>
                                                <option value="replacement_shipped" <?= $ord['order_status'] === 'replacement_shipped' ? 'selected' : '' ?>>Pengganti Dikirim</option>
                                                <option value="cancelled" <?= $ord['order_status'] === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
                                            </select>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmAdminStatusChange(selectEl, poNumber) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const newStatusLabel = selectedOption.text;
    const prevStatus = selectEl.getAttribute('data-current') || selectEl.value;
    const form = selectEl.closest('form');

    AkuAdaAlert.confirm(
        'Perbarui Status PO?',
        'Ubah status untuk pesanan ' + poNumber + ' menjadi: "' + newStatusLabel + '"?',
        function() {
            form.submit();
        },
        function() {
            selectEl.value = prevStatus;
        }
    );
}
</script>

<?= $this->endSection() ?>
