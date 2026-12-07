<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php
$vendorCompanyId = (int)(session('company_id') ?: 0);
$vendorBadges    = get_portal_sidebar_badges('vendor', $vendorCompanyId);
?>
<div class="min-h-screen flex flex-col bg-slate-100">

    <!-- Vendor Top Navbar -->
    <header class="bg-slate-900 text-white border-b border-blue-900/60 sticky top-0 z-30 shadow-md">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="<?= base_url('vendor/dashboard') ?>" class="flex items-center gap-2.5 group">
                    <img src="<?= base_url('apple-touch-icon.png') ?>" alt="AkuAda" class="w-9 h-9 rounded-xl object-contain shadow-md shadow-blue-500/20 group-hover:scale-105 transition-transform">
                    <div class="flex items-center">
                        <span class="text-lg font-black tracking-tight text-white font-sans">
                            Aku<span class="text-blue-400">Ada</span><span class="text-pink-500 font-black">.</span>
                        </span>
                        <span class="text-blue-400 font-semibold text-xs tracking-wider uppercase px-2 py-0.5 rounded bg-blue-950/80 border border-blue-800/60 ml-2">Portal Vendor</span>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-4">
                <a href="<?= base_url('vendor/chat') ?>" class="portal-top-chat text-xs text-blue-200 hover:text-white flex items-center gap-1.5 bg-blue-950/80 hover:bg-blue-900 px-3 py-1.5 rounded-lg border border-blue-800 font-bold transition shadow-xs relative"><span class="material-symbols-outlined text-[16px] text-blue-400">forum</span><span>Chat Pembeli</span><span id="globalChatUnreadBadge" class="hidden px-1.5 py-0.2 rounded-full bg-rose-500 text-white text-[9px] font-black animate-pulse">0</span></a>
                <a href="<?= base_url('vendor/help-center') ?>" class="text-xs text-purple-200 hover:text-white flex items-center gap-1 bg-purple-950/80 hover:bg-purple-900 px-3 py-1.5 rounded-lg border border-purple-800 font-bold transition">
                    <span class="material-symbols-outlined text-[15px] text-purple-300">support_agent</span> Pusat Bantuan
                </a>
                <a href="<?= base_url('/') ?>" class="text-xs text-slate-300 hover:text-white flex items-center gap-1 bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">
                    <span class="material-symbols-outlined text-[15px]">open_in_new</span> Lihat Marketplace
                </a>
                
                <div class="flex items-center gap-2.5 border-l border-slate-700 pl-4">
                    <img src="<?= esc(session('user_avatar') ?? 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=128&q=80') ?>" class="w-8 h-8 rounded-full border border-blue-400 object-cover">
                    <div class="text-left hidden sm:block">
                        <span class="block text-xs font-bold text-white"><?= esc(session('user_name') ?? 'Mitra Supplier') ?></span>
                        <span class="block text-[10px] text-blue-300"><?= esc(session('company_name') ?? 'PT Mitra Office') ?></span>
                    </div>
                    <a href="<?= base_url('auth/logout') ?>" data-confirm="Apakah Anda yakin ingin keluar dari sesi akun Anda saat ini?" class="ml-1 px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/30 text-xs font-bold transition flex items-center gap-1" title="Keluar dari Portal Vendor">
                        <span class="material-symbols-outlined text-[15px]">logout</span>
                        <span class="hidden md:inline">Keluar</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-grow flex flex-col md:flex-row gap-6">
        
        <!-- Vendor Sidebar Navigation -->
        <aside class="w-full md:w-64 flex-shrink-0">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-6 sticky top-24">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Operasional Vendor</span>
                    <nav class="mt-2 space-y-1">
                        <a href="<?= base_url('vendor/dashboard') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= current_url() == base_url('vendor/dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">space_dashboard</span> Ringkasan Penjualan
                        </a>
                        <a href="<?= base_url('vendor/chat') ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold <?= str_contains(current_url(), 'vendor/chat') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-800 bg-blue-50/70 border border-blue-200/80 hover:bg-blue-100/80 text-blue-950' ?>">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[19px] text-blue-700">forum</span>
                                <span>Live Chat Pembeli</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span id="sidebarChatUnreadBadge" class="chat-unread-badge hidden px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[9px] font-black tracking-wider animate-pulse">0</span>
                                <span class="px-1.5 py-0.2 rounded-md bg-blue-600 text-white text-[9px] font-black tracking-wider">LIVE</span>
                            </div>
                        </a>
                        <a href="<?= base_url('vendor/help-center') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/help-center') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-800' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">support_agent</span>
                                <span class="truncate">Pusat Bantuan &amp; Tiket</span>
                            </div>
                            <?php if (!empty($vendorBadges['tickets'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['tickets'] ?></span>
                            <?php else: ?>
                                <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[9px] font-bold leading-none <?= str_contains(current_url(), 'vendor/help-center') ? 'bg-purple-800 text-white' : 'bg-purple-100 text-purple-700' ?>">CARE</span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('vendor/orders') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/orders') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">local_shipping</span>
                                <span class="truncate">Pesanan PO &amp; BAST</span>
                            </div>
                            <?php if (!empty($vendorBadges['orders'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['orders'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('vendor/returns') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/returns') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-rose-50 hover:text-rose-800' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">assignment_return</span>
                                <span class="truncate">Klaim Retur Barang</span>
                            </div>
                            <?php if (!empty($vendorBadges['returns'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['returns'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('vendor/deliveries') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/deliveries') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">two_wheeler</span>
                                <span class="truncate">Pengiriman Kurir HP</span>
                            </div>
                            <?php if (!empty($vendorBadges['deliveries'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['deliveries'] ?></span>
                            <?php else: ?>
                                <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[9px] font-bold leading-none <?= str_contains(current_url(), 'vendor/deliveries') ? 'bg-blue-700 text-white' : 'bg-emerald-100 text-emerald-800' ?>">OTW</span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('vendor/settlements') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/settlements') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">payments</span>
                                <span class="truncate">Piutang &amp; Pencairan Dana</span>
                            </div>
                            <?php if (!empty($vendorBadges['settlements'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['settlements'] ?></span>
                            <?php endif; ?>
                        </a>

                        <a href="<?= base_url('vendor/rfqs') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/rfqs') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">price_change</span>
                                <span class="truncate">Minta Nego &amp; RFQ</span>
                            </div>
                            <?php if (!empty($vendorBadges['rfqs'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$vendorBadges['rfqs'] ?></span>
                            <?php endif; ?>
                        </a>
                    </nav>
                </div>

                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Katalog B2B</span>
                    <nav class="mt-2 space-y-1">
                        <a href="<?= base_url('vendor/products') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= current_url() == base_url('vendor/products') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">inventory</span> Daftar Produk Saya
                        </a>
                        <a href="<?= base_url('vendor/products/new') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= current_url() == base_url('vendor/products/new') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">add_box</span> Tambah Barang Baru
                        </a>
                    </nav>
                </div>

                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Identitas Bisnis</span>
                    <nav class="mt-2 space-y-1">
                        <a href="<?= base_url('vendor/contract') ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/contract') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px]">gavel</span>
                                <span>Kontrak PKS & Benefit</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-black">PKS</span>
                        </a>
                        <a href="<?= base_url('vendor/company-profile') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'vendor/company-profile') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">badge</span> Legalitas & NPWP Vendor
                        </a>
                    </nav>
                </div>
            </div>
        </aside>

        <!-- Vendor Content Area -->
        <section class="flex-1 min-w-0">
            <?= $this->renderSection('vendor_content') ?>
        </section>

    </div>
</div>
<?= $this->endSection() ?>
