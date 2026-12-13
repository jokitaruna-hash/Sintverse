<?php
// Fungsi bantu customer service (tiket dan pesan). Berawalan cs_ agar tidak bentrok.

const CS_MAKS_PESAN  = 1000;   // panjang satu pesan
const CS_MAKS_SUBJEK = 120;
const CS_MAKS_TIKET_AKTIF = 5; // tiket belum ditutup per pembeli

function cs_potong($teks, $maks) {
  $teks = trim((string) $teks);
  return function_exists('mb_substr') ? mb_substr($teks, 0, $maks) : substr($teks, 0, $maks);
}

// Tiket baru + pesan pertama. Mengembalikan [idTiket|null, pesanError].
function cs_buat_tiket($koneksi, $id_user, $id_pesanan, $subjek, $isi) {
  $subjek = cs_potong($subjek, CS_MAKS_SUBJEK);
  $isi    = cs_potong($isi, CS_MAKS_PESAN);
  if ($subjek === "" || $isi === "") { return [null, "Subjek dan pesan wajib diisi."]; }

  $uid = (int) $id_user;
  $st = mysqli_prepare($koneksi, "SELECT COUNT(*) AS n FROM cs_tiket WHERE id_user = ? AND status <> 'ditutup'");
  mysqli_stmt_bind_param($st, "i", $uid);
  mysqli_stmt_execute($st);
  $n = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if ((int) ($n['n'] ?? 0) >= CS_MAKS_TIKET_AKTIF) {
    return [null, "Kamu masih punya " . CS_MAKS_TIKET_AKTIF . " percakapan yang belum ditutup. Tutup salah satu dulu."];
  }

  // Pesanan yang dikaitkan harus milik pembeli itu sendiri
  $idp = null;
  if ((int) $id_pesanan > 0) {
    $p = (int) $id_pesanan;
    $st = mysqli_prepare($koneksi, "SELECT id FROM pesanan WHERE id = ? AND id_user = ?");
    mysqli_stmt_bind_param($st, "ii", $p, $uid);
    mysqli_stmt_execute($st);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($st))) { $idp = $p; }
  }

  mysqli_begin_transaction($koneksi);
  try {
    $st = mysqli_prepare($koneksi, "INSERT INTO cs_tiket (id_user, id_pesanan, subjek, status, dibaca_user, dibaca_admin) VALUES (?, ?, ?, 'terbuka', 1, 0)");
    mysqli_stmt_bind_param($st, "iis", $uid, $idp, $subjek);
    mysqli_stmt_execute($st);
    $id = (int) mysqli_insert_id($koneksi);
    $st = mysqli_prepare($koneksi, "INSERT INTO cs_pesan (id_tiket, pengirim, id_pengirim, isi) VALUES (?, 'user', ?, ?)");
    mysqli_stmt_bind_param($st, "iis", $id, $uid, $isi);
    mysqli_stmt_execute($st);
    mysqli_commit($koneksi);
    return [$id, null];
  } catch (Throwable $e) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) { /* abaikan */ }
    return [null, "Pesan gagal dikirim. Coba lagi."];
  }
}

// Satu tiket. $id_user diisi untuk pembeli (hanya boleh lihat miliknya).
function cs_ambil_tiket($koneksi, $id, $id_user = null) {
  $id  = (int) $id;
  $sql = "SELECT t.*, u.nama AS nama_user, u.email AS email_user FROM cs_tiket t JOIN users u ON t.id_user = u.id WHERE t.id = ?";
  if ($id_user !== null) { $sql .= " AND t.id_user = ?"; }
  $st = mysqli_prepare($koneksi, $sql);
  if ($id_user !== null) { $u = (int) $id_user; mysqli_stmt_bind_param($st, "ii", $id, $u); }
  else                   { mysqli_stmt_bind_param($st, "i", $id); }
  mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}

function cs_daftar_pesan($koneksi, $id_tiket) {
  $id = (int) $id_tiket;
  $st = mysqli_prepare($koneksi, "SELECT pengirim, isi, dibuat_pada FROM cs_pesan WHERE id_tiket = ? ORDER BY id ASC");
  mysqli_stmt_bind_param($st, "i", $id);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $out = [];
  while ($r = mysqli_fetch_assoc($res)) { $out[] = $r; }
  return $out;
}

