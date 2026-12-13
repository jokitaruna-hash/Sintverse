<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/cs_fungsi.php";
require_once "includes/retur_fungsi.php";
require_once "includes/ulasan_fungsi.php";

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}
$uid      = (int) $_SESSION['user']['id'];
$daftar   = [];
$db_error = "";
$cs_baru  = 0;

$tab = $_GET['tab'] ?? 'semua';
$tab_valid = ['semua', 'belum_bayar', 'dikemas', 'dikirim', 'penilaian', 'selesai', 'dibatalkan'];
if (!in_array($tab, $tab_valid, true)) {
  $tab = 'semua';
}

$hitung = [
  'semua'       => 0,
  'belum_bayar' => 0,
  'dikemas'     => 0,
  'dikirim'     => 0,
  'penilaian'   => 0,
];

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  psn_batalkan_kedaluwarsa($koneksi);

  $ada_retur  = rtr_tersedia($koneksi);
  $ada_ulasan = uls_tabel_ada($koneksi);

  $kolom_retur = $ada_retur ? "r.status AS status_retur" : "NULL AS status_retur";
  $join_retur  = $ada_retur ? "LEFT JOIN retur_pesanan r ON r.pesanan_id = p.id" : "";

  if ($ada_ulasan) {
    $kolom_nilai = "(SELECT COUNT(*) FROM detail_pesanan dp2
                     LEFT JOIN ulasan_produk u2 ON u2.id_pesanan = p.id AND u2.id_produk = dp2.id_produk AND u2.id_user = p.id_user
                     WHERE dp2.id_pesanan = p.id AND u2.id IS NULL) AS belum_diulas,
                    (SELECT dp3.id_produk FROM detail_pesanan dp3
                     LEFT JOIN ulasan_produk u3 ON u3.id_pesanan = p.id AND u3.id_produk = dp3.id_produk AND u3.id_user = p.id_user
                     WHERE dp3.id_pesanan = p.id AND u3.id IS NULL
                     ORDER BY dp3.id ASC LIMIT 1) AS id_produk_ulas";
  } else {
    $kolom_nilai = "(SELECT COUNT(*) FROM detail_pesanan WHERE id_pesanan = p.id) AS belum_diulas,
                    (SELECT id_produk FROM detail_pesanan WHERE id_pesanan = p.id ORDER BY id ASC LIMIT 1) AS id_produk_ulas";
  }

  $sql = "SELECT p.id, p.total, p.status, p.status_bayar, p.tanggal,
                 (SELECT SUM(jumlah) FROM detail_pesanan WHERE id_pesanan = p.id) AS jml,
                 $kolom_retur,
                 $kolom_nilai
          FROM pesanan p
          $join_retur
          WHERE p.id_user = ?
          ORDER BY p.tanggal DESC, p.id DESC";

  $st = mysqli_prepare($koneksi, $sql);
  mysqli_stmt_bind_param($st, "i", $uid);
  mysqli_stmt_execute($st);
  $hasil = mysqli_stmt_get_result($st);
  $semua_pesanan = [];
  while ($r = mysqli_fetch_assoc($hasil)) {
    $semua_pesanan[] = $r;
    $hitung['semua']++;

    $is_belum_bayar = ($r['status'] === 'menunggu_pembayaran');
    $is_dikemas     = ($r['status'] === 'diproses');
    $is_dikirim     = ($r['status'] === 'dikirim');
    $is_penilaian   = ($r['status'] === 'selesai' && (int) $r['belum_diulas'] > 0);

    if ($is_belum_bayar) { $hitung['belum_bayar']++; }
    if ($is_dikemas)     { $hitung['dikemas']++; }
    if ($is_dikirim)     { $hitung['dikirim']++; }
    if ($is_penilaian)   { $hitung['penilaian']++; }

    $cocok = false;
    if ($tab === 'semua') {
      $cocok = true;
    } elseif ($tab === 'belum_bayar' && $is_belum_bayar) {
      $cocok = true;
    } elseif ($tab === 'dikemas' && $is_dikemas) {
      $cocok = true;
    } elseif ($tab === 'dikirim' && $is_dikirim) {
      $cocok = true;
    } elseif ($tab === 'penilaian' && $is_penilaian) {
      $cocok = true;
    } elseif ($tab === 'selesai' && $r['status'] === 'selesai') {
      $cocok = true;
    } elseif ($tab === 'dibatalkan' && $r['status'] === 'dibatalkan') {
      $cocok = true;
    }

    if ($cocok) {
      $daftar[] = $r;
    }
  }
  $cs_baru = cs_belum_dibaca_user($koneksi, $uid);
} catch (Throwable $e) {
  $db_error = (stripos($e->getMessage(), "Unknown column") !== false)
    ? "Database belum diperbarui. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu."
    : "Riwayat pesanan belum bisa dimuat. Pastikan database sudah aktif.";
}

