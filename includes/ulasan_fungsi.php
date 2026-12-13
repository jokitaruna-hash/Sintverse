<?php
// Fungsi modular Rating & Ulasan Produk Sintverse (awalan uls_)

function uls_tabel_ada($koneksi) {
  static $ada = null;
  if ($ada === null) {
    try {
      $r = mysqli_query($koneksi, "SHOW TABLES LIKE 'ulasan_produk'");
      $ada = $r && mysqli_num_rows($r) > 0;
    } catch (Throwable $e) { $ada = false; }
  }
  return $ada;
}

function uls_ambil_produk($koneksi, $id_produk) {
  $pid = (int) $id_produk;
  if (!uls_tabel_ada($koneksi) || $pid <= 0) {
    return ['rata' => 0, 'jumlah' => 0, 'daftar' => []];
  }
  $st = mysqli_prepare($koneksi,
    "SELECT u.rating, u.komentar, u.dibuat_pada, usr.nama AS nama_user
     FROM ulasan_produk u
     JOIN users usr ON usr.id = u.id_user
     WHERE u.id_produk = ?
     ORDER BY u.dibuat_pada DESC");
  mysqli_stmt_bind_param($st, "i", $pid);
  mysqli_stmt_execute($st);
  $daftar = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
  mysqli_stmt_close($st);

  $jumlah = count($daftar);
  $total  = 0;
  foreach ($daftar as $d) { $total += (int) $d['rating']; }
  $rata = $jumlah > 0 ? round($total / $jumlah, 1) : 0;

  return ['rata' => $rata, 'jumlah' => $jumlah, 'daftar' => $daftar];
}

function uls_id_pesanan_boleh($koneksi, $id_user, $id_produk) {
  $uid = (int) $id_user;
  $pid = (int) $id_produk;
  if (!uls_tabel_ada($koneksi) || $uid <= 0 || $pid <= 0) { return 0; }
  $st = mysqli_prepare($koneksi,
    "SELECT p.id
     FROM pesanan p
     JOIN detail_pesanan dp ON dp.id_pesanan = p.id
     LEFT JOIN ulasan_produk u ON u.id_pesanan = p.id AND u.id_produk = dp.id_produk AND u.id_user = p.id_user
     WHERE p.id_user = ? AND dp.id_produk = ? AND p.status = 'selesai' AND u.id IS NULL
     ORDER BY p.id DESC LIMIT 1");
  mysqli_stmt_bind_param($st, "ii", $uid, $pid);
  mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  mysqli_stmt_close($st);
  return (int) ($row['id'] ?? 0);
}

function uls_simpan($koneksi, $id_user, $id_produk, $rating, $komentar) {
  $rating   = (int) $rating;
  $komentar = trim((string) $komentar);
  if ($rating < 1 || $rating > 5) { return [false, "Pilih rating antara 1 sampai 5 bintang."]; }
  if (strlen($komentar) < 5)      { return [false, "Ulasan minimal 5 karakter."]; }

  $id_pesanan = uls_id_pesanan_boleh($koneksi, $id_user, $id_produk);
  if ($id_pesanan <= 0) {
    return [false, "Hanya pembeli dengan pesanan selesai yang belum mengulas yang dapat memberi rating."];
  }

  $st = mysqli_prepare($koneksi,
    "INSERT INTO ulasan_produk (id_produk, id_user, id_pesanan, rating, komentar) VALUES (?, ?, ?, ?, ?)");
  mysqli_stmt_bind_param($st, "iiiis", $id_produk, $id_user, $id_pesanan, $rating, $komentar);
  mysqli_stmt_execute($st);
  mysqli_stmt_close($st);
  return [true, "Terima kasih! Ulasan kamu berhasil disimpan."];
}
