<?php
// CRUD artikel: Read dan Delete. Create dan Update ada di artikel_form.php.
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $db->prepare('DELETE FROM artikel WHERE id = ?')->execute([(int) isian('id')]);
    kilat('Artikel dihapus.');
    alihkan('artikel.php');
}
$semua = $db->query('SELECT * FROM artikel ORDER BY dibuat DESC')->fetchAll();
$judul = 'Kelola artikel';
require 'menu.php';
?>
<section class="wadah bagian">
    <div class="judul-baris"><h1>Artikel</h1><a class="tombol" href="artikel_form.php">Tulis artikel</a></div>
    <?php if ($semua): ?>
    <div class="gulir">
        <table class="tabel">
            <thead><tr><th>Judul</th><th>Tanggal</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($semua as $a): ?>
                <tr>
                    <td class="lebar"><a href="../artikel.php?id=<?= $a['id'] ?>"><?= e($a['judul']) ?></a></td>
                    <td><?= tanggal($a['dibuat']) ?></td>
                    <td>
                        <a class="tombol tombol-garis tombol-kecil" href="artikel_form.php?id=<?= $a['id'] ?>">Ubah</a>
                        <form method="post" data-tanya="Hapus artikel ini?">
                            <?= token_form() ?>
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><p class="redup">Belum ada artikel.</p><?php endif ?>
</section>
<?php require '../inc/footer.php' ?>
