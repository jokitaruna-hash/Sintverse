<?php
// Fungsi bantu pesanan: label status, pengaturan pembayaran, pembatalan + pengembalian stok.
// Nama fungsi berawalan psn_ supaya tidak bentrok dengan fungsi toko maupun admin.

const PSN_ONGKIR               = 20000;    // ongkos kirim tetap
const PSN_BATAS_GRATIS         = 500000;   // belanja segini ke atas gratis ongkir
const PSN_HARI_TERIMA_OTOMATIS = 7;        // pesanan 'dikirim' > 7 hari otomatis selesai/diterima

function psn_h($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }
function psn_rp($angka) { return "Rp." . number_format((int) $angka, 0, ",", ".") . ",00"; }
function psn_ongkir($subtotal) { return ($subtotal <= 0 || $subtotal >= PSN_BATAS_GRATIS) ? 0 : PSN_ONGKIR; }

function psn_daftar_kurir() {
  return [
    'jne_reg' => ['nama' => 'JNE Reguler (2-3 hari)',   'tarif' => 18000],
    'jnt_exp' => ['nama' => 'J&T Express (2-3 hari)',   'tarif' => 20000],
    'sicepat' => ['nama' => 'SiCepat REG (1-3 hari)',   'tarif' => 19000],
    'jne_yes' => ['nama' => 'JNE YES / Kilat (1 hari)', 'tarif' => 35000],
  ];
}

function psn_daftar_wilayah() {
  return [
    'jabodetabek' => ['nama' => 'Jabodetabek',                   'tambahan' => 0],
    'jawa'        => ['nama' => 'Luar Jabodetabek (Pulau Jawa)', 'tambahan' => 6000],
    'sumatera'    => ['nama' => 'Sumatera & Bali',               'tambahan' => 15000],
    'luar_jawa'   => ['nama' => 'Kalimantan / Sulawesi / Papua', 'tambahan' => 25000],
  ];
}

function psn_hitung_ongkir($subtotal, $kurir = 'jne_reg', $wilayah = 'jabodetabek') {
  if ((int) $subtotal <= 0 || (int) $subtotal >= PSN_BATAS_GRATIS) { return 0; }
  $dk = psn_daftar_kurir();
  $dw = psn_daftar_wilayah();
  $dasar    = $dk[$kurir]['tarif']      ?? PSN_ONGKIR;
  $tambahan = $dw[$wilayah]['tambahan'] ?? 0;
  return $dasar + $tambahan;
}

function psn_config() {
  static $cfg = null;
  if ($cfg === null) {
    $file = __DIR__ . "/../config/pembayaran.php";
    $cfg  = is_file($file) ? include $file : [];
    if (!is_array($cfg)) { $cfg = []; }
  }
  return $cfg;
}

// Metode pembayaran yang sudah diisi nomor rekeningnya
function psn_metode_aktif() {
  $hasil = [];
  foreach ((psn_config()['metode'] ?? []) as $kode => $m) {
    if (is_array($m) && !empty($m['nama']) && !empty($m['rekening']) && preg_match('/^[a-z0-9_]{2,20}$/', (string) $kode)) {
      $hasil[$kode] = $m;
    }
  }
  return $hasil;
}

function psn_batas_menit() {
  $m = (int) (psn_config()['batas_menit'] ?? 30);
  return $m >= 1 ? $m : 30;
}

function psn_batas_jam() {
  return max(1, (int) ceil(psn_batas_menit() / 60));
}

