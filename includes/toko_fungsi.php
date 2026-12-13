<?php
// Fungsi bantu untuk halaman detail produk dan keranjang.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function e($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }

// Perlindungan CSRF untuk form yang mengubah data
function token_toko() {
  if (empty($_SESSION['token_toko'])) {
    $_SESSION['token_toko'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['token_toko'];
}
function cek_token_toko() {
  $kirim = $_POST['token'] ?? '';
  if (!hash_equals($_SESSION['token_toko'] ?? '', $kirim)) {
    http_response_code(400);
    die("Permintaan tidak valid. Kembali dan coba lagi.");
  }
}

// Daftar ukuran sesuai jenis produk
function ukuran_produk($p) {
  if (($p['untuk'] ?? '') === 'anak')          { return ["2-3 th", "4-5 th", "6-7 th", "8-9 th"]; }
  if (stripos($p['kategori'] ?? '', 'Aksesori') !== false) { return ["All size"]; }
  return ["XS", "S", "M", "L", "XL"];
}

// Cari satu produk berdasarkan id dari daftar produk
function cari_produk($daftar, $id) {
  foreach ($daftar as $p) {
    if ((int) ($p['id'] ?? 0) === (int) $id) { return $p; }
  }
  return null;
}
