<?php
// Template halaman menu. Variabel $menu diisi oleh pria.php, wanita.php, dll.
require_once "data_produk.php";

$info = [
  "pria"   => ["PRIA",   "Koleksi streetwear pilihan untuk pria."],
  "wanita" => ["WANITA", "Koleksi fashion terbaru untuk wanita."],
  "anak"   => ["ANAK",   "Pakaian nyaman dan ceria untuk si kecil."],
];

// Kalau menu tidak dikenal, kembali ke beranda
if (!isset($menu) || !isset($info[$menu])) {
  header("Location: index.php");
  exit;
}

$produk            = saring_produk($semua_produk, $menu);
$kategori_tersedia = array_values(array_unique(array_column($produk, 'kategori')));
sort($kategori_tersedia);
$produk            = terapkan_filter($produk, $_GET);
$jumlah_aktif      = jumlah_filter_aktif($_GET);
$judul_halaman = $info[$menu][0] . " - Sintverse";
$menu_aktif    = $menu;

require "includes/header.php";
?>

  <main class="container">
    <p class="breadcrumb"><a href="index.php">Beranda</a> / <?= $info[$menu][0] ?></p>
    <h1><?= $info[$menu][0] ?></h1>
    <p class="sub-halaman"><?= $info[$menu][1] ?> Menampilkan <?= count($produk) ?> produk.</p>
    <?php $pil_aktif = $menu; include "includes/pil_kategori.php"; ?>
    <?php include "includes/filter_panel.php"; ?>

    <section class="grid">
      <?php if (count($produk) === 0): ?>
       <p class="kosong">Tidak ada produk yang cocok. Coba ubah atau reset filter.</p>
      <?php endif; ?>

      <?php foreach ($produk as $p): ?>
        <?php kartu_produk($p); ?>
      <?php endforeach; ?>
    </section>
  </main>

<?php require "includes/footer.php"; ?>