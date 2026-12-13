<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/cs_fungsi.php";
require_once "includes/retur_fungsi.php";

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}
$uid         = (int) $_SESSION['user']['id'];
$id          = (int) ($_GET['id'] ?? 0);
$error       = "";
$db_error    = "";
$pesanan     = null;
$retur       = null;
$retur_ada   = false;
$bisa_retur  = false;
$buka_retur  = false;

$info_teks = [
  "baru"         => "Pesanan berhasil dibuat. Selesaikan pembayaran di bawah ini.",
  "bukti"        => "Bukti pembayaran terkirim. Admin akan memeriksanya secepatnya.",
  "batal"        => "Pesanan dibatalkan dan stok dikembalikan.",
  "selesai"      => "Terima kasih! Pesanan ditandai selesai.",
  "retur_ajukan" => "Pengajuan retur berhasil dikirim. Admin akan meninjaunya secepatnya.",
  "retur_resi"   => "Nomor resi pengiriman balik berhasil disimpan.",
];
$info = $info_teks[$_GET['info'] ?? ""] ?? "";

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";   // menghasilkan $koneksi
  psn_batalkan_kedaluwarsa($koneksi);
  $pesanan   = psn_ambil($koneksi, $id, $uid);
  $retur_ada = rtr_tersedia($koneksi);

  if ($pesanan && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token_toko();
    $aksi = $_POST['aksi'] ?? "";

    if ($aksi === "bukti") {
      $boleh = $pesanan['status'] === 'menunggu_pembayaran' && in_array($pesanan['status_bayar'], ['belum', 'ditolak'], true);
      if (!$boleh) {
        $error = "Pesanan ini tidak bisa menerima bukti pembayaran lagi.";
      } else {
        list($nama_file, $err) = psn_simpan_bukti($_FILES['bukti'] ?? [], $id);
        if ($err) {
          $error = $err;
        } else {
          $st = mysqli_prepare($koneksi,
            "UPDATE pesanan SET bukti_bayar = ?, status_bayar = 'menunggu_verifikasi', catatan_bayar = NULL, dibayar_pada = CURRENT_TIMESTAMP
             WHERE id = ? AND id_user = ? AND status = 'menunggu_pembayaran' AND status_bayar IN ('belum', 'ditolak')");
          mysqli_stmt_bind_param($st, "sii", $nama_file, $id, $uid);
          mysqli_stmt_execute($st);
          psn_hapus_bukti($pesanan['bukti_bayar'] ?? "");
          header("Location: pesanan_detail.php?id=" . $id . "&info=bukti");
          exit;
        }
      }
    } elseif ($aksi === "batal") {
      $alasan_user = trim((string) ($_POST['alasan_batal'] ?? ''));
      $teks_alasan = $alasan_user !== '' ? "Dibatalkan pembeli: " . $alasan_user : "Dibatalkan oleh pembeli.";
      list($ok, $pesan) = psn_batalkan($koneksi, $id, $teks_alasan, "user", $uid);
      if ($ok) { header("Location: pesanan_detail.php?id=" . $id . "&info=batal"); exit; }
      $error = $pesan;
    } elseif ($aksi === "terima") {
      $st = mysqli_prepare($koneksi, "UPDATE pesanan SET status = 'selesai' WHERE id = ? AND id_user = ? AND status = 'dikirim'");
      mysqli_stmt_bind_param($st, "ii", $id, $uid);
      mysqli_stmt_execute($st);
      header("Location: pesanan_detail.php?id=" . $id . "&info=selesai");
      exit;
    } elseif ($aksi === "ajukan_retur") {
      $buka_retur = true;
      if (!$retur_ada) {
        $error = "Fitur retur belum aktif. Jalankan database/tambah_retur.sql terlebih dahulu.";
      } else {
        list($rid_baru, $err) = rtr_ajukan(
          $koneksi,
          $id,
          $uid,
          $_POST['alasan'] ?? "",
          $_POST['solusi'] ?? "",
          $_POST['deskripsi'] ?? "",
          $_FILES['bukti_foto'] ?? []
        );
        if ($rid_baru) {
          header("Location: pesanan_detail.php?id=" . $id . "&info=retur_ajukan#blok-retur");
          exit;
        }
        $error = $err;
      }
    } elseif ($aksi === "kirim_resi_retur") {
      if (!$retur_ada) {
        $error = "Fitur retur belum aktif.";
      } else {
        list($ok, $pesan) = rtr_kirim_resi($koneksi, $id, $uid, $_POST['resi_retur'] ?? "");
        if ($ok) {
          header("Location: pesanan_detail.php?id=" . $id . "&info=retur_resi#blok-retur");
          exit;
        }
        $error = $pesan;
      }
    }
    $pesanan = psn_ambil($koneksi, $id, $uid);   // muat ulang setelah aksi gagal
  }

  if ($pesanan && $retur_ada) {
    $retur = rtr_ambil_by_pesanan($koneksi, $id, $uid);
    if (!$retur) {
      list($bisa_retur) = rtr_bisa_ajukan($koneksi, $id, $uid);
    }
  }
} catch (Throwable $e) {
  $db_error = (stripos($e->getMessage(), "Unknown column") !== false)
    ? "Database belum diperbarui. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu."
    : "Pesanan belum bisa dimuat. Pastikan database sudah aktif.";
}

