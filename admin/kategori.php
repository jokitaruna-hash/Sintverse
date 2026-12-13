<?php
require_once "auth.php";

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id   = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        if ($nama === '') {
            $error = "Nama kategori tidak boleh kosong.";
        } else {
            try {
                if ($id > 0) {
                    $st = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ? WHERE id = ?");
                    mysqli_stmt_bind_param($st, "si", $nama, $id);
                    mysqli_stmt_execute($st);
                    $pesan = "Kategori berhasil diperbarui.";
                } else {
                    $st = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
                    mysqli_stmt_bind_param($st, "s", $nama);
                    mysqli_stmt_execute($st);
                    $pesan = "Kategori baru berhasil ditambahkan.";
                }
            } catch (Throwable $e) {
                $error = "Gagal menyimpan kategori. Pastikan nama kategori belum ada.";
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $cek = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM produk WHERE id_kategori = ?");
        mysqli_stmt_bind_param($cek, "i", $id);
        mysqli_stmt_execute($cek);
        $dipakai = (int) mysqli_fetch_row(mysqli_stmt_get_result($cek))[0];
        if ($dipakai > 0) {
            $error = "Kategori tidak bisa dihapus karena masih dipakai oleh $dipakai produk.";
        } else {
            $st = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id = ?");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            $pesan = "Kategori dihapus.";
        }
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $st = mysqli_prepare($koneksi, "SELECT id, nama_kategori FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($st, "i", $eid);
    mysqli_stmt_execute($st);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
}

$daftar = mysqli_fetch_all(mysqli_query($koneksi,
  "SELECT k.id, k.nama_kategori, COUNT(p.id) AS jml_produk
   FROM kategori k LEFT JOIN produk p ON p.id_kategori = k.id
   GROUP BY k.id, k.nama_kategori ORDER BY k.nama_kategori ASC"), MYSQLI_ASSOC);

$judul = "Kelola Kategori";
$menu  = "kategori";
require "_atas.php";
?>

<?php if ($pesan): ?><div class="pesan sukses"><?= e($pesan) ?></div><?php endif; ?>
<?php if ($error): ?><div class="pesan error"><?= e($error) ?></div><?php endif; ?>

<form method="post" style="margin-bottom:18px; display:flex; gap:10px; flex-wrap:wrap;">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <input type="text" name="nama_kategori" required value="<?= e($edit['nama_kategori'] ?? '') ?>" placeholder="Nama kategori baru..." style="padding:8px 12px; width:260px; border:1px solid #d1d5db; border-radius:8px;">
  <button type="submit" class="btn"><?= $edit ? 'Simpan Perubahan' : '+ Tambah Kategori' ?></button>
  <?php if ($edit): ?><a href="kategori.php" class="btn putih">Batal</a><?php endif; ?>
</form>

<div class="tabel-wrap">
  <table>
    <thead><tr><th>ID</th><th>Nama Kategori</th><th>Jumlah Produk</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php if (!$daftar): ?>
        <tr><td colspan="4" class="kosong">Belum ada kategori.</td></tr>
      <?php endif; ?>
      <?php foreach ($daftar as $k): ?>
        <tr>
          <td>#<?= (int) $k['id'] ?></td>
          <td><strong><?= e($k['nama_kategori']) ?></strong></td>
          <td><?= (int) $k['jml_produk'] ?> produk</td>
          <td style="display:flex;gap:6px;">
            <a href="kategori.php?edit=<?= (int) $k['id'] ?>" class="btn kecil putih">Edit</a>
            <form method="post" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
              <button type="submit" class="btn kecil bahaya">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require "_bawah.php"; ?>
