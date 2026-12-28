<?php
// Satu file untuk dua tampilan: daftar artikel, atau isi satu artikel kalau ada ?id=
require 'inc/fungsi.php';

$id = (int) param('id');
if ($id) {
    $cari = $db->prepare('SELECT * FROM artikel WHERE id = ?');
    $cari->execute([$id]);
    $a = $cari->fetch() ?: halaman_404('Artikel ini tidak ada atau sudah dihapus.');
    $judul = $a['judul'];
} else {
    $semua = $db->query('SELECT * FROM artikel ORDER BY dibuat DESC')->fetchAll();
    $judul = 'Artikel';
}
require 'inc/header.php';
?>
<?php if ($id): ?>
    <article class="wadah bagian bacaan">
        <h1><?= e($a['judul']) ?></h1>
        <p class="redup"><?= tanggal($a['dibuat']) ?></p>
        <p class="paragraf"><?= nl2br(e($a['isi'])) ?></p>
        <p><a href="artikel.php">Kembali ke semua artikel</a></p>
    </article>
<?php else: ?>
    <section class="wadah bagian">
        <h1>Artikel</h1>
        <ul class="daftar-artikel">
            <?php foreach ($semua as $a): ?>
                <li>
                    <a href="artikel.php?id=<?= $a['id'] ?>"><?= e($a['judul']) ?></a>
                    <time><?= tanggal($a['dibuat']) ?></time>
                    <p class="redup"><?= e(mb_strimwidth($a['isi'], 0, 150, '...')) ?></p>
                </li>
            <?php endforeach ?>
        </ul>
        <?php if (!$semua): ?><p class="kosong">Belum ada artikel.</p><?php endif ?>
    </section>
<?php endif ?>
<?php require 'inc/footer.php' ?>
