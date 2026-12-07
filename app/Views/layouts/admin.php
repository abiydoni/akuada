<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php
$appName     = get_system_setting('app_name', 'AkuAda');
$adminBadges = get_portal_sidebar_badges('admin');
?>
<div class="min-h-screen flex flex-col bg-slate-100">

    <!-- Admin Top Navbar -->
    <header class="bg-slate-900 text-white border-b border-purple-900/60 sticky top-0 z-30 shadow-md print:hidden">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="<?= base_url('admin/dashboard') ?>" class="flex items-center gap-2.5 group">
                    <img src="<?= base_url('apple-touch-icon.png') ?>" alt="AkuAda" class="w-9 h-9 rounded-xl object-contain shadow-md shadow-purple-500/20 group-hover:scale-105 transition-transform">
                    <div class="flex items-center">
                        <span class="text-lg font-black tracking-tight text-white font-sans">
                            Aku<span class="text-purple-400">Ada</span><span class="text-pink-500 font-black">.</span>
                        </span>
                        <span class="text-purple-400 font-semibold text-xs tracking-wider uppercase px-2 py-0.5 rounded bg-purple-900/80 border border-purple-700/60 ml-2">Admin Platform</span>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-3">
                <a href="<?= base_url('admin/chat') ?>" class="text-xs text-purple-200 hover:text-white flex items-center gap-1.5 bg-purple-900/80 hover:bg-purple-800 px-3 py-1.5 rounded-lg border border-purple-700 font-bold transition shadow-xs relative">
                    <span class="material-symbols-outlined text-[16px] text-amber-400">visibility</span>
                    <span>Monitor Chat</span>
                </a>
                <a href="<?= base_url('admin/support-tickets') ?>" class="text-xs text-pink-200 hover:text-white flex items-center gap-1.5 bg-pink-950/80 hover:bg-pink-900 px-3 py-1.5 rounded-lg border border-pink-800 font-bold transition shadow-xs">
                    <span class="material-symbols-outlined text-[16px] text-pink-400">support_agent</span>
                    <span>Tiket Bantuan</span>
                </a>
                <a href="<?= base_url('/') ?>" class="text-xs text-slate-300 hover:text-white flex items-center gap-1 bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">
                    <span class="material-symbols-outlined text-[15px]">open_in_new</span> Lihat Marketplace
                </a>
                
                <div class="flex items-center gap-2.5 border-l border-slate-700 pl-4">
                    <img src="<?= esc(session('user_avatar') ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=128&q=80') ?>" class="w-8 h-8 rounded-full border border-purple-400 object-cover">
                    <div class="text-left hidden sm:block">
                        <span class="block text-xs font-bold text-white"><?= esc(session('user_name') ?? 'Superadmin') ?></span>
                        <span class="block text-[10px] text-purple-300">Administrator Utama</span>
                    </div>
                    <a href="<?= base_url('auth/logout') ?>" data-confirm="Apakah Anda yakin ingin keluar dari sesi akun Anda saat ini?" class="ml-1 px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/30 text-xs font-bold transition flex items-center gap-1" title="Keluar dari Portal Admin">
                        <span class="material-symbols-outlined text-[15px]">logout</span>
                        <span class="hidden md:inline">Keluar</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-grow flex flex-col md:flex-row gap-6">
        
        <!-- Admin Sidebar Navigation -->
        <aside class="w-full md:w-64 flex-shrink-0 print:hidden">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-5 sticky top-24">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Ringkasan & Analitik</span>
                    <nav class="mt-1.5 space-y-1">
                        <a href="<?= base_url('admin/dashboard') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= current_url() == base_url('admin/dashboard') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">dashboard</span> Dashboard Utama
                        </a>
                        <a href="<?= base_url('admin/chat') ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold <?= str_contains(current_url(), 'admin/chat') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-800 bg-purple-50/70 border border-purple-200/80 hover:bg-purple-100/80 text-purple-950' ?>">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[19px] text-purple-700">visibility</span>
                                <span>Monitoring Chat &amp; Log</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-md bg-amber-600 text-white text-[9px] font-black tracking-wider">WATCH</span>
                        </a>
                        <a href="<?= base_url('admin/support-tickets') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-bold <?= str_contains(current_url(), 'admin/support-tickets') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-800 bg-pink-50/70 border border-pink-200/80 hover:bg-pink-100/80 text-pink-950' ?>">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="material-symbols-outlined text-[19px] text-pink-600 shrink-0">support_agent</span>
                                <span class="truncate">Tiket Bantuan &amp; Resolusi</span>
                            </div>
                            <?php if (!empty($adminBadges['tickets'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['tickets'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/transactions') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/transactions') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">receipt_long</span>
                                <span class="truncate">Transaksi &amp; PO Masuk</span>
                            </div>
                            <?php if (!empty($adminBadges['orders'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['orders'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/returns') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/returns') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-rose-50 hover:text-rose-800' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">assignment_return</span>
                                <span class="truncate">Klaim Retur Barang</span>
                            </div>
                            <?php if (!empty($adminBadges['returns'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['returns'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/debts') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/debts') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">account_balance_wallet</span>
                                <span class="truncate">Hutang Piutang &amp; Aging</span>
                            </div>
                            <?php if (!empty($adminBadges['debts'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['debts'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/platform-revenue') ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/platform-revenue') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' ?>">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px]">query_stats</span>
                                <span>Kroscek Pendapatan</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-md text-[9px] font-black <?= str_contains(current_url(), 'admin/platform-revenue') ? 'bg-purple-800 text-white' : 'bg-emerald-100 text-emerald-800' ?>">NET</span>
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between px-3">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700">General Ledger & Keuangan</span>
                        <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 text-[9px] font-black">GL</span>
                    </div>
                    <nav class="mt-1.5 space-y-1">
                        <a href="<?= base_url('admin/accounting/coa') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/coa') || current_url() == base_url('admin/accounting') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">account_tree</span> Master COA
                        </a>
                        <a href="<?= base_url('admin/accounting/journals') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/journals') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">menu_book</span> Jurnal Umum
                        </a>
                        <a href="<?= base_url('admin/accounting/ledger') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/ledger') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">library_books</span> Buku Besar (GL)
                        </a>
                        <a href="<?= base_url('admin/accounting/cash-bank') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/cash-bank') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">account_balance</span> Buku Kas & Bank
                        </a>
                        <a href="<?= base_url('admin/accounting/trial-balance') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/trial-balance') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">balance</span> Neraca Saldo
                        </a>
                        <a href="<?= base_url('admin/accounting/income-statement') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/income-statement') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">monitoring</span> Laporan Laba Rugi (R/L)
                        </a>
                        <a href="<?= base_url('admin/accounting/balance-sheet') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/balance-sheet') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">analytics</span> Laporan Neraca
                        </a>
                        <a href="<?= base_url('admin/accounting/cash-flow') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/accounting/cash-flow') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">currency_exchange</span> Laporan Arus Kas
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Kelola Ekosistem B2B</span>
                    <nav class="mt-1.5 space-y-1">
                        <a href="<?= base_url('admin/vendors') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/vendors') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">store</span>
                                <span class="truncate">Verifikasi Mitra Vendor</span>
                            </div>
                            <?php if (!empty($adminBadges['vendors_pending'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['vendors_pending'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/buyers') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/buyers') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">corporate_fare</span>
                                <span class="truncate">Buyer &amp; Saldo Cashback</span>
                            </div>
                            <?php if (!empty($adminBadges['buyers_pending'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['buyers_pending'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/buyer-withdrawals') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/buyer-withdrawals') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">savings</span>
                                <span class="truncate">Pencairan Cashback Buyer</span>
                            </div>
                            <?php if (!empty($adminBadges['withdrawals'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['withdrawals'] ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('admin/products') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/products') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">inventory_2</span> Katalog & Master Barang
                        </a>
                        <a href="<?= base_url('admin/categories') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/categories') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">category</span> Master Kategori
                        </a>
                        <a href="<?= base_url('admin/rfqs') ?>" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/rfqs') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">request_quote</span>
                                <span class="truncate">Pengawasan RFQ</span>
                            </div>
                            <?php if (!empty($adminBadges['rfqs'])): ?>
                                <span class="shrink-0 whitespace-nowrap min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-black leading-none"><?= (int)$adminBadges['rfqs'] ?></span>
                            <?php endif; ?>
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Kelola Akun & Audit</span>
                    <nav class="mt-1.5 space-y-1">
                        <a href="<?= base_url('admin/users') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/users') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">manage_accounts</span> Manajemen Pengguna
                        </a>
                        <a href="<?= base_url('admin/status-logs') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/status-logs') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">history</span> Log Status Pesanan
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-3">Konfigurasi Terpusat</span>
                    <nav class="mt-1.5 space-y-1">
                        <a href="<?= base_url('admin/settings') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold <?= str_contains(current_url(), 'admin/settings') ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' ?>">
                            <span class="material-symbols-outlined text-[18px]">tune</span> Pengaturan Sistem & Pajak
                        </a>
                    </nav>
                </div>
            </div>
        </aside>

        <!-- Admin Content Area -->
        <section class="flex-1 min-w-0">
            <?= $this->renderSection('admin_content') ?>
        </section>

    </div>
</div>
<?= $this->endSection() ?>
