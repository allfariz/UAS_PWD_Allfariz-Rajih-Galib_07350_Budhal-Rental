<?php
require 'inc/fungsi.php';
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $nama  = isian('nama');
    $email = isian('email');
    $isi   = isian('isi');

    if ($nama === '' || mb_strlen($nama) > 80) {
        $salah = 'Isi nama, paling panjang 80 huruf.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $salah = 'Alamat email belum benar.';
    } elseif (mb_strlen($isi) < 10 || mb_strlen($isi) > 2000) {
        $salah = 'Tulis pesan antara 10 sampai 2.000 huruf.';
    } else {
        $db->prepare('INSERT INTO pesan_kontak (nama, email, isi) VALUES (?, ?, ?)')->execute([$nama, $email, $isi]);
        kilat('Pesan terkirim. Kami balas lewat email.');
        alihkan('kontak.php');
    }
}
$judul = 'Kontak';
require 'inc/header.php';
?>
<section class="wadah bagian dua-kolom">
    <div>
        <h1>Kontak</h1>
        <p class="paragraf">Ada pertanyaan soal mobil, rute, atau sewa mingguan? Tulis di sini atau hubungi kami langsung.</p>
        <dl class="spek spek-tegak">
            <div><dt>Telepon</dt><dd><?= TELEPON ?></dd></div>
            <div><dt>Email</dt><dd><?= EMAIL_USAHA ?></dd></div>
            <div><dt>Garasi</dt><dd><?= ALAMAT_USAHA ?></dd></div>
        </dl>
    </div>
    <form class="panel" method="post">
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <label>Nama <input name="nama" maxlength="80" required value="<?= e(isian('nama') ?: ($saya['nama'] ?? '')) ?>"></label>
        <label>Email <input type="email" name="email" maxlength="120" required value="<?= e(isian('email') ?: ($saya['email'] ?? '')) ?>"></label>
        <label>Pesan <textarea name="isi" rows="6" minlength="10" maxlength="2000" required><?= e(isian('isi')) ?></textarea></label>
        <button class="tombol" type="submit">Kirim pesan</button>
    </form>
</section>
<?php require 'inc/footer.php' ?>
