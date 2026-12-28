<?php
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();
batalkan_kedaluwarsa();

$angka = $db->query("SELECT
    (SELECT COUNT(*) FROM mobil WHERE aktif = 1) AS mobil,
    (SELECT COUNT(*) FROM pengguna WHERE peran = 'pelanggan') AS pelanggan,
    (SELECT COUNT(*) FROM pesanan WHERE status = 'Dicek') AS dicek,
    (SELECT COALESCE(SUM(total), 0) FROM pesanan
      WHERE status IN ('Disetujui','Selesai') AND YEAR(dibuat) = YEAR(CURDATE()) AND MONTH(dibuat) = MONTH(CURDATE())) AS pemasukan")->fetch();

$jadwal = $db->query("SELECT p.*, m.nama AS mobil, m.plat, u.nama AS pelanggan, u.no_hp
                      FROM pesanan p JOIN mobil m ON m.id = p.mobil_id JOIN pengguna u ON u.id = p.pengguna_id
                      WHERE p.status = 'Disetujui' ORDER BY p.tgl_mulai LIMIT 10")->fetchAll();
$judul = 'Panel admin';
require 'menu.php';
?>
<section class="wadah bagian">
    <h1>Ringkasan</h1>
    <dl class="angka">
        <div><dt>Perlu dicek</dt><dd><?= $angka['dicek'] ?></dd></div>
        <div><dt>Pemasukan bulan ini</dt><dd><?= rupiah($angka['pemasukan']) ?></dd></div>
        <div><dt>Mobil aktif</dt><dd><?= $angka['mobil'] ?></dd></div>
        <div><dt>Pelanggan</dt><dd><?= $angka['pelanggan'] ?></dd></div>
    </dl>
    <h2>Jadwal sewa yang disetujui</h2>
    <?php if ($jadwal): ?>
    <div class="gulir">
        <table class="tabel">
            <thead><tr><th>Tanggal</th><th>Mobil</th><th>Pelanggan</th><th>Sopir</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($jadwal as $p): ?>
                <tr>
                    <td><?= tanggal($p['tgl_mulai']) ?> sampai <?= tanggal($p['tgl_selesai']) ?></td>
                    <td><?= e($p['mobil']) ?>, <?= e($p['plat']) ?></td>
                    <td><?= e($p['pelanggan']) ?>, <?= e($p['no_hp']) ?></td>
                    <td><?= $p['dengan_sopir'] ? 'Ya' : 'Tidak' ?></td>
                    <td><a href="pesanan.php?kode=<?= e($p['kode']) ?>">Buka</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><p class="redup">Belum ada pesanan yang disetujui.</p><?php endif ?>
</section>
<?php require '../inc/footer.php' ?>
