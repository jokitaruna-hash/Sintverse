<?php
// Halaman favorit: hanya bisa diakses jika sudah login.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user'])) {
  header("Location: login.php?redirect=" . urlencode("favorit.php"));
  exit;
}

require_once "data_produk.php";
require_once "includes/toko_fungsi.php";

$uid = (int) ($_SESSION['user']['id'] ?? 0);
$pesan_fav = "";

// Fallback jika tombol Hapus Semua Favorit dikirim via POST biasa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus_semua') {
  cek_token_toko();
  try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/config/koneksi.php";
    $cek = mysqli_query($koneksi, "SHOW TABLES LIKE 'favorit_user'");
    if ($cek && mysqli_num_rows($cek) > 0) {
      $st = mysqli_prepare($koneksi, "DELETE FROM favorit_user WHERE id_user = ?");
      mysqli_stmt_bind_param($st, "i", $uid);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
  } catch (Throwable $e) {}

  $cookie_name = 'favorit_sv_u' . $uid;
  setcookie($cookie_name, '', time() - 3600, '/');
  unset($_COOKIE[$cookie_name]);
  header("Location: favorit.php?pesan=kosong");
  exit;
}

if (($_GET['pesan'] ?? '') === 'kosong') {
  $pesan_fav = "Semua produk favorit telah dihapus.";
}

$judul_halaman = "Favorit - Sintverse";

// Urutan: yang terakhir ditambahkan tampil paling depan
$produk = [];
foreach (array_reverse(daftar_favorit()) as $id) {
  foreach ($semua_produk as $p) {
    if ((int) ($p['id'] ?? 0) === $id) { $produk[] = $p; break; }
  }
}

require "includes/header.php";
?>

  <main class="container">
    <p class="breadcrumb"><a href="index.php">Beranda</a> / Favorit</p>
    <h1>FAVORIT</h1>

    <?php if ($pesan_fav): ?>
      <p class="notif" role="status" style="margin-bottom:18px;padding:12px 16px;border-radius:12px;background:var(--ungu-pucat,#f4eefe);color:var(--ungu-tua,#4c1d95);border:1px solid #e3d7fc;"><?= e($pesan_fav) ?></p>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin:-12px 0 24px;">
      <p class="sub-halaman" style="margin:0;"><span id="jumlah-favorit"><?= count($produk) ?></span> produk favorit tersimpan di akunmu.</p>
      <?php if ($produk): ?>
        <form method="post" id="form-hapus-semua-favorit" style="margin:0;">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="hapus_semua">
          <button type="submit" id="btn-hapus-semua-favorit" style="background:#fff1f3;color:#be123c;border:1px solid #fecdd3;border-radius:10px;padding:9px 16px;font-family:var(--f-judul,sans-serif);font-weight:700;font-size:13.5px;letter-spacing:.8px;cursor:pointer;transition:all .2s;">
            &#128465; Hapus Semua Favorit
          </button>
        </form>
      <?php endif; ?>
    </div>

    <section class="grid" id="grid-favorit">
      <?php foreach ($produk as $p): ?>
        <?php kartu_produk($p); ?>
      <?php endforeach; ?>
    </section>

    <p class="kosong" id="favorit-kosong" <?= $produk ? "hidden" : "" ?>>
      Belum ada produk favorit. Klik ikon hati di produk yang kamu suka, nanti muncul di sini.
      <a href="index.php" style="text-decoration:underline">Mulai belanja</a>
    </p>
  </main>

<?php require "includes/footer.php"; ?>
