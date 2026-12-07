<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>

<!-- 1. Compact Hero Banner (Ringkas agar Kategori & Produk Unggulan langsung tampil di layar pertama) -->
<section class="relative bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-900 text-white overflow-hidden py-4 md:py-5">
    <div class="absolute -top-16 -left-16 w-64 h-64 bg-purple-600/25 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-0 right-0 w-64 h-64 bg-pink-500/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 border border-white/20 text-pink-300 font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-pink-400"></span>
                        Marketplace B2B E-Procurement
                    </span>
                    <span class="text-purple-200/90 hidden sm:inline">• 100% Faktur Pajak PPN <?= esc(format_tax_rate()) ?></span>
                    <span class="text-blue-200/90 hidden sm:inline">• Kredit TOP hingga <?= get_max_top_days() ?> Hari</span>
                    <span class="text-emerald-300 font-semibold hidden md:inline">• Hemat Volume s/d <?= esc(get_system_setting('max_volume_discount', '18%')) ?></span>
                </div>

                <h1 class="text-lg sm:text-xl lg:text-2xl font-extrabold tracking-tight leading-snug">
                    Aku Ada, <span class="text-transparent bg-clip-text bg-gradient-to-r from-purple-300 via-blue-300 to-pink-400">Kebutuhan Operasional Perusahaan Anda</span> Pasti Tersedia.
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <a href="<?= base_url('products') ?>" class="btn-akuada-primary !px-4 !py-2 !text-xs shadow-md">
                    <span class="material-symbols-outlined text-[16px]">shopping_bag</span>
                    <span>Katalog B2B</span>
                </a>
                <a href="<?= base_url('cart') ?>" class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/25 backdrop-blur transition inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-pink-300">request_quote</span>
                    <span>Cetak Penawaran</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 2. Kategori Kebutuhan Operasional -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-2">
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center shadow-xs flex-shrink-0">
                    <span class="material-symbols-outlined text-[18px]">category</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate">
                            Kategori Kebutuhan Operasional
                        </h2>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full bg-purple-50 border border-purple-100 text-[10px] font-bold text-purple-700">
                            <?= count($categories) ?> Kategori
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 hidden sm:block">Pilih kategori pengadaan untuk menelusuri katalog B2B terkurasi.</p>
                </div>
            </div>
            <a href="<?= base_url('products') ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-100 text-[11px] font-bold text-purple-700 hover:text-purple-800 transition flex-shrink-0">
                <span>Lihat Semua</span>
                <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </a>
        </div>

        <?php
            $catPalettes = [
                ['bg' => 'from-purple-100 to-indigo-50',  'text' => 'text-purple-700',  'ring' => 'ring-purple-200/60',  'hover' => 'hover:border-purple-300/80'],
                ['bg' => 'from-blue-100 to-sky-50',       'text' => 'text-blue-700',    'ring' => 'ring-blue-200/60',    'hover' => 'hover:border-blue-300/80'],
                ['bg' => 'from-indigo-100 to-violet-50',  'text' => 'text-indigo-700',  'ring' => 'ring-indigo-200/60',  'hover' => 'hover:border-indigo-300/80'],
                ['bg' => 'from-emerald-100 to-teal-50',   'text' => 'text-emerald-700', 'ring' => 'ring-emerald-200/60', 'hover' => 'hover:border-emerald-300/80'],
                ['bg' => 'from-cyan-100 to-sky-50',       'text' => 'text-cyan-700',    'ring' => 'ring-cyan-200/60',    'hover' => 'hover:border-cyan-300/80'],
                ['bg' => 'from-amber-100 to-orange-50',   'text' => 'text-amber-700',   'ring' => 'ring-amber-200/60',   'hover' => 'hover:border-amber-300/80'],
                ['bg' => 'from-pink-100 to-rose-50',      'text' => 'text-pink-700',    'ring' => 'ring-pink-200/60',    'hover' => 'hover:border-pink-300/80'],
                ['bg' => 'from-violet-100 to-fuchsia-50', 'text' => 'text-violet-700',  'ring' => 'ring-violet-200/60',  'hover' => 'hover:border-violet-300/80'],
            ];
        ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach (array_values($categories) as $idx => $cat): ?>
                <?php
                    $pal = $catPalettes[$idx % count($catPalettes)];
                    $prodCount = (int)($cat['product_count'] ?? 0);
                ?>
                <a href="<?= base_url('products?cat=' . $cat['id']) ?>"
                   title="<?= esc($cat['name']) ?>"
                   class="group relative flex items-center gap-3 p-3 rounded-xl bg-slate-50/60 hover:bg-white border border-slate-200/75 <?= $pal['hover'] ?> hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $pal['bg'] ?> <?= $pal['text'] ?> ring-1 <?= $pal['ring'] ?> flex items-center justify-center group-hover:scale-105 transition-transform flex-shrink-0">
                        <span class="material-symbols-outlined text-[22px]"><?= esc($cat['icon'] ?: 'category') ?></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs font-bold text-slate-800 group-hover:text-purple-800 block leading-snug line-clamp-2">
                            <?= esc($cat['name']) ?>
                        </span>
                        <div class="mt-1 flex items-center gap-1.5">
                            <?php if ($prodCount > 0): ?>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/80 text-[10px] font-bold text-emerald-700 leading-none">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <?= $prodCount ?> Produk
                                </span>
                            <?php else: ?>
                                <span class="text-[10px] font-medium text-slate-400 leading-none">
                                    0 Produk
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[16px] text-slate-300 group-hover:text-purple-600 group-hover:translate-x-0.5 transition-all flex-shrink-0">
                        chevron_right
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. Kebutuhan Pengadaan Operasional Unggulan (Langsung Terlihat — Ukuran Kartu Compact Sama dengan /products) -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
    <div class="flex items-center justify-between mb-3.5">
        <div>
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Kebutuhan Pengadaan Operasional Unggulan</h2>
            <p class="text-[11px] text-slate-500">Harga grosir bertingkat, MOQ jelas, dan resmi e-Faktur PPN <?= esc(format_tax_rate()) ?>.</p>
        </div>
        <a href="<?= base_url('products') ?>" class="btn-akuada-outline !text-[11px] !px-3 !py-1.5">
            Lihat Semua Produk
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
        <?php foreach ($featuredProducts as $product): ?>
            <?php
                $ratingAvg   = (float)($product['rating_avg'] ?? 5.0);
                $ratingCount = (int)($product['rating_count'] ?? 0);
                $hasVariants = !empty($product['variant_count']) && !empty($product['min_variant_price']) && (float)$product['min_variant_price'] > 0;
                $displayPrice = $hasVariants ? (float)$product['min_variant_price'] : (float)$product['price_regular'];
                $hasPriceRange = $hasVariants && !empty($product['max_variant_price']) && (float)$product['max_variant_price'] > (float)$product['min_variant_price'];
            ?>
            <div class="akuada-card akuada-card-hover flex flex-col justify-between overflow-hidden group">
                <div>
                    <!-- Product Image & Badges -->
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

                    <!-- Compact Body -->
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

                        <!-- Star Rating -->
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

                        <!-- Price Section -->
                        <div class="pt-0.5">
                            <span class="text-[9px] text-slate-500 block leading-none"><?= $hasPriceRange ? 'Mulai dari:' : 'Harga Satuan B2B:' ?></span>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight mt-0.5">
                                <?= format_rupiah($displayPrice) ?>
                                <span class="text-[10px] text-slate-400 font-normal">/ <?= esc($product['uom']) ?></span>
                            </div>
                        </div>

                        <!-- Vendor info -->
                        <div class="text-[10px] text-slate-500 pt-1 border-t border-slate-100 flex items-center justify-between gap-1">
                            <span class="truncate font-medium text-slate-700"><?= esc(get_company_masked_name($product['vendor_company_id'] ?? 0, 'vendor')) ?></span>
                            <span class="text-pink-600 font-semibold flex-shrink-0">Grosir</span>
                        </div>
                    </div>
                </div>

                <!-- Footer Card Action -->
                <div class="px-2.5 pb-2.5 pt-0">
                    <a href="<?= base_url('product/' . $product['slug']) ?>" class="w-full btn-akuada-primary !text-[11px] !py-1.5 !px-2 !gap-1">
                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                        <span>Lihat Detail</span>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 4. Official Vendor & Principle Store (Compact) -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
    <div class="flex items-center justify-between mb-3.5">
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">Mitra Terverifikasi</span>
            <h2 class="text-base font-extrabold text-slate-900">Official Supplier Terverifikasi</h2>
        </div>
        <span class="text-[11px] text-slate-500 hidden sm:inline">Bersertifikasi NIB, NPWP aktif &amp; identitas terlindungi sistem AkuAda</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($officialVendors as $vendor): ?>
            <div class="akuada-card p-4 hover:border-blue-300 transition relative overflow-hidden group">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-600 to-blue-600 text-white flex items-center justify-center font-bold text-sm shadow-sm flex-shrink-0">
                        <?= esc(mask_vendor_initials($vendor['id'])) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1">
                            <h3 class="font-bold text-slate-900 text-xs truncate"><?= esc(get_company_masked_name($vendor['id'], 'vendor')) ?></h3>
                            <?php if ($vendor['is_verified']): ?>
                                <span class="material-symbols-outlined text-[15px] text-blue-600" title="Terverifikasi Resmi">verified</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[10px] text-slate-500">NIB &amp; NPWP Aktif • 📍 <?= esc($vendor['city'] ?? 'Jakarta') ?></p>
                    </div>
                    <a href="<?= base_url('products?vendor=' . $vendor['id']) ?>" class="text-[11px] font-bold text-purple-700 hover:text-purple-900 flex-shrink-0">
                        Katalog &rarr;
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 5. Instant Official Quotation Banner (Compact) -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 pb-8">
    <div class="bg-gradient-to-r from-purple-800 via-indigo-700 to-pink-600 rounded-2xl p-6 sm:p-7 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="relative z-10 max-w-2xl space-y-1.5">
            <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-bold uppercase tracking-wider backdrop-blur">
                Penawaran Harga Katalog Resmi &amp; Instan
            </span>
            <h2 class="text-lg sm:text-xl font-extrabold tracking-tight">
                Butuh Surat Penawaran Resmi untuk Approval Pengadaan?
            </h2>
            <p class="text-purple-100 text-xs leading-relaxed">
                Pilih barang dari katalog sesuai vendor dan jumlah pesanan Anda. Sistem otomatis menghitung <strong>harga grosir bertingkat &amp; PPN resmi</strong>, lalu unduh <strong>Surat Penawaran (Quotation) ber-KOP</strong> siap cetak tanpa menunggu negosiasi manual.
            </p>
        </div>
        <div class="relative z-10 flex-shrink-0">
            <a href="<?= base_url('cart') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-purple-900 font-bold text-xs shadow-lg hover:bg-purple-50 transition">
                <span class="material-symbols-outlined text-[18px] text-pink-600">request_quote</span>
                <span>Buka Keranjang &amp; Cetak Penawaran</span>
            </a>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
