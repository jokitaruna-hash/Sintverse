<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/voucher_fungsi.php";

// Kesalahan yang aman ditampilkan ke pembeli (stok kurang, produk dihapus, dll.)
class PesananGagal extends Exception {}

$judul_halaman = "Keranjang - Sintverse";
$css_tambahan  = ["assets/css/detail.css", "assets/css/layanan.css"];
$error  = "";
$sukses = "";

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
  $_SESSION['keranjang'] = [];
}

// Hitung total qty per produk untuk promo "Beli 2 Extra Diskon 30%"
function hitung_diskon_beli2($items_dengan_harga) {
  $qty_per_produk = [];
  foreach ($items_dengan_harga as $it) {
    $pid = (int) ($it['id'] ?? 0);
    $qty_per_produk[$pid] = ($qty_per_produk[$pid] ?? 0) + (int) ($it['jumlah'] ?? 0);
  }
  $diskon = 0;
  foreach ($items_dengan_harga as $it) {
    $pid = (int) ($it['id'] ?? 0);
    if (($qty_per_produk[$pid] ?? 0) >= 2) {
      $diskon += (int) floor(((int) $it['harga'] * (int) $it['jumlah']) * 0.30);
    }
  }
  return $diskon;
}

// Hitung subtotal setelah diskon Beli 2 untuk validasi voucher
function hitung_subtotal_keranjang($semua_produk) {
  $sub = 0;
  $baris_tmp = [];
  foreach ($_SESSION['keranjang'] as $item) {
    $p = cari_produk($semua_produk, $item['id'] ?? 0);
    if ($p && empty($p['link_tiktok'])) {
      $qty = (int) ($item['jumlah'] ?? 0);
      $sub += (int) $p['harga'] * $qty;
      $baris_tmp[] = ['id' => (int) $p['id'], 'harga' => (int) $p['harga'], 'jumlah' => $qty];
    }
  }
  return max(0, $sub - hitung_diskon_beli2($baris_tmp));
}

// Koneksi database opsional (dipakai untuk cek tabel voucher jika aktif)
$koneksi_vcr = null;
try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  $koneksi_vcr = $koneksi;
} catch (Throwable $e) {
  $koneksi_vcr = null;
}

