<?php
require 'inc/fungsi.php';
require 'inc/gambar_mobil.php';

$mobil   = $db->query('SELECT * FROM mobil WHERE aktif = 1 ORDER BY harga LIMIT 6')->fetchAll();
$parade  = $db->query('SELECT * FROM mobil WHERE aktif = 1 AND foto IS NULL ORDER BY RAND() LIMIT 3')->fetchAll();
$artikel = $db->query('SELECT id, judul, dibuat FROM artikel ORDER BY dibuat DESC LIMIT 3')->fetchAll();
$besok   = date('Y-m-d', strtotime('+1 day'));

require 'inc/header.php';
?>
<section class="hero">
    <div class="wadah">
        <div class="rambu">
            <h1>Mau budhal kapan?</h1>
            <p>Pilih tanggalnya, kami tunjukkan mobil yang masih kosong di Semarang.</p>
            <form class="cari-tanggal" action="mobil.php" method="get" data-rentang>
                <label>Tanggal ambil
                    <input type="date" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= $besok ?>" required>
                </label>
                <label>Tanggal kembali
                    <input type="date" name="selesai" min="<?= $besok ?>" value="<?= $besok ?>" required>
                </label>
                <button class="tombol tombol-kuning" type="submit">Cari mobil</button>
            </form>
        </div>
    </div>
    <div class="jalan" aria-hidden="true">
        <div class="jalan-mobil">
            <?php foreach ($parade as $m) echo gambar_mobil($m) ?>
        </div>
    </div>
</section>

<section class="wadah bagian">
    <div class="judul-baris">
        <h2>Isi garasi kami</h2>
        <a href="mobil.php">Lihat semua mobil</a>
    </div>
    <ul class="kisi">
        <?php foreach ($mobil as $m) require 'inc/kartu_mobil.php' ?>
    </ul>
</section>

<section class="bagian bagian-hijau">
    <div class="wadah">
        <h2>Dari pesan sampai pegang kunci</h2>
        <ol class="langkah">
            <li><h3>Pilih mobil dan tanggal</h3><p>Kalender di tiap mobil menunjukkan hari yang sudah terisi. Harga dihitung langsung.</p></li>
            <li><h3>Transfer dan unggah bukti</h3><p>Mobil kami tahan selama 24 jam sambil menunggu pembayaranmu.</p></li>
            <li><h3>Ambil mobilnya</h3><p>Setelah admin menyetujui, tunjukkan kode pesanan dan KTP di garasi.</p></li>
        </ol>
    </div>
</section>

<?php if ($artikel): ?>
<section class="wadah bagian">
    <div class="judul-baris">
        <h2>Bacaan sebelum jalan</h2>
        <a href="artikel.php">Semua artikel</a>
    </div>
    <ul class="daftar-artikel">
        <?php foreach ($artikel as $a): ?>
            <li><a href="artikel.php?id=<?= $a['id'] ?>"><?= e($a['judul']) ?></a><time><?= tanggal($a['dibuat']) ?></time></li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>
<?php require 'inc/footer.php' ?>
