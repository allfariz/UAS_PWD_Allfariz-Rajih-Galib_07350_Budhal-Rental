<?php
// Langkah konfirmasi: GET menampilkan ringkasan, POST menyimpan pesanan.
require 'inc/fungsi.php';
require 'inc/gambar_mobil.php';
wajib_masuk();
batalkan_kedaluwarsa();

$id      = (int) param('id');
$mulai   = param('mulai');
$selesai = param('selesai');
$sopir   = param('sopir') === '1';

$cari = $db->prepare('SELECT * FROM mobil WHERE id = ? AND aktif = 1');
$cari->execute([$id]);
$m = $cari->fetch() ?: halaman_404('Mobil ini tidak ada atau sedang tidak disewakan.');

// JavaScript di halaman detail sudah mengecek tanggal, tetapi JavaScript bisa dimatikan.
// Karena itu PHP wajib mengecek ulang.
$kembali = 'detail.php?' . http_build_query(['id' => $id, 'mulai' => $mulai, 'selesai' => $selesai]);
$salah = cek_rentang($mulai, $selesai);
if ($salah === '' && !mobil_kosong($id, $mulai, $selesai)) {
    $salah = 'Mobil ini sudah dipesan orang lain di tanggal itu. Pilih tanggal lain.';
}
if ($salah !== '') {
    kilat($salah, 'gagal');
    alihkan($kembali);
}

$lama  = lama_hari($mulai, $selesai);
$total = hitung_total($m['harga'], $lama, $sopir); // harga dari database, bukan dari form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $kode = 'BDL-' . strtoupper(bin2hex(random_bytes(3)));

    // Transaksi + FOR UPDATE: kalau dua orang menekan tombol bersamaan,
    // yang kedua menunggu yang pertama selesai, jadi satu mobil tidak terpesan ganda.
    $db->beginTransaction();
    $db->prepare('SELECT id FROM mobil WHERE id = ? FOR UPDATE')->execute([$id]);
    if (!mobil_kosong($id, $mulai, $selesai)) {
        $db->rollBack();
        kilat('Mobil ini baru saja dipesan orang lain di tanggal itu. Pilih tanggal lain.', 'gagal');
        alihkan($kembali);
    }
    $db->prepare('INSERT INTO pesanan
                    (kode, pengguna_id, mobil_id, tgl_mulai, tgl_selesai, lama_hari, dengan_sopir, total, catatan, batas_bayar)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() + INTERVAL 24 HOUR)')
       ->execute([$kode, pengguna()['id'], $id, $mulai, $selesai, $lama, (int) $sopir, $total, mb_substr(isian('catatan'), 0, 255)]);
    $db->commit();

    kilat('Pesanan dibuat. Tinggal bayar supaya bisa kami proses.');
    alihkan('pesanan.php?kode=' . $kode);
}
$judul = 'Konfirmasi pesanan';
require 'inc/header.php';
?>
<section class="wadah bagian dua-kolom">
    <div>
        <h1>Cek dulu pesananmu</h1>
        <div class="detail-gambar"><?= gambar_mobil($m) ?></div>
    </div>
    <form class="panel" method="post">
        <?= token_form() ?>
        <table class="rincian">
            <tr><th scope="row">Mobil</th><td><?= e($m['nama']) ?></td></tr>
            <tr><th scope="row">Tanggal</th><td><?= tanggal($mulai) ?> sampai <?= tanggal($selesai) ?></td></tr>
            <tr><th scope="row">Lama</th><td><?= $lama ?> hari</td></tr>
            <tr><th scope="row">Sewa mobil</th><td><?= rupiah($m['harga']) ?> x <?= $lama ?></td></tr>
            <?php if ($sopir): ?><tr><th scope="row">Sopir</th><td><?= rupiah(BIAYA_SOPIR) ?> x <?= $lama ?></td></tr><?php endif ?>
            <tr class="total"><th scope="row">Total</th><td><?= rupiah($total) ?></td></tr>
        </table>
        <label>Catatan (boleh kosong)
            <textarea name="catatan" rows="3" maxlength="255" placeholder="Misalnya: ambil jam 7 pagi"></textarea>
        </label>
        <div class="aksi">
            <button class="tombol" type="submit">Buat pesanan</button>
            <a href="<?= e($kembali) ?>">Ubah tanggal</a>
        </div>
    </form>
</section>
<?php require 'inc/footer.php' ?>
