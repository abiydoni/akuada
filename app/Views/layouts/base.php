<!DOCTYPE html>
<html lang="id" class="min-h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'AkuAda - B2B Marketplace & E-Procurement Perusahaan') ?></title>
    
    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url('favicon-16x16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('apple-touch-icon.png') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="manifest" href="<?= base_url('site.webmanifest') ?>">
    <meta name="theme-color" content="#7c3aed">

    <!-- Critical Inline CSS: Skeleton Loading Screen & Anti-FOUC (Render di ms ke-0 sebelum CDN) -->
    <style id="akuada-skeleton-critical">
        html:not(.akuada-ready) body {
            overflow: hidden !important;
        }
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            overflow: hidden;
            white-space: nowrap;
            line-height: 1;
            vertical-align: middle;
        }
        html:not(.akuada-icons-ready) .material-symbols-outlined {
            visibility: hidden !important;
        }
        #akuada-skeleton-loader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            opacity: 1;
            transition: opacity 0.25s ease-out;
            pointer-events: all;
        }
        #akuada-skeleton-loader.akuada-skeleton-hide {
            opacity: 0;
            pointer-events: none;
        }
        @keyframes akuadaShimmer {
            0%   { background-position: -600px 0; }
            100% { background-position: 600px 0; }
        }
        .ak-shimmer {
            background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
            background-size: 1200px 100%;
            animation: akuadaShimmer 1.35s infinite linear;
            border-radius: 10px;
        }
        .ak-sk-nav {
            height: 64px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            gap: 16px;
            flex-shrink: 0;
        }
        .ak-sk-body {
            max-width: 1280px;
            width: 100%;
            margin: 24px auto;
            padding: 0 20px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .ak-sk-hero {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .ak-sk-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }
        @media (max-width: 1024px) {
            .ak-sk-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .ak-sk-grid { grid-template-columns: 1fr; }
        }
        .ak-sk-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        @media print {
            #akuada-skeleton-loader { display: none !important; }
        }
    </style>
    
    <!-- Modern Typography: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Google Material Symbols Icons (ringan + display=block agar tidak muncul teks mentah) -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0&display=block" />
    
    <!-- Tailwind CSS with Custom Brand Configuration -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        akuada: {
                            purple: {
                                50: '#f5f3ff',
                                100: '#ede9fe',
                                200: '#ddd6fe',
                                300: '#c4b5fd',
                                400: '#a78bfa',
                                500: '#8b5cf6',
                                600: '#7c3aed',
                                700: '#6d28d9',
                                800: '#5b21b6',
                                900: '#4c1d95',
                            },
                            blue: {
                                50: '#eff6ff',
                                100: '#dbeafe',
                                200: '#bfdbfe',
                                300: '#93c5fd',
                                400: '#60a5fa',
                                500: '#3b82f6',
                                600: '#2563eb',
                                700: '#1d4ed8',
                                800: '#1e40af',
                                900: '#1e3a8a',
                            },
                            pink: {
                                50: '#fdf2f8',
                                100: '#fce7f3',
                                200: '#fbcfe8',
                                300: '#f9a8d4',
                                400: '#f472b6',
                                500: '#ec4899',
                                600: '#db2777',
                                700: '#be185d',
                                800: '#9d174d',
                                900: '#831843',
                            }
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Centralized AkuAda Design System Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('css/akuada-theme.css?v=' . filemtime(FCPATH . 'css/akuada-theme.css')) ?>">
    <script src="<?= base_url('js/akuada-swal.js?v=' . filemtime(FCPATH . 'js/akuada-swal.js')) ?>"></script>
    <script src="<?= base_url('js/akuada-realtime.js?v=' . filemtime(FCPATH . 'js/akuada-realtime.js')) ?>"></script>
</head>
<body class="min-h-screen flex flex-col font-sans antialiased text-slate-800 bg-slate-50 selection:bg-pink-500 selection:text-white overflow-x-hidden">

    <!-- Global Skeleton Loading Screen (Muncul instan sebelum Tailwind & Icon Font siap) -->
    <div id="akuada-skeleton-loader" aria-hidden="true">
        <div class="ak-sk-nav">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="ak-shimmer" style="width:36px;height:36px;border-radius:10px;"></div>
                <div class="ak-shimmer" style="width:110px;height:20px;"></div>
            </div>
            <div class="ak-shimmer" style="flex:1;max-width:460px;height:38px;border-radius:12px;"></div>
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="ak-shimmer" style="width:36px;height:36px;border-radius:10px;"></div>
                <div class="ak-shimmer" style="width:92px;height:36px;border-radius:10px;"></div>
            </div>
        </div>
        <div class="ak-sk-body">
            <div class="ak-sk-hero">
                <div class="ak-shimmer" style="width:180px;height:18px;"></div>
                <div class="ak-shimmer" style="width:65%;height:30px;"></div>
                <div class="ak-shimmer" style="width:45%;height:16px;"></div>
            </div>
            <div class="ak-sk-grid">
                <?php for ($sk = 0; $sk < 8; $sk++): ?>
                    <div class="ak-sk-card">
                        <div class="ak-shimmer" style="width:100%;height:130px;border-radius:12px;"></div>
                        <div class="ak-shimmer" style="width:82%;height:15px;"></div>
                        <div class="ak-shimmer" style="width:55%;height:13px;"></div>
                        <div class="ak-shimmer" style="width:100%;height:32px;border-radius:10px;margin-top:4px;"></div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <script>
        (function() {
            var revealed = false;
            function markIconsReady() {
                document.documentElement.classList.add('akuada-icons-ready');
            }
            function revealPage() {
                if (revealed) return;
                revealed = true;
                document.documentElement.classList.add('akuada-ready');
                var loader = document.getElementById('akuada-skeleton-loader');
                if (loader) {
                    loader.classList.add('akuada-skeleton-hide');
                    setTimeout(function() {
                        if (loader && loader.parentNode) loader.style.display = 'none';
                    }, 260);
                }
            }

            // Batas aman maksimal skeleton 2.8 detik; ikon tetap disembunyikan sampai font ikon benar-benar siap
            var fallbackTimer = setTimeout(revealPage, 2800);

            function waitAssetsAndReveal() {
                if (document.fonts && document.fonts.load) {
                    Promise.all([
                        document.fonts.load('24px "Material Symbols Outlined"'),
                        document.fonts.ready
                    ]).then(function() {
                        markIconsReady();
                        requestAnimationFrame(function() {
                            clearTimeout(fallbackTimer);
                            revealPage();
                        });
                    }).catch(function() {
                        markIconsReady();
                        revealPage();
                    });
                } else {
                    markIconsReady();
                    clearTimeout(fallbackTimer);
                    revealPage();
                }
            }

            // Jika fallbackTimer memicu reveal lebih dulu, ikon tetap akan muncul otomatis tepat saat font selesai dimuat
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"').then(markIconsReady).catch(markIconsReady);
            }

            if (document.readyState === 'complete') {
                waitAssetsAndReveal();
            } else {
                window.addEventListener('load', waitAssetsAndReveal, { once: true });
            }

            // Pastikan tombol Back/Forward browser (bfcache) tidak tertahan di skeleton
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) {
                    markIconsReady();
                    revealPage();
                }
            });
        })();
    </script>

    <!-- Main View Content -->
    <?= $this->renderSection('content') ?>

    <!-- Flash message automatic SweetAlert handler -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (session()->getFlashdata('success')): ?>
                <?php 
                    $successMsg = (string)session()->getFlashdata('success');
                    $isLong = mb_strlen($successMsg) > 120;
                ?>
                <?php if ($isLong): ?>
                    AkuAdaAlert.success('Berhasil!', '<?= addslashes($successMsg) ?>');
                <?php else: ?>
                    AkuAdaAlert.toast('success', '<?= addslashes($successMsg) ?>');
                <?php endif; ?>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                AkuAdaAlert.error('Perhatian!', '<?= addslashes(session()->getFlashdata('error')) ?>');
            <?php endif; ?>
            <?php if (session()->getFlashdata('warning')): ?>
                AkuAdaAlert.warning('Peringatan', '<?= addslashes(session()->getFlashdata('warning')) ?>');
            <?php endif; ?>
            <?php if (session()->getFlashdata('info')): ?>
                AkuAdaAlert.toast('info', '<?= addslashes(session()->getFlashdata('info')) ?>');
            <?php endif; ?>
            <?php if (session()->getFlashdata('toast')): ?>
                AkuAdaAlert.toast('success', '<?= addslashes(session()->getFlashdata('toast')) ?>');
            <?php endif; ?>
        });
    </script>
    <!-- Global CSRF Auto-Injector for all POST forms -->
    <script>
        (function() {
            function autoInjectCsrf() {
                const tokenName = '<?= csrf_token() ?>';
                const tokenHash = '<?= csrf_hash() ?>';
                document.querySelectorAll('form').forEach(function(form) {
                    const method = (form.getAttribute('method') || '').toUpperCase();
                    if (method === 'POST') {
                        let input = form.querySelector('input[name="' + tokenName + '"]');
                        if (!input) {
                            input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = tokenName;
                            form.prepend(input);
                        }
                        input.value = tokenHash;
                    }
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', autoInjectCsrf);
            } else {
                autoInjectCsrf();
            }
            // Re-inject on any dynamic modal or form show
            document.addEventListener('click', function() { setTimeout(autoInjectCsrf, 50); });
        })();
    </script>
</body>
</html>
