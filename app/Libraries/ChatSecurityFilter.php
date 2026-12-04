<?php

namespace App\Libraries;

/**
 * ChatSecurityFilter - Anti-Bypass & Identity Leak Protection Engine
 * Memblokir pengiriman nomor HP/WA, email, URL/domain, sosmed, nama web/marketplace serupa,
 * rekening bank, serta nama perusahaan/PIC asli (two-way blind protection).
 */
class ChatSecurityFilter
{
    /**
     * Evaluasi pesan chat sebelum disimpan.
     *
     * @param string   $message      Isi pesan mentah
     * @param array    $context      ['sender_company_id' => int|null, 'receiver_company_id' => int|null, 'sender_role' => string]
     * @return array{allowed: bool, violations: array<string>, matched: array<string>, reason: string}
     */
    public static function inspect(string $message, array $context = []): array
    {
        $enabled = (string)get_system_setting('chat_anti_bypass_enabled', '1');
        $senderRole = (string)($context['sender_role'] ?? '');

        // Superadmin AkuAda bebas mengirim pesan resmi platform, atau jika filter dimatikan
        if ($senderRole === 'admin' || $enabled === '0') {
            return [
                'allowed'    => true,
                'violations' => [],
                'matched'    => [],
                'reason'     => '',
            ];
        }

        $violations = [];
        $matched = [];
        $lower = mb_strtolower($message);

        // 1. Deteksi Nomor HP / Telepon / WhatsApp (termasuk spasi, strip, titik, leetspeak)
        self::checkPhoneNumbers($message, $lower, $violations, $matched);

        // 2. Deteksi Ejaan Angka Nomor HP (mis. "kosong delapan satu dua tiga empat lima")
        self::checkSpelledNumbers($lower, $violations, $matched);

        // 3. Deteksi Alamat Email (standar & obfuscated "nama [at] gmail [dot] com")
        self::checkEmails($message, $lower, $violations, $matched);

        // 4. Deteksi URL / Domain / Shortlink
        self::checkUrlsAndDomains($message, $lower, $violations, $matched);

        // 5. Deteksi Rekening Bank & Ajakan Transaksi Luar Web
        self::checkBankAndOffPlatform($lower, $violations, $matched);

        // 6. Deteksi Nama Web/Marketplace Serupa, Sosmed, @username & Custom Blacklist Admin
        self::checkForbiddenKeywordsAndSocial($message, $lower, $violations, $matched);

        // 7. Deteksi Kebocoran Identitas Asli Perusahaan / PIC dari Database (Two-Way Blind)
        self::checkCompanyIdentityLeak($message, $lower, $context, $violations, $matched);

        $violations = array_values(array_unique($violations));
        $matched = array_values(array_unique($matched));

        if (!empty($violations)) {
            $labelMap = [
                'phone_number'     => 'Nomor HP / WhatsApp / Telepon',
                'email'            => 'Alamat Email',
                'url_domain'       => 'Tautan / Website / Domain Eksternal',
                'competitor_web'   => 'Nama Web / Marketplace Serupa / Kata Terlarang',
                'social_media'     => 'Media Sosial / Handle @username',
                'bank_account'     => 'Nomor Rekening / Transaksi di Luar Platform',
                'company_identity' => 'Identitas Asli Perusahaan / Nama PIC',
            ];

            $readable = [];
            foreach ($violations as $v) {
                $readable[] = $labelMap[$v] ?? $v;
            }

            return [
                'allowed'    => false,
                'violations' => $violations,
                'matched'    => $matched,
                'reason'     => 'Pesan diblokir sistem keamanan AkuAda karena terdeteksi mengandung: ' . implode(', ', $readable) . '. Demi keamanan escrow & perlindungan transaksi B2B, seluruh komunikasi wajib tetap di dalam Live Chat AkuAda tanpa membagikan kontak pribadi, nama perusahaan/toko asli, atau tautan eksternal.',
            ];
        }

        return [
            'allowed'    => true,
            'violations' => [],
            'matched'    => [],
            'reason'     => '',
        ];
    }

