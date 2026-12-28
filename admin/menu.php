<?php
// Dipanggil di awal setiap halaman admin, setelah $judul diisi.
require __DIR__ . '/../inc/header.php';
$baru = $db->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Dicek'")->fetchColumn();
$menu_admin = [
    'index.php'     => 'Ringkasan',
    'pesanan.php'   => 'Pesanan' . ($baru ? " ($baru perlu dicek)" : ''),
    'mobil.php'     => 'Mobil',
    'pelanggan.php' => 'Pelanggan',
    'artikel.php'   => 'Artikel',
    'pesan.php'     => 'Pesan masuk',
];
?>
<nav class="menu-admin" aria-label="Menu admin">
    <ul class="wadah">
        <?php foreach ($menu_admin as $file => $teks): ?>
            <?php // mobil_form.php tetap menandai menu mobil.php ?>
            <li><a href="<?= $file ?>"<?= str_replace('_form', '', $halaman) === $file ? ' aria-current="page"' : '' ?>><?= $teks ?></a></li>
        <?php endforeach ?>
    </ul>
</nav>
<?php tampilkan_kilat() ?>
