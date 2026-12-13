<?php
require_once "auth.php";

$q = trim($_GET['q'] ?? "");
$cari = "%" . $q . "%";

$stmt = mysqli_prepare($koneksi,
  "SELECT p.*, k.nama_kategori
   FROM produk p LEFT JOIN kategori k ON p.id_kategori = k.id
   WHERE p.nama LIKE ?
   ORDER BY p.id DESC");
mysqli_stmt_bind_param($stmt, "s", $cari);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$pesan = $_GET['pesan'] ?? "";
$daftar_pesan = [
  "tambah"  => ["sukses", "Produk berhasil ditambahkan."],
  "ubah"    => ["sukses", "Produk berhasil diperbarui."],
  "hapus"   => ["sukses", "Produk berhasil dihapus."],
  "dipakai" => ["error",  "Produk tidak bisa dihapus karena sudah ada di pesanan."],
  "gagal"   => ["error",  "Terjadi kesalahan. Coba lagi."],
];

$judul = "Kelola Produk";
$menu  = "produk";
require "_atas.php";
?>
    <?php if (isset($daftar_pesan[$pesan])): ?>
      <div class="pesan <?= $daftar_pesan[$pesan][0] ?>"><?= e($daftar_pesan[$pesan][1]) ?></div>
    <?php endif; ?>

    <div class="bar">
      <form method="get" class="cari">
        <label for="q" class="sr-only">Cari produk</label>
        <input type="text" id="q" name="q" placeholder="Cari nama produk" value="<?= e($q) ?>">
        <button type="submit" class="btn kecil">Cari</button>
      </form>
      <a href="produk_form.php" class="btn">+ Tambah produk</a>
    </div>

    <div class="tabel-wrap">
      <table>
        <thead>
          <tr><th>No</th><th>Foto</th><th>Nama Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Detail</th></tr>
        </thead>
        <tbody>
        <?php if (mysqli_num_rows($hasil) === 0): ?>
          <tr><td colspan="7" class="kosong">Belum ada produk.</td></tr>
        <?php endif; ?>
        <?php $no = 1; while ($p = mysqli_fetch_assoc($hasil)): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <div class="thumb">
                <?php if ($p['gambar']): ?>
                  <img src="../assets/img/<?= e($p['gambar']) ?>" alt="" onerror="this.style.display='none'">
                <?php endif; ?>
              </div>
            </td>
            <td><?= e($p['nama']) ?><?php if (!empty($p['link_tiktok'])): ?><br><small class="abu">Afiliasi TikTok</small><?php endif; ?></td>
            <td><?= e($p['nama_kategori'] ?? '-') ?></td>
            <td>
              <?= rupiah($p['harga']) ?><br>
              <small class="abu"><?= rupiah($p['harga_asli']) ?></small>
            </td>
            <td class="<?= (int) $p['stok'] <= 0 ? 'stok-habis-admin' : '' ?>"><?= (int) $p['stok'] <= 0 ? '0 (Habis)' : (int) $p['stok'] ?></td>
            <td class="aksi-sel">
              <a href="produk_form.php?id=<?= $p['id'] ?>" class="btn kecil putih">Ubah</a>
              <form method="post" action="produk_hapus.php" onsubmit="return confirm('Hapus produk ini?');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn kecil bahaya">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
<?php require "_bawah.php"; ?>