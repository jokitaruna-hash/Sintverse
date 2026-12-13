<?php
// Baris tombol kategori: Semua / Pria / Wanita / Anak / Outlet.
// Isi $pil_aktif sebelum include: "semua", "pria", "wanita", "anak", atau "outlet".
$pil_aktif  = $pil_aktif ?? "semua";
$daftar_pil = [
  "semua"  => ["Semua",  "index.php#katalog"],
  "pria"   => ["Pria",   "index.php?menu=pria#katalog"],
  "wanita" => ["Wanita", "index.php?menu=wanita#katalog"],
  "anak"   => ["Anak",   "index.php?menu=anak#katalog"],
];
?>
<nav class="pil-row" aria-label="Pilih kategori">
  <?php foreach ($daftar_pil as $kode => $data_pil): ?>
    <a href="<?= $data_pil[1] ?>" class="pil"<?= $pil_aktif === $kode ? ' aria-current="page"' : '' ?>><?= $data_pil[0] ?></a>
  <?php endforeach; ?>
</nav>