    private static function checkPhoneNumbers(string $raw, string $lower, array &$violations, array &$matched): void
    {
        // Hapus kode dokumen sah (PO, ORD, INV, SKU, BAST) & angka nominal uang "Rp 1.000.000" agar tidak false-positive
        $sanitized = preg_replace('/\b(?:PO|ORD|INV|VINV|BAST|SKU|RFQ|QUO)[-\/#]?[A-Z0-9\-]+/i', ' ', $raw);
        $sanitized = preg_replace('/\bRp\.?\s*[\d.,]+/i', ' ', $sanitized);

        // Pola nomor HP Indonesia (+628..., 628..., 08...) dengan pemisah apa pun
        if (preg_match_all('/(?:\+?62|0)[\s\-\.\(\)\/_*]*8(?:[\s\-\.\(\)\/_*]*\d){7,13}/u', $sanitized, $m)) {
            foreach ($m[0] as $hit) {
                $digits = preg_replace('/\D/', '', $hit);
                if (strlen($digits) >= 9 && strlen($digits) <= 15) {
                    $violations[] = 'phone_number';
                    $matched[] = trim($hit);
                }
            }
        }

        // Pola telepon kantor / area code Indonesia (021, 022, 031, dst.)
        if (preg_match_all('/\b0(?:2[1-9]|3[1-9]|4[1-9]|5[1-9]|6[1-9]|7[1-9]|9[1-9])[\s\-\.\(\)\/]*\d[\d\s\-\.\(\)\/]{5,11}/', $sanitized, $m)) {
            foreach ($m[0] as $hit) {
                $digits = preg_replace('/\D/', '', $hit);
                if (strlen($digits) >= 8 && strlen($digits) <= 13) {
                    $violations[] = 'phone_number';
                    $matched[] = trim($hit);
                }
            }
        }

        // Pola tanpa awalan 0/62 (mis. "812-3456-7890" atau "856 7890 1234")
        if (preg_match_all('/(?<!\d)8[1-9]\d[\s\-\.\(\)\/_*]+\d{3,4}[\s\-\.\(\)\/_*]+\d{3,5}(?!\d)/', $sanitized, $m)) {
            foreach ($m[0] as $hit) {
                $violations[] = 'phone_number';
                $matched[] = trim($hit);
            }
        }

        // Trik leetspeak (o812, O856, 08l2, 08I2)
        $leetNormalized = preg_replace_callback('/[0-9oOlI\s\-\._]{9,22}/', function ($matches) {
            $chunk = $matches[0];
            if (preg_match('/\d/', $chunk) && preg_match('/[oOlI]/', $chunk)) {
                return strtr($chunk, ['o' => '0', 'O' => '0', 'l' => '1', 'I' => '1']);
            }
            return $chunk;
        }, $sanitized);

        if ($leetNormalized !== $sanitized && preg_match_all('/(?:\+?62|0)[\s\-\._]*8(?:[\s\-\._]*\d){7,13}/', $leetNormalized, $m)) {
            foreach ($m[0] as $hit) {
                $violations[] = 'phone_number';
                $matched[] = trim($hit);
            }
        }

        // Kata pemicu langsung nomor HP / WhatsApp
        $waPatterns = [
            '/\b(?:whatsapp|whatsap|watsap|watsapp|wa\.me|wa\.link|wasap)\b/i',
            '/\b(?:no\.?\s*wa|nomor\s*wa|nomer\s*wa|chat\s*wa|ke\s*wa|di\s*wa|via\s*wa|hub(?:ungi)?\s*wa|minta\s*wa|share\s*wa)\b/i',
            '/\b(?:no\.?\s*hp|nomor\s*hp|nomer\s*hp|no\.?\s*telp|nomor\s*telepon|no\.?\s*kontak|nomor\s*pribadi|call\s*me|telepon\s*langsung|japri)\b/i',
        ];
        foreach ($waPatterns as $pat) {
            if (preg_match($pat, $lower, $m)) {
                $violations[] = 'phone_number';
                $matched[] = trim($m[0]);
            }
        }
    }

    private static function checkSpelledNumbers(string $lower, array &$violations, array &$matched): void
    {
        $numWords = '(?:kosong|nol|zero|satu|one|dua|two|tiga|three|empat|four|lima|five|enam|six|tujuh|seven|delapan|eight|sembilan|nine)';
        if (preg_match('/\b' . $numWords . '(?:[\s,\-\.]+' . $numWords . '){4,}\b/i', $lower, $m)) {
            $violations[] = 'phone_number';
            $matched[] = trim($m[0]);
        }
    }

    private static function checkEmails(string $raw, string $lower, array &$violations, array &$matched): void
    {
        if (preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $raw, $m)) {
            foreach ($m[0] as $hit) {
                $violations[] = 'email';
                $matched[] = $hit;
            }
        }

