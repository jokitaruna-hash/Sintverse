<?php
require_once "data_produk.php";

$judul_halaman = "Sintverse store";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/home.css"];
$js_tambahan   = ["assets/js/home.js"];

// Flash sale: 8 produk dengan diskon terbesar
$flash = $semua_produk;
usort($flash, function ($a, $b) {
  return diskon($b['harga'], $b['asli']) <=> diskon($a['harga'], $a['asli']);
});
$flash       = array_slice($flash, 0, 8);
$diskon_maks = $flash ? diskon($flash[0]['harga'], $flash[0]['asli']) : 0;

// Baru masuk: 6 produk terbaru (data dari database sudah urut terbaru)
$terbaru = array_slice($semua_produk, 0, 6);

// Katalog di bawah: disaring sesuai tombol (?menu=pria / wanita / anak) + panel filter
$menu = $_GET['menu'] ?? "semua";
$produk_katalog = saring_produk($semua_produk, $menu === "semua" ? "" : $menu);
$kategori_tersedia = array_values(array_unique(array_column($produk_katalog, 'kategori')));
sort($kategori_tersedia);
$produk       = terapkan_filter($produk_katalog, $_GET);
$jumlah_aktif = jumlah_filter_aktif($_GET);

// Halaman tujuan sesuai jenis produk
function link_menu($untuk) {
  if ($untuk === "wanita") { return "wanita.php"; }
  if ($untuk === "anak")   { return "anak.php"; }
  return "pria.php";
}

