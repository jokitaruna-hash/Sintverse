<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/cs_fungsi.php";

$masuk    = isset($_SESSION['user']);
$uid      = $masuk ? (int) $_SESSION['user']['id'] : 0;
$error    = "";
$db_error = "";
$tiket    = [];
$pesanan_saya = [];
$kontak   = cs_kontak();

// Isian awal form (dari tombol "Hubungi customer service" di halaman pesanan)
$isi_pesanan = (int) ($_GET['pesanan'] ?? $_POST['id_pesanan'] ?? 0);
$isi_subjek  = trim($_POST['subjek'] ?? ($isi_pesanan > 0 ? "Pertanyaan tentang pesanan #" . $isi_pesanan : ""));
$isi_pesan   = trim($_POST['isi'] ?? "");

if ($masuk) {
  try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/config/koneksi.php";

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      cek_token_toko();
      list($id_baru, $err) = cs_buat_tiket($koneksi, $uid, (int) ($_POST['id_pesanan'] ?? 0), $_POST['subjek'] ?? "", $_POST['isi'] ?? "");
      if ($id_baru) { header("Location: cs_chat.php?id=" . $id_baru); exit; }
      $error = $err;
    }

    $st = mysqli_prepare($koneksi, "SELECT id, subjek, status, dibaca_user, diperbarui_pada FROM cs_tiket WHERE id_user = ? ORDER BY diperbarui_pada DESC, id DESC");
    mysqli_stmt_bind_param($st, "i", $uid);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) { $tiket[] = $r; }

    $st = mysqli_prepare($koneksi, "SELECT id, total FROM pesanan WHERE id_user = ? ORDER BY id DESC LIMIT 20");
    mysqli_stmt_bind_param($st, "i", $uid);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) { $pesanan_saya[] = $r; }
  } catch (Throwable $e) {
    $db_error = "Customer service belum siap. Jalankan database/tambah_pembayaran_cs.sql di phpMyAdmin dulu.";
  }
}

$faq = [
  ["Bagaimana cara membayar?", "Setelah checkout, buka halaman pesananmu. Transfer sesuai nominal ke rekening yang tampil, lalu unggah foto bukti transfer. Admin akan memverifikasinya, lalu pesananmu diproses."],
  ["Berapa lama batas waktu pembayaran?", "Kamu punya " . psn_batas_menit() . " menit sejak pesanan dibuat. Lewat dari itu, pesanan dibatalkan otomatis dan stok dikembalikan."],
  ["Berapa ongkos kirim?", "Ongkos kirim " . psn_rp(PSN_ONGKIR) . ". Belanja " . psn_rp(PSN_BATAS_GRATIS) . " atau lebih gratis ongkir."],
  ["Bukti pembayaranku ditolak, bagaimana?", "Buka halaman pesanan, baca catatan dari admin, lalu kirim ulang bukti transfer yang benar selama pesanan belum kedaluwarsa."],
  ["Bagaimana cara melihat status dan nomor resi?", "Buka menu Pesanan di pojok kanan atas. Nomor resi muncul setelah pesananmu berstatus Dikirim."],
  ["Bagaimana memilih ukuran?", "Pilih ukuran di halaman produk. Kalau ragu, tanyakan ke kami lewat form di bawah dengan menyebut nama produknya."],
];

$judul_halaman = "Bantuan - Sintverse";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/detail.css", "assets/css/layanan.css"];
include "includes/header.php";
?>

  <main class="container">
    <nav class="breadcrumb" aria-label="Jejak halaman"><a href="index.php">Beranda</a> / Bantuan</nav>
    <h1>BANTUAN &amp; CUSTOMER SERVICE</h1>
    <p class="ly-sapaan">Jam layanan: <?= e($kontak['jam_layanan'] ?? 'Setiap hari') ?></p>

    <div class="ly-grid">
      <section class="ly-kartu" aria-labelledby="judul-faq">
        <h2 id="judul-faq">PERTANYAAN UMUM</h2>
        <?php foreach ($faq as $f): ?>
          <details class="ly-faq">
            <summary><?= e($f[0]) ?></summary>
            <p><?= e($f[1]) ?></p>
          </details>
        <?php endforeach; ?>

        <?php $wa = cs_link_whatsapp("Halo Sintverse, saya mau bertanya."); ?>
        <?php if ($wa || !empty($kontak['email'])): ?>
          <h2 class="ly-sub">HUBUNGI LANGSUNG</h2>
          <?php if ($wa): ?><p><a href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">Chat WhatsApp</a></p><?php endif; ?>
          <?php if (!empty($kontak['email'])): ?><p><a href="mailto:<?= e($kontak['email']) ?>"><?= e($kontak['email']) ?></a></p><?php endif; ?>
        <?php endif; ?>
      </section>

      <section class="ly-kartu" aria-labelledby="judul-chat">
        <h2 id="judul-chat">TANYA CUSTOMER SERVICE</h2>

        <?php if (!$masuk): ?>
          <p>Masuk dulu untuk mengirim pertanyaan dan melihat balasannya di sini.</p>
          <p><a href="login.php" class="ly-tombol">MASUK</a></p>

        <?php elseif ($db_error): ?>
          <p class="notif notif-error" role="alert"><?= e($db_error) ?></p>

        <?php else: ?>
          <?php if ($error): ?><p class="notif notif-error" role="alert"><?= e($error) ?></p><?php endif; ?>

          <form method="post" class="ly-form">
            <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
            <label for="subjek">Subjek</label>
            <input type="text" id="subjek" name="subjek" maxlength="<?= CS_MAKS_SUBJEK ?>" value="<?= e($isi_subjek) ?>" required>

            <label for="id_pesanan">Terkait pesanan (opsional)</label>
            <select id="id_pesanan" name="id_pesanan">
              <option value="0">- Tidak terkait pesanan -</option>
              <?php foreach ($pesanan_saya as $ps): ?>
                <option value="<?= (int) $ps['id'] ?>" <?= $isi_pesanan === (int) $ps['id'] ? 'selected' : '' ?>>Pesanan #<?= (int) $ps['id'] ?> (<?= rupiah($ps['total']) ?>)</option>
              <?php endforeach; ?>
            </select>

            <label for="isi">Pesan</label>
            <textarea id="isi" name="isi" rows="5" maxlength="<?= CS_MAKS_PESAN ?>" required><?= e($isi_pesan) ?></textarea>
            <button type="submit" class="ly-tombol">KIRIM PERTANYAAN</button>
          </form>

          <h2 class="ly-sub">PERCAKAPANMU</h2>
          <?php if (!$tiket): ?>
            <p class="ly-kecil">Belum ada percakapan.</p>
          <?php else: ?>
            <ul class="ly-tiket">
              <?php foreach ($tiket as $t): ?>
                <li>
                  <a href="cs_chat.php?id=<?= (int) $t['id'] ?>">
                    <span class="ly-tiket-judul"><?= e($t['subjek']) ?><?= (int) $t['dibaca_user'] === 0 ? ' <span class="ly-baru">BARU</span>' : '' ?></span>
                    <span class="ly-kecil"><?= e(cs_label_status($t['status'])) ?> &middot; <?= e(date("d/m/Y H:i", strtotime($t['diperbarui_pada']))) ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php include "includes/footer.php"; ?>
