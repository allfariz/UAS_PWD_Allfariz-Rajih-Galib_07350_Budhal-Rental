<?php
require 'inc/fungsi.php';
require 'inc/gambar_mobil.php';
wajib_masuk();
batalkan_kedaluwarsa();

$cari = $db->prepare('SELECT p.*, m.nama, m.tipe, m.warna, m.foto FROM pesanan p JOIN mobil m ON m.id = p.mobil_id
                      WHERE p.pengguna_id = ? ORDER BY p.dibuat DESC');
$cari->execute([pengguna()['id']]);
$semua = $cari->fetchAll();

$judul = 'Pesanan saya';
require 'inc/header.php';
?>
<section class="wadah bagian">
    <h1>Pesanan saya</h1>
    <?php if (!$semua): ?>
        <div class="kosong"><p>Kamu belum pernah memesan.</p><a class="tombol" href="mobil.php">Pilih mobil</a></div>
    <?php endif ?>
    <ul class="daftar-pesanan">
        <?php foreach ($semua as $p): ?>
            <li class="panel">
                <?= gambar_mobil($p) ?>
                <div>
                    <h2><?= e($p['nama']) ?></h2>
                    <p><?= tanggal($p['tgl_mulai']) ?> sampai <?= tanggal($p['tgl_selesai']) ?>, <?= $p['lama_hari'] ?> hari</p>
                    <p class="redup"><?= e($p['kode']) ?>, <?= rupiah($p['total']) ?></p>
                </div>
                <div class="kanan">
                    <?= label_status($p['status']) ?><br>
                    <a class="tombol tombol-kecil <?= $p['status'] === 'Menunggu bayar' ? '' : 'tombol-garis' ?>"
                       href="pesanan.php?kode=<?= e($p['kode']) ?>"><?= $p['status'] === 'Menunggu bayar' ? 'Bayar' : 'Lihat rincian' ?></a>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<?php require 'inc/footer.php' ?>
