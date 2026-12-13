<?php
// Fungsi bantu retur barang (tukar barang / pengembalian dana).
// Nama fungsi berawalan rtr_ supaya tidak bentrok dengan fungsi toko, pesanan, maupun admin.
// Alur status: menunggu -> disetujui -> barang_dikirim_balik -> selesai
//                      \-> ditolak

const RTR_ALASAN = ['Barang tidak sesuai', 'Barang rusak/cacat', 'Salah ukuran/warna', 'Jumlah kurang'];
const RTR_SOLUSI = ['tukar_barang' => 'Tukar barang', 'pengembalian_dana' => 'Pengembalian dana'];
const RTR_STATUS_PESANAN_BOLEH = ['dikirim', 'selesai'];
const RTR_MAKS_DESKRIPSI = 1000;
const RTR_MAKS_CATATAN   = 1000;
const RTR_MAKS_FOTO      = 2097152;   // 2 MB

function rtr_potong($teks, $maks) {
  $teks = trim((string) $teks);
  return function_exists('mb_substr') ? mb_substr($teks, 0, $maks) : substr($teks, 0, $maks);
}
function rtr_panjang($teks) {
  return function_exists('mb_strlen') ? mb_strlen((string) $teks) : strlen((string) $teks);
}

function rtr_label_status($s) {
  $peta = [
    "menunggu"             => "Menunggu tinjauan",
    "disetujui"            => "Disetujui",
    "ditolak"              => "Ditolak",
    "barang_dikirim_balik" => "Barang dikirim balik",
    "selesai"              => "Selesai",
  ];
  return $peta[$s] ?? (string) $s;
}
function rtr_label_solusi($s) { return RTR_SOLUSI[$s] ?? (string) $s; }

// Tabel retur sudah dibuat? (database/tambah_retur.sql sudah dijalankan)
function rtr_tersedia($koneksi) {
  static $ada = null;
  if ($ada === null) {
    try {
      $r   = mysqli_query($koneksi, "SHOW TABLES LIKE 'retur_pesanan'");
      $ada = $r && mysqli_num_rows($r) > 0;
    } catch (Throwable $e) { $ada = false; }
  }
  return $ada;
}

// ---------- Ambil data ----------

// Retur berdasarkan id pesanan. $user_id diisi untuk pembeli (hanya boleh lihat miliknya).
function rtr_ambil_by_pesanan($koneksi, $pesanan_id, $user_id = null) {
  $pid = (int) $pesanan_id;
  $sql = "SELECT * FROM retur_pesanan WHERE pesanan_id = ?";
  if ($user_id !== null) { $sql .= " AND user_id = ?"; }
  $st = mysqli_prepare($koneksi, $sql);
  if ($user_id !== null) { $u = (int) $user_id; mysqli_stmt_bind_param($st, "ii", $pid, $u); }
  else                   { mysqli_stmt_bind_param($st, "i", $pid); }
  mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}

// Retur berdasarkan id retur, lengkap dengan data pesanan dan pembeli.
function rtr_ambil($koneksi, $retur_id, $user_id = null) {
  $rid = (int) $retur_id;
  $sql = "SELECT r.*, p.status AS status_pesanan, p.total, p.ongkir, p.alamat, p.no_resi, p.tanggal,
                 u.nama AS nama_user, u.email AS email_user
          FROM retur_pesanan r
          JOIN pesanan p ON r.pesanan_id = p.id
          JOIN users u   ON r.user_id = u.id
          WHERE r.id = ?";
  if ($user_id !== null) { $sql .= " AND r.user_id = ?"; }
  $st = mysqli_prepare($koneksi, $sql);
  if ($user_id !== null) { $u = (int) $user_id; mysqli_stmt_bind_param($st, "ii", $rid, $u); }
  else                   { mysqli_stmt_bind_param($st, "i", $rid); }
  mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}

