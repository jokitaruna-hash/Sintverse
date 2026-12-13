<?php
require_once "auth.php";

$pesan    = "";
$error    = "";
$db_error = "";
$daftar   = [];
$edit     = null;

$cek_tbl = mysqli_query($koneksi, "SHOW TABLES LIKE 'voucher'");
if (!$cek_tbl || mysqli_num_rows($cek_tbl) === 0) {
    $db_error = "Tabel voucher belum ada. Jalankan database/tambah_voucher.sql di phpMyAdmin terlebih dahulu.";
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'simpan') {
            $id          = (int) ($_POST['id'] ?? 0);
            $kode        = strtoupper(preg_replace('/[^A-Z0-9_\-]/', '', trim($_POST['kode'] ?? '')));
            $deskripsi   = trim($_POST['deskripsi'] ?? '');
            $tipe        = ($_POST['tipe'] ?? 'persen') === 'nominal' ? 'nominal' : 'persen';
            $nilai       = max(1, (int) ($_POST['nilai'] ?? 0));
            $maks_diskon = max(0, (int) ($_POST['maks_diskon'] ?? 0));
            $min_belanja = max(0, (int) ($_POST['min_belanja'] ?? 0));
            $kuota       = max(0, (int) ($_POST['kuota'] ?? 0));
            $aktif       = isset($_POST['aktif']) ? 1 : 0;
            $berlaku     = trim($_POST['berlaku_sampai'] ?? '') ?: null;
            if ($berlaku) { $berlaku = str_replace('T', ' ', $berlaku) . ':00'; }

            if ($kode === '') {
                $error = "Kode voucher wajib diisi (huruf/angka).";
            } else {
                try {
                    if ($id > 0) {
                        $st = mysqli_prepare($koneksi,
                          "UPDATE voucher SET kode=?, deskripsi=?, tipe=?, nilai=?, maks_diskon=?, min_belanja=?, kuota=?, aktif=?, berlaku_sampai=? WHERE id=?");
                        mysqli_stmt_bind_param($st, "sssiiiiisi", $kode, $deskripsi, $tipe, $nilai, $maks_diskon, $min_belanja, $kuota, $aktif, $berlaku, $id);
                        mysqli_stmt_execute($st);
                        $pesan = "Voucher $kode berhasil diperbarui.";
                    } else {
                        $st = mysqli_prepare($koneksi,
                          "INSERT INTO voucher (kode, deskripsi, tipe, nilai, maks_diskon, min_belanja, kuota, aktif, berlaku_sampai) VALUES (?,?,?,?,?,?,?,?,?)");
                        mysqli_stmt_bind_param($st, "sssiiiiis", $kode, $deskripsi, $tipe, $nilai, $maks_diskon, $min_belanja, $kuota, $aktif, $berlaku);
                        mysqli_stmt_execute($st);
                        $pesan = "Voucher $kode berhasil ditambahkan.";
                    }
                } catch (Throwable $e) {
                    $error = "Gagal menyimpan voucher. Pastikan kode belum dipakai.";
                }
            }
        } elseif ($aksi === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = mysqli_prepare($koneksi, "UPDATE voucher SET aktif = IF(aktif=1, 0, 1) WHERE id = ?");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            $pesan = "Status voucher diperbarui.";
        } elseif ($aksi === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = mysqli_prepare($koneksi, "DELETE FROM voucher WHERE id = ?");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            $pesan = "Voucher dihapus.";
        }
    }

    if (!empty($_GET['edit'])) {
        $eid = (int) $_GET['edit'];
        $st = mysqli_prepare($koneksi, "SELECT * FROM voucher WHERE id = ?");
        mysqli_stmt_bind_param($st, "i", $eid);
        mysqli_stmt_execute($st);
        $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    }

    $daftar = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM voucher ORDER BY id DESC"), MYSQLI_ASSOC);
}

$judul = "Manajemen Voucher";
$menu  = "voucher";
require "_atas.php";
?>

<?php if ($db_error): ?><div class="pesan error"><?= e($db_error) ?></div><?php else: ?>
<?php if ($pesan): ?><div class="pesan sukses"><?= e($pesan) ?></div><?php endif; ?>
<?php if ($error): ?><div class="pesan error"><?= e($error) ?></div><?php endif; ?>

