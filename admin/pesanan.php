<?php
require_once "auth.php";

$db_error = "";
$daftar   = [];
$hitung   = ["semua" => 0, "verifikasi" => 0, "belum" => 0, "proses" => 0, "kirim" => 0, "selesai" => 0, "batal" => 0];

// Penyaring tab: nama => [label, kondisi SQL]
$filter = [
  "semua"      => ["Semua", "1 = 1"],
  "verifikasi" => ["Perlu diverifikasi", "p.status = 'menunggu_pembayaran' AND p.status_bayar = 'menunggu_verifikasi'"],
  "belum"      => ["Belum dibayar", "p.status = 'menunggu_pembayaran' AND p.status_bayar IN ('belum', 'ditolak')"],
  "proses"     => ["Perlu dikirim", "p.status = 'diproses'"],
  "kirim"      => ["Dikirim", "p.status = 'dikirim'"],
  "selesai"    => ["Selesai", "p.status = 'selesai'"],
  "batal"      => ["Dibatalkan", "p.status = 'dibatalkan'"],
];
$f = $_GET['f'] ?? "semua";
if (!isset($filter[$f])) { $f = "semua"; }

try {
    psn_batalkan_kedaluwarsa($koneksi);

    foreach ($filter as $kode => $info) {
        $r = mysqli_query($koneksi, "SELECT COUNT(*) FROM pesanan p WHERE " . $info[1]);
        $hitung[$kode] = (int) mysqli_fetch_row($r)[0];
    }

    $hasil = mysqli_query($koneksi,
        "SELECT p.id, p.total, p.status, p.status_bayar, p.metode_bayar, p.tanggal, u.nama, u.email
         FROM pesanan p JOIN users u ON p.id_user = u.id
         WHERE " . $filter[$f][1] . "
         ORDER BY p.tanggal DESC, p.id DESC");
    while ($r = mysqli_fetch_assoc($hasil)) { $daftar[] = $r; }
} catch (Throwable $e) {
    $db_error = "Database belum diperbarui. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu.";
}

$judul = "Kelola Pesanan";
$menu  = "pesanan";
require "_atas.php";
?>
    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php else: ?>

    <nav class="tab-filter" aria-label="Saring pesanan">
      <?php foreach ($filter as $kode => $info): ?>
        <a href="pesanan.php?f=<?= $kode ?>" class="<?= $f === $kode ? 'on' : '' ?>"><?= e($info[0]) ?> <span><?= $hitung[$kode] ?></span></a>
      <?php endforeach; ?>
    </nav>

    <div class="tabel-wrap">
      <table>
        <thead>
          <tr><th>Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
          <tr><td colspan="7" class="kosong">Tidak ada pesanan di tab ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $r): ?>
          <tr>
            <td><a href="pesanan_detail.php?id=<?= (int) $r['id'] ?>"><strong>#<?= (int) $r['id'] ?></strong></a></td>
            <td><?= e(date("d/m/Y H:i", strtotime($r['tanggal']))) ?></td>
            <td><?= e($r['nama']) ?><br><small class="abu"><?= e($r['email']) ?></small></td>
            <td><?= rupiah($r['total']) ?></td>
            <td>
              <?php if ($r['status'] !== 'dibatalkan'): ?>
                <span class="status b-<?= e($r['status_bayar']) ?>"><?= e(psn_label_bayar($r['status_bayar'])) ?></span>
              <?php else: ?>-<?php endif; ?>
            </td>
            <td><span class="status s-<?= e($r['status']) ?>"><?= e(psn_label_status($r['status'])) ?></span></td>
            <td><a href="pesanan_detail.php?id=<?= (int) $r['id'] ?>" class="btn kecil putih"><?= ($r['status_bayar'] === 'menunggu_verifikasi' && $r['status'] === 'menunggu_pembayaran') ? 'Verifikasi' : 'Detail' ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
