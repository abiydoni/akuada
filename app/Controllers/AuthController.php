<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\CompanyModel;

class AuthController extends BaseController
{
    /**
     * Role Switcher / Bypass (Dinonaktifkan demi keamanan dan kepatuhan autentikasi)
     */
    public function switchRole(string $role)
    {
        session()->setFlashdata('error', 'Akses bypass login dinonaktifkan. Silakan masuk menggunakan akun resmi.');
        return redirect()->to('/auth/login');
    }

    /**
     * Login Page
     */
    public function login()
    {
        // Jika sudah login resmi, arahkan ke dashboard / marketplace yang sesuai
        if (session('is_logged_in') && session('user_id') && session('user_role')) {
            $role = session('user_role');
            if ($role === 'admin') return redirect()->to('/admin/dashboard');
            if ($role === 'vendor') return redirect()->to('/vendor/dashboard');
            return redirect()->to('/'); // Khusus buyer kembali ke halaman marketplace
        }

        $captchaNonce = bin2hex(random_bytes(16));
        $captchaTime  = time();
        $captchaSecret = config('App')->appTimezone ?? 'akuada_captcha_salt_2026';
        $captchaHash  = hash_hmac('sha256', $captchaNonce . '|' . $captchaTime, $captchaSecret);

        session()->set('login_captcha_challenge', [
            'nonce' => $captchaNonce,
            'time'  => $captchaTime,
            'hash'  => $captchaHash,
        ]);

        return view('auth/login', [
            'title'       => 'Masuk Akun Perusahaan - AkuAda B2B',
            'captchaHash' => $captchaHash,
        ]);
    }

    /**
     * Process Login
     */
    public function processLogin()
    {
        $email = trim((string)$this->request->getPost('email'));
        $password = (string)$this->request->getPost('password');
        $captchaToken = (string)$this->request->getPost('captcha_token');
        $honeypot = (string)$this->request->getPost('auth_security_guard_hp');

        // 1. Anti-bot honeypot check
        if (!empty($honeypot)) {
            session()->setFlashdata('error', 'Aktivitas otomatis (bot) terdeteksi. Permintaan login ditolak.');
            return redirect()->back();
        }

        // 2. 1-Click Captcha validation
        $challenge = session('login_captcha_challenge');
        if (empty($captchaToken) || empty($challenge) || !hash_equals($challenge['hash'], $captchaToken)) {
            session()->setFlashdata('error', 'Silakan klik centang verifikasi keamanan "Saya bukan robot" terlebih dahulu.');
            return redirect()->back()->withInput();
        }

        // 3. Expire after 15 minutes
        if (time() - $challenge['time'] > 900) {
            session()->setFlashdata('error', 'Sesi verifikasi keamanan telah kedaluwarsa. Silakan ulangi centang "Saya bukan robot".');
            return redirect()->back()->withInput();
        }

        if (empty($email) || empty($password)) {
            session()->setFlashdata('error', 'Silakan masukkan email dan kata sandi Anda.');
            return redirect()->back()->withInput();
        }

        // 4. Rate-limiting anti brute-force (maks 5 percobaan per menit per IP + email)
        $throttler = \Config\Services::throttler();
        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($email));
        if ($throttler->check($throttleKey, 5, MINUTE) === false) {
            session()->setFlashdata('error', 'Terlalu banyak percobaan login gagal. Demi keamanan akun, silakan tunggu 1 menit sebelum mencoba kembali.');
            return redirect()->back()->withInput();
        }

        $userModel = new UserModel();
        $user = $userModel->select('users.*, companies.company_name, companies.legal_type, companies.npwp, companies.nib, companies.commission_rate, companies.credit_limit_top, companies.credit_used_top')
                          ->join('companies', 'companies.id = users.company_id', 'left')
                          ->where('users.email', $email)
                          ->first();

