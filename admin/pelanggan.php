<?php
// CRUD pelanggan: Read dan Delete. Create dan Update ada di pelanggan_form.php.
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $cari = $db->prepare('SELECT COUNT(*) FROM pesanan WHERE pengguna_id = ?');
    $cari->execute([(int) isian('id')]);
    if ($cari->fetchColumn() > 0) {
        kilat('Pelanggan ini punya riwayat pesanan, jadi tidak bisa dihapus.', 'gagal');
    } else {
        // Syarat peran menjaga supaya akun admin tidak ikut terhapus.
        $db->prepare("DELETE FROM pengguna WHERE id = ? AND peran = 'pelanggan'")->execute([(int) isian('id')]);
        kilat('Pelanggan dihapus.');
    }
    alihkan('pelanggan.php');
}
$semua = $db->query("SELECT u.*, COUNT(p.id) AS jumlah FROM pengguna u LEFT JOIN pesanan p ON p.pengguna_id = u.id
                     WHERE u.peran = 'pelanggan' GROUP BY u.id ORDER BY u.nama")->fetchAll();
$judul = 'Kelola pelanggan';
require 'menu.php';
?>
<section class="wadah bagian">
    <div class="judul-baris"><h1>Pelanggan</h1><a class="tombol" href="pelanggan_form.php">Tambah pelanggan</a></div>
    <?php if ($semua): ?>
    <div class="gulir">
        <table class="tabel">
            <thead><tr><th>Nama</th><th>Email</th><th>Nomor HP</th><th>Alamat</th><th>Pesanan</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($semua as $p): ?>
                <tr>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= e($p['email']) ?></td>
                    <td><?= e($p['no_hp']) ?></td>
                    <td class="lebar"><?= e($p['alamat']) ?></td>
                    <td><?= $p['jumlah'] ?></td>
                    <td>
                        <a class="tombol tombol-garis tombol-kecil" href="pelanggan_form.php?id=<?= $p['id'] ?>">Ubah</a>
                        <form method="post" data-tanya="Hapus <?= e($p['nama']) ?>?">
                            <?= token_form() ?>
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><p class="redup">Belum ada pelanggan.</p><?php endif ?>
</section>
<?php require '../inc/footer.php' ?>
