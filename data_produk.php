<?php
// Data produk + fungsi bantu, dipakai semua halaman.
// "untuk" berisi: pria, wanita, unisex, atau anak.
// Data cadangan: dipakai hanya kalau database tidak bisa dihubungi
require_once __DIR__ . "/includes/tiktok_fungsi.php";

function produk_cadangan() {
  return [
  ["nama" => "Kaos Oversized Hitam",  "kategori" => "Pria Streetwear", "untuk" => "pria",   "harga" => 150000, "asli" => 200000, "warna" => 5, "gambar" => "tee-black.jpg"],
  ["nama" => "Hoodie Boxy Krem",      "kategori" => "Hoodie Unisex",   "untuk" => "unisex", "harga" => 315000, "asli" => 450000, "warna" => 4, "gambar" => "hoodie-sand.jpg"],
  ["nama" => "Celana Cargo Hijau",    "kategori" => "Pria Streetwear", "untuk" => "pria",   "harga" => 280000, "asli" => 350000, "warna" => 3, "gambar" => "cargo-olive.jpg"],
  ["nama" => "Jaket Track Navy",      "kategori" => "Jaket Unisex",    "untuk" => "unisex", "harga" => 405000, "asli" => 450000, "warna" => 6, "gambar" => "jacket-navy.jpg"],
  ["nama" => "Kaos Crop Putih Polos", "kategori" => "Wanita Basic",    "untuk" => "wanita", "harga" => 119000, "asli" => 170000, "warna" => 8, "gambar" => "crop-white.jpg"],
  ["nama" => "Jeans Wide Washed",     "kategori" => "Wanita Denim",    "untuk" => "wanita", "harga" => 349000, "asli" => 499000, "warna" => 2, "gambar" => "jeans-washed.jpg"],
  ["nama" => "Topi Sintverse",        "kategori" => "Aksesori",        "untuk" => "unisex", "harga" => 99000,  "asli" => 110000, "warna" => 7, "gambar" => "cap.jpg"],
  ["nama" => "Jaket Windbreaker Abu", "kategori" => "Jaket Pria",      "untuk" => "pria",   "harga" => 385000, "asli" => 550000, "warna" => 3, "gambar" => "windbreaker.jpg"],
  ["nama" => "Kaos Anak Dino",        "kategori" => "Anak",            "untuk" => "anak",   "harga" => 89000,  "asli" => 120000, "warna" => 4, "gambar" => "kaos-anak.jpg"],
  ["nama" => "Hoodie Anak Mini",      "kategori" => "Anak",            "untuk" => "anak",   "harga" => 159000, "asli" => 220000, "warna" => 3, "gambar" => "hoodie-anak.jpg"],
  ];
}

// Ambil produk dari database (tabel produk + kategori).
// Kalau koneksi gagal, otomatis pakai data cadangan supaya toko tetap tampil.
function muat_produk() {
  try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/config/koneksi.php";   // menghasilkan $koneksi

    // Coba dengan kolom TikTok; kalau database belum diperbarui, pakai kueri lama
    $kolom_dasar = "p.id, p.nama, p.harga, p.harga_asli, p.stok, p.jumlah_warna, p.gambar, p.untuk, p.deskripsi, k.nama_kategori";
    $dari        = " FROM produk p LEFT JOIN kategori k ON p.id_kategori = k.id ORDER BY p.id DESC";
    try {
      try {
      $hasil = mysqli_query($koneksi, "SELECT " . $kolom_dasar . ", p.foto_tambahan, p.foto_ai, p.foto_tryon, p.model_3d, p.video_tiktok, p.link_tiktok" . $dari);
    } catch (Throwable $e2) {
      $hasil = mysqli_query($koneksi, "SELECT " . $kolom_dasar . ", p.foto_tambahan, p.foto_ai, p.video_tiktok, p.link_tiktok" . $dari);
    }
    } catch (Throwable $e) {
      $hasil = mysqli_query($koneksi, "SELECT " . $kolom_dasar . $dari);
    }

    $daftar = [];
    while ($r = mysqli_fetch_assoc($hasil)) {
      $daftar[] = [
        "id"       => (int) $r['id'],
        "nama"     => $r['nama'],
        "kategori" => $r['nama_kategori'] ?? "Lainnya",
        "untuk"    => $r['untuk'],
        "harga"    => (int) $r['harga'],
        "asli"     => (int) $r['harga_asli'],
        "warna"    => (int) $r['jumlah_warna'],
        "gambar"   => (string) $r['gambar'],
        "stok"     => (int) $r['stok'],
        "deskripsi" => (string) $r['deskripsi'],
        "foto_tambahan" => daftar_foto_tambahan($r['foto_tambahan'] ?? ""),
        "foto_ai"       => (int) ($r['foto_ai'] ?? 0) === 1,
        "foto_tryon"    => trim((string) ($r['foto_tryon'] ?? "")),
        "model_3d"      => trim((string) ($r['model_3d'] ?? "")),
        "video_tiktok"  => video_tiktok_url($r['video_tiktok'] ?? ""),
        "link_tiktok"   => url_https_tiktok($r['link_tiktok'] ?? "") ? trim($r['link_tiktok']) : "",
      ];
    }
    return $daftar;
  } catch (Throwable $e) {
    $cadangan = produk_cadangan();
    foreach ($cadangan as $i => $c) { $cadangan[$i]['id'] = $i + 1; }
    return $cadangan;
  }
}

