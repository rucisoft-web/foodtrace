# FoodTrace

Sistem gudang (WMS) untuk perusahaan makanan berpendingin Indoguna Group: distributor, retail, dan resto.
Fase 1: **PT Indoguna Utama (01-IGU)**.

- Laravel 13, PHP 8.3+, MySQL 8 / MariaDB 10.6+
- Bahasa Indonesia
- Layar web untuk admin dan supervisor, layar handheld di alamat khusus **`/hh`**
- Alur, istilah, dan layar handheld dibuat mirip LARGO; fungsi tambahan diberi label **BARU**
- API SAP Business One dengan format JSON yang sama seperti yang dikirim ke LARGO

## Isi

| Area | Layar |
|---|---|
| Dasbor | Stok, peringatan kedaluwarsa, suhu di luar batas, status dokumen, antrean SAP |
| Master | Barang, Lokasi, Pelanggan & Pemasok, Pengguna & Peran |
| Inbound | Dokumen Inbound (Set Area, Close Inbound Doc), Putaway Logs |
| Outbound | Dokumen Outbound (Alokasi FEFO, Picking List, Surat Jalan, POD), Daftar Picking |
| Inventori | Stok per LPN (ubah status, label LPN), Ringkasan Stok, Mutasi Stok, Stock Opname, Lacak Lot & Recall |
| Integrasi | Log SAP masuk dan keluar |
| Panduan | Konsep, perbedaan dengan LARGO, alur kerja, bantuan setiap layar |
| Handheld `/hh` | Pengaturan server & printer, Login, Receiving/Tally, Put Away, Picking, Checker, Loading, POD, Cek LPN, Pindah Lokasi, Ubah Status, Stock Opname |

Setiap layar punya tombol **?** di pojok kanan atas berisi konsep layar dan keterangan field.

## Instalasi di cPanel (lewat Terminal)

Prasyarat di cPanel:
- PHP **8.3 atau lebih baru** (atur di *MultiPHP Manager* untuk domain/subdomain FoodTrace).
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` (biasanya sudah aktif).
- Menu *Terminal* aktif (atau akses SSH).

### 1. Buat database
cPanel → **MySQL Database Wizard**:
1. Buat database, mis. `foodtrace` (nama lengkapnya menjadi `cpaneluser_foodtrace`).
2. Buat user, mis. `ft` (menjadi `cpaneluser_ft`) dengan password kuat.
3. Beri user tersebut **ALL PRIVILEGES** pada database.

### 2. Buat subdomain
cPanel → **Domains** → *Create a New Domain*: `foodtrace.domain-anda.co.id`, dengan **Document Root** `foodtrace/public`
(hilangkan centang *Share document root*). Aktifkan SSL (AutoSSL).

### 3. Unggah dan ekstrak
Unggah `foodtrace-fase1.zip` ke folder home lewat *File Manager*, lalu buka **Terminal**:

```bash
cd ~
unzip -q foodtrace-fase1.zip      # membuat folder ~/foodtrace
cd ~/foodtrace
php -v                       # harus 8.3+. Jika masih versi lama, pakai: /opt/cpanel/ea-php83/root/usr/bin/php
```

> Jika `php -v` menunjukkan versi lama, buat alias sementara:
> `alias php=/opt/cpanel/ea-php83/root/usr/bin/php`

### 4. Konfigurasi
```bash
cp .env.example .env
nano .env
```
Ubah minimal:
```
APP_URL=https://foodtrace.domain-anda.co.id
DB_DATABASE=cpaneluser_foodtrace
DB_USERNAME=cpaneluser_ft
DB_PASSWORD=password-database
SAP_TOKEN_01_IGU=token-acak-panjang
```
Simpan (Ctrl+O, Enter, Ctrl+X).

### 5. Pasang
```bash
php artisan key:generate --force
php artisan migrate --force --seed      # membuat tabel + data demo lengkap
php artisan config:cache
php artisan route:cache
php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

