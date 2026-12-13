<?php
// Koneksi ke database MySQL membaca pengaturan dari config/database.php
$db_cfg = require __DIR__ . '/database.php';

$host = $db_cfg['host'] ?? 'localhost';
$user = $db_cfg['user'] ?? 'root';
$pass = $db_cfg['pass'] ?? '';
$db   = $db_cfg['db']   ?? 'sintverse_db';

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, $db_cfg['charset'] ?? 'utf8mb4');
$conn = $koneksi;