// ---------- Aksi dari form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_token_toko();
  $aksi  = $_POST['aksi'] ?? '';
  $kunci = $_POST['kunci'] ?? '';

  if ($aksi === 'tambah' || $aksi === 'kurang') {
    if (isset($_SESSION['keranjang'][$kunci])) {
      $p    = cari_produk($semua_produk, $_SESSION['keranjang'][$kunci]['id']);
      $stok = (int) ($p['stok'] ?? 20);
      $baru = $_SESSION['keranjang'][$kunci]['jumlah'] + ($aksi === 'tambah' ? 1 : -1);
      if ($baru < 1) {
        unset($_SESSION['keranjang'][$kunci]);
      } elseif ($baru <= $stok) {
        $_SESSION['keranjang'][$kunci]['jumlah'] = $baru;
      } else {
        $error = "Stok tidak cukup untuk menambah jumlah.";
      }
    }
  } elseif ($aksi === 'hapus') {
    unset($_SESSION['keranjang'][$kunci]);

  } elseif ($aksi === 'terapkan_voucher') {
    $kode_input = vcr_bersih_kode($_POST['kode_voucher'] ?? '');
    $sub_cek    = hitung_subtotal_keranjang($semua_produk);
    list($ok_v, $pesan_v, $data_v) = vcr_validasi($koneksi_vcr, $kode_input, $sub_cek);
    if ($ok_v && $data_v) {
      $_SESSION['voucher_kode'] = $data_v['kode'];
      $sukses = $pesan_v;
    } else {
      unset($_SESSION['voucher_kode']);
      $error = $pesan_v;
    }

  } elseif ($aksi === 'hapus_voucher') {
    unset($_SESSION['voucher_kode']);
    $sukses = "Voucher dilepas dari keranjang.";

  } elseif ($aksi === 'checkout') {
    $alamat = trim($_POST['alamat'] ?? '');
    $metode = (string) ($_POST['metode'] ?? '');
    $metode_aktif = psn_metode_aktif();

    if (!isset($_SESSION['user'])) {
      header("Location: login.php");
      exit;
    }
    if ($_SESSION['keranjang'] === []) {
      $error = "Keranjang masih kosong.";
    } elseif ($alamat === '') {
      $error = "Isi alamat pengiriman dulu ya.";
    } elseif (strlen($alamat) > 1000) {
      $error = "Alamat terlalu panjang, ringkas sedikit ya.";
    } elseif (!$metode_aktif) {
      $error = "Metode pembayaran belum diatur oleh admin. Hubungi customer service.";
    } elseif (!isset($metode_aktif[$metode])) {
      $error = "Pilih metode pembayaran dulu ya.";
    } else {
      try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        if (!$koneksi_vcr) {
          require __DIR__ . "/config/koneksi.php";
          $koneksi_vcr = $koneksi;
        }
        mysqli_begin_transaction($koneksi_vcr);

        // Harga dan stok selalu diambil ulang dari database, bukan dari keranjang
        $baris = [];
        $total = 0;
        $cek = mysqli_prepare($koneksi_vcr, "SELECT nama, harga, stok FROM produk WHERE id = ? FOR UPDATE");
        foreach ($_SESSION['keranjang'] as $item) {
          $pid = (int) $item['id'];
          mysqli_stmt_bind_param($cek, "i", $pid);
          mysqli_stmt_execute($cek);
          $row = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
          if (!$row) { throw new PesananGagal("Ada produk di keranjang yang sudah tidak dijual."); }
          if ((int) $row['stok'] < (int) $item['jumlah']) {
            throw new PesananGagal("Stok \"" . $row['nama'] . "\" tidak cukup.");
          }
          $baris[] = ["id" => $pid, "ukuran" => $item['ukuran'], "jumlah" => (int) $item['jumlah'], "harga" => (int) $row['harga']];
          $total  += (int) $row['harga'] * (int) $item['jumlah'];
        }

        // Hitung Promo "Beli 2 Extra Diskon 30%" di server
        $diskon_beli2 = hitung_diskon_beli2($baris);
        $total_setelah_beli2 = max(0, $total - $diskon_beli2);

        // Validasi ulang voucher di server saat checkout (anti manipulasi client)
        $kode_voucher   = null;
        $diskon_voucher = 0;
        $sesi_vcr       = vcr_bersih_kode($_SESSION['voucher_kode'] ?? '');
        if ($sesi_vcr !== '') {
          list($ok_v, $pesan_v, $data_v, $potongan_v) = vcr_validasi($koneksi_vcr, $sesi_vcr, $total_setelah_beli2);
          if (!$ok_v || !$data_v) {
            unset($_SESSION['voucher_kode']);
            throw new PesananGagal($pesan_v);
          }
          if (!empty($data_v['id']) && !vcr_pakai_kuota($koneksi_vcr, (int) $data_v['id'])) {
            unset($_SESSION['voucher_kode']);
            throw new PesananGagal("Kuota voucher \"" . $data_v['kode'] . "\" baru saja habis.");
          }
          $kode_voucher   = $data_v['kode'];
          $diskon_voucher = (int) $potongan_v;
        }

        $uid           = (int) $_SESSION['user']['id'];
        $kurir_pilih   = (string) ($_POST['kurir'] ?? 'jne_reg');
        $wilayah_pilih = (string) ($_POST['wilayah'] ?? 'jabodetabek');
        $ongkir        = psn_hitung_ongkir($total_setelah_beli2, $kurir_pilih, $wilayah_pilih);
        $label_kurir   = psn_daftar_kurir()[$kurir_pilih]['nama'] ?? 'Reguler';
        $label_wilayah = psn_daftar_wilayah()[$wilayah_pilih]['nama'] ?? 'Indonesia';
        $alamat        = "[Kurir: $label_kurir | Wilayah: $label_wilayah] " . $alamat;
        $total_diskon  = $diskon_beli2 + $diskon_voucher;
        if ($diskon_beli2 > 0) {
          $kode_voucher = $kode_voucher ? ($kode_voucher . ' + BELI2(-30%)') : 'BELI2(-30%)';
        }
        $diskon_voucher = $total_diskon;
        $grand  = max(0, $total - $total_diskon) + $ongkir;

        if (vcr_kolom_pesanan_ada($koneksi_vcr)) {
          $ins = mysqli_prepare($koneksi_vcr,
            "INSERT INTO pesanan (id_user, total, ongkir, kode_voucher, diskon_voucher, alamat, metode_bayar, status, status_bayar)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu_pembayaran', 'belum')");
          mysqli_stmt_bind_param($ins, "iiisiss", $uid, $grand, $ongkir, $kode_voucher, $diskon_voucher, $alamat, $metode);
        } else {
          $ins = mysqli_prepare($koneksi_vcr,
            "INSERT INTO pesanan (id_user, total, ongkir, alamat, metode_bayar, status, status_bayar)
             VALUES (?, ?, ?, ?, ?, 'menunggu_pembayaran', 'belum')");
          mysqli_stmt_bind_param($ins, "iiiss", $uid, $grand, $ongkir, $alamat, $metode);
        }
        mysqli_stmt_execute($ins);
        $no_pesanan = mysqli_insert_id($koneksi_vcr);

        $det = mysqli_prepare($koneksi_vcr, "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, ukuran, harga) VALUES (?, ?, ?, ?, ?)");
        $kur = mysqli_prepare($koneksi_vcr, "UPDATE produk SET stok = stok - ? WHERE id = ?");
        foreach ($baris as $b) {
          mysqli_stmt_bind_param($det, "iiisi", $no_pesanan, $b['id'], $b['jumlah'], $b['ukuran'], $b['harga']);
          mysqli_stmt_execute($det);
          mysqli_stmt_bind_param($kur, "ii", $b['jumlah'], $b['id']);
          mysqli_stmt_execute($kur);
        }

        mysqli_commit($koneksi_vcr);
        $_SESSION['keranjang'] = [];
        unset($_SESSION['voucher_kode']);
        header("Location: pesanan_detail.php?id=" . $no_pesanan . "&info=baru");
        exit;
      } catch (PesananGagal $ex) {
        if ($koneksi_vcr instanceof mysqli) { mysqli_rollback($koneksi_vcr); }
        $error = $ex->getMessage();
      } catch (Throwable $ex) {
        if ($koneksi_vcr instanceof mysqli) { try { mysqli_rollback($koneksi_vcr); } catch (Throwable $x) {} }
        $error = (stripos($ex->getMessage(), "Unknown column") !== false)
          ? "Database belum diperbarui. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu."
          : "Checkout gagal. Pastikan database sudah tersambung lalu coba lagi.";
      }
    }
  }

  if ($error === "" && !in_array($aksi, ['checkout', 'terapkan_voucher', 'hapus_voucher'], true)) {
    header("Location: keranjang.php");
    exit;
  }
}