<section class="kotak-isi" style="margin-bottom:24px;">
  <h2 style="margin-top:0"><?= $edit ? 'Edit Voucher: ' . e($edit['kode']) : 'Tambah Voucher Baru' ?></h2>
  <form method="post" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:12px; margin-top:12px;">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

    <div class="field"><label>Kode Voucher</label><input type="text" name="kode" required value="<?= e($edit['kode'] ?? '') ?>" placeholder="SINT10"></div>
    <div class="field"><label>Deskripsi</label><input type="text" name="deskripsi" value="<?= e($edit['deskripsi'] ?? '') ?>" placeholder="Diskon 10%"></div>
    <div class="field"><label>Tipe</label>
      <select name="tipe">
        <option value="persen" <?= ($edit['tipe'] ?? '') === 'persen' ? 'selected' : '' ?>>Persen (%)</option>
        <option value="nominal" <?= ($edit['tipe'] ?? '') === 'nominal' ? 'selected' : '' ?>>Nominal (Rp)</option>
      </select>
    </div>
    <div class="field"><label>Nilai Diskon</label><input type="number" name="nilai" min="1" required value="<?= (int) ($edit['nilai'] ?? 10) ?>"></div>
    <div class="field"><label>Maks. Diskon (Rp, 0=bebas)</label><input type="number" name="maks_diskon" min="0" value="<?= (int) ($edit['maks_diskon'] ?? 0) ?>"></div>
    <div class="field"><label>Min. Belanja (Rp)</label><input type="number" name="min_belanja" min="0" value="<?= (int) ($edit['min_belanja'] ?? 0) ?>"></div>
    <div class="field"><label>Kuota (0=tanpa batas)</label><input type="number" name="kuota" min="0" value="<?= (int) ($edit['kuota'] ?? 100) ?>"></div>
    <div class="field"><label>Berlaku Sampai</label>
      <input type="datetime-local" name="berlaku_sampai" value="<?= !empty($edit['berlaku_sampai']) ? e(date('Y-m-d\TH:i', strtotime($edit['berlaku_sampai']))) : '' ?>">
    </div>
    <div class="field cek" style="display:flex;align-items:center;margin-top:18px;">
      <label><input type="checkbox" name="aktif" <?= ($edit['aktif'] ?? 1) ? 'checked' : '' ?>> Aktifkan Voucher</label>
    </div>
    <div style="grid-column:1/-1; display:flex; gap:10px;">
      <button type="submit" class="btn"><?= $edit ? 'Simpan Perubahan' : '+ Tambah Voucher' ?></button>
      <?php if ($edit): ?><a href="voucher.php" class="btn putih">Batal</a><?php endif; ?>
    </div>
  </form>
</section>

<div class="tabel-wrap">
  <table>
    <thead>
      <tr><th>Kode</th><th>Potongan</th><th>Min. Belanja</th><th>Kuota</th><th>Berlaku s/d</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="kosong">Belum ada voucher.</td></tr>
      <?php endif; ?>
      <?php foreach ($daftar as $v): ?>
        <tr>
          <td><strong><?= e($v['kode']) ?></strong><br><small class="abu"><?= e($v['deskripsi']) ?></small></td>
          <td><?= $v['tipe'] === 'persen' ? (int) $v['nilai'] . '%' : rupiah($v['nilai']) ?><?= $v['maks_diskon'] > 0 ? '<br><small class="abu">Maks ' . rupiah($v['maks_diskon']) . '</small>' : '' ?></td>
          <td><?= rupiah($v['min_belanja']) ?></td>
          <td><?= (int) $v['terpakai'] ?> / <?= $v['kuota'] > 0 ? (int) $v['kuota'] : '&infin;' ?></td>
          <td><?= $v['berlaku_sampai'] ? e(date('d/m/Y H:i', strtotime($v['berlaku_sampai']))) : 'Selamanya' ?></td>
          <td><span class="status <?= $v['aktif'] ? 's-selesai' : 's-dibatalkan' ?>"><?= $v['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap;">
            <a href="voucher.php?edit=<?= (int) $v['id'] ?>" class="btn kecil putih">Edit</a>
            <form method="post" style="display:inline">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
              <button type="submit" class="btn kecil putih"><?= $v['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" style="display:inline" onsubmit="return confirm('Hapus voucher ini?')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
              <button type="submit" class="btn kecil bahaya">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require "_bawah.php"; ?>
