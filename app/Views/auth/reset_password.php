<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>

<div class="min-h-screen w-full py-12 px-4 sm:px-6 bg-gradient-to-br from-slate-950 via-[#130d24] to-slate-950 flex items-center justify-center relative">
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-600/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-emerald-600/15 rounded-full blur-3xl"></div>
    </div>

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-7 sm:p-8 relative z-10 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto shadow-xs">
                <span class="material-symbols-outlined text-2xl">vpn_key</span>
            </div>
            <h1 class="text-xl font-black text-slate-900">Atur Ulang Kata Sandi</h1>
            <p class="text-xs text-slate-500">
                Masukkan kata sandi baru untuk akun <strong class="text-slate-800"><?= esc($email ?? '') ?></strong>.
            </p>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-2">
                <span class="material-symbols-outlined text-[18px] text-rose-600 shrink-0">error</span>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('auth/reset-password') ?>" method="POST" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= esc($token ?? '') ?>">

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Kata Sandi Baru (Minimal 6 karakter)</label>
                <input type="password" name="password" required minlength="6" placeholder="Masukkan kata sandi baru"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 focus:ring-4 focus:ring-purple-100 transition text-slate-800 font-mono">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Ulangi Kata Sandi Baru</label>
                <input type="password" name="password_confirm" required minlength="6" placeholder="Ketik ulang kata sandi baru"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-purple-600 focus:ring-4 focus:ring-purple-100 transition text-slate-800 font-mono">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:opacity-95 text-white font-extrabold text-xs shadow-lg shadow-emerald-600/25 flex items-center justify-center gap-2 transition">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>Simpan Kata Sandi Baru</span>
            </button>
        </form>

        <div class="pt-4 border-t border-slate-100 text-center text-xs">
            <a href="<?= base_url('auth/login') ?>" class="text-slate-500 hover:text-purple-700 font-bold inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Halaman Login</span>
            </a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
