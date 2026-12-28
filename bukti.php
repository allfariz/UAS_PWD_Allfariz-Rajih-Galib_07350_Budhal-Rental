<?php
// Mengirim gambar bukti transfer, hanya ke pemilik pesanan atau admin.
require 'inc/fungsi.php';
wajib_masuk();

$cari = $db->prepare('SELECT bukti, pengguna_id FROM pesanan WHERE kode = ?');
$cari->execute([param('kode')]);
$p = $cari->fetch();
$lokasi = __DIR__ . '/uploads/bukti/' . ($p['bukti'] ?? '');

if (!$p || !$p['bukti'] || !is_file($lokasi) || ($p['pengguna_id'] !== pengguna()['id'] && !adalah_admin())) {
    halaman_404('Bukti transfer tidak ditemukan.');
}
header('Content-Type: ' . mime_content_type($lokasi));
header('X-Content-Type-Options: nosniff');
readfile($lokasi);
