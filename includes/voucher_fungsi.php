<?php
// Fungsi modular untuk validasi & perhitungan Voucher Diskon saat checkout.
// Awalan vcr_ agar tidak bentrok dengan fungsi lain di Sintverse.

function vcr_bawaan() {
  return [
    'SINTBOS' => [
      'id' => 0, 'kode' => 'SINTBOS', 'deskripsi' => 'Diskon 12% Promo 12.12',
      'tipe' => 'persen', 'nilai' => 12, 'maks_diskon' => 0, 'min_belanja' => 0,
      'kuota' => 0, 'terpakai' => 0, 'aktif' => 1, 'berlaku_sampai' => '2026-12-31 23:59:59',
    ],
    'DUABELAS12' => [
      'id' => 0, 'kode' => 'DUABELAS12', 'deskripsi' => 'Diskon 12% Edisi 12.12',
      'tipe' => 'persen', 'nilai' => 12, 'maks_diskon' => 0, 'min_belanja' => 0,
      'kuota' => 0, 'terpakai' => 0, 'aktif' => 1, 'berlaku_sampai' => '2026-12-31 23:59:59',
    ],
    'BELIBANYAK' => [
      'id' => 0, 'kode' => 'BELIBANYAK', 'deskripsi' => 'Diskon 15% maks. Rp120.000 (min. Rp300rb)',
      'tipe' => 'persen', 'nilai' => 15, 'maks_diskon' => 120000, 'min_belanja' => 300000,
      'kuota' => 0, 'terpakai' => 0, 'aktif' => 1, 'berlaku_sampai' => '2026-12-31 23:59:59',
    ],
    'SINTVERSE' => [
      'id' => 0, 'kode' => 'SINTVERSE', 'deskripsi' => 'Diskon 12% Member Sintverse',
      'tipe' => 'persen', 'nilai' => 12, 'maks_diskon' => 0, 'min_belanja' => 0,
      'kuota' => 0, 'terpakai' => 0, 'aktif' => 1, 'berlaku_sampai' => '2026-12-31 23:59:59',
    ],
  ];
}

function vcr_bersih_kode($kode) {
  $kode = strtoupper(trim((string) $kode));
  return preg_replace('/[^A-Z0-9_\-]/', '', substr($kode, 0, 40));
}

function vcr_tabel_ada($koneksi) {
  if (!($koneksi instanceof mysqli)) { return false; }
  static $ada = null;
  if ($ada === null) {
    try {
      $r = mysqli_query($koneksi, "SHOW TABLES LIKE 'voucher'");
      $ada = $r && mysqli_num_rows($r) > 0;
    } catch (Throwable $e) {
      $ada = false;
    }
  }
  return $ada;
}

function vcr_kolom_pesanan_ada($koneksi) {
  if (!($koneksi instanceof mysqli)) { return false; }
  static $ada = null;
  if ($ada === null) {
    try {
      $r = mysqli_query($koneksi, "SHOW COLUMNS FROM pesanan LIKE 'diskon_voucher'");
      $ada = $r && mysqli_num_rows($r) > 0;
    } catch (Throwable $e) {
      $ada = false;
    }
  }
  return $ada;
}

function vcr_cari($koneksi, $kode) {
  $kode = vcr_bersih_kode($kode);
  if ($kode === '') { return null; }

  if (vcr_tabel_ada($koneksi)) {
    $st = mysqli_prepare($koneksi, "SELECT * FROM voucher WHERE kode = ? LIMIT 1");
    mysqli_stmt_bind_param($st, "s", $kode);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    return $row ?: null;
  }

  $bawaan = vcr_bawaan();
  return $bawaan[$kode] ?? null;
}

// Validasi voucher dan hitung potongan harga berdasarkan subtotal.
// Mengembalikan [bool $ok, string $pesan, array|null $voucher, int $potongan]
function vcr_validasi($koneksi, $kode, $subtotal) {
  $kode = vcr_bersih_kode($kode);
  $subtotal = max(0, (int) $subtotal);

  if ($kode === '') {
    return [false, "Masukkan kode voucher terlebih dahulu.", null, 0];
  }
  if ($subtotal <= 0) {
    return [false, "Keranjang masih kosong.", null, 0];
  }

  $v = vcr_cari($koneksi, $kode);
  if (!$v) {
    return [false, "Kode voucher \"" . $kode . "\" tidak ditemukan.", null, 0];
  }
  if ((int) ($v['aktif'] ?? 0) !== 1) {
    return [false, "Voucher \"" . $kode . "\" sedang tidak aktif.", null, 0];
  }
  if (!empty($v['berlaku_sampai']) && strtotime($v['berlaku_sampai']) < time()) {
    return [false, "Masa berlaku voucher \"" . $kode . "\" sudah berakhir.", null, 0];
  }
  $kuota    = (int) ($v['kuota'] ?? 0);
  $terpakai = (int) ($v['terpakai'] ?? 0);
  if ($kuota > 0 && $terpakai >= $kuota) {
    return [false, "Kuota voucher \"" . $kode . "\" sudah habis.", null, 0];
  }

  $min_belanja = (int) ($v['min_belanja'] ?? 0);
  if ($subtotal < $min_belanja) {
    return [false, "Voucher \"" . $kode . "\" memerlukan minimal belanja Rp." . number_format($min_belanja, 0, ",", ".") . ",00.", null, 0];
  }

  $nilai = (int) ($v['nilai'] ?? 0);
  if (($v['tipe'] ?? 'persen') === 'persen') {
    $potongan = (int) floor($subtotal * $nilai / 100);
    $maks = (int) ($v['maks_diskon'] ?? 0);
    if ($maks > 0 && $potongan > $maks) {
      $potongan = $maks;
    }
  } else {
    $potongan = $nilai;
  }

  if ($potongan > $subtotal) {
    $potongan = $subtotal;
  }

  return [true, "Voucher " . $v['kode'] . " berhasil diterapkan!", $v, $potongan];
}

// Tambah jumlah terpakai secara aman di dalam transaksi checkout
function vcr_pakai_kuota($koneksi, $voucher_id) {
  $vid = (int) $voucher_id;
  if ($vid <= 0 || !vcr_tabel_ada($koneksi)) {
    return true;
  }
  $st = mysqli_prepare($koneksi,
    "UPDATE voucher SET terpakai = terpakai + 1
     WHERE id = ? AND aktif = 1 AND (kuota = 0 OR terpakai < kuota)");
  mysqli_stmt_bind_param($st, "i", $vid);
  mysqli_stmt_execute($st);
  $ok = mysqli_stmt_affected_rows($st) > 0;
  mysqli_stmt_close($st);
  return $ok;
}