if (!$pesanan && !$db_error) { http_response_code(404); }

$judul_halaman = "Pesanan #" . $id . " - Sintverse";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/detail.css", "assets/css/layanan.css"];
$js_tambahan   = ["assets/js/layanan.js"];
include "includes/header.php";

$langkah = ["Dibuat", "Dibayar", "Diproses", "Dikirim", "Selesai"];
$posisi  = 0;
if ($pesanan) {
  $peta   = ["menunggu_pembayaran" => 1, "diproses" => 2, "dikirim" => 3, "selesai" => 5];
  $posisi = $peta[$pesanan['status']] ?? 0;
}
?>

  <main class="container">
    <nav class="breadcrumb" aria-label="Jejak halaman"><a href="index.php">Beranda</a> / <a href="riwayat.php">Pesanan saya</a> / #<?= $id ?></nav>

    <?php if ($db_error): ?>
      <h1>PESANAN</h1>
      <p class="notif notif-error" role="alert"><?= e($db_error) ?></p>

    <?php elseif (!$pesanan): ?>
      <h1>PESANAN TIDAK DITEMUKAN</h1>
      <p class="notif notif-error" role="alert">Pesanan ini tidak ada atau bukan milik akunmu.</p>
      <p><a href="riwayat.php" class="ly-tombol">Lihat pesanan saya</a></p>

    <?php else:
      $p       = $pesanan;
      $diskon_v = (int) ($p['diskon_voucher'] ?? 0);
      $subtotal = (int) $p['total'] - (int) $p['ongkir'] + $diskon_v;
      $metode  = psn_config()['metode'][$p['metode_bayar'] ?? ''] ?? null;
      $perlu_bayar = $p['status'] === 'menunggu_pembayaran' && in_array($p['status_bayar'], ['belum', 'ditolak'], true);
      $batas   = strtotime($p['tanggal']) + psn_batas_menit() * 60;
      $sisa_detik = $perlu_bayar ? psn_sisa_detik($koneksi, $p['id']) : 0;
    ?>
      <div class="inv-print-header">
        <div class="inv-brand">
          <img src="assets/img/logo-sintverse.png" alt="Sintverse" width="48" height="48">
          <div>
            <strong>SINTVERSE STORE</strong><br>
            <small>INVOICE / STRUK PESANAN RESMI</small>
          </div>
        </div>
        <div class="inv-meta">
          <div><strong>No. Invoice:</strong> INV-SV-<?= str_pad((string) $p['id'], 5, '0', STR_PAD_LEFT) ?></div>
          <div><strong>Tanggal:</strong> <?= e(date("d/m/Y H:i", strtotime($p['tanggal']))) ?></div>
          <div><strong>Pembeli:</strong> <?= e($p['nama_user']) ?> (<?= e($p['email_user']) ?>)</div>
          <div><strong>Status Bayar:</strong> <?= e(strtoupper(psn_label_bayar($p['status_bayar']))) ?></div>
        </div>
      </div>

      <div class="ly-kepala-cetak">
        <h1>PESANAN #<?= (int) $p['id'] ?></h1>
        <button type="button" class="ly-tombol ly-tombol-outline no-print" onclick="window.print()">&#128424; CETAK INVOICE</button>
      </div>

      <?php if ($info): ?><p class="notif" role="status"><?= e($info) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="notif notif-error" role="alert"><?= e($error) ?></p><?php endif; ?>

      <?php
        $kode_sv   = "#SV-" . date("Ymd", strtotime($p['tanggal'])) . "-" . str_pad((string) $p['id'], 3, '0', STR_PAD_LEFT);
        $est_tiba  = date("d M Y", strtotime($p['tanggal'] . " +3 days"));
        $kurir_txt = "Kurir Reguler";
        if (preg_match('/\[Kurir:\s*([^|\]]+)/i', (string) $p['alamat'], $mk)) {
          $kurir_txt = trim($mk[1]);
        }
        $resi_txt  = !empty($p['no_resi']) ? $p['no_resi'] : "Belum tersedia";
        $timeline = [
          [
            'judul' => 'Pesanan Dibuat',
            'waktu' => date("d M Y, H:i", strtotime($p['tanggal'])) . ' WIB',
            'state' => $p['status'] === 'dibatalkan' ? 'done' : 'done',
          ],
          [
            'judul' => 'Pembayaran Dikonfirmasi',
            'waktu' => $p['status_bayar'] === 'lunas'
              ? (!empty($p['dibayar_pada']) ? date("d M Y, H:i", strtotime($p['dibayar_pada'])) . ' WIB' : 'Pembayaran lunas')
              : ($p['status_bayar'] === 'menunggu_verifikasi' ? 'Menunggu verifikasi admin' : 'Menunggu pembayaran'),
            'state' => $p['status_bayar'] === 'lunas' ? 'done' : ($p['status'] === 'menunggu_pembayaran' ? 'active' : 'pending'),
          ],
          [
            'judul' => 'Paket Diproses & Diserahkan ke Kurir',
            'waktu' => in_array($p['status'], ['dikirim', 'selesai'], true) ? 'Paket telah diserahkan ke ' . $kurir_txt : ($p['status'] === 'diproses' ? 'Sedang dikemas oleh tim Sintverse' : 'Menunggu proses pengemasan'),
            'state' => in_array($p['status'], ['dikirim', 'selesai'], true) ? 'done' : ($p['status'] === 'diproses' ? 'active' : 'pending'),
          ],
          [
            'judul' => 'Dalam Perjalanan Menuju Alamat Tujuan',
            'waktu' => $p['status'] === 'dikirim'
              ? 'Sedang dikirim oleh ' . $kurir_txt . (!empty($p['no_resi']) ? ' (Resi: ' . $p['no_resi'] . ')' : '')
              : ($p['status'] === 'selesai' ? 'Paket tiba di alamat tujuan' : 'Menunggu pengiriman'),
            'state' => $p['status'] === 'selesai' ? 'done' : ($p['status'] === 'dikirim' ? 'active' : 'pending'),
          ],
          [
            'judul' => 'Pesanan Diterima',
            'waktu' => $p['status'] === 'selesai' ? 'Pesanan telah dikonfirmasi selesai' : 'Estimasi tiba ' . $est_tiba,
            'state' => $p['status'] === 'selesai' ? 'done' : 'pending',
          ],
        ];
      ?>

      <!-- CARD PELACAKAN PESANAN / ORDER TRACKING (Referensi 4) -->
      <section class="sv-track-card" aria-label="Pelacakan pesanan">
        <div class="sv-track-head">
          <div>
            <h2>PELACAKAN PESANAN / ORDER TRACKING</h2>
            <p class="sv-track-code"><?= e($kode_sv) ?></p>
          </div>
          <div class="sv-track-badges">
            <span class="sv-track-pill s-<?= e($p['status']) ?>">STATUS: <?= e(strtoupper(psn_label_status($p['status']))) ?></span>
            <?php if ($retur): ?>
              <span class="ly-lencana r-<?= e($retur['status']) ?>">Retur: <?= e(rtr_label_status($retur['status'])) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="sv-track-body">
          <p class="sv-track-meta">
            <span>Estimasi Arrival: <strong><?= e($est_tiba) ?></strong></span>
            <span>&bull;</span>
            <span>Kurir: <strong><?= e($kurir_txt) ?></strong> (Resi: <strong id="sv-resi-val"><?= e($resi_txt) ?></strong>)</span>
          </p>

          <?php if ($p['status'] === 'dibatalkan'): ?>
            <p class="notif notif-error" style="margin:12px 0 0;">Pesanan dibatalkan<?= !empty($p['dibatalkan_alasan']) ? ": " . e($p['dibatalkan_alasan']) : "." ?></p>
          <?php else: ?>
            <ol class="sv-timeline">
              <?php foreach ($timeline as $step): ?>
                <li class="sv-tl-item is-<?= e($step['state']) ?>">
                  <span class="sv-tl-dot" aria-hidden="true">
                    <?php if ($step['state'] === 'done'): ?>&#10003;<?php endif; ?>
                  </span>
                  <div class="sv-tl-content">
                    <strong><?= e($step['judul']) ?></strong>
                    <small><?= e($step['waktu']) ?></small>
                  </div>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>

        <div class="sv-track-foot no-print">
          <a href="cs.php?pesanan=<?= (int) $p['id'] ?>" class="sv-tf-btn">&#128222; Hubungi CS</a>
          <button type="button" class="sv-tf-btn" id="btn-salin-resi" data-resi="<?= e(!empty($p['no_resi']) ? $p['no_resi'] : '') ?>">&#128203; Salin Resi</button>
          <a href="#rincian-produk" class="sv-tf-btn">&#9432; Rincian Produk</a>
          <button type="button" class="sv-tf-btn" onclick="window.print()">&#128424; Cetak Invoice</button>
          <?php if ($perlu_bayar): ?>
            <button type="button" class="sv-tf-btn sv-tf-btn-danger" id="btn-toggle-batal-track" aria-expanded="false">&#10005; Batalkan Pesanan</button>
          <?php endif; ?>
        </div>

        <?php if ($perlu_bayar): ?>
          <div id="sv-track-batal-panel" class="sv-track-batal-panel no-print" hidden>
            <form method="post" class="ly-form" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Stok barang akan dikembalikan.');">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="batal">
              <label for="alasan_batal_track">Pilih alasan pembatalan pesanan:</label>
              <div class="sv-track-batal-row">
                <select id="alasan_batal_track" name="alasan_batal" required class="sv-input">
                  <option value="Ingin mengubah alamat atau ukuran">Ingin mengubah alamat atau ukuran</option>
                  <option value="Ingin mengganti metode pembayaran / voucher">Ingin mengganti metode pembayaran / voucher</option>
                  <option value="Berubah pikiran / tidak jadi membeli">Berubah pikiran / tidak jadi membeli</option>
                  <option value="Menemukan harga lebih sesuai">Menemukan harga lebih sesuai</option>
                </select>
                <button type="submit" class="sv-btn-batal-confirm">KONFIRMASI BATALKAN</button>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </section>
      <script>
      (function () {
        var b = document.getElementById('btn-salin-resi');
        if (b) {
          b.addEventListener('click', function () {
            var r = b.getAttribute('data-resi') || '';
            if (!r) { alert('Nomor resi belum tersedia untuk pesanan ini.'); return; }
            if (navigator.clipboard) navigator.clipboard.writeText(r);
            var ori = b.innerHTML;
            b.textContent = '✓ Resi Tersalin!';
            setTimeout(function () { b.innerHTML = ori; }, 1800);
          });
        }
        var btnBatal = document.getElementById('btn-toggle-batal-track');
        var pnlBatal = document.getElementById('sv-track-batal-panel');
        if (btnBatal && pnlBatal) {
          btnBatal.addEventListener('click', function () {
            var open = !pnlBatal.hidden;
            pnlBatal.hidden = open;
            btnBatal.setAttribute('aria-expanded', open ? 'false' : 'true');
          });
        }
      })();
      </script>

      <div class="ly-grid" id="rincian-produk">
        <section class="ly-kartu" aria-labelledby="judul-barang">
          <h2 id="judul-barang">BARANG</h2>
          <?php foreach ($p['items'] as $it): ?>
            <div class="ly-barang">
              <span class="ly-foto"><img src="assets/img/<?= e($it['gambar']) ?>" alt="" onerror="this.style.display='none'"></span>
              <span>
                <strong><?= e($it['nama']) ?></strong><br>
                <span class="ly-kecil">Ukuran <?= e($it['ukuran']) ?> &times; <?= (int) $it['jumlah'] ?></span>
              </span>
              <span class="ly-harga"><?= rupiah($it['harga'] * $it['jumlah']) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="ly-baris"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
          <?php if ($diskon_v > 0): ?>
            <div class="ly-baris k-diskon-baris"><span>Voucher<?= !empty($p['kode_voucher']) ? ' (' . e($p['kode_voucher']) . ')' : '' ?></span><span>&minus;<?= rupiah($diskon_v) ?></span></div>
          <?php endif; ?>
          <div class="ly-baris"><span>Ongkos kirim</span><span><?= (int) $p['ongkir'] === 0 ? 'Gratis' : rupiah($p['ongkir']) ?></span></div>
          <div class="ly-baris ly-total"><span>Total</span><span><?= rupiah($p['total']) ?></span></div>

          <h2 class="ly-sub">ALAMAT PENGIRIMAN</h2>
          <p><?= nl2br(e($p['alamat'])) ?></p>

          <?php if ($p['status'] === 'dikirim' || $p['status'] === 'selesai'): ?>
            <h2 class="ly-sub">PENGIRIMAN</h2>
            <p>No. resi: <strong><?= !empty($p['no_resi']) ? e($p['no_resi']) : '-' ?></strong></p>
          <?php endif; ?>
        </section>

        <aside class="ly-kartu" aria-labelledby="judul-bayar">
          <h2 id="judul-bayar">PEMBAYARAN</h2>

          <?php if ($p['status'] === 'dibatalkan'): ?>
            <p>Pesanan ini sudah dibatalkan, tidak perlu membayar.</p>

          <?php elseif ($p['status_bayar'] === 'lunas'): ?>
            <p><strong>Pembayaran sudah diterima.</strong> Terima kasih!</p>
            <?php if (!empty($p['bukti_bayar'])): ?><p><a href="lihat_bukti.php?id=<?= (int) $p['id'] ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a></p><?php endif; ?>

          <?php elseif ($p['status_bayar'] === 'menunggu_verifikasi'): ?>
            <p><strong>Bukti pembayaran sudah dikirim.</strong> Admin sedang memeriksanya. Kami akan memproses pesananmu setelah pembayaran terverifikasi.</p>
            <p><a href="lihat_bukti.php?id=<?= (int) $p['id'] ?>" target="_blank" rel="noopener">Lihat bukti yang kamu kirim</a></p>

          <?php else: ?>
            <p class="ly-total-bayar" style="color:#7c3aed;"><?= rupiah($p['total']) ?></p>
            <div class="ly-timer-box sv-timer-grad" data-countdown="<?= (int) $sisa_detik ?>" style="border:0;text-align:center;">
              <span class="sv-tg-title">SELESAIKAN PEMBAYARAN DALAM</span>
              <strong class="ly-timer-angka" id="timer-bayar" style="color:#fff;font-size:28px;letter-spacing:2px;">--:--</strong>
              <small style="color:#ede9fe;">Bayar sebelum <strong><?= e(date("d/m/Y H:i", $batas)) ?></strong>, atau pesanan otomatis dibatalkan.</small>
            </div>

            <?php if ($p['status_bayar'] === 'ditolak'): ?>
              <p class="notif notif-error" role="alert">Bukti pembayaran ditolak<?= !empty($p['catatan_bayar']) ? ": " . e($p['catatan_bayar']) : "." ?> Silakan kirim bukti yang benar.</p>
            <?php endif; ?>

            <?php if ($metode): ?>
              <?php if (($metode['tipe'] ?? '') === 'qris'): ?>
                <div class="sv-qris-box" style="margin:14px auto;text-align:center;">
                  <p style="font-weight:700;margin:0 0 8px;color:#4c1d95;">Scan QRIS (DANA / BRI / Semua E-Wallet)</p>
                  <svg viewBox="0 0 120 120" width="160" height="160" role="img" aria-label="QRIS Sintverse">
                    <rect width="120" height="120" fill="#ffffff"/>
                    <rect x="8" y="8" width="28" height="28" fill="#111827"/><rect x="13" y="13" width="18" height="18" fill="#ffffff"/><rect x="17" y="17" width="10" height="10" fill="#111827"/>
                    <rect x="84" y="8" width="28" height="28" fill="#111827"/><rect x="89" y="13" width="18" height="18" fill="#ffffff"/><rect x="93" y="17" width="10" height="10" fill="#111827"/>
                    <rect x="8" y="84" width="28" height="28" fill="#111827"/><rect x="13" y="89" width="18" height="18" fill="#ffffff"/><rect x="17" y="93" width="10" height="10" fill="#111827"/>
                    <path d="M44 10h6v6h-6zm12 0h10v6H56zm16 6h6v10h-6zM44 24h14v6H44zm20 8h10v8H64zM10 44h8v10h-8zm14 4h14v6H24zm20-4h12v12H44zm18 4h10v8H62zm16-4h12v6H78zm18 0h14v10H96zM10 62h12v8H10zm18 0h8v12h-8zm14 4h12v10H42zm18-4h16v8H60zm22 4h10v12H82zm16-4h14v8H98zM44 84h10v8H44zm16 0h12v12H60zm18 6h14v6H78zm20-6h12v14H98zM44 100h16v10H44zm22 4h12v6H66zm18-4h10v10H84zm16 4h12v6h-12z" fill="#111827"/>
                    <rect x="48" y="48" width="24" height="24" rx="4" fill="#7c3aed"/>
                    <text x="60" y="64" text-anchor="middle" fill="#ffffff" font-size="9" font-weight="800" font-family="sans-serif">QRIS</text>
                  </svg>
                  <p class="ly-kecil" style="margin-top:6px;"><strong><?= e($metode['atas_nama'] ?? 'SINTVERSE') ?></strong> &middot; <?= e($metode['rekening']) ?></p>
                </div>
              <?php else: ?>
                <div class="ly-rekening">
                  <p class="ly-kecil">Transfer ke</p>
                  <p><strong><?= e($metode['label'] ?? $metode['nama']) ?></strong></p>
                  <p class="ly-norek" id="norek"><?= e($metode['rekening']) ?></p>
                  <p class="ly-kecil">a.n. <?= e($metode['atas_nama'] ?? '') ?></p>
                  <button type="button" class="ly-salin" data-salin="<?= e($metode['rekening']) ?>">Salin nomor</button>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <p class="notif notif-error">Metode pembayaran untuk pesanan ini sedang tidak tersedia. Hubungi customer service.</p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="ly-form">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="bukti">
              <label for="bukti">Unggah bukti transfer (JPG, PNG, WEBP, maks. 2 MB)</label>
              <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png,image/webp" required>
              <button type="submit" class="ly-tombol">KIRIM BUKTI PEMBAYARAN</button>
            </form>
          <?php endif; ?>

          <?php if ($perlu_bayar): ?>
            <details class="ly-batal-lipat no-print" style="margin-top:14px;">
              <summary class="ly-teks" style="cursor:pointer; color:#be123c; font-weight:600;">Batalkan pesanan ini</summary>
              <form method="post" class="ly-form" style="margin-top:10px; padding:12px; border:1px solid #fecdd3; border-radius:10px; background:#fff1f3;" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Stok barang akan dikembalikan.');">
                <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                <input type="hidden" name="aksi" value="batal">
                <label for="alasan_batal" style="color:#9f1239; margin-top:0;">Alasan pembatalan</label>
                <select id="alasan_batal" name="alasan_batal" required>
                  <option value="Ingin mengubah alamat atau ukuran">Ingin mengubah alamat atau ukuran</option>
                  <option value="Ingin mengganti metode pembayaran / voucher">Ingin mengganti metode pembayaran / voucher</option>
                  <option value="Berubah pikiran / tidak jadi membeli">Berubah pikiran / tidak jadi membeli</option>
                  <option value="Menemukan harga lebih sesuai">Menemukan harga lebih sesuai</option>
                </select>
                <button type="submit" class="ly-tombol" style="background:#e11d48; width:100%; margin-top:10px;">KONFIRMASI BATALKAN PESANAN</button>
              </form>
            </details>
          <?php endif; ?>

          <?php if ($p['status'] === 'dikirim'): ?>
            <form method="post" class="ly-form">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="terima">
              <button type="submit" class="ly-tombol">PESANAN SUDAH DITERIMA</button>
              <p class="ly-kecil" style="margin-top:8px;">Pesanan yang sudah dikirim lebih dari <?= PSN_HARI_TERIMA_OTOMATIS ?> hari akan otomatis ditandai selesai / diterima.</p>
            </form>
          <?php endif; ?>

          <p class="ly-bantuan">Ada kendala dengan pesanan ini? <a href="cs.php?pesanan=<?= (int) $p['id'] ?>">Hubungi customer service</a></p>
        </aside>
      </div>

      <?php if ($retur || $bisa_retur): ?>
        <section class="ly-kartu ly-retur" id="blok-retur" aria-labelledby="judul-retur">
          <h2 id="judul-retur">RETUR BARANG (PENGEMBALIAN / PENUKARAN)</h2>

          <?php if ($retur): ?>
            <div class="ly-retur-info">
              <div class="ly-baris">
                <span>Status retur</span>
                <span class="ly-lencana r-<?= e($retur['status']) ?>"><?= e(rtr_label_status($retur['status'])) ?></span>
              </div>
              <div class="ly-baris">
                <span>Alasan</span>
                <strong><?= e($retur['alasan']) ?></strong>
              </div>
              <div class="ly-baris">
                <span>Solusi yang dipilih</span>
                <strong><?= e(rtr_label_solusi($retur['solusi'])) ?></strong>
              </div>
              <div class="ly-baris">
                <span>Tanggal pengajuan</span>
                <span><?= e(date("d/m/Y H:i", strtotime($retur['dibuat_pada']))) ?></span>
              </div>
              <?php if (!empty($retur['resi_retur'])): ?>
                <div class="ly-baris">
                  <span>No. resi pengiriman balik</span>
                  <strong><?= e($retur['resi_retur']) ?></strong>
                </div>
              <?php endif; ?>

              <div class="ly-retur-blok">
                <p class="ly-kecil">Detail keluhan</p>
                <p><?= nl2br(e($retur['deskripsi'])) ?></p>
              </div>

              <div class="ly-retur-blok">
                <p class="ly-kecil">Foto bukti barang</p>
                <a href="lihat_bukti_retur.php?id=<?= (int) $retur['id'] ?>" target="_blank" rel="noopener">
                  <img src="lihat_bukti_retur.php?id=<?= (int) $retur['id'] ?>" alt="Bukti foto retur" class="ly-retur-foto">
                </a>
              </div>

              <?php if (!empty($retur['catatan_admin'])): ?>
                <div class="ly-retur-catatan <?= $retur['status'] === 'ditolak' ? 'ditolak' : '' ?>">
                  <strong><?= $retur['status'] === 'ditolak' ? 'Alasan penolakan dari admin' : 'Catatan / Instruksi dari admin' ?></strong>
                  <p><?= nl2br(e($retur['catatan_admin'])) ?></p>
                </div>
              <?php endif; ?>

              <?php if ($retur['status'] === 'disetujui'): ?>
                <form method="post" class="ly-form ly-retur-resi">
                  <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                  <input type="hidden" name="aksi" value="kirim_resi_retur">
                  <label for="resi_retur">Nomor resi pengiriman balik</label>
                  <div class="ly-retur-resi-grup">
                    <input type="text" id="resi_retur" name="resi_retur" maxlength="60" placeholder="Contoh: JNE1234567890" required>
                    <button type="submit" class="ly-tombol">KIRIM RESI BALIK</button>
                  </div>
                </form>
              <?php endif; ?>
            </div>

          <?php elseif ($bisa_retur): ?>
            <p class="ly-kecil">Barang yang diterima tidak sesuai, rusak/cacat, salah ukuran/warna, atau jumlahnya kurang? Kamu bisa mengajukan pengembalian atau penukaran barang di sini.</p>
            <details class="ly-retur-lipat" <?= $buka_retur ? 'open' : '' ?>>
              <summary class="ly-tombol ly-tombol-outline">AJUKAN RETUR BARANG</summary>
              <form method="post" enctype="multipart/form-data" class="ly-form">
                <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                <input type="hidden" name="aksi" value="ajukan_retur">

                <label for="alasan">Alasan retur</label>
                <select id="alasan" name="alasan" required>
                  <option value="">-- Pilih alasan --</option>
                  <?php foreach (RTR_ALASAN as $al): ?>
                    <option value="<?= e($al) ?>" <?= (($_POST['alasan'] ?? '') === $al) ? 'selected' : '' ?>><?= e($al) ?></option>
                  <?php endforeach; ?>
                </select>

                <label for="solusi">Solusi yang diinginkan</label>
                <select id="solusi" name="solusi" required>
                  <?php foreach (RTR_SOLUSI as $kode => $label): ?>
                    <option value="<?= e($kode) ?>" <?= (($_POST['solusi'] ?? '') === $kode) ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>

                <label for="deskripsi">Penjelasan detail keluhan (minimal 10 karakter)</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" minlength="10" maxlength="<?= RTR_MAKS_DESKRIPSI ?>" placeholder="Ceritakan kondisi barang yang diterima secara jelas..." required><?= e($_POST['deskripsi'] ?? '') ?></textarea>

                <label for="bukti_foto">Unggah foto bukti barang (JPG, PNG, WEBP, maks. 2 MB)</label>
                <input type="file" id="bukti_foto" name="bukti_foto" accept="image/jpeg,image/png,image/webp" required>

                <button type="submit" class="ly-tombol">KIRIM PENGAJUAN RETUR</button>
              </form>
            </details>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php include "includes/footer.php"; ?>
