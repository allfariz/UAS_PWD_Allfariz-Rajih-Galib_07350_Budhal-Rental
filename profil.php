<?php
require 'inc/fungsi.php';
wajib_masuk();
$p = pengguna();
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $salah = cek_data_pengguna(isian('nama'), isian('email'), isian('no_hp'), isian('alamat'), $p['id']);
    $baru  = (string) ($_POST['password_baru'] ?? '');

    // Password hanya diganti kalau kolomnya diisi.
    if ($salah === '' && $baru !== '') {
        if (strlen($baru) < 8) {
            $salah = 'Password baru paling sedikit 8 karakter.';
        } elseif (!password_verify((string) ($_POST['password_lama'] ?? ''), $p['password'])) {
            $salah = 'Password lama salah.';
        }
    }
    if ($salah === '') {
        $hash = $baru === '' ? $p['password'] : password_hash($baru, PASSWORD_DEFAULT);
        $db->prepare('UPDATE pengguna SET nama = ?, email = ?, no_hp = ?, alamat = ?, password = ? WHERE id = ?')
           ->execute([isian('nama'), isian('email'), isian('no_hp'), isian('alamat'), $hash, $p['id']]);
        kilat('Profil tersimpan.');
        alihkan('profil.php');
    }
    $p = array_merge($p, ['nama' => isian('nama'), 'email' => isian('email'), 'no_hp' => isian('no_hp'), 'alamat' => isian('alamat')]);
}
$judul = 'Profil';
require 'inc/header.php';
?>
<section class="wadah bagian">
    <form class="panel panel-sempit" method="post">
        <h1>Profil</h1>
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <label>Nama lengkap <input name="nama" maxlength="80" required value="<?= e($p['nama']) ?>"></label>
        <label>Email <input type="email" name="email" maxlength="120" required value="<?= e($p['email']) ?>"></label>
        <label>Nomor HP <input type="tel" name="no_hp" required value="<?= e($p['no_hp']) ?>"></label>
        <label>Alamat <input name="alamat" maxlength="255" required value="<?= e($p['alamat']) ?>"></label>
        <h2>Ganti password</h2>
        <p class="redup">Kosongkan kalau tidak ingin mengganti.</p>
        <label>Password lama <input type="password" name="password_lama" autocomplete="current-password"></label>
        <label>Password baru <input type="password" name="password_baru" minlength="8" autocomplete="new-password"></label>
        <button class="tombol tombol-penuh" type="submit">Simpan profil</button>
    </form>
</section>
<?php require 'inc/footer.php' ?>