if (($_GET['pesan'] ?? '') === 'berhasil') {
  $sukses = "Pesanan #" . (int) ($_GET['no'] ?? 0) . " berhasil dibuat dan sedang diproses.";
}

// ---------- Susun isi keranjang untuk ditampilkan ----------
$isi            = [];
$subtotal       = 0;
$baris_tampil   = [];
$qty_produk_map = [];
foreach ($_SESSION['keranjang'] as $kunci => $item) {
  $p = cari_produk($semua_produk, $item['id']);
  if (!$p || !empty($p['link_tiktok'])) { unset($_SESSION['keranjang'][$kunci]); continue; }
  $jumlah = (int) $item['jumlah'];
  $pid    = (int) $p['id'];
  $isi[]  = ["kunci" => $kunci, "p" => $p, "ukuran" => $item['ukuran'], "jumlah" => $jumlah];
  $subtotal += $p['harga'] * $jumlah;
  $baris_tampil[] = ["id" => $pid, "harga" => (int) $p['harga'], "jumlah" => $jumlah];
  $qty_produk_map[$pid] = ($qty_produk_map[$pid] ?? 0) + $jumlah;
}

$diskon_beli2_tampil = hitung_diskon_beli2($baris_tampil);
$subtotal_bersih     = max(0, $subtotal - $diskon_beli2_tampil);

