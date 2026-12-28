# Budhal, web rental mobil

Proyek UAS Pemrograman Web Dasar. Dibuat dengan HTML, CSS, JavaScript, PHP native, dan MySQL, tanpa framework.

## Fitur

**Pengunjung dan pelanggan**
- Mencari mobil yang kosong pada tanggal tertentu, menyaring nama, tipe, transmisi, dan harga
- Kalender ketersediaan dan hitungan harga langsung di halaman detail
- Daftar akun, masuk, ubah profil
- Memesan mobil, dengan atau tanpa sopir, lalu mengunggah bukti transfer
- Riwayat pesanan, pembatalan, dan cetak rincian
- Membaca artikel dan mengirim pesan lewat halaman kontak

**Admin**
- CRUD mobil (termasuk foto), pelanggan, dan artikel
- Mengecek pembayaran: setujui, minta bukti ulang, selesai, atau batalkan
- Ringkasan pemasukan dan jadwal sewa

## Menjalankan di komputer

Butuh PHP 8.1 ke atas dan MySQL atau MariaDB (XAMPP sudah berisi keduanya).

1. Taruh folder ini di `htdocs`.
2. Nyalakan Apache dan MySQL di XAMPP.
3. Buka `http://localhost/phpmyadmin`, pilih Import, lalu pilih `database/budhal.sql`.
4. Buka `http://localhost/budhal-rental`.

Di Mac atau Linux, izinkan Apache menyimpan gambar:

    chmod -R 777 uploads

Pengaturan database, nama usaha, nomor telepon, rekening, dan biaya sopir ada di `config/koneksi.php`.

## Akun contoh

| Peran | Email | Password |
|---|---|---|
| Admin | admin@budhal.test | admin123 |
| Pelanggan | pelanggan@budhal.test | pelanggan123 |

## Susunan folder

    admin/       halaman khusus admin
    assets/      CSS, JavaScript, dan font
    config/      koneksi database dan pengaturan usaha
    database/    file SQL untuk diimpor
    inc/         potongan yang dipakai bersama: fungsi, header, footer, kartu, gambar
    uploads/     foto mobil dan bukti transfer

Font Overpass berlisensi SIL OFL (`assets/font/LISENSI-OFL.txt`). Ilustrasi mobil digambar dengan SVG di `inc/gambar_mobil.php`.
