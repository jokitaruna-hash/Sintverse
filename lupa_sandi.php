<?php
session_start();
require_once "includes/toko_fungsi.php";
require_once __DIR__ . "/config/mail_helper.php";

const RESET_OTP_EXPIRY   = 600; // 10 menit
const RESET_MAX_ATTEMPTS = 5;   // Maksimal 5 kali percobaan kode
const RESET_COOLDOWN     = 60;  // Jeda kirim ulang 60 detik

// Batal / ganti email
if (isset($_GET['ulang'])) {
  unset($_SESSION['reset_sandi_akun']);
  header("Location: lupa_sandi.php");
  exit;
}

$error  = "";
$sukses = "";
$email  = "";
$akun_reset = $_SESSION['reset_sandi_akun'] ?? null;

// Pastikan sesi reset belum kedaluwarsa
if ($akun_reset && time() > (int) ($akun_reset['exp'] ?? 0)) {
  unset($_SESSION['reset_sandi_akun']);
  $akun_reset = null;
}

function buat_kode_reset(): string {
  return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function kirim_kode_reset_email(string $email, string $nama, string $kode): bool {
  $subjek = "Kode Reset Kata Sandi Sintverse (6 Digit)";
  $isi = '
    <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:20px;border:1px solid #e5e7eb;border-radius:10px;">
      <h2 style="margin-top:0;color:#14102b;">Reset Kata Sandi Sintverse</h2>
      <p>Halo <strong>' . htmlspecialchars($nama) . '</strong>, gunakan kode 6 digit berikut untuk mengatur ulang kata sandi akun kamu:</p>
      <div style="font-size:30px;font-weight:700;letter-spacing:8px;text-align:center;padding:14px;background:#f5f3ff;color:#4c1d95;border-radius:8px;margin:16px 0;">'
      . htmlspecialchars($kode) .
      '</div>
      <p style="font-size:13px;color:#6b7280;">Kode berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.</p>
    </div>
  ';
  return sintverse_kirim_email($email, $subjek, $isi);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_token_toko();
  $aksi = $_POST['aksi'] ?? 'kirim_kode';

  if ($aksi === 'kirim_kode') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $error = "Masukkan alamat email yang valid.";
    } else {
      $sisa_jeda = $akun_reset ? (RESET_COOLDOWN - (time() - (int) ($akun_reset['last_sent'] ?? 0))) : 0;
      if ($sisa_jeda > 0 && ($akun_reset['email'] ?? '') === $email) {
        $error = "Mohon tunggu {$sisa_jeda} detik sebelum meminta kode baru.";
      } else {
        try {
          mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
          require __DIR__ . "/config/koneksi.php";
          $st = mysqli_prepare($koneksi, "SELECT id, nama, email FROM users WHERE email = ? LIMIT 1");
          mysqli_stmt_bind_param($st, "s", $email);
          mysqli_stmt_execute($st);
          $user = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
          mysqli_stmt_close($st);

          if (!$user) {
            $error = "Email tersebut tidak terdaftar. Periksa kembali email kamu.";
          } else {
            $kode = buat_kode_reset();
            $_SESSION['reset_sandi_akun'] = [
              'id'           => (int) $user['id'],
              'nama'         => (string) $user['nama'],
              'email'        => (string) $user['email'],
              'kode_hash'    => password_hash($kode, PASSWORD_DEFAULT),
              'exp'          => time() + RESET_OTP_EXPIRY,
              'percobaan'    => 0,
              'last_sent'    => time(),
              'terverifikasi'=> false,
            ];
            $akun_reset = $_SESSION['reset_sandi_akun'];
            kirim_kode_reset_email($user['email'], $user['nama'], $kode);
            $sukses = "Kode 6 digit telah dikirim ke email " . $user['email'] . ". Periksa kotak masuk atau folder spam.";
          }
        } catch (Throwable $e) {
          $error = "Gagal terhubung ke database. Pastikan MySQL sudah aktif.";
        }
      }
    }
  } elseif ($aksi === 'kirim_ulang') {
    if (!$akun_reset) {
      $error = "Sesi reset sandi berakhir. Masukkan email kamu lagi.";
    } else {
      $sisa_jeda = RESET_COOLDOWN - (time() - (int) ($akun_reset['last_sent'] ?? 0));
      if ($sisa_jeda > 0) {
        $error = "Mohon tunggu {$sisa_jeda} detik sebelum mengirim ulang kode.";
      } else {
        $kode = buat_kode_reset();
        $_SESSION['reset_sandi_akun']['kode_hash']  = password_hash($kode, PASSWORD_DEFAULT);
        $_SESSION['reset_sandi_akun']['exp']        = time() + RESET_OTP_EXPIRY;
        $_SESSION['reset_sandi_akun']['percobaan']  = 0;
        $_SESSION['reset_sandi_akun']['last_sent']  = time();
        $akun_reset = $_SESSION['reset_sandi_akun'];

        kirim_kode_reset_email($akun_reset['email'], $akun_reset['nama'], $kode);
        $sukses = "Kode 6 digit baru telah dikirim ulang ke email kamu.";
      }
    }
  } elseif ($aksi === 'verifikasi_kode') {
    $input_kode = preg_replace('/\D/', '', (string) ($_POST['kode_otp'] ?? ''));
    if (!$akun_reset) {
      $error = "Sesi reset sandi berakhir. Masukkan email kamu lagi.";
    } elseif (time() > (int) ($akun_reset['exp'] ?? 0)) {
      $error = "Kode sudah kedaluwarsa. Tekan Kirim Ulang Kode untuk meminta kode baru.";
    } elseif ((int) ($akun_reset['percobaan'] ?? 0) >= RESET_MAX_ATTEMPTS) {
      $error = "Batas percobaan (5 kali) tercapai. Tekan Kirim Ulang Kode untuk meminta kode baru.";
    } elseif (strlen($input_kode) !== 6) {
      $error = "Masukkan 6 digit angka kode verifikasi.";
    } elseif (!password_verify($input_kode, (string) $akun_reset['kode_hash'])) {
      $_SESSION['reset_sandi_akun']['percobaan'] = (int) ($akun_reset['percobaan'] ?? 0) + 1;
      $akun_reset = $_SESSION['reset_sandi_akun'];
      $sisa = RESET_MAX_ATTEMPTS - $akun_reset['percobaan'];
      $error = $sisa <= 0
        ? "Kode salah. Batas percobaan habis, silakan kirim ulang kode baru."
        : "Kode verifikasi salah. Sisa percobaan: {$sisa} kali.";
    } else {
      $_SESSION['reset_sandi_akun']['terverifikasi'] = true;
      $akun_reset = $_SESSION['reset_sandi_akun'];
      $sukses = "Kode terverifikasi. Silakan buat kata sandi baru.";
    }
  } elseif ($aksi === 'simpan_sandi') {
    if (!$akun_reset || empty($akun_reset['terverifikasi'])) {
      $error = "Verifikasi kode 6 digit terlebih dahulu.";
    } else {
      $sandi1 = $_POST['sandi_baru'] ?? '';
      $sandi2 = $_POST['sandi_konf'] ?? '';

      if (strlen($sandi1) < 6) {
        $error = "Kata sandi baru minimal 6 karakter.";
      } elseif ($sandi1 !== $sandi2) {
        $error = "Konfirmasi kata sandi tidak cocok.";
      } else {
        try {
          mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
          require __DIR__ . "/config/koneksi.php";
          $hash_baru = password_hash($sandi1, PASSWORD_DEFAULT);
          $uid_r     = (int) $akun_reset['id'];

          $up = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
          mysqli_stmt_bind_param($up, "si", $hash_baru, $uid_r);
          mysqli_stmt_execute($up);
          mysqli_stmt_close($up);

          unset($_SESSION['reset_sandi_akun']);
          $akun_reset = null;
          $sukses = "Kata sandi berhasil diubah! Silakan masuk dengan kata sandi baru kamu.";
        } catch (Throwable $e) {
          $error = "Gagal menyimpan kata sandi baru. Coba lagi.";
        }
      }
    }
  }
}