require "includes/header.php";
?>

  <main class="container home">

    <!-- ===== 1. BANNER PROMO ===== -->
    <section class="hero hero-baru" aria-roledescription="carousel" aria-label="Promo Sintverse">
      <div class="hero-track" id="hero-track" aria-live="off">

        <!-- SLIDE 1: 12.12 EXCLUSIVE PROMO (Clean Minimalist Reference) -->
        <div class="slide slide-promo sv-fs-banner sv-promo-banner aktif" role="group" aria-roledescription="slide" aria-label="1 dari 3">
          <div class="sv-promo-wrap">
            <div class="sv-fs-brand" aria-hidden="true">
              <img src="assets/img/logo-sintverse.png" alt="Sintverse">
              <span><strong>SINT<b>VERSE</b></strong><small>DIGITAL UNIVERSE</small></span>
            </div>

            <span class="sv-fs-top-pill sv-pill-clean">DECEMBER 2026 EDITION &bull; FESTIVAL BELANJA</span>

            <h2 class="sv-fs-title sv-promo-title">
              <span class="sv-fs-dark">12.12 EXCLUSIVE</span>
              <span class="sv-fs-purple">PROMO</span>
            </h2>
            <p class="sv-fs-sub" style="margin-top:0;">Klaim Kode Promo Eksklusif &bull; Kuota Terbatas Khusus Hari Ini &bull; S&amp;K Berlaku</p>

            <div class="kode-row sv-ticket-row">
              <button type="button" class="kode tiket sv-ticket" data-kode="SINTBOS" title="Klik untuk salin kode">
                <span class="sv-tk-top">KODE PROMO</span>
                <strong class="sv-tk-code">SINTBOS</strong>
                <b class="sv-tk-pill">DISKON 12% OFF</b>
                <small class="sv-tk-date">12 DESEMBER 2026</small>
                <span class="sv-tk-btn">SALIN KODE &#128203;</span>
              </button>
              <button type="button" class="kode tiket sv-ticket" data-kode="DUABELAS12" title="Klik untuk salin kode">
                <span class="sv-tk-top">KODE PROMO</span>
                <strong class="sv-tk-code">DUABELAS12</strong>
                <b class="sv-tk-pill">DISKON 12% OFF</b>
                <small class="sv-tk-date">12 DESEMBER 2026</small>
                <span class="sv-tk-btn">SALIN KODE &#128203;</span>
              </button>
              <button type="button" class="kode tiket sv-ticket" data-kode="BELIBANYAK" title="Klik untuk salin kode">
                <span class="sv-tk-top">KODE PROMO</span>
                <strong class="sv-tk-code">BELIBANYAK</strong>
                <b class="sv-tk-pill">MAKS. DISKON RP120.000</b>
                <small class="sv-tk-date">12 DESEMBER 2026</small>
                <span class="sv-tk-btn">SALIN KODE &#128203;</span>
              </button>
              <button type="button" class="kode tiket sv-ticket" data-kode="SINTVERSE" title="Klik untuk salin kode">
                <span class="sv-tk-top">KODE PROMO</span>
                <strong class="sv-tk-code">SINTVERSE</strong>
                <b class="sv-tk-pill">DISKON 12% OFF</b>
                <small class="sv-tk-date">12 DESEMBER 2026</small>
                <span class="sv-tk-btn">SALIN KODE &#128203;</span>
              </button>
            </div>

            <a href="#katalog" class="sv-promo-cta">
              <strong>KLAIM &amp; BELANJA SEKARANG &rarr;</strong>
              <small>*Diskon otomatis terpotong saat checkout</small>
            </a>
          </div>
        </div>

        <!-- SLIDE 2: FREE SHIPPING (Clean Minimalist Reference) -->
        <div class="slide slide-ongkir sv-fs-banner sv-ongkir-banner" role="group" aria-roledescription="slide" aria-label="2 dari 3">
          <div class="sv-fs-wrap">
            <!-- SISI KIRI -->
            <div class="sv-fs-side sv-fs-left" aria-hidden="true">
              <img src="assets/img/promo-ongkir-kiri.png" alt="" class="sv-fs-img">
              <span class="sv-ship-stamp">
                <small>GRATIS<br>ONGKIR</small>
                <strong>100%</strong>
              </span>
            </div>

            <!-- TENGAH -->
            <div class="sv-fs-center">
              <div class="sv-fs-brand" aria-hidden="true">
                <img src="assets/img/logo-sintverse.png" alt="Sintverse">
                <span><strong>SINT<b>VERSE</b></strong><small>DIGITAL UNIVERSE</small></span>
              </div>

              <span class="sv-fs-top-pill sv-pill-clean">&#9889; PROMO ONGKIR &bull; HARI INI SAJA</span>

              <h2 class="sv-fs-title">
                <span class="sv-fs-dark">FREE</span>
                <span class="sv-fs-purple">SHIPPING</span>
              </h2>
              <p class="sv-ship-subhead">GRATIS ONGKIR SE-INDONESIA &#128666;</p>
              <p class="sv-fs-sub" style="margin-top:0;">Belanja minimal Rp500.000 dan nikmati gratis ongkos kirim ke alamat tujuanmu.</p>

              <div class="sv-fs-perks">
                <span><i>&#10003;</i> Tanpa Kode Voucher</span>
                <span>&bull;</span>
                <span><i>&#10003;</i> Seluruh Indonesia</span>
                <span>&bull;</span>
                <span><i>&#10003;</i> Otomatis Terpasang</span>
              </div>

              <a href="#katalog" class="sv-fs-cta">
                <strong>BELANJA SEKARANG &rarr;</strong>
                <small>Klaim otomatis di checkout</small>
              </a>
            </div>

            <!-- SISI KANAN -->
            <div class="sv-fs-side sv-fs-right" aria-hidden="true">
              <img src="assets/img/promo-ongkir-kanan.png" alt="" class="sv-fs-img">
            </div>
          </div>
        </div>

        <!-- SLIDE 3: FLASH SALE (Clean Minimalist Reference) -->
        <div class="slide slide-flash sv-fs-banner" role="group" aria-roledescription="slide" aria-label="3 dari 3">
          <div class="sv-fs-wrap">
            <!-- SISI KIRI -->
            <div class="sv-fs-side sv-fs-left" aria-hidden="true">
              <img src="assets/img/promo-flash-kiri.png" alt="" class="sv-fs-img">
              <div class="sv-fs-price-card sv-fs-card-left">
                <span class="sv-fs-off-badge"><small>DISKON</small><b><?= $diskon_maks > 0 ? $diskon_maks : 67 ?>%</b><small>OFF</small></span>
                <div class="sv-fs-price-txt">
                  <span class="sv-fs-mulai">Mulai</span>
                  <strong>Rp99.000</strong>
                  <s>Rp299.000</s>
                </div>
              </div>
              <span class="sv-fs-pill-white sv-fs-hot-pill">HOT DEAL &#128293;</span>
            </div>

            <!-- TENGAH -->
            <div class="sv-fs-center">
              <div class="sv-fs-brand" aria-hidden="true">
                <img src="assets/img/logo-sintverse.png" alt="Sintverse">
                <span><strong>SINT<b>VERSE</b></strong><small>DIGITAL UNIVERSE</small></span>
              </div>

              <span class="sv-fs-top-pill">&#9889; SPECIAL DROP &bull; HARI INI SAJA</span>

              <h2 class="sv-fs-title">
                <span class="sv-fs-dark">FLASH</span>
                <span class="sv-fs-purple">SALE</span>
                <span class="sv-fs-bolt" aria-hidden="true">&#9889;</span>
              </h2>

              <div class="sv-fs-timer-bar" aria-label="Batas waktu flash sale">
                <span class="sv-fs-tlabel">BERAKHIR DALAM</span>
                <div class="sv-fs-tgroup">
                  <div class="sv-fs-tbox"><b id="hero-fs-jam">02</b><small>JAM</small></div>
                  <i>:</i>
                  <div class="sv-fs-tbox"><b id="hero-fs-menit">45</b><small>MENIT</small></div>
                  <i>:</i>
                  <div class="sv-fs-tbox"><b id="hero-fs-detik">18</b><small>DETIK</small></div>
                </div>
              </div>

              <p class="sv-fs-sub">
                <strong>DISKON HINGGA <?= $diskon_maks > 0 ? $diskon_maks : 67 ?>% UNTUK PILIHAN BAJU TERBAIK!</strong><br>
                Stok sangat terbatas &bull; Penawaran berlaku hari ini saja
              </p>

              <div class="sv-fs-perks">
                <span><i>&#10003;</i> GRATIS ONGKIR</span>
                <span>&bull;</span>
                <span><i>&#10003;</i> DANA / BRI / QRIS</span>
                <span>&bull;</span>
                <span><i>&#10003;</i> JAMINAN ORIGINAL</span>
              </div>

              <a href="#flash" class="sv-fs-cta">
                <strong>BELANJA SEKARANG &rarr;</strong>
                <small>LIHAT FLASH SALE</small>
              </a>
            </div>

            <!-- SISI KANAN -->
            <div class="sv-fs-side sv-fs-right" aria-hidden="true">
              <img src="assets/img/promo-flash-kanan.png" alt="" class="sv-fs-img">
              <div class="sv-fs-price-card sv-fs-card-right">
                <span class="sv-fs-stok-tag">STOK TERBATAS</span>
                <span class="sv-fs-mulai">Mulai</span>
                <strong>Rp115.000</strong>
                <s>Rp349.000</s>
              </div>
              <span class="sv-fs-pill-white sv-fs-best-pill">BEST SELLER &#9733;</span>
            </div>
          </div>
        </div>
        <script>
        (function () {
          function syncFsTimer() {
            var j = document.getElementById('jam'), m = document.getElementById('menit'), d = document.getElementById('detik');
            var hj = document.getElementById('hero-fs-jam'), hm = document.getElementById('hero-fs-menit'), hd = document.getElementById('hero-fs-detik');
            if (j && hj && j.textContent) hj.textContent = j.textContent;
            if (m && hm && m.textContent) hm.textContent = m.textContent;
            if (d && hd && d.textContent) hd.textContent = d.textContent;
          }
          setInterval(syncFsTimer, 500);
          syncFsTimer();
        })();
        </script>

      </div>

      <button type="button" class="hero-panah kiri" id="hero-prev" aria-label="Slide sebelumnya">&#8249;</button>
      <button type="button" class="hero-panah kanan" id="hero-next" aria-label="Slide berikutnya">&#8250;</button>
    </section>

    <!-- ===== 2. FLASH SALE ===== -->
    <?php if ($flash): ?>
    <section class="blok" id="flash" aria-labelledby="judul-flash">
      <div class="blok-kepala">
        <h2 id="judul-flash">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="#d6001c" aria-hidden="true"><path d="M13 2 4 14h6l-1 8 9-12h-6z"/></svg>
          FLASH SALE
        </h2>
        <div class="hitung" role="timer" aria-label="Sisa waktu flash sale">
          <span id="jam">00</span><i aria-hidden="true">:</i><span id="menit">00</span><i aria-hidden="true">:</i><span id="detik">00</span>
        </div>
      </div>
      <p class="blok-sub">Pesan sekarang! Persediaan terbatas.</p>

      <div class="fs-scroll" tabindex="0" role="region" aria-label="Daftar flash sale, geser ke samping">
        <?php foreach ($flash as $p): ?>
          <?php
            $d     = diskon($p['harga'], $p['asli']);
            $stok  = (int) ($p['stok'] ?? 20);
            $habis = $stok <= 0;
            $isi   = $habis ? 0 : min(100, max(6, $stok * 2));
          ?>
          <article class="fs-card <?= $habis ? 'is-habis' : '' ?>">
            <div class="fs-img">
              <span class="ph-t"><?= htmlspecialchars($p['kategori']) ?></span>
              <img src="assets/img/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>" onerror="this.style.display='none'">
              <span class="fs-badge">-<?= $d ?>%</span>
              <a href="<?= link_detail($p) ?>" aria-label="Lihat <?= htmlspecialchars($p['nama']) ?>" style="position:absolute;inset:0;z-index:2"></a>
              <?php $fav_f = in_array((int) ($p['id'] ?? 0), daftar_favorit(), true); ?>
              <button type="button" class="wish" data-id="<?= (int) ($p['id'] ?? 0) ?>" aria-label="<?= $fav_f ? 'Hapus dari favorit' : 'Tambah ke favorit' ?>" aria-pressed="<?= $fav_f ? 'true' : 'false' ?>">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" aria-hidden="true"><path d="M12 20.5S3.5 15 3.5 8.9A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8.5 1.9C20.5 15 12 20.5 12 20.5z"/></svg>
              </button>
            </div>
            <div class="fs-info">
              <h3><a href="<?= link_detail($p) ?>"><?= htmlspecialchars($p['nama']) ?></a></h3>
              <p class="fs-kat"><?= htmlspecialchars($p['kategori']) ?></p>
              <p class="fs-harga"><strong><?= rupiah($p['harga']) ?></strong> <s><?= rupiah($p['asli']) ?></s></p>
              <div class="bar" role="img" aria-label="Sisa stok <?= $stok ?>"><span style="width:<?= $isi ?>%"></span></div>
              <p class="fs-stok <?= $habis ? 'stok-habis-teks' : '' ?>"><?= $habis ? 'Stok habis' : 'Sisa ' . $stok . ' pcs' ?></p>
            </div>
            <div class="fs-foot">
              <span class="hemat">Hemat <?= rupiah($p['asli'] - $p['harga']) ?></span>
              <a href="<?= link_detail($p) ?>">Lihat produk</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== 3. BARU MASUK ===== -->
    <?php if ($terbaru): ?>
    <section class="blok" aria-labelledby="judul-baru">
      <h2 id="judul-baru">PRODUK TERBARU</h2>
      <p class="blok-sub">Koleksi terbaru Sintverse yang baru saja tiba.</p>

      <div class="mini-grid">
        <?php foreach ($terbaru as $p):
          $habis_b = ((int) ($p['stok'] ?? 20)) <= 0;
        ?>
          <a href="<?= link_detail($p) ?>" class="mini <?= $habis_b ? 'is-habis' : '' ?>">
            <div class="mini-img">
              <img src="assets/img/<?= htmlspecialchars($p['gambar']) ?>" alt="" onerror="this.style.display='none'">
            </div>
            <div class="mini-teks">
              <strong><?= htmlspecialchars($p['nama']) ?></strong>
              <span><?= htmlspecialchars($p['kategori']) ?></span>
              <?php if ($habis_b): ?>
                <span class="mini-stok-habis stok-habis-teks">Stok habis</span>
              <?php endif; ?>
              <em><?= rupiah($p['harga']) ?></em>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== 4. KATALOG ===== -->
    <section class="blok" id="katalog" aria-labelledby="judul-katalog">
      <h2 id="judul-katalog">KATALOG</h2>

      <?php $pil_aktif = $menu; include "includes/pil_kategori.php"; ?>
      <?php include "includes/filter_panel.php"; ?>

      <div class="grid" id="grid-katalog">
        <?php foreach ($produk as $p): ?>
          <?php kartu_produk($p); ?>
        <?php endforeach; ?>
      </div>
      <?php if (count($produk) === 0): ?>
        <p class="kosong-home">Tidak ada produk yang cocok dengan filter ini. <a href="index.php#katalog" style="text-decoration:underline">Reset filter</a></p>
      <?php endif; ?>
    </section>

  </main>

<?php require "includes/footer.php"; ?>