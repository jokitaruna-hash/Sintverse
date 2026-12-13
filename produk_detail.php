<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/ulasan_fungsi.php";

$id = (int) ($_GET['id'] ?? 0);
$p  = cari_produk($semua_produk, $id);

if (!$p) {
  http_response_code(404);
  $judul_halaman = "Produk tidak ditemukan - Sintverse";
  $css_tambahan  = ["assets/css/detail.css"];
  include "includes/header.php";
  ?>
  <main class="container">
    <h1>PRODUK TIDAK DITEMUKAN</h1>
    <p>Produk yang kamu cari tidak ada atau sudah dihapus.</p>
    <p style="margin-top:20px"><a href="index.php" style="text-decoration:underline">Kembali ke beranda</a></p>

  </main>
  <?php
  include "includes/footer.php";
  exit;
}

$judul_halaman = $p['nama'] . " - Sintverse";
$menu_aktif    = $p['untuk'];
$css_tambahan  = ["assets/css/detail.css"];
$js_tambahan   = ["assets/js/detail.js"];

$foto    = semua_foto($p);
$video   = video_tiktok_url($p['video_tiktok'] ?? "");
$afiliasi = !empty($p['link_tiktok']);
$stok    = (int) ($p['stok'] ?? 20);
$ukuran  = ukuran_produk($p);
$d       = diskon($p['harga'], $p['asli']);
$tryon_file     = trim((string) ($p['foto_tryon'] ?? ''));
$tryon_path     = '';
$tryon_fallback = false;
if ($tryon_file !== '') {
  $tryon_path = (strpos($tryon_file, 'uploads/') === 0 || strpos($tryon_file, 'assets/') === 0)
    ? $tryon_file
    : 'uploads/tryon/' . $tryon_file;
} elseif (!empty($foto[0])) {
  $tryon_path     = 'assets/img/' . $foto[0];
  $tryon_fallback = true;
}
$pesan   = $_GET['pesan'] ?? "";
$halaman_menu = ["pria" => "pria.php", "wanita" => "wanita.php", "anak" => "anak.php"];
$label_menu   = ["pria" => "Pria", "wanita" => "Wanita", "anak" => "Anak", "unisex" => "Unisex"];

$uls_pesan   = "";
$uls_error   = "";
$data_ulasan = ['rata' => 0, 'jumlah' => 0, 'daftar' => []];
$boleh_ulas  = false;
try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kirim_ulasan' && isset($_SESSION['user'])) {
    cek_token_toko();
    list($ok_u, $msg_u) = uls_simpan($koneksi, (int) $_SESSION['user']['id'], (int) $p['id'], $_POST['rating'] ?? 0, $_POST['komentar'] ?? '');
    if ($ok_u) { $uls_pesan = $msg_u; } else { $uls_error = $msg_u; }
  }
  $data_ulasan = uls_ambil_produk($koneksi, (int) $p['id']);
  $boleh_ulas  = isset($_SESSION['user']) ? uls_id_pesanan_boleh($koneksi, (int) $_SESSION['user']['id'], (int) $p['id']) > 0 : false;
} catch (Throwable $e) {
  // Tabel ulasan belum dibuat atau DB tidak aktif
}

