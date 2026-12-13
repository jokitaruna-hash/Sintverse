<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user'])) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'login' => false]);
  exit;
}

require_once __DIR__ . '/data_produk.php';

$uid = (int) ($_SESSION['user']['id'] ?? 0);
$act = $_POST['aksi'] ?? 'tambah';

if ($uid <= 0) {
  http_response_code(400);
  echo json_encode(['ok' => false]);
  exit;
}

if ($act === 'hapus_semua') {
  $tersimpan_db = false;
  try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/config/koneksi.php';
    $cek = mysqli_query($koneksi, "SHOW TABLES LIKE 'favorit_user'");
    if ($cek && mysqli_num_rows($cek) > 0) {
      $st = mysqli_prepare($koneksi, "DELETE FROM favorit_user WHERE id_user = ?");
      mysqli_stmt_bind_param($st, "i", $uid);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
    $tersimpan_db = true;
  } catch (Throwable $e) {
    $tersimpan_db = false;
  }

  $cookie_name = 'favorit_sv_u' . $uid;
  setcookie($cookie_name, '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'samesite' => 'Lax',
  ]);
  unset($_COOKIE[$cookie_name]);

  echo json_encode([
    'ok'     => true,
    'db'     => $tersimpan_db,
    'daftar' => [],
    'jumlah' => 0,
  ]);
  exit;
}

$pid = (int) ($_POST['id'] ?? 0);
$act = $act === 'hapus' ? 'hapus' : 'tambah';

if ($pid <= 0) {
  http_response_code(400);
  echo json_encode(['ok' => false]);
  exit;
}

// Cek apakah produk valid
$valid = false;
foreach ($semua_produk as $p) {
  if ((int) ($p['id'] ?? 0) === $pid) { $valid = true; break; }
}
if (!$valid) {
  echo json_encode(['ok' => false]);
  exit;
}

$tersimpan_db = false;
try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . '/config/koneksi.php';

  // Otomatis buat tabel favorit_user jika belum ada
  mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS favorit_user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_produk INT NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_favorit_user_produk (id_user, id_produk)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  if ($act === 'tambah') {
    $st = mysqli_prepare($koneksi, "INSERT IGNORE INTO favorit_user (id_user, id_produk) VALUES (?, ?)");
    mysqli_stmt_bind_param($st, "ii", $uid, $pid);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
  } else {
    $st = mysqli_prepare($koneksi, "DELETE FROM favorit_user WHERE id_user = ? AND id_produk = ?");
    mysqli_stmt_bind_param($st, "ii", $uid, $pid);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
  }
  $tersimpan_db = true;
} catch (Throwable $e) {
  $tersimpan_db = false;
}

// Sinkronkan juga ke cookie khusus user tersebut (favorit_sv_u<uid>) sebagai cadangan
$cookie_name = 'favorit_sv_u' . $uid;
$daftar = daftar_favorit();
if ($act === 'tambah' && !in_array($pid, $daftar, true)) {
  $daftar[] = $pid;
} elseif ($act === 'hapus') {
  $daftar = array_values(array_filter($daftar, function ($x) use ($pid) { return $x !== $pid; }));
}
setcookie($cookie_name, implode('-', $daftar), [
  'expires'  => time() + 31536000,
  'path'     => '/',
  'samesite' => 'Lax',
]);
$_COOKIE[$cookie_name] = implode('-', $daftar);

echo json_encode([
  'ok'     => true,
  'db'     => $tersimpan_db,
  'daftar' => array_values($daftar),
  'jumlah' => count($daftar),
]);
