<?php
// Menampilkan foto bukti retur barang secara privat.
// Hanya pemilik pesanan dan admin yang boleh melihat.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) { http_response_code(403); exit("Silakan masuk dulu."); }
$id = (int) ($_GET['id'] ?? 0);

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  require_once __DIR__ . "/includes/retur_fungsi.php";
  $r = rtr_ambil($koneksi, $id);
} catch (Throwable $e) {
  http_response_code(500); exit("Tidak bisa memuat bukti retur.");
}

$boleh = $r && (($_SESSION['user']['role'] ?? '') === 'admin' || (int) $r['user_id'] === (int) $_SESSION['user']['id']);
$file  = $r ? rtr_path_foto($r['bukti_foto'] ?? "") : "";

if (!$boleh || $file === "" || !is_file($file)) {
  http_response_code(404); exit("Bukti retur tidak ditemukan.");
}

$mime = mime_content_type($file);
if (!in_array($mime, ["image/jpeg", "image/png", "image/webp"], true)) {
  http_response_code(404); exit;
}

header("Content-Type: " . $mime);
header("Content-Length: " . filesize($file));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, max-age=0, no-store");
readfile($file);
