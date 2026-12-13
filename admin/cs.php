<?php
require_once "auth.php";

$db_error = "";
$daftar   = [];
$filter = [
    "belum"   => ["Perlu dibalas", "t.dibaca_admin = 0 AND t.status <> 'ditutup'"],
    "dijawab" => ["Sudah dibalas", "t.status = 'dijawab'"],
    "ditutup" => ["Ditutup", "t.status = 'ditutup'"],
    "semua"   => ["Semua", "1 = 1"],
];
$f = $_GET['f'] ?? "belum";
if (!isset($filter[$f])) { $f = "belum"; }
$hitung = [];

try {
    foreach ($filter as $kode => $info) {
        $r = mysqli_query($koneksi, "SELECT COUNT(*) FROM cs_tiket t WHERE " . $info[1]);
        $hitung[$kode] = (int) mysqli_fetch_row($r)[0];
    }
    $hasil = mysqli_query($koneksi,
        "SELECT t.id, t.subjek, t.status, t.id_pesanan, t.dibaca_admin, t.diperbarui_pada, u.nama
         FROM cs_tiket t JOIN users u ON t.id_user = u.id
         WHERE " . $filter[$f][1] . "
         ORDER BY t.diperbarui_pada DESC, t.id DESC");
    while ($r = mysqli_fetch_assoc($hasil)) { $daftar[] = $r; }
} catch (Throwable $e) {
    $db_error = "Tabel customer service belum ada. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu.";
}

$judul = "Layanan CS";
$menu  = "cs";
require "_atas.php";
?>
    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php else: ?>
    <nav class="tab-filter" aria-label="Saring percakapan">
      <?php foreach ($filter as $kode => $info): ?>
        <a href="cs.php?f=<?= $kode ?>" class="<?= $f === $kode ? 'on' : '' ?>"><?= e($info[0]) ?> <span><?= $hitung[$kode] ?></span></a>
      <?php endforeach; ?>
    </nav>

    <div class="tabel-wrap">
      <table>
        <thead><tr><th>Pelanggan</th><th>Subjek</th><th>Pesanan</th><th>Status</th><th>Terakhir</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$daftar): ?>
          <tr><td colspan="6" class="kosong">Tidak ada percakapan di tab ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $t): ?>
          <tr>
            <td><?= e($t['nama']) ?></td>
            <td><?= e($t['subjek']) ?><?= (int) $t['dibaca_admin'] === 0 && $t['status'] !== 'ditutup' ? ' <span class="lencana-menu">BARU</span>' : '' ?></td>
            <td><?= $t['id_pesanan'] ? '<a href="pesanan_detail.php?id=' . (int) $t['id_pesanan'] . '">#' . (int) $t['id_pesanan'] . '</a>' : '-' ?></td>
            <td><span class="status t-<?= e($t['status']) ?>"><?= e(cs_label_status($t['status'])) ?></span></td>
            <td><?= e(date("d/m/Y H:i", strtotime($t['diperbarui_pada']))) ?></td>
            <td><a href="cs_detail.php?id=<?= (int) $t['id'] ?>" class="btn kecil putih">Buka</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
