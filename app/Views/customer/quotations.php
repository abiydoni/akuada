<?= $this->extend('layouts/customer') ?>

<?= $this->section('customer_content') ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-extrabold uppercase tracking-wider inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-[13px]">request_quote</span>
                Dokumen Penawaran Katalog Resmi
            </span>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Riwayat Surat Penawaran (Quotation)</h1>
            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                Seluruh Surat Penawaran Harga Resmi per vendor tersimpan otomatis. Sistem memeriksa perubahan harga katalog secara real-time sebelum PO diterbitkan.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="<?= base_url('cart') ?>" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-purple-700 to-pink-600 hover:from-purple-800 hover:to-pink-700 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                <span>Buat Penawaran di Keranjang</span>
            </a>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <?php
            $tabs = [
                'all'           => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
                'active'        => ['label' => 'Aktif & Sesuai', 'count' => $counts['active'] ?? 0],
                'price_changed' => ['label' => 'Perubahan Harga / Stok', 'count' => $counts['price_changed'] ?? 0],
                'expired'       => ['label' => 'Kadaluarsa', 'count' => $counts['expired'] ?? 0],
                'converted'     => ['label' => 'Sudah Jadi PO', 'count' => $counts['converted'] ?? 0],
            ];
        ?>
        <?php foreach ($tabs as $key => $tab): ?>
            <?php $isActive = ($filter === $key); ?>
            <a href="<?= base_url('customer/quotations' . ($key === 'all' ? '' : '?status=' . $key)) ?>"
               class="px-3.5 py-2 rounded-xl font-bold transition inline-flex items-center gap-1.5 border <?= $isActive ? 'bg-pink-600 text-white border-pink-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                <span><?= esc($tab['label']) ?></span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black <?= $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>">
                    <?= (int)$tab['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Quotations List -->
    <?php if (empty($quotations)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3 shadow-xs">
            <div class="w-14 h-14 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-3xl">request_quote</span>
            </div>
            <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Surat Penawaran Tersimpan</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                Tambahkan barang ke keranjang pengadaan atau klik tombol <strong>Unduh Penawaran Resmi (PDF)</strong> di halaman produk untuk menyimpan dan mencetak Surat Penawaran ber-KOP.
            </p>
            <div class="pt-1">
                <a href="<?= base_url('products') ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs transition shadow-sm">
                    <span class="material-symbols-outlined text-[16px]">storefront</span>
                    <span>Jelajahi Katalog B2B</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($quotations as $q): ?>
                <?php
                    $eff  = $q['effective_status'];
                    $live = $q['live'];
                    $badgeMap = [
                        'active'        => ['bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'icon' => 'verified', 'label' => 'Aktif · Harga Katalog Sesuai'],
                        'price_changed' => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'icon' => 'price_change', 'label' => 'Ada Perubahan Harga Katalog'],
                        'unavailable'   => ['bg' => 'bg-rose-100 text-rose-800 border-rose-200', 'icon' => 'inventory_2', 'label' => 'Stok / Produk Berubah'],
                        'expired'       => ['bg' => 'bg-slate-200 text-slate-700 border-slate-300', 'icon' => 'schedule', 'label' => 'Masa Berlaku Berakhir'],
                        'converted'     => ['bg' => 'bg-blue-100 text-blue-800 border-blue-200', 'icon' => 'assignment_turned_in', 'label' => 'Sudah Diterbitkan PO'],
                        'superseded'    => ['bg' => 'bg-slate-100 text-slate-600 border-slate-200', 'icon' => 'history', 'label' => 'Sudah Direvisi'],
                    ];
                    $badge = $badgeMap[$eff] ?? $badgeMap['active'];
                ?>
                <div class="bg-white rounded-2xl border <?= $eff === 'price_changed' ? 'border-amber-300' : 'border-slate-200/90' ?> shadow-sm overflow-hidden">
                    <!-- Top Strip -->
                    <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5 text-xs">
                            <span class="font-mono font-black text-purple-900"><?= esc($q['quotation_number']) ?></span>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-600 inline-flex items-center gap-1 font-semibold">
                                <span class="material-symbols-outlined text-[15px] text-purple-600">storefront</span>
                                <?= esc($q['vendor_masked']) ?>
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="text-[11px] text-slate-500">
                                Terbit: <strong><?= date('d M Y', strtotime($q['quotation_date'])) ?></strong>
                                &nbsp;|&nbsp;
                                Berlaku s/d: <strong class="<?= $live['is_expired'] ? 'text-rose-600' : 'text-emerald-700' ?>"><?= date('d M Y', strtotime($q['valid_until'])) ?></strong>
                            </span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border inline-flex items-center gap-1 <?= $badge['bg'] ?>">
                            <span class="material-symbols-outlined text-[13px]"><?= $badge['icon'] ?></span>
                            <span><?= $badge['label'] ?></span>
                        </span>
                    </div>

                    <!-- Body -->
                    <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <!-- Items summary -->
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="space-y-1.5">
                                <?php foreach (array_slice($live['items'], 0, 3) as $it): ?>
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-slate-50/70 px-3 py-2 rounded-xl border border-slate-100">
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900"><?= esc($it['product_name']) ?></span>
                                            <span class="text-[10px] font-mono text-slate-400 ml-1.5"><?= esc($it['sku']) ?></span>
                                            <span class="text-[11px] text-slate-500 ml-2">× <?= number_format((int)$it['qty']) ?> <?= esc($it['uom']) ?></span>
                                        </div>
                                        <div class="flex items-center gap-2 font-mono text-[11px]">
                                            <span class="text-slate-700 font-bold"><?= format_rupiah($it['unit_price']) ?></span>
                                            <?php if ($eff !== 'converted' && $eff !== 'superseded' && !empty($it['price_changed'])): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold text-[10px]">
                                                    Kini: <?= format_rupiah($it['current_unit_price']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($eff !== 'converted' && $eff !== 'superseded' && empty($it['is_available'])): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-extrabold text-[10px]">
                                                    <?= esc($it['unavailable_reason']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($live['items']) > 3): ?>
                                    <p class="text-[11px] text-slate-400 pl-1">+ <?= count($live['items']) - 3 ?> item lainnya (lihat di dokumen PDF)</p>
                                <?php endif; ?>
                            </div>

                            <?php if ($eff === 'price_changed'): ?>
                                <?php $diff = (float)$live['grand_total_diff']; ?>
                                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-950 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-amber-600 text-[16px] shrink-0">info</span>
                                    <span>
                                        Total katalog terbaru: <strong><?= format_rupiah($live['current_grand_total']) ?></strong>
                                        (selisih <strong class="<?= $diff >= 0 ? 'text-rose-700' : 'text-emerald-700' ?>"><?= ($diff >= 0 ? '+' : '-') . format_rupiah(abs($diff)) ?></strong> dari penawaran awal).
                                        Klik <strong>Lihat &amp; Cek Selisih</strong> atau <strong>Cetak Ulang Revisi</strong>.
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Total & Actions -->
                        <div class="lg:w-64 shrink-0 lg:border-l lg:border-slate-100 lg:pl-5 space-y-2.5">
                            <div>
                                <span class="text-[10px] uppercase tracking-wider font-bold text-slate-400 block">Total di Penawaran (inc. PPN)</span>
                                <span class="text-lg font-black font-mono text-purple-950"><?= format_rupiah($q['grand_total']) ?></span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a href="<?= base_url('quotations/view/' . $q['id']) ?>" target="_blank"
                                   class="flex-1 px-3 py-2 rounded-xl border border-purple-300 bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold text-[11px] inline-flex items-center justify-center gap-1 transition">
                                    <span class="material-symbols-outlined text-[15px]">print</span>
                                    <span><?= $eff === 'price_changed' ? 'Cek Selisih & PDF' : 'Lihat / PDF' ?></span>
                                </a>

                                <?php if ($eff === 'converted' && !empty($q['converted_order'])): ?>
                                    <a href="<?= base_url('customer/orders/' . $q['converted_order']['id']) ?>"
                                       class="flex-1 px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] inline-flex items-center justify-center gap-1 transition">
                                        <span class="material-symbols-outlined text-[15px]">receipt_long</span>
                                        <span><?= esc($q['converted_order']['po_number']) ?></span>
                                    </a>
                                <?php elseif ($eff === 'active'): ?>
                                    <form action="<?= base_url('quotations/' . $q['id'] . '/to-po') ?>" method="POST" class="flex-1">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="w-full px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] inline-flex items-center justify-center gap-1 transition cursor-pointer">
                                            <span class="material-symbols-outlined text-[15px]">assignment_turned_in</span>
                                            <span>Terbitkan PO</span>
                                        </button>
                                    </form>
                                <?php elseif (in_array($eff, ['price_changed', 'expired'], true) && !$live['has_unavailable']): ?>
                                    <form action="<?= base_url('quotations/' . $q['id'] . '/revise') ?>" method="POST" class="flex-1">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="w-full px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] inline-flex items-center justify-center gap-1 transition cursor-pointer">
                                            <span class="material-symbols-outlined text-[15px]">refresh</span>
                                            <span>Revisi Harga</span>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($eff !== 'converted'): ?>
                                    <form action="<?= base_url('quotations/' . $q['id'] . '/delete') ?>" method="POST"
                                          onsubmit="return confirm('Hapus Surat Penawaran <?= esc($q['quotation_number']) ?> dari riwayat?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" title="Hapus Penawaran"
                                                class="px-2.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] inline-flex items-center justify-center transition cursor-pointer">
                                            <span class="material-symbols-outlined text-[16px]">delete</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
