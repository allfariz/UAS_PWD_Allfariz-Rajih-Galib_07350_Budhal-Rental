<?php
// Pengaturan usaha. Ganti di sini, semua halaman ikut berubah.
const NAMA_USAHA   = 'Budhal';
const TELEPON      = '0812-0000-0000';          // contoh, ganti dengan nomor asli
const EMAIL_USAHA  = 'halo@budhal.test';        // contoh
const ALAMAT_USAHA = 'Semarang, Jawa Tengah';
const REKENING     = 'BCA 000-000-0000 a.n. Budhal Rental'; // contoh
const BIAYA_SOPIR  = 150000; // per hari
const MAKS_HARI    = 30;     // batas lama sewa

// Pengaturan database. Bawaan XAMPP: user root, password kosong.
// Kalau pakai MAMP: password 'root', port 8889.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAMA = 'budhal_rental';
const DB_USER = 'root';
const DB_PASS = '';

date_default_timezone_set('Asia/Jakarta');

try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAMA . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // query gagal = error yang jelas
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // hasil query berupa array
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $db->exec("SET time_zone = '+07:00'"); // samakan jam MySQL dengan jam PHP (WIB)
} catch (PDOException $gagal) {
    http_response_code(500);
    exit('Tidak bisa terhubung ke database. Pastikan MySQL menyala, database/budhal.sql sudah diimpor, dan isi config/koneksi.php sudah benar.');
}
