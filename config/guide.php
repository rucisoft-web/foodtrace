<?php

// Bab Panduan Pengguna (menu Panduan Pengguna). Isi dalam Markdown.
return [
    'konsep' => [
        'title' => 'Konsep FoodTrace',
        'body' => <<<'MD'
FoodTrace adalah sistem gudang (WMS) untuk perusahaan makanan berpendingin Indoguna Group: distributor, retail, dan resto. Satu rancangan dipakai seluruh Indonesia dan diterapkan bertahap, dimulai dari **PT Indoguna Utama (01-IGU)**.

### Prinsip utama

1. **Satu palet = satu LPN = satu SKU + satu lot.** Setiap LPN membawa lot, tanggal produksi, kedaluwarsa, qty, berat aktual, suhu saat terima, dan lokasi.
2. **Semua gerakan lewat pindai handheld.** Tidak ada pencatatan di kertas lalu diketik ulang.
3. **Saldo hanya berubah lewat mutasi.** Setiap perubahan stok tercatat (siapa, kapan, dari mana, ke mana).
4. **FEFO dipaksa sistem.** Barang dengan kedaluwarsa terdekat keluar lebih dulu, dengan memperhatikan sisa umur simpan minimum pelanggan.
5. **Rantai dingin tercatat.** Suhu dicatat saat terima dan saat muat; di luar batas, palet otomatis Hold.
6. **Terhubung dengan SAP.** SO dan PO masuk otomatis; Goods Receipt dan Goods Issue kembali otomatis.

### Masalah yang diselesaikan

| Masalah | Solusi FoodTrace |
|---|---|
| Barang kedaluwarsa terbuang | FEFO otomatis dan peringatan H-30/H-14/H-7 |
| Stok sistem berbeda dengan fisik | Semua mutasi lewat scan, opname dengan persetujuan |
| Salah kirim lot atau barang | Handheld menolak LPN yang bukan tugas; tahap checker |
| Rantai dingin putus | Suhu wajib di tally dan loading, Hold otomatis |
| Recall lambat | Lacak lot maju dan mundur dalam satu layar |
| Selisih berat | Berat aktual per LPN (catch weight) |
| Dokumen SAP diketik ulang | Integrasi JSON dua arah |

Dokumen konsep lengkap tersedia terpisah (Konsep FoodTrace).
MD,
        'shots' => [
            'dashboard' => 'Dasbor: stok, kedaluwarsa, suhu, dan status dokumen',
            'trace.index' => 'Lacak lot maju dan mundur',
        ],
    ],
    'largo' => [
        'title' => 'Perbedaan dengan LARGO',
        'body' => <<<'MD'
FoodTrace sengaja dibuat **mirip LARGO** supaya tim yang sudah terbiasa dengan LARGO bisa langsung memakai dan mengajarkannya ke perusahaan dan cabang lain di grup. Istilah, urutan layar handheld, dan nama field dipertahankan.

Di aplikasi, semua menu dan fungsi tambahan diberi label **BARU** berwarna merah. Tombol bantuan (?) di setiap layar juga menyebutkan padanan menu LARGO-nya.

### Sama dengan LARGO (tinggal pakai)

| FoodTrace | Di LARGO |
|---|---|
| Pengaturan URL server, IP printer, login handheld | HH → Setting, Login |
| Receiving: scan dokumen, dock, suhu kontainer, pilih item | HH → Inbound → Receiving |
| Tally: LPN info, Batch/Lot, Expired Date, Pallet #, MFG Date, Save & Print LPN | HH → Tally |
| Put Away: scan LPN, scan lokasi, LPN hijau | HH → Put away |
| Picking: scan dokumen, tote/tray, LPN, Outbound Staging, Next Item, Finish Trip | HH → Picking, Picking Butcher |
| Checker: pilih dokumen, scan LPN, palet hijau | HH → Checker |
| Loading: pilih dokumen, Loading Complete | HH → Loading |
| Dokumen Inbound, Set Area, Close Inbound Doc, Putaway Logs | Inbound |
| Dokumen Outbound, Daftar Picking, Picking List, Surat Jalan | Outbound |
| Stok per LPN, Ringkasan Stok, Mutasi Stok | Inventory |
| Stok per Lokasi **BARU** (barang → lokasi dan lokasi → barang) | Item Stock by Location (hanya satu arah) |
| Persetujuan Stock Opname | Inventory Check |
| Master Barang, Lokasi, Pelanggan & Pemasok, Pengguna | Master Data / Settings |

### BARU di FoodTrace

| Fungsi BARU | Di mana | Kenapa |
|---|---|---|
| Alokasi FEFO otomatis | Detail Outbound | Barang kedaluwarsa terdekat keluar dulu |
| Sisa umur simpan minimum per pelanggan | Master pelanggan, alokasi | Hotel/resto menolak barang yang hampir kedaluwarsa |
| Suhu produk per palet dan Hold otomatis | Tally | Bukti rantai dingin |
| Suhu box kendaraan | Loading | Bukti rantai dingin saat kirim |
| Cek LPN / Lokasi | Handheld | Cek isi palet tanpa ke komputer |
| Pindah Lokasi dan replenishment | Handheld | Mutasi antar-rak tercatat |
| Ubah Status (Hold/Damage) | Handheld dan Detail LPN | Enam status stok URS |
| Stock Opname di handheld | Handheld | Blind count, persetujuan di web |
| Serah Terima (POD) | Handheld sopir | Bukti terima pelanggan |
| Lacak Lot & Recall | Menu Inventori | Recall dalam hitungan menit |
| Peringatan kedaluwarsa dan suhu | Dasbor | Tindakan cepat |
| Integrasi SAP dengan log | Menu Integrasi SAP | Tidak ada lagi ketik ulang GR/GI |
| Tombol bantuan dan Panduan Pengguna | Semua layar | Belajar mandiri |

### Cara mengajarkan

1. Mulai dari alur yang sama dengan LARGO (Receiving, Tally, Put Away, Picking, Checker, Loading). Tim LARGO bisa langsung memperagakan.
2. Lanjutkan dengan fungsi BARU satu per satu, gunakan label BARU sebagai penanda.
3. Gunakan akun simulasi per peran di halaman login untuk latihan.
MD,
        'shots' => [
            'hh.menu' => 'Menu handheld: menu bertanda BARU adalah tambahan FoodTrace',
            'dashboard' => 'Menu samping web dengan label BARU',
        ],
    ],
    'peran' => [
        'title' => 'Peran dan akun',
        'body' => <<<'MD'
Setiap pengguna punya satu peran. Peran menentukan menu yang terlihat di web dan di handheld.

Peran lapangan (Operator Handheld, Checker, Sopir) setelah login langsung diarahkan ke layar handheld **/hh**.

Untuk simulasi, halaman login menampilkan daftar akun per peran. Klik salah satu untuk masuk dengan password sementara. Matikan daftar ini di server produksi dengan `FOODTRACE_DEMO=false` di file `.env`.
MD,
        'shots' => [
            'login' => 'Halaman Masuk dengan akun simulasi per peran',
            'master.users' => 'Daftar peran dan pengguna',
        ],
    ],
    'inbound' => [
        'title' => 'Alur inbound',
        'body' => <<<'MD'
1. **SAP mengirim PO** (obj_type 22). FoodTrace membuat Dokumen Inbound berstatus Open.
2. **Truk tiba.** Admin Inbound mengisi Set Area: dock dan suhu kontainer (atau operator lewat handheld).
3. **Tally di handheld.** Untuk setiap palet: scan item, isi lot, tanggal produksi, kedaluwarsa, nomor palet, suhu produk, qty, berat, lalu Save & Print LPN. Tempel label LPN di palet.
   - Suhu di luar batas → LPN otomatis **Hold** dan muncul di dasbor.
4. **Put Away di handheld.** Scan LPN (boleh beberapa), scan lokasi rak. Status menjadi Available.
   - Sistem menolak lokasi dengan zona suhu yang salah atau lokasi halal untuk barang non-halal.
5. **Close Inbound Doc.** Admin menutup dokumen setelah semua LPN di-putaway. Goods Receipt masuk antrean SAP.
MD,
        'shots' => [
            'inbound.index' => 'Daftar Dokumen Inbound',
            'inbound.show' => 'Detail inbound: Set Area dan Close Inbound Doc',
            'hh.receiving' => 'Handheld: pilih dokumen receiving',
            'hh.receiving.doc' => 'Handheld: dock, suhu kontainer, pilih item',
            'hh.tally' => 'Handheld: Tally satu palet',
            'print.label' => 'Label LPN yang ditempel di palet',
            'hh.putaway' => 'Handheld: Put Away',
            'inbound.putaway-logs' => 'Putaway Logs',
        ],
    ],
    'outbound' => [
        'title' => 'Alur outbound',
        'body' => <<<'MD'
1. **SAP mengirim SO** (obj_type 17). FoodTrace membuat Dokumen Outbound berstatus Open.
2. **Alokasi FEFO** (Admin Outbound/Supervisor). Sistem memilih LPN Available dengan kedaluwarsa terdekat yang memenuhi sisa umur simpan minimum pelanggan. Bila stok kurang, sistem menyebutkan SKU dan kekurangannya.
3. **Picking di handheld.** Operator membuka dokumen, mengikuti daftar ambil (urut lokasi), scan tote/tray bila ada, scan LPN, scan Outbound Staging, Confirm. LPN yang bukan hasil alokasi ditolak.
4. **Checker di handheld.** Scan setiap LPN hasil picking sampai semua hijau.
5. **Loading di handheld.** Isi nomor kendaraan, sopir, suhu box, lalu Loading Complete. Goods Issue masuk antrean SAP. Surat jalan bisa dicetak dari Detail Outbound.
6. **POD.** Sopir mengonfirmasi serah terima di handheld (nama penerima, catatan).
MD,
        'shots' => [
            'outbound.index' => 'Daftar Dokumen Outbound',
            'outbound.show' => 'Detail outbound dan Alokasi FEFO',
            'print.picking' => 'Picking List',
            'hh.picking.doc' => 'Handheld: Picking (tote, LPN, staging)',
            'hh.checker.doc' => 'Handheld: Checker',
            'hh.loading.doc' => 'Handheld: Loading',
            'print.delivery' => 'Surat Jalan',
            'hh.pod.doc' => 'Handheld: Serah Terima (POD)',
        ],
    ],
    'stok' => [
        'title' => 'Stok, opname, dan recall',
        'body' => <<<'MD'
### Status stok
- **Receiving**: sudah di-tally, belum di-putaway.
- **Available**: siap dijual.
- **Dialokasikan**: sudah dipesan SO, menunggu picking.
- **Picked**: sudah di staging.
- **Hold**: ditahan (QC, suhu, recall). Tidak bisa dialokasikan.
- **Damage**: rusak. Tidak bisa dialokasikan.
- **On Hand** = semua yang fisiknya masih di gudang.

### Stok per Lokasi (BARU)
Menu **Stok per Lokasi** menjawab dua pertanyaan harian. Tab **Barang → Lokasi**: pilih barang (mis. AUS2SWF008), terlihat semua lokasi tempat barang itu disimpan beserta LPN, lot, kedaluwarsa, dan status. Tab **Lokasi → Barang**: pilih lokasi (mis. 2-6-08-F2 atau G2-LANTAI), terlihat semua barang di dalamnya. Kode lokasi dan SKU saling bertaut, jadi bisa berpindah arah dengan satu klik.

### Stock Opname
Supervisor membuat opname per zona. Operator menghitung di handheld tanpa melihat qty sistem, lalu mengirim. Manajer menyetujui di web; selisih menjadi mutasi ADJUST.

### Recall
Buka **Lacak Lot & Recall**, masukkan lot. Lihat asal (PO, pemasok, kontainer, PIB) dan pelanggan penerima. Tekan **Recall** untuk menahan semua palet lot itu sekaligus.
MD,
        'shots' => [
            'stock.lpns' => 'Stok per LPN',
            'stock.show' => 'Detail LPN, ubah status, dan riwayat',
            'stock.summary' => 'Ringkasan stok per status',
            'stock.locations' => 'Stok per Lokasi: barang di lokasi mana, lokasi berisi apa',
            'counts.show' => 'Persetujuan stock opname',
            'hh.count.doc' => 'Handheld: hitung opname',
            'trace.index' => 'Lacak Lot & Recall',
            'implementation.index' => 'Implementasi Cabang: tahapan, checklist, dan template',
        ],
    ],
    'handheld' => [
        'title' => 'Handheld (/hh)',
        'body' => <<<'MD'
Layar handheld tersedia di alamat khusus **/hh** (misal `https://foodtrace.domain.co.id/hh`). Bisa dibuka di browser handheld Android dan dipasang di layar utama (Add to Home Screen) seperti aplikasi.

1. **Pengaturan** (sekali saja): isi URL Server dan IP Printer, tekan Hubungkan. Muncul pesan *Perangkat sudah terhubung ke server*.
2. **Login** dengan username dan password operator.
3. **Menu** sesuai peran: Inbound (Receiving, Put Away), Outbound (Picking, Checker, Loading), Pengiriman (POD), Stok (Cek, Pindah, Ubah Status, Opname).

Scanner bawaan handheld bekerja seperti keyboard: arahkan kursor ke kolom scan, tekan tombol scan, data masuk dan Enter otomatis.
MD,
        'shots' => [
            'hh.settings' => 'Pengaturan URL server dan IP printer',
            'hh.login' => 'Login handheld',
            'hh.menu' => 'Menu utama',
            'hh.inquiry' => 'Cek LPN',
            'hh.move' => 'Pindah Lokasi',
            'hh.status' => 'Ubah Status',
        ],
    ],
    'sap' => [
        'title' => 'Integrasi SAP',
        'body' => <<<'MD'
FoodTrace menerima SO dan PO dari SAP Business One dalam format JSON yang **sama** dengan yang saat ini dikirim ke LARGO, sehingga tim SAP cukup mengganti alamat tujuan.

| Arah | Endpoint | Isi |
|---|---|---|
| SAP → FoodTrace | `POST /api/v1/sap/documents` | Array SO (obj_type 17) dan/atau PO (obj_type 22) |
| FoodTrace → SAP | `GET /api/v1/sap/goods-receipts` | GR yang menunggu diambil |
| FoodTrace → SAP | `GET /api/v1/sap/goods-issues` | GI yang menunggu diambil |
| SAP → FoodTrace | `POST /api/v1/sap/ack/{id}` | Konfirmasi GR/GI sudah diposting |

- Autentikasi: header `Authorization: Bearer <token>` per company code.
- Tanggal format MM/DD/YYYY.
- Idempoten: kiriman dengan isi sama dicatat *duplicate*; perubahan SO/PO ditolak bila gudang sudah mulai memproses.
MD,
        'shots' => [
            'sap.index' => 'Log integrasi SAP',
            'sap.show' => 'Isi JSON pesan SAP',
        ],
    ],
];
