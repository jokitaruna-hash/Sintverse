<?php
// Kerangka atas halaman admin. Set $judul dan $menu sebelum include.
$menu_aktif = $menu ?? "";
$n_verifikasi = cs_hitung($koneksi, "SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_pembayaran' AND status_bayar = 'menunggu_verifikasi'");
$n_cs_baru    = cs_belum_dibaca_admin($koneksi);
$n_retur      = rtr_hitung_menunggu($koneksi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - Admin Sintverse</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
  <aside class="side">
    <a href="dashboard.php" class="side-logo" aria-label="Sintverse Admin, ke dashboard">
      <span class="merek-ikon"><img src="../assets/img/logo-sintverse.png" alt=""></span>
      <span class="merek-teks"><span class="merek-nama">SINT<b>VERSE</b></span><small>ADMIN PANEL</small></span>
    </a>
    <nav>
      <a href="dashboard.php" class="<?= $menu_aktif === 'dashboard' ? 'on' : '' ?>">Dashboard</a>
      <a href="produk.php" class="<?= $menu_aktif === 'produk' ? 'on' : '' ?>">Produk</a>
      <a href="kategori.php" class="<?= $menu_aktif === 'kategori' ? 'on' : '' ?>">Kategori</a>
      <a href="voucher.php" class="<?= $menu_aktif === 'voucher' ? 'on' : '' ?>">Voucher</a>
      <a href="pesanan.php" class="<?= $menu_aktif === 'pesanan' ? 'on' : '' ?>">Pesanan<?= $n_verifikasi > 0 ? ' <span class="lencana-menu">' . $n_verifikasi . '</span>' : '' ?></a>
      <a href="retur.php" class="<?= $menu_aktif === 'retur' ? 'on' : '' ?>">Retur<?= $n_retur > 0 ? ' <span class="lencana-menu">' . $n_retur . '</span>' : '' ?></a>
      <a href="cs.php" class="<?= $menu_aktif === 'cs' ? 'on' : '' ?>">Layanan CS<?= $n_cs_baru > 0 ? ' <span class="lencana-menu">' . $n_cs_baru . '</span>' : '' ?></a>
      <a href="pelanggan.php" class="<?= $menu_aktif === 'pelanggan' ? 'on' : '' ?>">Pelanggan</a>
      <a href="laporan.php" class="<?= $menu_aktif === 'laporan' ? 'on' : '' ?>">Laporan</a>
      <a href="../index.php">Lihat toko</a>
      <a href="../logout.php">Keluar</a>
    </nav>
    <p class="side-user">Masuk sebagai<br><strong><?= e($_SESSION['user']['nama']) ?></strong></p>
  </aside>

  <main class="main">
    <h1><?= e($judul) ?></h1>