<?php
// Menampilkan foto bukti pembayaran. Hanya pemilik pesanan dan admin yang boleh melihat.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) { http_response_code(403); exit("Silakan masuk dulu."); }
$id = (int) ($_GET['id'] ?? 0);

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  $st = mysqli_prepare($koneksi, "SELECT id_user, bukti_bayar FROM pesanan WHERE id = ?");
  mysqli_stmt_bind_param($st, "i", $id);
  mysqli_stmt_execute($st);
  $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
} catch (Throwable $e) {
  http_response_code(500); exit("Tidak bisa memuat bukti.");
}

$boleh = $p && ($_SESSION['user']['role'] === 'admin' || (int) $p['id_user'] === (int) $_SESSION['user']['id']);
$nama  = basename((string) ($p['bukti_bayar'] ?? ""));
$file  = __DIR__ . "/uploads/bukti/" . $nama;
if (!$boleh || $nama === "" || !preg_match('/^bukti_[\w.\-]+$/', $nama) || !is_file($file)) {
  http_response_code(404); exit("Bukti tidak ditemukan.");
}

$mime = mime_content_type($file);
if (!in_array($mime, ["image/jpeg", "image/png", "image/webp"], true)) { http_response_code(404); exit; }
header("Content-Type: " . $mime);
header("Content-Length: " . filesize($file));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, max-age=0, no-store");
readfile($file);
