<?php
// Fungsi modular untuk halaman Profil User Sintverse.
// Awalan prf_ agar tidak bentrok dengan fungsi toko, pesanan, cs, maupun retur.

const PRF_MAKS_AVATAR = 2097152; // 2 MB

function prf_potong($teks, $maks) {
  $teks = trim((string) $teks);
  return function_exists('mb_substr') ? mb_substr($teks, 0, $maks) : substr($teks, 0, $maks);
}

// Cek apakah kolom profil tambahan sudah ada di tabel users
function prf_kolom_tersedia($koneksi) {
  static $ada = null;
  if ($ada === null) {
    try {
      $r = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'bio'");
      $ada = $r && mysqli_num_rows($r) > 0;
    } catch (Throwable $e) {
      $ada = false;
    }
  }
  return $ada;
}

// Buat username bawaan dari nama/email jika kolom username masih kosong
function prf_handle_default($user) {
  if (!empty($user['username'])) {
    return $user['username'];
  }
  $basis = strtolower((string) ($user['nama'] ?? 'member'));
  $basis = preg_replace('/[^a-z0-9]+/', '', $basis);
  if ($basis === '') { $basis = 'member'; }
  return substr($basis, 0, 16) . (int) ($user['id'] ?? 1);
}

// Inisial nama untuk avatar placeholder
function prf_inisial($nama) {
  $bagian = preg_split('/\s+/', trim((string) $nama));
  $out = '';
  foreach ($bagian as $b) {
    if ($b !== '') {
      $out .= strtoupper(substr($b, 0, 1));
      if (strlen($out) >= 2) { break; }
    }
  }
  return $out !== '' ? $out : 'SV';
}

// Ambil data profil user yang sedang login
function prf_ambil_user($koneksi, $uid) {
  $uid = (int) $uid;
  $lengkap = prf_kolom_tersedia($koneksi);
  $sql = $lengkap
    ? "SELECT id, nama, username, email, telepon, alamat, bio, avatar, role,
              two_factor, notif_email, notif_push, tema, dibuat_pada
       FROM users WHERE id = ? LIMIT 1"
    : "SELECT id, nama, email, role, dibuat_pada FROM users WHERE id = ? LIMIT 1";

  $st = mysqli_prepare($koneksi, $sql);
  mysqli_stmt_bind_param($st, "i", $uid);
  mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  mysqli_stmt_close($st);
  if (!$row) { return null; }

  // Lengkapi nilai bawaan agar tampilan selalu konsisten
  $defaults = [
    'username'    => prf_handle_default($row),
    'telepon'     => '',
    'alamat'      => '',
    'bio'         => 'Penggemar streetwear minimalis dan koleksi terbaru Sintverse.',
    'avatar'      => '',
    'two_factor'  => 0,
    'notif_email' => 1,
    'notif_push'  => 1,
    'tema'        => 'light',
  ];
  foreach ($defaults as $k => $v) {
    if (!array_key_exists($k, $row) || $row[$k] === null) {
      $row[$k] = $v;
    }
  }
  return $row;
}