// Jumlah pengajuan yang perlu ditinjau admin (untuk lencana menu)
function rtr_hitung_menunggu($koneksi) {
  try {
    if (!rtr_tersedia($koneksi)) { return 0; }
    $st = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM retur_pesanan WHERE status = 'menunggu'");
    mysqli_stmt_execute($st);
    return (int) mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
  } catch (Throwable $e) {
    return 0;
  }
}

// ---------- Syarat pengajuan ----------

// Boleh mengajukan retur? Hanya pemilik pesanan, status dikirim/selesai, dan belum pernah mengajukan.
// Mengembalikan [bool, pesanError].
function rtr_bisa_ajukan($koneksi, $pesanan_id, $user_id) {
  $pid = (int) $pesanan_id;
  $uid = (int) $user_id;
  $st = mysqli_prepare($koneksi, "SELECT status FROM pesanan WHERE id = ? AND id_user = ?");
  mysqli_stmt_bind_param($st, "ii", $pid, $uid);
  mysqli_stmt_execute($st);
  $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if (!$p) { return [false, "Pesanan tidak ditemukan."]; }
  if (!in_array($p['status'], RTR_STATUS_PESANAN_BOLEH, true)) {
    return [false, "Retur hanya bisa diajukan untuk pesanan yang sudah dikirim atau selesai."];
  }
  if (rtr_ambil_by_pesanan($koneksi, $pid)) { return [false, "Pesanan ini sudah pernah diajukan retur."]; }
  return [true, null];
}

// ---------- Foto bukti ----------

