<?php
require_once "auth.php";

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   { $dari = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $sampai = date('Y-m-d'); }

$awal  = $dari . " 00:00:00";
$akhir = $sampai . " 23:59:59";

$st = mysqli_prepare($koneksi,
  "SELECT p.id, p.tanggal, u.nama AS pelanggan, p.total, p.ongkir, p.status, p.status_bayar
   FROM pesanan p
   JOIN users u ON u.id = p.id_user
   WHERE p.status_bayar = 'lunas' AND p.status <> 'dibatalkan'
     AND p.tanggal BETWEEN ? AND ?
   ORDER BY p.tanggal DESC");
mysqli_stmt_bind_param($st, "ss", $awal, $akhir);
mysqli_stmt_execute($st);
$transaksi = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
mysqli_stmt_close($st);

// Rekap Total Laporan Harian (hari ini + per tanggal dalam rentang filter)
$hari_ini = date('Y-m-d');
$st_hari = mysqli_prepare($koneksi,
  "SELECT COUNT(*) AS jml_transaksi,
          COALESCE(SUM(total), 0) AS total_omzet,
          COALESCE(SUM(ongkir), 0) AS total_ongkir
   FROM pesanan
   WHERE status_bayar = 'lunas' AND status <> 'dibatalkan'
     AND DATE(tanggal) = ?");
mysqli_stmt_bind_param($st_hari, "s", $hari_ini);
mysqli_stmt_execute($st_hari);
$rekap_hari_ini = mysqli_fetch_assoc(mysqli_stmt_get_result($st_hari)) ?: ['jml_transaksi' => 0, 'total_omzet' => 0, 'total_ongkir' => 0];
mysqli_stmt_close($st_hari);

$st_harian = mysqli_prepare($koneksi,
  "SELECT DATE(p.tanggal) AS tgl,
          COUNT(DISTINCT p.id) AS jml_transaksi,
          COALESCE(SUM(p.total), 0) AS total_omzet,
          COALESCE(SUM(p.ongkir), 0) AS total_ongkir
   FROM pesanan p
   WHERE p.status_bayar = 'lunas' AND p.status <> 'dibatalkan'
     AND p.tanggal BETWEEN ? AND ?
   GROUP BY DATE(p.tanggal)
   ORDER BY tgl DESC");
mysqli_stmt_bind_param($st_harian, "ss", $awal, $akhir);
mysqli_stmt_execute($st_harian);
$laporan_harian = mysqli_fetch_all(mysqli_stmt_get_result($st_harian), MYSQLI_ASSOC);
mysqli_stmt_close($st_harian);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-sintverse-' . $dari . '-sd-' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['=== REKAP TOTAL HARIAN ===']);
    fputcsv($out, ['Tanggal', 'Jumlah Transaksi', 'Total Ongkir', 'Omzet Bersih Barang', 'Total Omzet Harian']);
    foreach ($laporan_harian as $lh) {
        $bersih_h = max(0, (int)$lh['total_omzet'] - (int)$lh['total_ongkir']);
        fputcsv($out, [$lh['tgl'], $lh['jml_transaksi'], $lh['total_ongkir'], $bersih_h, $lh['total_omzet']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['=== RINCIAN TRANSAKSI ===']);
    fputcsv($out, ['ID Pesanan', 'Tanggal', 'Pelanggan', 'Ongkir', 'Total', 'Status']);
    foreach ($transaksi as $t) {
        fputcsv($out, ['#' . $t['id'], $t['tanggal'], $t['pelanggan'], $t['ongkir'], $t['total'], $t['status']]);
    }
    fclose($out);
    exit;
}

$total_omzet  = 0;
$total_ongkir = 0;
foreach ($transaksi as $t) {
    $total_omzet  += (int) $t['total'];
    $total_ongkir += (int) $t['ongkir'];
}

$st2 = mysqli_prepare($koneksi,
  "SELECT pr.nama, SUM(dp.jumlah) AS terjual, SUM(dp.jumlah * dp.harga) AS pendapatan
   FROM detail_pesanan dp
   JOIN pesanan p ON p.id = dp.id_pesanan
   JOIN produk pr ON pr.id = dp.id_produk
   WHERE p.status_bayar = 'lunas' AND p.status <> 'dibatalkan'
     AND p.tanggal BETWEEN ? AND ?
   GROUP BY dp.id_produk, pr.nama
   ORDER BY terjual DESC
   LIMIT 10");
mysqli_stmt_bind_param($st2, "ss", $awal, $akhir);
mysqli_stmt_execute($st2);
$terlaris = mysqli_fetch_all(mysqli_stmt_get_result($st2), MYSQLI_ASSOC);
mysqli_stmt_close($st2);

$judul = "Laporan Penjualan";
$menu  = "laporan";
require "_atas.php";
?>

<style>
  .lap-filter { display:flex; flex-wrap:wrap; gap:10px; align-items:end; margin-bottom:18px; }
  .lap-filter label { display:flex; flex-direction:column; font-size:14px; gap:4px; }
  .lap-filter input { padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; }
  .lap-blok { margin-bottom: 26px; }
  .kotak-harian { border-left: 4px solid #7c3aed; background: linear-gradient(135deg, #ffffff 0%, #f6f2ff 100%); }
  .stat .kotak { padding: 16px 18px; }
  .stat .kotak strong { font-size: clamp(19px, 1.8vw, 23px) !important; line-height: 1.2; }
  .tabel-tfoot td { font-weight: 700; background: #faf7ff; border-top: 2px solid #dcd3f7; }
  @media print { .side, .lap-filter, .no-print { display:none !important; } .main { margin:0; padding:0; } }
</style>

<form method="get" class="lap-filter no-print">
  <label>Dari Tanggal <input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai Tanggal <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <button type="submit" class="btn">Tampilkan</button>
  <button type="button" class="btn putih" onclick="window.print()">Cetak / PDF</button>
  <a class="btn putih" href="laporan.php?dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>&export=csv">Ekspor CSV</a>
</form>

<section class="stat">
  <div class="kotak kotak-harian">
    <span>Total Omzet Hari Ini (<?= e(date('d/m/Y')) ?>)</span>
    <strong><?= rupiah($rekap_hari_ini['total_omzet']) ?></strong>
    <small class="abu" style="display:block;margin-top:6px;"><?= (int) $rekap_hari_ini['jml_transaksi'] ?> transaksi lunas hari ini</small>
  </div>
  <div class="kotak"><span>Total Transaksi (Periode)</span><strong><?= count($transaksi) ?></strong></div>
  <div class="kotak"><span>Total Omzet (Periode)</span><strong><?= rupiah($total_omzet) ?></strong></div>
  <div class="kotak"><span>Total Ongkir</span><strong><?= rupiah($total_ongkir) ?></strong></div>
  <div class="kotak"><span>Omzet Bersih Barang</span><strong><?= rupiah(max(0, $total_omzet - $total_ongkir)) ?></strong></div>
</section>

<section class="lap-blok">
  <h2>Total Laporan Harian (<?= e($dari) ?> s/d <?= e($sampai) ?>)</h2>
  <div class="tabel-wrap">
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Transaksi Lunas</th>
          <th>Omzet Bersih Barang</th>
          <th>Total Ongkir</th>
          <th>Total Pendapatan Harian</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($laporan_harian):
          $sum_trx = 0; $sum_bersih = 0; $sum_ongkir_h = 0; $sum_omzet_h = 0;
          foreach ($laporan_harian as $lh):
            $omzet_h  = (int) $lh['total_omzet'];
            $ongkir_h = (int) $lh['total_ongkir'];
            $bersih_h = max(0, $omzet_h - $ongkir_h);
            $sum_trx      += (int) $lh['jml_transaksi'];
            $sum_bersih   += $bersih_h;
            $sum_ongkir_h += $ongkir_h;
            $sum_omzet_h  += $omzet_h;
        ?>
          <tr>
            <td><strong><?= e(date('d M Y', strtotime($lh['tgl']))) ?></strong></td>
            <td><?= (int) $lh['jml_transaksi'] ?> transaksi</td>
            <td><?= rupiah($bersih_h) ?></td>
            <td><?= rupiah($ongkir_h) ?></td>
            <td><strong><?= rupiah($omzet_h) ?></strong></td>
          </tr>
        <?php endforeach; ?>
          <tr class="tabel-tfoot">
            <td>TOTAL PERIODE</td>
            <td><?= $sum_trx ?> transaksi</td>
            <td><?= rupiah($sum_bersih) ?></td>
            <td><?= rupiah($sum_ongkir_h) ?></td>
            <td><?= rupiah($sum_omzet_h) ?></td>
          </tr>
        <?php else: ?>
          <tr><td colspan="5" class="kosong">Belum ada transaksi lunas pada rentang tanggal ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="dua-kolom">
  <section>
    <h2>Produk Terlaris (<?= e($dari) ?> s/d <?= e($sampai) ?>)</h2>
    <div class="tabel-wrap">
      <table>
        <thead><tr><th>Produk</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
        <tbody>
          <?php if ($terlaris): foreach ($terlaris as $r): ?>
            <tr>
              <td><?= e($r['nama']) ?></td>
              <td><?= (int) $r['terjual'] ?> pcs</td>
              <td><?= rupiah($r['pendapatan']) ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="3" class="kosong">Belum ada data penjualan.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section>
    <h2>Rincian Transaksi Lunas</h2>
    <div class="tabel-wrap">
      <table>
        <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Total</th></tr></thead>
        <tbody>
          <?php if ($transaksi): foreach ($transaksi as $t): ?>
            <tr>
              <td><a href="pesanan_detail.php?id=<?= (int) $t['id'] ?>">#<?= (int) $t['id'] ?></a></td>
              <td><?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?></td>
              <td><?= e($t['pelanggan']) ?></td>
              <td><?= rupiah($t['total']) ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="4" class="kosong">Tidak ada transaksi lunas pada periode ini.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require "_bawah.php"; ?>
