<?php
// Bagian atas semua halaman. Variabel yang bisa diisi sebelum memanggil file ini:
// $judul = judul tab, $akar = '../' untuk halaman di dalam folder admin.
$akar  ??= '';
$judul ??= 'Sewa mobil di Semarang';
$saya    = pengguna();
$halaman = basename($_SERVER['SCRIPT_NAME']);
$di_admin = $akar !== '';

function menu(string $file, string $teks): string
{
    global $akar, $halaman, $di_admin;
    $aktif = !$di_admin && $halaman === $file ? ' aria-current="page"' : '';
    return "<li><a href=\"$akar$file\"$aktif>$teks</a></li>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | <?= NAMA_USAHA ?></title>
    <link rel="icon" href="<?= $akar ?>assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= $akar ?>assets/css/style.css">
    <script src="<?= $akar ?>assets/js/app.js" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Langsung ke isi</a>
<header class="kepala">
    <div class="wadah kepala-isi">
        <a class="merek" href="<?= $akar ?>index.php">
            <img src="<?= $akar ?>assets/img/logo.svg" alt="" width="40" height="40">
            <span><?= NAMA_USAHA ?></span>
        </a>
        <button class="tombol-menu" type="button" aria-expanded="false" aria-controls="menu-utama">Menu</button>
        <nav id="menu-utama" class="menu" aria-label="Menu utama">
            <ul>
                <?= menu('artikel.php', 'Artikel') ?>
                <?= menu('mobil.php', 'Daftar mobil') ?>
                <?= menu('kontak.php', 'Kontak') ?>
            </ul>
            <ul class="menu-akun">
                <?php if ($saya): ?>
                    <?php if (adalah_admin()): ?>
                        <li><a href="<?= $akar ?>admin/index.php"<?= $di_admin ? ' aria-current="page"' : '' ?>>Panel admin</a></li>
                    <?php else: ?>
                        <?= menu('riwayat.php', 'Pesanan saya') ?>
                    <?php endif ?>
                    <?= menu('profil.php', 'Profil') ?>
                    <li>
                        <form action="<?= $akar ?>keluar.php" method="post">
                            <?= token_form() ?>
                            <button class="tombol-teks" type="submit">Keluar</button>
                        </form>
                    </li>
                <?php else: ?>
                    <?= menu('masuk.php', 'Masuk') ?>
                    <li><a class="tombol tombol-kecil" href="<?= $akar ?>daftar.php">Daftar</a></li>
                <?php endif ?>
            </ul>
        </nav>
    </div>
</header>
<main id="isi">
<?php if (!$di_admin) tampilkan_kilat() // di halaman admin, pesan tampil di bawah menu admin ?>
