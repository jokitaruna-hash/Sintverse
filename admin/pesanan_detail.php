<?php
require_once "auth.php";

$id       = (int) ($_GET['id'] ?? 0);
$error    = "";
$db_error = "";
$p        = null;
$tiket_cs = [];

$info_teks = [
    "lunas"   => "Pembayaran diterima. Pesanan masuk ke tahap Diproses.",
    "tolak"   => "Bukti pembayaran ditolak. Pembeli bisa mengirim ulang.",
    "kirim"   => "Pesanan ditandai Dikirim.",
    "selesai" => "Pesanan ditandai Selesai.",
    "batal"   => "Pesanan dibatalkan dan stok dikembalikan.",
];
$info = $info_teks[$_GET['info'] ?? ""] ?? "";

try {
    psn_batalkan_kedaluwarsa($koneksi);
    $p = psn_ambil($koneksi, $id);

    if ($p && $_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        $aksi = $_POST['aksi'] ?? "";

        if ($aksi === "terima_bayar") {
            $st = mysqli_prepare($koneksi,
                "UPDATE pesanan SET status = 'diproses', status_bayar = 'lunas', catatan_bayar = NULL,
                        dibayar_pada = COALESCE(dibayar_pada, CURRENT_TIMESTAMP)
                 WHERE id = ? AND status = 'menunggu_pembayaran' AND status_bayar IN ('belum', 'menunggu_verifikasi')");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            header("Location: pesanan_detail.php?id=$id&info=lunas"); exit;

        } elseif ($aksi === "tolak_bayar") {
            $catatan = cs_potong($_POST['catatan'] ?? "", 200);
            if ($catatan === "") {
                $error = "Tulis alasan penolakan supaya pembeli tahu apa yang harus diperbaiki.";
            } else {
                $st = mysqli_prepare($koneksi,
                    "UPDATE pesanan SET status_bayar = 'ditolak', catatan_bayar = ?
                     WHERE id = ? AND status = 'menunggu_pembayaran' AND status_bayar = 'menunggu_verifikasi'");
                mysqli_stmt_bind_param($st, "si", $catatan, $id);
                mysqli_stmt_execute($st);
                header("Location: pesanan_detail.php?id=$id&info=tolak"); exit;
            }

        } elseif ($aksi === "kirim") {
            $resi = cs_potong($_POST['no_resi'] ?? "", 60);
            if ($resi === "" || !preg_match('/^[\w\-. \/]{3,60}$/', $resi)) {
                $error = "Isi nomor resi yang valid (huruf, angka, atau tanda - .).";
            } else {
                $st = mysqli_prepare($koneksi, "UPDATE pesanan SET status = 'dikirim', no_resi = ? WHERE id = ? AND status = 'diproses'");
                mysqli_stmt_bind_param($st, "si", $resi, $id);
                mysqli_stmt_execute($st);
                header("Location: pesanan_detail.php?id=$id&info=kirim"); exit;
            }

        } elseif ($aksi === "selesai") {
            $st = mysqli_prepare($koneksi, "UPDATE pesanan SET status = 'selesai' WHERE id = ? AND status = 'dikirim'");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            header("Location: pesanan_detail.php?id=$id&info=selesai"); exit;

        } elseif ($aksi === "batal") {
            $alasan = cs_potong($_POST['alasan'] ?? "", 200);
            list($ok, $pesan) = psn_batalkan($koneksi, $id, $alasan !== "" ? $alasan : "Dibatalkan oleh admin.", "admin");
            if ($ok) { header("Location: pesanan_detail.php?id=$id&info=batal"); exit; }
            $error = $pesan;
        }
        $p = psn_ambil($koneksi, $id);
    }

    if ($p) {
        $st = mysqli_prepare($koneksi, "SELECT id, subjek, status FROM cs_tiket WHERE id_pesanan = ? ORDER BY id DESC");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($res)) { $tiket_cs[] = $r; }
    }
} catch (Throwable $e) {
    $db_error = "Database belum diperbarui. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu.";
}

$judul = "Pesanan #" . $id;
$menu  = "pesanan";
require "_atas.php";
?>
    <p><a href="pesanan.php">&larr; Kembali ke daftar pesanan</a></p>

    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php elseif (!$p): ?>
      <div class="pesan error" role="alert">Pesanan tidak ditemukan.</div>
    <?php else:
        $subtotal = (int) $p['total'] - (int) $p['ongkir'];
        $metode   = psn_config()['metode'][$p['metode_bayar'] ?? ''] ?? null;
    ?>
      <?php if ($info): ?><div class="pesan sukses" role="status"><?= e($info) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

      <div class="detail-atas">
        <span class="status s-<?= e($p['status']) ?>"><?= e(psn_label_status($p['status'])) ?></span>
        <?php if ($p['status'] !== 'dibatalkan'): ?><span class="status b-<?= e($p['status_bayar']) ?>"><?= e(psn_label_bayar($p['status_bayar'])) ?></span><?php endif; ?>
        <span class="abu"><?= e(date("d/m/Y H:i", strtotime($p['tanggal']))) ?></span>
      </div>

      <div class="dua-kolom">
        <section>
          <h2>Pelanggan &amp; pengiriman</h2>
          <div class="kotak-isi">
            <p><strong><?= e($p['nama_user']) ?></strong><br><span class="abu"><?= e($p['email_user']) ?></span></p>
            <p><?= nl2br(e($p['alamat'])) ?></p>
            <?php if (!empty($p['no_resi'])): ?><p>No. resi: <strong><?= e($p['no_resi']) ?></strong></p><?php endif; ?>
            <?php if (!empty($p['dibatalkan_alasan'])): ?><p class="teks-merah">Dibatalkan: <?= e($p['dibatalkan_alasan']) ?></p><?php endif; ?>
          </div>

          <h2>Barang</h2>
          <div class="tabel-wrap">
            <table>
              <thead><tr><th>Produk</th><th>Ukuran</th><th>Jml</th><th>Subtotal</th></tr></thead>
              <tbody>
              <?php foreach ($p['items'] as $it): ?>
                <tr>
                  <td><?= e($it['nama']) ?></td><td><?= e($it['ukuran']) ?></td><td><?= (int) $it['jumlah'] ?></td>
                  <td><?= rupiah($it['harga'] * $it['jumlah']) ?></td>
                </tr>
              <?php endforeach; ?>
                <?php if (!empty($p['diskon_voucher'])): ?>
                <tr><td colspan="3">Voucher<?= !empty($p['kode_voucher']) ? ' (' . e($p['kode_voucher']) . ')' : '' ?></td><td style="color:#166534;font-weight:600">&minus;<?= rupiah($p['diskon_voucher']) ?></td></tr>
              <?php endif; ?>
                <tr><td colspan="3">Ongkos kirim</td><td><?= (int) $p['ongkir'] === 0 ? 'Gratis' : rupiah($p['ongkir']) ?></td></tr>
                <tr><td colspan="3"><strong>Total</strong></td><td><strong><?= rupiah($p['total']) ?></strong></td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <section>
          <h2>Pembayaran</h2>
          <div class="kotak-isi">
            <p>Metode: <strong><?= e($metode['nama'] ?? ($p['metode_bayar'] ?: '-')) ?></strong><br>
               Yang harus dibayar: <strong><?= rupiah($p['total']) ?></strong></p>
            <?php if (!empty($p['dibayar_pada'])): ?><p class="abu">Bukti dikirim: <?= e(date("d/m/Y H:i", strtotime($p['dibayar_pada']))) ?></p><?php endif; ?>
            <?php if (!empty($p['catatan_bayar'])): ?><p class="teks-merah">Catatan penolakan: <?= e($p['catatan_bayar']) ?></p><?php endif; ?>

            <?php if (!empty($p['bukti_bayar'])): ?>
              <p><a href="../lihat_bukti.php?id=<?= (int) $p['id'] ?>" target="_blank" rel="noopener">
                <img class="bukti-img" src="../lihat_bukti.php?id=<?= (int) $p['id'] ?>" alt="Bukti pembayaran pesanan <?= (int) $p['id'] ?>">
              </a></p>
              <p class="abu">Cocokkan nominal dan nama pengirim dengan mutasi rekeningmu sebelum menerima.</p>
            <?php else: ?>
              <p class="abu">Belum ada bukti pembayaran.</p>
            <?php endif; ?>
          </div>

          <h2>Tindakan</h2>
          <div class="kotak-isi aksi-admin">
            <?php $menunggu = $p['status'] === 'menunggu_pembayaran'; ?>

            <?php if ($menunggu && in_array($p['status_bayar'], ['belum', 'menunggu_verifikasi'], true)): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="terima_bayar">
                <button type="submit" class="btn" onclick="return confirm('Terima pembayaran pesanan ini?');">Terima pembayaran</button>
              </form>
            <?php endif; ?>

            <?php if ($menunggu && $p['status_bayar'] === 'menunggu_verifikasi'): ?>
              <form method="post" class="form-tolak">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="tolak_bayar">
                <label for="catatan">Tolak bukti (alasan untuk pembeli)</label>
                <input type="text" id="catatan" name="catatan" maxlength="200" placeholder="Contoh: nominal tidak sesuai" required>
                <button type="submit" class="btn bahaya">Tolak bukti</button>
              </form>
            <?php endif; ?>

            <?php if ($p['status'] === 'diproses'): ?>
              <form method="post" class="form-tolak">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="kirim">
                <label for="no_resi">Nomor resi pengiriman</label>
                <input type="text" id="no_resi" name="no_resi" maxlength="60" required>
                <button type="submit" class="btn">Tandai dikirim</button>
              </form>
            <?php endif; ?>

            <?php if ($p['status'] === 'dikirim'): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="selesai">
                <button type="submit" class="btn">Tandai selesai</button>
              </form>
            <?php endif; ?>

            <?php if (in_array($p['status'], ['menunggu_pembayaran', 'diproses'], true)): ?>
              <form method="post" class="form-tolak" onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok?');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="batal">
                <label for="alasan">Batalkan pesanan (alasan, opsional)</label>
                <input type="text" id="alasan" name="alasan" maxlength="200">
                <button type="submit" class="btn bahaya">Batalkan pesanan</button>
              </form>
            <?php endif; ?>

            <?php if (in_array($p['status'], ['selesai', 'dibatalkan'], true)): ?>
              <p class="abu">Tidak ada tindakan lagi untuk pesanan ini.</p>
            <?php endif; ?>
          </div>

          <?php if ($tiket_cs): ?>
            <h2>Percakapan CS terkait</h2>
            <div class="kotak-isi">
              <?php foreach ($tiket_cs as $t): ?>
                <p><a href="cs_detail.php?id=<?= (int) $t['id'] ?>"><?= e($t['subjek']) ?></a> <span class="abu">(<?= e(cs_label_status($t['status'])) ?>)</span></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
