<?php
// Pencarian produk: cocokkan kata kunci dengan nama, kategori, tujuan (pria/wanita/anak), dan deskripsi.
require_once "data_produk.php";

// Huruf kecil yang tetap jalan walau ekstensi mbstring tidak aktif
function huruf_kecil($teks) {
  return function_exists('mb_strtolower') ? mb_strtolower($teks, 'UTF-8') : strtolower($teks);
}

$kata_cari = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : "";
$kata_cari = substr($kata_cari, 0, 60);

// Kata sehari-hari yang diarahkan ke kategori yang ada
$sinonim = [
  "cowok" => "pria", "laki-laki" => "pria", "lelaki" => "pria",
  "cewek" => "wanita", "perempuan" => "wanita",
  "kids" => "anak", "bocah" => "anak",
  "celana" => "celana", "kemeja" => "kemeja",
];

$hasil = [];
if ($kata_cari !== "") {
  $kata = preg_split('/\s+/', huruf_kecil($kata_cari), -1, PREG_SPLIT_NO_EMPTY);
  $kata = array_slice($kata, 0, 5);
  $kata = array_map(function ($k) use ($sinonim) { return $sinonim[$k] ?? $k; }, $kata);

  foreach ($semua_produk as $p) {
    $nama  = huruf_kecil($p['nama']);
    $lain  = huruf_kecil($p['kategori'] . " " . $p['untuk'] . " " . ($p['deskripsi'] ?? ""));
    if ($p['untuk'] === "unisex") { $lain .= " pria wanita"; }

    $skor = 0;
    $cocok = true;
    foreach ($kata as $k) {
      if (strpos($nama, $k) !== false)      { $skor += 2; }
      elseif (strpos($lain, $k) !== false)  { $skor += 1; }
      else { $cocok = false; break; }
    }
    if ($cocok) { $p['_skor'] = $skor; $hasil[] = $p; }
  }
  // Yang namanya cocok tampil lebih dulu
  usort($hasil, function ($a, $b) { return $b['_skor'] <=> $a['_skor']; });
}

$judul_halaman = ($kata_cari !== "" ? "Cari: " . $kata_cari : "Cari produk") . " - Sintverse";

require "includes/header.php";
?>

  <main class="container">
    <p class="breadcrumb"><a href="index.php">Beranda</a> / Pencarian</p>
    <h1>PENCARIAN</h1>

    <?php if ($kata_cari === ""): ?>
      <p class="sub-halaman">Ketik kata kunci di kolom pencarian di atas, misalnya &ldquo;hoodie&rdquo; atau &ldquo;jaket&rdquo;.</p>
      <p><a href="pria.php" style="text-decoration:underline">Pria</a> &nbsp;
         <a href="wanita.php" style="text-decoration:underline">Wanita</a> &nbsp;
         <a href="anak.php" style="text-decoration:underline">Anak</a></p>
    <?php else: ?>
      <p class="sub-halaman"><?= count($hasil) ?> produk untuk &ldquo;<?= htmlspecialchars($kata_cari) ?>&rdquo;.</p>

      <section class="grid">
        <?php if (count($hasil) === 0): ?>
          <p class="kosong">
            Tidak ada produk yang cocok. Coba kata lain, atau lihat
            <a href="index.php#katalog" style="text-decoration:underline">semua produk</a>.
          </p>
        <?php endif; ?>

        <?php foreach ($hasil as $p): ?>
          <?php kartu_produk($p); ?>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require "includes/footer.php"; ?>
