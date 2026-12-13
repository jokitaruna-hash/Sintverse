<?php
// Fungsi bantu TikTok: validasi link dan pengolahan daftar foto.
// Dipakai oleh toko (data_produk.php, produk_detail.php, footer) dan admin.

// Link harus https dan berasal dari tiktok.com (termasuk subdomain seperti vt.tiktok.com)
function url_https_tiktok($url) {
  $u = parse_url((string) $url);
  if (!$u || ($u['scheme'] ?? '') !== 'https') { return false; }
  $host = strtolower($u['host'] ?? '');
  return $host === 'tiktok.com' || substr($host, -11) === '.tiktok.com';
}

// Mengembalikan alamat video yang bersih (tanpa tambahan di belakangnya),
// atau "" kalau bukan alamat video TikTok lengkap.
// Contoh yang diterima: https://www.tiktok.com/@akunmu/video/7234567890123456789
function video_tiktok_url($url) {
  if (preg_match('~^https://(?:www\.)?tiktok\.com/@([\w.\-]{1,40})/video/(\d{6,25})~i', trim((string) $url), $m)) {
    return "https://www.tiktok.com/@" . $m[1] . "/video/" . $m[2];
  }
  return "";
}

// Daftar nama file foto tambahan (dipisah koma di database), maksimal 4
function daftar_foto_tambahan($teks) {
  $hasil = [];
  foreach (explode(",", (string) $teks) as $f) {
    $f = basename(trim($f));
    if ($f !== "" && preg_match('/^[\w.\-]+\.(jpe?g|png|webp)$/i', $f) && !in_array($f, $hasil, true)) {
      $hasil[] = $f;
    }
    if (count($hasil) >= 4) { break; }
  }
  return $hasil;
}

// Semua akun TikTok toko yang valid (dari config/tiktok.php)
function semua_akun_tiktok() {
  $file = __DIR__ . "/../config/tiktok.php";
  $daftar = is_file($file) ? include $file : [];
  $hasil = [];
  if (is_array($daftar)) {
    foreach ($daftar as $a) {
      if (is_array($a) && url_https_tiktok($a['url'] ?? "")) { $hasil[] = $a; }
    }
  }
  return $hasil;
}

// Akun yang cocok untuk satu produk: wanita -> akun wanita, pria -> akun pria,
// unisex dewasa -> semua akun, anak -> tidak ditampilkan ([]).
function akun_tiktok_untuk($untuk) {
  $untuk = strtolower(trim((string) $untuk));
  if ($untuk === "anak") { return []; }
  $semua = semua_akun_tiktok();
  if ($untuk !== "pria" && $untuk !== "wanita") { return $semua; }
  $cocok = array_values(array_filter($semua, function ($a) use ($untuk) {
    return ($a['untuk'] ?? "") === $untuk;
  }));
  return $cocok ?: $semua;
}
