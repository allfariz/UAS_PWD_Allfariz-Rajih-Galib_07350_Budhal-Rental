-- Database web rental mobil "Budhal"
-- Cara pakai: buka phpMyAdmin, pilih tab Import, lalu pilih file ini.
-- PERHATIAN: kalau diimpor ulang, semua data lama akan kembali ke data contoh.

CREATE DATABASE IF NOT EXISTS budhal_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE budhal_rental;

DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS pesan_kontak;
DROP TABLE IF EXISTS artikel;
DROP TABLE IF EXISTS mobil;
DROP TABLE IF EXISTS pengguna;

-- Pelanggan dan admin ada di satu tabel, dibedakan oleh kolom peran.
CREATE TABLE pengguna (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nama      VARCHAR(80)  NOT NULL,
    email     VARCHAR(120) NOT NULL UNIQUE,
    no_hp     VARCHAR(20)  NOT NULL,
    alamat    VARCHAR(255) NOT NULL DEFAULT '',
    password  VARCHAR(255) NOT NULL,
    peran     ENUM('pelanggan','admin') NOT NULL DEFAULT 'pelanggan',
    dibuat    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE mobil (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(80) NOT NULL,
    plat        VARCHAR(15) NOT NULL UNIQUE,
    tipe        ENUM('City Car','Sedan','MPV','SUV','Minibus','Pikap') NOT NULL,
    transmisi   ENUM('Manual','Matic') NOT NULL,
    kursi       TINYINT UNSIGNED NOT NULL,
    tahun       SMALLINT UNSIGNED NOT NULL,
    bahan_bakar ENUM('Bensin','Solar','Listrik') NOT NULL,
    harga       INT UNSIGNED NOT NULL,              -- harga sewa per hari
    warna       CHAR(7) NOT NULL DEFAULT '#c9ced3',  -- dipakai untuk gambar ilustrasi
    foto        VARCHAR(100) DEFAULT NULL,          -- kosong = pakai ilustrasi
    deskripsi   TEXT NOT NULL,
    aktif       TINYINT(1) NOT NULL DEFAULT 1       -- 0 = disembunyikan dari pelanggan
) ENGINE=InnoDB;

-- Satu baris = satu penyewaan, sekaligus menyimpan data pembayarannya.
CREATE TABLE pesanan (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kode          VARCHAR(12) NOT NULL UNIQUE,
    pengguna_id   INT NOT NULL,
    mobil_id      INT NOT NULL,
    tgl_mulai     DATE NOT NULL,
    tgl_selesai   DATE NOT NULL,
    lama_hari     SMALLINT UNSIGNED NOT NULL,
    dengan_sopir  TINYINT(1) NOT NULL DEFAULT 0,
    total         INT UNSIGNED NOT NULL,
    catatan       VARCHAR(255) NOT NULL DEFAULT '',
    status        ENUM('Menunggu bayar','Dicek','Disetujui','Selesai','Batal') NOT NULL DEFAULT 'Menunggu bayar',
    batas_bayar   DATETIME NOT NULL,
    nama_pengirim VARCHAR(80)  DEFAULT NULL,
    bank_pengirim VARCHAR(40)  DEFAULT NULL,
    bukti         VARCHAR(100) DEFAULT NULL,
    pesan_admin   VARCHAR(255) NOT NULL DEFAULT '',
    dibuat        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id),
    FOREIGN KEY (mobil_id)    REFERENCES mobil(id)
) ENGINE=InnoDB;