// Evaluasi voucher aktif di sesi terhadap subtotal terkini
$voucher_aktif  = null;
$diskon_tampil  = 0;
if ($subtotal_bersih > 0 && !empty($_SESSION['voucher_kode'])) {
  list($ok_v, $pesan_v, $data_v, $pot_v) = vcr_validasi($koneksi_vcr, $_SESSION['voucher_kode'], $subtotal_bersih);
  if ($ok_v && $data_v) {
    $voucher_aktif = $data_v;
    $diskon_tampil = (int) $pot_v;
  } else {
    unset($_SESSION['voucher_kode']);
    if ($error === '') { $error = $pesan_v; }
  }
} elseif ($subtotal_bersih <= 0) {
  unset($_SESSION['voucher_kode']);
}

$batas_gratis   = PSN_BATAS_GRATIS;
$kurir_tampil   = (string) ($_POST['kurir'] ?? 'jne_reg');
$wilayah_tampil = (string) ($_POST['wilayah'] ?? 'jabodetabek');
$ongkir_tampil  = psn_hitung_ongkir($subtotal_bersih, $kurir_tampil, $wilayah_tampil);
$total_tampil   = max(0, $subtotal_bersih - $diskon_tampil) + $ongkir_tampil;
$metode_pilihan = psn_metode_aktif();
$metode_dipilih = (string) ($_POST['metode'] ?? '');

