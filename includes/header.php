<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$jml_favorit = function_exists('daftar_favorit') ? count(daftar_favorit()) : 0;
$jml_keranjang = 0;
foreach (($_SESSION['keranjang'] ?? []) as $item_k) { $jml_keranjang += (int) $item_k['jumlah']; }

$judul_halaman = $judul_halaman ?? "Sintverse store";
$menu_aktif    = $menu_aktif ?? "";
$sudah_login   = isset($_SESSION['user']);

// Ambil foto profil (avatar) user untuk ditampilkan di navbar
$nav_avatar_url = '';
$nav_inisial    = 'U';
if ($sudah_login) {
  $nama_nav = trim((string) ($_SESSION['user']['nama'] ?? 'User'));
  $bagian_n = preg_split('/\s+/', $nama_nav);
  $init_nav = '';
  foreach ($bagian_n as $bn) {
    if ($bn !== '') {
      $init_nav .= strtoupper(substr($bn, 0, 1));
      if (strlen($init_nav) >= 2) { break; }
    }
  }
  $nav_inisial = $init_nav !== '' ? $init_nav : 'U';

  if (!array_key_exists('avatar', $_SESSION['user'])) {
    $_SESSION['user']['avatar'] = '';
    try {
      mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
      require __DIR__ . '/../config/koneksi.php';
      $st_av = mysqli_prepare($koneksi, "SELECT avatar FROM users WHERE id = ? LIMIT 1");
      $uid_av = (int) $_SESSION['user']['id'];
      mysqli_stmt_bind_param($st_av, "i", $uid_av);
      mysqli_stmt_execute($st_av);
      $row_av = mysqli_fetch_assoc(mysqli_stmt_get_result($st_av));
      mysqli_stmt_close($st_av);
      if ($row_av && !empty($row_av['avatar'])) {
        $_SESSION['user']['avatar'] = (string) $row_av['avatar'];
      }
    } catch (Throwable $e) {
      // Kolom avatar belum ada atau DB tidak aktif -> pakai inisial
    }
  }

  $av_file = basename((string) ($_SESSION['user']['avatar'] ?? ''));
  if ($av_file !== '' && preg_match('/^avatar_\d+_[a-f0-9]{16}\.(jpg|png|webp)$/', $av_file)) {
    $av_path = __DIR__ . '/../uploads/avatar/' . $av_file;
    if (is_file($av_path)) {
      $nav_avatar_url = 'uploads/avatar/' . $av_file . '?v=' . @filemtime($av_path);
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul_halaman) ?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <?php foreach (($css_tambahan ?? []) as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>?v=<?= @filemtime(__DIR__ . '/../' . $css) ?>">
  <?php endforeach; ?>
</head>
<body>
  <script>try{if(localStorage.getItem('sintverse_tema')==='dark'){document.body.classList.add('tema-gelap');}}catch(e){}</script>

  <div class="topbar">📦 FREE SHIPPING PROMO!
Belanja Minimal Rp500.000 dan Nikmati Gratis Ongkos Kirim ke Alamat Tujuanmu. Semakin banyak produk yang kamu pilih, semakin besar keuntungan yang bisa kamu dapatkan. Yuk, checkout sekarang!</div>

  <header class="navbar">
    <a href="index.php" class="logo" aria-label="Sintverse, ke beranda">
      <span class="merek-ikon"><img src="assets/img/logo-sintverse.png" alt=""></span>
      <span class="merek-teks"><span class="merek-nama">SINT<b>VERSE</b></span><small>DIGITAL UNIVERSE</small></span>
    </a>


    <div class="aksi">
      <form action="cari.php" method="get" role="search">
        <input type="text" name="q" placeholder="Cari produk..." aria-label="Cari produk" value="<?= htmlspecialchars($kata_cari ?? '') ?>" maxlength="60" enterkeyhint="search">
      </form>

      <!-- AKUN: beda tampilan untuk tamu, user, dan admin -->
      <?php if (isset($_SESSION['user'])): ?>
        <a href="profil.php" class="nav-avatar" title="Halo, <?= htmlspecialchars($_SESSION['user']['nama']) ?> (Buka profil)" aria-label="Profil <?= htmlspecialchars($_SESSION['user']['nama']) ?>">
          <?php if ($nav_avatar_url !== ''): ?>
            <img src="<?= htmlspecialchars($nav_avatar_url) ?>" alt="Foto profil <?= htmlspecialchars($_SESSION['user']['nama']) ?>">
          <?php else: ?>
            <span class="nav-avatar-inisial"><?= htmlspecialchars($nav_inisial) ?></span>
          <?php endif; ?>
        </a>
        <?php if ($_SESSION['user']['role'] === 'admin'): ?>
          <a href="admin/dashboard.php" class="tombol-admin">ADMIN</a>
        <?php endif; ?>
        <a href="riwayat.php">Pesanan</a>
        <a href="logout.php">Keluar</a>
      <?php else: ?>
        <a href="login.php" aria-label="Masuk atau daftar">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" stroke-linecap="round">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"></path>
          </svg>
        </a>
      <?php endif; ?>

      <a href="favorit.php" aria-label="Favorit" style="position:relative">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6">
          <path d="M12 20.5S3.5 15 3.5 8.9A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8.5 1.9C20.5 15 12 20.5 12 20.5z"></path>
        </svg>
        <span id="badge-favorit" style="position:absolute;top:-6px;right:-8px;background:#000;color:#fff;font-size:12px;line-height:1;min-width:18px;padding:4px 5px;border-radius:9px;text-align:center;<?= $jml_favorit > 0 ? '' : 'display:none' ?>"><?= $jml_favorit ?></span>
      </a>
      <a href="keranjang.php" aria-label="Keranjang (<?= $jml_keranjang ?> barang)" style="position:relative">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" stroke-linejoin="round">
          <path d="M5 8h14l-1 13H6z"></path>
          <path d="M9 8V6a3 3 0 0 1 6 0v2"></path>
        </svg>
        <?php if ($jml_keranjang > 0): ?>
          <span style="position:absolute;top:-6px;right:-8px;background:#000;color:#fff;font-size:12px;line-height:1;min-width:18px;padding:4px 5px;border-radius:9px;text-align:center"><?= $jml_keranjang ?></span>
        <?php endif; ?>
      </a>
      <button type="button" id="btn-tema" class="nav-tema" aria-label="Ganti ke Dark Mode" title="Ganti ke Dark Mode" aria-pressed="false">
        <svg class="ikon-bulan" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
        <svg class="ikon-matahari" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="5"></circle>
          <line x1="12" y1="1" x2="12" y2="3"></line>
          <line x1="12" y1="21" x2="12" y2="23"></line>
          <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
          <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
          <line x1="1" y1="12" x2="3" y2="12"></line>
          <line x1="21" y1="12" x2="23" y2="12"></line>
          <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
          <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>
      </button>
    </div>
  </header>