// Hitung sisa detik pembayaran langsung dari waktu server MySQL (anti bentrok timezone PHP vs MySQL)
function psn_sisa_detik($koneksi, $id_pesanan) {
  try {
    $menit = psn_batas_menit();
    $id    = (int) $id_pesanan;
    $st = mysqli_prepare($koneksi,
      "SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(tanggal, INTERVAL ? MINUTE))) AS sisa
       FROM pesanan WHERE id = ?");
    mysqli_stmt_bind_param($st, "ii", $menit, $id);
    mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    return $r ? (int) $r['sisa'] : 0;
  } catch (Throwable $e) {
    return 0;
  }
}

function psn_label_status($s) {
  $peta = [
    "menunggu_pembayaran" => "Menunggu pembayaran",
    "diproses"            => "Diproses",
    "dikirim"             => "Dikirim",
    "selesai"             => "Selesai",
    "dibatalkan"          => "Dibatalkan",
  ];
  return $peta[$s] ?? (string) $s;
}
function psn_label_bayar($s) {
  $peta = [
    "belum"               => "Belum dibayar",
    "menunggu_verifikasi" => "Menunggu verifikasi",
    "lunas"               => "Lunas",
    "ditolak"             => "Bukti ditolak",
  ];
  return $peta[$s] ?? (string) $s;
}

// Detail satu pesanan beserta barangnya. $id_user diisi untuk pembeli (hanya boleh lihat miliknya).
function psn_ambil($koneksi, $id, $id_user = null) {
  $id  = (int) $id;
  $sql = "SELECT p.*, u.nama AS nama_user, u.email AS email_user
          FROM pesanan p JOIN users u ON p.id_user = u.id
          WHERE p.id = ?";
  if ($id_user !== null) { $sql .= " AND p.id_user = ?"; }
  $st = mysqli_prepare($koneksi, $sql);
  if ($id_user !== null) { $u = (int) $id_user; mysqli_stmt_bind_param($st, "ii", $id, $u); }
  else                   { mysqli_stmt_bind_param($st, "i", $id); }
  mysqli_stmt_execute($st);
  $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if (!$p) { return null; }
  // Database lama (belum menjalankan tambah_pembayaran_cs.sql) tidak punya kolom pembayaran
  if (!array_key_exists('status_bayar', $p) || !array_key_exists('ongkir', $p)) {
    throw new RuntimeException("Unknown column 'status_bayar' (database belum diperbarui)");
  }

  $st = mysqli_prepare($koneksi,
    "SELECT dp.jumlah, dp.ukuran, dp.harga, pr.nama, pr.gambar
     FROM detail_pesanan dp JOIN produk pr ON dp.id_produk = pr.id
     WHERE dp.id_pesanan = ?");
  mysqli_stmt_bind_param($st, "i", $id);
  mysqli_stmt_execute($st);
  $hasil = mysqli_stmt_get_result($st);
  $p['items'] = [];
  while ($r = mysqli_fetch_assoc($hasil)) { $p['items'][] = $r; }
  return $p;
}

// Batalkan pesanan dan kembalikan stok. $sebagai: 'user', 'admin', atau 'sistem'.
// Pembeli/sistem hanya bisa membatalkan pesanan yang belum dibayar. Admin bisa sampai sebelum dikirim.
function psn_batalkan($koneksi, $id, $alasan, $sebagai, $id_user = null) {
  $id = (int) $id;
  mysqli_begin_transaction($koneksi);
  try {
    $sql = "SELECT status, status_bayar FROM pesanan WHERE id = ?";
    if ($id_user !== null) { $sql .= " AND id_user = ?"; }
    $sql .= " FOR UPDATE";
    $st = mysqli_prepare($koneksi, $sql);
    if ($id_user !== null) { $u = (int) $id_user; mysqli_stmt_bind_param($st, "ii", $id, $u); }
    else                   { mysqli_stmt_bind_param($st, "i", $id); }
    mysqli_stmt_execute($st);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$p) { throw new RuntimeException("Pesanan tidak ditemukan."); }

    $bisa = ($sebagai === 'admin')
      ? in_array($p['status'], ['menunggu_pembayaran', 'diproses'], true)
      : ($p['status'] === 'menunggu_pembayaran' && in_array($p['status_bayar'], ['belum', 'ditolak'], true));
    if (!$bisa) { throw new RuntimeException("Pesanan ini tidak bisa dibatalkan lagi."); }

    // Kembalikan stok setiap barang
    $it = mysqli_prepare($koneksi, "SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($it, "i", $id);
    mysqli_stmt_execute($it);
    $barang = mysqli_stmt_get_result($it);
    $up = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE id = ?");
    while ($r = mysqli_fetch_assoc($barang)) {
      $jml = (int) $r['jumlah']; $pid = (int) $r['id_produk'];
      mysqli_stmt_bind_param($up, "ii", $jml, $pid);
      mysqli_stmt_execute($up);
    }

    $alasan = trim((string) $alasan);
    $alasan = function_exists('mb_substr') ? mb_substr($alasan, 0, 200) : substr($alasan, 0, 200);
    $b = mysqli_prepare($koneksi, "UPDATE pesanan SET status = 'dibatalkan', dibatalkan_alasan = ? WHERE id = ?");
    mysqli_stmt_bind_param($b, "si", $alasan, $id);
    mysqli_stmt_execute($b);

    mysqli_commit($koneksi);
    return [true, "Pesanan #" . $id . " dibatalkan dan stok dikembalikan."];
  } catch (Throwable $e) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) { /* abaikan */ }
    return [false, ($e instanceof RuntimeException) ? $e->getMessage() : "Pembatalan gagal. Coba lagi."];
  }
}