$sisa_cooldown = 0;
if ($akun_reset && empty($akun_reset['terverifikasi'])) {
  $sisa_cooldown = max(0, RESET_COOLDOWN - (time() - (int) ($akun_reset['last_sent'] ?? 0)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lupa Kata Sandi - Sintverse</title>
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
  <header class="auth-header">
    <a href="index.php" class="auth-logo" aria-label="Sintverse, ke beranda">
      <span class="merek-ikon"><img src="assets/img/logo-sintverse.png" alt=""></span>
      <span class="merek-teks"><span class="merek-nama">SINT<b>VERSE</b></span><small>DIGITAL UNIVERSE</small></span>
    </a>
  </header>

  <main class="auth-wrap">
    <div class="auth-box">
      <h1>
        <?php
          if ($sukses !== "" && !$akun_reset) echo 'SANDI DIPERBARUI';
          elseif ($akun_reset && !empty($akun_reset['terverifikasi'])) echo 'BUAT SANDI BARU';
          elseif ($akun_reset) echo 'VERIFIKASI KODE';
          else echo 'LUPA KATA SANDI';
        ?>
      </h1>

      <?php if ($sukses !== "" && !$akun_reset): ?>
        <div class="pesan sukses" role="status"><?= e($sukses) ?></div>
        <a href="login.php" class="btn" style="display:block; text-align:center; text-decoration:none;">Masuk Sekarang</a>

      <?php elseif ($akun_reset && !empty($akun_reset['terverifikasi'])): ?>
        <p class="auth-sub">Akun <strong><?= e($akun_reset['nama']) ?></strong> (<?= e($akun_reset['email']) ?>) terverifikasi. Buat kata sandi baru di bawah ini.</p>
        <?php if ($sukses): ?><div class="pesan sukses" role="status"><?= e($sukses) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="lupa_sandi.php">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="simpan_sandi">
          <div class="field">
            <label for="sandi_baru">Kata Sandi Baru (min. 6 karakter)</label>
            <input type="password" id="sandi_baru" name="sandi_baru" required minlength="6" autocomplete="new-password" autofocus>
          </div>
          <div class="field">
            <label for="sandi_konf">Ulangi Kata Sandi Baru</label>
            <input type="password" id="sandi_konf" name="sandi_konf" required minlength="6" autocomplete="new-password">
          </div>
          <button type="submit" class="btn">Simpan Kata Sandi</button>
        </form>
        <p class="pindah"><a href="lupa_sandi.php?ulang=1">Ganti email lain</a> &middot; <a href="login.php">Kembali ke Masuk</a></p>

      <?php elseif ($akun_reset): ?>
        <p class="auth-sub">Masukkan kode 6 digit yang telah dikirim ke <strong><?= e($akun_reset['email']) ?></strong>.</p>
        <?php if ($sukses): ?><div class="pesan sukses" role="status"><?= e($sukses) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="lupa_sandi.php">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="verifikasi_kode">
          <div class="field">
            <label for="kode_otp">Kode Verifikasi (6 digit)</label>
            <input type="text" id="kode_otp" name="kode_otp" maxlength="6" pattern="\d{6}" inputmode="numeric" required placeholder="000000" autocomplete="one-time-code" autofocus style="text-align:center; font-size:20px; letter-spacing:6px;">
          </div>
          <button type="submit" class="btn">Verifikasi Kode</button>
        </form>

        <form method="post" action="lupa_sandi.php" style="margin-top:12px;">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="kirim_ulang">
          <button type="submit" id="btn-kirim-ulang" class="btn" style="background:#fff; color:#000; font-size:15px; padding:11px;" <?= $sisa_cooldown > 0 ? 'disabled' : '' ?>>
            <?= $sisa_cooldown > 0 ? "Kirim Ulang Kode ({$sisa_cooldown}d)" : "Kirim Ulang Kode" ?>
          </button>
        </form>
        <?php if ($sisa_cooldown > 0): ?>
        <script>
        (function () {
          var sisa = <?= (int) $sisa_cooldown ?>;
          var btn = document.getElementById('btn-kirim-ulang');
          if (!btn) return;
          var t = setInterval(function () {
            sisa--;
            if (sisa <= 0) {
              clearInterval(t);
              btn.disabled = false;
              btn.textContent = 'Kirim Ulang Kode';
            } else {
              btn.textContent = 'Kirim Ulang Kode (' + sisa + 'd)';
            }
          }, 1000);
        })();
        </script>
        <?php endif; ?>

        <p class="pindah"><a href="lupa_sandi.php?ulang=1">Ganti email lain</a> &middot; <a href="login.php">Kembali ke Masuk</a></p>

      <?php else: ?>
        <p class="auth-sub">Masukkan email yang terdaftar di Sintverse. Kami akan mengirimkan kode 6 digit untuk mengatur ulang kata sandi.</p>
        <?php if ($error): ?><div class="pesan error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="lupa_sandi.php">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="kirim_kode">
          <div class="field">
            <label for="email">Email Terdaftar</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required placeholder="nama@email.com" autocomplete="email" autofocus>
          </div>
          <button type="submit" class="btn">Kirim Kode 6 Digit</button>
        </form>
        <p class="pindah"><a href="login.php">&larr; Kembali ke halaman Masuk</a></p>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