        // Obfuscated email: "sales [at] domain [dot] com"
        if (preg_match('/[a-z0-9._%+\-]+\s*(?:\[\s*at\s*\]|\(\s*at\s*\)|\bat\b)\s*[a-z0-9.\-]+\s*(?:\[\s*dot\s*\]|\(\s*dot\s*\)|\bdot\b|\.)\s*[a-z]{2,}/i', $lower, $m)) {
            $violations[] = 'email';
            $matched[] = trim($m[0]);
        }

        // Penyedia email publik populer
        if (preg_match('/\b(?:gmail|yahoo|ymail|hotmail|outlook\.com|icloud\.com|protonmail)\b/i', $lower, $m)) {
            $violations[] = 'email';
            $matched[] = trim($m[0]);
        }
    }

    private static function checkUrlsAndDomains(string $raw, string $lower, array &$violations, array &$matched): void
    {
        $ownDomain = mb_strtolower(trim((string)get_system_setting('app_website', 'akuada.appsbee.my.id')));
        $ownDomain = preg_replace('#^https?://#', '', $ownDomain);
        $ownDomain = rtrim(explode('/', $ownDomain)[0], '/');

        // URL lengkap atau www.
        if (preg_match_all('/(?:https?:\/\/|www\.)[^\s<>"\']+/i', $raw, $m)) {
            foreach ($m[0] as $url) {
                $urlLower = mb_strtolower($url);
                if ($ownDomain !== '' && str_contains($urlLower, $ownDomain)) {
                    continue; // Tautan internal AkuAda diizinkan
                }
                $violations[] = 'url_domain';
                $matched[] = $url;
            }
        }

        // Bare domain & shortlinks (cth: tokoanda.com, bit.ly/abc, linktr.ee/xyz, s.id/xyz)
        if (preg_match_all('/(?<![a-z0-9@])\b([a-z0-9\-]{2,}\.(?:com|co\.id|id|net|org|biz|info|shop|store|online|site|web\.id|my\.id|xyz|io|me|link|ly|ee|gg|cc))\b/i', $lower, $m)) {
            foreach ($m[1] as $domain) {
                if ($ownDomain !== '' && ($domain === $ownDomain || str_ends_with($ownDomain, '.' . $domain))) {
                    continue;
                }
                $violations[] = 'url_domain';
                $matched[] = $domain;
            }
        }

        // Trik spasi domain: "nama [dot] com" atau "nama dot co dot id"
        if (preg_match('/\b[a-z0-9\-]{2,}\s*(?:\[\s*dot\s*\]|\(\s*dot\s*\)|\bdot\b)\s*(?:com|co\s*id|id|net|org|shop|store)\b/i', $lower, $m)) {
            $violations[] = 'url_domain';
            $matched[] = trim($m[0]);
        }
    }

    private static function checkBankAndOffPlatform(string $lower, array &$violations, array &$matched): void
    {
        // Nama bank/ewallet diikuti minimal 6 digit angka atau kata transfer langsung / rekening pribadi
        if (preg_match('/\b(?:bca|mandiri|bri|bni|bsi|cimb|danamon|permata|ocbc|seabank|gopay|ovo|dana|shopeepay|rekening|norek|no\.?\s*rek)\b[^\n]{0,25}\b\d[\d\s\-]{5,18}\b/i', $lower, $m)) {
            $violations[] = 'bank_account';
            $matched[] = trim($m[0]);
        }

        if (preg_match('/\b(?:transfer\s+langsung|transaksi\s+di\s+luar|transaksi\s+langsung|bayar\s+di\s+luar|rekening\s+pribadi|norek\s+kami|order\s+di\s+luar)\b/i', $lower, $m)) {
            $violations[] = 'bank_account';
            $matched[] = trim($m[0]);
        }
    }

    private static function checkForbiddenKeywordsAndSocial(string $raw, string $lower, array &$violations, array &$matched): void
    {
        // Daftar kata terlarang dari pengaturan Admin (default: marketplace serupa + sosmed)
        $rawList = (string)get_system_setting('chat_forbidden_keywords', get_default_chat_forbidden_keywords());
        $keywords = array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $rawList) ?: []));

        $socialSet = ['instagram', 'facebook', 'tiktok', 'telegram', 'wechat', 'linkedin', 'twitter', 'youtube', 'threads'];

        foreach ($keywords as $kw) {
            $kwLower = mb_strtolower($kw);
            if (mb_strlen($kwLower) < 2) {
                continue;
            }
            // Match word boundary untuk kata pendek, atau substring untuk domain/frasa
            $escaped = preg_quote($kwLower, '/');
            $pattern = (mb_strlen($kwLower) <= 4 && !str_contains($kwLower, '.'))
                ? '/\b' . $escaped . '\b/i'
                : '/\b' . $escaped . '\b/i';

            if (preg_match($pattern, $lower, $m)) {
                $violations[] = in_array($kwLower, $socialSet, true) ? 'social_media' : 'competitor_web';
                $matched[] = $kw;
            }
        }

        // Singkatan sosmed umum dalam konteks kontak (ig, fb, dm ig, t.me, id line)
        $socialPatterns = [
            '/\b(?:cek|follow|dm|inbox|chat|lihat|akun|nama)\s+(?:ig|fb|tt|tele|line)\b/i',
            '/\b(?:ig|fb|line|tiktok)\s*[:=]\s*[@a-z0-9._\-]{2,}/i',
            '/\bt\.me\/[a-z0-9_]+/i',
            '/\b(?:tik\s+tok|face\s+book|insta\s+gram|toko\s+pedia|buka\s+lapak|padi\s+umkm)\b/i',
        ];
        foreach ($socialPatterns as $pat) {
            if (preg_match($pat, $lower, $m)) {
                $violations[] = 'social_media';
                $matched[] = trim($m[0]);
            }
        }

        // Handle @username (bukan bagian dari email)
        if (preg_match_all('/(?<![a-z0-9._%+\-])@[a-z0-9._]{3,30}\b/i', $raw, $m)) {
            foreach ($m[0] as $handle) {
                $violations[] = 'social_media';
                $matched[] = $handle;
            }
        }
    }

    private static function checkCompanyIdentityLeak(string $raw, string $lower, array $context, array &$violations, array &$matched): void
    {
        $companyIds = array_values(array_unique(array_filter([
            !empty($context['sender_company_id']) ? (int)$context['sender_company_id'] : null,
            !empty($context['receiver_company_id']) ? (int)$context['receiver_company_id'] : null,
        ])));

        if (empty($companyIds)) {
            return;
        }

        try {
            $db = \Config\Database::connect();
            $companies = $db->table('companies')
                ->select('id, company_name, pic_name, phone, pic_phone, email, pic_email, npwp, bank_account_number')
                ->whereIn('id', $companyIds)
                ->get()
                ->getResultArray();

            $normalizedMsg = preg_replace('/[^a-z0-9]+/', ' ', $lower);
            $digitsOnlyMsg = preg_replace('/\D/', '', $raw);

            foreach ($companies as $comp) {
                // 1. Cek Nama Perusahaan Asli (hapus awalan PT/CV/UD)
                $rawName = trim((string)($comp['company_name'] ?? ''));
                $coreName = preg_replace('/^(?:pt|cv|ud|pd|fa|tbk|koperasi|yayasan)\.?\s+/i', '', $rawName);
                $coreNameNorm = trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($coreName)));
                if (mb_strlen($coreNameNorm) >= 4 && str_contains(' ' . $normalizedMsg . ' ', ' ' . $coreNameNorm . ' ')) {
                    $violations[] = 'company_identity';
                    $matched[] = $coreName;
                }

                // 2. Cek Nama PIC Asli (minimal 5 karakter agar tidak false-positive kata umum)
                $picName = trim((string)($comp['pic_name'] ?? ''));
                $picNorm = trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($picName)));
                if (mb_strlen($picNorm) >= 5 && str_contains(' ' . $normalizedMsg . ' ', ' ' . $picNorm . ' ')) {
                    $violations[] = 'company_identity';
                    $matched[] = $picName;
                }

                // 3. Cek Nomor HP / NPWP / Rekening terdaftar perusahaan
                foreach (['phone', 'pic_phone', 'npwp', 'bank_account_number'] as $field) {
                    $valDigits = preg_replace('/\D/', '', (string)($comp[$field] ?? ''));
                    if (strlen($valDigits) >= 8 && str_contains($digitsOnlyMsg, $valDigits)) {
                        $violations[] = ($field === 'bank_account_number') ? 'bank_account' : 'company_identity';
                        $matched[] = '[Data Terdaftar]';
                    }
                }

                // 4. Cek Email terdaftar
                foreach (['email', 'pic_email'] as $field) {
                    $em = mb_strtolower(trim((string)($comp[$field] ?? '')));
                    if ($em !== '' && str_contains($lower, $em)) {
                        $violations[] = 'email';
                        $matched[] = $em;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Do not crash chat on DB lookup error
        }
    }
}
