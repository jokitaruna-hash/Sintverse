<?php
require_once "auth.php";

$db_lama = false;   // true kalau database belum diperbarui (kolom/tabel baru belum ada)

function hitung($koneksi, $sql) {
    global $db_lama;
    try {
        $r = mysqli_query($koneksi, $sql);
        return $r ? (int) mysqli_fetch_row($r)[0] : 0;
    } catch (Throwable $e) {
        $db_lama = true;
        return 0;
    }
}

psn_batalkan_kedaluwarsa($koneksi);
$total_produk  = hitung($koneksi, "SELECT COUNT(*) FROM produk");
$total_user    = hitung($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'user'");
$total_pesanan = hitung($koneksi, "SELECT COUNT(*) FROM pesanan");
$pesanan_baru  = hitung($koneksi, "SELECT COUNT(*) FROM pesanan WHERE status = 'diproses'");
$perlu_verif   = hitung($koneksi, "SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_pembayaran' AND status_bayar = 'menunggu_verifikasi'");
$cs_baru       = cs_belum_dibaca_admin($koneksi);
$retur_menunggu = rtr_hitung_menunggu($koneksi);

try {
    $terbaru = mysqli_query($koneksi,
      "SELECT p.id, p.total, p.status, p.tanggal, u.nama
       FROM pesanan p JOIN users u ON p.id_user = u.id
       ORDER BY p.tanggal DESC LIMIT 5");
} catch (Throwable $e) { $terbaru = false; $db_lama = true; }

try {
    $stok_tipis = mysqli_query($koneksi,
      "SELECT id, nama, stok FROM produk WHERE stok <= 10 ORDER BY stok ASC LIMIT 5");
} catch (Throwable $e) { $stok_tipis = false; }

// Data grafik omzet 7 hari terakhir (pesanan lunas & tidak dibatalkan)
$grafik_label = [];
$grafik_nilai = [];
$peta_omzet   = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $peta_omzet[$tgl] = 0;
}
try {
    $qg = mysqli_query($koneksi,
      "SELECT DATE(tanggal) AS tgl, COALESCE(SUM(total), 0) AS omzet
       FROM pesanan
       WHERE status_bayar = 'lunas' AND status <> 'dibatalkan'
         AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
       GROUP BY DATE(tanggal)");
    while ($rg = mysqli_fetch_assoc($qg)) {
        if (isset($peta_omzet[$rg['tgl']])) {
            $peta_omzet[$rg['tgl']] = (int) $rg['omzet'];
        }
    }
} catch (Throwable $e) {}
foreach ($peta_omzet as $tgl => $val) {
    $grafik_label[] = date('d/m', strtotime($tgl));
    $grafik_nilai[] = $val;
}

$judul = "Dashboard";
$menu  = "dashboard";
require "_atas.php";
?>
    <?php if ($db_lama): ?>
      <div class="pesan error" role="alert">Database belum diperbarui untuk fitur pembayaran dan CS. Jalankan <strong>database/tambah_pembayaran_cs.sql</strong> di phpMyAdmin (tab SQL), lalu muat ulang halaman ini.</div>
    <?php endif; ?>

    <section class="stat">
      <div class="kotak"><span>Total produk</span><strong><?= $total_produk ?></strong></div>
      <div class="kotak"><span>Pelanggan</span><strong><?= $total_user ?></strong></div>
      <div class="kotak"><span>Total pesanan</span><strong><?= $total_pesanan ?></strong></div>
      <div class="kotak"><span>Perlu dikirim</span><strong><?= $pesanan_baru ?></strong></div>
      <a class="kotak kotak-link" href="pesanan.php?f=verifikasi"><span>Pembayaran perlu diverifikasi</span><strong><?= $perlu_verif ?></strong></a>
      <a class="kotak kotak-link" href="retur.php?f=menunggu"><span>Retur perlu ditinjau</span><strong><?= $retur_menunggu ?></strong></a>
      <a class="kotak kotak-link" href="cs.php"><span>Pesan CS perlu dibalas</span><strong><?= $cs_baru ?></strong></a>
    </section>

    <section class="kotak-isi" style="margin-bottom:26px;">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
        <h2 style="margin:0;">Grafik Omzet Penjualan (7 Hari Terakhir)</h2>
        <a href="laporan.php" class="btn kecil putih">Lihat Laporan Lengkap &rarr;</a>
      </div>
      <div style="position:relative; height:240px; width:100%;">
        <canvas id="grafik-omzet"></canvas>
      </div>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    (function () {
      var ctx = document.getElementById('grafik-omzet');
      if (!ctx || typeof Chart === 'undefined') return;
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: <?= json_encode($grafik_label) ?>,
          datasets: [{
            label: 'Omzet Lunas (Rp)',
            data: <?= json_encode($grafik_nilai) ?>,
            backgroundColor: 'rgba(124, 58, 237, 0.78)',
            borderColor: '#7c3aed',
            borderWidth: 1,
            borderRadius: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                callback: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); }
              }
            }
          }
        }
      });
    })();
    </script>

    <div class="dua-kolom">
      <section>
        <h2>Pesanan terbaru</h2>
        <div class="tabel-wrap">
          <table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($terbaru && mysqli_num_rows($terbaru) > 0): ?>
              <?php while ($r = mysqli_fetch_assoc($terbaru)): ?>
                <tr>
                  <td><a href="pesanan_detail.php?id=<?= (int) $r['id'] ?>">#<?= (int) $r['id'] ?></a></td>
                  <td><?= e($r['nama']) ?></td>
                  <td><?= rupiah($r['total']) ?></td>
                  <td><span class="status s-<?= e($r['status']) ?>"><?= e(psn_label_status($r['status'])) ?></span></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="4" class="kosong">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section>
        <h2>Stok hampir habis</h2>
        <div class="tabel-wrap">
          <table>
            <thead><tr><th>Produk</th><th>Stok</th></tr></thead>
            <tbody>
            <?php if ($stok_tipis && mysqli_num_rows($stok_tipis) > 0): ?>
              <?php while ($r = mysqli_fetch_assoc($stok_tipis)): ?>
                <tr>
                  <td><a href="produk_form.php?id=<?= $r['id'] ?>"><?= e($r['nama']) ?></a></td>
                  <td class="<?= (int) $r['stok'] <= 0 ? 'stok-habis-admin' : '' ?>"><?= (int) $r['stok'] <= 0 ? '0 (Habis)' : (int) $r['stok'] ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="2" class="kosong">Semua stok aman.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
<?php require "_bawah.php"; ?>