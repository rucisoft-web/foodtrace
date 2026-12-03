# Catatan versi Fase 1 (fondasi)

## Sudah berjalan
- Multi-perusahaan: semua data operasional membawa `company_id`; pengguna hanya melihat data perusahaannya.
- Alur penuh: PO SAP → Set Area → Tally (LPN, lot, kedaluwarsa, suhu, berat) → Put Away → Close (GR ke antrean SAP);
  SO SAP → Alokasi FEFO (dengan sisa umur simpan pelanggan) → Picking → Checker → Loading (GI ke antrean SAP) → POD.
- Kontrol makanan: zona suhu dan halal saat putaway/pindah, suhu di luar batas otomatis Hold, recall per lot, peringatan kedaluwarsa.
- Stock opname: hitung di handheld (blind count), persetujuan di web, selisih menjadi mutasi ADJUST.
- Cetak: label LPN dengan barcode Code 128, Picking List, Surat Jalan (dari browser).
- Tombol bantuan di setiap layar web dan handheld, menu Panduan Pengguna, label BARU untuk fungsi di luar LARGO.
- 18 uji otomatis (`php artisan test`), termasuk contoh JSON SAP asli SO dan PO.

## Batasan yang perlu diketahui
1. **Alokasi memakai LPN utuh.** Bila SO lebih kecil dari isi palet, seluruh palet dialokasikan. Fitur *pecah LPN* (split) belum ada.
2. **Master data belum bisa diubah dari layar.** Barang, pelanggan, dan pemasok datang dari SAP atau seeder; atribut suhu/halal/umur
   simpan dan sisa umur simpan pelanggan saat ini diatur lewat database. Layar edit master dan pengguna dijadwalkan berikutnya.
3. **Cetak label** saat ini lewat browser (tombol "Lihat label"). Kirim langsung ke IP printer (ZPL ke port 9100) dijadwalkan berikutnya;
   IP printer sudah disimpan di Pengaturan handheld.
4. **GR/GI ke SAP memakai pola tarik** (SAP mengambil lewat GET lalu ack). Bila SAP lebih suka didorong, perlu alamat endpoint SAP.
5. **Belum ada:** retur pelanggan, QC penerimaan dengan foto/dokumen, cutting & dry age, yard management, modul retail (transfer toko, API POS)
   dan resto. Semua ada di dokumen Review Gap-Fit sebagai Fase 2 sampai 4.
6. **Handheld berbasis web (PWA)** tanpa mode offline. Perlu Wi-Fi yang menjangkau cold room.
7. Waktu disimpan UTC dan ditampilkan WIB. Untuk cabang WITA/WIT, zona waktu per gudang sudah ada di tabel tetapi tampilan masih WIB.
