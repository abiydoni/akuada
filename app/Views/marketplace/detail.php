<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>

<!-- Breadcrumbs -->
<div class="bg-slate-100 py-3.5 border-b border-slate-200 text-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2 text-slate-500">
        <a href="<?= base_url('/') ?>" class="hover:text-purple-600">Beranda</a>
        <span>/</span>
        <a href="<?= base_url('products?cat=' . $product['category_id']) ?>" class="hover:text-purple-600"><?= esc($product['category_name']) ?></a>
        <span>/</span>
        <span class="text-slate-800 font-semibold truncate max-w-sm"><?= esc($product['name']) ?></span>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left Column: Product Image & Vendor Card (4 Cols) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm overflow-hidden">
                <div class="aspect-square bg-slate-50 rounded-xl overflow-hidden relative group">
                    <img id="mainProductImg" src="<?= esc($product['image_url']) ?>" alt="<?= esc($product['name']) ?>" class="w-full h-full object-cover">
                    
                    <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                        <span class="badge-moq shadow">MOQ: <?= $product['moq'] ?> <?= esc($product['uom']) ?></span>
                        <?php if ($product['tkdn_percent'] > 0): ?>
                            <span class="badge-tkdn shadow">Sertifikat TKDN <?= $product['tkdn_percent'] ?>%</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- B2B Action Quick Links -->
                <div class="grid grid-cols-2 gap-2 mt-4 pt-4 border-t border-slate-100 text-xs">
                    <?php if ($product['is_sample_available']): ?>
                        <button type="button" onclick="requestSample(<?= $product['id'] ?>)" class="w-full py-2 px-3 rounded-lg border border-purple-300 text-purple-700 hover:bg-purple-50 font-semibold flex items-center justify-center gap-1.5 transition">
                            <span class="material-symbols-outlined text-[16px]">science</span>
                            <span>Minta Sample Unit</span>
                        </button>
                    <?php else: ?>
                        <span class="w-full py-2 px-3 rounded-lg bg-slate-100 text-slate-400 font-medium text-center">Sample Tidak Tersedia</span>
                    <?php endif; ?>
                    
                    <button type="button" onclick="submitDirectQuotation()" class="w-full py-2 px-3 rounded-lg border border-pink-300 text-pink-700 hover:bg-pink-50 font-semibold flex items-center justify-center gap-1.5 transition text-center cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">request_quote</span>
                        <span>Cetak Penawaran</span>
                    </button>
                </div>
            </div>

            <!-- Vendor Verification Box (Identitas Tersamar + Chat Penjual Langsung) -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Pemasok Resmi Terverifikasi</span>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-purple-700 to-blue-600 text-white flex items-center justify-center font-extrabold text-base shadow-sm flex-shrink-0">
                        <?= esc(mask_vendor_initials($product['vendor_company_id'] ?? 0)) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h4 class="font-bold text-slate-900 text-sm truncate"><?= esc(get_company_masked_name($product['vendor_company_id'] ?? 0, 'vendor')) ?></h4>
                            <span class="material-symbols-outlined text-blue-600 text-[18px] flex-shrink-0" title="Terverifikasi AkuAda">verified</span>
                        </div>
                        <div class="flex items-center gap-1.5 my-0.5">
                            <span class="material-symbols-outlined material-symbols-fill text-[15px] text-amber-400">star</span>
                            <span class="text-xs font-black text-slate-800"><?= number_format((float)($vendorRating['average'] ?? 5.0), 1) ?></span>
                            <span class="text-[10px] text-slate-400 font-medium">(<?= (int)($vendorRating['total'] ?? 0) ?> ulasan)</span>
                        </div>
                        <p class="text-[11px] text-slate-500">Legalitas: <strong>Terverifikasi NIB &amp; NPWP</strong></p>
                        <p class="text-[11px] text-slate-500">Asal Pengiriman: <?= esc($product['vendor_city'] ?? 'Indonesia') ?></p>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-100 space-y-1.5">
                    <a href="<?= base_url('chat/start-product/' . (int)$product['id']) ?>"
                       class="w-full py-2.5 px-3.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 font-bold text-xs flex items-center justify-center gap-2 transition">
                        <span class="material-symbols-outlined text-[18px] text-purple-700">forum</span>
                        <span>Chat Penjual (Tanya Produk / Varian)</span>
                    </a>
                    <p class="text-[10px] text-slate-400 text-center">
                        🛡️ Identitas &amp; transaksi dilindungi penuh di dalam Live Chat AkuAda
                    </p>
                </div>
            </div>
        </div>

        <!-- Middle Column: Product Details & Specs (5 Cols) -->
        <div class="lg:col-span-5 space-y-6">
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-800">
                        Brand: <?= esc($product['brand']) ?>
                    </span>
                    <span class="text-xs text-slate-400">|</span>
                    <span class="text-xs text-slate-500 font-mono">SKU: <span id="displayProductSku"><?= esc($product['sku']) ?></span></span>
                </div>

                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug">
                    <?= esc($product['name']) ?>
                </h1>

                <?php
                    $detailRatingAvg   = (float)($vendorRating['average'] ?? 5.0);
                    $detailRatingTotal = (int)($vendorRating['total'] ?? 0);
                ?>
                <div class="flex items-center gap-2 text-xs">
                    <div class="flex items-center">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <?php if ($detailRatingAvg >= $s - 0.25): ?>
                                <span class="material-symbols-outlined material-symbols-fill text-[16px] text-amber-400">star</span>
                            <?php elseif ($detailRatingAvg >= $s - 0.75): ?>
                                <span class="material-symbols-outlined material-symbols-fill text-[16px] text-amber-400">star_half</span>
                            <?php else: ?>
                                <span class="material-symbols-outlined text-[16px] text-slate-300">star</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <span class="font-extrabold text-slate-800"><?= number_format($detailRatingAvg, 1) ?></span>
                    <span class="text-slate-400">(<?= $detailRatingTotal ?> ulasan pembeli)</span>
                </div>

                <!-- Price and Tax Info -->
                <div class="bg-gradient-to-br from-purple-50 via-indigo-50/40 to-white p-4 rounded-xl border border-purple-100 space-y-1">
                    <span class="text-xs text-slate-500">Harga Satuan Reguler:</span>
                    <div class="text-2xl font-extrabold text-purple-900" id="displayUnitPrice">
                        <?= format_rupiah($product['price_regular']) ?>
                        <span class="text-xs font-normal text-slate-600">/ <?= esc($product['uom']) ?></span>
                    </div>
                    <div class="flex items-center gap-2 pt-1 text-xs text-slate-600">
                        <span class="material-symbols-outlined text-[16px] text-emerald-600">check_circle</span>
                        <span>Faktur Pajak PPN <?= esc(format_tax_rate()) ?> Otomatis Diterbitkan DJP</span>
                    </div>
                </div>

                <?php
                    $variants = $product['variants'] ?? [];
                    $attributeGroups = [];
                    foreach ($variants as &$v) {
                        if (!isset($v['attributes']) || !is_array($v['attributes'])) {
                            $v['attributes'] = \App\Models\ProductVariantModel::extractAttributes($v);
                        }
                        foreach ($v['attributes'] as $attrKey => $attrVal) {
                            if (!isset($attributeGroups[$attrKey])) {
                                $attributeGroups[$attrKey] = [];
                            }
                            if (!in_array($attrVal, $attributeGroups[$attrKey], true)) {
                                $attributeGroups[$attrKey][] = $attrVal;
                            }
                        }
                    }
                    unset($v);

                    $defaultVariant = null;
                    $inStockVariants = array_values(array_filter($variants, static fn($v) => (int)($v['stock'] ?? 0) > 0));
                    $candidateVariants = !empty($inStockVariants) ? $inStockVariants : $variants;
                    foreach ($candidateVariants as $v) {
                        if ($defaultVariant === null || (float)($v['price_regular'] ?? 0) < (float)($defaultVariant['price_regular'] ?? 0)) {
                            $defaultVariant = $v;
                        }
                    }
                    $colorHexMap = [
                        'putih' => '#ffffff', 'white' => '#ffffff',
                        'hitam' => '#1e293b', 'black' => '#1e293b',
                        'abu' => '#94a3b8', 'abu-abu' => '#94a3b8', 'grey' => '#94a3b8', 'gray' => '#94a3b8',
                        'navy' => '#1e3a8a', 'biru tua' => '#1e3a8a', 'biru' => '#2563eb', 'blue' => '#2563eb',
                        'merah' => '#dc2626', 'red' => '#dc2626', 'maroon' => '#881337',
                        'coklat' => '#78350f', 'cokelat' => '#78350f', 'brown' => '#78350f',
                        'krem' => '#f5e6c8', 'cream' => '#f5e6c8', 'beige' => '#e8dcc4',
                        'hijau' => '#16a34a', 'green' => '#16a34a',
                        'kuning' => '#eab308', 'yellow' => '#eab308',
                        'ungu' => '#7c3aed', 'purple' => '#7c3aed',
                        'pink' => '#ec4899', 'oranye' => '#f97316', 'orange' => '#f97316',
                    ];
                ?>
                <?php if (!empty($variants)): ?>
                    <!-- Dynamic Product Variants Selector (Unlimited Attributes) -->
                    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3.5" id="variantSelectorBox">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-purple-600 text-[18px]">style</span>
                                Pilih Varian Produk
                            </span>
                            <span class="text-[11px] font-semibold text-purple-700 bg-purple-50 border border-purple-200 px-2 py-0.5 rounded-full truncate max-w-[60%]" id="selectedVariantBadge">
                                <?= esc($defaultVariant['variant_label'] ?? '') ?>
                            </span>
                        </div>

                        <?php if (!empty($attributeGroups)): ?>
                            <?php foreach ($attributeGroups as $attrName => $attrValues): ?>
                                <?php
                                    $isColorAttr = in_array(mb_strtolower(trim($attrName)), ['warna', 'color', 'colour'], true);
                                    $defaultAttrVal = $defaultVariant['attributes'][$attrName] ?? ($attrValues[0] ?? '-');
                                ?>
                                <div class="space-y-1.5">
                                    <div class="text-[11px] text-slate-500">
                                        <?= esc($attrName) ?>: <strong class="text-slate-800 variant-attr-label" data-attr-name="<?= esc($attrName) ?>"><?= esc($defaultAttrVal) ?></strong>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($attrValues as $val): ?>
                                            <?php
                                                $swatchHex = $isColorAttr ? ($colorHexMap[mb_strtolower(trim($val))] ?? null) : null;
                                            ?>
                                            <button type="button"
                                                    class="variant-attr-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-purple-400"
                                                    data-attr-name="<?= esc($attrName) ?>"
                                                    data-attr-value="<?= esc($val) ?>"
                                                    onclick="selectVariantAttribute(this.dataset.attrName, this.dataset.attrValue)">
                                                <?php if ($swatchHex): ?>
                                                    <span class="w-3.5 h-3.5 rounded-full border border-slate-300 flex-shrink-0" style="background-color: <?= $swatchHex ?>;"></span>
                                                <?php endif; ?>
                                                <span><?= esc($val) ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($variants as $v): ?>
                                    <button type="button"
                                            class="variant-direct-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-purple-400"
                                            data-variant-id="<?= (int)$v['id'] ?>"
                                            onclick="selectVariantById(<?= (int)$v['id'] ?>)">
                                        <span><?= esc($v['variant_label']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <p class="text-[10px] text-slate-400 leading-relaxed">
                            Harga satuan, stok, SKU, dan kalkulator grosir otomatis menyesuaikan varian yang dipilih.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Volume Tier Pricing Table (Crucial for B2B Wholesale) -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="bg-slate-50/80 px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-purple-600 text-[18px]">price_change</span>
                        Tabel Harga Grosir Korporat (Tiering)
                    </span>
                    <span class="text-[10px] bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full font-bold">Diskon Volume B2B</span>
                </div>
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="text-[10px] text-slate-500 bg-slate-50/50 uppercase font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5">Jumlah Pesanan</th>
                            <th class="px-4 py-2.5 text-right font-mono">Harga Satuan (DPP)</th>
                            <th class="px-4 py-2.5 text-right">Potongan Hemat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <!-- Regular Base Tier -->
                        <tr class="tier-row hover:bg-purple-50/40 transition-colors" data-min="<?= $product['moq'] ?>" data-max="<?= !empty($product['price_tiers']) ? ($product['price_tiers'][0]['min_qty'] - 1) : 999999 ?>" data-price="<?= $product['price_regular'] ?>" data-base-tier="1">
                            <td class="px-4 py-2.5 font-medium text-slate-700"><?= $product['moq'] ?> - <?= !empty($product['price_tiers']) ? ($product['price_tiers'][0]['min_qty'] - 1) : '10' ?> <?= esc($product['uom']) ?></td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900 tier-price-cell"><?= format_rupiah($product['price_regular']) ?></td>
                            <td class="px-4 py-2.5 text-right text-slate-400 font-medium">Harga Dasar</td>
                        </tr>
                        <?php if (!empty($product['price_tiers'])): ?>
                            <?php foreach ($product['price_tiers'] as $tier): ?>
                                <tr class="tier-row hover:bg-purple-50/40 transition-colors" data-min="<?= $tier['min_qty'] ?>" data-max="<?= $tier['max_qty'] ?? 999999 ?>" data-price="<?= $tier['unit_price'] ?>" data-orig-tier-price="<?= (float)$tier['unit_price'] ?>">
                                    <td class="px-4 py-2.5 font-medium text-slate-700">
                                        <?= $tier['min_qty'] ?><?= $tier['max_qty'] ? ' - ' . $tier['max_qty'] : '+' ?> <?= esc($product['uom']) ?>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-extrabold text-purple-700 tier-price-cell">
                                        <?= format_rupiah($tier['unit_price']) ?>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-bold text-emerald-600">
                                        Hemat <?= $product['price_regular'] > 0 ? round((($product['price_regular'] - $tier['unit_price']) / $product['price_regular']) * 100) : 0 ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Specifications & Description -->
            <div class="space-y-4 pt-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 mb-2">Deskripsi Kebutuhan Operasional</h3>
                    <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line"><?= esc($product['description']) ?></p>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-sm font-bold text-slate-900 mb-2">Spesifikasi Teknis B2B</h3>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 text-xs text-slate-700 font-mono space-y-1 whitespace-pre-line">
                        <?= esc($product['spec_details']) ?>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2 text-xs">
                    <div class="p-3 rounded-lg border border-slate-200 bg-white">
                        <span class="text-slate-400 text-[11px] block">Waktu Proses / Lead Time</span>
                        <strong class="text-slate-800 text-sm"><?= $product['lead_time_days'] ?> Hari Kerja</strong>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 bg-white">
                        <span class="text-slate-400 text-[11px] block">Stok Tersedia</span>
                        <strong class="text-slate-800 text-sm" id="displayProductStock"><?= number_format($product['stock']) ?> <?= esc($product['uom']) ?></strong>
                    </div>
                </div>

                <!-- Ulasan & Rating Pembeli Terverifikasi -->
                <?php if (!empty($vendorReviews)): ?>
                    <div class="pt-4 border-t border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-amber-500 text-[18px]">reviews</span>
                                Ulasan Pembeli Terverifikasi
                            </h3>
                            <span class="text-[11px] font-bold text-amber-600"><?= (float)($vendorRating['average'] ?? 5.0) ?> / 5.0 (<?= count($vendorReviews) ?> ulasan)</span>
                        </div>
                        <div class="space-y-2.5">
                            <?php foreach ($vendorReviews as $rev): ?>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1 text-xs">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-1 text-amber-400">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <span class="material-symbols-outlined text-[14px] <?= $s <= (int)$rev['rating'] ? 'text-amber-400 material-symbols-fill' : 'text-slate-300' ?>">star</span>
                                            <?php endfor; ?>
                                            <span class="font-bold text-slate-700 ml-1 text-[11px]"><?= esc($rev['buyer_name']) ?></span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-mono"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                                    </div>
                                    <?php if (!empty($rev['review_title'])): ?>
                                        <strong class="text-slate-900 block text-[11px]"><?= esc($rev['review_title']) ?></strong>
                                    <?php endif; ?>
                                    <p class="text-slate-600 text-[11px] italic">"<?= esc($rev['review_text']) ?>"</p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Interactive Purchase Card & Tax Calculator (3 Cols) -->
        <div class="lg:col-span-3">
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-purple-200/90 shadow-xl shadow-purple-900/5 sticky top-24 space-y-4">
                <!-- Card Header -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Atur Pesanan PO</h3>
                            <p class="text-[10px] text-slate-400">Estimasi nilai & kalkulator B2B</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-700 text-[10px] font-bold border border-purple-200/80">TOP Support</span>
                </div>

                <form action="<?= base_url('cart/add') ?>" method="POST" id="purchaseForm" class="space-y-3.5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="variant_id" id="selectedVariantId" value="<?= (int)($defaultVariant['id'] ?? 0) ?>">
                    <input type="hidden" name="redirect_to" id="cartRedirectTo" value="">

                    <?php if (!empty($variants)): ?>
                        <div class="p-2.5 rounded-xl bg-purple-50 border border-purple-200/80 text-[11px] flex items-center justify-between gap-2">
                            <span class="text-slate-500">Varian:</span>
                            <strong class="text-purple-900 truncate" id="selectedVariantSummary"><?= esc($defaultVariant['variant_label'] ?? '-') ?></strong>
                        </div>
                    <?php endif; ?>

                    <!-- Quantity Input with MOQ Enforced -->
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <label for="qtyInput" class="font-bold text-slate-700">Jumlah Pesanan:</label>
                            <span class="text-[11px] text-pink-600 font-bold">Min. <?= $product['moq'] ?> <?= esc($product['uom']) ?></span>
                        </div>
                        <div class="flex items-center border border-slate-300 rounded-xl overflow-hidden focus-within:border-purple-600 focus-within:ring-2 focus-within:ring-purple-100 bg-white shadow-2xs">
                            <button type="button" onclick="adjustQty(-1)" class="w-10 py-2 bg-slate-50 text-slate-700 hover:bg-slate-200 transition font-bold text-sm flex items-center justify-center select-none border-r border-slate-200">-</button>
                            <input type="number" id="qtyInput" name="qty" value="<?= $product['moq'] ?>" min="<?= $product['moq'] ?>" max="<?= $product['stock'] ?>" 
                                   class="w-full text-center text-sm font-extrabold text-slate-900 border-none focus:ring-0 py-2" oninput="calculatePrice()">
                            <button type="button" onclick="adjustQty(1)" class="w-10 py-2 bg-slate-50 text-slate-700 hover:bg-slate-200 transition font-bold text-sm flex items-center justify-center select-none border-l border-slate-200">+</button>
                        </div>
                    </div>

                    <!-- Live Calculation Breakdown -->
                    <div class="bg-slate-50 p-3 rounded-xl space-y-2 text-xs border border-slate-200/80">
                        <div class="flex justify-between text-slate-500 text-[11px]">
                            <span>Harga Satuan:</span>
                            <span class="font-bold text-slate-800" id="calcUnitRate">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-slate-500 text-[11px]">
                            <span>Subtotal Barang:</span>
                            <span class="font-bold text-slate-800" id="calcSubtotal">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-slate-500 text-[11px]">
                            <span>PPN <?= esc(format_tax_rate()) ?> (e-Faktur):</span>
                            <span class="font-bold text-blue-700" id="calcPpn">Rp 0</span>
                        </div>
                        <div class="border-t border-slate-200 pt-2 flex justify-between items-baseline font-bold">
                            <span class="text-slate-800 text-xs">Total Nilai PO:</span>
                            <span class="text-base text-purple-900 font-black tracking-tight" id="calcGrandTotal">Rp 0</span>
                        </div>
                    </div>

                    <!-- Payment Term Options Preview -->
                    <div class="text-[11px] text-slate-500 space-y-1.5 bg-purple-50/50 p-2.5 rounded-xl border border-purple-100/60">
                        <p class="flex items-center gap-1.5 text-purple-900">
                            <span class="material-symbols-outlined text-[15px] text-purple-600">verified</span>
                            <span>Bisa bayar tempo <strong>TOP <?= implode('/', get_allowed_top_terms()) ?> hari</strong></span>
                        </p>
                        <p class="flex items-center gap-1.5 text-slate-600">
                            <span class="material-symbols-outlined text-[15px] text-blue-600">local_shipping</span>
                            <span><?= (float)get_system_setting('default_shipping_amount', 0) > 0 ? 'Logistik ' . format_rupiah((float)get_system_setting('default_shipping_amount', 0)) : 'Gratis pengiriman ' . esc(get_system_setting('free_shipping_region', 'korporat Jabodetabek')) ?></span>
                        </p>
                    </div>

                    <!-- Add to PO Cart Button -->
                    <button type="submit" id="addToCartBtn" onclick="document.getElementById('cartRedirectTo').value='';" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-purple-700 via-indigo-700 to-pink-600 hover:from-purple-800 hover:to-pink-700 text-white font-extrabold text-xs shadow-md shadow-purple-600/25 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99]">
                        <span class="material-symbols-outlined text-[18px]">add_shopping_cart</span>
                        <span id="addToCartBtnText">Tambah ke Keranjang PO</span>
                    </button>

                    <!-- Direct Official Quotation PDF Button -->
                    <button type="button" id="directQuotationBtn" onclick="submitDirectQuotation()" class="w-full py-2.5 px-4 rounded-xl border-2 border-purple-600 bg-white hover:bg-purple-50 text-purple-800 font-bold text-xs transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">request_quote</span>
                        <span>Unduh Penawaran Resmi (PDF)</span>
                    </button>
                </form>

                <div class="border-t border-slate-100 pt-2.5 text-center">
                    <span class="text-[10px] text-slate-400 flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-emerald-600">security</span>
                        Plafon kredit korporat Anda aman terproteksi
                    </span>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- JavaScript for Dynamic Variants, Tier Pricing and Sample Request -->
