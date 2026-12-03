<?php

/*
 * Langkah implementasi FoodTrace di cabang atau PT lain dalam grup.
 * 'when' dihitung terhadap hari go-live (H). 'pic' = penanggung jawab.
 * Setiap butir punya kunci unik supaya bisa dicentang per perusahaan.
 */
return [
    'intro' => 'Panduan ini dipakai cabang atau PT dalam grup (misalnya PT Sarana Kulina, cabang Palembang, Surabaya, Bandung) yang akan beralih ke FoodTrace. '
        .'Alur kerja FoodTrace sama dengan LARGO, jadi tim gudang yang sudah memakai LARGO bisa menjadi pelatih. '
        .'Rata-rata persiapan 6 minggu sebelum go-live untuk satu gudang.',

    'phases' => [
        [
            'key' => 'p0', 'title' => 'Keputusan dan tim proyek', 'when' => 'Minggu −6',
            'goal' => 'Semua pihak sepakat tanggal go-live dan tahu perannya.',
            'items' => [
                ['key' => 'p0_sponsor', 'text' => 'Tetapkan sponsor (direksi/GM cabang) dan PIC proyek cabang.', 'pic' => 'Manajemen cabang', 'out' => 'SK / memo tim proyek'],
                ['key' => 'p0_keyuser', 'text' => 'Tunjuk key user per fungsi: inbound, outbound, QC, inventori, dan IT. Utamakan yang sudah mahir LARGO.', 'pic' => 'PIC cabang', 'out' => 'Daftar key user'],
                ['key' => 'p0_date', 'text' => 'Pilih tanggal go-live di hari sepi (hindari akhir bulan, menjelang Lebaran/Natal, dan hari puncak pengiriman).', 'pic' => 'PIC cabang + tim pusat', 'out' => 'Jadwal proyek'],
                ['key' => 'p0_scope', 'text' => 'Tentukan cakupan: gudang mana, company code SAP, owner/titipan, dan proses yang ikut (inbound, outbound, opname, POD).', 'pic' => 'PIC cabang', 'out' => 'Dokumen cakupan'],
                ['key' => 'p0_kickoff', 'text' => 'Rapat kick-off: perkenalkan FoodTrace dengan akun demo dan menu Panduan Pengguna.', 'pic' => 'Tim pusat', 'out' => 'Notulen kick-off'],
            ],
        ],
        [
            'key' => 'p1', 'title' => 'Persiapan data master', 'when' => 'Minggu −5 s.d. −3',
            'goal' => 'Data barang, lokasi, mitra, dan pengguna siap dalam format template.',
            'items' => [
                ['key' => 'p1_company', 'text' => 'Kode perusahaan (company code SAP, misal 08-SARKUL), kode gudang, alamat, dan zona waktu (WIB/WITA/WIT).', 'pic' => 'IT cabang', 'out' => 'Data perusahaan & gudang', 'tpl' => null],
                ['key' => 'p1_items', 'text' => 'Daftar barang dari SAP lengkap dengan kelas suhu (chill/frozen/dry), batas suhu, halal, catch weight, satuan, dan umur simpan.', 'pic' => 'Key user inventori + QC', 'out' => 'Template Barang terisi', 'tpl' => 'barang'],
                ['key' => 'p1_locs', 'text' => 'Peta lokasi gudang: zona, lorong, kolom, level, kapasitas palet, pick face, bunker, dock, staging, area QC, dan lokasi khusus halal/non-halal.', 'pic' => 'Kepala gudang', 'out' => 'Template Lokasi terisi + denah', 'tpl' => 'lokasi'],
                ['key' => 'p1_cust', 'text' => 'Pelanggan dengan rute (shipping group) dan sisa umur simpan minimum yang diminta (misal hotel 60 hari).', 'pic' => 'Admin outbound + sales', 'out' => 'Template Pelanggan terisi', 'tpl' => 'pelanggan'],
                ['key' => 'p1_vend', 'text' => 'Pemasok (lokal dan impor) sesuai kode SAP.', 'pic' => 'Admin inbound + purchasing', 'out' => 'Template Pemasok terisi', 'tpl' => 'pemasok'],
                ['key' => 'p1_users', 'text' => 'Daftar pengguna dan perannya (admin, manajer, supervisor, inbound, outbound, QC, operator, checker, sopir, auditor).', 'pic' => 'PIC cabang', 'out' => 'Template Pengguna terisi', 'tpl' => 'pengguna'],
                ['key' => 'p1_review', 'text' => 'Validasi data oleh tim pusat: kode ganda, kelas suhu kosong, lokasi tanpa zona.', 'pic' => 'Tim pusat', 'out' => 'Data master final'],
            ],
        ],
        [
            'key' => 'p2', 'title' => 'Perangkat dan jaringan', 'when' => 'Minggu −4 s.d. −2',
            'goal' => 'Handheld, printer, dan Wi-Fi siap dipakai di cold room.',
            'items' => [
                ['key' => 'p2_wifi', 'text' => 'Survei dan uji sinyal Wi-Fi di setiap lorong chiller, freezer, dock, dan staging. Tambah access point bila ada titik mati.', 'pic' => 'IT cabang', 'out' => 'Hasil survei sinyal'],
                ['key' => 'p2_hh', 'text' => 'Handheld Android dengan pemindai barcode dan browser Chrome, tahan suhu dingin. Jumlah: satu per operator per shift ditambah 20% cadangan.', 'pic' => 'IT cabang', 'out' => 'Daftar perangkat'],
                ['key' => 'p2_hhsetup', 'text' => 'Buka alamat /hh di setiap handheld, isi Pengaturan (gudang, printer), lalu Add to Home Screen.', 'pic' => 'IT cabang', 'out' => 'Handheld siap'],
                ['key' => 'p2_printer', 'text' => 'Printer label (Zebra/TSC, ZPL) dengan IP tetap, label 100×150 mm, dan pita/kertas cadangan.', 'pic' => 'IT cabang', 'out' => 'Printer terpasang'],
                ['key' => 'p2_loclabel', 'text' => 'Cetak dan tempel label barcode di setiap lokasi rak, lantai, dock, dan staging.', 'pic' => 'Kepala gudang', 'out' => 'Label lokasi terpasang'],
                ['key' => 'p2_thermo', 'text' => 'Termometer probe terkalibrasi untuk penerimaan dan loading (sertifikat kalibrasi masih berlaku).', 'pic' => 'QC', 'out' => 'Sertifikat kalibrasi'],
                ['key' => 'p2_pc', 'text' => 'PC/laptop untuk admin inbound, outbound, dan manajer, dengan akses internet ke alamat FoodTrace.', 'pic' => 'IT cabang', 'out' => 'PC siap'],
            ],
        ],
        [
            'key' => 'p3', 'title' => 'Integrasi SAP', 'when' => 'Minggu −4 s.d. −2',
            'goal' => 'SO/PO dari SAP masuk otomatis, GR/GI kembali ke SAP.',
            'items' => [
                ['key' => 'p3_token', 'text' => 'Buat token API untuk company code cabang (SAP_TOKEN_... di file .env) dan serahkan ke tim SAP lewat jalur aman.', 'pic' => 'Admin sistem pusat', 'out' => 'Token API'],
                ['key' => 'p3_send', 'text' => 'Tim SAP mengarahkan pengiriman SO (obj_type 17) dan PO (obj_type 22) ke /api/v1/sap/documents, dengan format JSON yang sama seperti ke LARGO.', 'pic' => 'Tim SAP', 'out' => 'Konfigurasi SAP'],
                ['key' => 'p3_pull', 'text' => 'Tim SAP mengambil GR dan GI dari /api/v1/sap/goods-receipts dan /goods-issues, lalu mengirim ack.', 'pic' => 'Tim SAP', 'out' => 'Job pengambilan GR/GI'],
                ['key' => 'p3_test', 'text' => 'Uji minimal 5 PO dan 10 SO dari awal sampai GR/GI, termasuk dokumen ganda dan dokumen yang diubah.', 'pic' => 'Key user + tim SAP', 'out' => 'Berita acara uji integrasi'],
            ],
        ],
        [
            'key' => 'p4', 'title' => 'Konfigurasi FoodTrace', 'when' => 'Minggu −2',
            'goal' => 'Perusahaan cabang siap di FoodTrace dengan data master final.',
            'items' => [
                ['key' => 'p4_setup', 'text' => 'Buat perusahaan dan gudang cabang, impor lokasi, barang, mitra, dan pengguna dari template.', 'pic' => 'Admin sistem pusat', 'out' => 'Data di FoodTrace'],
                ['key' => 'p4_check', 'text' => 'Key user memeriksa data hasil impor di menu Master Data (sampling 10% barang dan lokasi).', 'pic' => 'Key user', 'out' => 'Daftar koreksi'],
                ['key' => 'p4_prod', 'text' => 'Matikan mode demo untuk produksi (FOODTRACE_DEMO=false) dan ganti semua kata sandi sementara.', 'pic' => 'Admin sistem pusat', 'out' => 'Sistem produksi'],
            ],
        ],
        [
            'key' => 'p5', 'title' => 'Pelatihan', 'when' => 'Minggu −2 s.d. −1',
            'goal' => 'Setiap pengguna lulus praktik sesuai perannya.',
            'items' => [
                ['key' => 'p5_ttt', 'text' => 'Train-the-trainer: key user LARGO mempelajari bedanya di menu Panduan → "Untuk pengguna LARGO" dan fungsi berlabel BARU.', 'pic' => 'Tim pusat', 'out' => 'Pelatih internal'],
                ['key' => 'p5_web', 'text' => 'Pelatihan web per peran: admin inbound, admin outbound, manajer (opname, recall, dasbor), dan auditor.', 'pic' => 'Pelatih internal', 'out' => 'Daftar hadir'],
                ['key' => 'p5_hh', 'text' => 'Pelatihan handheld di lantai gudang: receiving, tally, putaway, picking, checker, loading, POD, cek LPN, pindah, opname.', 'pic' => 'Pelatih internal', 'out' => 'Daftar hadir'],
                ['key' => 'p5_exam', 'text' => 'Uji praktik memakai data demo; pengguna yang belum lulus diulang.', 'pic' => 'Pelatih internal', 'out' => 'Hasil uji praktik'],
                ['key' => 'p5_sop', 'text' => 'Sesuaikan SOP gudang cabang (penerimaan suhu, Hold, recall, POD) dengan alur FoodTrace.', 'pic' => 'Kepala gudang + QC', 'out' => 'SOP revisi'],
            ],
        ],
        [
            'key' => 'p6', 'title' => 'Migrasi stok awal (cut-off)', 'when' => 'H−2 s.d. H−1',
            'goal' => 'Saldo stok di FoodTrace sama dengan fisik dan SAP.',
            'items' => [
                ['key' => 'p6_freeze', 'text' => 'Umumkan cut-off: hentikan penerimaan dan pengiriman sementara, selesaikan dokumen yang masih berjalan di sistem lama.', 'pic' => 'PIC cabang', 'out' => 'Memo cut-off'],
                ['key' => 'p6_count', 'text' => 'Stock opname fisik penuh per lokasi: LPN/palet, lot, kedaluwarsa, berat, status (baik/Hold/Damage).', 'pic' => 'Kepala gudang', 'out' => 'Hasil opname'],
                ['key' => 'p6_import', 'text' => 'Impor saldo LPN ke FoodTrace dengan template Saldo LPN (nomor LPN lama boleh dipertahankan, seperti data LARGO di demo).', 'pic' => 'Admin sistem pusat', 'out' => 'Saldo di FoodTrace', 'tpl' => 'saldo_lpn'],
                ['key' => 'p6_label', 'text' => 'Cetak ulang label LPN untuk palet yang labelnya rusak atau belum berlabel.', 'pic' => 'Admin inbound', 'out' => 'Label terpasang'],
                ['key' => 'p6_recon', 'text' => 'Rekonsiliasi saldo FoodTrace vs SAP per SKU (menu Ringkasan Stok), selisih diselesaikan sebelum go-live.', 'pic' => 'Key user inventori + finance', 'out' => 'Berita acara saldo awal'],
            ],
        ],
        [
            'key' => 'p7', 'title' => 'Go-live', 'when' => 'Hari H',
            'goal' => 'Transaksi pertama berjalan di FoodTrace dengan pendampingan.',
            'items' => [
                ['key' => 'p7_first', 'text' => 'Proses PO dan SO pertama hari itu dari SAP sampai GR/GI, didampingi tim pusat.', 'pic' => 'Key user + tim pusat', 'out' => 'Dokumen pertama selesai'],
                ['key' => 'p7_sap', 'text' => 'Pantau menu Integrasi SAP setiap jam: tidak boleh ada pesan gagal yang menumpuk.', 'pic' => 'Admin sistem', 'out' => 'Log integrasi'],
                ['key' => 'p7_escal', 'text' => 'Jalur eskalasi aktif: grup chat, nomor PIC pusat, dan prosedur darurat bila sistem tidak bisa diakses.', 'pic' => 'PIC cabang', 'out' => 'Daftar kontak'],
            ],
        ],
        [
            'key' => 'p8', 'title' => 'Pasca go-live', 'when' => 'H+1 s.d. H+30',
            'goal' => 'Operasi stabil dan proyek diserahterimakan.',
            'items' => [
                ['key' => 'p8_daily', 'text' => 'Minggu pertama: rekonsiliasi harian stok FoodTrace vs SAP dan rapat singkat setiap pagi.', 'pic' => 'Key user inventori', 'out' => 'Laporan harian'],
                ['key' => 'p8_cycle', 'text' => 'Opname siklik per zona setiap minggu selama bulan pertama.', 'pic' => 'Supervisor', 'out' => 'Hasil opname siklik'],
                ['key' => 'p8_kpi', 'text' => 'Review KPI: akurasi stok, ketepatan FEFO, LPN kedaluwarsa, waktu putaway dan picking.', 'pic' => 'Manajer gudang', 'out' => 'Laporan KPI'],
                ['key' => 'p8_close', 'text' => 'Tutup daftar masalah, serah terima ke tim operasional, dan catat pelajaran untuk cabang berikutnya.', 'pic' => 'PIC cabang + tim pusat', 'out' => 'Berita acara serah terima'],
            ],
        ],
    ],

    // Template CSV yang bisa diunduh dari layar Implementasi Cabang.
    'templates' => [
        'barang' => ['title' => 'Barang', 'cols' => ['sku', 'nama', 'grup', 'negara', 'kelas_suhu (chill/frozen/dry)', 'suhu_min', 'suhu_max', 'satuan', 'catch_weight (ya/tidak)', 'halal (ya/tidak)', 'umur_simpan_hari'],
            'rows' => [['AUS2SWF008', 'US FRZ CH 123A SHORT RIB B/IN', 'Daging merah', 'Amerika Serikat', 'frozen', '-25', '-15', 'KG', 'ya', 'ya', '730'], ['FIT3CIA005', 'CIAO TOMATO PASTE 28/30 12X800 GR', 'Pastry & bahan makanan', 'Italia', 'dry', '', '', 'TIN', 'tidak', 'ya', '914']]],
        'lokasi' => ['title' => 'Lokasi', 'cols' => ['kode', 'zona (CHILL/FROZEN/DRY/DOCK/STAGING/QC)', 'jenis (rack/pickface/bunker/dock/staging/qc)', 'kapasitas_palet', 'khusus_halal (ya/tidak)'],
            'rows' => [['2-6-08-F2', 'FROZEN', 'rack', '4', 'tidak'], ['G2-LANTAI', 'FROZEN', 'staging', '999', 'tidak'], ['DOCK-G1', 'DOCK', 'dock', '50', 'tidak']]],
        'pelanggan' => ['title' => 'Pelanggan', 'cols' => ['kode_sap', 'nama', 'segmen', 'kota', 'alamat', 'rute (shipping group)', 'sisa_umur_simpan_min_hari'],
            'rows' => [['C0001', 'JAYSONS MEATS & SONS', 'Resto / kafe', 'Jakarta', 'Jl. ...', 'SELATAN 2C', '30']]],
        'pemasok' => ['title' => 'Pemasok', 'cols' => ['kode_sap', 'nama', 'segmen (lokal/impor)', 'kota/negara'],
            'rows' => [['V0001', 'RICH PRODUCTS INDONESIA, PT.', 'Pemasok lokal', 'Indonesia']]],
        'pengguna' => ['title' => 'Pengguna', 'cols' => ['nama', 'username', 'email', 'peran (admin/manajer/supervisor/inbound/outbound/qc/operator/checker/sopir/viewer)', 'gudang'],
            'rows' => [['Nama Lengkap', 'nama.cabang', 'nama@perusahaan.co.id', 'operator', '1025']]],
        'saldo_lpn' => ['title' => 'Saldo LPN', 'cols' => ['nomor_lpn', 'sku', 'lot', 'tgl_produksi (dd/mm/yyyy)', 'tgl_kedaluwarsa (dd/mm/yyyy)', 'qty_karton', 'berat_kg', 'lokasi', 'status (AVAILABLE/HOLD/DAMAGE)', 'kontainer', 'tgl_terima (dd/mm/yyyy)'],
            'rows' => [['LPN-111225598205', 'AUS2SWF008', '111225598205', '12/11/2025', '12/11/2027', '20', '566.68', '2-6-08-F2', 'AVAILABLE', '695-52517286', '11/12/2025']]],
    ],
];
