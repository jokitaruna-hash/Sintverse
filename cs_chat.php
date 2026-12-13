<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/cs_fungsi.php";

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}
$uid   = (int) $_SESSION['user']['id'];
$id    = (int) ($_GET['id'] ?? 0);
$error = "";
$tiket = null;
$daftar_pesan = [];
$db_error = "";
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  $tiket = cs_ambil_tiket($koneksi, $id, $uid);

  if ($tiket && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token_toko();
    $aksi = $_POST['aksi'] ?? "";
    if ($aksi === "balas") {
      $error = cs_balas($koneksi, $id, "user", $uid, $_POST['isi'] ?? "");
      if ($error === null) { header("Location: cs_chat.php?id=" . $id); exit; }
    } elseif ($aksi === "tutup") {
      // Pembeli hanya bisa menutup percakapan. Membuka kembali hanya bisa oleh admin.
      cs_ubah_status($koneksi, $id, "ditutup", $uid);
      header("Location: cs_chat.php?id=" . $id);
      exit;
    }
    $tiket = cs_ambil_tiket($koneksi, $id, $uid);
  }

  if ($tiket) {
    cs_tandai_dibaca($koneksi, $id, "user");
    $daftar_pesan = cs_daftar_pesan($koneksi, $id);
  }
} catch (Throwable $e) {
  $db_error = "Percakapan belum bisa dimuat. Pastikan database sudah aktif dan sudah diperbarui.";
}

$nama_saya = $_SESSION['user']['nama'];

// Permintaan pembaruan otomatis: kirim potongan pesan saja
if ($ajax) {
  header("Content-Type: text/html; charset=UTF-8");
  echo $tiket ? cs_render_pesan($daftar_pesan, "Kamu", "Customer Service") : "";
  exit;
}

if (!$tiket && !$db_error) { http_response_code(404); }

$judul_halaman = "Percakapan - Sintverse";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/detail.css", "assets/css/layanan.css"];
$js_tambahan   = ["assets/js/cs.js"];
include "includes/header.php";
?>

  <main class="container">
    <nav class="breadcrumb" aria-label="Jejak halaman"><a href="index.php">Beranda</a> / <a href="cs.php">Bantuan</a> / Percakapan</nav>

    <?php if ($db_error): ?>
      <h1>PERCAKAPAN</h1>
      <p class="notif notif-error" role="alert"><?= e($db_error) ?></p>
    <?php elseif (!$tiket): ?>
      <h1>TIDAK DITEMUKAN</h1>
      <p class="notif notif-error" role="alert">Percakapan ini tidak ada atau bukan milik akunmu.</p>
      <p><a href="cs.php" class="ly-tombol">Kembali ke Bantuan</a></p>
    <?php else: ?>
      <h1><?= e($tiket['subjek']) ?></h1>
      <p class="ly-status-baris">
        <span class="ly-lencana t-<?= e($tiket['status']) ?>"><?= e(cs_label_status($tiket['status'])) ?></span>
        <?php if (!empty($tiket['id_pesanan'])): ?>
          <a href="pesanan_detail.php?id=<?= (int) $tiket['id_pesanan'] ?>">Pesanan #<?= (int) $tiket['id_pesanan'] ?></a>
        <?php endif; ?>
      </p>

      <?php if ($error): ?><p class="notif notif-error" role="alert"><?= e($error) ?></p><?php endif; ?>

      <div id="daftar-pesan" class="ly-thread" aria-live="polite" data-aktif="<?= $tiket['status'] === 'ditutup' ? '0' : '1' ?>">
        <?= cs_render_pesan($daftar_pesan, "Kamu", "Customer Service") ?>
      </div>

      <?php if ($tiket['status'] === 'ditutup'): ?>
        <p class="ly-kecil">Percakapan ini sudah ditutup. Ada pertanyaan lain? <a href="cs.php#judul-chat" style="text-decoration:underline">Buat percakapan baru</a>.</p>
      <?php else: ?>
        <form method="post" class="ly-form ly-balas">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="balas">
          <label for="isi">Balas</label>
          <textarea id="isi" name="isi" rows="3" maxlength="<?= CS_MAKS_PESAN ?>" required></textarea>
          <button type="submit" class="ly-tombol">KIRIM</button>
        </form>
        <form method="post" class="ly-form" onsubmit="return confirm('Tutup percakapan ini?');">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="tutup">
          <button type="submit" class="ly-teks">Tutup percakapan</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php include "includes/footer.php"; ?>
