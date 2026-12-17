<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>

<div class="bg-slate-100 py-6 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-extrabold text-slate-900 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600 text-3xl">shopping_cart</span>
            Keranjang Pengadaan Purchase Order (PO)
        </h1>
        <p class="text-xs text-slate-500 mt-1">
            Periksa kuantitas kebutuhan operasional, diskon tiering volume, dan kalkulasi PPN <?= esc(format_tax_rate()) ?> sebelum menerbitkan PO. Barang dari vendor berbeda dikelompokkan terpisah sesuai pengiriman masing-masing.
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if (empty($cart)): ?>
        <div class="bg-white rounded-2xl p-16 text-center border border-slate-200 shadow-sm max-w-xl mx-auto space-y-4">
            <div class="w-20 h-20 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-4xl">remove_shopping_cart</span>
            </div>
            <h2 class="text-lg font-bold text-slate-800">Keranjang Pengadaan Masih Kosong</h2>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda belum menambahkan kebutuhan operasional kantor ke keranjang PO. Jelajahi katalog B2B kami untuk menemukan kebutuhan perusahaan Anda.
            </p>
            <a href="<?= base_url('products') ?>" class="btn-akuada-primary text-xs px-6 py-2.5">
                Mulai Belanja Kebutuhan Kantor &rarr;
            </a>
        </div>
    <?php else: ?>
        <?php
            $vendorGroups = $groupedCart ?? [];
            $hasMultipleVendors = count($vendorGroups) > 1;
            $firstVendorId = !empty($vendorGroups) ? (int)array_key_first($vendorGroups) : 0;
        ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Items Grouped by Vendor (8 Cols) -->
            <div class="lg:col-span-8 space-y-5">
                <?php if ($hasMultipleVendors): ?>
                    <div class="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 text-xs text-purple-900 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-purple-600 text-[20px] mt-0.5 flex-shrink-0">local_shipping</span>
                        <div class="leading-relaxed">
                            <strong class="font-bold block">Keranjang Anda berisi barang dari <?= count($vendorGroups) ?> vendor berbeda</strong>
                            <span class="text-[11px] text-purple-800">Karena alamat gudang, pengiriman, dan surat jalan (BAST) berbeda tiap vendor, checkout PO dilakukan terpisah per vendor. Anda dapat mencentang item dari 1 vendor atau langsung klik tombol <strong>Checkout Vendor Ini</strong>.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Top Bar -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <?php if (!$hasMultipleVendors): ?>
                            <input type="checkbox" id="selectAllCart" checked onchange="toggleSelectAllCart(this)"
                                   class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300 cursor-pointer">
                            <label for="selectAllCart" class="text-xs font-bold text-slate-700 cursor-pointer select-none">
                                Pilih Semua Barang (<span id="selectedCountDisplay"><?= count($cart) ?></span>/<?= count($cart) ?>)
                            </label>
                        <?php else: ?>
                            <span class="material-symbols-outlined text-purple-600 text-[18px]">inventory_2</span>
                            <span class="text-xs font-bold text-slate-700">
                                Terpilih: <span id="selectedCountDisplay">0</span>/<?= count($cart) ?> item (<span id="selectedVendorCountDisplay">1</span> vendor)
                            </span>
                        <?php endif; ?>
                    </div>
                    <span class="text-[11px] text-pink-600 font-semibold">*Harga otomatis menyesuaikan tier volume</span>
                </div>

                <?php foreach ($vendorGroups as $vid => $vGroup): ?>
                    <?php
                        $isDefaultCheckedVendor = (!$hasMultipleVendors || (int)$vid === $firstVendorId);
                    ?>
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden vendor-cart-group" data-vendor-id="<?= (int)$vid ?>" data-vendor-name="<?= esc($vGroup['vendor_name']) ?>">
                        <!-- Vendor Header -->
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <input type="checkbox"
                                       class="vendor-select-checkbox w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300 cursor-pointer"
                                       data-vendor-id="<?= (int)$vid ?>"
                                       <?= $isDefaultCheckedVendor ? 'checked' : '' ?>
                                       onchange="toggleVendorItems(<?= (int)$vid ?>, this.checked)">
                                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-purple-600 to-blue-600 text-white flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-[16px]">storefront</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1">
                                        <span class="text-xs font-extrabold text-slate-900 truncate"><?= esc($vGroup['vendor_name']) ?></span>
                                        <?php if (!empty($vGroup['is_verified'])): ?>
                                            <span class="material-symbols-outlined text-[15px] text-blue-600 flex-shrink-0" title="Vendor Terverifikasi">verified</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[10px] text-slate-500 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px] text-slate-400">location_on</span>
                                        Pengiriman dari <?= esc($vGroup['vendor_city']) ?> &bull; <?= count($vGroup['items']) ?> item
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-shrink-0">
                                <button type="button"
                                        onclick="quotationSingleVendor(<?= (int)$vid ?>)"
                                        class="px-3 py-1.5 rounded-lg border border-purple-300 bg-white hover:bg-purple-50 text-purple-800 font-bold text-[11px] inline-flex items-center gap-1 shadow-2xs transition cursor-pointer">
                                    <span class="material-symbols-outlined text-[14px]">request_quote</span>
                                    <span>Cetak Penawaran</span>
                                </button>
                                <?php if ($hasMultipleVendors): ?>
                                    <button type="button"
                                            onclick="checkoutSingleVendor(<?= (int)$vid ?>)"
                                            class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px] inline-flex items-center gap-1 shadow-xs transition cursor-pointer">
                                        <span>Checkout Vendor Ini</span>
                                        <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Vendor Items -->
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($vGroup['items'] as $cartKey => $item): ?>
                                <?php $rowPpn = round((float)$item['subtotal'] * (get_ppn_rate() / 100), 2); ?>
                                <div class="p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 cart-row"
                                     data-subtotal="<?= (float)$item['subtotal'] ?>"
                                     data-ppn="<?= $rowPpn ?>"
                                     data-vendor-id="<?= (int)$vid ?>"
                                     data-vendor-name="<?= esc($vGroup['vendor_name']) ?>"
                                     data-product-id="<?= esc($cartKey) ?>">
                                    <!-- Checkbox & Product Info -->
                                    <div class="flex items-start gap-3.5 flex-1">
                                        <input type="checkbox"
                                               name="selected_items[]"
                                               value="<?= esc($cartKey) ?>"
                                               data-vendor-id="<?= (int)$vid ?>"
                                               <?= $isDefaultCheckedVendor ? 'checked' : '' ?>
                                               class="cart-item-checkbox mt-2 w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300 cursor-pointer"
                                               onchange="updateCartSelection()">
                                        <img src="<?= esc($item['image_url']) ?>" alt="<?= esc($item['name']) ?>" class="w-20 h-20 object-cover rounded-xl border border-slate-200 flex-shrink-0">
                                        <div class="space-y-1">
                                            <span class="text-[10px] font-mono text-purple-700 font-bold">SKU: <?= esc($item['sku']) ?></span>
                                            <h3 class="text-sm font-bold text-slate-900 leading-snug">
                                                <?= esc($item['name']) ?>
                                            </h3>
                                            <?php if (!empty($item['variant_label'])): ?>
                                                <div>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-50 border border-purple-200 text-purple-800 text-[11px] font-semibold">
                                                        <span class="material-symbols-outlined text-[13px]">style</span>
                                                        Varian: <?= esc($item['variant_label']) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                                <span>Harga Satuan: <strong><?= format_rupiah($item['unit_price']) ?></strong> / <?= esc($item['uom']) ?></span>
                                                <span>•</span>
                                                <span class="badge-moq text-[10px]">Min. <?= $item['moq'] ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Qty Modifier & Subtotal -->
                                    <div class="flex sm:flex-col items-end justify-between w-full sm:w-auto gap-3">
                                        <form action="<?= base_url('cart/update') ?>" method="POST" class="flex items-center border border-slate-300 rounded-lg overflow-hidden">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="cart_key" value="<?= esc($cartKey) ?>">
                                            <input type="hidden" name="product_id" value="<?= (int)($item['product_id'] ?? $cartKey) ?>">
                                            <input type="number" name="qty" value="<?= $item['qty'] ?>" min="<?= $item['moq'] ?>" 
                                                   class="w-16 text-center text-xs font-bold text-slate-800 border-none focus:ring-0 py-1" onchange="this.form.submit()">
                                            <button type="submit" class="px-2 py-1 bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs font-semibold" title="Perbarui Qty">
                                                <span class="material-symbols-outlined text-[16px]">sync</span>
                                            </button>
                                        </form>

                                        <div class="text-right">
                                            <span class="text-[10px] text-slate-400 block">Subtotal:</span>
                                            <span class="text-sm font-extrabold text-purple-900"><?= format_rupiah($item['subtotal']) ?></span>
                                        </div>

                                        <form action="<?= base_url('cart/remove/' . urlencode((string)$cartKey)) ?>" method="POST" class="inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-slate-400 hover:text-rose-600 transition" title="Hapus dari Keranjang">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between text-xs">
                    <a href="<?= base_url('products') ?>" class="text-purple-700 font-bold hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span> Lanjut Tambah Barang
                    </a>
                </div>
            </div>

            <!-- Right Summary Box (4 Cols) -->
            <div class="lg:col-span-4 bg-white rounded-2xl p-6 border border-purple-200 shadow-xl shadow-purple-900/5 space-y-4 sticky top-24">
                <div class="pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Ringkasan Pengadaan PO</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate" id="summaryVendorLabel">
                        <?php if (!empty($vendorGroups)): ?>
                            Vendor: <?= esc($vendorGroups[$firstVendorId]['vendor_name'] ?? '-') ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Multi-vendor checkout warning (shown dynamically if >1 vendor checked) -->
                <div id="multiVendorWarning" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-300 text-[11px] text-amber-900 space-y-1">
                    <div class="font-bold flex items-center gap-1 text-amber-950">
                        <span class="material-symbols-outlined text-[16px] text-amber-600">warning</span>
                        <span>Terpilih Lebih Dari 1 Vendor</span>
                    </div>
                    <p class="leading-relaxed">
                        Karena pengiriman, penerbitan PO, dan Surat Penawaran Resmi (Quotation) bersifat per vendor, silakan centang barang dari <strong>1 vendor saja</strong>, atau klik tombol <strong>Cetak Penawaran</strong> / <strong>Checkout Vendor Ini</strong> pada kartu vendor yang diinginkan.
                    </p>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Total Nilai Barang (<span id="summarySelectedCount"><?= count($cart) ?></span> item):</span>
                        <span class="font-bold text-slate-800" id="summarySubtotal"><?= format_rupiah($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PPN <?= esc(format_tax_rate()) ?> Resmi (e-Faktur):</span>
                        <span class="font-bold text-blue-700" id="summaryPpn"><?= format_rupiah($ppnTotal) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Pengiriman Logistik:</span>
                        <span class="font-bold text-emerald-600" id="summaryShipping"><?= ($shippingAmount ?? 0) > 0 ? format_rupiah($shippingAmount) : 'GRATIS (' . esc(get_system_setting('free_shipping_region', 'Corporate Jabodetabek')) . ')' ?></span>
                    </div>
                    <div class="border-t border-slate-200 pt-3 flex justify-between items-baseline font-bold">
                        <span class="text-sm text-slate-900">Total Pembayaran PO:</span>
                        <span class="text-xl text-purple-900 font-extrabold" id="summaryGrandTotal"><?= format_rupiah($grandTotal) ?></span>
                    </div>
                </div>

                <div class="p-3 bg-purple-50 rounded-xl border border-purple-100 text-[11px] text-purple-900 space-y-1">
                    <p class="font-bold flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-purple-600">event_repeat</span>
                        Fasilitas Term of Payment (TOP)
                    </p>
                    <p class="text-purple-700">Dapat dibayar tempo <?= get_min_top_days() ?>-<?= get_max_top_days() ?> hari kalender setelah Berita Acara Serah Terima (BAST) diterbitkan.</p>
                </div>

                <!-- Tombol Penerbitan PO / Checkout -->
                <button type="button" id="checkoutProceedBtn" onclick="proceedSelectedCheckout()"
                        class="w-full btn-akuada-primary py-3 text-sm flex items-center justify-center gap-2 shadow-md cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">assignment_turned_in</span>
                    <span>Lanjut ke Penerbitan PO & Checkout</span>
                </button>

                <!-- Tombol Unduh Surat Penawaran Resmi (Quotation PDF) -->
                <div class="pt-2 border-t border-slate-100 space-y-1.5">
                    <button type="button" id="quotationProceedBtn" onclick="downloadSelectedQuotation()" 
                            class="w-full py-2.5 px-4 rounded-xl border-2 border-purple-600 bg-white hover:bg-purple-50 text-purple-800 font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition cursor-pointer">
                        <span class="material-symbols-outlined text-purple-700 text-[18px]">request_quote</span>
                        <span>Unduh Penawaran Resmi (Quotation)</span>
                    </button>
                    <p class="text-[10px] text-slate-400 text-center leading-relaxed">
                        Cetak surat penawaran harga katalog resmi per vendor (ber-KOP &amp; stempel) sesuai item terpilih untuk approval internal perusahaan Anda.
                    </p>
                </div>

                <!-- Hidden Form for Quotation Generation -->
                <?php
                    $uRole = session('user_role') ?: (session('role') ?: '');
                    $isRegisteredBuyer = !empty(session('is_logged_in')) && !empty(session('user_id')) && in_array($uRole, ['customer', 'admin'], true) && (!empty(session('company_id')) || $uRole === 'admin');
                    $isVerifiedBuyer = false;
                    if ($uRole === 'admin') {
                        $isVerifiedBuyer = true;
                    } elseif ($isRegisteredBuyer && !empty(session('company_id'))) {
                        $cInfo = (new \App\Models\CompanyModel())->find((int)session('company_id'));
                        $isVerifiedBuyer = !empty($cInfo['is_verified']);
                    }
                ?>
                <form id="quotationForm" action="<?= base_url('cart/quotation') ?>" method="POST" <?= $isVerifiedBuyer ? 'target="_blank"' : '' ?> class="hidden">
                    <?= csrf_field() ?>
                    <div id="quotationHiddenInputs"></div>
                </form>
            </div>

        </div>
    <?php endif; ?>
</div>

<script>
const defaultShippingAmount = <?= (float)($shippingAmount ?? 0) ?>;
const freeShippingLabel = <?= json_encode('GRATIS (' . get_system_setting('free_shipping_region', 'Corporate Jabodetabek') . ')') ?>;

function formatRupiahCart(amount) {
    const val = Math.round(Number(amount) || 0);
    return 'Rp ' + val.toLocaleString('id-ID');
}

function toggleSelectAllCart(masterCb) {
    const itemCbs = document.querySelectorAll('.cart-item-checkbox');
    itemCbs.forEach(cb => {
        cb.checked = masterCb.checked;
    });
    updateCartSelection();
}

function toggleVendorItems(vendorId, isChecked) {
    document.querySelectorAll('.cart-item-checkbox[data-vendor-id="' + vendorId + '"]').forEach(cb => {
        cb.checked = isChecked;
    });
    updateCartSelection();
}

function checkoutSingleVendor(vendorId) {
    const vendorCbs = document.querySelectorAll('.cart-item-checkbox[data-vendor-id="' + vendorId + '"]');
    let checkedForVendor = Array.from(vendorCbs).filter(cb => cb.checked);
    // Jika belum ada item yang dicentang di vendor tersebut, otomatis pilih semua item vendor tersebut
    if (checkedForVendor.length === 0) {
        checkedForVendor = Array.from(vendorCbs);
    }
    if (checkedForVendor.length === 0) return;

    const keys = checkedForVendor.map(cb => encodeURIComponent(cb.value));
    window.location.href = '<?= base_url('checkout') ?>?items=' + keys.join(',');
}

function updateCartSelection() {
    const itemCbs = document.querySelectorAll('.cart-item-checkbox');
    const checkedCbs = document.querySelectorAll('.cart-item-checkbox:checked');
    const masterCb = document.getElementById('selectAllCart');
    const countDisplay = document.getElementById('selectedCountDisplay');
    const vendorCountDisplay = document.getElementById('selectedVendorCountDisplay');
    const summaryCountEl = document.getElementById('summarySelectedCount');
    const summaryVendorLabel = document.getElementById('summaryVendorLabel');
    const multiVendorWarning = document.getElementById('multiVendorWarning');
    const subtotalEl = document.getElementById('summarySubtotal');
    const ppnEl = document.getElementById('summaryPpn');
    const shippingEl = document.getElementById('summaryShipping');
    const grandTotalEl = document.getElementById('summaryGrandTotal');
    const checkoutBtn = document.getElementById('checkoutProceedBtn');
    const quotationBtn = document.getElementById('quotationProceedBtn');

    let selectedSubtotal = 0;
    let selectedPpn = 0;
    const selectedVendors = new Map();

    checkedCbs.forEach(cb => {
        const row = cb.closest('.cart-row');
        if (row) {
            selectedSubtotal += parseFloat(row.dataset.subtotal) || 0;
            selectedPpn += parseFloat(row.dataset.ppn) || 0;
            selectedVendors.set(row.dataset.vendorId, row.dataset.vendorName || 'Vendor');
        }
    });

    const vendorCount = selectedVendors.size;
    const isMultiVendor = vendorCount > 1;
    const selectedShipping = checkedCbs.length > 0 ? (defaultShippingAmount * Math.max(1, vendorCount)) : 0;
    const selectedGrandTotal = selectedSubtotal + selectedPpn + selectedShipping;

    if (countDisplay) countDisplay.textContent = checkedCbs.length;
    if (vendorCountDisplay) vendorCountDisplay.textContent = vendorCount;
    if (summaryCountEl) summaryCountEl.textContent = checkedCbs.length;
    if (subtotalEl) subtotalEl.textContent = formatRupiahCart(selectedSubtotal);
    if (ppnEl) ppnEl.textContent = formatRupiahCart(selectedPpn);
    if (shippingEl) {
        if (checkedCbs.length === 0) {
            shippingEl.textContent = formatRupiahCart(0);
        } else if (selectedShipping > 0) {
            shippingEl.textContent = formatRupiahCart(selectedShipping) + (isMultiVendor ? ' (' + vendorCount + ' pengiriman)' : '');
        } else {
            shippingEl.textContent = freeShippingLabel;
        }
    }
    if (grandTotalEl) grandTotalEl.textContent = formatRupiahCart(selectedGrandTotal);

    if (summaryVendorLabel) {
        if (vendorCount === 0) {
            summaryVendorLabel.textContent = 'Belum ada barang dipilih';
        } else if (vendorCount === 1) {
            summaryVendorLabel.textContent = 'Vendor: ' + Array.from(selectedVendors.values())[0];
        } else {
            summaryVendorLabel.textContent = vendorCount + ' Vendor Terpilih (Checkout harus per vendor)';
        }
    }

    if (multiVendorWarning) {
        multiVendorWarning.classList.toggle('hidden', !isMultiVendor);
    }

    if (checkoutBtn) {
        const disabled = (checkedCbs.length === 0 || isMultiVendor);
        checkoutBtn.disabled = disabled;
        checkoutBtn.classList.toggle('opacity-50', disabled);
        checkoutBtn.classList.toggle('cursor-not-allowed', disabled);
    }

    if (quotationBtn) {
        const disabled = (checkedCbs.length === 0 || isMultiVendor);
        quotationBtn.disabled = disabled;
        quotationBtn.classList.toggle('opacity-50', disabled);
        quotationBtn.classList.toggle('cursor-not-allowed', disabled);
    }

    // Sync each vendor header checkbox
    document.querySelectorAll('.vendor-select-checkbox').forEach(vCb => {
        const vid = vCb.dataset.vendorId;
        const vItems = document.querySelectorAll('.cart-item-checkbox[data-vendor-id="' + vid + '"]');
        const vChecked = document.querySelectorAll('.cart-item-checkbox[data-vendor-id="' + vid + '"]:checked');
        vCb.checked = (vItems.length > 0 && vChecked.length === vItems.length);
        vCb.indeterminate = (vChecked.length > 0 && vChecked.length < vItems.length);
    });

    if (masterCb) {
        masterCb.checked = (checkedCbs.length === itemCbs.length && itemCbs.length > 0);
        masterCb.indeterminate = (checkedCbs.length > 0 && checkedCbs.length < itemCbs.length);
    }
}

function proceedSelectedCheckout() {
    const checkedCbs = document.querySelectorAll('.cart-item-checkbox:checked');
    if (checkedCbs.length === 0) {
        if (typeof AkuAdaAlert !== 'undefined') {
            AkuAdaAlert.warning('Pilih Barang', 'Silakan centang minimal 1 barang di keranjang untuk melanjutkan ke Checkout PO.');
        } else {
            alert('Silakan pilih minimal 1 barang di keranjang untuk melanjutkan ke Checkout PO.');
        }
        return;
    }

    const vendorSet = new Set(Array.from(checkedCbs).map(cb => cb.dataset.vendorId));
    if (vendorSet.size > 1) {
        const msg = 'Checkout hanya dapat dilakukan untuk 1 vendor per PO karena pengiriman berbeda tiap vendor. Silakan centang item dari 1 vendor saja atau klik tombol "Checkout Vendor Ini".';
        if (typeof AkuAdaAlert !== 'undefined') {
            AkuAdaAlert.warning('Beda Vendor', msg);
        } else {
            alert(msg);
        }
        return;
    }

    const keys = Array.from(checkedCbs).map(cb => encodeURIComponent(cb.value));
    window.location.href = '<?= base_url('checkout') ?>?items=' + keys.join(',');
}

function submitQuotationItems(keys) {
    const form = document.getElementById('quotationForm');
    const container = document.getElementById('quotationHiddenInputs');
    if (!form || !container || !keys || keys.length === 0) return;

    container.innerHTML = '';
    keys.forEach(val => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_items[]';
        input.value = val;
        container.appendChild(input);
    });
    form.submit();
}

