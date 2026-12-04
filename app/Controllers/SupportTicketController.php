<?php

namespace App\Controllers;

use App\Models\SupportTicketModel;
use App\Models\OrderModel;

class SupportTicketController extends BaseController
{
    /**
     * Halaman Pusat Bantuan Publik (seperti Tokopedia Care / Shopee Help Center)
     */
    public function publicHelpCenter()
    {
        return $this->renderPublicHelpCenter(null, '', '');
    }

    /**
     * Pengiriman Masukan / Pertanyaan Umum oleh Pengunjung Publik (Tanpa Login & Tanpa PO)
     */
    public function publicSubmit()
    {
        // 1. Proteksi anti-spam honeypot (bot akan mengisi field tersembunyi ini)
        if (trim((string)$this->request->getPost('website_hp')) !== '') {
            session()->setFlashdata('error', 'Permintaan tidak dapat diproses.');
            return redirect()->to('/help-center#form-publik');
        }

        // 2. Rate-limit sederhana per sesi (maks 1 pengiriman tiap 20 detik)
        $lastSubmit = (int)session('last_public_ticket_ts');
        if ($lastSubmit > 0 && (time() - $lastSubmit) < 20) {
            session()->setFlashdata('error', 'Mohon tunggu sebentar (20 detik) sebelum mengirim masukan atau pertanyaan berikutnya.');
            return redirect()->to('/help-center#form-publik')->withInput();
        }

        $name        = trim((string)$this->request->getPost('requester_name'));
        $company     = trim((string)$this->request->getPost('requester_company'));
        $email       = strtolower(trim((string)$this->request->getPost('requester_email')));
        $phone       = trim((string)$this->request->getPost('requester_phone'));
        $category    = trim((string)($this->request->getPost('category') ?: 'feedback'));
        $subject     = trim((string)$this->request->getPost('subject'));
        $description = trim((string)$this->request->getPost('description'));

        $publicCats = SupportTicketModel::getPublicCategories();
        if (!isset($publicCats[$category])) {
            $category = 'feedback';
        }

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $description === '') {
            session()->setFlashdata('error', 'Nama, alamat Email yang valid, Judul, dan Isi Masukan/Pertanyaan wajib diisi.');
            return redirect()->to('/help-center#form-publik')->withInput();
        }

        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));
        $sessionRole = session('user_role') ?: (session('role') ?: 'guest');
        $requesterRole = ($isLoggedIn && in_array($sessionRole, ['customer', 'vendor'], true)) ? $sessionRole : 'guest';
        $companyId = ($requesterRole !== 'guest' && session('company_id')) ? (int)session('company_id') : null;

        $attachmentPath = $this->saveTicketAttachment();
        $ticketModel = new SupportTicketModel();
        $ticketNumber = $ticketModel->generateTicketNumber();
        $now = date('Y-m-d H:i:s');

        $ticketModel->insert([
            'ticket_number'     => $ticketNumber,
            'company_id'        => $companyId,
            'user_id'           => $isLoggedIn && session('user_id') ? (int)session('user_id') : null,
            'requester_role'    => $requesterRole,
            'requester_name'    => $name,
            'requester_company' => $company !== '' ? $company : ($requesterRole === 'guest' ? 'Pengunjung Publik' : (session('company_name') ?: 'Perusahaan')),
            'requester_email'   => $email,
            'requester_phone'   => $phone !== '' ? $phone : null,
            'order_id'          => null,
            'category'          => $category,
            'priority'          => 'normal',
            'subject'           => $subject,
            'description'       => $description,
            'attachment_path'   => $attachmentPath,
            'status'            => 'open',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        session()->set('last_public_ticket_ts', time());
        session()->setFlashdata('success', 'Terima kasih! Tiket #' . $ticketNumber . ' berhasil dikirim ke Tim AkuAda. Simpan Nomor Tiket & Email Anda untuk memantau balasan di bawah ini.');
        return redirect()->to('/help-center/track?ticket=' . urlencode($ticketNumber) . '&email=' . urlencode($email) . '#lacak-tiket');
    }

    /**
     * Pelacakan Status & Balasan Tiket Publik menggunakan Nomor Tiket + Email
     */
    public function publicTrack()
    {
        $ticketNum = trim((string)($this->request->getGet('ticket') ?? ''));
        $email     = trim((string)($this->request->getGet('email') ?? ''));

        $trackedTicket = null;
        $trackNotFound = false;

        if ($ticketNum !== '' && $email !== '') {
            $ticketModel = new SupportTicketModel();
            $trackedTicket = $ticketModel->getTicketByNumberAndEmail($ticketNum, $email);
            if (!$trackedTicket) {
                $trackNotFound = true;
            }
        }

        return $this->renderPublicHelpCenter($trackedTicket, $ticketNum, $email, $trackNotFound);
    }

    /**
     * Balasan lanjutan dari Pengunjung Publik di halaman lacak tiket
     */
    public function publicReply()
    {
        $ticketNum = trim((string)$this->request->getPost('ticket_number'));
        $email     = strtolower(trim((string)$this->request->getPost('requester_email')));
        $message   = trim((string)$this->request->getPost('message'));

        $ticketModel = new SupportTicketModel();
        $ticket = $ticketModel->getTicketByNumberAndEmail($ticketNum, $email);

        if (!$ticket) {
            session()->setFlashdata('error', 'Tiket tidak ditemukan atau kombinasi Nomor Tiket & Email tidak sesuai.');
            return redirect()->to('/help-center#lacak-tiket');
        }

        if (($ticket['status'] ?? '') === 'closed') {
            session()->setFlashdata('error', 'Tiket ini sudah ditutup. Silakan kirim masukan/pertanyaan baru.');
            return redirect()->to('/help-center/track?ticket=' . urlencode($ticket['ticket_number']) . '&email=' . urlencode($email) . '#lacak-tiket');
        }

        $attachmentPath = $this->saveTicketAttachment();
        if ($message === '' && empty($attachmentPath)) {
            session()->setFlashdata('error', 'Isi balasan atau lampiran tidak boleh kosong.');
            return redirect()->to('/help-center/track?ticket=' . urlencode($ticket['ticket_number']) . '&email=' . urlencode($email) . '#lacak-tiket');
        }
        if ($message === '') {
            $message = '📎 Mengirimkan lampiran pendukung.';
        }

        $ticketModel->addReply(
            (int)$ticket['id'],
            null,
            $ticket['requester_role'] ?: 'guest',
            $ticket['requester_name'] ?: 'Pengunjung Publik',
            $message,
            $attachmentPath
        );

        session()->setFlashdata('success', 'Balasan Anda berhasil dikirim ke Tim AkuAda.');
        return redirect()->to('/help-center/track?ticket=' . urlencode($ticket['ticket_number']) . '&email=' . urlencode($email) . '#lacak-tiket');
    }

    private function renderPublicHelpCenter(?array $trackedTicket, string $searchTicket, string $searchEmail, bool $trackNotFound = false)
    {
        $role = session('user_role') ?: (session('role') ?: '');
        $isLoggedIn = !empty(session('user_id')) || !empty(session('is_logged_in'));

        return view('marketplace/help_center', [
            'title'            => 'Pusat Bantuan & Resolusi - AkuAda B2B',
            'isLoggedIn'       => $isLoggedIn,
            'userRole'         => $role,
            'userName'         => session('user_name') ?: '',
            'userCompany'      => session('company_name') ?: '',
            'userEmail'        => session('user_email') ?: (session('email') ?: ''),
            'categories'       => SupportTicketModel::getCategories(),
            'publicCategories' => SupportTicketModel::getPublicCategories(),
            'trackedTicket'    => $trackedTicket,
            'searchTicket'     => $searchTicket,
            'searchEmail'      => $searchEmail,
            'trackNotFound'    => $trackNotFound,
        ]);
    }

    /* ===================== CUSTOMER (BUYER) ===================== */

    public function customerIndex()
    {
        $companyId = ensure_role_session('customer');
        $statusFilter = (string)($this->request->getGet('status') ?? 'all');

        $ticketModel = new SupportTicketModel();
        $tickets = $ticketModel->getTicketsWithOrder($companyId, 'customer', $statusFilter);
        $orders = (new OrderModel())->where('customer_company_id', $companyId)->orderBy('id', 'DESC')->findAll(25);

        return view('customer/help_center', [
            'title'        => 'Pusat Bantuan & Tiket Resolusi - Portal Buyer AkuAda',
            'tickets'      => $tickets,
            'orders'       => $orders,
            'categories'   => SupportTicketModel::getCategories(),
            'statusFilter' => $statusFilter,
            'portalRole'   => 'customer',
            'basePath'     => 'customer/help-center',
        ]);
    }

    public function customerStore()
    {
        $companyId = ensure_role_session('customer');
        return $this->handleCreateTicket('customer', $companyId, 'customer/help-center');
    }

    public function customerDetail(int $ticketId)
    {
        $companyId = ensure_role_session('customer');
        return $this->renderTicketDetail($ticketId, 'customer', $companyId, 'customer/help_center_detail', 'customer/help-center');
    }

    public function customerReply(int $ticketId)
    {
        $companyId = ensure_role_session('customer');
        return $this->handleReplyTicket($ticketId, 'customer', $companyId, 'customer/help-center');
    }

    public function customerClose(int $ticketId)
    {
        $companyId = ensure_role_session('customer');
        return $this->handleCloseTicket($ticketId, 'customer', $companyId, 'customer/help-center');
    }

    /* ===================== VENDOR ===================== */

    public function vendorIndex()
    {
        $companyId = ensure_role_session('vendor');
        $statusFilter = (string)($this->request->getGet('status') ?? 'all');

        $ticketModel = new SupportTicketModel();
        $tickets = $ticketModel->getTicketsWithOrder($companyId, 'vendor', $statusFilter);
        $orders = (new OrderModel())->where('vendor_company_id', $companyId)->orderBy('id', 'DESC')->findAll(25);

        return view('vendor/help_center', [
            'title'        => 'Pusat Bantuan & Tiket Resolusi - Portal Vendor AkuAda',
            'tickets'      => $tickets,
            'orders'       => $orders,
            'categories'   => SupportTicketModel::getCategories(),
            'statusFilter' => $statusFilter,
            'portalRole'   => 'vendor',
            'basePath'     => 'vendor/help-center',
        ]);
    }

    public function vendorStore()
    {
        $companyId = ensure_role_session('vendor');
        return $this->handleCreateTicket('vendor', $companyId, 'vendor/help-center');
    }

    public function vendorDetail(int $ticketId)
    {
        $companyId = ensure_role_session('vendor');
        return $this->renderTicketDetail($ticketId, 'vendor', $companyId, 'vendor/help_center_detail', 'vendor/help-center');
    }

    public function vendorReply(int $ticketId)
    {
        $companyId = ensure_role_session('vendor');
        return $this->handleReplyTicket($ticketId, 'vendor', $companyId, 'vendor/help-center');
    }

    public function vendorClose(int $ticketId)
    {
        $companyId = ensure_role_session('vendor');
        return $this->handleCloseTicket($ticketId, 'vendor', $companyId, 'vendor/help-center');
    }

    /* ===================== ADMIN ===================== */

    public function adminIndex()
    {
        $statusFilter = (string)($this->request->getGet('status') ?? 'all');
        $search = trim((string)($this->request->getGet('search') ?? ''));
        $ticketModel = new SupportTicketModel();
        $tickets = $ticketModel->getTicketsWithOrder(null, 'admin', $statusFilter, $search);

        $allTickets = $ticketModel->findAll();
        $counts = ['all' => count($allTickets), 'open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0];
        foreach ($allTickets as $t) {
            $st = $t['status'] ?? 'open';
            if (isset($counts[$st])) {
                $counts[$st]++;
            }
        }

        return view('admin/support_tickets', [
            'title'        => 'Pusat Resolusi & Tiket Bantuan - Admin AkuAda',
            'tickets'      => $tickets,
            'counts'       => $counts,
            'categories'   => SupportTicketModel::getCategories(),
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    public function adminDetail(int $ticketId)
    {
        return $this->renderTicketDetail($ticketId, 'admin', null, 'admin/support_ticket_detail', 'admin/support-tickets');
    }

    public function adminReply(int $ticketId)
    {
        return $this->handleReplyTicket($ticketId, 'admin', null, 'admin/support-tickets');
    }

    public function adminUpdateStatus(int $ticketId)
    {
        $status = (string)$this->request->getPost('status');
        if (!in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            session()->setFlashdata('error', 'Status tiket tidak valid.');
            return redirect()->back();
        }

        $ticketModel = new SupportTicketModel();
        $ticket = $ticketModel->find($ticketId);
        if (!$ticket) {
            session()->setFlashdata('error', 'Tiket tidak ditemukan.');
            return redirect()->to('/admin/support-tickets');
        }

        $ticketModel->update($ticketId, ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
        session()->setFlashdata('success', 'Status tiket #' . $ticket['ticket_number'] . ' berhasil diperbarui.');
        return redirect()->to('/admin/support-tickets/' . $ticketId);
    }

    /* ===================== SHARED HANDLERS ===================== */

    private function handleCreateTicket(string $role, int $companyId, string $redirectBase)
    {
        $subject     = trim((string)$this->request->getPost('subject'));
        $category    = trim((string)($this->request->getPost('category') ?: 'order_issue'));
        $priority    = trim((string)($this->request->getPost('priority') ?: 'normal'));
        $description = trim((string)$this->request->getPost('description'));
        $orderId     = $this->request->getPost('order_id') ? (int)$this->request->getPost('order_id') : null;

        if ($subject === '' || $description === '') {
            session()->setFlashdata('error', 'Judul dan kronologi kendala wajib diisi.');
            return redirect()->back()->withInput();
        }

        $attachmentPath = $this->saveTicketAttachment();
        $ticketModel = new SupportTicketModel();
        $ticketNumber = $ticketModel->generateTicketNumber();
        $now = date('Y-m-d H:i:s');

        $ticketId = $ticketModel->insert([
            'ticket_number'     => $ticketNumber,
            'company_id'        => $companyId,
            'user_id'           => session('user_id') ? (int)session('user_id') : null,
            'requester_role'    => $role,
            'requester_name'    => session('user_name') ?: 'Pengguna',
            'requester_company' => session('company_name') ?: 'Perusahaan',
            'requester_email'   => session('user_email') ?: (session('email') ?: null),
            'requester_phone'   => null,
            'order_id'          => $orderId ?: null,
            'category'          => $category,
            'priority'          => in_array($priority, ['normal', 'high', 'urgent'], true) ? $priority : 'normal',
            'subject'           => $subject,
            'description'       => $description,
            'attachment_path'   => $attachmentPath,
            'status'            => 'open',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        session()->setFlashdata('success', 'Tiket bantuan #' . $ticketNumber . ' berhasil dibuat! Tim AkuAda akan meninjau dan merespon di halaman tiket ini.');
        return redirect()->to('/' . $redirectBase . '/' . $ticketId);
    }

    private function renderTicketDetail(int $ticketId, string $role, ?int $companyId, string $viewName, string $redirectBase)
    {
        $ticketModel = new SupportTicketModel();
        $ticket = $ticketModel->getTicketDetail($ticketId);

        if (!$ticket || ($role !== 'admin' && ((int)$ticket['company_id'] !== (int)$companyId || $ticket['requester_role'] !== $role))) {
            session()->setFlashdata('error', 'Tiket bantuan tidak ditemukan atau Anda tidak memiliki akses.');
            return redirect()->to('/' . $redirectBase);
        }

        return view($viewName, [
            'title'      => 'Tiket #' . $ticket['ticket_number'] . ' - Pusat Bantuan AkuAda',
            'ticket'     => $ticket,
            'categories' => SupportTicketModel::getCategories(),
            'portalRole' => $role,
            'basePath'   => $redirectBase,
        ]);
    }

    private function handleReplyTicket(int $ticketId, string $role, ?int $companyId, string $redirectBase)
    {
        $ticketModel = new SupportTicketModel();
        $ticket = $ticketModel->find($ticketId);

        if (!$ticket || ($role !== 'admin' && ((int)$ticket['company_id'] !== (int)$companyId || $ticket['requester_role'] !== $role))) {
            session()->setFlashdata('error', 'Tiket tidak ditemukan.');
            return redirect()->to('/' . $redirectBase);
        }

        $message = trim((string)$this->request->getPost('message'));
        $attachmentPath = $this->saveTicketAttachment();

        if ($message === '' && empty($attachmentPath)) {
            session()->setFlashdata('error', 'Isi balasan atau lampiran tidak boleh kosong.');
            return redirect()->back();
        }
        if ($message === '') {
            $message = '📎 Mengirimkan lampiran bukti pendukung.';
        }

        $senderName = ($role === 'admin')
            ? ('Tim Resolusi & Support AkuAda (' . (session('user_name') ?: 'Admin') . ')')
            : (session('user_name') ?: 'Pengguna');

        $ticketModel->addReply(
            $ticketId,
            session('user_id') ? (int)session('user_id') : null,
            $role,
            $senderName,
            $message,
            $attachmentPath
        );

        session()->setFlashdata('toast', 'Balasan tiket berhasil dikirim!');
        return redirect()->to('/' . $redirectBase . '/' . $ticketId);
    }

    private function handleCloseTicket(int $ticketId, string $role, int $companyId, string $redirectBase)
    {
        $ticketModel = new SupportTicketModel();
        $ticket = $ticketModel->find($ticketId);

        if ($ticket && (int)$ticket['company_id'] === $companyId && $ticket['requester_role'] === $role) {
            $ticketModel->update($ticketId, ['status' => 'closed', 'updated_at' => date('Y-m-d H:i:s')]);
            session()->setFlashdata('toast', 'Tiket #' . $ticket['ticket_number'] . ' telah ditutup.');
        }

        return redirect()->to('/' . $redirectBase . '/' . $ticketId);
    }

    private function saveTicketAttachment(): ?string
    {
        $file = $this->request->getFile('attachment');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $ext = strtolower($file->getClientExtension());
            $allowed = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'doc', 'docx', 'xls', 'xlsx'];
            if (in_array($ext, $allowed, true) && $file->getSizeByUnit('mb') <= 10) {
                $dir = FCPATH . 'uploads/support_tickets';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $filename = 'tkt_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $file->move($dir, $filename);
                return 'uploads/support_tickets/' . $filename;
            }
        }
        return null;
    }
}