// Selesaikan otomatis pesanan berstatus 'dikirim' yang sudah lebih dari 7 hari.
function psn_selesaikan_otomatis($koneksi, $hari = PSN_HARI_TERIMA_OTOMATIS) {
  try {
    $hari = max(1, (int) $hari);
    $st = mysqli_prepare($koneksi,
      "UPDATE pesanan
       SET status = 'selesai'
       WHERE status = 'dikirim'
         AND COALESCE(dibayar_pada, tanggal) < DATE_SUB(NOW(), INTERVAL ? DAY)");
    mysqli_stmt_bind_param($st, "i", $hari);
    mysqli_stmt_execute($st);
    return mysqli_stmt_affected_rows($st);
  } catch (Throwable $e) {
    return 0;
  }
}

// Batalkan otomatis pesanan yang tidak dibayar melewati batas waktu & selesaikan pesanan dikirim > 7 hari.
function psn_batalkan_kedaluwarsa($koneksi) {
  psn_selesaikan_otomatis($koneksi);
  try {
    $menit = psn_batas_menit();
    $st  = mysqli_prepare($koneksi,
      "SELECT id FROM pesanan
       WHERE status = 'menunggu_pembayaran' AND status_bayar IN ('belum', 'ditolak')
         AND tanggal < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    mysqli_stmt_bind_param($st, "i", $menit);
    mysqli_stmt_execute($st);
    $hasil = mysqli_stmt_get_result($st);
    $ids = [];
    while ($r = mysqli_fetch_assoc($hasil)) { $ids[] = (int) $r['id']; }
    foreach ($ids as $id) {
      psn_batalkan($koneksi, $id, "Waktu pembayaran (" . $menit . " menit) habis.", "sistem");
    }
    return count($ids);
  } catch (Throwable $e) {
    return 0;
  }
}

// Simpan file bukti pembayaran. Mengembalikan [namaFile, pesanError].
function psn_simpan_bukti($berkas, $id_pesanan) {
  if (!isset($berkas['error']) || $berkas['error'] === UPLOAD_ERR_NO_FILE) { return [null, "Pilih foto bukti pembayaran dulu."]; }
  if ($berkas['error'] !== UPLOAD_ERR_OK)  { return [null, "Upload gagal. Coba lagi."]; }
  if ($berkas['size'] > 2 * 1024 * 1024)   { return [null, "Ukuran foto maksimal 2 MB."]; }
  $boleh = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
  $mime  = mime_content_type($berkas['tmp_name']);
  if (!isset($boleh[$mime])) { return [null, "Format harus JPG, PNG, atau WEBP."]; }
  $nama = "bukti_" . (int) $id_pesanan . "_" . bin2hex(random_bytes(8)) . "." . $boleh[$mime];
  $dir  = __DIR__ . "/../uploads/bukti/";
  if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
  if (!move_uploaded_file($berkas['tmp_name'], $dir . $nama)) { return [null, "Foto tidak bisa disimpan. Cek folder uploads/bukti."]; }
  return [$nama, null];
}
function psn_hapus_bukti($nama) {
  $nama = basename((string) $nama);
  if ($nama !== "" && preg_match('/^bukti_[\w.\-]+$/', $nama)) {
    $f = __DIR__ . "/../uploads/bukti/" . $nama;
    if (is_file($f)) { @unlink($f); }
  }
}