Buka `https://foodtrace.domain-anda.co.id` (web) dan `https://foodtrace.domain-anda.co.id/hh` (handheld).

### Akun simulasi (password sementara `Demo2026!`)

| Peran | Username |
|---|---|
| Administrator Sistem | `admin.igu` |
| Manajer Gudang | `manajer.igu` |
| Supervisor Gudang | `spv.igu` |
| Admin Inbound | `inbound.igu` |
| Admin Outbound | `outbound.igu` |
| Petugas QC | `qc.igu` |
| Operator Handheld | `operator1.igu`, `operator2.igu` |
| Checker | `checker.igu` |
| Sopir | `sopir.igu` |
| Auditor (lihat saja) | `auditor.igu` |

Halaman login menampilkan daftar ini (klik untuk masuk). Saat go-live: set `FOODTRACE_DEMO=false`, ganti semua password,
lalu jalankan `php artisan config:cache`.

### Halaman depan
Alamat utama (`/`) menampilkan halaman pengenalan FoodTrace untuk pengunjung yang belum masuk (juga di `/tentang`). Pengguna yang sudah masuk langsung ke dasbor.

### Pembaruan dari versi sebelumnya
Setelah menimpa file dari zip pembaruan, jalankan `php artisan migrate --force` supaya tabel baru (misalnya checklist Implementasi Cabang) terbentuk,
lalu `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.

### Mengulang data demo
```bash
php artisan migrate:fresh --seed --force
```
Data demo adalah cuplikan LARGO gudang Pondok Bambu tanggal 03/12/2026 (barang, lokasi, LPN, 70 SO, 14 PO), jadi bisa dibandingkan langsung dengan LARGO.
Bila diulang di hari lain, semua tanggal digeser ke hari itu supaya tetap tampak "hari ini". Rincian ada di `CATATAN.md`.

### Jika tidak bisa membuat subdomain dengan document root `public`
Letakkan aplikasi di `~/foodtrace`, lalu tautkan folder publik:
```bash
ln -s ~/foodtrace/public ~/public_html/foodtrace
```
Aplikasi terbuka di `https://domain-anda.co.id/foodtrace` (isi `APP_URL` sesuai alamat itu).

### Pembaruan versi
```bash
cd ~/foodtrace
cp .env ~/foodtrace.env.bak       # simpan konfigurasi
cd ~ && unzip -oq ~/foodtrace-versi-baru.zip && cd ~/foodtrace
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## API SAP

Header: `Authorization: Bearer <SAP_TOKEN_01_IGU>`, `Content-Type: application/json`.

| Metode | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/v1/sap/documents` | Terima array SO (obj_type 17) dan/atau PO (obj_type 22) |
| POST | `/api/v1/sap/outbound-docs`, `/api/v1/sap/inbound-docs` | Sama, alias per jenis |
| GET | `/api/v1/sap/goods-receipts` | GR yang menunggu diambil SAP |
| GET | `/api/v1/sap/goods-issues` | GI yang menunggu diambil SAP |
| POST | `/api/v1/sap/ack/{id}` | Konfirmasi GR/GI sudah diposting (`success`, `message`) |

Contoh uji dari Terminal:
```bash
curl -X POST https://foodtrace.domain-anda.co.id/api/v1/sap/documents \
  -H "Authorization: Bearer token-anda" -H "Content-Type: application/json" \
  -d @tests/fixtures/SOR-261206082.json
```
(File contoh adalah dokumen SAP asli 01-IGU, jadi bisa langsung dipakai untuk uji.)

## Pengembangan

```bash
composer install
cp .env.example .env && php artisan key:generate
# untuk lokal boleh pakai SQLite: DB_CONNECTION=sqlite
php artisan migrate --seed
php artisan serve
php artisan test
```

Catatan teknis dan batasan versi ini: lihat [CATATAN.md](CATATAN.md).
