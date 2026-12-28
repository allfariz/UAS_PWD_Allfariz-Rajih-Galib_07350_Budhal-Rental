<?php
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();

$id = (int) param('id');
$a = ['judul' => '', 'isi' => ''];
if ($id) {
    $cari = $db->prepare('SELECT * FROM artikel WHERE id = ?');
    $cari->execute([$id]);
    $a = $cari->fetch() ?: halaman_404('Artikel ini sudah tidak ada.');
}
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $a['judul'] = isian('judul');
    $a['isi']   = isian('isi');
    if ($a['judul'] === '' || mb_strlen($a['judul']) > 150 || $a['isi'] === '' || mb_strlen($a['isi']) > 10000) {
        $salah = 'Isi judul (paling panjang 150 huruf) dan isi artikel (paling panjang 10.000 huruf).';
    } else {
        if ($id) {
            $db->prepare('UPDATE artikel SET judul = ?, isi = ? WHERE id = ?')->execute([$a['judul'], $a['isi'], $id]);
        } else {
            $db->prepare('INSERT INTO artikel (judul, isi) VALUES (?, ?)')->execute([$a['judul'], $a['isi']]);
        }
        kilat('Artikel tersimpan.');
        alihkan('artikel.php');
    }
}
$judul = $id ? 'Ubah artikel' : 'Tulis artikel';
require 'menu.php';
?>
<section class="wadah bagian">
    <h1><?= $judul ?></h1>
    <form class="panel" method="post">
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <label>Judul <input name="judul" maxlength="150" required value="<?= e($a['judul']) ?>"></label>
        <label>Isi <textarea name="isi" rows="14" maxlength="10000" required><?= e($a['isi']) ?></textarea></label>
        <div class="aksi"><button class="tombol" type="submit">Simpan artikel</button><a href="artikel.php">Batal</a></div>
    </form>
</section>
<?php require '../inc/footer.php' ?>
