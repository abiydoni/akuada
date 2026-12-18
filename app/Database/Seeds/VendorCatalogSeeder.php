<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class VendorCatalogSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $defaultPassword = password_hash('vendor123', PASSWORD_BCRYPT);

        // 1. Pastikan vendor yang sudah ada (CV Caltic Baru / vendor pertama)
        $existingVendor = $db->table('companies')
            ->where('type', 'vendor')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $calticId = $existingVendor ? (int)$existingVendor['id'] : null;

        // 2. Tambahkan 4 Vendor Baru + Akun Login Vendor
        $newVendors = [
            [
                'key' => 'mitra_office',
                'company' => [
                    'type'                => 'vendor',
                    'company_name'        => 'PT Mitra Office Solusindo',
                    'legal_type'          => 'PT',
                    'npwp'                => '01.345.678.9-012.000',
                    'nib'                 => '9120003456781',
                    'address'             => 'Kawasan Industri Pulogadung Blok B No. 12',
                    'city'                => 'Jakarta Timur',
                    'province'            => 'DKI Jakarta',
                    'business_field'      => 'Alat Tulis Kantor, Mesin Kantor & Furnitur Korporat',
                    'phone'               => '021-46823344',
                    'email'               => 'sales@mitraoffice.com',
                    'pic_name'            => 'Hendro Prasetyo, S.E.',
                    'pic_phone'           => '081288991122',
                    'pic_email'           => 'hendro@mitraoffice.com',
                    'bank_name'           => 'Bank Mandiri',
                    'bank_account_number' => '1230009876543',
                    'bank_account_holder' => 'PT Mitra Office Solusindo',
                    'credit_limit_top'    => 0.00,
                    'credit_used_top'     => 0.00,
                    'cashback_balance'    => 0.00,
                    'commission_rate'     => 3.00,
                    'is_verified'         => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                'user' => [
                    'name'     => 'Hendro Prasetyo (PT Mitra Office)',
                    'email'    => 'vendor@mitraoffice.com',
                    'password' => $defaultPassword,
                    'role'     => 'vendor',
                    'phone'    => '081288991122',
                    'position' => 'Head of Corporate Sales',
                    'avatar'   => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=256&q=80',
                    'status'   => 'active',
                ],
            ],
            [
                'key' => 'techno_prima',
                'company' => [
                    'type'                => 'vendor',
                    'company_name'        => 'PT Techno Prima Nusantara',
                    'legal_type'          => 'PT',
                    'npwp'                => '02.456.789.1-034.000',
                    'nib'                 => '9120005678902',
                    'address'             => 'Cyber Building 2 Lt. 8, Jl. HR Rasuna Said',
                    'city'                => 'Jakarta Selatan',
                    'province'            => 'DKI Jakarta',
                    'business_field'      => 'Perangkat Komputer, Server & Infrastruktur IT',
                    'phone'               => '021-52901188',
                    'email'               => 'enterprise@technoprima.id',
                    'pic_name'            => 'Andi Wijaya',
                    'pic_phone'           => '081377889900',
                    'pic_email'           => 'andi.w@technoprima.id',
                    'bank_name'           => 'Bank BCA',
                    'bank_account_number' => '5240987654',
                    'bank_account_holder' => 'PT Techno Prima Nusantara',
                    'credit_limit_top'    => 0.00,
                    'credit_used_top'     => 0.00,
                    'cashback_balance'    => 0.00,
                    'commission_rate'     => 2.50,
                    'is_verified'         => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                'user' => [
                    'name'     => 'Andi Wijaya (PT Techno Prima)',
                    'email'    => 'vendor@technoprima.id',
                    'password' => $defaultPassword,
                    'role'     => 'vendor',
                    'phone'    => '081377889900',
                    'position' => 'Key Account Director',
                    'avatar'   => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=256&q=80',
                    'status'   => 'active',
                ],
            ],
            [
                'key' => 'garda_k3',
                'company' => [
                    'type'                => 'vendor',
                    'company_name'        => 'PT Garda K3 Indonesia',
                    'legal_type'          => 'PT',
                    'npwp'                => '03.567.890.2-045.000',
                    'nib'                 => '9120007890123',
                    'address'             => 'Ruko Golden Boulevard Blok W No. 5, BSD City',
                    'city'                => 'Tangerang Selatan',
                    'province'            => 'Banten',
                    'business_field'      => 'Perlengkapan K3, Safety APD & Hygiene Industri',
                    'phone'               => '021-5389022',
                    'email'               => 'order@gardak3.co.id',
                    'pic_name'            => 'Bambang Santoso',
                    'pic_phone'           => '081199223344',
                    'pic_email'           => 'bambang@gardak3.co.id',
                    'bank_name'           => 'Bank BNI',
                    'bank_account_number' => '0876543210',
                    'bank_account_holder' => 'PT Garda K3 Indonesia',
                    'credit_limit_top'    => 0.00,
                    'credit_used_top'     => 0.00,
                    'cashback_balance'    => 0.00,
                    'commission_rate'     => 3.00,
                    'is_verified'         => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                'user' => [
                    'name'     => 'Bambang Santoso (PT Garda K3)',
                    'email'    => 'vendor@gardak3.co.id',
                    'password' => $defaultPassword,
                    'role'     => 'vendor',
                    'phone'    => '081199223344',
                    'position' => 'Sales & HSE Specialist',
                    'avatar'   => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=256&q=80',
                    'status'   => 'active',
                ],
            ],
            [
                'key' => 'nusantara_pantry',
                'company' => [
                    'type'                => 'vendor',
                    'company_name'        => 'CV Nusantara Pantry & Hospitality',
                    'legal_type'          => 'CV',
                    'npwp'                => '04.678.901.3-504.000',
                    'nib'                 => '9120008901234',
                    'address'             => 'Jl. Pandanaran No. 48, Semarang Tengah',
                    'city'                => 'Semarang',
                    'province'            => 'Jawa Tengah',
                    'business_field'      => 'Suplai Pantry Kantor, Kopi & Kebutuhan Hotel/Resto',
                    'phone'               => '024-8314567',
                    'email'               => 'sales@nusantarapantry.id',
                    'pic_name'            => 'Siti Rahmawati',
                    'pic_phone'           => '081566778899',
                    'pic_email'           => 'siti@nusantarapantry.id',
                    'bank_name'           => 'Bank BRI',
                    'bank_account_number' => '008301001234509',
                    'bank_account_holder' => 'CV Nusantara Pantry & Hospitality',
                    'credit_limit_top'    => 0.00,
                    'credit_used_top'     => 0.00,
                    'cashback_balance'    => 0.00,
                    'commission_rate'     => 2.50,
                    'is_verified'         => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                'user' => [
                    'name'     => 'Siti Rahmawati (CV Nusantara Pantry)',
                    'email'    => 'vendor@nusantarapantry.id',
                    'password' => $defaultPassword,
                    'role'     => 'vendor',
                    'phone'    => '081566778899',
                    'position' => 'Business Development Manager',
                    'avatar'   => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=256&q=80',
                    'status'   => 'active',
                ],
            ],
        ];

        $vendorIds = [];
        if ($calticId) {
            $vendorIds['caltic'] = $calticId;
        }

        foreach ($newVendors as $nv) {
            $existing = $db->table('companies')
                ->where('company_name', $nv['company']['company_name'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $companyId = (int)$existing['id'];
            } else {
                $db->table('companies')->insert($nv['company']);
                $companyId = (int)$db->insertID();
            }

            $vendorIds[$nv['key']] = $companyId;

            $existingUser = $db->table('users')
                ->where('email', $nv['user']['email'])
                ->get()
                ->getRowArray();

            if (!$existingUser) {
                $userData = $nv['user'];
                $userData['company_id'] = $companyId;
                $userData['created_at'] = $now;
                $userData['updated_at'] = $now;
                $db->table('users')->insert($userData);
            }
        }

        // 3. Daftar Produk per Vendor (masing-masing 4-5 item lengkap dengan price tiers)
        $catalog = [
            // ================= VENDOR EXISTING: CV CALTIC BARU (Room Amenities & Hygiene Hotel) =================
            [
                'vendor_key' => 'caltic',
                'category_id' => 8,
                'name' => 'Hotel Dental Kit Eco-Bamboo Sikat Gigi + Pasta 10g (Box isi 100 Set)',
                'slug' => 'hotel-dental-kit-eco-bamboo-box-100set',
                'sku' => 'CLT-AMN-DTL100',
                'barcode' => '8994102001011',
                'brand' => 'Caltic Amenities',
                'uom' => 'Box (100 Set)',
                'description' => 'Paket sikat gigi hotel ramah lingkungan berbahan gagang bambu halus dengan bulu lembut dan pasta gigi 10 gram dalam kemasan kraft paper eksklusif. Cocok untuk hotel bintang 3-5 dan resort.',
                'spec_details' => "Isi Kemasan: 100 Set per Box\nSikat Gigi: Gagang Bambu Natural 17.5 cm, Soft Bristle\nPasta Gigi: 10g Mint Fresh (BPOM Registered)\nKemasan: Kraft Paper Box (Bisa custom logo hotel min. 50 Box)\nTKDN: 85.00%",
                'price_regular' => 425000.00,
                'moq' => 2,
                'weight_gram' => 3200,
                'stock' => 350,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 85.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1556228578-0d85b1a4d571?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 425000.00],
                    ['min_qty' => 10, 'max_qty' => 24, 'unit_price' => 395000.00],
                    ['min_qty' => 25, 'max_qty' => null, 'unit_price' => 365000.00],
                ],
            ],
            [
                'vendor_key' => 'caltic',
                'category_id' => 8,
                'name' => 'Hotel Bath Soap & Shampoo 30ml Botol Tube Aroma Green Tea (Karton 200 Pcs)',
                'slug' => 'hotel-bath-soap-shampoo-30ml-green-tea-200pcs',
                'sku' => 'CLT-AMN-SHP200',
                'barcode' => '8994102001028',
                'brand' => 'Caltic Amenities',
                'uom' => 'Karton (200 Pcs)',
                'description' => 'Sabun mandi cair dan shampo hotel ukuran 30 ml dengan aroma Green Tea menyegarkan, formula lembut bebas paraben dan telah terdaftar resmi di BPOM.',
                'spec_details' => "Isi Kemasan: 200 Botol Tube 30ml per Karton\nVarian Aroma: Green Tea / Lemongrass\nIzin Edar: BPOM NA18230701122 & Halal MUI\nBotol: PET Transparan Tutup Flip-Top Anti Bocor",
                'price_regular' => 680000.00,
                'moq' => 2,
                'weight_gram' => 7500,
                'stock' => 220,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 82.50,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 680000.00],
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 640000.00],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 595000.00],
                ],
            ],
            [
                'vendor_key' => 'caltic',
                'category_id' => 8,
                'name' => 'Sandal Hotel Premium Terry Cloth Sol Anti-Slip 5mm (Karton 100 Pasang)',
                'slug' => 'sandal-hotel-premium-terry-cloth-anti-slip-100psg',
                'sku' => 'CLT-AMN-SLP100',
                'barcode' => '8994102001035',
                'brand' => 'Caltic Amenities',
                'uom' => 'Karton (100 Pasang)',
                'description' => 'Sandal kamar hotel bahan handuk terry putih tebal dengan sol EVA anti-slip 5 mm. Nyaman digunakan di lantai marmer dan keramik kamar mandi.',
                'spec_details' => "Isi Kemasan: 100 Pasang per Karton (Bungkus OPP Individual)\nMaterial Atas: Cotton Terry Cloth Putih\nSol Bawah: EVA Sponge 5mm Anti-Slip Emboss\nUkuran: All Size Dewasa (28 cm)\nTKDN: 90.00%",
                'price_regular' => 750000.00,
                'moq' => 1,
                'weight_gram' => 6800,
                'stock' => 180,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 90.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1616627561839-074385245ff6?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 750000.00],
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 710000.00],
                    ['min_qty' => 20, 'max_qty' => null, 'unit_price' => 665000.00],
                ],
            ],
            [
                'vendor_key' => 'caltic',
                'category_id' => 8,
                'name' => 'Handuk Mandi Hotel Cotton Combed 550 GSM Ukuran 70x140 cm (Pack 12 Pcs)',
                'slug' => 'handuk-mandi-hotel-cotton-combed-550gsm-12pcs',
                'sku' => 'CLT-LIN-TWL12',
                'barcode' => '8994102001042',
                'brand' => 'Caltic Linen',
                'uom' => 'Pack (12 Pcs)',
                'description' => 'Handuk mandi standar hotel bintang 4 dan 5 berbahan 100% katun murni 550 GSM. Daya serap tinggi, jahitan pinggir double-stitch tahan cuci mesin laundry industri.',
                'spec_details' => "Ukuran: 70 x 140 cm (Bath Towel)\nGramatur: 550 GSM (Berat +/- 540 gram/pcs)\nMaterial: 100% Pure Cotton 20/2 Ring Spun\nWarna: Putih Bersih Hotel Standard\nIsi: 12 Pcs per Pack",
                'price_regular' => 1140000.00,
                'moq' => 1,
                'weight_gram' => 6600,
                'stock' => 95,
                'lead_time_days' => 3,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 92.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1616627547584-bf28cee262db?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 1140000.00],
                    ['min_qty' => 5, 'max_qty' => 14, 'unit_price' => 1060000.00],
                    ['min_qty' => 15, 'max_qty' => null, 'unit_price' => 990000.00],
                ],
            ],
            [
                'vendor_key' => 'caltic',
                'category_id' => 4,
                'name' => 'Cairan Pembersih Lantai & Disinfektan Hotel Grade 5 Liter (Jerigen)',
                'slug' => 'cairan-pembersih-lantai-disinfektan-hotel-grade-5l',
                'sku' => 'CLT-CLN-FLR5L',
                'barcode' => '8994102001059',
                'brand' => 'Caltic CleanPro',
                'uom' => 'Jerigen (5 Liter)',
                'description' => 'Cairan pembersih lantai konsentrat khusus housekeeping hotel dan gedung perkantoran. Aman untuk lantai marmer, granit, dan vinyl dengan aroma sereh & lavender tahan lama.',
                'spec_details' => "Isi Bersih: 5 Liter Jerigen HDPE\nRasio Pengenceran: 1 : 40 (Sangat Hemat)\nSifat: pH Netral (Aman untuk Marmer & Granit)\nIzin Edar: Kemenkes RI PKD",
                'price_regular' => 145000.00,
                'moq' => 4,
                'weight_gram' => 5300,
                'stock' => 400,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 88.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1585421514738-01798e348b17?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 4, 'max_qty' => 11, 'unit_price' => 145000.00],
                    ['min_qty' => 12, 'max_qty' => 35, 'unit_price' => 132000.00],
                    ['min_qty' => 36, 'max_qty' => null, 'unit_price' => 118000.00],
                ],
            ],

            // ================= VENDOR BARU 1: PT MITRA OFFICE SOLUSINDO =================
            [
                'vendor_key' => 'mitra_office',
                'category_id' => 1,
                'name' => 'Kertas Fotocopy PaperOne Digital A4 75 GSM (Karton isi 5 Rim)',
                'slug' => 'kertas-fotocopy-paperone-digital-a4-75gsm-karton',
                'sku' => 'MOS-PAP-A475',
                'barcode' => '8993214500124',
                'brand' => 'PaperOne',
                'uom' => 'Karton (5 Rim)',
                'description' => 'Kertas HVS putih bersih teknologi ProDigi Nanotechnology, anti macet (jam-free guarantee) untuk printer laser, inkjet, dan mesin fotokopi kantor korporat.',
                'spec_details' => "Ukuran: A4 (210 x 297 mm)\nGramatur: 75 GSM\nIsi: 5 Rim / Karton (2.500 Lembar)\nSertifikasi: ISO 9001, ISO 14001, PEFC\nTKDN: 88.42%",
                'price_regular' => 245000.00,
                'moq' => 5,
                'weight_gram' => 12500,
                'stock' => 1500,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 88.42,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1589330694653-dad6d3240e2b?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 245000.00],
                    ['min_qty' => 20, 'max_qty' => 99, 'unit_price' => 232000.00],
                    ['min_qty' => 100, 'max_qty' => null, 'unit_price' => 218000.00],
                ],
            ],
            [
                'vendor_key' => 'mitra_office',
                'category_id' => 1,
                'name' => 'Ordner Arsip Bantex Lever Arch File Folio 7cm PVC (Karton 25 Pcs)',
                'slug' => 'ordner-arsip-bantex-folio-7cm-karton-25pcs',
                'sku' => 'MOS-BNT-ORD25',
                'barcode' => '8993214500285',
                'brand' => 'Bantex',
                'uom' => 'Karton (25 Pcs)',
                'description' => 'Map ordner arsip korporat berlapis PVC tebal dengan mekanik pengunci Rado anti karat dan kantong label punggung yang dapat diganti.',
                'spec_details' => "Ukuran: Folio / F4 (Punggung 7 cm)\nIsi Kemasan: 25 Pcs per Karton\nWarna: Biru Cobalt / Hitam (Request saat checkout)\nMaterial: Karton Board 2.5mm Lapis PVC",
                'price_regular' => 875000.00,
                'moq' => 1,
                'weight_gram' => 11200,
                'stock' => 300,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 76.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1586281380349-632531db7ed4?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 875000.00],
                    ['min_qty' => 5, 'max_qty' => 14, 'unit_price' => 825000.00],
                    ['min_qty' => 15, 'max_qty' => null, 'unit_price' => 780000.00],
                ],
            ],
            [
                'vendor_key' => 'mitra_office',
                'category_id' => 5,
                'name' => 'HP LaserJet Enterprise MFP M430f All-in-One Heavy Duty Network Printer',
                'slug' => 'hp-laserjet-enterprise-mfp-m430f-printer',
                'sku' => 'MOS-HP-M430F',
                'barcode' => '194850239102',
                'brand' => 'HP Enterprise',
                'uom' => 'Unit',
                'description' => 'Printer monokrom laser korporat multifungsi: Print, Copy, Scan, Fax. Kecepatan hingga 42 ppm dengan auto duplex scanner dan keamanan HP Sure Start.',
                'spec_details' => "Kecepatan Cetak: Hingga 42 ppm (A4)\nDuty Cycle: 100.000 halaman/bulan\nKonektivitas: Gigabit Ethernet, USB 2.0, AirPrint\nGaransi: 1 Tahun HP Onsite Service Enterprise",
                'price_regular' => 9850000.00,
                'moq' => 1,
                'weight_gram' => 18000,
                'stock' => 30,
                'lead_time_days' => 3,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 35.80,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 2, 'unit_price' => 9850000.00],
                    ['min_qty' => 3, 'max_qty' => 9, 'unit_price' => 9450000.00],
                    ['min_qty' => 10, 'max_qty' => null, 'unit_price' => 8950000.00],
                ],
            ],
            [
                'vendor_key' => 'mitra_office',
                'category_id' => 7,
                'name' => 'Kursi Kerja Ergonomis Pexio Jervis Mesh Chair with 3D Armrest & Lumbar Support',
                'slug' => 'pexio-jervis-ergonomic-mesh-chair-kursi-kantor',
                'sku' => 'MOS-PEX-JERVIS',
                'barcode' => '899551203948',
                'brand' => 'Pexio',
                'uom' => 'Unit',
                'description' => 'Kursi kerja ergonomis standar kesehatan postur K3 perkantoran. Sandaran mesh breathable Korea, gaslift Class 4 BIFMA Certified tahan beban hingga 150 kg.',
                'spec_details' => "Material: Breathable Mesh Korea, Nylon Base BIFMA X5.1\nFitur: 3D Adjustable Armrest, Lumbar Support, Reclining Lock\nGaransi: 2 Tahun Mekanisme & Gaslift Resmi",
                'price_regular' => 1850000.00,
                'moq' => 2,
                'weight_gram' => 16500,
                'stock' => 85,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 52.30,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1580481077195-c2f82d13470f?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 1850000.00],
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 1680000.00],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 1520000.00],
                ],
            ],

            // ================= VENDOR BARU 2: PT TECHNO PRIMA NUSANTARA =================
            [
                'vendor_key' => 'techno_prima',
                'category_id' => 2,
                'name' => 'Lenovo ThinkPad T14 Gen 4 Core i7-1365U vPro 16GB 512GB SSD Windows 11 Pro',
                'slug' => 'lenovo-thinkpad-t14-gen4-core-i7-vpro-16gb-enterprise',
                'sku' => 'TPN-LNV-T14G4',
                'barcode' => '196803209844',
                'brand' => 'Lenovo Enterprise',
                'uom' => 'Unit',
                'description' => 'Laptop bisnis standar korporat dengan durabilitas militer MIL-STD-810H, keamanan ThinkShield, dTPM 2.0, dan garansi resmi Lenovo Premier Support 3 Tahun Onsite.',
                'spec_details' => "Processor: Intel Core i7-1365U vPro\nRAM: 16GB DDR5 4800MHz\nStorage: 512GB PCIe Gen4 NVMe\nDisplay: 14.0\" WUXGA IPS Antiglare 400 nits\nOS: Windows 11 Pro Corporate\nGaransi: 3 Tahun Premier Support Onsite",
                'price_regular' => 20500000.00,
                'moq' => 1,
                'weight_gram' => 2200,
                'stock' => 45,
                'lead_time_days' => 3,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 42.15,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 20500000.00],
                    ['min_qty' => 5, 'max_qty' => 14, 'unit_price' => 19750000.00],
                    ['min_qty' => 15, 'max_qty' => null, 'unit_price' => 18900000.00],
                ],
            ],
            [
                'vendor_key' => 'techno_prima',
                'category_id' => 2,
                'name' => 'Dell UltraSharp U2424HE 24" Full HD IPS 120Hz USB-C Hub Business Monitor',
                'slug' => 'dell-ultrasharp-u2424he-24-usbc-hub-monitor',
                'sku' => 'TPN-DEL-U2424HE',
                'barcode' => '0884116450129',
                'brand' => 'Dell Business',
                'uom' => 'Unit',
                'description' => 'Monitor bisnis 24 inci dengan hub USB-C 90W Power Delivery & RJ45 Ethernet bawaan. Nyaman untuk kerja seharian dengan sertifikasi ComfortView Plus rendah cahaya biru.',
                'spec_details' => "Panel: 23.8\" IPS Full HD (1920x1080) 120Hz\nColor Gamut: 100% sRGB, 85% DCI-P3\nPorts: USB-C 90W PD, HDMI, DisplayPort, RJ45 LAN\nGaransi: 3 Tahun Dell Advanced Exchange Service",
                'price_regular' => 4950000.00,
                'moq' => 1,
                'weight_gram' => 6400,
                'stock' => 60,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 30.00,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 4950000.00],
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 4750000.00],
                    ['min_qty' => 20, 'max_qty' => null, 'unit_price' => 4500000.00],
                ],
            ],
            [
                'vendor_key' => 'techno_prima',
                'category_id' => 2,
                'name' => 'Cisco Catalyst 1000 Series 24-Port Gigabit Managed Switch (C1000-24T-4G-L)',
                'slug' => 'cisco-catalyst-1000-24port-gigabit-managed-switch',
                'sku' => 'TPN-CSCO-C1000',
                'barcode' => '0882658849301',
                'brand' => 'Cisco Systems',
                'uom' => 'Unit',
                'description' => 'Switch jaringan enterprise untuk ruang server kantor pusat dan cabang. 24 port 10/100/1000 + 4x 1G SFP uplink, desain fanless hening.',
                'spec_details' => "Port: 24x 10/100/1000 RJ45 + 4x 1G SFP Uplinks\nSwitching Capacity: 56 Gbps\nManagement: Web UI, CLI, SNMP\nGaransi: Cisco Enhanced Limited Lifetime Warranty",
                'price_regular' => 13500000.00,
                'moq' => 1,
                'weight_gram' => 4500,
                'stock' => 20,
                'lead_time_days' => 4,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 28.50,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 2, 'unit_price' => 13500000.00],
                    ['min_qty' => 3, 'max_qty' => 9, 'unit_price' => 12950000.00],
                    ['min_qty' => 10, 'max_qty' => null, 'unit_price' => 12400000.00],
                ],
            ],
            [
                'vendor_key' => 'techno_prima',
                'category_id' => 2,
                'name' => 'UPS APC Smart-UPS 1500VA LCD 230V (SMC1500IC) Pure Sine Wave',
                'slug' => 'ups-apc-smart-ups-1500va-lcd-smc1500ic',
                'sku' => 'TPN-APC-1500VA',
                'barcode' => '0731304338185',
                'brand' => 'APC by Schneider',
                'uom' => 'Unit',
                'description' => 'UPS server dan perangkat jaringan dengan keluaran Pure Sine Wave, layar LCD informatif, dan fitur SmartConnect Cloud Monitoring.',
                'spec_details' => "Kapasitas Daya: 1500VA / 900 Watt\nOutput: Pure Sine Wave 230V, 8x IEC C13 Outlets\nInterface: USB, SmartConnect Ethernet Port\nGaransi: 2 Tahun Resmi Schneider Electric Indonesia",
                'price_regular' => 7650000.00,
                'moq' => 1,
                'weight_gram' => 24100,
                'stock' => 25,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 25.00,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 3, 'unit_price' => 7650000.00],
                    ['min_qty' => 4, 'max_qty' => 9, 'unit_price' => 7350000.00],
                    ['min_qty' => 10, 'max_qty' => null, 'unit_price' => 6950000.00],
                ],
            ],

            // ================= VENDOR BARU 3: PT GARDA K3 INDONESIA =================
            [
                'vendor_key' => 'garda_k3',
                'category_id' => 3,
                'name' => 'Krisbow Safety Helmet V-Gard ANSI Type 1 + Chin Strap (Karton 20 Pcs)',
                'slug' => 'krisbow-safety-helmet-vgard-ansi-karton-20pcs',
                'sku' => 'GK3-HLM-VG20',
                'barcode' => '899478201299',
                'brand' => 'Krisbow Pro',
                'uom' => 'Karton (20 Pcs)',
                'description' => 'Helm pengaman proyek standar SNI dan ANSI/ISEA Z89.1 Type 1 Class E & G. Dilengkapi ratchet adjustment 4-point suspension dan tali dagu elastis.',
                'spec_details' => "Material: HDPE Tahan Benturan & Dielektrik\nWarna: Putih / Kuning / Merah / Biru\nSertifikasi: SNI ISO 3873:2012, ANSI Z89.1\nIsi Kemasan: 20 Pcs per Karton",
                'price_regular' => 1150000.00,
                'moq' => 2,
                'weight_gram' => 8400,
                'stock' => 250,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 65.10,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1578873375972-04e8d3886f4a?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 1150000.00],
                    ['min_qty' => 10, 'max_qty' => 49, 'unit_price' => 1050000.00],
                    ['min_qty' => 50, 'max_qty' => null, 'unit_price' => 960000.00],
                ],
            ],
            [
                'vendor_key' => 'garda_k3',
                'category_id' => 3,
                'name' => 'Rompi Safety Reflektif Proyek 3M Scotchlite High-Visibility (Pack 10 Pcs)',
                'slug' => 'rompi-safety-reflektif-3m-scotchlite-pack-10pcs',
                'sku' => 'GK3-VST-3M10',
                'barcode' => '899478201312',
                'brand' => 'GardaSafe',
                'uom' => 'Pack (10 Pcs)',
                'description' => 'Rompi keselamatan kerja jaring breathable dengan pita reflektif 3M Scotchlite 5 cm untuk visibilitas maksimal di proyek malam hari maupun gudang logistik.',
                'spec_details' => "Standar: ANSI/ISEA 107 Class 2\nMaterial: Polyester Mesh 120 GSM + Resleting Heavy Duty\nWarna: Hijau Stabilo / Oranye\nIsi Kemasan: 10 Pcs per Pack",
                'price_regular' => 580000.00,
                'moq' => 2,
                'weight_gram' => 2500,
                'stock' => 300,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 74.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1504307651254-35680f356dfd?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 580000.00],
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 535000.00],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 490000.00],
                ],
            ],
            [
                'vendor_key' => 'garda_k3',
                'category_id' => 3,
                'name' => 'Sepatu Safety Boots Cheetah 7106H Steel Toe Cap Oil-Resistant SNI',
                'slug' => 'sepatu-safety-boots-cheetah-7106h-steel-toe-sni',
                'sku' => 'GK3-SHO-CHT7106',
                'barcode' => '899478201350',
                'brand' => 'Cheetah Safety',
                'uom' => 'Pasang',
                'description' => 'Sepatu safety kulit asli dengan pelindung besi 200 Joule di ujung kaki, sol PU dual-density tahan oli, anti-slip, dan bersertifikat SNI 7079.',
                'spec_details' => "Standar: SNI 7079:2009 & EN ISO 20345\nToe Cap: Steel 200 Joule Impact Resistant\nOutsole: Dual Density PU Anti-Slip & Oil Resistant\nUkuran Tersedia: 38 - 45",
                'price_regular' => 465000.00,
                'moq' => 5,
                'weight_gram' => 1400,
                'stock' => 200,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 68.50,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 465000.00],
                    ['min_qty' => 20, 'max_qty' => 49, 'unit_price' => 435000.00],
                    ['min_qty' => 50, 'max_qty' => null, 'unit_price' => 405000.00],
                ],
            ],
            [
                'vendor_key' => 'garda_k3',
                'category_id' => 4,
                'name' => 'Dettol Pro Solutions Antibacterial Hand Wash 5 Liter Jerigen',
                'slug' => 'dettol-pro-solutions-antibacterial-handwash-5l',
                'sku' => 'GK3-DET-HW5L',
                'barcode' => '899123049588',
                'brand' => 'Dettol Professional',
                'uom' => 'Jerigen (5 Liter)',
                'description' => 'Sabun cuci tangan cair antibakteri khusus korporat, pabrik, dan perkantoran. Membunuh 99.9% kuman dan bakteri dengan aroma pinus segar.',
                'spec_details' => "Isi Bersih: 5 Liter Jerigen Industri\nIzin Edar: Kemenkes RI PKD 20501120934\nKemasan: Jerigen HDPE Anti Bocor\nStandar: BPOM & Halal MUI",
                'price_regular' => 285000.00,
                'moq' => 3,
                'weight_gram' => 5500,
                'stock' => 400,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 3.00,
                'tkdn_percent' => 78.50,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 3, 'max_qty' => 9, 'unit_price' => 285000.00],
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 265000.00],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 245000.00],
                ],
            ],

            // ================= VENDOR BARU 4: CV NUSANTARA PANTRY & HOSPITALITY =================
            [
                'vendor_key' => 'nusantara_pantry',
                'category_id' => 6,
                'name' => 'Paket Pantry Korporat: Kopi Biji Arabica 5Kg + Gula Sachet 500 Pcs + Teh Celup',
                'slug' => 'paket-pantry-korporat-arabica-gula-teh-bulanan',
                'sku' => 'NPH-PNT-PKT01',
                'barcode' => '899701239845',
                'brand' => 'Nusantara Roast',
                'uom' => 'Paket',
                'description' => 'Paket lengkap suplai pantry bulanan kantor & hotel (estimasi 50 karyawan). Berisi biji kopi Arabica specialty sangrai fresh, gula sachet higienis 8g, dan teh celup melati.',
                'spec_details' => "Isi Paket:\n- 5x 1Kg Kopi Biji Arabica Mandheling Medium Roast\n- 1 Karton (500 Sachet) Gula Tebu Higienis 8g\n- 4 Box (100 Kantung) Teh Celup Melati Premium\nKemasan kedap udara dengan valve degassing",
                'price_regular' => 950000.00,
                'moq' => 1,
                'weight_gram' => 8000,
                'stock' => 120,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 95.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1509785307050-d4066910ec1e?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 950000.00],
                    ['min_qty' => 5, 'max_qty' => 14, 'unit_price' => 895000.00],
                    ['min_qty' => 15, 'max_qty' => null, 'unit_price' => 840000.00],
                ],
            ],
            [
                'vendor_key' => 'nusantara_pantry',
                'category_id' => 6,
                'name' => 'Teh Celup Hotel & Meeting Room Dilmah Gourmet Ceylon (Karton 500 Tea Bags)',
                'slug' => 'teh-celup-hotel-meeting-room-ceylon-500-teabags',
                'sku' => 'NPH-TEA-CYL500',
                'barcode' => '899701239869',
                'brand' => 'Nusantara Hospitality',
                'uom' => 'Karton (500 Kantung)',
                'description' => 'Teh celup premium kemasan individual envelope foil untuk kamar hotel, ruang meeting eksekutif, dan lounge perkantoran. Aroma segar terjaga.',
                'spec_details' => "Isi Kemasan: 500 Envelope Tea Bags per Karton\nVarian: English Breakfast / Earl Grey / Jasmine Green\nSertifikasi: BPOM RI & Halal MUI\nShelf Life: 24 Bulan",
                'price_regular' => 625000.00,
                'moq' => 2,
                'weight_gram' => 2200,
                'stock' => 180,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 70.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1597318181409-cf64d0b5d8a2?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 625000.00],
                    ['min_qty' => 10, 'max_qty' => 24, 'unit_price' => 585000.00],
                    ['min_qty' => 25, 'max_qty' => null, 'unit_price' => 545000.00],
                ],
            ],
            [
                'vendor_key' => 'nusantara_pantry',
                'category_id' => 6,
                'name' => 'Dispenser Air Galon Bawah Modena DD 7106L Stainless Steel Hot Cold Normal',
                'slug' => 'dispenser-air-galon-bawah-modena-stainless-korporat',
                'sku' => 'NPH-DSP-MD7106',
                'barcode' => '899701239890',
                'brand' => 'Modena Commercial',
                'uom' => 'Unit',
                'description' => 'Dispenser air galon bawah berbahan tangki stainless steel food grade SUS 304 dengan kunci pengaman air panas dan kompresor hemat daya untuk pantry kantor.',
                'spec_details' => "Tipe: Bottom Loading (Galon Bawah)\nTangki: Stainless Steel SUS 304 Anti Karat\nSuhu: Panas >= 90°C, Dingin <= 10°C, Normal\nDaya: Heating 190W / Cooling 100W\nGaransi: 1 Tahun Resmi Modena",
                'price_regular' => 2650000.00,
                'moq' => 1,
                'weight_gram' => 17500,
                'stock' => 35,
                'lead_time_days' => 2,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 45.00,
                'is_sample_available' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 2, 'unit_price' => 2650000.00],
                    ['min_qty' => 3, 'max_qty' => 9, 'unit_price' => 2490000.00],
                    ['min_qty' => 10, 'max_qty' => null, 'unit_price' => 2350000.00],
                ],
            ],
            [
                'vendor_key' => 'nusantara_pantry',
                'category_id' => 6,
                'name' => 'Paper Cup Kopi Hot 8oz Double Wall + Lid Tutup Hitam (Karton 500 Set)',
                'slug' => 'paper-cup-kopi-hot-8oz-double-wall-lid-500set',
                'sku' => 'NPH-CUP-8OZ500',
                'barcode' => '899701239913',
                'brand' => 'Nusantara Pack',
                'uom' => 'Karton (500 Set)',
                'description' => 'Gelas kertas tahan panas 8oz (240 ml) dinding ganda sehingga tidak panas di tangan, lengkap dengan tutup hitam food-grade untuk coffee break meeting dan tamu kantor.',
                'spec_details' => "Kapasitas: 8oz / 240 ml\nTipe: Double Wall Kraft Food Grade (BPA Free)\nIsi Kemasan: 500 Pcs Cup + 500 Pcs Tutup Hitam\nTKDN: 90.00%",
                'price_regular' => 540000.00,
                'moq' => 2,
                'weight_gram' => 7200,
                'stock' => 240,
                'lead_time_days' => 1,
                'is_taxable' => 1,
                'ppn_percent' => 11.00,
                'vendor_fee_percent' => 2.50,
                'tkdn_percent' => 90.00,
                'is_sample_available' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=600&q=80',
                'tiers' => [
                    ['min_qty' => 2, 'max_qty' => 9, 'unit_price' => 540000.00],
                    ['min_qty' => 10, 'max_qty' => 24, 'unit_price' => 505000.00],
                    ['min_qty' => 25, 'max_qty' => null, 'unit_price' => 475000.00],
                ],
            ],
        ];

        $sampleVariantsBySku = [
            'CLT-AMN-SHP200' => [
                ['label' => 'Green Tea',   'attrs' => ['Aroma' => 'Green Tea'],   'price' => 680000.00, 'stock' => 120, 'code' => 'GT'],
                ['label' => 'Lemongrass',  'attrs' => ['Aroma' => 'Lemongrass'],  'price' => 695000.00, 'stock' => 80,  'code' => 'LG'],
                ['label' => 'White Tea',   'attrs' => ['Aroma' => 'White Tea'],   'price' => 710000.00, 'stock' => 60,  'code' => 'WT'],
            ],
            'CLT-LIN-TWL12' => [
                ['label' => 'Putih',       'attrs' => ['Warna' => 'Putih'],       'color' => 'Putih',   'price' => 1140000.00, 'stock' => 60, 'code' => 'WHT'],
                ['label' => 'Abu-abu',     'attrs' => ['Warna' => 'Abu-abu'],     'color' => 'Abu-abu', 'price' => 1180000.00, 'stock' => 25, 'code' => 'GRY'],
                ['label' => 'Navy',        'attrs' => ['Warna' => 'Navy'],        'color' => 'Navy',    'price' => 1200000.00, 'stock' => 20, 'code' => 'NVY'],
            ],
            'MOS-BNT-ORD25' => [
                ['label' => 'Biru',        'attrs' => ['Warna' => 'Biru'],        'color' => 'Biru',    'price' => 785000.00, 'stock' => 90, 'code' => 'BLU'],
                ['label' => 'Hitam',       'attrs' => ['Warna' => 'Hitam'],       'color' => 'Hitam',   'price' => 785000.00, 'stock' => 80, 'code' => 'BLK'],
                ['label' => 'Merah',       'attrs' => ['Warna' => 'Merah'],       'color' => 'Merah',   'price' => 795000.00, 'stock' => 45, 'code' => 'RED'],
            ],
            'MOS-PEX-JERVIS' => [
                ['label' => 'Hitam',       'attrs' => ['Warna' => 'Hitam'],       'color' => 'Hitam',   'price' => 2450000.00, 'stock' => 30, 'code' => 'BLK'],
                ['label' => 'Abu-abu',     'attrs' => ['Warna' => 'Abu-abu'],     'color' => 'Abu-abu', 'price' => 2550000.00, 'stock' => 20, 'code' => 'GRY'],
            ],
            'TPN-LNV-T14G4' => [
                ['label' => '16GB / 512GB SSD', 'attrs' => ['RAM & SSD' => '16GB / 512GB SSD'], 'price' => 19500000.00, 'stock' => 25, 'code' => '16G512'],
                ['label' => '32GB / 1TB SSD',   'attrs' => ['RAM & SSD' => '32GB / 1TB SSD'],   'price' => 23200000.00, 'stock' => 15, 'code' => '32G1TB'],
            ],
            'GK3-HLM-VG20' => [
                ['label' => 'Kuning',      'attrs' => ['Warna' => 'Kuning'],      'color' => 'Kuning',  'price' => 1350000.00, 'stock' => 50, 'code' => 'YLW'],
                ['label' => 'Putih',       'attrs' => ['Warna' => 'Putih'],       'color' => 'Putih',   'price' => 1350000.00, 'stock' => 45, 'code' => 'WHT'],
                ['label' => 'Biru',        'attrs' => ['Warna' => 'Biru'],        'color' => 'Biru',    'price' => 1350000.00, 'stock' => 30, 'code' => 'BLU'],
                ['label' => 'Merah',       'attrs' => ['Warna' => 'Merah'],       'color' => 'Merah',   'price' => 1350000.00, 'stock' => 25, 'code' => 'RED'],
            ],
            'GK3-SHO-CHT7106' => [
                ['label' => 'Ukuran 40',   'attrs' => ['Ukuran' => '40'],         'price' => 545000.00, 'stock' => 40, 'code' => '40'],
                ['label' => 'Ukuran 41',   'attrs' => ['Ukuran' => '41'],         'price' => 545000.00, 'stock' => 50, 'code' => '41'],
                ['label' => 'Ukuran 42',   'attrs' => ['Ukuran' => '42'],         'price' => 545000.00, 'stock' => 60, 'code' => '42'],
                ['label' => 'Ukuran 43',   'attrs' => ['Ukuran' => '43'],         'price' => 545000.00, 'stock' => 45, 'code' => '43'],
                ['label' => 'Ukuran 44',   'attrs' => ['Ukuran' => '44'],         'price' => 565000.00, 'stock' => 25, 'code' => '44'],
            ],
            'NPH-TEA-CYL500' => [
                ['label' => 'English Breakfast', 'attrs' => ['Varian' => 'English Breakfast'], 'price' => 625000.00, 'stock' => 70, 'code' => 'EB'],
                ['label' => 'Earl Grey',         'attrs' => ['Varian' => 'Earl Grey'],         'price' => 645000.00, 'stock' => 60, 'code' => 'EG'],
                ['label' => 'Jasmine Green',     'attrs' => ['Varian' => 'Jasmine Green'],     'price' => 635000.00, 'stock' => 50, 'code' => 'JG'],
            ],
        ];

        $insertedProducts = 0;
        $insertedVariants = 0;
        foreach ($catalog as $item) {
            $vendorId = $vendorIds[$item['vendor_key']] ?? null;
            if (!$vendorId) {
                continue;
            }

            $sku = $item['sku'];
            $tiers = $item['tiers'] ?? [];
            unset($item['vendor_key'], $item['tiers']);

            $existingProd = $db->table('products')
                ->where('sku', $sku)
                ->get()
                ->getRowArray();

            if ($existingProd) {
                $productId = (int)$existingProd['id'];
            } else {
                $item['vendor_company_id'] = $vendorId;
                $item['status'] = 'active';
                $item['created_at'] = $now;
                $item['updated_at'] = $now;
                $db->table('products')->insert($item);
                $productId = (int)$db->insertID();
                $insertedProducts++;
            }

            // Insert price tiers if not yet present for this product
            $existingTierCount = $db->table('product_price_tiers')
                ->where('product_id', $productId)
                ->countAllResults();

            if ($existingTierCount === 0 && !empty($tiers)) {
                foreach ($tiers as $t) {
                    $db->table('product_price_tiers')->insert([
                        'product_id' => $productId,
                        'min_qty'    => $t['min_qty'],
                        'max_qty'    => $t['max_qty'],
                        'unit_price' => $t['unit_price'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Insert sample product variants if configured & not yet present
            if (!empty($sampleVariantsBySku[$sku]) && $db->tableExists('product_variants')) {
                $existingVariantCount = $db->table('product_variants')
                    ->where('product_id', $productId)
                    ->countAllResults();

                if ($existingVariantCount === 0) {
                    foreach ($sampleVariantsBySku[$sku] as $v) {
                        $db->table('product_variants')->insert([
                            'product_id'      => $productId,
                            'color'           => $v['color'] ?? null,
                            'material'        => $v['material'] ?? null,
                            'variant_label'   => $v['label'],
                            'attributes_json' => json_encode($v['attrs'], JSON_UNESCAPED_UNICODE),
                            'sku'             => $sku . '-' . $v['code'],
                            'price_regular'   => $v['price'],
                            'stock'           => $v['stock'],
                            'image_url'       => null,
                            'is_active'       => 1,
                            'created_at'      => $now,
                            'updated_at'      => $now,
                        ]);
                        $insertedVariants++;
                    }
                }
            }
        }

        echo "Seeder selesai! Vendor aktif: " . count($vendorIds) . " | Produk baru ditambahkan: {$insertedProducts} | Varian baru ditambahkan: {$insertedVariants}\n";
    }
}
