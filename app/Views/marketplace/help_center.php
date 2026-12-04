<?= $this->extend('layouts/main') ?>

<?= $this->section('subcontent') ?>

<!-- Hero Pusat Bantuan (Gaya Tokopedia Care / Shopee Help Center) -->
<section class="bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-900 text-white py-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-pink-200 text-xs font-bold">
            <span class="material-symbols-outlined text-[16px]">support_agent</span>
            AkuAda Care — Pusat Bantuan, Masukan &amp; Resolusi Resmi
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">Ada yang Bisa Tim AkuAda Bantu?</h1>
        <p class="text-xs sm:text-sm text-purple-100 max-w-2xl mx-auto leading-relaxed">
            Untuk pertanyaan seputar produk, varian, stok, atau pengiriman, gunakan <strong>Live Chat Penjual</strong> langsung di halaman produk/PO. Untuk saran masukan platform, pertanyaan pendaftaran, kendala pembayaran/TOP, faktur pajak, atau komplain PO, hubungi Tim AkuAda melalui Pusat Bantuan ini.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <?php if (!empty($isLoggedIn)): ?>
                <?php
                    $portalUrl = $userRole === 'admin'
                        ? base_url('admin/support-tickets')
                        : ($userRole === 'vendor' ? base_url('vendor/help-center') : base_url('customer/help-center'));
                ?>
                <a href="<?= $portalUrl ?>" class="px-6 py-3 rounded-xl bg-gradient-to-r from-pink-500 to-purple-600 hover:from-pink-600 hover:to-purple-700 text-white font-bold text-xs shadow-lg inline-flex items-center gap-2 transition">
                    <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                    <span>Buka Tiket Bantuan / Resolusi Saya</span>
                </a>
                <a href="#form-publik" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/25 font-bold text-xs inline-flex items-center gap-2 transition">
                    <span class="material-symbols-outlined text-[18px]">rate_review</span>
                    <span>Kirim Masukan Tanpa PO</span>
                </a>
            <?php else: ?>
                <a href="#form-publik" class="px-6 py-3 rounded-xl bg-gradient-to-r from-pink-500 to-purple-600 hover:from-pink-600 hover:to-purple-700 text-white font-bold text-xs shadow-lg inline-flex items-center gap-2 transition">
                    <span class="material-symbols-outlined text-[18px]">rate_review</span>
                    <span>Kirim Masukan / Pertanyaan (Tanpa Login)</span>
                </a>
                <a href="<?= base_url('auth/login') ?>" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/25 font-bold text-xs inline-flex items-center gap-2 transition">
                    <span class="material-symbols-outlined text-[18px]">login</span>
                    <span>Masuk untuk Tiket &amp; Komplain PO</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Topik Bantuan -->
