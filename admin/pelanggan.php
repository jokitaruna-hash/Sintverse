<?php
require_once "auth.php";

$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.id, u.nama, u.email, u.dibuat_pada,
               COUNT(p.id) AS jml_pesanan,
               COALESCE(SUM(CASE WHEN p.status_bayar='lunas' AND p.status<>'dibatalkan' THEN p.total ELSE 0 END), 0) AS total_belanja
        FROM users u
        LEFT JOIN pesanan p ON p.id_user = u.id
        WHERE u.role = 'user'";
if ($q !== '') {
    $sql .= " AND (u.nama LIKE ? OR u.email LIKE ?)";
}
$sql .= " GROUP BY u.id ORDER BY u.id DESC";

$st = mysqli_prepare($koneksi, $sql);
if ($q !== '') {
    $like = "%" . $q . "%";
    mysqli_stmt_bind_param($st, "ss", $like, $like);
}
mysqli_stmt_execute($st);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
mysqli_stmt_close($st);

$judul = "Daftar Pelanggan";
$menu  = "pelanggan";
require "_atas.php";
?>

<form method="get" style="margin-bottom:16px; display:flex; gap:8px; flex-wrap:wrap;">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email pelanggan..." style="padding:8px 12px; width:280px; border:1px solid #d1d5db; border-radius:8px;">
  <button type="submit" class="btn">Cari</button>
  <?php if ($q !== ''): ?><a href="pelanggan.php" class="btn putih">Reset</a><?php endif; ?>
</form>

<div class="tabel-wrap">
  <table>
    <thead>
      <tr><th>ID</th><th>Nama</th><th>Email</th><th>Bergabung</th><th>Pesanan</th><th>Total Belanja (Lunas)</th></tr>
    </thead>
    <tbody>
      <?php if ($daftar): foreach ($daftar as $u): ?>
        <tr>
          <td>#<?= (int) $u['id'] ?></td>
          <td><strong><?= e($u['nama']) ?></strong></td>
          <td><?= e($u['email']) ?></td>
          <td><?= !empty($u['dibuat_pada']) ? e(date('d/m/Y', strtotime($u['dibuat_pada']))) : '-' ?></td>
          <td><?= (int) $u['jml_pesanan'] ?></td>
          <td><?= rupiah($u['total_belanja']) ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="6" class="kosong">Belum ada pelanggan ditemukan.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require "_bawah.php"; ?>