include "includes/header.php";
?>

  <main class="container detail sv-detail-page">

    <?php if ($pesan === "ditambah"): ?>
      <p class="notif" role="status">Produk sudah masuk keranjang. <a href="keranjang.php">Lihat keranjang</a></p>
    <?php elseif ($pesan === "ukuran"): ?>
      <p class="notif notif-error" role="alert">Pilih ukuran dulu ya.</p>
    <?php elseif ($pesan === "tiktok"): ?>
      <p class="notif" role="status">Produk ini dibeli lewat TikTok Shop. Tekan tombol <strong>Beli di TikTok Shop</strong> di bawah.</p>
    <?php elseif ($pesan === "stok"): ?>
      <p class="notif notif-error" role="alert">Stok tidak cukup untuk jumlah yang kamu minta.</p>
    <?php endif; ?>

    <div class="detail-grid sv-detail-card">

      <!-- Foto produk -->
      <div class="galeri sv-galeri">
        <div class="detail-foto sv-foto-frame">
          <span class="ph-t"><?= e($p['kategori']) ?></span>
          <img id="foto-utama" src="assets/img/<?= e($foto[0]) ?>" alt="<?= e($p['nama']) ?>" onerror="this.style.display='none'">
          <?php if ($d > 0): ?><span class="detail-badge">-<?= $d ?>%</span><?php endif; ?>
        </div>

        <?php if (count($foto) > 1): ?>
          <div class="galeri-thumb sv-thumbs" role="group" aria-label="Pilih foto produk">
            <?php foreach ($foto as $i => $f): ?>
              <button type="button" class="thumb sv-thumb" data-src="assets/img/<?= e($f) ?>" aria-label="Foto <?= $i + 1 ?> dari <?= count($foto) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                <img src="assets/img/<?= e($f) ?>" alt="" onerror="this.style.display='none'">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($p['foto_ai'])): ?>
          <p class="label-ai">Foto model dibuat dengan AI. Warna dan tampilan baju asli bisa sedikit berbeda.</p>
        <?php endif; ?>
      </div>

      <!-- Info + pembelian -->
      <div class="detail-info sv-detail-info">
        <nav class="breadcrumb sv-detail-bc" aria-label="Jejak halaman">
          <a href="index.php">HOME</a> /
          <?php if (isset($halaman_menu[$p['untuk']])): ?>
            <a href="<?= $halaman_menu[$p['untuk']] ?>"><?= strtoupper($label_menu[$p['untuk']]) ?></a> /
          <?php else: ?>
            <span>APPAREL</span> /
          <?php endif; ?>
          <span><?= strtoupper(e($p['nama'])) ?></span>
        </nav>

        <div class="detail-judul sv-detail-head">
          <h1><?= e($p['nama']) ?></h1>
          <?php $fav = in_array((int) $p['id'], daftar_favorit(), true); ?>
          <button type="button" class="wish d-wish" data-id="<?= (int) $p['id'] ?>" aria-label="<?= $fav ? 'Hapus dari favorit' : 'Tambah ke favorit' ?>" aria-pressed="<?= $fav ? 'true' : 'false' ?>">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20.5S3.5 15 3.5 8.9A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8.5 1.9C20.5 15 12 20.5 12 20.5z"/></svg>
          </button>
        </div>

        <p class="detail-harga sv-detail-price">
          <strong><?= rupiah($p['harga']) ?></strong>
          <?php if ($p['asli'] > $p['harga']): ?>
            <s><?= rupiah($p['asli']) ?></s>
          <?php endif; ?>
        </p>

        <div class="sv-stok-pills">
          <?php if ($stok > 10): ?>
            <span class="sv-pill-status">STOK TERSEDIA &bull; 12.12 EXCLUSIVE</span>
          <?php elseif ($stok > 0): ?>
            <span class="sv-pill-status sv-pill-warn">STOK TINGGAL <?= $stok ?> &bull; 12.12 EXCLUSIVE</span>
          <?php else: ?>
            <span class="sv-pill-status sv-pill-habis">STOK HABIS</span>
          <?php endif; ?>
          <span class="sv-pill-meta"><?= e($p['kategori']) ?> &bull; <?= (int) $p['warna'] ?> warna</span>
        </div>

        <hr class="sv-divider">

        <?php if ($afiliasi): ?>
          <div class="detail-form">
            <a href="<?= e($p['link_tiktok']) ?>" class="btn-tiktok" target="_blank" rel="noopener noreferrer sponsored">BELI DI TIKTOK SHOP</a>
            <p class="aff-info">Pembelian dilakukan di TikTok Shop. Ini link afiliasi: Sintverse dapat menerima komisi tanpa biaya tambahan untukmu.</p>
          </div>
        <?php else: ?>
        <form method="post" action="keranjang_tambah.php" class="detail-form sv-buy-form">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">

          <p class="sv-sec-label" id="label-ukuran">PILIH UKURAN</p>
          <div class="ukuran sv-size-grid" role="radiogroup" aria-labelledby="label-ukuran">
            <?php foreach ($ukuran as $i => $u): ?>
              <label>
                <input type="radio" name="ukuran" value="<?= e($u) ?>" required <?= $i === 0 && $stok > 0 ? 'checked' : '' ?> <?= $stok <= 0 ? "disabled" : "" ?>>
                <span><?= e($u) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="sv-sizeguide-wrap">
            <button type="button" id="btn-toggle-sizeguide" class="sv-sizeguide-btn" aria-expanded="false">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.3 8.7 8.7 21.3c-1 1-2.5 1-3.4 0l-2.6-2.6c-1-1-1-2.5 0-3.4L15.3 2.7c1-1 2.5-1 3.4 0l2.6 2.6c1 1 1 2.5 0 3.4Z"></path><path d="m7.5 10.5 2 2"></path><path d="m10.5 7.5 2 2"></path><path d="m13.5 4.5 2 2"></path><path d="m4.5 13.5 2 2"></path></svg>
              PANDUAN UKURAN (SIZE GUIDE)
            </button>
            <div id="sv-sizeguide-pop" class="sv-sizeguide-pop" hidden>
              <table>
                <thead>
                  <tr><th>Ukuran</th><th>Chest (cm)</th><th>Length (cm)</th><th>Sleeve (cm)</th></tr>
                </thead>
                <tbody>
                  <tr><td>S</td><td>50</td><td>66</td><td>60</td></tr>
                  <tr><td>M</td><td>53</td><td>69</td><td>62</td></tr>
                  <tr><td>L</td><td>56</td><td>73</td><td>65</td></tr>
                  <tr><td>XL</td><td>60</td><td>75</td><td>67</td></tr>
                  <tr><td>XXL</td><td>64</td><td>77</td><td>69</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <p class="sv-sec-label">KUANTITAS</p>
          <div class="sv-qty-actions">
            <div class="sv-qty-box">
              <button type="button" id="sv-qty-minus" aria-label="Kurangi jumlah">&minus;</button>
              <input type="number" id="sv-qty-input" name="jumlah" value="1" min="1" max="<?= max(1, $stok) ?>" readonly aria-label="Jumlah produk">
              <button type="button" id="sv-qty-plus" aria-label="Tambah jumlah">+</button>
            </div>
            <div class="sv-cta-stack">
              <button type="submit" name="aksi" value="beli" class="sv-btn-primary" <?= $stok <= 0 ? "disabled" : "" ?>>BELI SEKARANG</button>
              <button type="submit" name="aksi" value="keranjang" class="sv-btn-outline" <?= $stok <= 0 ? "disabled" : "" ?>>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
                  <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                TAMBAH KE KERANJANG
              </button>
            </div>
          </div>
        </form>
        <?php endif; ?>

        <!-- Fitur Virtual Try-On dinonaktifkan sementara untuk presentasi -->

        <script>
        (function () {
          var btnSg = document.getElementById('btn-toggle-sizeguide');
          var popSg = document.getElementById('sv-sizeguide-pop');
          if (btnSg && popSg) {
            btnSg.addEventListener('click', function () {
              var open = !popSg.hidden;
              popSg.hidden = open;
              btnSg.setAttribute('aria-expanded', open ? 'false' : 'true');
            });
          }
          var qIn = document.getElementById('sv-qty-input');
          var qMin = document.getElementById('sv-qty-minus');
          var qMax = document.getElementById('sv-qty-plus');
          if (qIn && qMin && qMax) {
            var maxVal = parseInt(qIn.getAttribute('max') || '20', 10);
            qMin.addEventListener('click', function () {
              var v = parseInt(qIn.value || '1', 10);
              if (v > 1) qIn.value = v - 1;
            });
            qMax.addEventListener('click', function () {
              var v = parseInt(qIn.value || '1', 10);
              if (v < maxVal) qIn.value = v + 1;
            });
          }
        })();
        </script>

        <div class="share-produk" style="margin-top:16px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
          <button type="button" id="btn-share-salin" class="btn-garis-d" style="margin-top:0; padding:9px 14px; font-size:13px;" data-nama="<?= e($p['nama']) ?>">&#128279; Salin Link Produk</button>
          <a id="btn-share-wa" href="#" target="_blank" rel="noopener noreferrer" class="btn-garis-d" style="margin-top:0; padding:9px 14px; font-size:13px; text-decoration:none;">&#128172; Bagikan ke WhatsApp</a>
        </div>
        <script>
        (function () {
          var url = window.location.href;
          var btnSalin = document.getElementById('btn-share-salin');
          var btnWa = document.getElementById('btn-share-wa');
          var nama = btnSalin ? (btnSalin.getAttribute('data-nama') || 'Produk Sintverse') : 'Produk Sintverse';
          if (btnWa) {
            btnWa.href = 'https://wa.me/?text=' + encodeURIComponent('Cek produk keren ini di Sintverse: ' + nama + ' - ' + url);
          }
          if (btnSalin) {
            btnSalin.addEventListener('click', function () {
              var awal = btnSalin.textContent;
              function ok() {
                btnSalin.textContent = '✓ Link Tersalin!';
                setTimeout(function () { btnSalin.textContent = awal; }, 1800);
              }
              if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(ok);
              } else {
                var a = document.createElement('textarea');
                a.value = url; a.style.position = 'fixed'; a.style.opacity = '0';
                document.body.appendChild(a); a.select();
                try { document.execCommand('copy'); ok(); } catch (e) {}
                document.body.removeChild(a);
              }
            });
          }
        })();
        </script>

        <?php
          $is_produk_anak = strtolower((string) ($p['untuk'] ?? '')) === 'anak'
            || stripos((string) ($p['kategori'] ?? ''), 'anak') !== false
            || stripos((string) ($p['nama'] ?? ''), 'kids') !== false;
          $akun_sesuai = $is_produk_anak ? [] : akun_tiktok_untuk($p['untuk'] ?? "");
        ?>
        <?php if ($akun_sesuai): ?>
          <p class="aff-info lihat-tiktok">Lihat model dan review di TikTok:
            <?php foreach ($akun_sesuai as $a): ?>
              <a href="<?= e($a['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($a['nama']) ?></a>
            <?php endforeach; ?>
          </p>
        <?php endif; ?>

        <?php if ($video !== ""): ?>
          <section class="video-tiktok" aria-label="Video TikTok produk">
            <p class="detail-label">VIDEO</p>
            <div id="video-kotak" data-url="<?= e($video) ?>">
              <button type="button" id="video-muat" class="btn-garis-d">Tampilkan video TikTok</button>
              <p class="aff-info">Video baru dimuat dari TikTok setelah tombol ditekan. <a href="<?= e($video) ?>" target="_blank" rel="noopener noreferrer">Buka di TikTok</a></p>
            </div>
          </section>
        <?php endif; ?>

        <details class="lipat" open>
          <summary>DESKRIPSI</summary>
          <div class="lipat-isi">
            <p><?= $p['deskripsi'] !== "" ? nl2br(e($p['deskripsi'])) : "Belum ada deskripsi untuk produk ini." ?></p>
          </div>
        </details>

        <details class="lipat">
          <summary>DETAIL PRODUK</summary>
          <div class="lipat-isi">
            <dl>
              <dt>KATEGORI</dt><dd><?= e($p['kategori']) ?></dd>
              <dt>UNTUK</dt><dd><?= e(ucfirst($p['untuk'])) ?></dd>
              <dt>PILIHAN WARNA</dt><dd><?= (int) $p['warna'] ?></dd>
              <dt>STOK</dt><dd class="<?= $stok <= 0 ? 'stok-merah' : '' ?>"><?= $stok <= 0 ? '0 pcs (Stok Habis)' : $stok . ' pcs' ?></dd>
            </dl>
          </div>
        </details>

        <details class="lipat">
          <summary>PENGIRIMAN</summary>
          <div class="lipat-isi">
            <p>Gratis ongkos kirim untuk belanja minimal Rp500.000.</p>
          </div>
        </details>
      </div>

    </div>

    <section class="blok" id="ulasan" style="margin-top:36px; border-top:1px solid #e5e7eb; padding-top:24px;">
      <h2>ULASAN PEMBELI (<?= (int) $data_ulasan['jumlah'] ?>) &middot; &#9733; <?= e($data_ulasan['rata']) ?>/5</h2>
      <?php if ($uls_pesan): ?><p class="notif" role="status"><?= e($uls_pesan) ?></p><?php endif; ?>
      <?php if ($uls_error): ?><p class="notif notif-error" role="alert"><?= e($uls_error) ?></p><?php endif; ?>

      <?php if ($boleh_ulas): ?>
        <form method="post" style="background:#f9f8ff; padding:16px; border-radius:12px; margin:16px 0; display:flex; flex-direction:column; gap:10px; max-width:560px;">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="kirim_ulasan">
          <label>Beri Rating:
            <select name="rating" required style="padding:8px; border-radius:8px; border:1px solid #d1d5db; margin-left:6px;">
              <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 - Sangat Bagus)</option>
              <option value="4">&#9733;&#9733;&#9733;&#9733;&#9734; (4 - Bagus)</option>
              <option value="3">&#9733;&#9733;&#9733;&#9734;&#9734; (3 - Cukup)</option>
              <option value="2">&#9733;&#9733;&#9734;&#9734;&#9734; (2 - Kurang)</option>
              <option value="1">&#9733;&#9734;&#9734;&#9734;&#9734; (1 - Buruk)</option>
            </select>
          </label>
          <textarea name="komentar" rows="3" required minlength="5" maxlength="600" placeholder="Tulis pengalamanmu tentang bahan, ukuran, dan pengiriman..." style="padding:10px; border-radius:8px; border:1px solid #d1d5db; font:inherit;"></textarea>
          <button type="submit" class="btn-beli" style="width:max-content; padding:10px 20px;">KIRIM ULASAN</button>
        </form>
      <?php endif; ?>

      <?php if (!$data_ulasan['daftar']): ?>
        <p style="color:#6b7280; margin-top:10px;">Belum ada ulasan untuk produk ini.</p>
      <?php else: ?>
        <div style="display:grid; gap:12px; margin-top:14px;">
          <?php foreach ($data_ulasan['daftar'] as $u): ?>
            <article style="background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:14px;">
              <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                <strong><?= e($u['nama_user']) ?></strong>
                <span style="color:#f59e0b; font-weight:700;"><?= str_repeat('&#9733;', (int) $u['rating']) . str_repeat('&#9734;', 5 - (int) $u['rating']) ?></span>
              </div>
              <p><?= nl2br(e($u['komentar'])) ?></p>
              <small style="color:#9ca3af;"><?= e(date('d/m/Y H:i', strtotime($u['dibuat_pada']))) ?></small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php
      // Produk terkait: maks 4 produk lain dengan target 'untuk' atau kategori yang sama
      $terkait = array_values(array_filter($semua_produk, function ($item) use ($p) {
        return (int) ($item['id'] ?? 0) !== (int) ($p['id'] ?? 0)
            && ($item['untuk'] === $p['untuk'] || $item['kategori'] === $p['kategori']);
      }));
      if (count($terkait) < 4) {
        foreach ($semua_produk as $item) {
          if ((int) ($item['id'] ?? 0) === (int) ($p['id'] ?? 0)) continue;
          $sudah_ada = false;
          foreach ($terkait as $t) { if ((int) $t['id'] === (int) $item['id']) { $sudah_ada = true; break; } }
          if (!$sudah_ada) { $terkait[] = $item; }
          if (count($terkait) >= 4) break;
        }
      }
      $terkait = array_slice($terkait, 0, 4);
    ?>
    <?php if ($terkait): ?>
    <section class="blok" style="margin-top:42px; border-top:1px solid var(--garis); padding-top:28px;" aria-labelledby="judul-terkait">
      <h2 id="judul-terkait" style="font-family:var(--f-judul); font-size:24px; letter-spacing:1px; margin-bottom:18px;">MUNGKIN KAMU SUKA</h2>
      <div class="grid">
        <?php foreach ($terkait as $pt): ?>
          <?php kartu_produk($pt); ?>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- Modal Panduan Ukuran (Size Chart) -->
    <div id="modal-sizechart" class="sc-modal-bg" role="dialog" aria-modal="true" aria-labelledby="judul-sizechart" hidden>
      <div class="sc-modal">
        <div class="sc-modal-kepala">
          <h3 id="judul-sizechart">PANDUAN UKURAN (SIZE CHART)</h3>
          <button type="button" id="btn-tutup-sizechart" class="sc-tutup" aria-label="Tutup">&times;</button>
        </div>
        <p style="font-size:13.5px; color:var(--teks-abu); margin-bottom:14px;">Satuan dalam sentimeter (cm). Toleransi jahitan &plusmn;1&ndash;2 cm.</p>
        <?php if (($p['untuk'] ?? '') === 'anak'): ?>
          <table class="sc-tabel">
            <thead><tr><th>Ukuran</th><th>Lebar Dada</th><th>Panjang Baju</th><th>Estimasi Usia</th></tr></thead>
            <tbody>
              <tr><td><strong>2-3 th</strong></td><td>32 cm</td><td>42 cm</td><td>2 &ndash; 3 Tahun</td></tr>
              <tr><td><strong>4-5 th</strong></td><td>35 cm</td><td>46 cm</td><td>4 &ndash; 5 Tahun</td></tr>
              <tr><td><strong>6-7 th</strong></td><td>38 cm</td><td>50 cm</td><td>6 &ndash; 7 Tahun</td></tr>
              <tr><td><strong>8-9 th</strong></td><td>41 cm</td><td>55 cm</td><td>8 &ndash; 9 Tahun</td></tr>
            </tbody>
          </table>
        <?php else: ?>
          <table class="sc-tabel">
            <thead><tr><th>Ukuran</th><th>Lebar Dada</th><th>Panjang Baju</th><th>Rekomendasi BB</th></tr></thead>
            <tbody>
              <tr><td><strong>XS</strong></td><td>48 cm</td><td>66 cm</td><td>40 &ndash; 50 kg</td></tr>
              <tr><td><strong>S</strong></td><td>51 cm</td><td>68 cm</td><td>50 &ndash; 58 kg</td></tr>
              <tr><td><strong>M</strong></td><td>54 cm</td><td>71 cm</td><td>58 &ndash; 68 kg</td></tr>
              <tr><td><strong>L</strong></td><td>57 cm</td><td>74 cm</td><td>68 &ndash; 78 kg</td></tr>
              <tr><td><strong>XL</strong></td><td>60 cm</td><td>77 cm</td><td>78 &ndash; 90 kg</td></tr>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
    <script>
    (function () {
      var modal = document.getElementById('modal-sizechart');
      var buka  = document.getElementById('btn-buka-sizechart');
      var tutup = document.getElementById('btn-tutup-sizechart');
      if (!modal || !buka) return;
      buka.addEventListener('click', function () { modal.hidden = false; });
      if (tutup) tutup.addEventListener('click', function () { modal.hidden = true; });
      modal.addEventListener('click', function (e) { if (e.target === modal) modal.hidden = true; });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) modal.hidden = true; });
    })();
    </script>
  </main>