<section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

    <!-- Flash Alerts -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold flex items-start gap-2.5 shadow-xs">
            <span class="material-symbols-outlined text-emerald-600 text-[20px] flex-shrink-0">check_circle</span>
            <span><?= esc(session()->getFlashdata('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-start gap-2.5 shadow-xs">
            <span class="material-symbols-outlined text-rose-600 text-[20px] flex-shrink-0">error</span>
            <span><?= esc(session()->getFlashdata('error')) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php
            $topicIcons = [
                'order_issue'          => ['icon' => 'local_shipping', 'color' => 'bg-blue-50 text-blue-700 border-blue-200', 'desc' => 'Kendala proses PO, pengiriman armada/ekspedisi, atau pengesahan BAST.', 'requires_login' => true],
                'dispute_return'       => ['icon' => 'gavel', 'color' => 'bg-rose-50 text-rose-700 border-rose-200', 'desc' => 'Pengajuan komplain barang rusak/tidak sesuai, mediasi retur, dan perlindungan escrow.', 'requires_login' => true],
                'payment_top_tax'      => ['icon' => 'receipt_long', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'desc' => 'Konfirmasi Virtual Account, kredit tempo TOP, over-limit, dan e-Faktur PPN.', 'requires_login' => false],
                'settlement_payout'    => ['icon' => 'payments', 'color' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'desc' => 'Pencairan dana settlement vendor, komisi platform, dan penarikan saldo cashback buyer.', 'requires_login' => true],
                'account_verification' => ['icon' => 'verified_user', 'color' => 'bg-amber-50 text-amber-700 border-amber-200', 'desc' => 'Pendaftaran akun B2B, status verifikasi NIB/NPWP perusahaan, atau kendala login.', 'requires_login' => false],
                'feedback'             => ['icon' => 'rate_review', 'color' => 'bg-pink-50 text-pink-700 border-pink-200', 'desc' => 'Kirim saran fitur, masukan layanan, atau penilaian pengalaman bertransaksi tanpa perlu PO.', 'requires_login' => false],
                'other'                => ['icon' => 'help', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'desc' => 'Pertanyaan umum seputar platform AkuAda atau laporan pelanggaran keamanan transaksi.', 'requires_login' => false],
            ];
            $portalTicketUrl = !empty($isLoggedIn)
                ? ($userRole === 'admin' ? base_url('admin/support-tickets') : ($userRole === 'vendor' ? base_url('vendor/help-center') : base_url('customer/help-center')))
                : '';
        ?>
        <?php foreach (($categories ?? []) as $catKey => $catLabel): ?>
            <?php
                $meta = $topicIcons[$catKey] ?? $topicIcons['other'];
                if (!empty($isLoggedIn)) {
                    $cardHref = $portalTicketUrl . '?cat=' . urlencode($catKey);
                    $ctaText = 'Ajukan Tiket Bantuan';
                } elseif (!empty($meta['requires_login'])) {
                    $cardHref = base_url('auth/login');
                    $ctaText = 'Masuk untuk Ajukan Tiket PO';
                } else {
                    $cardHref = '#form-publik';
                    $ctaText = 'Kirim Langsung Tanpa Login';
                }
            ?>
            <a href="<?= $cardHref ?>"
               <?php if (empty($isLoggedIn) && empty($meta['requires_login'])): ?>
                   onclick="selectPublicCategory('<?= esc($catKey) ?>')"
               <?php endif; ?>
               class="bg-white rounded-2xl p-5 border border-slate-200 hover:border-purple-300 hover:shadow-md transition flex flex-col justify-between gap-3 group">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl border <?= $meta['color'] ?> flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]"><?= $meta['icon'] ?></span>
                        </div>
                        <?php if (empty($meta['requires_login'])): ?>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Tanpa PO / Publik</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">Khusus Akun</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-purple-700 transition"><?= esc($catLabel) ?></h3>
                    <p class="text-xs text-slate-500 leading-relaxed"><?= esc($meta['desc']) ?></p>
                </div>
                <span class="text-xs font-bold text-purple-700 inline-flex items-center gap-1">
                    <?= esc($ctaText) ?> <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Form Masukan & Pertanyaan Publik (Tanpa Login & Tanpa PO) + Lacak Tiket -->
    <div id="form-publik" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start scroll-mt-24">

        <!-- Kiri: Form Publik -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-purple-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-pink-50 text-pink-700 border border-pink-200 text-[10px] font-bold uppercase tracking-wider">Tanpa Login &amp; Tanpa PO</span>
                    <h2 class="text-base font-extrabold text-slate-900 mt-1">Kirim Masukan, Saran, atau Pertanyaan Umum</h2>
                    <p class="text-xs text-slate-500">Pesan Anda otomatis tercatat sebagai tiket resmi di Tim AkuAda dan dapat dilacak balasannya.</p>
                </div>
            </div>

            <form action="<?= base_url('help-center/submit') ?>" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                <?= csrf_field() ?>
                <!-- Anti-spam honeypot -->
                <div class="hidden" aria-hidden="true">
                    <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="requester_name" required value="<?= esc(old('requester_name') ?: ($userName ?? '')) ?>"
                               placeholder="Nama Anda / PIC"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Perusahaan / Instansi (Opsional)</label>
                        <input type="text" name="requester_company" value="<?= esc(old('requester_company') ?: ($userCompany ?? '')) ?>"
                               placeholder="Contoh: PT Maju Bersama"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email Aktif * <span class="font-normal text-slate-400">(untuk lacak balasan)</span></label>
                        <input type="email" name="requester_email" required value="<?= esc(old('requester_email') ?: ($userEmail ?? '')) ?>"
                               placeholder="nama@perusahaan.co.id"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. HP / WhatsApp (Opsional)</label>
                        <input type="text" name="requester_phone" value="<?= esc(old('requester_phone')) ?>"
                               placeholder="08xxxxxxxxxx"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Topik / Kategori *</label>
                    <select id="publicCategorySelect" name="category" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-purple-600">
                        <?php foreach (($publicCategories ?? []) as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= old('category', 'feedback') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Judul / Subjek *</label>
                    <input type="text" name="subject" required value="<?= esc(old('subject')) ?>"
                           placeholder="Contoh: Saran penambahan fitur filter lokasi / Pertanyaan cara daftar akun buyer"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Isi Masukan / Pertanyaan *</label>
                    <textarea name="description" rows="4" required placeholder="Tuliskan saran, masukan, atau pertanyaan Anda secara jelas..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600"><?= esc(old('description')) ?></textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lampiran Screenshot / Dokumen (Opsional, maks. 10MB)</label>
                    <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.doc,.docx,.xls,.xlsx"
                           class="w-full bg-slate-50 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <p class="text-[11px] text-slate-400">Untuk komplain PO atau pencairan dana, silakan login agar otomatis terhubung ke dokumen PO.</p>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-purple-700 to-indigo-700 hover:from-purple-800 hover:to-indigo-800 text-white font-bold shadow-md inline-flex items-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                        <span>Kirim ke Tim AkuAda</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Kanan: Lacak Status & Balasan Tiket Publik -->
        <div id="lacak-tiket" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4 scroll-mt-24">
            <div class="pb-3 border-b border-slate-100">
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold uppercase tracking-wider">Cek Status Tiket</span>
                <h2 class="text-base font-extrabold text-slate-900 mt-1">Lacak Balasan Tiket Publik</h2>
                <p class="text-xs text-slate-500">Masukkan Nomor Tiket dan Email yang Anda gunakan saat mengirim masukan/pertanyaan.</p>
            </div>

            <form action="<?= base_url('help-center/track') ?>#lacak-tiket" method="GET" class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor Tiket *</label>
                    <input type="text" name="ticket" required value="<?= esc($searchTicket ?? '') ?>"
                           placeholder="Contoh: TKT-202612-AB12C"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono uppercase focus:border-purple-600">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email Pengaju *</label>
                    <input type="email" name="email" required value="<?= esc($searchEmail ?? '') ?>"
                           placeholder="nama@perusahaan.co.id"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600">
                </div>
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-purple-800 text-white font-bold inline-flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">search</span>
                    <span>Cek Status &amp; Balasan</span>
                </button>
            </form>

            <?php if (!empty($trackNotFound)): ?>
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
                    Tiket tidak ditemukan. Pastikan Nomor Tiket dan alamat Email sesuai dengan saat pengiriman.
                </div>
            <?php endif; ?>

            <?php if (!empty($trackedTicket)): ?>
                <?php
                    $stMeta = \App\Models\SupportTicketModel::getStatusMeta($trackedTicket['status'] ?? 'open');
                    $isClosed = (($trackedTicket['status'] ?? '') === 'closed');
                ?>
                <div class="pt-3 border-t border-slate-200 space-y-3">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-extrabold text-purple-800">#<?= esc($trackedTicket['ticket_number']) ?></span>
                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $stMeta['class'] ?>"><?= esc($stMeta['label']) ?></span>
                        </div>
                        <div class="font-bold text-slate-900"><?= esc($trackedTicket['subject']) ?></div>
                        <div class="text-[11px] text-slate-600 whitespace-pre-line"><?= esc($trackedTicket['description']) ?></div>
                        <div class="text-[10px] text-slate-400 font-mono">Dikirim: <?= date('d M Y H:i', strtotime($trackedTicket['created_at'])) ?></div>
                    </div>

                    <!-- Daftar Balasan -->
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        <?php if (empty($trackedTicket['replies'])): ?>
                            <p class="text-[11px] text-slate-400 italic text-center py-2">Menunggu tanggapan resmi dari Tim AkuAda...</p>
                        <?php else: ?>
                            <?php foreach ($trackedTicket['replies'] as $rep): ?>
                                <?php $isAdm = ($rep['sender_role'] === 'admin'); ?>
                                <div class="p-3 rounded-xl border text-xs space-y-1 <?= $isAdm ? 'bg-purple-50 border-purple-200' : 'bg-white border-slate-200' ?>">
                                    <div class="flex items-center justify-between gap-2">
                                        <strong class="<?= $isAdm ? 'text-purple-900' : 'text-slate-800' ?> text-[11px]">
                                            <?= esc($rep['sender_name']) ?>
                                            <?php if ($isAdm): ?>
                                                <span class="ml-1 px-1.5 py-0.5 rounded bg-purple-700 text-white text-[9px] uppercase">AkuAda</span>
                                            <?php endif; ?>
                                        </strong>
                                        <span class="text-[10px] text-slate-400 font-mono"><?= date('d/m H:i', strtotime($rep['created_at'])) ?></span>
                                    </div>
                                    <p class="text-[11px] text-slate-700 whitespace-pre-line"><?= esc($rep['message']) ?></p>
                                    <?php if (!empty($rep['attachment_path'])): ?>
                                        <a href="<?= base_url($rep['attachment_path']) ?>" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-bold text-purple-700 hover:underline">
                                            <span class="material-symbols-outlined text-[14px]">attach_file</span> Lampiran
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if (!$isClosed): ?>
                        <form action="<?= base_url('help-center/track/reply') ?>" method="POST" enctype="multipart/form-data" class="space-y-2 pt-2 border-t border-slate-100 text-xs">
                            <?= csrf_field() ?>
                            <input type="hidden" name="ticket_number" value="<?= esc($trackedTicket['ticket_number']) ?>">
                            <input type="hidden" name="requester_email" value="<?= esc($trackedTicket['requester_email']) ?>">
                            <textarea name="message" rows="2" required placeholder="Tulis balasan lanjutan Anda..."
                                      class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-purple-600 text-xs"></textarea>
                            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs cursor-pointer">
                                Kirim Balasan Lanjutan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FAQ Ringkas -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600">quiz</span>
            Pertanyaan yang Sering Diajukan (FAQ)
        </h2>
        <div class="divide-y divide-slate-100 text-xs">
            <div class="py-3.5 space-y-1">
                <strong class="text-slate-900 block">1. Bagaimana cara bertanya tentang stok, warna, bahan, atau desain custom suatu barang?</strong>
                <p class="text-slate-600 leading-relaxed">Buka halaman detail produk lalu klik tombol <strong>Chat Penjual</strong>, atau buka menu <strong>Live Chat</strong> pada halaman PO Anda untuk berkomunikasi langsung dengan Mitra Supplier (kontak pribadi &amp; tautan eksternal dilindungi sistem anti-bypass).</p>
            </div>
            <div class="py-3.5 space-y-1">
                <strong class="text-slate-900 block">2. Mengapa saya tidak bisa chat langsung ke Admin AkuAda di Live Chat?</strong>
                <p class="text-slate-600 leading-relaxed">Seperti marketplace resmi lainnya, Live Chat dikhususkan agar komunikasi pembelian antara Pembeli &amp; Penjual berjalan cepat dan tepat sasaran (dengan monitoring pasif oleh AkuAda). Seluruh masukan, pertanyaan pendaftaran, bantuan pembayaran/TOP, faktur pajak, dan komplain ke AkuAda dilayani terstruktur melalui <strong>Pusat Bantuan &amp; Tiket Resolusi</strong> di halaman ini agar tercatat dengan nomor tiket.</p>
            </div>
            <div class="py-3.5 space-y-1">
                <strong class="text-slate-900 block">3. Apakah saya bisa memberi saran atau masukan tanpa membuat PO dan tanpa login?</strong>
                <p class="text-slate-600 leading-relaxed">Bisa. Gunakan formulir <strong>Kirim Masukan, Saran, atau Pertanyaan Umum</strong> di halaman ini. Anda akan langsung mendapatkan Nomor Tiket untuk memantau balasan resmi dari Tim AkuAda.</p>
            </div>
            <div class="py-3.5 space-y-1">
                <strong class="text-slate-900 block">4. Mengapa pesan saya diblokir saat mengirim nomor HP/WA atau link di Live Chat?</strong>
                <p class="text-slate-600 leading-relaxed">Demi keamanan dana escrow, garansi barang, dan legalitas faktur pajak, sistem otomatis memblokir pembagian nomor telepon/WA, email, rekening pribadi, nama PIC pribadi, maupun tautan ke situs luar di dalam Live Chat.</p>
            </div>
        </div>
    </div>
</section>

<script>
    function selectPublicCategory(catKey) {
        const sel = document.getElementById('publicCategorySelect');
        if (sel) {
            for (let i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value === catKey) {
                    sel.value = catKey;
                    break;
                }
            }
        }
    }
</script>

<?= $this->endSection() ?>
