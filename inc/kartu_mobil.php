<?php
// Satu kartu mobil di beranda dan daftar mobil. Butuh $m (data mobil); $rentang (tanggal pilihan) boleh kosong.
$tautan = 'detail.php?id=' . $m['id'] . (empty($rentang) ? '' : '&amp;' . e(http_build_query($rentang)));
?>
<li class="kartu" data-nama="<?= e(strtolower($m['nama'])) ?>" data-tipe="<?= e($m['tipe']) ?>"
    data-transmisi="<?= e($m['transmisi']) ?>" data-harga="<?= $m['harga'] ?>">
    <a href="<?= $tautan ?>">
        <div class="kartu-gambar"><?= gambar_mobil($m) ?></div>
        <div class="kartu-isi">
            <h3><?= e($m['nama']) ?></h3>
            <p class="redup"><?= e($m['tipe']) ?>, <?= $m['kursi'] ?> kursi, <?= strtolower(e($m['transmisi'])) ?></p>
            <p class="harga"><strong><?= rupiah($m['harga']) ?></strong> per hari</p>
        </div>
    </a>
</li>
