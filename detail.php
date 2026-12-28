<?php
require 'inc/fungsi.php';
require 'inc/gambar_mobil.php';
batalkan_kedaluwarsa();

$cari = $db->prepare('SELECT * FROM mobil WHERE id = ? AND aktif = 1');
$cari->execute([(int) param('id')]);
$m = $cari->fetch() ?: halaman_404('Mobil ini tidak ada atau sedang tidak disewakan.');

// Rentang tanggal yang sudah dipesan, dikirim ke JavaScript untuk mewarnai kalender.
$cari = $db->prepare("SELECT tgl_mulai AS mulai, tgl_selesai AS selesai FROM pesanan
                      WHERE mobil_id = ? AND tgl_selesai >= CURDATE()
                        AND status IN ('Menunggu bayar','Dicek','Disetujui')");
$cari->execute([$m['id']]);
$terisi = $cari->fetchAll();

$judul = $m['nama'];
require 'inc/header.php';
?>
<article class="wadah bagian detail">
    <div class="detail-utama">
        <div class="detail-gambar"><?= gambar_mobil($m) ?></div>
        <h1><?= e($m['nama']) ?></h1>
        <p class="plat"><?= e($m['plat']) ?></p>
        <p class="paragraf"><?= nl2br(e($m['deskripsi'])) ?></p>
        <dl class="spek">
            <div><dt>Tipe</dt><dd><?= e($m['tipe']) ?></dd></div>
            <div><dt>Transmisi</dt><dd><?= e($m['transmisi']) ?></dd></div>
            <div><dt>Kursi</dt><dd><?= $m['kursi'] ?></dd></div>
            <div><dt>Tahun</dt><dd><?= $m['tahun'] ?></dd></div>
            <div><dt>Bahan bakar</dt><dd><?= e($m['bahan_bakar']) ?></dd></div>
        </dl>
        <section class="kalender" id="kalender" data-terisi="<?= e(json_encode($terisi)) ?>" data-hari-ini="<?= date('Y-m-d') ?>">
            <div class="kalender-kepala">
                <h2 id="kalender-judul">Ketersediaan</h2>
                <button type="button" id="bulan-lalu" aria-label="Bulan sebelumnya">&larr;</button>
                <button type="button" id="bulan-depan" aria-label="Bulan berikutnya">&rarr;</button>
            </div>
            <div class="kalender-hari" id="kalender-hari"></div>
            <p class="redup"><span class="contoh-terisi"></span> Sudah dipesan <span class="contoh-pilih"></span> Pilihanmu</p>
        </section>
    </div>

    <form class="panel hitung" id="form-hitung" action="pesan.php" method="get" data-rentang
          data-harga="<?= $m['harga'] ?>" data-sopir="<?= BIAYA_SOPIR ?>" data-maks="<?= MAKS_HARI ?>">
        <p class="harga harga-besar"><strong><?= rupiah($m['harga']) ?></strong> per hari</p>
        <input type="hidden" name="id" value="<?= $m['id'] ?>">
        <label>Tanggal ambil
            <input type="date" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= e(param('mulai')) ?>" required>
        </label>
        <label>Tanggal kembali
            <input type="date" name="selesai" min="<?= date('Y-m-d') ?>" value="<?= e(param('selesai')) ?>" required>
        </label>
        <label class="centang">
            <input type="checkbox" name="sopir" value="1"> Pakai sopir (+<?= rupiah(BIAYA_SOPIR) ?> per hari)
        </label>
        <p class="hasil-hitung" id="hasil-hitung" role="status">Pilih tanggal untuk melihat total.</p>
        <button class="tombol tombol-penuh" type="submit">Lanjut pesan</button>
    </form>
</article>
<?php require 'inc/footer.php' ?>