function prf_nama_avatar_sah($nama) {
  $nama = basename((string) $nama);
  return ($nama !== '' && preg_match('/^avatar_\d+_[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) ? $nama : '';
}

function prf_url_avatar($nama) {
  $sah = prf_nama_avatar_sah($nama);
  if ($sah === '') { return ''; }
  $path = __DIR__ . '/../uploads/avatar/' . $sah;
  return is_file($path) ? 'uploads/avatar/' . $sah : '';
}

function prf_hapus_avatar($nama) {
  $sah = prf_nama_avatar_sah($nama);
  if ($sah !== '') {
    $path = __DIR__ . '/../uploads/avatar/' . $sah;
    if (is_file($path)) { @unlink($path); }
  }
}

// Validasi & simpan upload foto profil
function prf_simpan_avatar($koneksi, $uid, $berkas, $avatar_lama = '') {
  if (!prf_kolom_tersedia($koneksi)) {
    return [false, "Jalankan database/tambah_profil.sql di phpMyAdmin terlebih dahulu agar foto profil bisa disimpan."];
  }
  if (!isset($berkas['error']) || $berkas['error'] === UPLOAD_ERR_NO_FILE) {
    return [false, "Pilih file gambar terlebih dahulu."];
  }
  if ($berkas['error'] === UPLOAD_ERR_INI_SIZE || $berkas['error'] === UPLOAD_ERR_FORM_SIZE) {
    return [false, "Ukuran foto profil maksimal 2 MB."];
  }
  if ($berkas['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($berkas['tmp_name'])) {
    return [false, "Gagal mengunggah foto. Silakan coba lagi."];
  }
  if ((int) $berkas['size'] > PRF_MAKS_AVATAR) {
    return [false, "Ukuran foto profil maksimal 2 MB."];
  }

  $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $mime  = mime_content_type($berkas['tmp_name']);
  if (!isset($boleh[$mime])) {
    return [false, "Format foto harus JPG, PNG, atau WEBP."];
  }

  $dir = __DIR__ . '/../uploads/avatar/';
  if (!is_dir($dir)) { @mkdir($dir, 0755, true); }

  $nama_baru = 'avatar_' . (int) $uid . '_' . bin2hex(random_bytes(8)) . '.' . $boleh[$mime];
  if (!move_uploaded_file($berkas['tmp_name'], $dir . $nama_baru)) {
    return [false, "Foto tidak bisa disimpan. Periksa izin folder uploads/avatar."];
  }

  $st = mysqli_prepare($koneksi, "UPDATE users SET avatar = ? WHERE id = ?");
  mysqli_stmt_bind_param($st, "si", $nama_baru, $uid);
  $ok = mysqli_stmt_execute($st);
  mysqli_stmt_close($st);

  if (!$ok) {
    @unlink($dir . $nama_baru);
    return [false, "Gagal memperbarui foto profil di database."];
  }

  prf_hapus_avatar($avatar_lama);
  $_SESSION['user']['avatar'] = $nama_baru;
  return [true, "Foto profil berhasil diperbarui."];
}

// Perbarui Informasi Pribadi
function prf_update_info($koneksi, $uid, $input) {
  $uid      = (int) $uid;
  $nama     = prf_potong($input['nama'] ?? '', 100);
  $username = strtolower(prf_potong($input['username'] ?? '', 50));
  $email    = prf_potong($input['email'] ?? '', 100);
  $telepon  = prf_potong($input['telepon'] ?? '', 25);
  $alamat   = prf_potong($input['alamat'] ?? '', 500);
  $bio      = prf_potong($input['bio'] ?? '', 255);

  if ($nama === '' || strlen($nama) < 2) {
    return [false, "Nama lengkap minimal 2 karakter."];
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return [false, "Format alamat email tidak valid."];
  }
  if ($username !== '' && !preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
    return [false, "Username hanya boleh huruf kecil, angka, titik, atau garis bawah (3–30 karakter)."];
  }
  if ($telepon !== '' && !preg_match('/^[0-9+\-\s()]{8,25}$/', $telepon)) {
    return [false, "Format nomor telepon tidak valid."];
  }

  // Cek duplikasi email
  $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
  mysqli_stmt_bind_param($cek, "si", $email, $uid);
  mysqli_stmt_execute($cek);
  $ada_email = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
  mysqli_stmt_close($cek);
  if ($ada_email) {
    return [false, "Email tersebut sudah digunakan oleh akun lain."];
  }

  if (prf_kolom_tersedia($koneksi)) {
    if ($username !== '') {
      $cek_u = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
      mysqli_stmt_bind_param($cek_u, "si", $username, $uid);
      mysqli_stmt_execute($cek_u);
      $ada_u = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_u));
      mysqli_stmt_close($cek_u);
      if ($ada_u) {
        return [false, "Username @" . $username . " sudah dipakai pengguna lain."];
      }
    }
    $uname_db = $username !== '' ? $username : null;
    $st = mysqli_prepare($koneksi,
      "UPDATE users SET nama = ?, username = ?, email = ?, telepon = ?, alamat = ?, bio = ? WHERE id = ?");
    mysqli_stmt_bind_param($st, "ssssssi", $nama, $uname_db, $email, $telepon, $alamat, $bio, $uid);
  } else {
    $st = mysqli_prepare($koneksi, "UPDATE users SET nama = ?, email = ? WHERE id = ?");
    mysqli_stmt_bind_param($st, "ssi", $nama, $email, $uid);
  }

  mysqli_stmt_execute($st);
  mysqli_stmt_close($st);

  $_SESSION['user']['nama'] = $nama;
  return [true, "Perubahan informasi pribadi berhasil disimpan."];
}

// Ubah password dengan verifikasi password lama
function prf_ubah_password($koneksi, $uid, $lama, $baru, $konfirmasi) {
  $uid = (int) $uid;
  if ($lama === '' || $baru === '' || $konfirmasi === '') {
    return [false, "Semua kolom kata sandi wajib diisi."];
  }
  if (strlen($baru) < 6) {
    return [false, "Kata sandi baru minimal 6 karakter."];
  }
  if ($baru !== $konfirmasi) {
    return [false, "Konfirmasi kata sandi baru tidak cocok."];
  }

  $st = mysqli_prepare($koneksi, "SELECT password FROM users WHERE id = ? LIMIT 1");
  mysqli_stmt_bind_param($st, "i", $uid);
  mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  mysqli_stmt_close($st);

  if (!$row || !password_verify($lama, $row['password'])) {
    return [false, "Kata sandi saat ini tidak sesuai."];
  }

  $hash = password_hash($baru, PASSWORD_DEFAULT);
  $up = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
  mysqli_stmt_bind_param($up, "si", $hash, $uid);
  mysqli_stmt_execute($up);
  mysqli_stmt_close($up);

  session_regenerate_id(true);
  return [true, "Kata sandi berhasil diperbarui."];
}

// Toggle 2FA
function prf_update_2fa($koneksi, $uid, $aktif) {
  if (!prf_kolom_tersedia($koneksi)) {
    return [false, "Jalankan database/tambah_profil.sql terlebih dahulu untuk menyimpan pengaturan 2FA."];
  }
  $val = $aktif ? 1 : 0;
  $st = mysqli_prepare($koneksi, "UPDATE users SET two_factor = ? WHERE id = ?");
  mysqli_stmt_bind_param($st, "ii", $val, $uid);
  mysqli_stmt_execute($st);
  mysqli_stmt_close($st);
  return [true, $val ? "Autentikasi dua faktor (2FA) diaktifkan." : "Autentikasi dua faktor (2FA) dinonaktifkan."];
}

// Simpan preferensi notifikasi
function prf_update_preferensi($koneksi, $uid, $notif_email, $notif_push, $tema = null) {
  if (!prf_kolom_tersedia($koneksi)) {
    return [false, "Jalankan database/tambah_profil.sql terlebih dahulu untuk menyimpan preferensi ke database."];
  }
  $ne = $notif_email ? 1 : 0;
  $np = $notif_push ? 1 : 0;
  if ($tema !== null) {
    $tm = ($tema === 'dark') ? 'dark' : 'light';
    $st = mysqli_prepare($koneksi, "UPDATE users SET notif_email = ?, notif_push = ?, tema = ? WHERE id = ?");
    mysqli_stmt_bind_param($st, "iisi", $ne, $np, $tm, $uid);
  } else {
    $st = mysqli_prepare($koneksi, "UPDATE users SET notif_email = ?, notif_push = ? WHERE id = ?");
    mysqli_stmt_bind_param($st, "iii", $ne, $np, $uid);
  }
  mysqli_stmt_execute($st);
  mysqli_stmt_close($st);
  return [true, "Preferensi notifikasi berhasil disimpan."];
}

// Hapus akun secara permanen (Danger Zone)
function prf_hapus_akun($koneksi, $uid, $password, $konfirmasi_teks) {
  $uid = (int) $uid;
  if (strtoupper(trim((string) $konfirmasi_teks)) !== 'HAPUS') {
    return [false, "Ketik kata HAPUS untuk mengonfirmasi penghapusan akun."];
  }

  $st = mysqli_prepare($koneksi, "SELECT password, role FROM users WHERE id = ? LIMIT 1");
  mysqli_stmt_bind_param($st, "i", $uid);
  mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  mysqli_stmt_close($st);

  if (!$row || !password_verify((string) $password, $row['password'])) {
    return [false, "Kata sandi konfirmasi salah. Penghapusan akun dibatalkan."];
  }

  // Lindungi agar akun admin terakhir tidak terhapus
  if (($row['role'] ?? '') === 'admin') {
    $r = mysqli_query($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $jml_admin = $r ? (int) mysqli_fetch_row($r)[0] : 1;
    if ($jml_admin <= 1) {
      return [false, "Akun admin terakhir tidak dapat dihapus."];
    }
  }

  $del = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ?");
  mysqli_stmt_bind_param($del, "i", $uid);
  mysqli_stmt_execute($del);
  mysqli_stmt_close($del);

  return [true, "Akun berhasil dihapus."];
}

// Ringkasan aktivitas / pesanan terbaru user
function prf_aktivitas_terbaru($koneksi, $uid, $limit = 6) {
  $uid   = (int) $uid;
  $limit = max(1, (int) $limit);
  $out   = [];
  try {
    $st = mysqli_prepare($koneksi,
      "SELECT p.id, p.total, p.status, p.status_bayar, p.tanggal,
              (SELECT SUM(jumlah) FROM detail_pesanan WHERE id_pesanan = p.id) AS jml_item
       FROM pesanan p
       WHERE p.id_user = ?
       ORDER BY p.tanggal DESC, p.id DESC
       LIMIT ?");
    mysqli_stmt_bind_param($st, "ii", $uid, $limit);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) { $out[] = $r; }
    mysqli_stmt_close($st);
  } catch (Throwable $e) {
    $out = [];
  }
  return $out;
}

// Deteksi browser & OS sederhana untuk daftar perangkat aktif
function prf_perangkat_aktif() {
  $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
  $browser = 'Browser Web';
  if (stripos($ua, 'Edg') !== false)          { $browser = 'Microsoft Edge'; }
  elseif (stripos($ua, 'Chrome') !== false)   { $browser = 'Google Chrome'; }
  elseif (stripos($ua, 'Firefox') !== false)  { $browser = 'Mozilla Firefox'; }
  elseif (stripos($ua, 'Safari') !== false)   { $browser = 'Safari'; }

  $os = 'Perangkat Desktop';
  if (stripos($ua, 'Windows') !== false)      { $os = 'Windows'; }
  elseif (stripos($ua, 'Android') !== false)  { $os = 'Android'; }
  elseif (stripos($ua, 'iPhone') !== false)   { $os = 'iPhone (iOS)'; }
  elseif (stripos($ua, 'Mac') !== false)      { $os = 'macOS'; }
  elseif (stripos($ua, 'Linux') !== false)    { $os = 'Linux'; }

  return [
    [
      'id'      => 'sesi-ini',
      'nama'    => $browser . ' di ' . $os,
      'lokasi'  => 'Indonesia · IP ' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
      'waktu'   => 'Aktif sekarang',
      'sekarang'=> true,
    ],

  ];
}

function prf_format_gabung($tanggal) {
  if (empty($tanggal)) { return 'Nov 2026'; }
  $ts = strtotime($tanggal);
  if (!$ts) { return 'Nov 2026'; }
  $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  return $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
