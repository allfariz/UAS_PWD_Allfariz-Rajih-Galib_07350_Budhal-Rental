<?php
// Rincian satu pesanan milik pelanggan: lihat status, bayar, atau batalkan.
require 'inc/fungsi.php';
wajib_masuk();
batalkan_kedaluwarsa();

// Syarat pengguna_id penting: orang lain tidak bisa membuka pesanan ini walau tahu kodenya.
$cari = $db->prepare('SELECT p.*, m.nama AS mobil, m.plat FROM pesanan p JOIN mobil m ON m.id = p.mobil_id
                      WHERE p.kode = ? AND p.pengguna_id = ?');
$cari->execute([param('kode'), pengguna()['id']]);
$p = $cari->fetch() ?: halaman_404('Pesanan ini tidak ada di akunmu.');
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    if ($p['status'] !== 'Menunggu bayar') {
        kilat('Pesanan ini sudah tidak bisa diubah.', 'gagal');
        alihkan('pesanan.php?kode=' . $p['kode']);
    }

    if (isian('aksi') === 'batal') {
        $db->prepare("UPDATE pesanan SET status = 'Batal', pesan_admin = 'Dibatalkan oleh pelanggan.'
                      WHERE id = ? AND status = 'Menunggu bayar'")->execute([$p['id']]);
        kilat('Pesanan dibatalkan.');
        alihkan('riwayat.php');
    }

    $nama = isian('nama_pengirim');
    $bank = isian('bank_pengirim');
    if ($nama === '' || $bank === '' || mb_strlen($nama) > 80 || mb_strlen($bank) > 40) {
        $salah = 'Isi nama pengirim dan bank.';
    } else {
        $bukti = simpan_gambar($_FILES['bukti'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'bukti');
        if ($bukti === null) {
            $salah = 'Bukti harus berupa gambar JPG, PNG, atau WebP, paling besar 2 MB.';
        } else {
            hapus_gambar($p['bukti'], 'bukti'); // buang bukti lama kalau sebelumnya ditolak
            $db->prepare("UPDATE pesanan SET status = 'Dicek', nama_pengirim = ?, bank_pengirim = ?, bukti = ?, pesan_admin = ''
                          WHERE id = ?")->execute([$nama, $bank, $bukti, $p['id']]);
            kilat('Bukti terkirim. Admin akan mengeceknya.');
            alihkan('pesanan.php?kode=' . $p['kode']);
        }
    }
}

$penjelasan = [
    'Menunggu bayar' => 'Transfer sebelum ' . tanggal($p['batas_bayar']) . ' pukul ' . date('H.i', strtotime($p['batas_bayar'])) . '. Lewat dari itu pesanan batal otomatis.',
    'Dicek'          => 'Bukti transfermu sedang dicek admin.',
    'Disetujui'      => 'Pembayaran diterima. Tunjukkan kode ini dan KTP saat mengambil mobil.',
    'Selesai'        => 'Penyewaan sudah selesai. Terima kasih!',
    'Batal'          => 'Pesanan ini tidak dilanjutkan.',
][$p['status']];

$judul = 'Pesanan ' . $p['kode'];
require 'inc/header.php';
?>
<section class="wadah bagian dua-kolom">
    <div>
        <h1><?= e($p['kode']) ?></h1>
        <p><?= label_status($p['status']) ?></p>
        <p><?= e($penjelasan) ?></p>
        <?php if ($p['pesan_admin'] !== ''): ?><p class="kilat kilat-info">Catatan: <?= e($p['pesan_admin']) ?></p><?php endif ?>
        <table class="rincian">
            <tr><th scope="row">Penyewa</th><td><?= e($saya['nama']) ?></td></tr>
            <tr><th scope="row">Mobil</th><td><?= e($p['mobil']) ?> (<?= e($p['plat']) ?>)</td></tr>
            <tr><th scope="row">Tanggal</th><td><?= tanggal($p['tgl_mulai']) ?> sampai <?= tanggal($p['tgl_selesai']) ?></td></tr>
            <tr><th scope="row">Lama</th><td><?= $p['lama_hari'] ?> hari</td></tr>
            <tr><th scope="row">Sopir</th><td><?= $p['dengan_sopir'] ? 'Ya' : 'Tidak' ?></td></tr>
            <?php if ($p['catatan'] !== ''): ?><tr><th scope="row">Catatan</th><td><?= e($p['catatan']) ?></td></tr><?php endif ?>
            <tr class="total"><th scope="row">Total</th><td><?= rupiah($p['total']) ?></td></tr>
        </table>
        <div class="aksi">
            <a href="riwayat.php">Semua pesanan</a>
            <button class="tombol tombol-garis tombol-kecil" type="button" data-cetak>Cetak</button>
            <?php if ($p['status'] === 'Menunggu bayar'): ?>
                <form method="post" data-tanya="Batalkan pesanan ini?">
                    <?= token_form() ?>
                    <button class="tombol tombol-bahaya tombol-kecil" name="aksi" value="batal">Batalkan</button>
                </form>
            <?php endif ?>
        </div>
    </div>

    <?php if ($p['status'] === 'Menunggu bayar'): ?>
        <form class="panel sembunyi-cetak" method="post" enctype="multipart/form-data">
            <h2>Bayar pesanan</h2>
            <p>Transfer <strong><?= rupiah($p['total']) ?></strong> ke <strong><?= REKENING ?></strong>, lalu unggah buktinya.</p>
            <?= token_form() ?>
            <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
            <label>Nama pengirim <input name="nama_pengirim" maxlength="80" required value="<?= e(isian('nama_pengirim') ?: $saya['nama']) ?>"></label>
            <label>Bank atau dompet digital <input name="bank_pengirim" maxlength="40" required placeholder="Misalnya BCA" value="<?= e(isian('bank_pengirim')) ?>"></label>
            <label>Bukti transfer <input type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required>
                <span class="petunjuk">JPG, PNG, atau WebP, paling besar 2 MB.</span></label>
            <img class="pratinjau" id="pratinjau" alt="Pratinjau gambar" hidden>
            <button class="tombol tombol-penuh" type="submit">Kirim bukti</button>
        </form>
    <?php elseif ($p['bukti']): ?>
        <div class="panel sembunyi-cetak">
            <h2>Bukti transfer</h2>
            <p class="redup"><?= e($p['nama_pengirim']) ?>, <?= e($p['bank_pengirim']) ?></p>
            <img class="bukti" src="bukti.php?kode=<?= e($p['kode']) ?>" alt="Bukti transfer">
        </div>
    <?php endif ?>
</section>
<?php require 'inc/footer.php' ?>
