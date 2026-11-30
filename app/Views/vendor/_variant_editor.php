<?php
    $existingVariants = $variants ?? [];
    $initialAttrKeys = [];
    $normalizedVariants = [];

    foreach ($existingVariants as $ev) {
        $attrs = (isset($ev['attributes']) && is_array($ev['attributes']))
            ? $ev['attributes']
            : \App\Models\ProductVariantModel::extractAttributes($ev);
        foreach (array_keys($attrs) as $k) {
            if (!in_array($k, $initialAttrKeys, true)) {
                $initialAttrKeys[] = $k;
            }
        }
        $normalizedVariants[] = [
            'id'         => (int)($ev['id'] ?? 0),
            'attributes' => $attrs,
            'price'      => isset($ev['price_regular']) ? (float)$ev['price_regular'] : '',
            'stock'      => isset($ev['stock']) ? (int)$ev['stock'] : '',
            'sku'        => (string)($ev['sku'] ?? ''),
            'image_url'  => (string)($ev['image_url'] ?? ''),
        ];
    }

    if (empty($initialAttrKeys)) {
        $initialAttrKeys = ['Warna', 'Bahan'];
    }
?>
<!-- 4. Dynamic Product Variants (Unlimited Attributes) -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div>
            <h3 class="text-sm font-bold text-slate-900">4. Varian Produk (Atribut Bebas / Tanpa Batas)</h3>
            <p class="text-[11px] text-slate-500">Opsional: Tentukan jenis atribut apa saja (Warna, Bahan, Ukuran, Gramasi, Kapasitas, Ketebalan, Tipe, dll.) lalu isi tiap kombinasi varian beserta harga, stok, SKU, dan fotonya.</p>
        </div>
        <button type="button" onclick="addDynamicVariantRow()" class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px] inline-flex items-center gap-1 shadow-xs transition cursor-pointer">
            <span class="material-symbols-outlined text-[15px]">add</span>
            <span>Tambah Baris Varian</span>
        </button>
    </div>

    <!-- Attribute Types Manager -->
    <div class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200/80 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-purple-900 flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px] text-purple-600">tune</span>
                Jenis Atribut Varian Aktif:
            </span>
            <div class="flex flex-wrap items-center gap-1 text-[10px]">
                <span class="text-slate-400">Tambah cepat:</span>
                <?php foreach (['Warna', 'Bahan', 'Ukuran', 'Gramasi', 'Kapasitas', 'Ketebalan', 'Tipe'] as $quickAttr): ?>
                    <button type="button" onclick="addVariantAttributeKey('<?= esc($quickAttr) ?>')" class="px-2 py-0.5 rounded-md bg-white hover:bg-purple-100 text-purple-700 border border-purple-200 font-semibold transition cursor-pointer">+ <?= esc($quickAttr) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div id="variantAttrChips" class="flex flex-wrap items-center gap-1.5"></div>
            <div class="flex items-center gap-1.5">
                <input type="text" id="newVariantAttrInput" placeholder="Nama atribut lain (cth: Watt, Panjang, Rasa)..." class="px-2.5 py-1.5 rounded-lg border border-purple-200 bg-white text-[11px] w-64 focus:border-purple-500">
                <button type="button" onclick="addCustomVariantAttrFromInput()" class="px-2.5 py-1.5 rounded-lg bg-purple-100 hover:bg-purple-200 text-purple-800 font-bold text-[11px] transition cursor-pointer">
                    + Tambah Atribut
                </button>
            </div>
        </div>
    </div>

    <!-- Dynamic Variant Rows -->
    <div id="variantRowsContainer" class="space-y-3"></div>
</div>

