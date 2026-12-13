<?php
require_once "data_produk.php";
require_once "includes/toko_fungsi.php";
require_once "includes/pesanan_fungsi.php";
require_once "includes/profil_fungsi.php";

if (!isset($_SESSION['user'])) {
  header("Location: login.php?redirect=" . urlencode("profil.php"));
  exit;
}

$uid        = (int) $_SESSION['user']['id'];
$profil     = null;
$aktivitas  = [];
$perangkat  = prf_perangkat_aktif();
$kolom_baru = false;
$db_error   = "";
$tab_aktif  = $_GET['tab'] ?? 'pribadi';
$daftar_tab = ['pribadi', 'keamanan', 'preferensi', 'aktivitas'];
if (!in_array($tab_aktif, $daftar_tab, true)) {
  $tab_aktif = 'pribadi';
}

$toast_pesan = "";
$toast_tipe  = "sukses";

if (!empty($_SESSION['prf_toast'])) {
  $toast_pesan = $_SESSION['prf_toast']['pesan'] ?? "";
  $toast_tipe  = $_SESSION['prf_toast']['tipe'] ?? "sukses";
  unset($_SESSION['prf_toast']);
}

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  require __DIR__ . "/config/koneksi.php";
  $kolom_baru = prf_kolom_tersedia($koneksi);
  $profil     = prf_ambil_user($koneksi, $uid);

  if ($profil && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token_toko();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'avatar') {
      list($ok, $pesan) = prf_simpan_avatar($koneksi, $uid, $_FILES['avatar'] ?? [], $profil['avatar'] ?? '');
      $_SESSION['prf_toast'] = ['tipe' => $ok ? 'sukses' : 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=pribadi");
      exit;

    } elseif ($aksi === 'info') {
      list($ok, $pesan) = prf_update_info($koneksi, $uid, $_POST);
      $_SESSION['prf_toast'] = ['tipe' => $ok ? 'sukses' : 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=pribadi");
      exit;

    } elseif ($aksi === 'password') {
      list($ok, $pesan) = prf_ubah_password(
        $koneksi,
        $uid,
        $_POST['password_lama'] ?? '',
        $_POST['password_baru'] ?? '',
        $_POST['konfirmasi_password'] ?? ''
      );
      $_SESSION['prf_toast'] = ['tipe' => $ok ? 'sukses' : 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=keamanan");
      exit;

    } elseif ($aksi === '2fa') {
      $aktif = !empty($_POST['two_factor']);
      list($ok, $pesan) = prf_update_2fa($koneksi, $uid, $aktif);
      $_SESSION['prf_toast'] = ['tipe' => $ok ? 'sukses' : 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=keamanan");
      exit;

    } elseif ($aksi === 'preferensi') {
      $ne = !empty($_POST['notif_email']);
      $np = !empty($_POST['notif_push']);
      list($ok, $pesan) = prf_update_preferensi($koneksi, $uid, $ne, $np);
      $_SESSION['prf_toast'] = ['tipe' => $ok ? 'sukses' : 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=preferensi");
      exit;

    } elseif ($aksi === 'hapus_akun') {
      list($ok, $pesan) = prf_hapus_akun(
        $koneksi,
        $uid,
        $_POST['password_hapus'] ?? '',
        $_POST['konfirmasi_hapus'] ?? ''
      );
      if ($ok) {
        prf_hapus_avatar($profil['avatar'] ?? '');
        $_SESSION = [];
        session_destroy();
        header("Location: index.php");
        exit;
      }
      $_SESSION['prf_toast'] = ['tipe' => 'error', 'pesan' => $pesan];
      header("Location: profil.php?tab=" . urlencode($tab_aktif));
      exit;
    }
  }

  if ($profil) {
    $aktivitas = prf_aktivitas_terbaru($koneksi, $uid, 6);
  }
} catch (Throwable $e) {
  $db_error = "Data profil belum dapat dimuat. Pastikan database aktif.";
}

$avatar_url   = $profil ? prf_url_avatar($profil['avatar'] ?? '') : '';
$inisial      = $profil ? prf_inisial($profil['nama'] ?? 'SV') : 'SV';
$handle       = $profil ? prf_handle_default($profil) : 'member';
$gabung_sejak = $profil ? prf_format_gabung($profil['dibuat_pada'] ?? '') : 'Nov 2026';
$badge_teks   = ($profil && ($profil['role'] ?? '') === 'admin') ? 'Verified Admin' : 'Verified Member';

$judul_halaman = "Profil Saya - Sintverse";
$menu_aktif    = "";
$css_tambahan  = ["assets/css/profil.css"];
$js_tambahan   = ["assets/js/profil.js"];
include "includes/header.php";
?>

  <main class="container prf-halaman" id="prf-root" data-tab-awal="<?= e($tab_aktif) ?>">
    <nav class="breadcrumb" aria-label="Jejak halaman">
      <a href="index.php">Beranda</a> / Profil saya
    </nav>

    <!-- Toast Notifikasi -->
    <div id="prf-toast" class="prf-toast <?= $toast_pesan ? 'tampil ' . e($toast_tipe) : '' ?>" role="status" aria-live="polite" data-pesan="<?= e($toast_pesan) ?>" data-tipe="<?= e($toast_tipe) ?>">
      <span class="prf-toast-teks"><?= e($toast_pesan) ?></span>
      <button type="button" class="prf-toast-tutup" aria-label="Tutup notifikasi">&times;</button>
    </div>

    <?php if ($db_error): ?>
      <div class="prf-alert prf-alert-error" role="alert"><?= e($db_error) ?></div>
    <?php elseif (!$profil): ?>
      <div class="prf-alert prf-alert-error" role="alert">Akun tidak ditemukan. Silakan masuk kembali.</div>
    <?php else: ?>

      <?php if (!$kolom_baru): ?>
        <div class="prf-alert prf-alert-info" role="status">
          Sebagian fitur profil (foto avatar, bio, telepon, 2FA, dan preferensi) butuh pembaruan database. Jalankan <strong>database/tambah_profil.sql</strong> di phpMyAdmin satu kali.
        </div>
      <?php endif; ?>

      <!-- ===== 1. HEADER PROFIL ===== -->
      <section class="prf-card prf-header" aria-label="Header profil pengguna">
        <div class="prf-header-kiri">
          <div class="prf-avatar-wrap">
            <?php if ($avatar_url !== ''): ?>
              <img src="<?= e($avatar_url) ?>?v=<?= @filemtime(__DIR__ . '/' . $avatar_url) ?>" alt="Foto profil <?= e($profil['nama']) ?>" class="prf-avatar-img" id="prf-avatar-preview">
            <?php else: ?>
              <div class="prf-avatar-placeholder" id="prf-avatar-placeholder"><?= e($inisial) ?></div>
              <img src="" alt="" class="prf-avatar-img" id="prf-avatar-preview" hidden>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" id="form-avatar" class="prf-avatar-form">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="avatar">
              <input type="file" id="input-avatar" name="avatar" accept="image/jpeg,image/png,image/webp" hidden>
              <label for="input-avatar" class="prf-avatar-btn" title="Ganti foto profil" aria-label="Ganti foto profil">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                  <circle cx="12" cy="13" r="4"></circle>
                </svg>
              </label>
            </form>
          </div>

          <div class="prf-identitas">
            <div class="prf-nama-baris">
              <h1><?= e($profil['nama']) ?></h1>
              <span class="prf-badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.4 2.4 3.4-.5.5 3.4L20.7 9.7 19 12.7l1.7 3-2.4 2.4-.5 3.4-3.4-.5L12 23.4 9.6 21l-3.4.5-.5-3.4L3.3 15.7 5 12.7 3.3 9.7l2.4-2.4.5-3.4 3.4.5L12 2zm-1.2 13.4l5.2-5.2-1.4-1.4-3.8 3.8-1.6-1.6-1.4 1.4 3 3z"/></svg>
                <?= e($badge_teks) ?>
              </span>
            </div>
            <p class="prf-handle">@<?= e($handle) ?> &middot; <span class="prf-gabung">Bergabung sejak <?= e($gabung_sejak) ?></span></p>
            <p class="prf-bio"><?= e($profil['bio'] !== '' ? $profil['bio'] : 'Belum ada bio singkat.') ?></p>
          </div>
        </div>

        <div class="prf-header-aksi">
          <button type="button" class="prf-btn prf-btn-utama" id="btn-edit-profil">Edit Profil</button>
          <button type="button" class="prf-btn prf-btn-outline" id="btn-bagikan-profil" data-handle="@<?= e($handle) ?>" data-nama="<?= e($profil['nama']) ?>">Bagikan Profil</button>
        </div>
      </section>

      <!-- ===== 2. LAYOUT 2 KOLOM (SIDEBAR TAB + KONTEN) ===== -->
      <div class="prf-layout">
        <aside class="prf-sidebar" aria-label="Navigasi pengaturan profil">
          <div class="prf-tabs" role="tablist">
            <button type="button" class="prf-tab <?= $tab_aktif === 'pribadi' ? 'aktif' : '' ?>" role="tab" id="tab-btn-pribadi" aria-selected="<?= $tab_aktif === 'pribadi' ? 'true' : 'false' ?>" aria-controls="panel-pribadi" data-tab="pribadi">
              <span class="prf-tab-ikon" aria-hidden="true">👤</span>
              <span>Informasi Pribadi</span>
            </button>
            <button type="button" class="prf-tab <?= $tab_aktif === 'keamanan' ? 'aktif' : '' ?>" role="tab" id="tab-btn-keamanan" aria-selected="<?= $tab_aktif === 'keamanan' ? 'true' : 'false' ?>" aria-controls="panel-keamanan" data-tab="keamanan">
              <span class="prf-tab-ikon" aria-hidden="true">🔒</span>
              <span>Keamanan &amp; Akun</span>
            </button>
            <button type="button" class="prf-tab <?= $tab_aktif === 'preferensi' ? 'aktif' : '' ?>" role="tab" id="tab-btn-preferensi" aria-selected="<?= $tab_aktif === 'preferensi' ? 'true' : 'false' ?>" aria-controls="panel-preferensi" data-tab="preferensi">
              <span class="prf-tab-ikon" aria-hidden="true">⚙️</span>
              <span>Preferensi &amp; Notifikasi</span>
            </button>
            <button type="button" class="prf-tab <?= $tab_aktif === 'aktivitas' ? 'aktif' : '' ?>" role="tab" id="tab-btn-aktivitas" aria-selected="<?= $tab_aktif === 'aktivitas' ? 'true' : 'false' ?>" aria-controls="panel-aktivitas" data-tab="aktivitas">
              <span class="prf-tab-ikon" aria-hidden="true">🧾</span>
              <span>Aktivitas</span>
            </button>
          </div>
        </aside>

        <div class="prf-konten">
          <!-- Skeleton Loading State -->
          <div class="prf-card prf-skeleton" id="prf-skeleton" aria-hidden="true" hidden>
            <div class="sk-garis sk-judul"></div>
            <div class="sk-garis sk-sub"></div>
            <div class="sk-grid">
              <div class="sk-kotak"></div>
              <div class="sk-kotak"></div>
            </div>
            <div class="sk-kotak sk-besar"></div>
          </div>

          <!-- TAB 1: INFORMASI PRIBADI -->
          <section class="prf-card prf-panel <?= $tab_aktif === 'pribadi' ? 'aktif' : '' ?>" id="panel-pribadi" role="tabpanel" aria-labelledby="tab-btn-pribadi" <?= $tab_aktif !== 'pribadi' ? 'hidden' : '' ?>>
            <div class="prf-panel-kepala">
              <h2>Informasi Pribadi</h2>
              <p>Perbarui detail kontak dan alamat pengiriman utama akun Sintverse kamu.</p>
            </div>

            <form method="post" class="prf-form" id="form-info" novalidate>
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="info">

              <div class="prf-form-grid">
                <div class="prf-field">
                  <label for="f-nama">Nama Lengkap</label>
                  <input type="text" id="f-nama" name="nama" value="<?= e($profil['nama']) ?>" required minlength="2" maxlength="100" autocomplete="name">
                  <small class="prf-err" data-err="nama"></small>
                </div>

                <div class="prf-field">
                  <label for="f-username">Username / Handle</label>
                  <div class="prf-input-prefix">
                    <span>@</span>
                    <input type="text" id="f-username" name="username" value="<?= e($handle) ?>" minlength="3" maxlength="30" pattern="[a-zA-Z0-9._]+" placeholder="namakamu">
                  </div>
                  <small class="prf-err" data-err="username"></small>
                </div>

                <div class="prf-field">
                  <label for="f-email">Alamat Email</label>
                  <input type="email" id="f-email" name="email" value="<?= e($profil['email']) ?>" required maxlength="100" autocomplete="email">
                  <small class="prf-err" data-err="email"></small>
                </div>

                <div class="prf-field">
                  <label for="f-telepon">Nomor Telepon</label>
                  <input type="tel" id="f-telepon" name="telepon" value="<?= e($profil['telepon']) ?>" maxlength="25" placeholder="Contoh: 0812-3456-7890" autocomplete="tel">
                  <small class="prf-err" data-err="telepon"></small>
                </div>
              </div>

              <div class="prf-field">
                <label for="f-alamat">Alamat Lengkap</label>
                <textarea id="f-alamat" name="alamat" rows="3" maxlength="500" placeholder="Jalan, nomor rumah, kecamatan, kota, kode pos..."><?= e($profil['alamat']) ?></textarea>
              </div>

              <div class="prf-field">
                <label for="f-bio">Bio Singkat</label>
                <textarea id="f-bio" name="bio" rows="2" maxlength="255" placeholder="Ceritakan sedikit tentang gaya favoritmu..."><?= e($profil['bio']) ?></textarea>
                <small class="prf-hint"><span id="bio-hitung"><?= strlen((string) $profil['bio']) ?></span>/255 karakter</small>
              </div>

              <div class="prf-form-aksi">
                <button type="submit" class="prf-btn prf-btn-utama">Simpan Perubahan</button>
              </div>
            </form>
          </section>

          <!-- TAB 2: KEAMANAN & AKUN -->
          <section class="prf-card prf-panel <?= $tab_aktif === 'keamanan' ? 'aktif' : '' ?>" id="panel-keamanan" role="tabpanel" aria-labelledby="tab-btn-keamanan" <?= $tab_aktif !== 'keamanan' ? 'hidden' : '' ?>>
            <div class="prf-panel-kepala">
              <h2>Keamanan &amp; Akun</h2>
              <p>Kelola kata sandi, verifikasi dua langkah (2FA), dan perangkat yang sedang aktif.</p>
            </div>

            <form method="post" class="prf-form" id="form-password" novalidate>
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="password">
              <h3 class="prf-subjudul">Ubah Kata Sandi</h3>

              <div class="prf-field">
                <label for="p-lama">Kata Sandi Saat Ini</label>
                <input type="password" id="p-lama" name="password_lama" required autocomplete="current-password">
                <small class="prf-err" data-err="password_lama"></small>
              </div>

              <div class="prf-form-grid">
                <div class="prf-field">
                  <label for="p-baru">Kata Sandi Baru (min. 6 karakter)</label>
                  <input type="password" id="p-baru" name="password_baru" required minlength="6" autocomplete="new-password">
                  <small class="prf-err" data-err="password_baru"></small>
                </div>
                <div class="prf-field">
                  <label for="p-konf">Konfirmasi Kata Sandi Baru</label>
                  <input type="password" id="p-konf" name="konfirmasi_password" required minlength="6" autocomplete="new-password">
                  <small class="prf-err" data-err="konfirmasi_password"></small>
                </div>
              </div>

              <div class="prf-form-aksi">
                <button type="submit" class="prf-btn prf-btn-utama">Perbarui Kata Sandi</button>
              </div>
            </form>

            <hr class="prf-garis">

            <form method="post" class="prf-toggle-baris">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="2fa">
              <div>
                <h3 class="prf-subjudul" style="margin:0">Autentikasi Dua Faktor (2FA)</h3>
                <p class="prf-hint">Tambahkan lapisan keamanan ekstra saat masuk dari perangkat baru.</p>
              </div>
              <label class="prf-switch" aria-label="Aktifkan autentikasi dua faktor">
                <input type="checkbox" name="two_factor" value="1" <?= !empty($profil['two_factor']) ? 'checked' : '' ?> onchange="this.form.submit()">
                <span class="prf-slider"></span>
              </label>
            </form>

            <hr class="prf-garis">

            <div>
              <h3 class="prf-subjudul">Perangkat yang Sedang Login</h3>
              <ul class="prf-perangkat-list">
                <?php foreach ($perangkat as $dev): ?>
                  <li class="prf-perangkat-item" data-dev="<?= e($dev['id']) ?>">
                    <div>
                      <strong><?= e($dev['nama']) ?></strong>
                      <?php if ($dev['sekarang']): ?><span class="prf-pill-aktif">Perangkat ini</span><?php endif; ?>
                      <p class="prf-hint"><?= e($dev['lokasi']) ?> &middot; <?= e($dev['waktu']) ?></p>
                    </div>
                    <?php if (!$dev['sekarang']): ?>
                      <button type="button" class="prf-btn prf-btn-outline prf-btn-kecil btn-keluar-dev">Keluarkan</button>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </section>

          <!-- TAB 3: PREFERENSI & NOTIFIKASI -->
          <section class="prf-card prf-panel <?= $tab_aktif === 'preferensi' ? 'aktif' : '' ?>" id="panel-preferensi" role="tabpanel" aria-labelledby="tab-btn-preferensi" <?= $tab_aktif !== 'preferensi' ? 'hidden' : '' ?>>
            <div class="prf-panel-kepala">
              <h2>Preferensi &amp; Notifikasi</h2>
              <p>Atur cara Sintverse menghubungimu lewat notifikasi email dan push notification.</p>
            </div>

            <form method="post" class="prf-form" id="form-preferensi">
              <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
              <input type="hidden" name="aksi" value="preferensi">

              <div class="prf-toggle-baris">
                <div>
                  <strong>Notifikasi Email</strong>
                  <p class="prf-hint">Kirim pembaruan status pesanan, resi, dan promo eksklusif ke emailmu.</p>
                </div>
                <label class="prf-switch" aria-label="Notifikasi email">
                  <input type="checkbox" name="notif_email" value="1" <?= !empty($profil['notif_email']) ? 'checked' : '' ?>>
                  <span class="prf-slider"></span>
                </label>
              </div>

              <div class="prf-toggle-baris">
                <div>
                  <strong>Push Notification</strong>
                  <p class="prf-hint">Tampilkan pemberitahuan langsung untuk flash sale dan balasan CS.</p>
                </div>
                <label class="prf-switch" aria-label="Push notification">
                  <input type="checkbox" name="notif_push" value="1" <?= !empty($profil['notif_push']) ? 'checked' : '' ?>>
                  <span class="prf-slider"></span>
                </label>
              </div>

              <div class="prf-form-aksi">
                <button type="submit" class="prf-btn prf-btn-utama">Simpan Preferensi</button>
              </div>
            </form>
          </section>

          <!-- TAB 4: AKTIVITAS -->
          <section class="prf-card prf-panel <?= $tab_aktif === 'aktivitas' ? 'aktif' : '' ?>" id="panel-aktivitas" role="tabpanel" aria-labelledby="tab-btn-aktivitas" <?= $tab_aktif !== 'aktivitas' ? 'hidden' : '' ?>>
            <div class="prf-panel-kepala prf-kepala-baris">
              <div>
                <h2>Aktivitas Terbaru</h2>
                <p>Ringkasan riwayat transaksi dan pesanan terbaru di akunmu.</p>
              </div>
              <a href="riwayat.php" class="prf-btn prf-btn-outline prf-btn-kecil">Lihat Semua Pesanan</a>
            </div>

            <?php if ($aktivitas): ?>
              <ul class="prf-aktivitas-list">
                <?php foreach ($aktivitas as $ak): ?>
                  <li class="prf-aktivitas-item">
                    <div>
                      <strong>Pesanan #<?= (int) $ak['id'] ?></strong>
                      <p class="prf-hint">
                        <?= e(date("d/m/Y H:i", strtotime($ak['tanggal']))) ?> &middot; <?= (int) $ak['jml_item'] ?> barang &middot;
                        <span class="prf-st st-<?= e($ak['status']) ?>"><?= e(psn_label_status($ak['status'])) ?></span>
                      </p>
                    </div>
                    <div class="prf-aktivitas-kanan">
                      <strong><?= rupiah($ak['total']) ?></strong>
                      <a href="pesanan_detail.php?id=<?= (int) $ak['id'] ?>" class="prf-link">Detail &rarr;</a>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="prf-kosong">
                <p>Belum ada riwayat transaksi di akunmu.</p>
                <a href="index.php#katalog" class="prf-btn prf-btn-utama" style="margin-top:12px">Mulai Belanja</a>
              </div>
            <?php endif; ?>
          </section>

          <!-- ===== 3. ZONA BERBAHAYA (DANGER ZONE) ===== -->
          <section class="prf-card prf-danger" aria-labelledby="judul-danger">
            <div>
              <h2 id="judul-danger">Zona Berbahaya</h2>
              <p>Menghapus akun akan menghilangkan seluruh data profil, riwayat pesanan, dan percakapan CS secara permanen. Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <button type="button" class="prf-btn prf-btn-bahaya" id="btn-buka-hapus">Hapus Akun</button>
          </section>
        </div>
      </div>

      <!-- Modal Konfirmasi Hapus Akun -->
      <div class="prf-modal-bg" id="modal-hapus" role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus" hidden>
        <div class="prf-modal">
          <div class="prf-modal-kepala">
            <h3 id="judul-modal-hapus">Konfirmasi Hapus Akun</h3>
            <button type="button" class="prf-modal-tutup" id="btn-tutup-hapus" aria-label="Tutup">&times;</button>
          </div>
          <p class="prf-hint">Untuk melanjutkan penghapusan permanen akun <strong><?= e($profil['email']) ?></strong>, ketik <strong>HAPUS</strong> dan masukkan kata sandi akunmu.</p>

          <form method="post" class="prf-form" style="margin-top:14px">
            <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
            <input type="hidden" name="aksi" value="hapus_akun">

            <div class="prf-field">
              <label for="konf-hapus">Ketik "HAPUS"</label>
              <input type="text" id="konf-hapus" name="konfirmasi_hapus" placeholder="HAPUS" required autocomplete="off">
            </div>

            <div class="prf-field">
              <label for="pass-hapus">Kata Sandi Akun</label>
              <input type="password" id="pass-hapus" name="password_hapus" required autocomplete="current-password">
            </div>

            <div class="prf-modal-aksi">
              <button type="button" class="prf-btn prf-btn-outline" id="btn-batal-hapus">Batal</button>
              <button type="submit" class="prf-btn prf-btn-bahaya">Ya, Hapus Permanen</button>
            </div>
          </form>
        </div>
      </div>

    <?php endif; ?>
  </main>

<?php include "includes/footer.php"; ?>
