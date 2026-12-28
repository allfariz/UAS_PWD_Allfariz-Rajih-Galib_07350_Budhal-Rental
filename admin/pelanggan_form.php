<?php
$akar = '../';
require '../inc/fungsi.php';
wajib_admin();

$id = (int) param('id');
$p = ['nama' => '', 'email' => '', 'no_hp' => '', 'alamat' => ''];
if ($id) {
    $cari = $db->prepare("SELECT * FROM pengguna WHERE id = ? AND peran = 'pelanggan'");
    $cari->execute([$id]);
    $p = $cari->fetch() ?: halaman_404('Pelanggan ini sudah tidak ada.');
}
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    foreach (['nama', 'email', 'no_hp', 'alamat'] as $kolom) {
        $p[$kolom] = isian($kolom);
    }
    $password = (string) ($_POST['password'] ?? '');
    $salah = cek_data_pengguna($p['nama'], $p['email'], $p['no_hp'], $p['alamat'], $id);

    // Saat menambah, password wajib. Saat mengubah, kosong berarti tidak diganti.
    if ($salah === '' && ($password !== '' || !$id) && strlen($password) < 8) {
        $salah = 'Password paling sedikit 8 karakter.';
    }
    if ($salah === '') {
        $data = [$p['nama'], $p['email'], $p['no_hp'], $p['alamat']];
        if (!$id) {
            $db->prepare('INSERT INTO pengguna (nama, email, no_hp, alamat, password) VALUES (?, ?, ?, ?, ?)')
               ->execute([...$data, password_hash($password, PASSWORD_DEFAULT)]);
        } else {
            $db->prepare('UPDATE pengguna SET nama = ?, email = ?, no_hp = ?, alamat = ? WHERE id = ?')->execute([...$data, $id]);
            if ($password !== '') {
                $db->prepare('UPDATE pengguna SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        }
        kilat('Data pelanggan tersimpan.');
        alihkan('pelanggan.php');
    }
}
$judul = $id ? 'Ubah pelanggan' : 'Tambah pelanggan';
require 'menu.php';
?>
<section class="wadah bagian">
    <h1><?= $judul ?></h1>
    <form class="panel" method="post">
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <div class="dua-isian">
            <label>Nama lengkap <input name="nama" maxlength="80" required value="<?= e($p['nama']) ?>"></label>
            <label>Email <input type="email" name="email" maxlength="120" required value="<?= e($p['email']) ?>"></label>
            <label>Nomor HP <input type="tel" name="no_hp" required value="<?= e($p['no_hp']) ?>"></label>
            <label>Alamat <input name="alamat" maxlength="255" required value="<?= e($p['alamat']) ?>"></label>
        </div>
        <label>Password <input type="password" name="password" minlength="8" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
            <span class="petunjuk"><?= $id ? 'Kosongkan kalau tidak ingin mengganti.' : 'Paling sedikit 8 karakter.' ?></span></label>
        <div class="aksi"><button class="tombol" type="submit">Simpan pelanggan</button><a href="pelanggan.php">Batal</a></div>
    </form>
</section>
<?php require '../inc/footer.php' ?>
