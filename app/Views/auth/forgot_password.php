<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>

<div class="min-h-screen w-full py-12 px-4 sm:px-6 bg-gradient-to-br from-slate-950 via-[#130d24] to-slate-950 flex items-center justify-center relative">
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-600/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl"></div>
    </div>

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-7 sm:p-8 relative z-10 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center mx-auto shadow-xs">
                <span class="material-symbols-outlined text-2xl">lock_reset</span>
            </div>
            <h1 class="text-xl font-black text-slate-900">Lupa Kata Sandi?</h1>
            <p class="text-xs text-slate-500 leading-relaxed">
                Masukkan alamat email akun perusahaan Anda yang terdaftar. Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi Anda (berlaku 60 menit).
            </p>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-2">
                <span class="material-symbols-outlined text-[18px] text-rose-600 shrink-0">error</span>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold space-y-2">
                <div class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-[18px] text-emerald-600 shrink-0">mark_email_read</span>
                    <span><?= esc(session()->getFlashdata('success')) ?></span>
                </div>
                <?php if (session()->getFlashdata('dev_reset_link')): ?>
                    <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-[11px] font-normal space-y-1">
                        <strong class="block font-bold">Mode Development (SMTP Lokal Belum Dikonfigurasi):</strong>
                        <a href="<?= esc(session()->getFlashdata('dev_reset_link')) ?>" class="text-purple-700 font-mono underline break-all">
                            <?= esc(session()->getFlashdata('dev_reset_link')) ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('auth/forgot-password') ?>" method="POST" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Email Akun Terdaftar</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                        <span class="material-symbols-outlined text-[18px]">mail</span>
                    </span>
                    <input type="email" name="email" required autofocus placeholder="nama@perusahaan.co.id"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 focus:ring-4 focus:ring-purple-100 transition text-slate-800 font-semibold">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-purple-700 via-indigo-600 to-blue-600 hover:opacity-95 text-white font-extrabold text-xs shadow-lg shadow-purple-600/25 flex items-center justify-center gap-2 transition">
                <span class="material-symbols-outlined text-[18px]">send</span>
                <span>Kirim Tautan Reset ke Email</span>
            </button>
        </form>

        <div class="pt-4 border-t border-slate-100 text-center text-xs">
            <a href="<?= base_url('auth/login') ?>" class="text-purple-700 hover:text-purple-900 font-bold inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Halaman Login</span>
            </a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