// Auto-isi alamat pengiriman dari data profil user jika form belum diisi
$alamat_default = (string) ($_POST['alamat'] ?? '');
if ($alamat_default === '' && isset($_SESSION['user']) && $koneksi_vcr instanceof mysqli) {
  try {
    $st_al = mysqli_prepare($koneksi_vcr, "SELECT nama, telepon, alamat FROM users WHERE id = ? LIMIT 1");
    $uid_al = (int) $_SESSION['user']['id'];
    mysqli_stmt_bind_param($st_al, "i", $uid_al);
    mysqli_stmt_execute($st_al);
    $row_al = mysqli_fetch_assoc(mysqli_stmt_get_result($st_al));
    mysqli_stmt_close($st_al);
    if ($row_al && trim((string) ($row_al['alamat'] ?? '')) !== '') {
      $telp_al = trim((string) ($row_al['telepon'] ?? ''));
      $alamat_default = trim((string) $row_al['alamat']) . ($telp_al !== '' ? "
Telp: " . $telp_al : '');
    }
  } catch (Throwable $e) {
    // Kolom alamat/telepon belum ada -> biarkan kosong
  }
}

include "includes/header.php";
?>

  <main class="container sv-checkout-page">
    <div class="sv-checkout-shell">
      <header class="sv-checkout-header">
        <h1>CHECKOUT / PEMBAYARAN</h1>
        <ol class="sv-stepper" aria-label="Tahapan checkout">
          <li class="done"><span>1. Keranjang</span> <i aria-hidden="true">&#10003;</i></li>
          <li class="sep" aria-hidden="true">&rsaquo;</li>
          <li class="done"><span>2. Pengiriman</span> <i aria-hidden="true">&#10003;</i></li>
          <li class="sep" aria-hidden="true">&rsaquo;</li>
          <li class="active"><span>3. Pembayaran (Aktif)</span></li>
        </ol>
      </header>

      <?php if ($sukses): ?><p class="notif" role="status"><?= e($sukses) ?></p><?php endif; ?>
      <?php if ($error):  ?><p class="notif notif-error" role="alert"><?= e($error) ?></p><?php endif; ?>

      <?php if (!$isi): ?>
        <div class="k-kosong">
          <p>Keranjangmu masih kosong.</p>
          <p style="margin-top:12px"><a href="index.php" class="sv-btn-primary" style="display:inline-flex;align-items:center;padding:0 24px;text-decoration:none;width:auto;">Mulai Belanja</a></p>
        </div>
      <?php else:
        $default_metode = $metode_dipilih !== '' && isset($metode_pilihan[$metode_dipilih])
          ? $metode_dipilih
          : (isset($metode_pilihan['qris']) ? 'qris' : (string) array_key_first($metode_pilihan));
      ?>
        <div class="sv-checkout-grid">

          <!-- KOLOM KIRI: Item Keranjang + Pengiriman + Metode Pembayaran (DANA, BRI, QRIS) -->
          <div class="sv-checkout-left">

            <section class="sv-card">
              <h2 class="sv-card-title">PRODUK DI KERANJANG (<?= count($isi) ?>)</h2>
              <div class="k-daftar sv-k-list">
                <?php foreach ($isi as $it): $p = $it['p']; ?>
                  <div class="k-item sv-k-item">
                    <a href="<?= link_detail($p) ?>" class="k-foto" aria-label="Lihat <?= e($p['nama']) ?>">
                      <img src="assets/img/<?= e($p['gambar']) ?>" alt="" onerror="this.style.display='none'">
                    </a>
                    <div>
                      <p class="k-nama"><a href="<?= link_detail($p) ?>"><?= e($p['nama']) ?></a></p>
                      <p class="k-meta"><?= e($p['kategori']) ?> &middot; Ukuran <?= e($it['ukuran']) ?></p>
                      <p class="k-harga"><?= rupiah($p['harga']) ?></p>
                      <?php if (($qty_produk_map[(int) $p['id']] ?? 0) >= 2): ?>
                        <span class="promo" style="margin-top:6px; display:inline-block;">PROMO BELI 2: EXTRA DISKON 30% AKTIF</span>
                      <?php endif; ?>
                    </div>
                    <div class="k-aksi">
                      <form method="post" class="k-jumlah">
                        <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                        <input type="hidden" name="kunci" value="<?= e($it['kunci']) ?>">
                        <button type="submit" name="aksi" value="kurang" aria-label="Kurangi jumlah">&minus;</button>
                        <span aria-label="Jumlah"><?= $it['jumlah'] ?></span>
                        <button type="submit" name="aksi" value="tambah" aria-label="Tambah jumlah">+</button>
                      </form>
                      <p class="k-sub"><?= rupiah($p['harga'] * $it['jumlah']) ?></p>
                      <form method="post">
                        <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                        <input type="hidden" name="kunci" value="<?= e($it['kunci']) ?>">
                        <button type="submit" name="aksi" value="hapus" class="k-hapus">Hapus</button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <?php if (isset($_SESSION['user'])): ?>
              <form method="post" id="form-checkout" class="sv-checkout-form-stack">
                <input type="hidden" name="token" value="<?= e(token_toko()) ?>">

                <!-- METODE PEMBAYARAN (Hanya DANA, BRI, QRIS) -->
                <section class="sv-card">
                  <h2 class="sv-card-title">METODE PEMBAYARAN</h2>
                  <?php if (!$metode_pilihan): ?>
                    <p class="k-meta">Belum ada metode pembayaran yang aktif.</p>
                  <?php else: ?>
                    <div class="sv-pay-list" id="sv-pay-list">
                      <?php foreach ($metode_pilihan as $kode => $m):
                        $is_checked = ($default_metode === $kode);
                        $tipe = $m['tipe'] ?? 'bank';
                        $badge_txt = strtoupper($kode);
                      ?>
                        <div class="sv-pay-acc <?= $is_checked ? 'is-open' : '' ?>" data-pay-code="<?= e($kode) ?>">
                          <label class="sv-pay-head">
                            <input type="radio" name="metode" value="<?= e($kode) ?>" <?= $is_checked ? 'checked' : '' ?> required>
                            <span class="sv-pay-badge sv-pay-<?= e($kode) ?>"><?= e($badge_txt) ?></span>
                            <span class="sv-pay-name"><?= e($m['label'] ?? $m['nama']) ?></span>
                            <span class="sv-pay-chev" aria-hidden="true">&#8964;</span>
                          </label>
                          <div class="sv-pay-body">
                            <?php if ($tipe === 'qris'): ?>
                              <div class="sv-qris-grid">
                                <div class="sv-qris-box" aria-label="Kode QRIS Sintverse">
                                  <svg viewBox="0 0 120 120" width="128" height="128" role="img" aria-label="QRIS Sintverse">
                                    <rect width="120" height="120" fill="#ffffff"/>
                                    <rect x="8" y="8" width="28" height="28" fill="#111827"/><rect x="13" y="13" width="18" height="18" fill="#ffffff"/><rect x="17" y="17" width="10" height="10" fill="#111827"/>
                                    <rect x="84" y="8" width="28" height="28" fill="#111827"/><rect x="89" y="13" width="18" height="18" fill="#ffffff"/><rect x="93" y="17" width="10" height="10" fill="#111827"/>
                                    <rect x="8" y="84" width="28" height="28" fill="#111827"/><rect x="13" y="89" width="18" height="18" fill="#ffffff"/><rect x="17" y="93" width="10" height="10" fill="#111827"/>
                                    <path d="M44 10h6v6h-6zm12 0h10v6H56zm16 6h6v10h-6zM44 24h14v6H44zm20 8h10v8H64zM10 44h8v10h-8zm14 4h14v6H24zm20-4h12v12H44zm18 4h10v8H62zm16-4h12v6H78zm18 0h14v10H96zM10 62h12v8H10zm18 0h8v12h-8zm14 4h12v10H42zm18-4h16v8H60zm22 4h10v12H82zm16-4h14v8H98zM44 84h10v8H44zm16 0h12v12H60zm18 6h14v6H78zm20-6h12v14H98zM44 100h16v10H44zm22 4h12v6H66zm18-4h10v10H84zm16 4h12v6h-12z" fill="#111827"/>
                                    <rect x="48" y="48" width="24" height="24" rx="4" fill="#7c3aed"/>
                                    <text x="60" y="64" text-anchor="middle" fill="#ffffff" font-size="9" font-weight="800" font-family="sans-serif">QRIS</text>
                                  </svg>
                                  <small><?= e($m['rekening']) ?></small>
                                </div>
                                <div class="sv-qris-info">
                                  <p class="sv-qris-lbl">Harga Pembayaran</p>
                                  <p class="sv-qris-amt" id="sv-qris-total"><?= rupiah($total_tampil) ?></p>
                                  <div class="sv-timer-grad">
                                    <span class="sv-tg-title">SELESAIKAN PEMBAYARAN DALAM</span>
                                    <div class="sv-tg-digits">
                                      <span>00</span><i>:</i><span><?= str_pad((string) psn_batas_menit(), 2, '0', STR_PAD_LEFT) ?></span><i>:</i><span>00</span>
                                    </div>
                                    <small>Batas waktu mulai berjalan setelah pesanan dikonfirmasi</small>
                                  </div>
                                </div>
                              </div>
                            <?php else: ?>
                              <div class="sv-bank-detail">
                                <div>
                                  <small>Nomor <?= e($m['nama']) ?> (a.n. <?= e($m['atas_nama'] ?? '') ?>)</small>
                                  <strong><?= e($m['rekening']) ?></strong>
                                </div>
                                <button type="button" class="sv-copy-mini" data-copy="<?= e($m['rekening']) ?>">Salin</button>
                              </div>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </section>

                <!-- ALAMAT & KURIR PENGIRIMAN -->
                <section class="sv-card">
                  <h2 class="sv-card-title">PENGIRIMAN &amp; ALAMAT</h2>
                  <div class="sv-ship-row">
                    <div>
                      <label for="wilayah" class="sv-field-lbl">Wilayah Tujuan</label>
                      <select id="wilayah" name="wilayah" required class="sv-input">
                        <?php foreach (psn_daftar_wilayah() as $kw => $w): ?>
                          <option value="<?= e($kw) ?>" data-tambahan="<?= (int) $w['tambahan'] ?>" <?= $wilayah_tampil === $kw ? 'selected' : '' ?>><?= e($w['nama']) ?> (+<?= rupiah($w['tambahan']) ?>)</option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div>
                      <label for="kurir" class="sv-field-lbl">Pilih Kurir</label>
                      <select id="kurir" name="kurir" required class="sv-input">
                        <?php foreach (psn_daftar_kurir() as $kk => $k): ?>
                          <option value="<?= e($kk) ?>" data-tarif="<?= (int) $k['tarif'] ?>" <?= $kurir_tampil === $kk ? 'selected' : '' ?>><?= e($k['nama']) ?> &mdash; <?= rupiah($k['tarif']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <label for="alamat" class="sv-field-lbl" style="margin-top:12px;">Alamat Pengiriman Lengkap</label>
                  <textarea id="alamat" name="alamat" rows="3" maxlength="500" required class="sv-input" placeholder="Jalan, RT/RW, Kecamatan, Kota, Kode Pos, No. HP..."><?= e($alamat_default) ?></textarea>
                </section>
              </form>
            <?php endif; ?>

          </div>

          <!-- KOLOM KANAN: RINGKASAN PESANAN -->
          <aside class="sv-card sv-summary-card" aria-label="Ringkasan pesanan">
            <h2 class="sv-card-title">RINGKASAN PESANAN</h2>

            <div class="sv-sum-items">
              <?php foreach ($isi as $it): $p = $it['p']; ?>
                <div class="sv-sum-item">
                  <img src="assets/img/<?= e($p['gambar']) ?>" alt="" onerror="this.style.display='none'">
                  <div class="sv-sum-item-info">
                    <strong><?= e($p['nama']) ?></strong>
                    <small>Ukuran <?= e($it['ukuran']) ?> &bull; Qty: <?= (int) $it['jumlah'] ?></small>
                  </div>
                  <span class="sv-sum-item-price"><?= rupiah($p['harga'] * $it['jumlah']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Form Kode Voucher -->
            <div class="k-voucher sv-voucher-box">
              <?php if ($voucher_aktif): ?>
                <div class="k-voucher-aktif">
                  <div>
                    <span class="k-voucher-kode"><?= e($voucher_aktif['kode']) ?></span>
                    <small><?= e($voucher_aktif['deskripsi'] ?: 'Voucher diterapkan') ?></small>
                  </div>
                  <form method="post">
                    <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                    <button type="submit" name="aksi" value="hapus_voucher" class="k-voucher-hapus">Hapus</button>
                  </form>
                </div>
              <?php else: ?>
                <form method="post" class="k-voucher-form">
                  <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
                  <label for="kode_voucher">Punya kode voucher?</label>
                  <div class="k-voucher-grup">
                    <input type="text" id="kode_voucher" name="kode_voucher" maxlength="40" placeholder="Contoh: SINTBOS" value="<?= e($_POST['kode_voucher'] ?? '') ?>" autocomplete="off">
                    <button type="submit" name="aksi" value="terapkan_voucher" class="k-voucher-btn">PAKAI</button>
                  </div>
                  <p class="k-voucher-hint">Promo 12.12: <code>SINTBOS</code>, <code>DUABELAS12</code>, <code>BELIBANYAK</code>, <code>SINTVERSE</code></p>
                </form>
              <?php endif; ?>
            </div>

            <div class="sv-sum-rows">
              <div class="sv-sum-row"><span>Subtotal</span><strong><?= rupiah($subtotal) ?></strong></div>
              <?php if ($diskon_beli2_tampil > 0): ?>
                <div class="sv-sum-row sv-row-green">
                  <span>Promo Beli 2<small>EXTRA DISKON 30%</small></span>
                  <strong>&minus;<?= rupiah($diskon_beli2_tampil) ?></strong>
                </div>
              <?php endif; ?>
              <?php if ($diskon_tampil > 0): ?>
                <div class="sv-sum-row sv-row-green">
                  <span>Promo Voucher<small>KODE: <?= e($voucher_aktif['kode']) ?></small></span>
                  <strong>&minus;<?= rupiah($diskon_tampil) ?></strong>
                </div>
              <?php endif; ?>
              <div class="sv-sum-row">
                <span>Ongkos Kirim<small id="teks-ongkir-sub"><?= $ongkir_tampil === 0 ? 'FREE SHIPPING PROMO' : 'Sesuai kurir & wilayah' ?></small></span>
                <strong id="teks-ongkir"><?= $ongkir_tampil === 0 ? 'Rp0' : rupiah($ongkir_tampil) ?></strong>
              </div>
            </div>

            <div class="sv-sum-total">
              <span>Total Bayar</span>
              <strong id="teks-total"><?= rupiah($total_tampil) ?></strong>
            </div>

            <?php if (isset($_SESSION['user'])): ?>
              <button type="submit" form="form-checkout" name="aksi" value="checkout" class="sv-btn-confirm">KONFIRMASI PEMBAYARAN</button>
              <p class="sv-sum-note">Pesanan akan dibuat dan kamu punya <?= psn_batas_menit() ?> menit untuk menyelesaikan pembayaran.</p>
            <?php else: ?>
              <a href="login.php" class="sv-btn-confirm" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">MASUK UNTUK CHECKOUT</a>
            <?php endif; ?>
          </aside>

        </div>
      <?php endif; ?>
    </div>
  </main>

  <script>
  (function () {
    // Accordion metode pembayaran (DANA / BRI / QRIS)
    var accs = document.querySelectorAll('#sv-pay-list .sv-pay-acc');
    accs.forEach(function (acc) {
      var radio = acc.querySelector('input[type="radio"]');
      if (!radio) return;
      radio.addEventListener('change', function () {
        accs.forEach(function (a) { a.classList.remove('is-open'); });
        if (radio.checked) acc.classList.add('is-open');
      });
    });

    // Tombol salin nomor rekening DANA / BRI
    document.querySelectorAll('.sv-copy-mini').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-copy') || '';
        if (!val) return;
        if (navigator.clipboard) navigator.clipboard.writeText(val);
        var ori = btn.textContent;
        btn.textContent = 'Tersalin!';
        setTimeout(function () { btn.textContent = ori; }, 1600);
      });
    });

    // Hitung ongkir & total dinamis
    var selW = document.getElementById('wilayah');
    var selK = document.getElementById('kurir');
    var elO  = document.getElementById('teks-ongkir');
    var elOs = document.getElementById('teks-ongkir-sub');
    var elT  = document.getElementById('teks-total');
    var elQ  = document.getElementById('sv-qris-total');
    if (!selW || !selK || !elO || !elT) return;
    var sub   = <?= (int) $subtotal_bersih ?>;
    var disc  = <?= (int) $diskon_tampil ?>;
    var batas = <?= (int) $batas_gratis ?>;
    function fmtRp(n) { return 'Rp.' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',00'; }
    function hitung() {
      var o = (sub >= batas) ? 0 : (parseInt(selK.selectedOptions[0].dataset.tarif || '20000', 10) + parseInt(selW.selectedOptions[0].dataset.tambahan || '0', 10));
      var tot = Math.max(0, sub - disc) + o;
      elO.textContent = o === 0 ? 'Rp0' : fmtRp(o);
      if (elOs) elOs.textContent = o === 0 ? 'FREE SHIPPING PROMO' : 'Sesuai kurir & wilayah';
      elT.textContent = fmtRp(tot);
      if (elQ) elQ.textContent = fmtRp(tot);
    }
    selW.addEventListener('change', hitung);
    selK.addEventListener('change', hitung);
  })();
  </script>
<?php include "includes/footer.php"; ?>
