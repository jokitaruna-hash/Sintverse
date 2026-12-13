  <?php
    require_once __DIR__ . "/tiktok_fungsi.php";
    require_once __DIR__ . "/pesanan_fungsi.php";
    require_once __DIR__ . "/cs_fungsi.php";
    $akun_tiktok   = semua_akun_tiktok();
    $metode_bayar  = psn_metode_aktif();
    $kontak_f      = cs_kontak();
    $wa_f          = cs_link_whatsapp("Halo Sintverse, saya mau bertanya.");
    $sudah_masuk_f = isset($_SESSION['user']);
  ?>
  <footer class="site-footer sv-footer-ref">
    <div class="sv-footer-watermark" aria-hidden="true">
      <span class="wm-top">SINTVERSE</span>
      <span class="wm-sub">DIGITAL UNIVERSE</span>
    </div>

    <div class="sf-isi sv-footer-grid">
      <div class="sf-brand">
        <a href="index.php" class="sf-logo sv-f-logo" aria-label="Sintverse, ke beranda">
          <span class="sv-f-icon"><img src="assets/img/logo-sintverse.png" alt="" width="44" height="44"></span>
          <span class="sv-f-brandtext">
            <span class="sv-f-title">SINT<b>VERSE</b></span>
            <small>DIGITAL UNIVERSE</small>
          </span>
        </a>
        <p class="sf-deskripsi">Platform ekosistem fashion &amp; produk digital futuristik. Koleksi streetwear pria, wanita, dan anak dengan Virtual Try-On.</p>
        <?php
          $tt_wanita = 'https://www.tiktok.com/@cartzen21';
          $tt_pria   = 'https://www.tiktok.com/@sint_ajaa';
          $tt_wanita_nama = '@cartzen21';
          $tt_pria_nama   = '@sint_ajaa';
          foreach ($akun_tiktok as $at) {
            if (($at['untuk'] ?? '') === 'wanita' && !empty($at['url'])) {
              $tt_wanita = $at['url'];
              $tt_wanita_nama = $at['nama'] ?? $tt_wanita_nama;
            } elseif (($at['untuk'] ?? '') === 'pria' && !empty($at['url'])) {
              $tt_pria = $at['url'];
              $tt_pria_nama = $at['nama'] ?? $tt_pria_nama;
            }
          }
        ?>
        <div class="sv-f-socials" aria-label="Media sosial Sintverse">
          <a href="<?= htmlspecialchars($tt_wanita) ?>" class="sv-f-soc-tt sv-f-soc-w" target="_blank" rel="noopener noreferrer" aria-label="TikTok Wanita <?= htmlspecialchars($tt_wanita_nama) ?>" title="TikTok Wanita (<?= htmlspecialchars($tt_wanita_nama) ?>)">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path></svg>
            <span class="sv-f-soc-tag">&#9792; Wanita</span>
          </a>
          <a href="<?= htmlspecialchars($tt_pria) ?>" class="sv-f-soc-tt sv-f-soc-p" target="_blank" rel="noopener noreferrer" aria-label="TikTok Pria <?= htmlspecialchars($tt_pria_nama) ?>" title="TikTok Pria (<?= htmlspecialchars($tt_pria_nama) ?>)">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path></svg>
            <span class="sv-f-soc-tag">&#9794; Pria</span>
          </a>
          <a href="<?= $wa_f ? htmlspecialchars($wa_f) : 'cs.php' ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" title="WhatsApp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
          </a>
          <a href="cs.php" aria-label="Hubungi Telepon / Customer Service" title="Hubungi Telepon / CS">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
          </a>
        </div>
      </div>

      <nav class="sf-kolom" aria-labelledby="sf-belanja">
        <h2 id="sf-belanja">BELANJA</h2>
        <ul>
          <li><a href="index.php#katalog">Apparel</a></li>
          <li><a href="pria.php">Koleksi Pria</a></li>
          <li><a href="wanita.php">Koleksi Wanita</a></li>
          <li><a href="anak.php">Koleksi Anak</a></li>
          <li><a href="index.php#flash">Flash Sale</a></li>
        </ul>
      </nav>

      <nav class="sf-kolom" aria-labelledby="sf-bantuan">
        <h2 id="sf-bantuan">BANTUAN</h2>
        <ul>
          <li><a href="cs.php">Hubungi Kami</a></li>
          <li><a href="cs.php#faq">FAQ &amp; Panduan</a></li>
          <li><a href="riwayat.php">Lacak Pesanan</a></li>
          <li><a href="riwayat.php">Kebijakan Pengembalian</a></li>
          <?php if ($sudah_masuk_f): ?>
            <li><a href="profil.php">Profil Saya</a></li>
          <?php else: ?>
            <li><a href="login.php">Masuk / Daftar</a></li>
          <?php endif; ?>
        </ul>
      </nav>

      <div class="sf-kolom sv-f-newsletter">
        <h2>NEWSLETTER</h2>
        <p class="sv-f-nl-desc">Gabung ke Sintverse untuk info drop terbaru &amp; kode voucher eksklusif.</p>
        <form class="sv-f-nl-form" id="sv-nl-form" onsubmit="event.preventDefault(); var m=document.getElementById('sv-nl-msg'); if(m){m.textContent='Terima kasih! Email kamu terdaftar di Sintverse.'; m.style.display='block';} this.reset();">
          <input type="email" name="email" placeholder="Email" aria-label="Alamat email newsletter" required>
          <button type="submit">DAFTAR</button>
        </form>
        <p id="sv-nl-msg" class="sv-f-nl-msg" style="display:none;"></p>
      </div>
    </div>

    <div class="sf-bawah sv-footer-bottom">
      <p>&copy; <?= date("Y") ?> SINTVERSE DIGITAL UNIVERSE. ALL RIGHTS RESERVED.</p>
      <ul class="sf-bayar sv-f-badges" aria-label="Metode pembayaran dan pengiriman">
        <?php foreach ($metode_bayar as $kode_m => $m): ?>
          <li class="sv-f-badge sv-f-badge-pay"><?= htmlspecialchars(strtoupper($m['nama'])) ?></li>
        <?php endforeach; ?>
        <li class="sv-f-badge">J&amp;T EXPRESS</li>
        <li class="sv-f-badge">SICEPAT</li>
      </ul>
    </div>
  </footer>

  <a href="cs.php" class="cs-float" aria-label="Bantuan dan customer service">Bantuan</a>

  <?php
    // Daftar ID produk yang masih ada — dipakai script.js untuk membuang ID lama dari cookie favorit.
    $id_valid = [];
    foreach (($semua_produk ?? []) as $_p) { $id_valid[] = (int) ($_p['id'] ?? 0); }
    $id_valid = array_values(array_unique(array_filter($id_valid)));
  ?>
  <script type="application/json" id="id-produk-valid"><?= json_encode($id_valid) ?></script>
  <script id="status-login" type="application/json"><?= json_encode([
    'login'   => isset($_SESSION['user']),
    'uid'     => isset($_SESSION['user']) ? (int) ($_SESSION['user']['id'] ?? 0) : 0,
    'favorit' => function_exists('daftar_favorit') ? array_values(daftar_favorit()) : [],
  ]) ?></script>
  <script src="assets/js/script.js?v=<?= @filemtime(__DIR__ . '/../assets/js/script.js') ?>"></script>
  <?php foreach (($js_tambahan ?? []) as $js): ?>
    <script src="<?= htmlspecialchars($js) ?>?v=<?= @filemtime(__DIR__ . '/../' . $js) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
