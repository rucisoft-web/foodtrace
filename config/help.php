<?php

/*
| Isi tombol bantuan (?) di pojok kanan atas setiap layar, dikunci dengan nama route.
| 'largo' = nama menu padanannya di LARGO; null berarti fungsi BARU (tidak ada di LARGO).
*/

$lpnFields = [
    'LPN' => 'License Plate Number: nomor unik satu palet. Satu LPN berisi satu SKU dan satu lot.',
    'Lot / batch' => 'Nomor produksi dari pemasok. Dipakai untuk FEFO dan recall.',
    'Kedaluwarsa' => 'Tanggal kedaluwarsa dari label pemasok. Merah = sudah lewat, oranye = ≤ 30 hari.',
    'Qty' => 'Jumlah karton atau pcs dalam palet.',
    'Kg' => 'Berat aktual hasil timbang (catch weight). Dipakai di surat jalan dan Goods Issue.',
    'Status' => 'Receiving (belum putaway), Available (siap jual), Dialokasikan (dipesan SO), Picked (di staging), Hold (ditahan), Damage (rusak), Terkirim.',
];

return [
    'dashboard' => [
        'title' => 'Dasbor',
        'largo' => 'Dashboard',
        'concept' => "Ringkasan kondisi gudang hari ini: stok, barang mendekati kedaluwarsa, status dokumen, suhu di luar batas, dan antrean integrasi SAP. Mulai hari dari layar ini lalu klik angka atau baris untuk melihat detail.",
        'fields' => [
            'Stok On Hand (kg)' => 'Total berat semua LPN yang secara fisik ada di gudang (Available, Dialokasikan, Picked, Hold, Damage).',
            'LPN Hold / Damage' => 'Jumlah palet yang tidak boleh dijual. Perlu ditindaklanjuti QC atau supervisor.',
            'Peringatan kedaluwarsa' => 'Jumlah LPN per rentang hari menuju kedaluwarsa. Prioritaskan penjualan yang ≤ 14 hari.',
            'Suhu di luar batas' => 'Catatan suhu saat terima atau muat yang melewati batas kelas suhu barang.',
            'Integrasi SAP' => 'Pesan gagal perlu diperiksa; pesan menunggu adalah GR/GI yang belum diambil SAP.',
        ],
        'new' => ['Peringatan kedaluwarsa per rentang hari', 'Daftar suhu di luar batas', 'Status antrean SAP'],
    ],
    'master.items' => [
        'title' => 'Master Barang', 'largo' => 'Master Data → Item',
        'concept' => "Daftar barang. Kode dan nama dikirim dari SAP. FoodTrace menambahkan atribut gudang makanan: kelas suhu, batas suhu, catch weight, halal, dan umur simpan.",
        'fields' => [
            'SKU' => 'Kode barang SAP (item_code). Produk hasil potong memiliki SKU sendiri dan menunjuk SKU asal.',
            'Kelas suhu' => 'Chill (0 s/d 4 °C), Frozen (≤ -18 °C), atau Dry. Menentukan zona lokasi yang boleh dipakai.',
            'Batas suhu' => 'Rentang suhu yang diterima saat tally dan loading. Di luar batas → LPN otomatis Hold.',
            'Catch weight' => 'Ya = barang dijual per kg dengan berat aktual per palet/karton.',
            'Halal' => 'Barang non-halal hanya boleh di lokasi non-halal.',
            'Umur simpan' => 'Umur simpan standar (hari) untuk menghitung kedaluwarsa bila label tidak jelas.',
        ],
        'new' => ['Kelas dan batas suhu', 'Atribut halal', 'Relasi produk potong ke SKU asal'],
    ],
    'master.locations' => [
        'title' => 'Master Lokasi', 'largo' => 'Master Data → Location',
        'concept' => "Peta gudang: setiap rak, pick face, bunker, dock, dan staging punya kode yang dicetak sebagai barcode di lokasi. Kode mengikuti LARGO: rak AREA-LORONG-KOLOM-LEVEL (mis. 2-6-08-F2 di Frozen, AR2-02-D di Chill, 11-16-02-A di Dry), lantai gate (G2-LANTAI) sebagai staging, dan G11-IDENTIFIKASI sebagai area QC.",
        'fields' => [
            'Zona' => 'CHILL, FROZEN, DRY, DOCK, STAGING, QC. Barang hanya boleh ditaruh di zona sesuai kelas suhunya.',
            'Tipe' => 'Rak (penyimpanan), Pick face (ambil eceran), Bunker (cadangan), Dock (bongkar), Outbound Staging (tunggu muat).',
            'Kapasitas' => 'Jumlah palet maksimum.',
            'Halal' => 'Khusus halal atau non-halal.',
        ],
    ],
    'master.partners' => [
        'title' => 'Pelanggan & Pemasok', 'largo' => 'Master Data → Customer / Supplier',
        'concept' => "Pelanggan (destination_code di SO) dan pemasok (source di PO) dari SAP. FoodTrace menambahkan sisa umur simpan minimum per pelanggan.",
        'fields' => [
            'Sisa umur simpan min.' => 'Pelanggan hanya menerima barang yang kedaluwarsanya minimal sekian hari lagi. Dipakai otomatis saat Alokasi FEFO.',
            'Segmen' => 'Hotel, resto, retail, distributor, importir, dan sebagainya.',
        ],
        'new' => ['Sisa umur simpan minimum per pelanggan'],
    ],
    'master.users' => [
        'title' => 'Pengguna & Peran', 'largo' => 'Settings → User / Role',
        'concept' => "Setiap pengguna punya satu peran yang menentukan menu web dan handheld yang terlihat. Peran lapangan (operator, checker, sopir) langsung diarahkan ke handheld.",
        'fields' => ['Peran' => 'Lihat tabel peran untuk tugas masing-masing.', 'Gudang' => 'Gudang default pengguna; semua data difilter sesuai perusahaan pengguna.'],
    ],
    'inbound.index' => [
        'title' => 'Dokumen Inbound', 'largo' => 'Inbound → Inbound Document List',
        'concept' => "Daftar penerimaan barang. Dokumen dibuat otomatis saat SAP mengirim PO (obj_type 22). Alur: Open → Receiving (tally di handheld) → Putaway (semua LPN sudah di rak) → Closed (Goods Receipt dikirim ke SAP).",
        'fields' => [
            'No. Receiving' => 'Nomor dokumen gudang (RCV- + nomor PO).',
            'No. PO SAP' => 'web_trans_no dari SAP.',
            'Kontainer / PIB' => 'Dari additional_information SAP. Dipakai untuk lacak mundur saat recall.',
            'Status' => 'Open, Receiving, Putaway, Closed.',
        ],
    ],
    'inbound.show' => [
        'title' => 'Detail Inbound', 'largo' => 'Inbound → Receiving Detail Job',
        'concept' => "Detail satu penerimaan. Admin mengisi Set Area (dock dan suhu kontainer), operator men-tally per palet di handheld, lalu admin menekan Close Inbound Doc setelah semua LPN di-putaway.",
        'steps' => ['Isi dock dan suhu kontainer saat truk tiba (Set Area).', 'Operator tally di /hh → Receiving.', 'Operator putaway di /hh → Put Away.', 'Tekan Close Inbound Doc; Goods Receipt masuk antrean SAP.'],
        'fields' => [
            'Suhu kontainer' => 'Suhu saat pintu kontainer dibuka. Dicatat sebagai bukti rantai dingin.',
            'Dipesan / Diterima' => 'Kuantitas PO dan hasil tally (kg untuk barang catch weight).',
            'Rumah potong' => 'slaughterhouse dari PO SAP, untuk daging.',
            'LPN hasil tally' => 'Palet yang sudah dibuat beserta status dan lokasinya.',
        ],
        'new' => ['Suhu di luar batas otomatis Hold', 'Goods Receipt otomatis ke SAP'],
    ],
    'inbound.putaway-logs' => [
        'title' => 'Putaway Logs', 'largo' => 'Inbound → Putaway Logs',
        'concept' => 'Riwayat semua transaksi put away (put-to-bin): LPN, dari dock ke lokasi mana, kapan, dan oleh siapa.',
        'fields' => ['Dari / Ke' => 'Lokasi asal (biasanya dock) dan lokasi rak tujuan.', 'Oleh' => 'Operator yang memindai.'],
    ],
    'outbound.index' => [
        'title' => 'Dokumen Outbound', 'largo' => 'Outbound → Outbound Document List',
        'concept' => "Daftar SO dari SAP (obj_type 17). Alur: Open → Dialokasikan (FEFO) → Picking → Picked → Dicek → Dimuat (Goods Issue ke SAP) → Terkirim (POD).",
        'fields' => [
            'Rute (shipping group)' => 'Kelompok pengiriman dari SAP, mis. UTARA 2B. Dipakai untuk menyusun wave dan muatan.',
            'Wave' => 'Kelompok picking yang dikerjakan bersama.',
        ],
    ],
    'outbound.show' => [
        'title' => 'Detail Outbound', 'largo' => 'Outbound → Create Picking / Outbound Detail',
        'concept' => "Detail satu SO. Tekan Alokasi FEFO untuk memilih LPN otomatis: kedaluwarsa terdekat lebih dulu, dan hanya LPN yang memenuhi sisa umur simpan minimum pelanggan. Setelah itu picking, checker, dan loading dikerjakan di handheld.",
        'steps' => ['Alokasi FEFO.', 'Cetak Picking List (opsional, handheld sudah menampilkan daftar).', 'Picking di /hh.', 'Checker di /hh.', 'Loading di /hh (isi kendaraan dan suhu).', 'Konfirmasi POD di /hh oleh sopir atau di layar ini.'],
        'fields' => [
            'Cutting' => 'cutting_detail dari SAP, instruksi potong untuk butcher.',
            'Dipesan / Dipicking' => 'Kuantitas SO dan hasil picking.',
            'LPN' => 'Palet yang dialokasikan beserta lokasi, lot, kedaluwarsa, berat, dan status pick.',
        ],
        'new' => ['Alokasi FEFO otomatis dengan sisa umur simpan pelanggan', 'Suhu kendaraan saat loading', 'POD tercatat di sistem'],
    ],
    'outbound.picking' => [
        'title' => 'Daftar Picking', 'largo' => 'Outbound → Picking List',
        'concept' => 'Semua tugas picking yang belum selesai, urut per wave. Supervisor memantau progres dari sini.',
        'fields' => ['Lokasi' => 'Tempat picker mengambil palet.', 'Tote' => 'Wadah yang dipakai (picking butcher).', 'Status' => 'ALLOCATED (belum diambil), PICKED, CHECKED, LOADED.'],
    ],
    'stock.lpns' => [
        'title' => 'Stok per LPN', 'largo' => 'Inventory → Inventory List',
        'concept' => 'Seluruh palet di gudang, urut dari kedaluwarsa terdekat. Klik nomor LPN untuk detail, riwayat, ubah status, dan cetak ulang label.',
        'fields' => $lpnFields,
    ],
    'stock.show' => [
        'title' => 'Detail LPN', 'largo' => 'Inventory → Serial Number / LPN Detail',
        'concept' => 'Semua informasi satu palet: asal (PO, pemasok, kontainer), suhu saat terima, lokasi sekarang, pengiriman, dan riwayat mutasi lengkap.',
        'fields' => $lpnFields + ['Ubah status' => 'Hold atau Damage wajib diberi alasan. Available melepas Hold.'],
        'new' => ['Ubah status dengan alasan', 'Riwayat mutasi per LPN', 'Tautan langsung ke lacak lot'],
    ],
    'stock.summary' => [
        'title' => 'Ringkasan Stok', 'largo' => 'Inventory → Stock Summary',
        'concept' => 'Stok per SKU (kg untuk barang catch weight, satuan untuk barang lain), dipecah per status (enam status URS). Kedaluwarsa terdekat membantu tim sales memprioritaskan penjualan.',
        'fields' => ['Available' => 'Bisa dijual.', 'Dialokasikan / Picked' => 'Sudah dipesan SO.', 'On Hand' => 'Total fisik di gudang.'],
    ],
    'stock.locations' => [
        'title' => 'Stok per Lokasi', 'largo' => null,
        'concept' => 'Dua arah dalam satu layar. Tab "Barang → Lokasi": pilih satu barang, terlihat semua lokasi tempat barang itu disimpan beserta LPN, lot, kedaluwarsa, dan status. Tab "Lokasi → Barang": pilih satu lokasi (rak, lantai gate, QC), terlihat semua barang dan LPN di dalamnya. LARGO punya Item Stock by Location (satu arah, per barang); layar ini menambah arah sebaliknya dan tautan silang.',
        'steps' => ['Pilih tab sesuai pertanyaan: "barang ini di mana?" atau "lokasi ini isinya apa?".', 'Ketik SKU/nama barang atau kode lokasi, lalu klik baris yang dicari.', 'Klik kode lokasi untuk melihat isi lokasi itu, atau klik SKU untuk melihat semua lokasi barang itu.', 'Klik nomor LPN untuk detail dan riwayat mutasinya.'],
        'fields' => ['Lokasi' => 'Kode lokasi seperti di LARGO, mis. 2-6-08-F2 (rak) atau G2-LANTAI (lantai gate).', 'Jumlah LPN' => 'Palet/LPN yang masih ada di gudang (termasuk Receiving yang belum putaway, Hold, Damage).', 'Kg / Qty' => 'Berat untuk barang catch weight; jumlah satuan untuk barang lain.'],
        'new' => ['Lihat isi satu lokasi (lokasi → barang)', 'Tautan silang barang ⇄ lokasi', 'Saring lokasi per zona dan tampilkan lokasi kosong'],
    ],
    'implementation.index' => [
        'title' => 'Implementasi Cabang', 'largo' => null,
        'concept' => 'Langkah dan persiapan bagi cabang atau PT dalam grup yang akan memakai FoodTrace, dari pembentukan tim sampai serah terima 30 hari setelah go-live. Setiap butir punya penanggung jawab dan hasil yang diharapkan, dan bisa dicentang supaya kemajuan terlihat.',
        'steps' => ['Baca tahapan dari atas ke bawah; kolom waktu dihitung terhadap hari go-live (H).', 'Unduh template CSV (Barang, Lokasi, Pelanggan, Pemasok, Pengguna, Saldo LPN), isi di Excel, kirim ke tim pusat.', 'Manajer atau admin mencentang butir yang selesai. Nama dan waktu pencentang tercatat.', 'Gunakan tombol Cetak untuk membawa checklist ke rapat proyek.'],
        'fields' => ['PIC' => 'Penanggung jawab butir.', 'Hasil' => 'Dokumen atau kondisi yang menandakan butir selesai.', 'Kemajuan' => 'Persentase butir yang sudah dicentang untuk perusahaan yang sedang login.'],
        'new' => ['Checklist implementasi per perusahaan', 'Template CSV data master dan saldo LPN'],
    ],
    'stock.movements' => [
        'title' => 'Mutasi Stok', 'largo' => 'Inventory → Stock Movement',
        'concept' => 'Jejak audit: setiap perubahan stok tercatat dengan jenis, lokasi, status, jumlah, referensi, dan pengguna. Saldo stok hanya berubah lewat mutasi.',
        'fields' => ['Jenis' => 'RECEIVE, PUTAWAY, MOVE, SPLIT (pecah palet saat alokasi), PICK, CHECK, LOAD, ADJUST (opname), STATUS.', 'Ref' => 'Nomor dokumen terkait.'],
    ],
    'counts.index' => [
        'title' => 'Stock Opname', 'largo' => 'Inventory → Inventory Check (approval)',
        'concept' => 'Penghitungan fisik per zona. Operator menghitung di handheld tanpa melihat qty sistem (blind count), lalu manajer menyetujui. Selisih otomatis menjadi mutasi ADJUST.',
        'fields' => ['Status' => 'Counting (sedang dihitung), Submitted (menunggu persetujuan), Approved.'],
        'new' => ['Penghitungan di handheld (di LARGO hanya persetujuan di web)'],
    ],
    'counts.show' => [
        'title' => 'Detail Opname', 'largo' => 'Inventory → Inventory Check Detail',
        'concept' => 'Bandingkan qty sistem dan hasil hitung. Setujui untuk menyesuaikan stok, atau kembalikan untuk dihitung ulang.',
        'fields' => ['Selisih' => 'Hitung − sistem. Merah bila tidak sama.'],
    ],
    'trace.index' => [
        'title' => 'Lacak Lot & Recall', 'largo' => null,
        'concept' => "Masukkan nomor lot atau LPN. Sistem menampilkan asal lot (PO, pemasok, kontainer, PIB), palet yang masih di gudang, dan pelanggan yang sudah menerima lot tersebut. Tombol Recall menahan (Hold) semua palet lot itu sekaligus.",
        'fields' => ['Lacak mundur' => 'Dari mana lot ini datang.', 'Lacak maju' => 'Ke pelanggan mana lot ini dikirim.', 'Recall' => 'Semua LPN Available/Receiving lot ini menjadi Hold dengan alasan recall.'],
    ],
    'sap.index' => [
        'title' => 'Integrasi SAP', 'largo' => null,
        'concept' => "Log semua pesan dengan SAP Business One. Masuk: SO dan PO dalam format JSON yang sama seperti yang dikirim ke LARGO. Keluar: Goods Receipt dan Goods Issue. Kiriman ulang dengan isi sama dicatat duplicate dan tidak membuat dokumen ganda.",
        'fields' => ['Kunci' => 'obj_type:doc_entry (17 = SO, 22 = PO).', 'Status' => 'ok, duplicate, error (perlu dicek), pending (menunggu diambil SAP).'],
    ],
    'sap.show' => ['title' => 'Pesan SAP', 'largo' => null, 'concept' => 'Isi JSON lengkap satu pesan, untuk pemeriksaan bersama tim SAP.'],
    'guide.index' => ['title' => 'Panduan Pengguna', 'largo' => null, 'concept' => 'Panduan lengkap FoodTrace: konsep, peran, perbandingan dengan LARGO, alur kerja, dan bantuan setiap layar.'],
    'guide.show' => ['title' => 'Panduan Pengguna', 'largo' => null, 'concept' => 'Bab panduan. Gunakan daftar bab di kiri untuk berpindah.'],

    // ===== Handheld =====
    'hh.settings' => ['title' => 'Pengaturan', 'largo' => 'HH → Setting (URL Server)', 'concept' => 'Menghubungkan handheld dengan server FoodTrace. Isi sekali saat perangkat baru dipasang.', 'steps' => ['Isi URL Server.', 'Isi IP Printer yang tertera di printer label.', 'Tekan Hubungkan. Bila benar muncul pesan PERANGKAT SUDAH TERHUBUNG KE SERVER.'], 'fields' => ['URL Server' => 'Alamat FoodTrace, mis. https://foodtrace.domain.co.id', 'IP Printer' => 'Alamat printer label di jaringan gudang.', 'Kode perangkat' => 'Nama handheld, mis. HH-01.']],
    'hh.login' => ['title' => 'Masuk Handheld', 'largo' => 'HH → Login', 'concept' => 'Operator masuk dengan username dan password yang dibuat admin. Masuk ke Pengaturan dahulu bila perangkat belum terhubung.'],
    'hh.menu' => ['title' => 'Menu Utama', 'largo' => 'HH → Home', 'concept' => 'Menu sesuai peran. Inbound dan Outbound sama dengan LARGO. Menu bertanda BARU adalah tambahan FoodTrace.'],
    'hh.receiving' => ['title' => 'Receiving', 'largo' => 'HH → Inbound → Receiving', 'concept' => 'Scan atau pilih dokumen receiving yang akan di-tally.'],
    'hh.receiving.doc' => ['title' => 'Receiving: pilih item', 'largo' => 'HH → Inbound → Receiving (dock, temperature, item list)', 'concept' => 'Scan dock dan isi suhu kontainer saat kedatangan, lalu scan atau pilih item yang akan di-tally. Angka x/y menunjukkan diterima/dipesan.', 'fields' => ['Dock' => 'Pintu bongkar yang dipakai.', 'Suhu kontainer' => 'Suhu di dalam kontainer saat dibuka.']],
    'hh.tally' => ['title' => 'Tally', 'largo' => 'HH → Inbound → Tally', 'concept' => 'Satu form = satu palet = satu LPN. Isi lot, tanggal, qty, dan berat, lalu Save & Print LPN untuk menempel label.', 'fields' => ['LPN INFO' => 'Scan label LPN pre-printed, atau kosongkan agar dibuat otomatis (full LPN).', 'BATCH / LOT #' => 'Dari karton pemasok.', 'EXPIRED DATE' => 'Wajib. Dasar FEFO.', 'PALLET #' => 'Nomor urut palet dalam dokumen.', 'Suhu produk' => 'Suhu inti produk. Di luar batas → LPN otomatis Hold.', 'Qty / Berat aktual' => 'Jumlah karton dan berat timbang.'], 'new' => ['Suhu produk per palet dengan Hold otomatis']],
    'hh.putaway' => ['title' => 'Put Away', 'largo' => 'HH → Inbound → Put away', 'concept' => 'Scan satu atau beberapa LPN, lalu scan lokasi rak. LPN berubah menjadi hijau dan statusnya Available.', 'new' => ['Validasi zona suhu dan halal lokasi']],
    'hh.picking' => ['title' => 'Picking', 'largo' => 'HH → Outbound → Picking', 'concept' => 'Scan nomor dokumen picking atau pilih dari daftar.'],
    'hh.picking.doc' => ['title' => 'Picking: scan', 'largo' => 'HH → Outbound → Picking (scan tray/tote, LPN, Outbound Staging)', 'concept' => 'Ambil palet sesuai daftar (urut lokasi, FEFO). Scan tote bila ada, scan LPN, scan lokasi Outbound Staging, lalu Confirm. Ulangi untuk Next Item. Setelah semua selesai sistem menampilkan Finish Trip.', 'fields' => ['Tote / tray' => 'Untuk picking butcher.', 'LPN' => 'Harus LPN yang ada di daftar; LPN lain ditolak supaya FEFO terjaga.', 'Outbound Staging' => 'Area tunggu muat.'], 'new' => ['Penolakan LPN yang bukan hasil alokasi FEFO']],
    'hh.checker' => ['title' => 'Checker', 'largo' => 'HH → Outbound → Checker', 'concept' => 'Pilih dokumen yang sudah dipicking untuk dicek.'],
    'hh.checker.doc' => ['title' => 'Checker: scan', 'largo' => 'HH → Outbound → Checker', 'concept' => 'Scan setiap LPN hasil picking. Palet yang cocok berubah hijau. LPN yang bukan milik dokumen ditolak.'],
    'hh.loading' => ['title' => 'Loading', 'largo' => 'HH → Outbound → Loading', 'concept' => 'Pilih dokumen yang siap dimuat.'],
    'hh.loading.doc' => ['title' => 'Loading', 'largo' => 'HH → Outbound → Loading', 'concept' => 'Isi nomor kendaraan, sopir, dan suhu box, lalu tekan Loading Complete. Goods Issue otomatis masuk antrean SAP.', 'new' => ['Suhu box kendaraan']],
    'hh.pod' => ['title' => 'Serah Terima', 'largo' => null, 'concept' => 'Sopir mengonfirmasi barang sudah diterima pelanggan.'],
    'hh.pod.doc' => ['title' => 'Serah Terima', 'largo' => null, 'concept' => 'Isi nama penerima dan catatan (kurang, rusak, suhu), lalu konfirmasi.'],
    'hh.inquiry' => ['title' => 'Cek LPN / Lokasi', 'largo' => null, 'concept' => 'Scan LPN untuk melihat isi, lot, kedaluwarsa, status, dan riwayat. Scan lokasi untuk melihat palet di dalamnya.'],
    'hh.move' => ['title' => 'Pindah Lokasi', 'largo' => null, 'concept' => 'Pindahkan palet antar-lokasi, termasuk replenishment bunker ke pick face. Validasi zona suhu dan halal tetap berlaku.'],
    'hh.status' => ['title' => 'Ubah Status', 'largo' => null, 'concept' => 'QC atau supervisor menahan (Hold), menandai rusak (Damage), atau melepas (Available) palet langsung di lapangan.'],
    'hh.count' => ['title' => 'Stock Opname', 'largo' => null, 'concept' => 'Daftar opname yang sedang berjalan.'],
    'hh.count.doc' => ['title' => 'Stock Opname: hitung', 'largo' => null, 'concept' => 'Scan LPN dan isi jumlah karton yang dihitung. Qty sistem tidak ditampilkan (blind count). Setelah semua dihitung, kirim untuk persetujuan.'],
];
