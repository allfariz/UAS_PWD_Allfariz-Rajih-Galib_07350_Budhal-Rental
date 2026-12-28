<?php
// CRUD mobil: halaman ini untuk Read dan Delete. Create dan Update ada di mobil_form.php.
$akar = '../';
require '../inc/fungsi.php';
require '../inc/gambar_mobil.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $cari = $db->prepare('SELECT foto, (SELECT COUNT(*) FROM pesanan WHERE mobil_id = mobil.id) AS dipakai FROM mobil WHERE id = ?');
    $cari->execute([(int) isian('id')]);
    $m = $cari->fetch();

    if ($m && $m['dipakai'] > 0) {
        // Kalau dihapus, riwayat pesanan pelanggan ikut rusak.
        kilat('Mobil ini punya riwayat pesanan, jadi tidak bisa dihapus. Sembunyikan saja lewat tombol Ubah.', 'gagal');
    } elseif ($m) {
        $db->prepare('DELETE FROM mobil WHERE id = ?')->execute([(int) isian('id')]);
        hapus_gambar($m['foto'], 'mobil');
        kilat('Mobil dihapus.');
    }
    alihkan('mobil.php');
}
$semua = $db->query('SELECT * FROM mobil ORDER BY aktif DESC, nama')->fetchAll();
$judul = 'Kelola mobil';
require 'menu.php';
?>
<section class="wadah bagian">
    <div class="judul-baris"><h1>Mobil</h1><a class="tombol" href="mobil_form.php">Tambah mobil</a></div>
    <div class="gulir">
        <table class="tabel">
            <thead><tr><th>Gambar</th><th>Nama</th><th>Plat</th><th>Tipe</th><th>Harga per hari</th><th>Tampil</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($semua as $m): ?>
                <tr>
                    <td><div class="mini"><?= gambar_mobil($m) ?></div></td>
                    <td><?= e($m['nama']) ?></td>
                    <td><?= e($m['plat']) ?></td>
                    <td><?= e($m['tipe']) ?></td>
                    <td><?= rupiah($m['harga']) ?></td>
                    <td><?= $m['aktif'] ? 'Ya' : 'Disembunyikan' ?></td>
                    <td>
                        <a class="tombol tombol-garis tombol-kecil" href="mobil_form.php?id=<?= $m['id'] ?>">Ubah</a>
                        <form method="post" data-tanya="Hapus <?= e($m['nama']) ?>?">
                            <?= token_form() ?>
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?php require '../inc/footer.php' ?>
