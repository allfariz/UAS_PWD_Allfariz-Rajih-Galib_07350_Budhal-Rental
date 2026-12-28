<?php
// Kumpulan fungsi yang dipakai banyak halaman.
// Setiap halaman memanggil file ini di baris pertama.

require_once __DIR__ . '/../config/koneksi.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// ---------- Tampilan ----------

// Wajib dipakai setiap kali mencetak data ke HTML, supaya kode jahat (XSS) tampil sebagai teks biasa.
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp' . number_format((int) $angka, 0, ',', '.');
}

function tanggal($tgl): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $waktu = strtotime($tgl);
    return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

function label_status(string $status): string
{
    $kelas = strtolower(str_replace(' ', '-', $status));
    return '<span class="status status-' . $kelas . '">' . e($status) . '</span>';
}

// ---------- Input dan pindah halaman ----------

// Ambil isian form (POST) dan buang spasi di pinggirnya.
function isian(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

// Sama seperti isian(), tetapi untuk parameter di alamat halaman (GET).
function param(string $nama): string
{
    $nilai = $_GET[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function alihkan(string $tujuan): never
{
    header('Location: ' . $tujuan);
    exit;
}

// Pesan singkat yang muncul sekali di halaman berikutnya.
function kilat(string $pesan, string $jenis = 'sukses'): void
{
    $_SESSION['kilat'] = ['pesan' => $pesan, 'jenis' => $jenis];
}

function tampilkan_kilat(): void
{
    if (isset($_SESSION['kilat'])) {
        $k = $_SESSION['kilat'];
        echo '<div class="wadah"><p class="kilat kilat-' . e($k['jenis']) . '" role="status">' . e($k['pesan']) . '</p></div>';
        unset($_SESSION['kilat']);
    }
}

function halaman_404(string $pesan = 'Halaman yang kamu cari tidak ada.'): never
{
    global $db, $akar;
    http_response_code(404);
    $judul = 'Tidak ditemukan';
    require __DIR__ . '/header.php';
    echo '<section class="wadah kosong"><h1>Tidak ditemukan</h1><p>' . e($pesan) . '</p>'
       . '<a class="tombol" href="' . $akar . 'mobil.php">Lihat daftar mobil</a></section>';
    require __DIR__ . '/footer.php';
    exit;
}

// ---------- Keamanan form (CSRF) ----------

// Setiap form POST membawa token rahasia. Form palsu dari situs lain tidak tahu token ini.
function token_form(): string
{
    $_SESSION['token'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

function cek_token(): void
{
    if (!hash_equals($_SESSION['token'] ?? '', isian('token')) || isian('token') === '') {
        http_response_code(400);
        exit('Form sudah kedaluwarsa atau file terlalu besar. Kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.');
    }
}

// ---------- Login ----------

// Data pengguna yang sedang login, atau null kalau belum login.
function pengguna(): ?array
{
    global $db;
    static $data = false; // disimpan supaya query cukup sekali per halaman
    if ($data === false) {
        $cari = $db->prepare('SELECT * FROM pengguna WHERE id = ?');
        $cari->execute([$_SESSION['pengguna_id'] ?? 0]);
        $data = $cari->fetch() ?: null;
    }
    return $data;
}

function adalah_admin(): bool
{
    return (pengguna()['peran'] ?? '') === 'admin';
}

function wajib_masuk(): void
{
    global $akar;
    if (!pengguna()) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['tujuan'] = $_SERVER['REQUEST_URI']; // setelah login, kembali ke sini
        }
        kilat('Masuk dulu untuk melanjutkan.', 'info');
        alihkan($akar . 'masuk.php');
    }
}

function wajib_admin(): void
{
    global $akar;
    wajib_masuk();
    if (!adalah_admin()) {
        kilat('Halaman itu khusus admin.', 'gagal');
        alihkan($akar . 'index.php');
    }
}

// Dipakai halaman daftar, profil, dan admin. $id diisi kalau sedang mengubah data yang sudah ada.
// Mengembalikan pesan kesalahan, atau teks kosong kalau semua data benar.
function cek_data_pengguna(string $nama, string $email, string $no_hp, string $alamat, int $id = 0): string
{
    global $db;
    if ($nama === '' || mb_strlen($nama) > 80) {
        return 'Isi nama, paling panjang 80 huruf.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        return 'Alamat email belum benar.';
    }
    if (!preg_match('/^(\+62|0)[0-9]{8,13}$/', $no_hp)) {
        return 'Nomor HP diawali 0 atau +62 dan berisi angka saja.';
    }
    if ($alamat === '' || mb_strlen($alamat) > 255) {
        return 'Isi alamat, paling panjang 255 huruf.';
    }
    $cari = $db->prepare('SELECT COUNT(*) FROM pengguna WHERE email = ? AND id <> ?');
    $cari->execute([$email, $id]);
    return $cari->fetchColumn() > 0 ? 'Email itu sudah dipakai akun lain.' : '';
}

// ---------- Aturan penyewaan ----------

// Mengecek format tanggal YYYY-MM-DD dan tanggalnya benar-benar ada di kalender.
function tanggal_valid(string $tgl): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

// Mengembalikan pesan kesalahan, atau teks kosong kalau tanggalnya boleh dipakai.
function cek_rentang(string $mulai, string $selesai): string
{
    if (!tanggal_valid($mulai) || !tanggal_valid($selesai)) {
        return 'Isi tanggal ambil dan tanggal kembali.';
    }
    if ($mulai < date('Y-m-d')) {
        return 'Tanggal ambil tidak boleh sudah lewat.';
    }
    if ($selesai < $mulai) {
        return 'Tanggal kembali harus sama atau setelah tanggal ambil.';
    }
    if (lama_hari($mulai, $selesai) > MAKS_HARI) {
        return 'Lama sewa paling banyak ' . MAKS_HARI . ' hari.';
    }
    return '';
}

// Hari pertama dan terakhir sama-sama dihitung. Contoh: tanggal 1 sampai 3 = 3 hari.
function lama_hari(string $mulai, string $selesai): int
{
    return (new DateTime($mulai))->diff(new DateTime($selesai))->days + 1;
}

function hitung_total(int $harga, int $lama, bool $sopir): int
{
    return ($harga + ($sopir ? BIAYA_SOPIR : 0)) * $lama;
}

// Pesanan yang tidak dibayar sampai batas waktu dibatalkan supaya mobilnya bisa disewa orang lain.
function batalkan_kedaluwarsa(): void
{
    global $db;
    $db->exec("UPDATE pesanan SET status = 'Batal', pesan_admin = 'Batas waktu pembayaran habis.'
               WHERE status = 'Menunggu bayar' AND batas_bayar < NOW()");
}

// Dua rentang tanggal bentrok kalau: mulai A <= selesai B DAN selesai A >= mulai B.
function mobil_kosong(int $mobil_id, string $mulai, string $selesai): bool
{
    global $db;
    $cari = $db->prepare("SELECT COUNT(*) FROM pesanan
                          WHERE mobil_id = ? AND status IN ('Menunggu bayar','Dicek','Disetujui')
                            AND tgl_mulai <= ? AND tgl_selesai >= ?");
    $cari->execute([$mobil_id, $selesai, $mulai]);
    return (int) $cari->fetchColumn() === 0;
}

// ---------- Unggah gambar ----------

// Menyimpan gambar ke uploads/$folder. Hasilnya nama file baru, atau null kalau ditolak.
function simpan_gambar(array $file, string $folder): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        return null;
    }
    // Jenis file dilihat dari isinya, bukan dari namanya, karena nama file mudah dipalsukan.
    $jenis = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($boleh[$jenis])) {
        return null;
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $boleh[$jenis];
    $tujuan = __DIR__ . "/../uploads/$folder/$nama";
    return move_uploaded_file($file['tmp_name'], $tujuan) ? $nama : null;
}

function hapus_gambar(?string $nama, string $folder): void
{
    $lokasi = __DIR__ . "/../uploads/$folder/" . basename((string) $nama);
    if ($nama && is_file($lokasi)) {
        unlink($lokasi);
    }
}
