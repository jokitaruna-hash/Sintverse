<?php
require_once "auth.php";

$id    = (int) ($_GET['id'] ?? 0);
$error = "";
$tiket = null;
$daftar_pesan = [];
$db_error = "";
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

try {
    $tiket = cs_ambil_tiket($koneksi, $id);

    if ($tiket && $_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        $aksi = $_POST['aksi'] ?? "";
        if ($aksi === "balas") {
            $error = cs_balas($koneksi, $id, "admin", (int) $_SESSION['user']['id'], $_POST['isi'] ?? "");
            if ($error === null) { header("Location: cs_detail.php?id=$id"); exit; }
        } elseif ($aksi === "tutup" || $aksi === "buka") {
            cs_ubah_status($koneksi, $id, $aksi === "tutup" ? "ditutup" : "terbuka");
            header("Location: cs_detail.php?id=$id"); exit;
        }
        $tiket = cs_ambil_tiket($koneksi, $id);
    }
    if ($tiket) {
        cs_tandai_dibaca($koneksi, $id, "admin");
        $daftar_pesan = cs_daftar_pesan($koneksi, $id);
    }
} catch (Throwable $e) {
    $db_error = "Tabel customer service belum ada. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu.";
}

if ($ajax) {
    header("Content-Type: text/html; charset=UTF-8");
    echo $tiket ? cs_render_pesan($daftar_pesan, $tiket['nama_user'], "Admin") : "";
    exit;
}

$judul = "Percakapan CS";
$menu  = "cs";
require "_atas.php";
?>
    <p><a href="cs.php">&larr; Kembali ke inbox</a></p>

    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php elseif (!$tiket): ?>
      <div class="pesan error" role="alert">Percakapan tidak ditemukan.</div>
    <?php else: ?>
      <div class="detail-atas">
        <strong><?= e($tiket['subjek']) ?></strong>
        <span class="status t-<?= e($tiket['status']) ?>"><?= e(cs_label_status($tiket['status'])) ?></span>
        <span class="abu"><?= e($tiket['nama_user']) ?> (<?= e($tiket['email_user']) ?>)</span>
        <?php if (!empty($tiket['id_pesanan'])): ?><a href="pesanan_detail.php?id=<?= (int) $tiket['id_pesanan'] ?>">Pesanan #<?= (int) $tiket['id_pesanan'] ?></a><?php endif; ?>
      </div>

      <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

      <div id="daftar-pesan" class="thread" aria-live="polite" data-aktif="<?= $tiket['status'] === 'ditutup' ? '0' : '1' ?>">
        <?= cs_render_pesan($daftar_pesan, $tiket['nama_user'], "Admin") ?>
      </div>

      <?php if ($tiket['status'] === 'ditutup'): ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="buka">
          <button type="submit" class="btn">Buka kembali</button>
        </form>
      <?php else: ?>
        <form method="post" class="form balas">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="balas">
          <div class="field">
            <label for="isi">Balasan untuk pelanggan</label>
            <textarea id="isi" name="isi" rows="4" maxlength="<?= CS_MAKS_PESAN ?>" required></textarea>
          </div>
          <div class="aksi-form">
            <button type="submit" class="btn">Kirim balasan</button>
          </div>
        </form>
        <form method="post" onsubmit="return confirm('Tutup percakapan ini?');" style="margin-top:12px">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="tutup">
          <button type="submit" class="btn putih">Tutup percakapan</button>
        </form>
      <?php endif; ?>
      <script src="../assets/js/cs.js"></script>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