$label_tab_aktif = [
  'semua'       => 'Semua Pesanan',
  'belum_bayar' => 'Belum Bayar',
  'dikemas'     => 'Dikemas',
  'dikirim'     => 'Dikirim',
  'penilaian'   => 'Beri Penilaian',
  'selesai'     => 'Selesai',
  'dibatalkan'  => 'Dibatalkan',
];

$judul_halaman = "Pesanan Saya - Sintverse";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/detail.css", "assets/css/layanan.css"];
include "includes/header.php";
?>

  <main class="container">
    <nav class="breadcrumb" aria-label="Jejak halaman"><a href="index.php">Beranda</a> / Pesanan saya</nav>
    <h1>PESANAN SAYA</h1>
    <p class="ly-sapaan">Halo, <?= e($_SESSION['user']['nama']) ?>.
      <a href="cs.php">Customer service<?= $cs_baru > 0 ? ' (' . $cs_baru . ' balasan baru)' : '' ?></a></p>

    <!-- Widget Status Pesanan Saya (Belum Bayar, Dikemas, Dikirim, Beri Penilaian) -->
    <section class="psn-hub-card" aria-label="Status Pesanan Saya">
      <div class="psn-hub-head">
        <span class="psn-hub-title">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
            <rect x="9" y="3" width="6" height="4" rx="1"></rect>
            <line x1="9" y1="12" x2="15" y2="12"></line>
            <line x1="9" y1="16" x2="13" y2="16"></line>
          </svg>
          Pesanan Saya
        </span>
        <a href="riwayat.php?tab=semua" class="psn-hub-all">
          Lihat Semua Pesanan (<?= (int) $hitung['semua'] ?>) &rsaquo;
        </a>
      </div>

      <div class="psn-hub-grid">
        <a href="riwayat.php?tab=belum_bayar" class="psn-hub-item <?= $tab === 'belum_bayar' ? 'aktif' : '' ?>">
          <span class="psn-hub-ikon">
            <?php if ($hitung['belum_bayar'] > 0): ?>
              <span class="psn-hub-badge"><?= (int) $hitung['belum_bayar'] ?></span>
            <?php endif; ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
              <circle cx="17" cy="14.5" r="1"></circle>
            </svg>
          </span>
          <span class="psn-hub-label">Belum Bayar</span>
        </a>

        <a href="riwayat.php?tab=dikemas" class="psn-hub-item <?= $tab === 'dikemas' ? 'aktif' : '' ?>">
          <span class="psn-hub-ikon">
            <?php if ($hitung['dikemas'] > 0): ?>
              <span class="psn-hub-badge"><?= (int) $hitung['dikemas'] ?></span>
            <?php endif; ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
              <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
              <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
          </span>
          <span class="psn-hub-label">Dikemas</span>
        </a>

        <a href="riwayat.php?tab=dikirim" class="psn-hub-item <?= $tab === 'dikirim' ? 'aktif' : '' ?>">
          <span class="psn-hub-ikon">
            <?php if ($hitung['dikirim'] > 0): ?>
              <span class="psn-hub-badge"><?= (int) $hitung['dikirim'] ?></span>
            <?php endif; ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="1" y="3" width="15" height="13"></rect>
              <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
              <circle cx="5.5" cy="18.5" r="2.5"></circle>
              <circle cx="18.5" cy="18.5" r="2.5"></circle>
            </svg>
          </span>
          <span class="psn-hub-label">Dikirim</span>
        </a>

        <a href="riwayat.php?tab=penilaian" class="psn-hub-item <?= $tab === 'penilaian' ? 'aktif' : '' ?>">
          <span class="psn-hub-ikon">
            <?php if ($hitung['penilaian'] > 0): ?>
              <span class="psn-hub-badge"><?= (int) $hitung['penilaian'] ?></span>
            <?php endif; ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="9"></circle>
              <polygon points="12 7.5 13.45 10.44 16.7 10.91 14.35 13.2 14.9 16.43 12 14.9 9.1 16.43 9.65 13.2 7.3 10.91 10.55 10.44 12 7.5"></polygon>
            </svg>
          </span>
          <span class="psn-hub-label">Beri Penilaian</span>
        </a>
      </div>
    </section>

    <div class="pil-row" style="margin-bottom:18px;">
      <a href="riwayat.php?tab=semua" class="pil" <?= $tab === 'semua' ? 'aria-current="page"' : '' ?>>Semua (<?= (int) $hitung['semua'] ?>)</a>
      <a href="riwayat.php?tab=belum_bayar" class="pil" <?= $tab === 'belum_bayar' ? 'aria-current="page"' : '' ?>>Belum Bayar (<?= (int) $hitung['belum_bayar'] ?>)</a>
      <a href="riwayat.php?tab=dikemas" class="pil" <?= $tab === 'dikemas' ? 'aria-current="page"' : '' ?>>Dikemas (<?= (int) $hitung['dikemas'] ?>)</a>
      <a href="riwayat.php?tab=dikirim" class="pil" <?= $tab === 'dikirim' ? 'aria-current="page"' : '' ?>>Dikirim (<?= (int) $hitung['dikirim'] ?>)</a>
      <a href="riwayat.php?tab=penilaian" class="pil" <?= $tab === 'penilaian' ? 'aria-current="page"' : '' ?>>Beri Penilaian (<?= (int) $hitung['penilaian'] ?>)</a>
      <a href="riwayat.php?tab=selesai" class="pil" <?= $tab === 'selesai' ? 'aria-current="page"' : '' ?>>Selesai</a>
      <a href="riwayat.php?tab=dibatalkan" class="pil" <?= $tab === 'dibatalkan' ? 'aria-current="page"' : '' ?>>Dibatalkan</a>
    </div>

    <?php if ($db_error): ?>
      <p class="notif notif-error" role="alert"><?= e($db_error) ?></p>
    <?php elseif (!$daftar): ?>
      <div class="k-kosong">
        <p><?= $tab === 'semua' ? 'Kamu belum punya pesanan.' : 'Tidak ada pesanan di kategori "' . e($label_tab_aktif[$tab] ?? $tab) . '".' ?></p>
        <p style="margin-top:12px"><a href="<?= $tab === 'semua' ? 'index.php#katalog' : 'riwayat.php?tab=semua' ?>"><?= $tab === 'semua' ? 'Mulai belanja' : 'Lihat semua pesanan' ?></a></p>
      </div>
    <?php else: ?>
      <div class="ly-daftar">
        <?php foreach ($daftar as $r):
          $perlu_bayar = $r['status'] === 'menunggu_pembayaran' && in_array($r['status_bayar'], ['belum', 'ditolak'], true);
          $bisa_nilai  = $r['status'] === 'selesai' && (int) ($r['belum_diulas'] ?? 0) > 0 && (int) ($r['id_produk_ulas'] ?? 0) > 0;
        ?>
          <article class="ly-pesanan">
            <div>
              <p class="ly-no">Pesanan #<?= (int) $r['id'] ?></p>
              <p class="ly-kecil"><?= e(date("d/m/Y H:i", strtotime($r['tanggal']))) ?> &middot; <?= (int) $r['jml'] ?> barang</p>
              <p class="ly-lencana-baris">
                <span class="ly-lencana s-<?= e($r['status']) ?>"><?= e(psn_label_status($r['status'])) ?></span>
                <?php if ($r['status'] !== 'dibatalkan'): ?>
                  <span class="ly-lencana b-<?= e($r['status_bayar']) ?>"><?= e(psn_label_bayar($r['status_bayar'])) ?></span>
                <?php endif; ?>
                <?php if (!empty($r['status_retur'])): ?>
                  <span class="ly-lencana r-<?= e($r['status_retur']) ?>">Retur: <?= e(rtr_label_status($r['status_retur'])) ?></span>
                <?php endif; ?>
              </p>
            </div>
            <div class="ly-kanan">
              <p class="ly-harga"><?= rupiah($r['total']) ?></p>
              <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; align-items:center;">
                <?php if ($bisa_nilai): ?>
                  <a href="produk_detail.php?id=<?= (int) $r['id_produk_ulas'] ?>#ulasan" class="psn-nilai-btn">&#9733; BERI PENILAIAN</a>
                <?php endif; ?>
                <a href="pesanan_detail.php?id=<?= (int) $r['id'] ?>" class="ly-tombol"><?= $perlu_bayar ? 'BAYAR SEKARANG' : 'LIHAT DETAIL' ?></a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

<?php include "includes/footer.php"; ?>
