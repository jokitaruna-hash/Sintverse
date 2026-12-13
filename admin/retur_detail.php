<?php
require_once "auth.php";

$id       = (int) ($_GET['id'] ?? 0);
$error    = "";
$db_error = "";
$r        = null;
$items    = [];

$info_teks = [
  "setujui"      => "Retur disetujui. Instruksi pengiriman balik telah dikirim ke pembeli.",
  "tolak"        => "Pengajuan retur telah ditolak.",
  "selesai"      => "Retur ditandai selesai.",
  "selesai_stok" => "Retur ditandai selesai dan stok produk telah dikembalikan ke inventaris.",
];
$info = $info_teks[$_GET['info'] ?? ""] ?? "";

try {
    if (!rtr_tersedia($koneksi)) {
        $db_error = "Tabel retur_pesanan belum ada. Jalankan database/tambah_retur.sql di phpMyAdmin dulu.";
    } else {
        $r = rtr_ambil($koneksi, $id);

        if ($r && $_SERVER['REQUEST_METHOD'] === 'POST') {
            cek_csrf();
            $aksi = $_POST['aksi'] ?? "";

            if ($aksi === "setujui") {
                list($ok, $pesan) = rtr_setujui($koneksi, $id, $_POST['catatan_admin'] ?? "");
                if ($ok) { header("Location: retur_detail.php?id=" . $id . "&info=setujui"); exit; }
                $error = $pesan;

            } elseif ($aksi === "tolak") {
                list($ok, $pesan) = rtr_tolak($koneksi, $id, $_POST['alasan_tolak'] ?? "");
                if ($ok) { header("Location: retur_detail.php?id=" . $id . "&info=tolak"); exit; }
                $error = $pesan;

            } elseif ($aksi === "selesai") {
                $kembalikan_stok = !empty($_POST['kembalikan_stok']);
                list($ok, $pesan) = rtr_selesai($koneksi, $id, $kembalikan_stok, $_POST['catatan_selesai'] ?? "");
                if ($ok) {
                    $kode_info = $kembalikan_stok ? "selesai_stok" : "selesai";
                    header("Location: retur_detail.php?id=" . $id . "&info=" . $kode_info);
                    exit;
                }
                $error = $pesan;
            }
            $r = rtr_ambil($koneksi, $id);
        }

        if ($r) {
            $pid = (int) $r['pesanan_id'];
            $st = mysqli_prepare($koneksi,
                "SELECT d.jumlah, d.ukuran, d.harga, pr.nama
                 FROM detail_pesanan d
                 JOIN produk pr ON d.id_produk = pr.id
                 WHERE d.id_pesanan = ?");
            mysqli_stmt_bind_param($st, "i", $pid);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            while ($it = mysqli_fetch_assoc($res)) { $items[] = $it; }
        }
    }
} catch (Throwable $e) {
    $db_error = "Gagal memuat detail retur. Pastikan database/tambah_retur.sql sudah dijalankan.";
}

$judul = "Detail Retur #" . $id;
$menu  = "retur";
require "_atas.php";
?>
    <p><a href="retur.php">&larr; Kembali ke daftar retur</a></p>

    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php elseif (!$r): ?>
      <div class="pesan error" role="alert">Data retur tidak ditemukan.</div>
    <?php else: ?>
      <?php if ($info): ?><div class="pesan sukses" role="status"><?= e($info) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

      <div class="dua-kolom">
        <section>
          <h2>Informasi pengajuan</h2>
          <div class="kotak-isi">
            <p>
              <span class="status r-<?= e($r['status']) ?>"><?= e(rtr_label_status($r['status'])) ?></span>
              <span class="abu" style="margin-left:8px">Diajukan <?= e(date("d/m/Y H:i", strtotime($r['dibuat_pada']))) ?></span>
            </p>
            <p><strong>Pesanan:</strong> <a href="pesanan_detail.php?id=<?= (int) $r['pesanan_id'] ?>">#<?= (int) $r['pesanan_id'] ?></a> (<?= rupiah($r['total']) ?> &middot; Status pesanan: <?= e(psn_label_status($r['status_pesanan'])) ?>)</p>
            <p><strong>Pembeli:</strong> <?= e($r['nama_user']) ?> &lt;<?= e($r['email_user']) ?>&gt;</p>
            <p><strong>Alasan retur:</strong> <?= e($r['alasan']) ?></p>
            <p><strong>Solusi diminta:</strong> <?= e(rtr_label_solusi($r['solusi'])) ?></p>
            <?php if (!empty($r['resi_retur'])): ?>
              <p><strong>Nomor resi kirim balik:</strong> <code><?= e($r['resi_retur']) ?></code></p>
            <?php endif; ?>
            <?php if ((int) $r['stok_dikembalikan'] === 1): ?>
              <p class="abu"><strong>Info stok:</strong> Stok produk dari pesanan ini sudah dikembalikan ke inventaris.</p>
            <?php endif; ?>

            <p class="label-kecil" style="margin-top:14px">Deskripsi keluhan pembeli</p>
            <p><?= nl2br(e($r['deskripsi'])) ?></p>

            <?php if (!empty($r['catatan_admin'])): ?>
              <p class="label-kecil" style="margin-top:14px">Catatan admin terakhir</p>
              <p><?= nl2br(e($r['catatan_admin'])) ?></p>
            <?php endif; ?>
          </div>

          <h2>Foto bukti dari pembeli</h2>
          <div class="kotak-isi">
            <a href="../lihat_bukti_retur.php?id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">
              <img src="../lihat_bukti_retur.php?id=<?= (int) $r['id'] ?>" alt="Bukti foto retur" class="bukti-img">
            </a>
            <p class="abu" style="margin-top:8px"><a href="../lihat_bukti_retur.php?id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">Buka foto ukuran penuh &nearr;</a></p>
          </div>
        </section>

        <section>
          <h2>Rincian barang pesanan</h2>
          <div class="tabel-wrap">
            <table>
              <thead><tr><th>Produk</th><th>Ukuran</th><th>Qty</th><th>Subtotal</th></tr></thead>
              <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?= e($it['nama']) ?></td>
                  <td><?= e($it['ukuran']) ?></td>
                  <td><?= (int) $it['jumlah'] ?></td>
                  <td><?= rupiah($it['harga'] * $it['jumlah']) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <h2>Tindakan admin</h2>
          <div class="kotak-isi aksi-admin">
            <?php if ($r['status'] === 'menunggu'): ?>
              <form method="post" class="form-tolak">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="setujui">
                <label for="catatan_admin">Setujui retur &mdash; tulis instruksi &amp; alamat kirim balik</label>
                <textarea id="catatan_admin" name="catatan_admin" rows="3" maxlength="<?= RTR_MAKS_CATATAN ?>" placeholder="Contoh: Silakan kirim balik ke Gudang Sintverse, Jl. Merdeka No. 10, Jakarta (CP: 0812-xxxx)." required></textarea>
                <button type="submit" class="btn">Setujui retur</button>
              </form>

              <hr class="garis-pisah">

              <form method="post" class="form-tolak" onsubmit="return confirm('Tolak pengajuan retur ini?');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="tolak">
                <label for="alasan_tolak">Tolak retur &mdash; wajib isi alasan penolakan</label>
                <textarea id="alasan_tolak" name="alasan_tolak" rows="3" maxlength="<?= RTR_MAKS_CATATAN ?>" placeholder="Contoh: Kerusakan bukan akibat pengiriman / segel tag sudah dilepas." required></textarea>
                <button type="submit" class="btn bahaya">Tolak retur</button>
              </form>

            <?php elseif (in_array($r['status'], ['disetujui', 'barang_dikirim_balik'], true)): ?>
              <form method="post" class="form-tolak" onsubmit="return confirm('Tandai pengajuan retur ini selesai?');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="selesai">

                <?php if ((int) $r['stok_dikembalikan'] === 0): ?>
                  <div class="field cek" style="margin:6px 0">
                    <label>
                      <input type="checkbox" name="kembalikan_stok" value="1">
                      Kembalikan stok produk ke inventaris (centang jika barang balik masih layak jual)
                    </label>
                  </div>
                <?php endif; ?>

                <label for="catatan_selesai">Catatan penyelesaian (opsional)</label>
                <textarea id="catatan_selesai" name="catatan_selesai" rows="3" maxlength="<?= RTR_MAKS_CATATAN ?>" placeholder="Contoh: Barang pengganti sudah dikirim / dana refund sudah ditransfer."></textarea>
                <button type="submit" class="btn">Tandai retur selesai</button>
              </form>

            <?php else: ?>
              <p class="abu">Pengajuan retur ini sudah berstatus <strong><?= e(rtr_label_status($r['status'])) ?></strong>. Tidak ada tindakan lagi.</p>
            <?php endif; ?>
          </div>
        </section>
      </div>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
