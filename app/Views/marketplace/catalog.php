<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>

<div class="bg-slate-100 py-6 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-2">
            <a href="<?= base_url('/') ?>" class="hover:text-purple-600">Beranda</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">Katalog Pengadaan B2B</span>
            <?php if ($activeCategory): ?>
                <span>/</span>
                <span class="text-purple-700 font-semibold"><?= esc($activeCategory['name']) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="text-2xl font-extrabold text-slate-900">
            <?= $activeCategory ? esc($activeCategory['name']) : 'Semua Kebutuhan Operasional Perusahaan' ?>
        </h1>
        <p class="text-xs text-slate-500 mt-1">
            Menampilkan <?= count($products) ?> produk pengadaan resmi dengan harga grosir bertingkat dan PPN <?= esc(format_tax_rate()) ?>.
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col lg:flex-row gap-8">
        
        <!-- Filter Sidebar -->
        <aside class="w-full lg:w-64 flex-shrink-0">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-6 sticky top-24">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Kategori B2B</h3>
                    <ul class="space-y-1 text-xs">
                        <li>
                            <a href="<?= base_url('products') ?>" class="flex items-center justify-between p-2 rounded-lg <?= empty($catId) ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' ?>">
                                <span>Semua Kategori</span>
                                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="<?= base_url('products?cat=' . $cat['id']) ?>" class="flex items-center justify-between p-2 rounded-lg <?= ($catId == $cat['id']) ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' ?>">
                                    <span class="truncate"><?= esc($cat['name']) ?></span>
                                    <span class="text-[10px] text-slate-400"><?= $cat['product_count'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="border-t border-slate-100 pt-4 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Ketentuan Pembayaran</h3>
                    <div class="space-y-2 text-xs text-slate-600">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" checked class="rounded text-purple-600 focus:ring-purple-500">
                            <span>Mendukung TOP (Kredit Tempo)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" checked class="rounded text-purple-600 focus:ring-purple-500">
                            <span>Ber-Faktur Pajak PPN <?= esc(format_tax_rate()) ?></span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" class="rounded text-purple-600 focus:ring-purple-500">
                            <span>Memiliki Sertifikat TKDN</span>
                        </label>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <div class="p-3 rounded-xl bg-purple-50 border border-purple-200 text-xs space-y-2">
                        <strong class="font-bold text-purple-900 block">Butuh Penawaran Resmi?</strong>
                        <p class="text-purple-700 text-[11px] leading-relaxed">Pilih item dari vendor sesuai kebutuhan lalu unduh Surat Penawaran Harga (Quotation) ber-KOP langsung dari keranjang.</p>
                        <a href="<?= base_url('cart') ?>" class="block text-center py-1.5 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-lg transition text-[11px]">
                            Cetak Penawaran di Keranjang
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Product Grid -->
        <main class="flex-1 min-w-0">
            <?php if (empty($products)): ?>
                <div class="bg-white rounded-2xl p-12 text-center border border-slate-200">
                    <span class="material-symbols-outlined text-5xl text-slate-300">search_off</span>
                    <h3 class="text-base font-bold text-slate-800 mt-3">Tidak Ada Barang yang Cocok</h3>
                    <p class="text-xs text-slate-500 mt-1">Coba gunakan kata kunci pencarian lain atau pilih kategori yang berbeda.</p>
                    <a href="<?= base_url('products') ?>" class="mt-4 inline-block btn-akuada-primary text-xs px-4 py-2">
                        Reset Pencarian
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    <?php foreach ($products as $product): ?>
                        <?php
                            $ratingAvg   = (float)($product['rating_avg'] ?? 5.0);
                            $ratingCount = (int)($product['rating_count'] ?? 0);
                            $hasVariants = !empty($product['variant_count']) && !empty($product['min_variant_price']) && (float)$product['min_variant_price'] > 0;
                            $displayPrice = $hasVariants ? (float)$product['min_variant_price'] : (float)$product['price_regular'];
                            $hasPriceRange = $hasVariants && !empty($product['max_variant_price']) && (float)$product['max_variant_price'] > (float)$product['min_variant_price'];
                        ?>
                        <div class="akuada-card akuada-card-hover flex flex-col justify-between overflow-hidden group">
                            <div>
                                <a href="<?= base_url('product/' . $product['slug']) ?>" class="block relative bg-slate-100 h-32 overflow-hidden">
                                    <img src="<?= esc($product['image_url']) ?>" alt="<?= esc($product['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    
                                    <div class="absolute top-1.5 left-1.5 flex flex-col gap-1">
                                        <span class="badge-moq !text-[9px] !px-1.5 !py-0.5 shadow-sm">
                                            MOQ: <?= $product['moq'] ?> <?= esc($product['uom']) ?>
                                        </span>
                                        <?php if ($product['tkdn_percent'] > 0): ?>
                                            <span class="badge-tkdn !text-[9px] !px-1.5 !py-0.5 shadow-sm">
                                                TKDN <?= $product['tkdn_percent'] ?>%
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="absolute bottom-1.5 right-1.5 flex items-center gap-1">
                                        <?php if (!empty($product['variant_count'])): ?>
                                            <span class="bg-purple-700/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded shadow-sm">
                                                <?= (int)$product['variant_count'] ?> Varian
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge-ppn !text-[9px] !px-1.5 !py-0.5 shadow-sm">
                                            PPN <?= esc(format_tax_rate()) ?>
                                        </span>
                                    </div>
                                </a>

                                <div class="p-2.5 space-y-1">
                                    <div class="flex items-center justify-between gap-1 text-[10px] text-slate-400">
                                        <span class="font-semibold text-purple-700 truncate"><?= esc($product['brand'] ?? 'Official') ?></span>
                                        <span class="truncate flex-shrink-0 font-mono text-[9px]"><?= esc($product['sku']) ?></span>
                                    </div>

                                    <h3 class="font-bold text-slate-900 text-xs line-clamp-2 group-hover:text-purple-700 transition leading-snug min-h-[2rem]">
                                        <a href="<?= base_url('product/' . $product['slug']) ?>">
                                            <?= esc($product['name']) ?>
                                        </a>
                                    </h3>

                                    <div class="flex items-center gap-1" title="Penilaian <?= number_format($ratingAvg, 1) ?> dari 5">
                                        <div class="flex items-center">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <?php if ($ratingAvg >= $s - 0.25): ?>
                                                    <span class="material-symbols-outlined material-symbols-fill text-[12px] text-amber-400">star</span>
                                                <?php elseif ($ratingAvg >= $s - 0.75): ?>
                                                    <span class="material-symbols-outlined material-symbols-fill text-[12px] text-amber-400">star_half</span>
                                                <?php else: ?>
                                                    <span class="material-symbols-outlined text-[12px] text-slate-300">star</span>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-700"><?= number_format($ratingAvg, 1) ?></span>
                                        <span class="text-[10px] text-slate-400">(<?= $ratingCount ?>)</span>
                                    </div>

                                    <div class="pt-0.5">
                                        <span class="text-[9px] text-slate-500 block leading-none"><?= $hasPriceRange ? 'Mulai dari:' : 'Harga Satuan B2B:' ?></span>
                                        <div class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight mt-0.5">
                                            <?= format_rupiah($displayPrice) ?>
                                            <span class="text-[10px] text-slate-400 font-normal">/ <?= esc($product['uom']) ?></span>
                                        </div>
                                    </div>

                                    <div class="text-[10px] text-slate-500 pt-1 border-t border-slate-100 flex items-center justify-between gap-1">
                                        <span class="truncate font-medium text-slate-700"><?= esc(get_company_masked_name($product['vendor_company_id'] ?? 0, 'vendor')) ?></span>
                                        <span class="text-pink-600 font-semibold flex-shrink-0">Grosir</span>
                                    </div>
                                </div>
                            </div>

                            <div class="px-2.5 pb-2.5 pt-0">
                                <a href="<?= base_url('product/' . $product['slug']) ?>" class="w-full btn-akuada-primary !text-[11px] !py-1.5 !px-2 !gap-1">
                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                    <span>Lihat Detail</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>

    </div>
</div>

<?= $this->endSection() ?>