// Simpan foto bukti retur. Mengembalikan [namaFile, pesanError].
function rtr_simpan_foto($berkas, $pesanan_id) {
  if (!isset($berkas['error']) || $berkas['error'] === UPLOAD_ERR_NO_FILE) { return [null, "Unggah foto bukti barang dulu."]; }
  if ($berkas['error'] === UPLOAD_ERR_INI_SIZE || $berkas['error'] === UPLOAD_ERR_FORM_SIZE) { return [null, "Ukuran foto maksimal 2 MB."]; }
  if ($berkas['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($berkas['tmp_name'])) { return [null, "Upload gagal. Coba lagi."]; }
  if ((int) $berkas['size'] > RTR_MAKS_FOTO) { return [null, "Ukuran foto maksimal 2 MB."]; }

  $boleh = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
  $mime  = mime_content_type($berkas['tmp_name']);
  if (!isset($boleh[$mime])) { return [null, "Format foto harus JPG, PNG, atau WEBP."]; }

  $nama = "retur_" . (int) $pesanan_id . "_" . bin2hex(random_bytes(8)) . "." . $boleh[$mime];
  $dir  = __DIR__ . "/../uploads/retur/";
  if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
  if (!move_uploaded_file($berkas['tmp_name'], $dir . $nama)) { return [null, "Foto tidak bisa disimpan. Cek folder uploads/retur."]; }
  return [$nama, null];
}

function rtr_nama_foto_sah($nama) {
  $nama = basename((string) $nama);
  return ($nama !== "" && preg_match('/^retur_\d+_[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) ? $nama : "";
}
function rtr_path_foto($nama) {
  $nama = rtr_nama_foto_sah($nama);
  return $nama === "" ? "" : __DIR__ . "/../uploads/retur/" . $nama;
}
function rtr_hapus_foto($nama) {
  $f = rtr_path_foto($nama);
  if ($f !== "" && is_file($f)) { @unlink($f); }
}

// ---------- Aksi pembeli ----------

// Ajukan retur. Mengembalikan [idRetur|null, pesanError].
function rtr_ajukan($koneksi, $pesanan_id, $user_id, $alasan, $solusi, $deskripsi, $berkas) {
  $pid       = (int) $pesanan_id;
  $uid       = (int) $user_id;
  $alasan    = (string) $alasan;
  $solusi    = (string) $solusi;
  $deskripsi = trim((string) $deskripsi);

  if (!in_array($alasan, RTR_ALASAN, true))  { return [null, "Pilih alasan retur."]; }
  if (!isset(RTR_SOLUSI[$solusi]))           { return [null, "Pilih solusi yang kamu inginkan."]; }
  if (rtr_panjang($deskripsi) < 10)          { return [null, "Jelaskan keluhanmu minimal 10 karakter."]; }
  if (rtr_panjang($deskripsi) > RTR_MAKS_DESKRIPSI) { return [null, "Deskripsi maksimal " . RTR_MAKS_DESKRIPSI . " karakter."]; }

  list($bisa, $err) = rtr_bisa_ajukan($koneksi, $pid, $uid);
  if (!$bisa) { return [null, $err]; }

  list($foto, $err) = rtr_simpan_foto($berkas, $pid);
  if ($err) { return [null, $err]; }

  mysqli_begin_transaction($koneksi);
  try {
    // Kunci baris pesanan dan cek ulang status (bisa berubah sejak halaman dibuka)
    $st = mysqli_prepare($koneksi, "SELECT status FROM pesanan WHERE id = ? AND id_user = ? FOR UPDATE");
    mysqli_stmt_bind_param($st, "ii", $pid, $uid);
    mysqli_stmt_execute($st);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$p || !in_array($p['status'], RTR_STATUS_PESANAN_BOLEH, true)) {
      throw new RuntimeException("Pesanan ini tidak bisa diajukan retur.");
    }

    $ins = mysqli_prepare($koneksi,
      "INSERT INTO retur_pesanan (pesanan_id, user_id, alasan, solusi, deskripsi, bukti_foto, status)
       VALUES (?, ?, ?, ?, ?, ?, 'menunggu')");
    mysqli_stmt_bind_param($ins, "iissss", $pid, $uid, $alasan, $solusi, $deskripsi, $foto);
    mysqli_stmt_execute($ins);
    $id_baru = (int) mysqli_insert_id($koneksi);

    mysqli_commit($koneksi);
    return [$id_baru, null];
  } catch (Throwable $e) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) { /* abaikan */ }
    rtr_hapus_foto($foto);
    if ($e instanceof mysqli_sql_exception && (int) $e->getCode() === 1062) {
      return [null, "Pesanan ini sudah pernah diajukan retur."];
    }
    return [null, ($e instanceof RuntimeException && !($e instanceof mysqli_sql_exception)) ? $e->getMessage() : "Pengajuan retur gagal disimpan. Coba lagi."];
  }
}

// Pembeli mengisi nomor resi pengiriman balik (hanya saat retur disetujui). [bool, pesan]
function rtr_kirim_resi($koneksi, $pesanan_id, $user_id, $resi) {
  $resi = rtr_potong($resi, 60);
  if ($resi === "" || !preg_match('/^[\w\-. \/]{3,60}$/', $resi)) {
    return [false, "Isi nomor resi yang valid (huruf, angka, spasi, atau tanda - . /)."];
  }
  $pid = (int) $pesanan_id;
  $uid = (int) $user_id;
  $st = mysqli_prepare($koneksi,
    "UPDATE retur_pesanan SET resi_retur = ?, status = 'barang_dikirim_balik'
     WHERE pesanan_id = ? AND user_id = ? AND status = 'disetujui'");
  mysqli_stmt_bind_param($st, "sii", $resi, $pid, $uid);
  mysqli_stmt_execute($st);
  if (mysqli_stmt_affected_rows($st) < 1) { return [false, "Nomor resi hanya bisa diisi saat retur sudah disetujui."]; }
  return [true, "Nomor resi pengiriman balik tersimpan."];
}

// ---------- Aksi admin ----------

function rtr_setujui($koneksi, $retur_id, $instruksi) {
  $instruksi = rtr_potong($instruksi, RTR_MAKS_CATATAN);
  if ($instruksi === "") { return [false, "Tulis instruksi/alamat pengiriman balik untuk pembeli."]; }
  $rid = (int) $retur_id;
  $st = mysqli_prepare($koneksi,
    "UPDATE retur_pesanan SET status = 'disetujui', catatan_admin = ? WHERE id = ? AND status = 'menunggu'");
  mysqli_stmt_bind_param($st, "si", $instruksi, $rid);
  mysqli_stmt_execute($st);
  if (mysqli_stmt_affected_rows($st) < 1) { return [false, "Retur ini sudah diproses sebelumnya."]; }
  return [true, "Retur disetujui. Pembeli akan melihat instruksi pengiriman balik."];
}

function rtr_tolak($koneksi, $retur_id, $alasan) {
  $alasan = rtr_potong($alasan, RTR_MAKS_CATATAN);
  if ($alasan === "") { return [false, "Alasan penolakan wajib diisi supaya pembeli tahu sebabnya."]; }
  $rid = (int) $retur_id;
  $st = mysqli_prepare($koneksi,
    "UPDATE retur_pesanan SET status = 'ditolak', catatan_admin = ? WHERE id = ? AND status = 'menunggu'");
  mysqli_stmt_bind_param($st, "si", $alasan, $rid);
  mysqli_stmt_execute($st);
  if (mysqli_stmt_affected_rows($st) < 1) { return [false, "Retur ini sudah diproses sebelumnya."]; }
  return [true, "Retur ditolak."];
}

// Tandai selesai setelah barang balik diterima. Opsional: kembalikan stok (kalau barang masih layak jual).
// Semua dalam satu transaksi supaya stok tidak bertambah dua kali.
function rtr_selesai($koneksi, $retur_id, $kembalikan_stok, $catatan = "") {
  $rid     = (int) $retur_id;
  $catatan = rtr_potong($catatan, RTR_MAKS_CATATAN);
  mysqli_begin_transaction($koneksi);
  try {
    $st = mysqli_prepare($koneksi, "SELECT pesanan_id, status, stok_dikembalikan FROM retur_pesanan WHERE id = ? FOR UPDATE");
    mysqli_stmt_bind_param($st, "i", $rid);
    mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$r) { throw new RuntimeException("Retur tidak ditemukan."); }
    if (!in_array($r['status'], ['disetujui', 'barang_dikirim_balik'], true)) {
      throw new RuntimeException("Retur hanya bisa diselesaikan setelah disetujui.");
    }

    $stok_kembali = 0;
    if ($kembalikan_stok && (int) $r['stok_dikembalikan'] === 0) {
      $pid = (int) $r['pesanan_id'];
      $it  = mysqli_prepare($koneksi, "SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?");
      mysqli_stmt_bind_param($it, "i", $pid);
      mysqli_stmt_execute($it);
      $barang = mysqli_stmt_get_result($it);
      $up = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE id = ?");
      while ($b = mysqli_fetch_assoc($barang)) {
        $jml = (int) $b['jumlah']; $prd = (int) $b['id_produk'];
        mysqli_stmt_bind_param($up, "ii", $jml, $prd);
        mysqli_stmt_execute($up);
      }
      $stok_kembali = 1;
    }

    if ($catatan !== "") {
      $u = mysqli_prepare($koneksi,
        "UPDATE retur_pesanan SET status = 'selesai', stok_dikembalikan = GREATEST(stok_dikembalikan, ?), catatan_admin = ? WHERE id = ?");
      mysqli_stmt_bind_param($u, "isi", $stok_kembali, $catatan, $rid);
    } else {
      $u = mysqli_prepare($koneksi,
        "UPDATE retur_pesanan SET status = 'selesai', stok_dikembalikan = GREATEST(stok_dikembalikan, ?) WHERE id = ?");
      mysqli_stmt_bind_param($u, "ii", $stok_kembali, $rid);
    }
    mysqli_stmt_execute($u);

    mysqli_commit($koneksi);
    return [true, "Retur ditandai selesai" . ($stok_kembali ? " dan stok produk dikembalikan." : ".")];
  } catch (Throwable $e) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) { /* abaikan */ }
    return [false, ($e instanceof RuntimeException && !($e instanceof mysqli_sql_exception)) ? $e->getMessage() : "Gagal menyelesaikan retur. Coba lagi."];
  }
}