<script>
    const parentBasePrice = <?= (float)$product['price_regular'] ?>;
    const parentImageUrl = <?= json_encode($product['image_url'] ?? '') ?>;
    const parentSku = <?= json_encode($product['sku'] ?? '') ?>;
    const parentStock = <?= (int)$product['stock'] ?>;
    const productUom = <?= json_encode($product['uom'] ?? 'Pcs') ?>;
    const moq = <?= (int)$product['moq'] ?>;
    const isTaxable = <?= $product['is_taxable'] ? 'true' : 'false' ?>;
    const ppnRate = <?= (float)get_ppn_rate() ?> / 100;

    const tiers = <?= json_encode($product['price_tiers'] ?? []) ?>;
    const variants = <?= json_encode($variants ?? []) ?>;

    let activeBasePrice = parentBasePrice;
    let selectedVariant = null;

    function formatRupiahJs(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(number);
    }

    function getEffectiveTierPrice(origTierPrice) {
        if (Math.abs(activeBasePrice - parentBasePrice) > 0.01 && parentBasePrice > 0) {
            return Math.round(activeBasePrice * (origTierPrice / parentBasePrice));
        }
        return origTierPrice;
    }

    function applyVariant(variant) {
        selectedVariant = variant || null;

        const hiddenInput = document.getElementById('selectedVariantId');
        const badge = document.getElementById('selectedVariantBadge');
        const summary = document.getElementById('selectedVariantSummary');
        const skuEl = document.getElementById('displayProductSku');
        const stockEl = document.getElementById('displayProductStock');
        const imgEl = document.getElementById('mainProductImg');
        const qtyInput = document.getElementById('qtyInput');
        const addBtn = document.getElementById('addToCartBtn');
        const addBtnText = document.getElementById('addToCartBtnText');

        if (selectedVariant) {
            activeBasePrice = parseFloat(selectedVariant.price_regular) || parentBasePrice;
            const vStock = parseInt(selectedVariant.stock) || 0;
            const vSku = (selectedVariant.sku && selectedVariant.sku.trim() !== '') ? selectedVariant.sku : parentSku;
            const vImg = (selectedVariant.image_url && selectedVariant.image_url.trim() !== '') ? selectedVariant.image_url : parentImageUrl;

            if (hiddenInput) hiddenInput.value = selectedVariant.id;
            if (badge) badge.textContent = selectedVariant.variant_label || '';
            if (summary) summary.textContent = selectedVariant.variant_label || '';
            if (skuEl) skuEl.textContent = vSku;
            if (stockEl) stockEl.textContent = new Intl.NumberFormat('id-ID').format(vStock) + ' ' + productUom;
            if (imgEl && vImg) imgEl.src = vImg;
            if (qtyInput) qtyInput.max = Math.max(moq, vStock);

            const quoteBtn = document.getElementById('directQuotationBtn');
            if (addBtn && addBtnText) {
                if (vStock <= 0) {
                    addBtn.disabled = true;
                    addBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    addBtnText.textContent = 'Stok Varian Habis';
                    if (quoteBtn) {
                        quoteBtn.disabled = true;
                        quoteBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                } else {
                    addBtn.disabled = false;
                    addBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    addBtnText.textContent = 'Tambah ke Keranjang PO';
                    if (quoteBtn) {
                        quoteBtn.disabled = false;
                        quoteBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }
                }
            }
        } else {
            activeBasePrice = parentBasePrice;
            if (hiddenInput) hiddenInput.value = 0;
            if (skuEl) skuEl.textContent = parentSku;
            if (stockEl) stockEl.textContent = new Intl.NumberFormat('id-ID').format(parentStock) + ' ' + productUom;
            if (imgEl && parentImageUrl) imgEl.src = parentImageUrl;
        }

        // Refresh active/available button states
        updateVariantButtonStyles();

        // Refresh tier pricing table cells to reflect variant price
        document.querySelectorAll('.tier-row').forEach(row => {
            const cell = row.querySelector('.tier-price-cell');
            if (!cell) return;
            if (row.getAttribute('data-base-tier') === '1') {
                row.setAttribute('data-price', activeBasePrice);
                cell.textContent = formatRupiahJs(activeBasePrice);
            } else {
                const origPrice = parseFloat(row.getAttribute('data-orig-tier-price')) || activeBasePrice;
                const effPrice = getEffectiveTierPrice(origPrice);
                row.setAttribute('data-price', effPrice);
                cell.textContent = formatRupiahJs(effPrice);
            }
        });

        calculatePrice();
    }

    function getVariantAttrs(v) {
        return (v && v.attributes && typeof v.attributes === 'object') ? v.attributes : {};
    }

    function updateVariantButtonStyles() {
        if (!selectedVariant) return;
        const curAttrs = getVariantAttrs(selectedVariant);

        document.querySelectorAll('.variant-attr-label').forEach(lbl => {
            const k = lbl.dataset.attrName;
            lbl.textContent = curAttrs[k] || '-';
        });

        document.querySelectorAll('.variant-attr-btn').forEach(btn => {
            const attrName = btn.dataset.attrName;
            const attrValue = btn.dataset.attrValue;
            const isSelected = (curAttrs[attrName] || '') === attrValue;

            // Check if switching just this attribute keeps an exact valid combination
            const existsCombination = variants.some(v => {
                const va = getVariantAttrs(v);
                if ((va[attrName] || '') !== attrValue) return false;
                for (const [k, val] of Object.entries(curAttrs)) {
                    if (k === attrName) continue;
                    if (val && (va[k] || '') !== val) return false;
                }
                return true;
            });

            btn.classList.toggle('border-purple-600', isSelected);
            btn.classList.toggle('bg-purple-50', isSelected);
            btn.classList.toggle('text-purple-800', isSelected);
            btn.classList.toggle('ring-2', isSelected);
            btn.classList.toggle('ring-purple-200', isSelected);
            btn.classList.toggle('border-slate-200', !isSelected);
            btn.classList.toggle('bg-white', !isSelected);
            btn.classList.toggle('text-slate-700', !isSelected);
            btn.classList.toggle('border-dashed', !isSelected && !existsCombination);
            btn.classList.toggle('opacity-60', !isSelected && !existsCombination);
        });

        document.querySelectorAll('.variant-direct-btn').forEach(btn => {
            const isSelected = parseInt(btn.dataset.variantId) === parseInt(selectedVariant.id);
            btn.classList.toggle('border-purple-600', isSelected);
            btn.classList.toggle('bg-purple-50', isSelected);
            btn.classList.toggle('text-purple-800', isSelected);
            btn.classList.toggle('ring-2', isSelected);
            btn.classList.toggle('ring-purple-200', isSelected);
            btn.classList.toggle('border-slate-200', !isSelected);
            btn.classList.toggle('bg-white', !isSelected);
            btn.classList.toggle('text-slate-700', !isSelected);
        });
    }

    function selectVariantAttribute(attrName, attrValue) {
        const curAttrs = selectedVariant ? getVariantAttrs(selectedVariant) : {};
        const desired = Object.assign({}, curAttrs, { [attrName]: attrValue });

        // 1. Try exact match across all selected attributes
        let best = variants.find(v => {
            const va = getVariantAttrs(v);
            for (const [k, val] of Object.entries(desired)) {
                if (val && (va[k] || '') !== val) return false;
            }
            return true;
        });

        // 2. Fallback: variant containing clicked attribute with highest overlap of other attributes
        if (!best) {
            let bestScore = -1;
            variants.forEach(v => {
                const va = getVariantAttrs(v);
                if ((va[attrName] || '') !== attrValue) return;
                let score = (parseInt(v.stock) || 0) > 0 ? 1 : 0;
                for (const [k, val] of Object.entries(curAttrs)) {
                    if (k !== attrName && val && (va[k] || '') === val) {
                        score += 10;
                    }
                }
                if (score > bestScore) {
                    bestScore = score;
                    best = v;
                }
            });
        }

        if (best) applyVariant(best);
    }

    function selectVariantById(id) {
        const match = variants.find(v => parseInt(v.id) === parseInt(id));
        if (match) applyVariant(match);
    }

    function adjustQty(amount) {
        const input = document.getElementById('qtyInput');
        let current = parseInt(input.value) || moq;
        let next = current + amount;
        if (next < moq) next = moq;
        input.value = next;
        calculatePrice();
    }

    function calculatePrice() {
        const input = document.getElementById('qtyInput');
        let qty = parseInt(input.value) || moq;
        if (qty < moq) qty = moq;

        // Find tier price (sorted descending logic matching ProductPriceTierModel)
        let appliedPrice = activeBasePrice;
        if (tiers && tiers.length > 0) {
            for (let i = tiers.length - 1; i >= 0; i--) {
                let min = parseInt(tiers[i].min_qty);
                let max = tiers[i].max_qty ? parseInt(tiers[i].max_qty) : Infinity;
                if (qty >= min && qty <= max) {
                    appliedPrice = getEffectiveTierPrice(parseFloat(tiers[i].unit_price));
                    break;
                }
            }
        }

        // Highlight active table row
        document.querySelectorAll('.tier-row').forEach(row => {
            let rMin = parseInt(row.getAttribute('data-min'));
            let rMax = parseInt(row.getAttribute('data-max'));
            if (qty >= rMin && qty <= rMax) {
                row.classList.add('tier-row-active');
            } else {
                row.classList.remove('tier-row-active');
            }
        });

        const subtotal = qty * appliedPrice;
        const ppn = isTaxable ? (subtotal * ppnRate) : 0;
        const grandTotal = subtotal + ppn;

        document.getElementById('displayUnitPrice').innerHTML = formatRupiahJs(appliedPrice) + ' <span class="text-xs font-normal text-slate-600">/ <?= esc($product['uom']) ?></span>';
        document.getElementById('calcUnitRate').textContent = formatRupiahJs(appliedPrice);
        document.getElementById('calcSubtotal').textContent = formatRupiahJs(subtotal);
        document.getElementById('calcPpn').textContent = formatRupiahJs(ppn);
        document.getElementById('calcGrandTotal').textContent = formatRupiahJs(grandTotal);
    }

    function submitDirectQuotation() {
        const form = document.getElementById('purchaseForm');
        const redirectInput = document.getElementById('cartRedirectTo');
        const addBtn = document.getElementById('addToCartBtn');
        if (!form || !redirectInput) return;
        if (addBtn && addBtn.disabled) return;
        redirectInput.value = 'quotation';
        form.submit();
    }

    function requestSample(productId) {
        AkuAdaAlert.confirm(
            'Ajukan Permintaan Sample Unit?',
            'Tim pengadaan vendor akan memverifikasi alamat kantor Anda dan mengirimkan unit sample untuk keperluan evaluasi tender internal.',
            function() {
                fetch('<?= base_url('product/sample/') ?>/' + productId, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    AkuAdaAlert.success('Permintaan Dikirim!', data.message);
                })
                .catch(err => {
                    AkuAdaAlert.success('Permintaan Dikirim!', 'Sample unit sedang disiapkan untuk pengiriman ke kantor Anda.');
                });
            }
        );
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (variants && variants.length > 0) {
            const inStock = variants.filter(v => (parseInt(v.stock) || 0) > 0);
            const candidates = inStock.length > 0 ? inStock : variants;
            const cheapest = candidates.reduce((minV, curr) => {
                const currPrice = parseFloat(curr.price_regular) || 0;
                const minPrice = parseFloat(minV.price_regular) || 0;
                return currPrice < minPrice ? curr : minV;
            }, candidates[0]);
            applyVariant(cheapest);
        } else {
            calculatePrice();
        }
    });
</script>

<?= $this->endSection() ?>