<?php if ($tryon_path !== ''): ?>
  <!-- Modal Virtual Try-On (MediaPipe Pose) -->
  <div id="sv-tryon-modal" class="sc-modal-bg" role="dialog" aria-modal="true" aria-labelledby="judul-tryon" hidden style="z-index:9999;">
    <div class="sc-modal" style="max-width:760px; width:95%;">
      <div class="sc-modal-kepala">
        <h3 id="judul-tryon">VIRTUAL TRY-ON &mdash; <?= e($p['nama']) ?></h3>
        <button type="button" id="btn-tutup-tryon" class="sc-tutup" aria-label="Tutup">&times;</button>
      </div>
      <?php
        $decart_cfg   = is_file(__DIR__ . '/config/decart.php') ? include __DIR__ . '/config/decart.php' : [];
        $decart_aktif = is_array($decart_cfg) && trim((string) ($decart_cfg['api_key'] ?? '')) !== '';
      ?>
      <?php if ($decart_aktif): ?>
      <div style="display:flex; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
        <button type="button" id="btn-mode-mediapipe" class="btn-beli" style="flex:1; min-width:160px; height:38px; font-size:13px; border-radius:10px; background:#7c3aed; border-color:#7c3aed;">&#128247; Live Kamera (Cepat)</button>
        <button type="button" id="btn-mode-decart" class="btn-garis-d" style="flex:1; min-width:160px; height:38px; font-size:13px; border-radius:10px; margin-top:0;">&#9889; Live Video AI (Decart)</button>
      </div>
      <?php endif; ?>
      <div style="background:#0f172a; border-radius:12px; overflow:hidden; display:flex; justify-content:center; position:relative;">
        <video id="sv-tryon-video" playsinline style="display:none;"></video>
        <canvas id="sv-tryon-canvas" style="width:100%; max-height:440px; object-fit:contain; display:block;"></canvas>
        <video id="sv-tryon-remote" autoplay playsinline hidden style="width:100%; max-height:440px; object-fit:contain; display:block;"></video>
      </div>
      <p id="sv-tryon-status" style="margin:10px 0; font-size:13px; font-weight:600; text-align:center;">Menunggu kamera...</p>
      <?php if ($tryon_fallback): ?>
        <p style="margin:0 0 8px; font-size:12px; color:var(--teks-abu, #6b7280); text-align:center;">Menggunakan foto produk utama. Untuk hasil tanpa background di mode cepat, unggah foto PNG transparan di panel admin.</p>
      <?php endif; ?>
      <div id="sv-tryon-sliders" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-top:10px; padding-top:10px; border-top:1px solid var(--garis, #e5e7eb);">
        <label style="font-size:12px;">Ukuran Baju: <strong id="tryon-scale-val">100%</strong>
          <input type="range" id="tryon-scale" min="0.5" max="1.8" step="0.05" value="1" style="width:100%;">
        </label>
        <label style="font-size:12px;">Geser Kiri/Kanan: <strong id="tryon-offset-x-val">0px</strong>
          <input type="range" id="tryon-offset-x" min="-150" max="150" step="2" value="0" style="width:100%;">
        </label>
        <label style="font-size:12px;">Geser Atas/Bawah: <strong id="tryon-offset-y-val">0px</strong>
          <input type="range" id="tryon-offset-y" min="-150" max="150" step="2" value="0" style="width:100%;">
        </label>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:14px; flex-wrap:wrap;">
        <button type="button" id="btn-mirror-tryon" class="btn-garis-d" style="margin-top:0; padding:8px 14px; font-size:13px;">Mirror: ON</button>
        <button type="button" id="btn-reset-tryon" class="btn-garis-d" style="margin-top:0; padding:8px 14px; font-size:13px;">Reset Posisi</button>
        <button type="button" id="btn-capture-tryon" class="btn-beli" style="width:auto; height:auto; padding:8px 16px; font-size:15px;">Simpan Foto</button>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js" crossorigin="anonymous"></script>
  <script src="assets/js/live_tryon.js?v=<?= @filemtime(__DIR__ . '/assets/js/live_tryon.js') ?>"></script>
  <?php endif; ?>

<?php include "includes/footer.php"; ?>