<?php
require 'inc/fungsi.php';
if (pengguna()) alihkan('index.php');
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $salah = cek_data_pengguna(isian('nama'), isian('email'), isian('no_hp'), isian('alamat'));
    $password = (string) ($_POST['password'] ?? '');

    if ($salah === '' && strlen($password) < 8) {
        $salah = 'Password paling sedikit 8 karakter.';
    }
    if ($salah === '') {
        // Password disimpan dalam bentuk hash, jadi admin pun tidak bisa membacanya.
        $db->prepare('INSERT INTO pengguna (nama, email, no_hp, alamat, password) VALUES (?, ?, ?, ?, ?)')
           ->execute([isian('nama'), isian('email'), isian('no_hp'), isian('alamat'), password_hash($password, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['pengguna_id'] = $db->lastInsertId();
        $tujuan = $_SESSION['tujuan'] ?? 'mobil.php';
        unset($_SESSION['tujuan']);
        kilat('Akunmu sudah jadi. Selamat datang!');
        alihkan($tujuan);
    }
}
$judul = 'Daftar akun';
require 'inc/header.php';
?>
<section class="wadah bagian">
    <form class="panel panel-sempit" method="post">
        <h1>Daftar akun</h1>
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <label>Nama lengkap <input name="nama" maxlength="80" autocomplete="name" required value="<?= e(isian('nama')) ?>"></label>
        <label>Email <input type="email" name="email" maxlength="120" autocomplete="email" required value="<?= e(isian('email')) ?>"></label>
        <label>Nomor HP <input type="tel" name="no_hp" placeholder="08..." autocomplete="tel" required value="<?= e(isian('no_hp')) ?>"></label>
        <label>Alamat <input name="alamat" maxlength="255" autocomplete="street-address" required value="<?= e(isian('alamat')) ?>"></label>
        <label>Password <input type="password" name="password" minlength="8" autocomplete="new-password" required>
            <span class="petunjuk">Paling sedikit 8 karakter.</span></label>
        <button class="tombol tombol-penuh" type="submit">Daftar</button>
        <p class="kosong-tipis">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
    </form>
</section>
<?php require 'inc/footer.php' ?>
