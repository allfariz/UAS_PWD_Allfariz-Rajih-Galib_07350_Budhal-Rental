<?php
// Hanya lewat tombol (POST), supaya tautan dari situs lain tidak bisa mengeluarkan pengguna.
require 'inc/fungsi.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $_SESSION = [];
    session_regenerate_id(true);
    kilat('Kamu sudah keluar.');
}
alihkan('index.php');