function quotationSingleVendor(vendorId) {
    const vendorCbs = document.querySelectorAll('.cart-item-checkbox[data-vendor-id="' + vendorId + '"]');
    let checkedForVendor = Array.from(vendorCbs).filter(cb => cb.checked);
    if (checkedForVendor.length === 0) {
        checkedForVendor = Array.from(vendorCbs);
    }
    if (checkedForVendor.length === 0) return;

    submitQuotationItems(checkedForVendor.map(cb => cb.value));
}

function downloadSelectedQuotation() {
    const checkedCbs = document.querySelectorAll('.cart-item-checkbox:checked');

    if (checkedCbs.length === 0) {
        if (typeof AkuAdaAlert !== 'undefined') {
            AkuAdaAlert.warning('Pilih Barang', 'Silakan centang minimal 1 barang di keranjang untuk membuat Surat Penawaran Resmi.');
        } else {
            alert('Silakan pilih minimal 1 barang di keranjang untuk membuat Surat Penawaran Resmi.');
        }
        return;
    }

    const vendorSet = new Set(Array.from(checkedCbs).map(cb => cb.dataset.vendorId));
    if (vendorSet.size > 1) {
        const msg = 'Surat Penawaran Harga Resmi hanya dapat diterbitkan untuk 1 vendor per dokumen agar rincian item dan harga sesuai dengan PO. Silakan centang item dari 1 vendor saja atau klik tombol "Cetak Penawaran" pada kartu vendor.';
        if (typeof AkuAdaAlert !== 'undefined') {
            AkuAdaAlert.warning('Beda Vendor', msg);
        } else {
            alert(msg);
        }
        return;
    }

    submitQuotationItems(Array.from(checkedCbs).map(cb => cb.value));
}

document.addEventListener('DOMContentLoaded', function() {
    updateCartSelection();
    setTimeout(updateCartSelection, 0);
});
window.addEventListener('load', updateCartSelection);
window.addEventListener('pageshow', function() {
    updateCartSelection();
    setTimeout(updateCartSelection, 50);
});
</script>

<?= $this->endSection() ?>