        if ($user && password_verify($password, $user['password'])) {
            if (($user['status'] ?? 'active') !== 'active') {
                session()->setFlashdata('error', 'Akun Anda sedang ditangguhkan atau nonaktif. Silakan hubungi Administrator.');
                return redirect()->back();
            }

            // Regenerasi ID sesi (hapus sesi tamu lama) untuk mencegah session fixation & bentrok cookie
            session()->regenerate(true);

            session()->set([
                'is_logged_in'     => true,
                'role'             => $user['role'],
                'user_id'          => (int)$user['id'],
                'user_name'        => $user['name'],
                'user_email'       => $user['email'],
                'user_role'        => $user['role'],
                'user_avatar'      => $user['avatar'] ?? null,
                'company_id'       => (int)($user['company_id'] ?? 0),
                'company_name'     => $user['company_name'] ?? null,
                'company_legal'    => $user['legal_type'] ?? 'PT',
                'company_npwp'     => $user['npwp'] ?? null,
                'commission_rate'  => (float)($user['commission_rate'] ?? 2.50),
                'credit_limit_top' => (float)($user['credit_limit_top'] ?? 0),
                'credit_used_top'  => (float)($user['credit_used_top'] ?? 0),
            ]);

            session()->setFlashdata('success', 'Selamat datang kembali di AkuAda, ' . $user['name'] . '!');

            if ($user['role'] === 'admin') return redirect()->to('/admin/dashboard');
            if ($user['role'] === 'vendor') return redirect()->to('/vendor/dashboard');
            
            // Khusus buyer (customer), kembali ke halaman marketplace (bukan ke dashboard)
            return redirect()->to('/');
        }