$semua_produk = muat_produk();

function rupiah($angka) { return "Rp." . number_format($angka, 0, ",", ".") . ",00"; }
function diskon($harga, $asli) { return round(($asli - $harga) / $asli * 100); }

// Daftar id produk favorit. Disimpan di cookie browser (id dipisah tanda "-"),
// jadi tetap ada walau browser ditutup, dan tidak perlu mengubah database.
// Hanya id produk yang MASIH ADA yang dihitung, supaya angka di ikon hati tidak
// membengkak oleh produk yang sudah dihapus atau di-reset.
function daftar_favorit() {
  if (session_status() === PHP_SESSION_NONE) { session_start(); }
  if (!isset($_SESSION['user'])) { return []; }

  global $semua_produk;
  $uid = (int) ($_SESSION['user']['id'] ?? 0);
  if ($uid <= 0) { return []; }

  $ada = [];
  foreach ((array) ($semua_produk ?? []) as $p) { $ada[(int) ($p['id'] ?? 0)] = true; }

  $cookie_name = 'favorit_sv_u' . $uid;

  // 1. Utamakan baca dari database (tabel favorit_user) agar permanen per akun
  try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/config/koneksi.php";

    $cek = mysqli_query($koneksi, "SHOW TABLES LIKE 'favorit_user'");
    if ($cek && mysqli_num_rows($cek) > 0) {
      $st = mysqli_prepare($koneksi, "SELECT id_produk FROM favorit_user WHERE id_user = ? ORDER BY id ASC");
      mysqli_stmt_bind_param($st, "i", $uid);
      mysqli_stmt_execute($st);
      $res = mysqli_stmt_get_result($st);
      $ids = [];
      while ($r = mysqli_fetch_assoc($res)) {
        $n = (int) $r['id_produk'];
        if ($n > 0 && isset($ada[$n]) && !in_array($n, $ids, true)) {
          $ids[] = $n;
        }
      }
      mysqli_stmt_close($st);
      return $ids;
    }
  } catch (Throwable $e) {
    // Jika tabel belum dibuat atau DB offline, lanjut ke cadangan cookie khusus user
  }

  // 2. Cadangan: baca dari cookie khusus ID user ini (tidak terhapus saat logout)
  $mentah = $_COOKIE[$cookie_name] ?? "";
  $ids = [];
  if (is_string($mentah)) {
    foreach (explode("-", $mentah) as $x) {
      $n = (int) $x;
      if ($n > 0 && isset($ada[$n]) && !in_array($n, $ids, true)) { $ids[] = $n; }
      if (count($ids) >= 200) { break; }
    }
  }
  return $ids;
}

// Semua foto satu produk: foto utama dulu, lalu foto tambahan
function semua_foto($p) {
  $foto = [];
  if (!empty($p['gambar'])) { $foto[] = $p['gambar']; }
  foreach (($p['foto_tambahan'] ?? []) as $f) { $foto[] = $f; }
  return $foto ?: [(string) ($p['gambar'] ?? "")];
}

// Alamat halaman detail satu produk
function link_detail($p) { return "produk_detail.php?id=" . (int) ($p['id'] ?? 0); }

// Saring produk sesuai menu: pria / wanita / anak
function saring_produk($daftar, $menu) {
  if ($menu === "") {
    return $daftar;
  }
  return array_filter($daftar, function ($p) use ($menu) {
    return $p['untuk'] === $menu
        || ($p['untuk'] === "unisex" && in_array($menu, ["pria", "wanita"], true));
  });
}

