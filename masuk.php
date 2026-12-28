<?php
require 'inc/fungsi.php';
if (pengguna()) alihkan(adalah_admin() ? 'admin/index.php' : 'index.php');
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $cari = $db->prepare('SELECT * FROM pengguna WHERE email = ?');
    $cari->execute([isian('email')]);
    $p = $cari->fetch();

    if ($p && password_verify((string) ($_POST['password'] ?? ''), $p['password'])) {
        session_regenerate_id(true); // id sesi baru setelah login, supaya sesi lama tidak bisa dibajak
        $_SESSION['pengguna_id'] = $p['id'];
        $tujuan = $_SESSION['tujuan'] ?? ($p['peran'] === 'admin' ? 'admin/index.php' : 'index.php');
        unset($_SESSION['tujuan']);
        alihkan($tujuan);
    }
    // Sengaja tidak memberi tahu mana yang salah, supaya orang tidak bisa menebak email yang terdaftar.
    $salah = 'Email atau password salah.';
}
$judul = 'Masuk';
require 'inc/header.php';
?>
<section class="wadah bagian">
    <form class="panel panel-sempit" method="post">
        <h1>Masuk</h1>
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <label>Email <input type="email" name="email" autocomplete="email" required value="<?= e(isian('email')) ?>"></label>
        <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
        <button class="tombol tombol-penuh" type="submit">Masuk</button>
        <p class="kosong-tipis">Belum punya akun? <a href="daftar.php">Daftar dulu</a></p>
    </form>
</section>
<?php require 'inc/footer.php' ?>
