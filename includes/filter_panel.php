<?php
// Panel Filter & Urutkan. Butuh variabel: $produk (hasil akhir), $kategori_tersedia, $jumlah_aktif
$aksi        = basename($_SERVER['PHP_SELF']);
$f_urut      = $_GET['urut'] ?? "";
$f_harga     = $_GET['harga'] ?? "";
$f_diskon    = (string) ((int) ($_GET['diskon'] ?? 0));
$f_kategori  = (isset($_GET['kategori']) && is_array($_GET['kategori'])) ? $_GET['kategori'] : [];

$opsi_urut = [
  ""         => "Rekomendasi",
  "termurah" => "Harga: termurah",
  "termahal" => "Harga: termahal",
  "diskon"   => "Diskon terbesar",
  "nama"     => "Nama A-Z",
];
$opsi_harga = [
  ""         => "Semua harga",
  "0-150"    => "Di bawah Rp150.000",
  "150-300"  => "Rp150.000 - Rp300.000",
  "300-atas" => "Di atas Rp300.000",
];
$opsi_diskon = [
  "0"  => "Semua diskon",
  "20" => "20% ke atas",
  "30" => "30% ke atas",
];
?>
<div class="filter-bar">
  <p class="hasil-jumlah"><?= count($produk) ?> produk</p>

  <details class="filter">
    <summary>
      Filter &amp; Urutkan
      <?php if ($jumlah_aktif > 0): ?><span class="filter-badge"><?= $jumlah_aktif ?></span><?php endif; ?>
    </summary>

    <form method="get" action="<?= htmlspecialchars($aksi) ?><?= $aksi === 'index.php' ? '#katalog' : '' ?>" class="filter-panel">
      <?php if (!empty($_GET['menu'])): ?>
        <input type="hidden" name="menu" value="<?= htmlspecialchars((string) $_GET['menu']) ?>">
      <?php endif; ?>
      <div class="filter-kolom">

        <fieldset>
          <legend>Urutkan</legend>
          <?php foreach ($opsi_urut as $nilai => $label): ?>
            <label>
              <input type="radio" name="urut" value="<?= $nilai ?>" <?= (string) $f_urut === (string) $nilai ? 'checked' : '' ?>>
              <?= $label ?>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <fieldset>
          <legend>Harga</legend>
          <?php foreach ($opsi_harga as $nilai => $label): ?>
            <label>
              <input type="radio" name="harga" value="<?= $nilai ?>" <?= (string) $f_harga === (string) $nilai ? 'checked' : '' ?>>
              <?= $label ?>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <fieldset>
          <legend>Diskon</legend>
          <?php foreach ($opsi_diskon as $nilai => $label): ?>
            <label>
              <input type="radio" name="diskon" value="<?= $nilai ?>" <?= $f_diskon === (string) $nilai ? 'checked' : '' ?>>
              <?= $label ?>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <fieldset>
          <legend>Kategori</legend>
          <?php foreach ($kategori_tersedia as $kat): ?>
            <label>
              <input type="checkbox" name="kategori[]" value="<?= htmlspecialchars($kat) ?>" <?= in_array($kat, $f_kategori, true) ? 'checked' : '' ?>>
              <?= htmlspecialchars($kat) ?>
            </label>
          <?php endforeach; ?>
        </fieldset>

      </div>

      <div class="filter-aksi">
        <button type="submit">Terapkan</button>
        <a href="<?= htmlspecialchars($aksi) ?><?= $aksi === 'index.php' ? '#katalog' : '' ?>">Reset</a>
      </div>
    </form>
  </details>
</div>