// Satu kartu produk
function kartu_produk($p) {
  $stok_k = (int) ($p['stok'] ?? 20);
  $habis_k = $stok_k <= 0;
?>
  <article class="card <?= $habis_k ? 'is-habis' : '' ?>">
    <div class="card-img">
      <?php if ($habis_k): ?>
        <span class="badge-stok-habis">Stok Habis</span>
      <?php endif; ?>
      <img src="assets/img/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>" onerror="this.style.display='none'">
      <a href="<?= link_detail($p) ?>" aria-label="Lihat <?= htmlspecialchars($p['nama']) ?>" style="position:absolute;inset:0"></a>
      <?php $fav = in_array((int) ($p['id'] ?? 0), daftar_favorit(), true); ?>
      <button type="button" class="wish" data-id="<?= (int) ($p['id'] ?? 0) ?>" aria-label="<?= $fav ? 'Hapus dari favorit' : 'Tambah ke favorit' ?>" aria-pressed="<?= $fav ? 'true' : 'false' ?>">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" aria-hidden="true"><path d="M12 20.5S3.5 15 3.5 8.9A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8.5 1.9C20.5 15 12 20.5 12 20.5z"/></svg>
      </button>
    </div>
    <div class="card-info">
      <p class="harga"><?= rupiah($p['harga']) ?></p>
      <p class="asli"><?= rupiah($p['asli']) ?> Harga asli <span>-<?= diskon($p['harga'], $p['asli']) ?>%</span></p>
      <h3><a href="<?= link_detail($p) ?>"><?= htmlspecialchars($p['nama']) ?></a></h3>
      <p class="kategori"><?= htmlspecialchars($p['kategori']) ?></p>
      <p class="kategori"><?= $p['warna'] ?> pilihan warna</p>
      <?php if ($habis_k): ?>
        <p class="kategori stok-habis-teks">Stok habis (0 pcs)</p>
      <?php endif; ?>
      <p class="promo">BELI 2 DAPAT EXTRA DISKON 30% DI KERANJANG UNTUK PRODUK INI</p>
    </div>
  </article>
<?php }


// Terapkan filter + urutan dari alamat (?urut=...&harga=...&diskon=...&kategori[]=...)
function terapkan_filter($daftar, $q) {
  $kategori   = (isset($q['kategori']) && is_array($q['kategori'])) ? $q['kategori'] : [];
  $rentang    = $q['harga'] ?? "";
  $diskon_min = (int) ($q['diskon'] ?? 0);
  $urut       = $q['urut'] ?? "";

  // Batas harga: [minimal, di bawah]
  $batas = [
    "0-150"    => [0,      150000],
    "150-300"  => [150000, 300000],
    "300-atas" => [300000, PHP_INT_MAX],
  ];
  if (!in_array($diskon_min, [20, 30], true)) { $diskon_min = 0; }

  $hasil = array_filter($daftar, function ($p) use ($kategori, $rentang, $batas, $diskon_min) {
    if ($kategori && !in_array($p['kategori'], $kategori, true)) { return false; }
    if (isset($batas[$rentang])) {
      list($min, $max) = $batas[$rentang];
      if ($p['harga'] < $min || $p['harga'] >= $max) { return false; }
    }
    if ($diskon_min > 0 && diskon($p['harga'], $p['asli']) < $diskon_min) { return false; }
    return true;
  });

  $hasil = array_values($hasil);

  if ($urut === "termurah") {
    usort($hasil, function ($a, $b) { return $a['harga'] <=> $b['harga']; });
  } elseif ($urut === "termahal") {
    usort($hasil, function ($a, $b) { return $b['harga'] <=> $a['harga']; });
  } elseif ($urut === "diskon") {
    usort($hasil, function ($a, $b) {
      return diskon($b['harga'], $b['asli']) <=> diskon($a['harga'], $a['asli']);
    });
  } elseif ($urut === "nama") {
    usort($hasil, function ($a, $b) { return strcasecmp($a['nama'], $b['nama']); });
  }

  return $hasil;
}

// Hitung berapa filter yang sedang aktif (untuk angka di tombol)
function jumlah_filter_aktif($q) {
  $n = 0;
  if (!empty($q['kategori']) && is_array($q['kategori'])) { $n++; }
  if (in_array($q['harga'] ?? "", ["0-150", "150-300", "300-atas"], true)) { $n++; }
  if (in_array((int) ($q['diskon'] ?? 0), [20, 30], true)) { $n++; }
  if (in_array($q['urut'] ?? "", ["termurah", "termahal", "diskon", "nama"], true)) { $n++; }
  return $n;
}