<?php
// Menerima form dari halaman detail produk: tombol BELI atau ikon keranjang.
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: index.php");
  exit;
}

// Harus login dulu untuk menambah ke keranjang
if (!isset($_SESSION['user'])) {
  $kembali = "produk_detail.php?id=" . (int) ($_POST['id'] ?? 0);
  header("Location: login.php?redirect=" . urlencode($kembali));
  exit;
}

cek_token_toko();

$id     = (int) ($_POST['id'] ?? 0);
$aksi   = ($_POST['aksi'] ?? '') === 'beli' ? 'beli' : 'keranjang';
$ukuran = trim($_POST['ukuran'] ?? '');

$p = cari_produk($semua_produk, $id);
if (!$p) {
  header("Location: index.php");
  exit;
}

$balik = "produk_detail.php?id=" . $id;

// Produk afiliasi dibeli di TikTok Shop, bukan lewat keranjang web ini
if (!empty($p['link_tiktok'])) {
  header("Location: $balik&pesan=tiktok");
  exit;
}

// Ukuran harus salah satu dari pilihan produk ini
if (!in_array($ukuran, ukuran_produk($p), true)) {
  header("Location: $balik&pesan=ukuran");
  exit;
}

// Tambah barang sesuai kuantitas yang dipilih; jumlah tidak boleh melebihi stok
$kunci = $id . "|" . $ukuran;
$sudah = (int) ($_SESSION['keranjang'][$kunci]['jumlah'] ?? 0);
$stok  = (int) ($p['stok'] ?? 20);
$qty_tambah = max(1, min(99, (int) ($_POST['jumlah'] ?? 1)));

if ($sudah + $qty_tambah > $stok) {
  // Kalau tombol BELI ditekan dan barangnya sudah di keranjang, tetap lanjut ke keranjang
  header("Location: " . ($aksi === 'beli' && $sudah > 0 ? "keranjang.php" : "$balik&pesan=stok"));
  exit;
}

$_SESSION['keranjang'][$kunci] = [
  "id"     => $id,
  "ukuran" => $ukuran,
  "jumlah" => $sudah + $qty_tambah,
];

header("Location: " . ($aksi === 'beli' ? "keranjang.php" : "$balik&pesan=ditambah"));
exit;
