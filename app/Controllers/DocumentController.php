<?php

namespace App\Controllers;

use App\Models\CompanyModel;

/**
 * DocumentController — Menyajikan dokumen legalitas KYB terenkripsi (AES-256)
 * yang disimpan di luar folder public/ (writable/uploads/kyb_encrypted/).
 * Hanya dapat diakses oleh Superadmin atau perusahaan Corporate Buyer pemiliknya.
 */
class DocumentController extends BaseController
{
    public function serveKybDocument(string $folder, string $filename)
    {
        $isLoggedIn = !empty(session('is_logged_in')) && !empty(session('user_id'));
        $userRole   = session('user_role') ?: (session('role') ?: '');
        $companyId  = (int)session('company_id');

        if (!$isLoggedIn || !in_array($userRole, ['admin', 'customer'], true)) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak: Anda harus login untuk melihat dokumen legalitas.');
        }

        // Validasi ketat nama folder & file (anti path traversal)
        if (
            !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $folder)
            || !preg_match('/^[a-zA-Z0-9._-]{1,160}$/', $filename)
            || strpos($filename, '..') !== false
        ) {
            return $this->response->setStatusCode(400)->setBody('Parameter dokumen tidak valid.');
        }

        $relativeRoute = 'secure-docs/kyb/' . $folder . '/' . $filename;

        // Otorisasi kepemilikan untuk Buyer (Admin boleh melihat semua dokumen KYB)
        if ($userRole === 'customer') {
            $isOwnFolder = ($companyId > 0 && $folder === ('c' . $companyId));
            if (!$isOwnFolder) {
                // Cek apakah kolom file pada perusahaan buyer ini memang merujuk ke dokumen ini (mis. dokumen pendaftaran awal)
                $company = $companyId > 0 ? (new CompanyModel())->find($companyId) : null;
                $docFields = [
                    'npwp_file', 'nib_file', 'deed_file', 'id_card_file', 'sppkp_file', 'survey_pks_file',
                    'power_of_attorney_file', 'director_ktp_file', 'pic_selfie_file',
                ];
                $ownsDoc = false;
                if ($company) {
                    foreach ($docFields as $f) {
                        if (($company[$f] ?? '') === $relativeRoute) {
                            $ownsDoc = true;
                            break;
                        }
                    }
                }
                if (!$ownsDoc) {
                    return $this->response->setStatusCode(403)->setBody('Akses ditolak: Dokumen ini bukan milik perusahaan Anda.');
                }
            }
        }

        $encPath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'kyb_encrypted' . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $filename . '.enc';
        if (!is_file($encPath)) {
            return $this->response->setStatusCode(404)->setBody('Dokumen legalitas tidak ditemukan.');
        }

        try {
            $ciphertext = file_get_contents($encPath);
            if ($ciphertext === false || $ciphertext === '') {
                return $this->response->setStatusCode(500)->setBody('Gagal membaca berkas dokumen.');
            }
            $encrypter = \Config\Services::encrypter();
            $plaintext = $encrypter->decrypt($ciphertext);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setBody('Gagal mendekripsi dokumen legalitas.');
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeMap = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];
        $contentType = $mimeMap[$ext] ?? 'application/octet-stream';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($filename) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($plaintext);
    }
}
