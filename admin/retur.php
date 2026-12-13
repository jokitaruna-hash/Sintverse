<?php
require_once "auth.php";

$db_error = "";
$daftar   = [];
$hitung   = [
  "semua"                => 0,
  "menunggu"             => 0,
  "disetujui"            => 0,
  "barang_dikirim_balik" => 0,
  "selesai"              => 0,
  "ditolak"              => 0,
];

$filter = [
  "semua"                => "Semua",
  "menunggu"             => "Menunggu",
  "disetujui"            => "Disetujui",
  "barang_dikirim_balik" => "Dikirim Balik",
  "selesai"              => "Selesai",
  "ditolak"              => "Ditolak",
];
$f = $_GET['f'] ?? "semua";
if (!isset($filter[$f])) { $f = "semua"; }

try {
    if (!rtr_tersedia($koneksi)) {
        $db_error = "Tabel retur_pesanan belum ada. Jalankan database/tambah_retur.sql di phpMyAdmin (tab SQL) terlebih dahulu.";
    } else {
        // Hitung jumlah per status memakai prepared statement
        $st_all = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM retur_pesanan");
        mysqli_stmt_execute($st_all);
        $hitung['semua'] = (int) mysqli_fetch_row(mysqli_stmt_get_result($st_all))[0];

        $st_cnt = mysqli_prepare($koneksi, "SELECT status, COUNT(*) AS jml FROM retur_pesanan GROUP BY status");
        mysqli_stmt_execute($st_cnt);
        $res_cnt = mysqli_stmt_get_result($st_cnt);
        while ($row = mysqli_fetch_assoc($res_cnt)) {
            if (isset($hitung[$row['status']])) {
                $hitung[$row['status']] = (int) $row['jml'];
            }
        }

        // Ambil daftar pengajuan retur sesuai filter
        $sql = "SELECT r.id, r.pesanan_id, r.alasan, r.solusi, r.status, r.resi_retur, r.dibuat_pada,
                       p.total, u.nama AS nama_user, u.email AS email_user
                FROM retur_pesanan r
                JOIN pesanan p ON r.pesanan_id = p.id
                JOIN users u   ON r.user_id = u.id";
        if ($f !== "semua") {
            $sql .= " WHERE r.status = ?";
        }
        $sql .= " ORDER BY FIELD(r.status, 'menunggu', 'barang_dikirim_balik', 'disetujui', 'selesai', 'ditolak'), r.dibuat_pada DESC, r.id DESC";

        $st = mysqli_prepare($koneksi, $sql);
        if ($f !== "semua") {
            mysqli_stmt_bind_param($st, "s", $f);
        }
        mysqli_stmt_execute($st);
        $hasil = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($hasil)) { $daftar[] = $r; }
    }
} catch (Throwable $e) {
    $db_error = "Gagal memuat data retur. Pastikan database/tambah_retur.sql sudah dijalankan.";
}

$judul = "Kelola Retur Barang";
$menu  = "retur";
require "_atas.php";
?>
    <?php if ($db_error): ?>
      <div class="pesan error" role="alert"><?= e($db_error) ?></div>
    <?php else: ?>

    <nav class="tab-filter" aria-label="Saring pengajuan retur">
      <?php foreach ($filter as $kode => $label): ?>
        <a href="retur.php?f=<?= e($kode) ?>" class="<?= $f === $kode ? 'on' : '' ?>"><?= e($label) ?> <span><?= (int) $hitung[$kode] ?></span></a>
      <?php endforeach; ?>
    </nav>

    <div class="tabel-wrap">
      <table>
        <thead>
          <tr>
            <th>Retur</th>
            <th>Pesanan</th>
            <th>Tanggal</th>
            <th>Pembeli</th>
            <th>Alasan &amp; Solusi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
          <tr><td colspan="7" class="kosong">Tidak ada pengajuan retur di tab ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $r): ?>
          <tr>
            <td><strong>#<?= (int) $r['id'] ?></strong></td>
            <td><a href="pesanan_detail.php?id=<?= (int) $r['pesanan_id'] ?>">#<?= (int) $r['pesanan_id'] ?></a><br><small class="abu"><?= rupiah($r['total']) ?></small></td>
            <td><?= e(date("d/m/Y H:i", strtotime($r['dibuat_pada']))) ?></td>
            <td><?= e($r['nama_user']) ?><br><small class="abu"><?= e($r['email_user']) ?></small></td>
            <td>
              <strong><?= e($r['alasan']) ?></strong><br>
              <small class="abu"><?= e(rtr_label_solusi($r['solusi'])) ?><?= !empty($r['resi_retur']) ? ' &middot; Resi: ' . e($r['resi_retur']) : '' ?></small>
            </td>
            <td><span class="status r-<?= e($r['status']) ?>"><?= e(rtr_label_status($r['status'])) ?></span></td>
            <td>
              <a href="retur_detail.php?id=<?= (int) $r['id'] ?>" class="btn kecil putih">
                <?= $r['status'] === 'menunggu' ? 'Tinjau' : ($r['status'] === 'barang_dikirim_balik' ? 'Selesaikan' : 'Detail') ?>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php require "_bawah.php"; ?>
