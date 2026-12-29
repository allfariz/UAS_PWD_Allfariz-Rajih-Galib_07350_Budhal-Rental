<?php
// Daftar mobil. Tanggal disaring oleh PHP (butuh database),
// sedangkan nama, tipe, transmisi, dan urutan harga disaring oleh JavaScript.
require 'inc/fungsi.php';
require 'inc/gambar_mobil.php';
batalkan_kedaluwarsa();
 
$mulai   = param('mulai');
$selesai = param('selesai');
$rentang = [];
$salah   = '';
 
if ($mulai !== '' || $selesai !== '') {
    $salah = cek_rentang($mulai, $selesai);
    if ($salah === '') {
        $rentang = ['mulai' => $mulai, 'selesai' => $selesai];
    }
}
 
if ($rentang) {
    // Ambil mobil yang TIDAK punya pesanan bentrok pada rentang tanggal itu.
    $cari = $db->prepare("SELECT * FROM mobil WHERE aktif = 1 AND id NOT IN (
                              SELECT mobil_id FROM pesanan
                              WHERE status IN ('Menunggu bayar','Dicek','Disetujui')
                                AND tgl_mulai <= ? AND tgl_selesai >= ?
                          ) ORDER BY harga");
    $cari->execute([$selesai, $mulai]);
    $mobil = $cari->fetchAll();
} else {
    $mobil = $db->query('SELECT * FROM mobil WHERE aktif = 1 ORDER BY harga')->fetchAll();
}
$tipe_ada = array_unique(array_column($mobil, 'tipe'));
 
$judul = 'Daftar mobil';
require 'inc/header.php';
?>
<section class="wadah bagian">
    <h1><?= $rentang ? 'Kosong ' . tanggal($mulai) . ' sampai ' . tanggal($selesai) : 'Daftar mobil' ?></h1>
 
    <form class="cari-tanggal cari-terang" method="get" data-rentang>
        <label>Tanggal ambil
            <input type="date" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= e($mulai) ?>" required>
        </label>
        <label>Tanggal kembali
            <input type="date" name="selesai" min="<?= date('Y-m-d') ?>" value="<?= e($selesai) ?>" required>
        </label>
        <button class="tombol" type="submit">Cek tanggal</button>
        <?php if ($rentang): ?><a class="hapus-saring" href="mobil.php">Hapus tanggal</a><?php endif ?>
    </form>
    <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
 
    <div class="saring" id="saring">
        <label>Cari nama <input type="search" id="saring-nama" placeholder="Misalnya Avanza"></label>
        <label>Tipe
            <select id="saring-tipe">
                <option value="">Semua tipe</option>
                <?php foreach ($tipe_ada as $t): ?><option><?= e($t) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Transmisi
            <select id="saring-transmisi"><option value="">Semua</option><option>Manual</option><option>Matic</option></select>
        </label>
        <label>Urutkan
            <select id="saring-urut"><option value="murah">Harga termurah</option><option value="mahal">Harga termahal</option></select>
        </label>
    </div>
 
    <p class="redup" id="jumlah-mobil" role="status"><?= count($mobil) ?> mobil</p>
    <ul class="kisi" id="daftar-mobil">
        <?php foreach ($mobil as $m) require 'inc/kartu_mobil.php' ?>
    </ul>
    <div class="kosong" id="saran" hidden>
        <p id="saran-teks" role="status"></p>
        <div class="aksi" id="saran-pilihan"></div>
    </div>
    <p class="kosong" id="tidak-ada" <?= $mobil ? 'hidden' : '' ?>>Tidak ada mobil yang cocok. Coba ganti tanggal atau longgarkan saringannya.</p>
</section>
<?php require 'inc/footer.php' ?>
 