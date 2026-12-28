<?php
// Tanpa ?kode= menampilkan semua pesanan, dengan ?kode= menampilkan satu pesanan dan tombol keputusannya.
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();
batalkan_kedaluwarsa();

$kode = param('kode');
$gabung = 'SELECT p.*, m.nama AS mobil, m.plat, u.nama AS pelanggan, u.no_hp, u.email
           FROM pesanan p JOIN mobil m ON m.id = p.mobil_id JOIN pengguna u ON u.id = p.pengguna_id';

if ($kode !== '') {
    $cari = $db->prepare("$gabung WHERE p.kode = ?");
    $cari->execute([$kode]);
    $p = $cari->fetch() ?: halaman_404('Pesanan ini tidak ada.');

    // Aksi yang boleh dilakukan tergantung status sekarang.
    $aksi_boleh = [
        'Menunggu bayar' => ['batal'],
        'Dicek'          => ['setujui', 'tolak', 'batal'],
        'Disetujui'      => ['selesai', 'batal'],
        'Selesai'        => [],
        'Batal'          => [],
    ][$p['status']];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_token();
        $aksi = isian('aksi');
        if (!in_array($aksi, $aksi_boleh, true)) {
            kilat('Status pesanan sudah berubah. Cek lagi sebelum melanjutkan.', 'gagal');
        } else {
            $status_baru = ['setujui' => 'Disetujui', 'tolak' => 'Menunggu bayar', 'selesai' => 'Selesai', 'batal' => 'Batal'][$aksi];
            // Kalau bukti ditolak, pelanggan mendapat waktu 24 jam lagi untuk mengunggah ulang.
            $batas = $aksi === 'tolak' ? 'NOW() + INTERVAL 24 HOUR' : 'batas_bayar';
            $db->prepare("UPDATE pesanan SET status = ?, pesan_admin = ?, batas_bayar = $batas WHERE id = ?")
               ->execute([$status_baru, mb_substr(isian('pesan_admin'), 0, 255), $p['id']]);
            kilat("Status pesanan menjadi: $status_baru.");
        }
        alihkan('pesanan.php?kode=' . $p['kode']);
    }
    $judul = 'Pesanan ' . $p['kode'];
} else {
    $semua_status = ['Menunggu bayar', 'Dicek', 'Disetujui', 'Selesai', 'Batal'];
    $pilih = in_array(param('status'), $semua_status, true) ? param('status') : '';
    $cari = $db->prepare("$gabung WHERE (? = '' OR p.status = ?) ORDER BY p.dibuat DESC");
    $cari->execute([$pilih, $pilih]);
    $semua = $cari->fetchAll();
    $judul = 'Kelola pesanan';
}
require 'menu.php';
?>
<?php if ($kode !== ''): ?>
<section class="wadah bagian dua-kolom">
    <div>
        <h1><?= e($p['kode']) ?></h1>
        <p><?= label_status($p['status']) ?></p>
        <?php if ($p['pesan_admin'] !== ''): ?><p class="kilat kilat-info">Catatan: <?= e($p['pesan_admin']) ?></p><?php endif ?>
        <table class="rincian">
            <tr><th scope="row">Pelanggan</th><td><?= e($p['pelanggan']) ?></td></tr>
            <tr><th scope="row">Kontak</th><td><?= e($p['no_hp']) ?><br><?= e($p['email']) ?></td></tr>
            <tr><th scope="row">Mobil</th><td><?= e($p['mobil']) ?> (<?= e($p['plat']) ?>)</td></tr>
            <tr><th scope="row">Tanggal</th><td><?= tanggal($p['tgl_mulai']) ?> sampai <?= tanggal($p['tgl_selesai']) ?></td></tr>
            <tr><th scope="row">Lama</th><td><?= $p['lama_hari'] ?> hari, <?= $p['dengan_sopir'] ? 'pakai sopir' : 'lepas kunci' ?></td></tr>
            <?php if ($p['catatan'] !== ''): ?><tr><th scope="row">Catatan pelanggan</th><td><?= e($p['catatan']) ?></td></tr><?php endif ?>
            <tr class="total"><th scope="row">Total</th><td><?= rupiah($p['total']) ?></td></tr>
        </table>
        <a href="pesanan.php">Semua pesanan</a>
    </div>
    <div>
        <?php if ($p['nama_pengirim']): ?>
            <div class="panel">
                <h2>Pembayaran</h2>
                <p>Dari <?= e($p['nama_pengirim']) ?>, <?= e($p['bank_pengirim']) ?></p>
                <?php if ($p['bukti']): ?>
                    <a href="../bukti.php?kode=<?= e($p['kode']) ?>" target="_blank"><img class="bukti" src="../bukti.php?kode=<?= e($p['kode']) ?>" alt="Bukti transfer, buka ukuran penuh"></a>
                <?php else: ?><p class="redup">Tidak ada gambar bukti.</p><?php endif ?>
            </div><br>
        <?php endif ?>
        <?php if ($aksi_boleh): ?>
            <form class="panel" method="post">
                <?= token_form() ?>
                <label>Catatan untuk pelanggan (boleh kosong) <input name="pesan_admin" maxlength="255" placeholder="Misalnya: bukti buram, unggah ulang ya"></label>
                <div class="aksi">
                    <?php if (in_array('setujui', $aksi_boleh)): ?><button class="tombol" name="aksi" value="setujui">Setujui</button><?php endif ?>
                    <?php if (in_array('tolak', $aksi_boleh)): ?><button class="tombol tombol-garis" name="aksi" value="tolak">Minta bukti ulang</button><?php endif ?>
                    <?php if (in_array('selesai', $aksi_boleh)): ?><button class="tombol" name="aksi" value="selesai">Mobil sudah kembali</button><?php endif ?>
                    <button class="tombol tombol-bahaya" name="aksi" value="batal">Batalkan pesanan</button>
                </div>
            </form>
        <?php endif ?>
    </div>
</section>
<?php else: ?>
<section class="wadah bagian">
    <h1>Pesanan</h1>
    <nav class="tab" aria-label="Saring status">
        <a href="pesanan.php"<?= $pilih === '' ? ' aria-current="page"' : '' ?>>Semua</a>
        <?php foreach ($semua_status as $s): ?>
            <a href="pesanan.php?status=<?= urlencode($s) ?>"<?= $pilih === $s ? ' aria-current="page"' : '' ?>><?= $s ?></a>
        <?php endforeach ?>
    </nav>
    <?php if ($semua): ?>
    <div class="gulir">
        <table class="tabel">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Mobil</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($semua as $p): ?>
                <tr>
                    <td><?= e($p['kode']) ?></td>
                    <td><?= e($p['pelanggan']) ?></td>
                    <td><?= e($p['mobil']) ?></td>
                    <td><?= tanggal($p['tgl_mulai']) ?>, <?= $p['lama_hari'] ?> hari</td>
                    <td><?= rupiah($p['total']) ?></td>
                    <td><?= label_status($p['status']) ?></td>
                    <td><a href="pesanan.php?kode=<?= e($p['kode']) ?>">Buka</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><p class="redup">Tidak ada pesanan di sini.</p><?php endif ?>
</section>
<?php endif ?>
<?php require '../inc/footer.php' ?>
