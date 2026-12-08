<?= $this->extend('layouts/admin') ?>

<?= $this->section('admin_content') ?>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold uppercase tracking-wider">Otoritas Superadmin</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mt-1">Verifikasi & Manajemen Mitra Vendor B2B</h1>
            <p class="text-xs text-slate-500 mt-0.5">Daftarkan vendor mitra resmi, tentukan tarif komisi platform kesepakatan PKS, dan pantau status legalitas.</p>
        </div>
        <a href="<?= base_url('admin/vendors/create') ?>" class="btn-akuada-primary px-4 py-2.5 text-xs shadow-md flex items-center gap-2 self-start sm:self-auto">
            <span class="material-symbols-outlined text-[18px]">person_add</span>
            <span>+ Daftarkan Mitra Vendor Baru</span>
        </a>
    </div>

    <!-- Info Notice Box -->
    <div class="p-4 rounded-2xl bg-gradient-to-r from-purple-50 via-blue-50 to-pink-50 border border-purple-200/80 text-xs flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-purple-700 text-[22px] flex-shrink-0 mt-0.5">policy</span>
        <div class="space-y-1">
            <strong class="text-slate-900 font-bold block">Kebijakan Fee & Kemitraan Vendor B2B:</strong>
            <p class="text-slate-600 leading-relaxed">
                Pendaftaran mitra supplier dilakukan secara terpusat oleh Admin setelah uji kelayakan legalitas (NPWP & NIB) dan penandatanganan Perjanjian Kerjasama (PKS). <strong>Tarif fee platform dapat disesuaikan berbeda-beda untuk tiap vendor</strong> sesuai kesepakatan kontrak. Setelah terdaftar, vendor memiliki wewenang penuh mengelola katalog barang yang mereka jual sendiri.
            </p>
        </div>
    </div>

    <!-- Vendors Table Card - Fits 100% width with NO horizontal scroll -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-purple-600"></span>
                <h3 class="font-bold text-slate-800 text-sm">Daftar Mitra Vendor Terdaftar</h3>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px]"><?= count($vendors) ?> Vendor</span>
            </div>
        </div>

        <div class="akuada-table-scroll">
            <table class="w-full min-w-[1040px] text-xs text-left border-collapse">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="px-3 py-3.5 w-14 text-center">ID</th>
                        <th class="px-4 py-3.5 min-w-[230px]">Perusahaan Vendor & Legalitas</th>
                        <th class="px-4 py-3.5 min-w-[180px]">Kontak PIC Vendor</th>
                        <th class="px-4 py-3.5 text-center w-36 text-purple-900">Fee Komisi PKS</th>
                        <th class="px-4 py-3.5 text-center w-36">Status Akun</th>
                        <th class="px-4 py-3.5 text-center w-52">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php if (empty($vendors)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <span class="material-symbols-outlined text-4xl mb-2 text-slate-300">store</span>
                                    <p class="font-semibold text-slate-600">Belum ada mitra vendor terdaftar</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Gunakan tombol "+ Daftarkan Mitra Vendor Baru" untuk menambah mitra.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($vendors as $vendor): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- ID Vendor -->
                            <td class="px-3 py-3.5 align-top text-center font-mono font-bold text-slate-700">
                                <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-900 border border-slate-200 block text-xs">
                                    #<?= esc($vendor['id']) ?>
                                </span>
                            </td>

                            <!-- Company & Legalities (No cut-off) -->
                            <td class="px-4 py-3.5 align-top">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 font-black flex items-center justify-center text-sm shadow-sm flex-shrink-0 mt-0.5">
                                        <?= strtoupper(substr($vendor['company_name'], 0, 1)) ?>
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-slate-900 leading-snug break-words">
                                            <?= esc($vendor['company_name']) ?>
                                            <span class="ml-1 text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-purple-50 text-purple-700 border border-purple-200">ID: <?= esc($vendor['id']) ?></span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 font-mono"><?= esc($vendor['email']) ?></div>
                                        <div class="text-[11px] text-slate-400 font-mono pt-0.5">
                                            <span class="font-bold text-slate-600 uppercase"><?= esc($vendor['legal_type']) ?></span> • 
                                            NPWP: <?= esc($vendor['npwp'] ?? '-') ?> • 
                                            Kota: <?= esc($vendor['city'] ?? 'Jakarta') ?>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- PIC (No cut-off) -->
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-bold text-slate-800 break-words"><?= esc($vendor['pic_name']) ?></div>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5"><?= esc($vendor['pic_phone']) ?></div>
                            </td>

                            <!-- Fee PKS -->
                            <td class="px-4 py-3.5 align-top text-center">
                                <span class="px-2.5 py-1 rounded-lg bg-gradient-to-r from-purple-100 to-indigo-100 text-purple-900 font-black text-xs border border-purple-200 inline-block">
                                    <?= number_format((float)($vendor['commission_rate'] ?? 2.5), 1) ?>%
                                </span>
                                <span class="text-[10px] text-slate-400 block mt-0.5">Kontrak PKS</span>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3.5 align-top text-center">
                                <?php if ($vendor['is_verified']): ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terverifikasi
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu Audit
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 align-top text-center">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <?php if ($vendor['is_verified']): ?>
                                        <!-- Lihat Kontrak PKS Vendor -->
                                        <a href="<?= base_url('admin/vendors/contract/' . $vendor['id']) ?>" 
                                           class="col-span-2 px-2.5 py-1.5 rounded-lg text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition inline-flex items-center justify-center gap-1 shadow-xs"
                                           title="Lihat & Cetak Kontrak PKS Kemitraan Vendor">
                                            <span class="material-symbols-outlined text-[15px]">gavel</span>
                                            <span>Lihat Kontrak & Benefit</span>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Edit Profil -->
                                    <a href="<?= base_url('admin/vendors/edit/' . $vendor['id']) ?>" 
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-purple-50 hover:bg-purple-100 text-purple-700 transition inline-flex items-center justify-center gap-1 border border-purple-200"
                                       title="Edit Data Lengkap Vendor">
                                        <span class="material-symbols-outlined text-[15px]">edit</span>
                                        <span>Edit</span>
                                    </a>

                                    <!-- Atur Fee Modal -->
                                    <button type="button" onclick="openFeeModal(<?= $vendor['id'] ?>, '<?= esc($vendor['company_name']) ?>', <?= (float)($vendor['commission_rate'] ?? 2.5) ?>)" 
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-50 hover:bg-slate-100 text-slate-700 transition inline-flex items-center justify-center gap-1 border border-slate-200"
                                            title="Atur persentase fee komisi">
                                        <span class="material-symbols-outlined text-[15px]">tune</span>
                                        <span>Fee</span>
                                    </button>

                                    <!-- Toggle Verifikasi -->
                                    <a href="<?= base_url('admin/vendors/toggle/' . $vendor['id']) ?>" 
                                       data-confirm="Ubah status verifikasi untuk <?= esc($vendor['company_name']) ?>?"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition text-center inline-flex items-center justify-center gap-0.5 <?= $vendor['is_verified'] ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' ?>"
                                       title="<?= $vendor['is_verified'] ? 'Cabut verifikasi mitra' : 'Setujui verifikasi mitra' ?>">
                                        <span class="material-symbols-outlined text-[14px]"><?= $vendor['is_verified'] ? 'block' : 'verified' ?></span>
                                        <span><?= $vendor['is_verified'] ? 'Cabut' : 'Verif' ?></span>
                                    </a>

                                    <!-- Hapus Vendor -->
                                    <a href="<?= base_url('admin/vendors/delete/' . $vendor['id']) ?>" 
                                       data-confirm="Apakah Anda yakin ingin MENGHAPUS PERMANEN vendor <?= esc($vendor['company_name']) ?>? Seluruh produk katalog dan akun loginnya akan dihapus!"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 transition inline-flex items-center justify-center gap-0.5 border border-rose-200"
                                       title="Hapus Vendor Permanen">
                                        <span class="material-symbols-outlined text-[15px]">delete</span>
                                        <span>Hapus</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ubah Fee Kesepakatan Vendor -->
<div id="feeModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden text-xs animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-purple-50 to-indigo-50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-600">handshake</span>
                <h3 class="font-bold text-slate-900 text-sm">Ubah Tarif Fee Kesepakatan Vendor</h3>
            </div>
            <button type="button" onclick="closeFeeModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form action="<?= base_url('admin/vendors/update-fee') ?>" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="vendor_id" id="modal_vendor_id">
            
            <div>
                <span class="text-slate-400 text-[11px] block">Nama Mitra Vendor:</span>
                <strong id="modal_vendor_name" class="text-slate-900 text-sm font-bold block pt-0.5"></strong>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Tarif Fee Komisi Kesepakatan Kontrak (%):</label>
                <div class="flex items-center gap-2">
                    <input type="number" step="0.1" min="0" max="100" name="commission_rate" id="modal_commission_rate" required
                           class="w-full px-4 py-2.5 rounded-xl border border-purple-300 focus:border-purple-600 font-black text-lg text-purple-900 text-center">
                    <span class="text-base font-bold text-purple-700">%</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Tarif dinegosiasikan per vendor sesuai jenis industri & volume pengadaan.</p>
            </div>

            <div class="p-3 bg-purple-50/70 rounded-xl border border-purple-200">
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="sync_products" value="1" checked class="mt-0.5 text-purple-600 rounded">
                    <div>
                        <strong class="text-purple-950 font-bold block">Sinkronkan ke Seluruh Produk Aktif Vendor Ini</strong>
                        <span class="text-[10px] text-purple-700">Perbarui tarif fee pada semua produk yang saat ini dijual oleh vendor ini.</span>
                    </div>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeFeeModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 font-semibold">
                    Batal
                </button>
                <button type="submit" class="btn-akuada-primary px-5 py-2 text-xs">
                    Simpan Perubahan Fee
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openFeeModal(vendorId, vendorName, currentFee) {
    document.getElementById('modal_vendor_id').value = vendorId;
    document.getElementById('modal_vendor_name').textContent = vendorName;
    document.getElementById('modal_commission_rate').value = currentFee;
    document.getElementById('feeModal').classList.remove('hidden');
}

function closeFeeModal() {
    document.getElementById('feeModal').classList.add('hidden');
}
</script>

<?= $this->endSection() ?>