<script>
(function() {
    let attrKeys = <?= json_encode(array_values($initialAttrKeys)) ?>;
    const initialRows = <?= json_encode($normalizedVariants) ?>;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function readCurrentRowsFromDom() {
        const rows = [];
        document.querySelectorAll('#variantRowsContainer .variant-row').forEach(rowEl => {
            const attrs = {};
            rowEl.querySelectorAll('.variant-attr-input').forEach(inp => {
                const k = inp.dataset.attrKey;
                if (k) attrs[k] = inp.value;
            });
            rows.push({
                id: rowEl.querySelector('input[name="variant_id[]"]')?.value || '',
                attributes: attrs,
                price: rowEl.querySelector('input[name="variant_price[]"]')?.value || '',
                stock: rowEl.querySelector('input[name="variant_stock[]"]')?.value || '',
                sku: rowEl.querySelector('input[name="variant_sku[]"]')?.value || '',
                image_url: rowEl.querySelector('input[name="variant_image[]"]')?.value || '',
            });
        });
        return rows;
    }

    function syncRowJson(rowEl) {
        const attrs = {};
        rowEl.querySelectorAll('.variant-attr-input').forEach(inp => {
            const k = (inp.dataset.attrKey || '').trim();
            const v = (inp.value || '').trim();
            if (k && v) {
                attrs[k] = v;
            }
        });
        const hidden = rowEl.querySelector('input[name="variant_attributes_json[]"]');
        if (hidden) {
            hidden.value = Object.keys(attrs).length > 0 ? JSON.stringify(attrs) : '';
        }
    }

    function renderAttrChips() {
        const chipsEl = document.getElementById('variantAttrChips');
        if (!chipsEl) return;
        chipsEl.innerHTML = attrKeys.map((k, idx) => `
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-700 text-white text-[11px] font-bold shadow-2xs">
                <span>${escapeHtml(k)}</span>
                ${attrKeys.length > 1 ? `<button type="button" onclick="removeVariantAttributeKey(${idx})" class="hover:text-pink-200 leading-none cursor-pointer" title="Hapus atribut">&times;</button>` : ''}
            </span>
        `).join('');
    }

    function createRowElement(data) {
        const row = document.createElement('div');
        row.className = 'variant-row p-3.5 rounded-xl bg-slate-50 border border-slate-200/90 space-y-2.5';

        const attrs = (data && data.attributes) ? data.attributes : {};
        const attrInputsHtml = attrKeys.map(k => `
            <div>
                <label class="block text-[10px] font-bold text-purple-800 mb-1">${escapeHtml(k)}</label>
                <input type="text" data-attr-key="${escapeHtml(k)}" value="${escapeHtml(attrs[k] || '')}" placeholder="Isi ${escapeHtml(k)}" class="variant-attr-input w-full px-2.5 py-1.5 rounded-lg border border-purple-200 bg-white focus:border-purple-500">
            </div>
        `).join('');

        row.innerHTML = `
            <input type="hidden" name="variant_id[]" value="${escapeHtml(data?.id || '')}">
            <input type="hidden" name="variant_attributes_json[]" value="">

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                ${attrInputsHtml}
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-12 gap-2.5 pt-2 border-t border-slate-200/70 items-end">
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Harga Satuan DPP (Rp)</label>
                    <input type="number" name="variant_price[]" value="${escapeHtml(data?.price ?? '')}" min="0" step="1" placeholder="Ikuti harga utama" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Stok</label>
                    <input type="number" name="variant_stock[]" value="${escapeHtml(data?.stock ?? '')}" min="0" placeholder="100" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">SKU Varian</label>
                    <input type="text" name="variant_sku[]" value="${escapeHtml(data?.sku || '')}" placeholder="Otomatis" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">URL Gambar (Opsional)</label>
                    <input type="url" name="variant_image[]" value="${escapeHtml(data?.image_url || '')}" placeholder="https://..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
                </div>
                <div class="md:col-span-1 flex justify-end">
                    <button type="button" onclick="this.closest('.variant-row').remove()" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="Hapus baris varian">
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                    </button>
                </div>
            </div>
        `;

        row.querySelectorAll('.variant-attr-input').forEach(inp => {
            inp.addEventListener('input', () => syncRowJson(row));
        });
        syncRowJson(row);
        return row;
    }

    function renderAllRows(rowsData) {
        const container = document.getElementById('variantRowsContainer');
        if (!container) return;
        container.innerHTML = '';
        rowsData.forEach(item => container.appendChild(createRowElement(item)));
    }

    window.addDynamicVariantRow = function() {
        const container = document.getElementById('variantRowsContainer');
        if (!container) return;
        container.appendChild(createRowElement({}));
    };

    window.addVariantAttributeKey = function(rawName) {
        const name = String(rawName || '').trim();
        if (!name) return;
        const exists = attrKeys.some(k => k.toLowerCase() === name.toLowerCase());
        if (exists) return;
        const snapshot = readCurrentRowsFromDom();
        attrKeys.push(name);
        renderAttrChips();
        renderAllRows(snapshot.length ? snapshot : [{}]);
    };

    window.addCustomVariantAttrFromInput = function() {
        const input = document.getElementById('newVariantAttrInput');
        if (!input) return;
        const val = input.value.trim();
        if (!val) return;
        window.addVariantAttributeKey(val);
        input.value = '';
        input.focus();
    };

    window.removeVariantAttributeKey = function(index) {
        if (attrKeys.length <= 1) return;
        const snapshot = readCurrentRowsFromDom();
        attrKeys.splice(index, 1);
        renderAttrChips();
        renderAllRows(snapshot);
    };

    document.addEventListener('DOMContentLoaded', function() {
        const attrInput = document.getElementById('newVariantAttrInput');
        if (attrInput) {
            attrInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    window.addCustomVariantAttrFromInput();
                }
            });
        }

        renderAttrChips();
        renderAllRows(initialRows.length > 0 ? initialRows : [{}]);

        // Ensure all hidden JSON inputs are synced right before form submit
        const container = document.getElementById('variantRowsContainer');
        const form = container ? container.closest('form') : null;
        if (form) {
            form.addEventListener('submit', function() {
                document.querySelectorAll('#variantRowsContainer .variant-row').forEach(syncRowJson);
            });
        }
    });
})();
</script>
