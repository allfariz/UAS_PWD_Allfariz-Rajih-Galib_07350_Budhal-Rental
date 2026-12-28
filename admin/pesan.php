<?php
// Pesan yang masuk dari halaman Kontak.
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    if (isian('aksi') === 'hapus') {
        $db->prepare('DELETE FROM pesan_kontak WHERE id = ?')->execute([(int) isian('id')]);
        kilat('Pesan dihapus.');
    } else {
        $db->prepare('UPDATE pesan_kontak SET dibaca = 1 WHERE id = ?')->execute([(int) isian('id')]);
    }
    alihkan('pesan.php');
}
$semua = $db->query('SELECT * FROM pesan_kontak ORDER BY dibaca, dibuat DESC')->fetchAll();
$judul = 'Pesan masuk';
require 'menu.php';
?>
<section class="wadah bagian">
    <h1>Pesan masuk</h1>
    <?php if (!$semua): ?><p class="redup">Belum ada pesan.</p><?php endif ?>
    <ul class="daftar-pesan">
        <?php foreach ($semua as $p): ?>
            <li class="panel">
                <h2><?= e($p['nama']) ?> <?= $p['dibaca'] ? '' : '<span class="status status-dicek">Baru</span>' ?></h2>
                <p class="redup"><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a>, <?= tanggal($p['dibuat']) ?></p>
                <p class="paragraf"><?= nl2br(e($p['isi'])) ?></p>
                <form class="aksi" method="post">
                    <?= token_form() ?>
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <?php if (!$p['dibaca']): ?><button class="tombol tombol-garis tombol-kecil" name="aksi" value="baca">Tandai sudah dibaca</button><?php endif ?>
                    <button class="tombol tombol-bahaya tombol-kecil" name="aksi" value="hapus">Hapus</button>
                </form>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<?php require '../inc/footer.php' ?>
