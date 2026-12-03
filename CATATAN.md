# Catatan versi Fase 1 (fondasi)

## Sudah berjalan
- Multi-perusahaan: semua data operasional membawa `company_id`; pengguna hanya melihat data perusahaannya.
- Alur penuh: PO SAP → Set Area → Tally (LPN, lot, kedaluwarsa, suhu, berat) → Put Away → Close (GR ke antrean SAP);
  SO SAP → Alokasi FEFO (dengan sisa umur simpan pelanggan) → Picking → Checker → Loading (GI ke antrean SAP) → POD.
- Kontrol makanan: zona suhu dan halal saat putaway/pindah, suhu di luar batas otomatis Hold, recall per lot, peringatan kedaluwarsa.
- Stock opname: hitung di handheld (blind count), persetujuan di web, selisih menjadi mutasi ADJUST.
- Cetak: label LPN dengan barcode Code 128, Picking List, Surat Jalan (dari browser).
- Tombol bantuan di setiap layar web dan handheld, menu Panduan Pengguna, label BARU untuk fungsi di luar LARGO.
- **Data demo dari LARGO** (Pondok Bambu, 03/12/2026): 127 barang, 125 lokasi, 288 LPN dengan nomor LPN, exp/mfg, lokasi, dan kontainer asli,
  70 SO dengan nomor, pelanggan, rute, dan status seperti di LARGO, serta 14 PO contoh. Lihat bagian "Data demo" di bawah.
- Menu **Implementasi Cabang** (BARU): 9 tahap / 43 butir persiapan dengan PIC dan hasil, checklist per perusahaan (dicentang manajer/admin),
  cetak, dan 6 template CSV (Barang, Lokasi, Pelanggan, Pemasok, Pengguna, Saldo LPN).
- Menu **Stok per Lokasi** (BARU): barang → lokasi dan lokasi → barang.
- Alokasi memecah palet (split LPN) bila SO lebih kecil dari isi palet, seperti LARGO. LPN anak bernomor `LPN-induk-1`, lot sama;
  di handheld, operator boleh memindai LPN induk.
- 21 uji otomatis (`php artisan test`), termasuk contoh JSON SAP asli SO dan PO.

## Batasan yang perlu diketahui
1. **Master data belum bisa diubah atau diimpor dari layar.** Template CSV di menu Implementasi Cabang saat ini diimpor oleh tim pusat
   (dengan skrip seperti seeder data LARGO); layar impor dijadwalkan berikutnya. Barang, pelanggan, dan pemasok datang dari SAP atau seeder; atribut suhu/halal/umur
   simpan dan sisa umur simpan pelanggan saat ini diatur lewat database. Layar edit master dan pengguna dijadwalkan berikutnya.
2. **Cetak label** saat ini lewat browser (tombol "Lihat label"). Kirim langsung ke IP printer (ZPL ke port 9100) dijadwalkan berikutnya;
   IP printer sudah disimpan di Pengaturan handheld.
3. **GR/GI ke SAP memakai pola tarik** (SAP mengambil lewat GET lalu ack). Bila SAP lebih suka didorong, perlu alamat endpoint SAP.
4. **Belum ada:** retur pelanggan, QC penerimaan dengan foto/dokumen, cutting & dry age, yard management, modul retail (transfer toko, API POS)
   dan resto. Semua ada di dokumen Review Gap-Fit sebagai Fase 2 sampai 4.
5. **Handheld berbasis web (PWA)** tanpa mode offline. Perlu Wi-Fi yang menjangkau cold room.
6. Waktu disimpan UTC dan ditampilkan WIB. Untuk cabang WITA/WIT, zona waktu per gudang sudah ada di tabel tetapi tampilan masih WIB.


## Data demo (cuplikan LARGO)
- Sumber: LARGO gudang Pondok Bambu (1025), PT Indoguna Utama, diambil baca-saja pada 03/12/2026. File: `database/seeders/data/largo_igu.json`.
- **Sama dengan LARGO:** nomor SO/PO, pelanggan dan rute, qty pesan dan qty picking, nomor LPN, exp/mfg, tanggal terima, lokasi, kontainer, status Hold.
- **Status dokumen:** SO *Close* → Delivered (18, dengan POD) dan Loaded (7, POD belum); SO *In Progress* → Allocated/Picking/Picked sesuai persen
  picking di LARGO; SO *Open* tetap Open. PO *Close* tampil sebagai riwayat (tanpa LPN karena paletnya sudah keluar sebelum cuplikan);
  PO *In Progress* dan PO yang sudah diterima → status Putaway (menunggu Close); PO 0% tetap Open.
- **Dibatasi:** hanya 70 SO tanggal 03/12/2026 dan barang di dalamnya, maksimal 4 LPN per barang (jadi total stok per barang lebih kecil dari LARGO),
  dan 14 PO contoh. Lokasi hanya yang dipakai LPN tersebut.
- **Bukan dari LARGO:** kode pelanggan/pemasok (C0001, V0001; kode SAP aslinya tidak tampil di LARGO), kelas suhu dan grup barang (diturunkan dari pola SKU),
  nomor kendaraan dan nama pengguna demo, lot penerimaan PO baru, serta data opname dan pesan SAP contoh.
- LPN di "Inbound Area" LARGO tampil sebagai **Receiving** (belum putaway) di lokasi INBOUND-AREA.
- Untuk memuat ulang data demo: `php artisan migrate:fresh --seed --force` (menghapus semua data).
