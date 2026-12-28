<?php
// Satu form untuk dua keperluan: tanpa ?id= berarti tambah (Create), dengan ?id= berarti ubah (Update).
$akar = '../';
require '../inc/fungsi.php';
require '../inc/gambar_mobil.php';
wajib_admin();

$pilihan = [
    'tipe'        => ['City Car', 'Sedan', 'MPV', 'SUV', 'Minibus', 'Pikap'],
    'transmisi'   => ['Manual', 'Matic'],
    'bahan_bakar' => ['Bensin', 'Solar', 'Listrik'],
];
$id = (int) param('id');
$m = ['nama' => '', 'plat' => '', 'tipe' => 'MPV', 'transmisi' => 'Manual', 'kursi' => 7, 'tahun' => date('Y'),
      'bahan_bakar' => 'Bensin', 'harga' => '', 'warna' => '#c9ced3', 'foto' => null, 'deskripsi' => '', 'aktif' => 1];
if ($id) {
    $cari = $db->prepare('SELECT * FROM mobil WHERE id = ?');
    $cari->execute([$id]);
    $m = $cari->fetch() ?: halaman_404('Mobil ini sudah tidak ada.');
}
$salah = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    foreach (['nama', 'plat', 'tipe', 'transmisi', 'kursi', 'tahun', 'bahan_bakar', 'harga', 'warna', 'deskripsi'] as $kolom) {
        $m[$kolom] = isian($kolom);
    }
    $m['plat']  = strtoupper($m['plat']);
    $m['aktif'] = isian('aktif') === '1' ? 1 : 0;

    $cari = $db->prepare('SELECT COUNT(*) FROM mobil WHERE plat = ? AND id <> ?');
    $cari->execute([$m['plat'], $id]);
    $angka_antara = fn($nilai, $min, $maks) => filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $maks]]) !== false;

    if ($m['nama'] === '' || mb_strlen($m['nama']) > 80 || $m['deskripsi'] === '' || mb_strlen($m['deskripsi']) > 2000) {
        $salah = 'Isi nama dan deskripsi mobil.';
    } elseif (!preg_match('/^[A-Z]{1,2} [0-9]{1,4} [A-Z]{1,3}$/', $m['plat'])) {
        $salah = 'Tulis plat dengan spasi, misalnya H 1234 AB.';
    } elseif ($cari->fetchColumn() > 0) {
        $salah = 'Plat itu sudah dipakai mobil lain.';
    } elseif (!in_array($m['tipe'], $pilihan['tipe'], true) || !in_array($m['transmisi'], $pilihan['transmisi'], true)
           || !in_array($m['bahan_bakar'], $pilihan['bahan_bakar'], true) || !preg_match('/^#[0-9a-f]{6}$/i', $m['warna'])) {
        $salah = 'Ada pilihan yang tidak dikenal.';
    } elseif (!$angka_antara($m['kursi'], 1, 60) || !$angka_antara($m['tahun'], 1980, date('Y') + 1) || !$angka_antara($m['harga'], 10000, 50000000)) {
        $salah = 'Cek lagi kursi, tahun, dan harga. Harga ditulis angka saja, paling sedikit 10000.';
    }

    // Foto boleh kosong. Kalau diisi, simpan yang baru lalu hapus yang lama.
    $foto_lama = $m['foto'];
    if ($salah === '' && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $foto_baru = simpan_gambar($_FILES['foto'], 'mobil');
        if ($foto_baru === null) {
            $salah = 'Foto harus berupa gambar JPG, PNG, atau WebP, paling besar 2 MB.';
        } else {
            $m['foto'] = $foto_baru;
        }
    } elseif (isian('hapus_foto') === '1') {
        $m['foto'] = null;
    }

    if ($salah === '') {
        $data = [$m['nama'], $m['plat'], $m['tipe'], $m['transmisi'], $m['kursi'], $m['tahun'],
                 $m['bahan_bakar'], $m['harga'], $m['warna'], $m['foto'], $m['deskripsi'], $m['aktif']];
        if ($id) {
            $db->prepare('UPDATE mobil SET nama = ?, plat = ?, tipe = ?, transmisi = ?, kursi = ?, tahun = ?,
                          bahan_bakar = ?, harga = ?, warna = ?, foto = ?, deskripsi = ?, aktif = ? WHERE id = ?')
               ->execute([...$data, $id]);
        } else {
            $db->prepare('INSERT INTO mobil (nama, plat, tipe, transmisi, kursi, tahun, bahan_bakar, harga, warna, foto, deskripsi, aktif)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($data);
        }
        if ($foto_lama !== $m['foto']) {
            hapus_gambar($foto_lama, 'mobil');
        }
        kilat('Data mobil tersimpan.');
        alihkan('mobil.php');
    }
    $m['foto'] = $foto_lama;
}

$judul = $id ? 'Ubah mobil' : 'Tambah mobil';
require 'menu.php';

function pilih(string $nama, string $label, array $isi, string $terpilih): void
{
    echo "<label>$label <select name=\"$nama\">";
    foreach ($isi as $i) {
        echo '<option' . ($i === $terpilih ? ' selected' : '') . '>' . e($i) . '</option>';
    }
    echo '</select></label>';
}
?>
<section class="wadah bagian">
    <h1><?= $judul ?></h1>
    <form class="panel" method="post" enctype="multipart/form-data">
        <?= token_form() ?>
        <?php if ($salah): ?><p class="kilat kilat-gagal" role="alert"><?= e($salah) ?></p><?php endif ?>
        <div class="dua-isian">
            <label>Nama mobil <input name="nama" maxlength="80" required value="<?= e($m['nama']) ?>"></label>
            <label>Plat nomor <input name="plat" maxlength="12" required placeholder="H 1234 AB" value="<?= e($m['plat']) ?>"></label>
            <?php pilih('tipe', 'Tipe', $pilihan['tipe'], $m['tipe']) ?>
            <?php pilih('transmisi', 'Transmisi', $pilihan['transmisi'], $m['transmisi']) ?>
            <?php pilih('bahan_bakar', 'Bahan bakar', $pilihan['bahan_bakar'], $m['bahan_bakar']) ?>
            <label>Jumlah kursi <input type="number" name="kursi" min="1" max="60" required value="<?= e($m['kursi']) ?>"></label>
            <label>Tahun <input type="number" name="tahun" min="1980" max="<?= date('Y') + 1 ?>" required value="<?= e($m['tahun']) ?>"></label>
            <label>Harga per hari (Rp) <input type="number" name="harga" min="10000" max="50000000" required value="<?= e($m['harga']) ?>"></label>
        </div>
        <label>Deskripsi <textarea name="deskripsi" rows="4" maxlength="2000" required><?= e($m['deskripsi']) ?></textarea></label>
        <div class="dua-isian">
            <label>Foto <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                <span class="petunjuk">Boleh kosong. Tanpa foto, mobil tampil sebagai ilustrasi.</span></label>
            <label>Warna ilustrasi <input type="color" name="warna" value="<?= e($m['warna']) ?>"></label>
        </div>
        <img class="pratinjau" id="pratinjau" alt="Pratinjau foto" hidden>
        <?php if ($m['foto']): ?>
            <label class="centang"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto sekarang dan pakai ilustrasi</label>
        <?php endif ?>
        <label class="centang"><input type="checkbox" name="aktif" value="1" <?= $m['aktif'] ? 'checked' : '' ?>> Tampilkan ke pelanggan</label>
        <div class="aksi"><button class="tombol" type="submit">Simpan mobil</button><a href="mobil.php">Batal</a></div>
    </form>
</section>
<?php require '../inc/footer.php' ?>
