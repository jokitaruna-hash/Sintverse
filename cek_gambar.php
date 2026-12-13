<?php
require "data_produk.php";

$folder = __DIR__ . "/assets/img/";
echo "<h3>Folder yang dibaca PHP:</h3>" . htmlspecialchars($folder) . "<hr>";

echo "<h3>File yang ada di folder itu:</h3>";
$ada = is_dir($folder) ? array_diff(scandir($folder), [".", ".."]) : [];
if (!$ada) { echo "<b style='color:red'>KOSONG atau folder tidak ditemukan</b><br>"; }
foreach ($ada as $f) { echo "[" . htmlspecialchars($f) . "]<br>"; }

echo "<hr><h3>Pencocokan dengan data produk:</h3>";
foreach ($semua_produk as $p) {
  $ok = is_file($folder . $p['gambar']);
  echo ($ok ? "✅ " : "❌ ") . htmlspecialchars($p['nama'])
     . " → [" . htmlspecialchars($p['gambar']) . "]<br>";
}