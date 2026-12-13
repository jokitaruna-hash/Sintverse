<?php
require_once "auth.php";
require_once __DIR__ . "/../includes/tiktok_fungsi.php";

// Hapus hanya lewat POST + token CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: produk.php");
    exit;
}
cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $st = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    $del = mysqli_prepare($koneksi, "DELETE FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($del, "i", $id);
    mysqli_stmt_execute($del);

    if ($p && $p['gambar']) {
        $file = __DIR__ . "/../assets/img/" . basename($p['gambar']);
        if (is_file($file)) { @unlink($file); }
    }
    // Hapus juga foto tambahan
    if ($p) {
        foreach (daftar_foto_tambahan($p['foto_tambahan'] ?? "") as $f) {
            $file = __DIR__ . "/../assets/img/" . basename($f);
            if (is_file($file)) { @unlink($file); }
        }
    }
    header("Location: produk.php?pesan=hapus");
} catch (Throwable $err) {
    // Biasanya gagal karena produk sudah dipakai di detail_pesanan
    header("Location: produk.php?pesan=dipakai");
}
exit;