// Tambah balasan. $pengirim: 'user' atau 'admin'. Mengembalikan pesan error atau null kalau berhasil.
function cs_balas($koneksi, $id_tiket, $pengirim, $id_pengirim, $isi) {
  $isi = cs_potong($isi, CS_MAKS_PESAN);
  if ($isi === "") { return "Pesan tidak boleh kosong."; }
  $id = (int) $id_tiket; $pid = (int) $id_pengirim;
  $tiket = cs_ambil_tiket($koneksi, $id, $pengirim === 'user' ? $pid : null);
  if (!$tiket) { return "Percakapan tidak ditemukan."; }
  if ($tiket['status'] === 'ditutup') { return "Percakapan ini sudah ditutup. Buka kembali dulu untuk membalas."; }

  mysqli_begin_transaction($koneksi);
  try {
    $st = mysqli_prepare($koneksi, "INSERT INTO cs_pesan (id_tiket, pengirim, id_pengirim, isi) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($st, "isis", $id, $pengirim, $pid, $isi);
    mysqli_stmt_execute($st);
    if ($pengirim === 'admin') {
      $st = mysqli_prepare($koneksi, "UPDATE cs_tiket SET status = 'dijawab', dibaca_user = 0, dibaca_admin = 1, diperbarui_pada = CURRENT_TIMESTAMP WHERE id = ?");
    } else {
      $st = mysqli_prepare($koneksi, "UPDATE cs_tiket SET status = 'terbuka', dibaca_user = 1, dibaca_admin = 0, diperbarui_pada = CURRENT_TIMESTAMP WHERE id = ?");
    }
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    mysqli_commit($koneksi);
    return null;
  } catch (Throwable $e) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) { /* abaikan */ }
    return "Pesan gagal dikirim. Coba lagi.";
  }
}

// Tutup / buka kembali percakapan. Pembeli hanya boleh mengubah miliknya.
function cs_ubah_status($koneksi, $id_tiket, $status, $id_user = null) {
  if (!in_array($status, ['terbuka', 'ditutup'], true)) { return false; }
  $id = (int) $id_tiket;
  if (!cs_ambil_tiket($koneksi, $id, $id_user)) { return false; }
  $st = mysqli_prepare($koneksi, "UPDATE cs_tiket SET status = ?, diperbarui_pada = CURRENT_TIMESTAMP WHERE id = ?");
  mysqli_stmt_bind_param($st, "si", $status, $id);
  mysqli_stmt_execute($st);
  return true;
}

function cs_tandai_dibaca($koneksi, $id_tiket, $sebagai) {
  $id  = (int) $id_tiket;
  $kol = ($sebagai === 'admin') ? 'dibaca_admin' : 'dibaca_user';
  $st  = mysqli_prepare($koneksi, "UPDATE cs_tiket SET $kol = 1 WHERE id = ?");
  mysqli_stmt_bind_param($st, "i", $id);
  mysqli_stmt_execute($st);
}

function cs_hitung($koneksi, $sql, $user_id = null) {
  try {
    $st = mysqli_prepare($koneksi, $sql);
    if ($user_id !== null) { $u = (int) $user_id; mysqli_stmt_bind_param($st, "i", $u); }
    mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    return (int) ($r ? array_values($r)[0] : 0);
  } catch (Throwable $e) {
    return 0;
  }
}
function cs_belum_dibaca_user($koneksi, $id_user) {
  return cs_hitung($koneksi, "SELECT COUNT(*) FROM cs_tiket WHERE id_user = ? AND dibaca_user = 0", $id_user);
}
function cs_belum_dibaca_admin($koneksi) {
  return cs_hitung($koneksi, "SELECT COUNT(*) FROM cs_tiket WHERE dibaca_admin = 0 AND status <> 'ditutup'");
}

function cs_label_status($s) {
  $peta = ["terbuka" => "Menunggu balasan", "dijawab" => "Sudah dibalas", "ditutup" => "Ditutup"];
  return $peta[$s] ?? (string) $s;
}

// Alamat WhatsApp dari config/kontak.php (kosong kalau belum diisi)
function cs_kontak() {
  $f = __DIR__ . "/../config/kontak.php";
  $k = is_file($f) ? include $f : [];
  return is_array($k) ? $k : [];
}
function cs_link_whatsapp($teks = "") {
  $no = preg_replace('/\D/', '', (string) (cs_kontak()['whatsapp'] ?? ''));
  if (strlen($no) < 8) { return ""; }
  return "https://wa.me/" . $no . ($teks !== "" ? "?text=" . rawurlencode($teks) : "");
}

// Gelembung percakapan (HTML siap tampil). $nama_user dan $nama_admin = nama yang ditampilkan.
function cs_render_pesan($daftar, $nama_user, $nama_admin) {
  $h = "";
  foreach ($daftar as $p) {
    $kelas = $p['pengirim'] === 'admin' ? 'admin' : 'user';
    $nama  = $p['pengirim'] === 'admin' ? $nama_admin : $nama_user;
    $waktu = date("d/m/Y H:i", strtotime($p['dibuat_pada']));
    $h .= '<div class="gelembung ' . $kelas . '"><p class="siapa">' . htmlspecialchars($nama, ENT_QUOTES, 'UTF-8')
        . ' &middot; ' . $waktu . '</p><p class="isi">' . nl2br(htmlspecialchars($p['isi'], ENT_QUOTES, 'UTF-8')) . '</p></div>';
  }
  return $h;
}