        session()->setFlashdata('error', 'Email atau kata sandi tidak cocok. Silakan periksa kembali.');
        return redirect()->back()->withInput();
    }

    /**
     * Registration Page for Corporate Buyer
     */
    public function register()
    {
        return view('auth/register', [
            'title' => 'Pendaftaran Akun Bisnis / Perusahaan - AkuAda B2B'
        ]);
    }

    /**
     * Process Registration for Corporate Buyer
     */
    public function processRegister()
    {
        $companyName     = trim((string)$this->request->getPost('company_name'));
        $legalType       = $this->request->getPost('legal_type') ?: 'PT';
        $npwp            = trim((string)$this->request->getPost('npwp'));
        $nib             = trim((string)$this->request->getPost('nib'));
        $businessField   = trim((string)$this->request->getPost('business_field'));
        $phone           = trim((string)$this->request->getPost('phone'));
        $website         = trim((string)$this->request->getPost('website'));
        $address         = trim((string)$this->request->getPost('address'));
        $city            = trim((string)$this->request->getPost('city'));
        $province        = trim((string)$this->request->getPost('province'));

        $picName         = trim((string)$this->request->getPost('pic_name'));
        $position        = trim((string)$this->request->getPost('position')) ?: 'Procurement Manager';
        $picPhone        = trim((string)$this->request->getPost('pic_phone'));
        $email           = strtolower(trim((string)$this->request->getPost('email')));
        $password        = (string)$this->request->getPost('password');
        $passwordConfirm = (string)$this->request->getPost('password_confirm');

        // 1. Basic validation
        if (empty($companyName) || empty($npwp) || empty($nib) || empty($address) || empty($city) || empty($province) || empty($picName) || empty($email) || empty($picPhone) || empty($password)) {
            session()->setFlashdata('error', 'Mohon lengkapi seluruh kolom formulir bertanda bintang (*).');
            return redirect()->back()->withInput();
        }

        if (strlen($password) < 6) {
            session()->setFlashdata('error', 'Kata sandi minimal 6 karakter demi keamanan akun perusahaan.');
            return redirect()->back()->withInput();
        }

        if ($password !== $passwordConfirm) {
            session()->setFlashdata('error', 'Konfirmasi kata sandi tidak cocok. Mohon ulangi pengetikan sandi.');
            return redirect()->back()->withInput();
        }

        $userModel = new UserModel();
        $existingUser = $userModel->where('email', $email)->first();
        if ($existingUser) {
            session()->setFlashdata('error', 'Email ' . $email . ' sudah terdaftar dalam sistem. Silakan gunakan email lain atau masuk ke akun Anda.');
            return redirect()->back()->withInput();
        }

        // 2. Validate mandatory uploaded files (NPWP, NIB, Deed, ID Card)
        $npwpFile   = $this->request->getFile('npwp_file');
        $nibFile    = $this->request->getFile('nib_file');
        $deedFile   = $this->request->getFile('deed_file');
        $idCardFile = $this->request->getFile('id_card_file');
        $sppkpFile  = $this->request->getFile('sppkp_file');

        if (!$npwpFile || !$npwpFile->isValid()) {
            session()->setFlashdata('error', 'Berkas NPWP Perusahaan / SKT Pajak wajib diunggah.');
            return redirect()->back()->withInput();
        }

        if (!$nibFile || !$nibFile->isValid()) {
            session()->setFlashdata('error', 'Berkas NIB (Nomor Induk Berusaha) OSS wajib diunggah.');
            return redirect()->back()->withInput();
        }

        if (!$deedFile || !$deedFile->isValid()) {
            session()->setFlashdata('error', 'Berkas Akta Pendirian / SK Kemenkumham wajib diunggah.');
            return redirect()->back()->withInput();
        }

        if (!$idCardFile || !$idCardFile->isValid()) {
            session()->setFlashdata('error', 'Foto/Scan KTP PIC Penanggung Jawab wajib diunggah.');
            return redirect()->back()->withInput();
        }

        // 3. Process Uploads
        $slug = url_title($companyName, '-', true);
        $npwpPath   = $this->saveBuyerDocument($npwpFile, 'npwp', $slug);
        $nibPath    = $this->saveBuyerDocument($nibFile, 'nib', $slug);
        $deedPath   = $this->saveBuyerDocument($deedFile, 'akta', $slug);
        $idCardPath = $this->saveBuyerDocument($idCardFile, 'ktp', $slug);
        $sppkpPath  = ($sppkpFile && $sppkpFile->isValid()) ? $this->saveBuyerDocument($sppkpFile, 'sppkp', $slug) : null;

        if (!$npwpPath || !$nibPath || !$deedPath || !$idCardPath) {
            session()->setFlashdata('error', 'Format berkas dokumen harus berformat PDF, JPG, JPEG, atau PNG dengan ukuran maksimal 5MB.');
            return redirect()->back()->withInput();
        }

        $now = date('Y-m-d H:i:s');
        $db = \Config\Database::connect();
        $db->transStart();

        // 4. Insert Company
        $companyModel = new CompanyModel();
        $companyId = $companyModel->insert([
            'type'             => 'buyer',
            'company_name'     => $companyName,
            'legal_type'       => $legalType,
            'npwp'             => $npwp,
            'nib'              => $nib,
            'business_field'   => $businessField ?: 'Perdagangan Umum & Jasa',
            'address'          => $address,
            'city'             => $city,
            'province'         => $province,
            'phone'            => $phone ?: $picPhone,
            'website'          => $website,
            'email'            => $email,
            'pic_name'         => $picName,
            'pic_phone'        => $picPhone,
            'pic_email'        => $email,
            'credit_limit_top' => 0.00,        // Kredit TOP 0 hingga diverifikasi admin
            'credit_used_top'  => 0.00,
            'cashback_balance' => 0.00,
            'cashback_rate'    => null,        // Default sistem
            'commission_rate'  => 0.00,
            'is_verified'      => 0,           // Status Belum Terverifikasi (Pending Review Legalitas)
            'npwp_file'        => $npwpPath,
            'nib_file'         => $nibPath,
            'deed_file'        => $deedPath,
            'id_card_file'     => $idCardPath,
            'sppkp_file'       => $sppkpPath,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        // 5. Insert User
        $userModel->insert([
            'name'       => $picName . ' (' . $companyName . ')',
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'role'       => 'customer',
            'phone'      => $picPhone,
            'company_id' => $companyId,
            'position'   => $position,
            'avatar'     => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=200&q=80',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            session()->setFlashdata('error', 'Terjadi kesalahan sistem saat menyimpan pendaftaran. Silakan coba kembali.');
            return redirect()->back()->withInput();
        }

        session()->setFlashdata('success', 'Pendaftaran Berhasil! Dokumen legalitas (NPWP, NIB, Akta & KTP) perusahaan ' . $companyName . ' telah berhasil diunggah. Akun Anda sedang dalam antrean verifikasi tim Compliance AkuAda. Silakan masuk ke portal.');
        return redirect()->to('/auth/login');
    }

    /**
     * Helper to safely encrypt & store uploaded buyer KYB documents outside public/ (AES-256)
     */
    private function saveBuyerDocument($file, string $prefix, string $companySlug): ?string
    {
        $safeSlug = preg_replace('/[^a-z0-9_-]/i', '_', substr($companySlug, 0, 25)) ?: 'reg';
        return save_encrypted_kyb_document($file, 'reg_' . $safeSlug, $prefix, 5);
    }

    /**
     * Halaman Lupa Kata Sandi
     */
    public function forgotPassword()
    {
        return view('auth/forgot_password', [
            'title' => 'Lupa Kata Sandi - AkuAda B2B',
        ]);
    }

    /**
     * Proses Permintaan Reset Kata Sandi & Kirim Notifikasi Email
     */
    public function sendResetLink()
    {
        $email = strtolower(trim((string)$this->request->getPost('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            session()->setFlashdata('error', 'Mohon masukkan alamat email yang valid.');
            return redirect()->back();
        }

        $userModel = new UserModel();
        $user = $userModel->where('email', $email)->first();

        // Pesan generik agar tidak membocorkan apakah email terdaftar (anti user-enumeration)
        $genericMsg = 'Jika alamat email terdaftar dan aktif, tautan pengaturan ulang kata sandi telah dikirimkan ke kotak masuk email Anda (berlaku 60 menit).';

        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            session()->setFlashdata('success', $genericMsg);
            return redirect()->to('/auth/forgot-password');
        }

        $resetModel = new \App\Models\PasswordResetModel();
        $rawToken   = $resetModel->createToken($email, (string)$this->request->getIPAddress());
        $resetUrl   = base_url('auth/reset-password/' . $rawToken);
        $appName    = get_system_setting('app_name', 'AkuAda');
        $fromEmail  = config('Email')->fromEmail ?: get_system_setting('contact_email', 'no-reply@akuada.co.id');
        $fromName   = config('Email')->fromName ?: ($appName . ' B2B Security');

        $htmlBody = '
            <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:16px;color:#0f172a;">
                <h2 style="margin:0 0 8px;color:#6d28d9;">Reset Kata Sandi — ' . esc($appName) . '</h2>
                <p style="font-size:13px;color:#475569;line-height:1.6;">
                    Halo <strong>' . esc($user['name'] ?? 'Pengguna') . '</strong>,<br>
                    Kami menerima permintaan pengaturan ulang kata sandi untuk akun Anda (<strong>' . esc($email) . '</strong>).
                </p>
                <div style="margin:24px 0;text-align:center;">
                    <a href="' . esc($resetUrl) . '" style="display:inline-block;padding:12px 24px;background:#6d28d9;color:#ffffff;text-decoration:none;border-radius:10px;font-weight:bold;font-size:13px;">
                        Atur Ulang Kata Sandi Sekarang
                    </a>
                </div>
                <p style="font-size:12px;color:#64748b;line-height:1.6;">
                    Tautan ini hanya berlaku selama <strong>60 menit</strong> dan hanya dapat digunakan satu kali.<br>
                    Jika tombol di atas tidak berfungsi, salin tautan berikut ke browser Anda:<br>
                    <a href="' . esc($resetUrl) . '" style="color:#6d28d9;word-break:break-all;">' . esc($resetUrl) . '</a>
                </p>
                <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">
                <p style="font-size:11px;color:#94a3b8;">
                    Jika Anda tidak merasa meminta reset kata sandi, abaikan email ini. Kata sandi akun Anda tetap aman.
                </p>
            </div>
        ';

        $sent = false;
        try {
            $mailer = \Config\Services::email();
            $mailer->setFrom($fromEmail, $fromName);
            $mailer->setTo($email);
            $mailer->setSubject('[' . $appName . '] Tautan Atur Ulang Kata Sandi');
            $mailer->setMailType('html');
            $mailer->setMessage($htmlBody);
            $sent = (bool)$mailer->send(false);
            if (!$sent) {
                log_message('warning', 'Password reset email failed for {email}: {debug}', [
                    'email' => $email,
                    'debug' => strip_tags((string)$mailer->printDebugger(['headers'])),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Password reset email exception: ' . $e->getMessage());
        }

        if (!$sent && ENVIRONMENT === 'development') {
            session()->setFlashdata('dev_reset_link', $resetUrl);
        }

        if (function_exists('record_audit_log')) {
            record_audit_log('auth.forgot_password', 'user', (int)$user['id'], 'Permintaan reset kata sandi dikirim ke ' . $email . ($sent ? ' (Email terkirim)' : ' (Menunggu konfigurasi SMTP)'));
        }

        session()->setFlashdata('success', $genericMsg);
        return redirect()->to('/auth/forgot-password');
    }

    /**
     * Halaman Input Kata Sandi Baru dari Tautan Email
     */
    public function resetPassword(string $token)
    {
        $resetModel = new \App\Models\PasswordResetModel();
        $row = $resetModel->verifyToken($token);

        if (!$row) {
            session()->setFlashdata('error', 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan ajukan permintaan baru.');
            return redirect()->to('/auth/forgot-password');
        }

        return view('auth/reset_password', [
            'title' => 'Atur Ulang Kata Sandi - AkuAda B2B',
            'token' => $token,
            'email' => $row['email'],
        ]);
    }

    /**
     * Simpan Kata Sandi Baru
     */
    public function processResetPassword()
    {
        $token           = trim((string)$this->request->getPost('token'));
        $password        = (string)$this->request->getPost('password');
        $passwordConfirm = (string)$this->request->getPost('password_confirm');

        $resetModel = new \App\Models\PasswordResetModel();
        $row = $resetModel->verifyToken($token);

        if (!$row) {
            session()->setFlashdata('error', 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.');
            return redirect()->to('/auth/forgot-password');
        }

        if (strlen($password) < 6) {
            session()->setFlashdata('error', 'Kata sandi baru minimal 6 karakter.');
            return redirect()->back();
        }
        if ($password !== $passwordConfirm) {
            session()->setFlashdata('error', 'Konfirmasi kata sandi tidak cocok.');
            return redirect()->back();
        }

        $userModel = new UserModel();
        $user = $userModel->where('email', $row['email'])->first();
        if (!$user) {
            session()->setFlashdata('error', 'Akun pengguna tidak ditemukan.');
            return redirect()->to('/auth/forgot-password');
        }

        $userModel->update((int)$user['id'], [
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $resetModel->markUsed((int)$row['id']);

        if (function_exists('record_audit_log')) {
            record_audit_log('auth.reset_password', 'user', (int)$user['id'], 'Pengguna berhasil mengatur ulang kata sandi melalui tautan email.');
        }

        session()->setFlashdata('success', 'Kata sandi Anda berhasil diperbarui! Silakan masuk menggunakan kata sandi baru.');
        return redirect()->to('/auth/login');
    }

    /**
     * Logout
     */
    public function logout()
    {
        session()->destroy();
        session()->start();
        session()->setFlashdata('success', 'Anda telah berhasil keluar dari akun.');
        return redirect()->to('/auth/login');
    }
}

