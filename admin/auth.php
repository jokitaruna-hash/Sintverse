<?php
// Penjaga halaman admin: hanya user ber-role "admin" yang boleh masuk.
session_start();

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../includes/pesanan_fungsi.php";
require_once __DIR__ . "/../includes/cs_fungsi.php";
require_once __DIR__ . "/../includes/retur_fungsi.php";

// Fungsi bantu
function e($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }
function rupiah($angka) { return "Rp." . number_format((int) $angka, 0, ",", ".") . ",00"; }

// Perlindungan CSRF untuk form yang mengubah data
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function cek_csrf() {
    $kirim = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $kirim)) {
        http_response_code(400);
        die("Permintaan tidak valid. Kembali dan coba lagi.");
    }
}