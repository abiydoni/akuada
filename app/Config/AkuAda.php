<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class AkuAda extends BaseConfig
{
    /**
     * Application Branding
     */
    public string $appName = 'AkuAda';
    public string $tagline = 'B2B Marketplace & E-Procurement Operasional Perusahaan';
    public string $companyLegal = 'AkuAda';
    public string $contactEmail = 'akuada@gmail.com';
    public string $contactPhone = '+62 895 1010 1008';
    public string $whatsapp = '+62 895-1010-1008';
    public string $address = 'AkuAda Indonesia Randuares, Kel. Kumpulrejo, Kec. Argomulyo, Kota Salatiga 50734';

    /**
     * Theme & Color Palettes (Ungu, Biru, Pink)
     * Dedicated tokens for uniform design system across all modules
     */
    public array $theme = [
        'primary' => [
            'name'    => 'Electric Purple',
            'hex'     => '#7C3AED',
            'rgb'     => '124, 58, 237',
            'twClass' => 'bg-purple-600',
            'twText'  => 'text-purple-600',
        ],
        'secondary' => [
            'name'    => 'Corporate Blue',
            'hex'     => '#2563EB',
            'rgb'     => '37, 99, 235',
            'twClass' => 'bg-blue-600',
            'twText'  => 'text-blue-600',
        ],
        'accent' => [
            'name'    => 'Vibrant Pink',
            'hex'     => '#EC4899',
            'rgb'     => '236, 72, 153',
            'twClass' => 'bg-pink-500',
            'twText'  => 'text-pink-500',
        ],
        'gradient' => [
            'primary' => 'bg-gradient-to-r from-purple-700 via-indigo-600 to-pink-500',
            'brand'   => 'bg-gradient-to-r from-indigo-600 via-blue-600 to-pink-500',
            'header'  => 'bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-900',
            'card'    => 'bg-gradient-to-br from-white via-purple-50/30 to-pink-50/20',
        ]
    ];

    /**
     * Fiscal & Tax Configurations
     */
    public float $defaultPpnRate = 11.0;
    public float $defaultPph22Rate = 1.5;

    /**
     * Vendor Marketplace Fee & Platform Commission Configurations
     */
    public float $defaultVendorFeeRate = 2.5; // Persentase Fee Platform default dari Vendor (%)
    public float $minVendorFeeAmount = 0.0; // Nominal Fee minimum per transaksi (Rp)
    public string $vendorFeeCalcBasis = 'dpp'; // 'dpp' (Dasar Pengenaan Pajak / Sebelum PPN) atau 'gross' (Setelah PPN)
    public string $vendorFeeSettlementTerm = 'H+3 BAST'; // Jadwal pencairan saldo ke rekening vendor

    /**
     * B2B Payment Methods & Terms
     */
    public array $paymentMethods = [
        'top_14' => [
            'label' => 'Term of Payment 14 Hari (TOP 14)',
            'desc'  => 'Tempo pembayaran 14 hari kalender setelah Berita Acara Serah Terima (BAST)',
            'icon'  => 'calendar_month',
            'type'  => 'credit',
        ],
        'top_30' => [
            'label' => 'Term of Payment 30 Hari (TOP 30)',
            'desc'  => 'Tempo pembayaran net 30 hari standar pengadaan korporat',
            'icon'  => 'calendar_today',
            'type'  => 'credit',
        ],
        'top_60' => [
            'label' => 'Term of Payment 60 Hari (TOP 60)',
            'desc'  => 'Tempo khusus kontrak pengadaan B2B skala menengah ke atas',
            'icon'  => 'event_repeat',
            'type'  => 'credit',
        ],
        'top_90' => [
            'label' => 'Term of Payment 90 Hari (TOP 90)',
            'desc'  => 'Tempo kontrak enterprise & tender institusi/BUMN',
            'icon'  => 'schedule',
            'type'  => 'credit',
        ],
        'corporate_po' => [
            'label' => 'Purchase Order (PO) On-Account',
            'desc'  => 'Pembayaran mengacu nomor PO resmi yang disetujui Finance',
            'icon'  => 'receipt_long',
            'type'  => 'po',
        ],
        'bank_va' => [
            'label' => 'Virtual Account Corporate (BCA, Mandiri, BNI, BRI)',
            'desc'  => 'Otomatis terverifikasi instan 24/7 tanpa perlu kirim bukti transfer',
            'icon'  => 'account_balance',
            'type'  => 'direct',
        ],
        'escrow' => [
            'label' => 'Rekening Bersama / Escrow AkuAda Proteksi',
            'desc'  => 'Dana ditahan aman hingga barang diterima dan BAST disahkan buyer',
            'icon'  => 'verified_user',
            'type'  => 'escrow',
        ]
    ];

    /**
     * Standard Units of Measure (UOM) for B2B procurement
     */
    public array $uomList = [
        'Pcs'    => 'Pieces / Satuan',
        'Rim'    => 'Rim (500 Lembar)',
        'Box'    => 'Box / Dus',
        'Karton' => 'Karton Besar / Master Box',
        'Pack'   => 'Pack / Bungkus',
        'Lot'    => 'Lot Pengadaan',
        'Unit'   => 'Unit Mesin / Hardware',
        'Set'    => 'Set Komplit',
        'Roll'   => 'Gulungan / Roll',
        'Jerigen'=> 'Jerigen Cairan Industri',
    ];

    /**
     * B2B Simplified 5-Stage Order Lifecycle Statuses & Workflow Pipeline
     */
    public array $orderStatuses = [
        'po_issued' => [
            'label'       => 'PO Diterbitkan',
            'desc'        => 'Dokumen Purchase Order resmi diterbitkan pembeli korporat dan menunggu diproses vendor',
            'color'       => 'amber',
            'icon'        => 'receipt_long',
            'step'        => 1,
        ],
        'in_production' => [
            'label'       => 'Diproses & Disiapkan',
            'desc'        => 'Vendor memproses pesanan (konfirmasi, produksi/penyiapan, QC, hingga pengemasan)',
            'color'       => 'purple',
            'icon'        => 'inventory_2',
            'step'        => 2,
        ],
        'shipped' => [
            'label'       => 'Dalam Pengiriman',
            'desc'        => 'Barang dikirim melalui armada vendor atau ekspedisi dengan Surat Jalan / Resi aktif',
            'color'       => 'sky',
            'icon'        => 'local_shipping',
            'step'        => 3,
        ],
        'delivered' => [
            'label'       => 'Tiba di Tujuan',
            'desc'        => 'Barang telah sampai di lokasi pembeli (disertai bukti serah terima / POD)',
            'color'       => 'violet',
            'icon'        => 'where_to_vote',
            'step'        => 4,
        ],
        'completed' => [
            'label'       => 'Selesai (BAST Sah)',
            'desc'        => 'Pembeli telah memeriksa barang dan mengesahkan BAST Digital',
            'color'       => 'emerald',
            'icon'        => 'check_circle',
            'step'        => 5,
        ],
        'cancelled' => [
            'label'       => 'Dibatalkan',
            'desc'        => 'Pesanan dibatalkan atas kesepakatan para pihak',
            'color'       => 'rose',
            'icon'        => 'cancel',
            'step'        => 0,
        ],
    ];
}