CREATE TABLE artikel (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    judul   VARCHAR(150) NOT NULL,
    isi     TEXT NOT NULL,
    dibuat  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pesan_kontak (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    nama    VARCHAR(80)  NOT NULL,
    email   VARCHAR(120) NOT NULL,
    isi     TEXT NOT NULL,
    dibaca  TINYINT(1) NOT NULL DEFAULT 0,
    dibuat  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Data contoh. Password admin: admin123, pelanggan: pelanggan123
-- ---------------------------------------------------------------
INSERT INTO pengguna (nama, email, no_hp, alamat, password, peran) VALUES
('Admin Budhal', 'admin@budhal.test', '081200000000', 'Semarang', '$2y$10$whwLr8WcM4RoWOrfoNOe7eCHezJSv1BnfikvQ8TXOvOh56Zlzwpae', 'admin'),
('Pelanggan Contoh', 'pelanggan@budhal.test', '081200000001', 'Semarang', '$2y$10$GJEirNQfSXXF03ldqxFiceHa32oH3Gk1//gii5vmWteh9eT5jKz36', 'pelanggan');

INSERT INTO mobil (nama, plat, tipe, transmisi, kursi, tahun, bahan_bakar, harga, warna, deskripsi) VALUES
('Honda Brio', 'H 1001 BD', 'City Car', 'Matic', 5, 2022, 'Bensin', 300000, '#f2b705', 'Kecil dan lincah, gampang diparkir. Cocok untuk keliling kota berdua atau berempat dengan barang bawaan sedikit.'),
('Toyota Agya', 'H 1002 BD', 'City Car', 'Manual', 5, 2021, 'Bensin', 275000, '#c8372d', 'Pilihan paling hemat di garasi kami. Enak untuk urusan harian di dalam kota.'),
('Toyota Vios', 'H 1003 BD', 'Sedan', 'Matic', 5, 2020, 'Bensin', 425000, '#5b6670', 'Sedan yang tenang di jalan tol dengan bagasi terpisah. Pas untuk perjalanan dinas atau acara keluarga.'),
('Toyota Avanza', 'H 1004 BD', 'MPV', 'Manual', 7, 2022, 'Bensin', 350000, '#e4e7ea', 'Muat tujuh orang dan mudah dikendarai. Baris belakang bisa dilipat kalau butuh ruang untuk koper.'),
('Toyota Innova Reborn', 'H 1005 BD', 'MPV', 'Matic', 7, 2021, 'Solar', 600000, '#2f3f55', 'Kabin lega dan suspensi empuk untuk perjalanan jauh. Bermesin diesel, jadi irit untuk rute luar kota.'),
('Mitsubishi Pajero Sport', 'H 1006 BD', 'SUV', 'Matic', 7, 2020, 'Solar', 1100000, '#24282b', 'Bodi tinggi dan bertenaga untuk jalan menanjak ke arah Bandungan atau Dieng.'),
('Toyota Hiace', 'H 1007 BD', 'Minibus', 'Manual', 14, 2019, 'Solar', 1200000, '#dfe3e6', 'Satu rombongan cukup satu mobil. Kursi empat belas orang, disarankan memakai sopir dari kami.'),
('Suzuki Carry', 'H 1008 BD', 'Pikap', 'Manual', 2, 2021, 'Bensin', 300000, '#3b7dab', 'Untuk pindahan kos, angkut barang jualan, atau perlengkapan acara.');

-- Tanggal dibuat relatif terhadap hari impor supaya data contoh selalu terasa baru.
INSERT INTO pesanan (kode, pengguna_id, mobil_id, tgl_mulai, tgl_selesai, lama_hari, dengan_sopir, total, status, batas_bayar, nama_pengirim, bank_pengirim, dibuat) VALUES
('BDL-CTH001', 2, 4, CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 18 DAY, 3, 0, 1050000, 'Selesai',   NOW() - INTERVAL 21 DAY, 'Pelanggan Contoh', 'BCA', NOW() - INTERVAL 22 DAY),
('BDL-CTH002', 2, 5, CURDATE() + INTERVAL 2 DAY,  CURDATE() + INTERVAL 4 DAY,  3, 1, 2250000, 'Disetujui', NOW(), 'Pelanggan Contoh', 'BCA', NOW() - INTERVAL 1 DAY);

INSERT INTO artikel (judul, isi, dibuat) VALUES
('Cek ini dulu sebelum bawa mobil sewaan', 'Luangkan lima menit sebelum mobil keluar dari garasi. Kelilingi bodinya, lalu foto setiap goresan yang sudah ada supaya tidak jadi perdebatan saat mobil kembali.\n\nSetelah itu cek tekanan ban, ban cadangan, dongkrak, dan segitiga pengaman. Nyalakan lampu utama, lampu sein, dan lampu rem. Minta bantuan petugas untuk melihat dari belakang.\n\nTerakhir, catat posisi jarum bensin dan pastikan STNK ada di dalam mobil.', NOW() - INTERVAL 6 DAY),
('Lepas kunci atau pakai sopir?', 'Lepas kunci cocok kalau kamu hafal jalannya dan ingin bebas mengatur waktu. Kamu juga tidak perlu menanggung biaya sopir.\n\nPakai sopir lebih masuk akal untuk rombongan besar, perjalanan malam, atau rute pegunungan yang belum pernah kamu lewati. Semua orang di mobil bisa istirahat.\n\nDi Budhal, pilihan ini bisa dicentang langsung saat memesan dan biayanya otomatis dihitung.', NOW() - INTERVAL 3 DAY),
('Memilih mobil sesuai jumlah penumpang', 'Hitung orang dan barangnya, bukan orangnya saja. Mobil tujuh kursi yang terisi penuh hampir tidak punya sisa ruang untuk koper besar.\n\nUntuk empat orang dengan koper, MPV dengan baris belakang dilipat biasanya paling lega. Untuk lebih dari tujuh orang, satu minibus sering lebih murah daripada dua mobil karena bensin dan tolnya cuma sekali.', NOW() - INTERVAL 1 DAY);
