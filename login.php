<?php
session_start();
require_once "includes/toko_fungsi.php";
require_once __DIR__ . "/config/mail_helper.php";

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 300;
const TWOFA_MAX_ATTEMPTS = 5;
const TWOFA_COOLDOWN     = 60;

// Halaman tujuan setelah login berhasil (dari parameter redirect)
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '';
if ($redirect !== '' && (strpos($redirect, '//') !== false || strpos($redirect, ':') !== false)) {
    $redirect = '';
}

if (isset($_SESSION['user'])) {
    if ($redirect !== '') {
        header("Location: " . $redirect);
    } else {
        header("Location: " . ($_SESSION['user']['role'] === 'admin' ? "admin/dashboard.php" : "index.php"));
    }
    exit;
}

function kirim_email_2fa(string $email, string $nama, string $kode): bool {
    $subjek = "Kode Verifikasi Login (2FA) Sintverse";
    $isi = '
      <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:20px;border:1px solid #e5e7eb;border-radius:10px;">
        <h2 style="margin-top:0;color:#14102b;">Verifikasi Login 2FA Sintverse</h2>
        <p>Halo <strong>' . htmlspecialchars($nama) . '</strong>, masukkan kode 6 digit berikut untuk menyelesaikan login ke akun Sintverse kamu:</p>
        <div style="font-size:30px;font-weight:700;letter-spacing:8px;text-align:center;padding:14px;background:#f5f3ff;color:#4c1d95;border-radius:8px;margin:16px 0;">'
        . htmlspecialchars($kode) .
        '</div>
        <p style="font-size:13px;color:#6b7280;">Kode berlaku selama 5 menit. Jika bukan kamu yang mencoba masuk, segera ubah kata sandi kamu.</p>
      </div>
    ';
    return sintverse_kirim_email($email, $subjek, $isi);
}

$error      = "";
$info_2fa   = "";
$email      = "";
$sukses     = isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil';
$step_2fa   = (($_GET['step'] ?? '') === '2fa' && !empty($_SESSION['pending_2fa']));

if ($step_2fa && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kirim_ulang_2fa') {
    cek_token_toko();
    $pending = $_SESSION['pending_2fa'];
    $sisa_jeda = TWOFA_COOLDOWN - (time() - (int) ($pending['last_sent'] ?? 0));
    if ($sisa_jeda > 0) {
        $error = "Mohon tunggu {$sisa_jeda} detik sebelum mengirim ulang kode 2FA.";
    } else {
        $kode_baru = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['pending_2fa']['kode_hash']  = password_hash($kode_baru, PASSWORD_DEFAULT);
        $_SESSION['pending_2fa']['exp']        = time() + 300;
        $_SESSION['pending_2fa']['percobaan']  = 0;
        $_SESSION['pending_2fa']['last_sent']  = time();

        kirim_email_2fa($pending['email'], $pending['user']['nama'], $kode_baru);
        $info_2fa = "Kode 2FA baru telah dikirim ke email " . $pending['email'] . ".";
    }
} elseif ($step_2fa && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'verifikasi_2fa') {
    cek_token_toko();
    $pending    = $_SESSION['pending_2fa'];
    $input_kode = preg_replace('/\D/', '', (string) ($_POST['kode_2fa'] ?? ''));

    if (time() > (int) $pending['exp']) {
        unset($_SESSION['pending_2fa']);
        $step_2fa = false;
        $error = "Kode 2FA sudah kedaluwarsa. Silakan masuk ulang.";
    } elseif ((int) ($pending['percobaan'] ?? 0) >= TWOFA_MAX_ATTEMPTS) {
        unset($_SESSION['pending_2fa']);
        $step_2fa = false;
        $error = "Batas percobaan 2FA (5 kali) tercapai. Silakan masuk ulang.";
    } elseif (strlen($input_kode) !== 6 || !password_verify($input_kode, (string) $pending['kode_hash'])) {
        $_SESSION['pending_2fa']['percobaan'] = (int) ($pending['percobaan'] ?? 0) + 1;
        $sisa = TWOFA_MAX_ATTEMPTS - $_SESSION['pending_2fa']['percobaan'];
        if ($sisa <= 0) {
            unset($_SESSION['pending_2fa']);
            $step_2fa = false;
            $error = "Kode 2FA salah dan batas percobaan habis. Silakan masuk ulang.";
        } else {
            $error = "Kode verifikasi 2FA salah. Sisa percobaan: {$sisa} kali.";
        }
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = $pending['user'];
        $redir_2fa = $pending['redirect'] ?? '';
        unset($_SESSION['pending_2fa']);
        if ($redir_2fa !== '' && $_SESSION['user']['role'] !== 'admin') {
            header("Location: " . $redir_2fa);
        } else {
            header("Location: " . ($_SESSION['user']['role'] === 'admin' ? "admin/dashboard.php" : "index.php"));
        }
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !$step_2fa) {
    $lock_until = (int) ($_SESSION['login_lock_until'] ?? 0);
    if (time() < $lock_until) {
        $sisa_kunci = $lock_until - time();
        $error = "Terlalu banyak percobaan login gagal. Coba lagi dalam {$sisa_kunci} detik.";
    } else {
        $email    = trim($_POST['email'] ?? "");
        $password = $_POST['password'] ?? "";

        if ($email === "" || $password === "") {
            $error = "Email dan kata sandi wajib diisi.";
        } else {
            require_once "config/koneksi.php";
            $user = null;
            try {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                $stmt = mysqli_prepare($koneksi, "SELECT id, nama, email, password, role, two_factor FROM users WHERE email = ?");
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            } catch (Throwable $e) {
                $stmt = mysqli_prepare($koneksi, "SELECT id, nama, email, password, role FROM users WHERE email = ?");
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            }

            if ($user && password_verify($password, $user['password'])) {
                unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
                $sesi_user = [
                    "id"   => $user['id'],
                    "nama" => $user['nama'],
                    "role" => $user['role'],
                ];

                if ((int) ($user['two_factor'] ?? 0) === 1) {
                    $kode_2fa = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $email_tujuan = (string) ($user['email'] ?? $email);
                    $_SESSION['pending_2fa'] = [
                        'user'      => $sesi_user,
                        'email'     => $email_tujuan,
                        'kode_hash' => password_hash($kode_2fa, PASSWORD_DEFAULT),
                        'exp'       => time() + 300,
                        'percobaan' => 0,
                        'last_sent' => time(),
                        'redirect'  => $redirect,
                    ];
                    kirim_email_2fa($email_tujuan, $user['nama'], $kode_2fa);
                    header("Location: login.php?step=2fa");
                    exit;
                }

                session_regenerate_id(true);
                $_SESSION['user'] = $sesi_user;
                if ($redirect !== '' && $user['role'] !== 'admin') {
                    header("Location: " . $redirect);
                } else {
                    header("Location: " . ($user['role'] === 'admin' ? "admin/dashboard.php" : "index.php"));
                }
                exit;
            }

            $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $sisa_login = LOGIN_MAX_ATTEMPTS - $_SESSION['login_attempts'];
            if ($sisa_login <= 0) {
                $_SESSION['login_lock_until'] = time() + LOGIN_LOCK_SECONDS;
                $_SESSION['login_attempts'] = 0;
                $error = "Batas percobaan login (5 kali) habis. Silakan tunggu 5 menit.";
            } else {
                $error = "Email atau kata sandi salah. Sisa percobaan: {$sisa_login} kali.";
            }
        }
    }
}

$sisa_cooldown_2fa = 0;
if ($step_2fa && !empty($_SESSION['pending_2fa']['last_sent'])) {
    $sisa_cooldown_2fa = max(0, TWOFA_COOLDOWN - (time() - (int) $_SESSION['pending_2fa']['last_sent']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Sintverse</title>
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
      <h1><?= $step_2fa ? 'VERIFIKASI 2FA' : 'MASUK' ?></h1>
      <p class="auth-sub">
        <?= $step_2fa
            ? 'Kode 6 digit verifikasi dua faktor telah dikirim ke email <strong>' . e($_SESSION['pending_2fa']['email'] ?? '') . '</strong>. Periksa kotak masuk atau folder spam.'
            : 'Masuk ke akun Sintverse kamu untuk mulai belanja dan melihat pesananmu.' ?>
      </p>

      <?php if ($sukses): ?>
        <div class="pesan sukses">Akun berhasil dibuat. Silakan masuk.</div>
      <?php endif; ?>
      <?php if ($info_2fa): ?>
        <div class="pesan sukses" role="status"><?= e($info_2fa) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="pesan error" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($step_2fa): ?>
        <form method="post" action="login.php?step=2fa">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="verifikasi_2fa">
          <div class="field">
            <label for="kode_2fa">Kode 2FA (6 digit)</label>
            <input type="text" id="kode_2fa" name="kode_2fa" maxlength="6" pattern="\d{6}" inputmode="numeric" required placeholder="000000" autocomplete="one-time-code" autofocus style="text-align:center; font-size:20px; letter-spacing:6px;">
          </div>
          <button type="submit" class="btn">Verifikasi &amp; Masuk</button>
        </form>

        <form method="post" action="login.php?step=2fa" style="margin-top:12px;">
          <input type="hidden" name="token" value="<?= e(token_toko()) ?>">
          <input type="hidden" name="aksi" value="kirim_ulang_2fa">
          <button type="submit" id="btn-ulang-2fa" class="btn" style="background:#fff; color:#000; font-size:15px; padding:11px;" <?= $sisa_cooldown_2fa > 0 ? 'disabled' : '' ?>>
            <?= $sisa_cooldown_2fa > 0 ? "Kirim Ulang Kode ({$sisa_cooldown_2fa}d)" : "Kirim Ulang Kode" ?>
          </button>
        </form>
        <?php if ($sisa_cooldown_2fa > 0): ?>
        <script>
        (function () {
          var sisa = <?= (int) $sisa_cooldown_2fa ?>;
          var btn = document.getElementById('btn-ulang-2fa');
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

        <p class="pindah"><a href="login.php">Batal &amp; kembali ke login</a></p>
      <?php else: ?>
        <form method="post" action="login.php<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
          <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autocomplete="email">
          </div>
          <div class="field">
            <label for="password">Kata sandi</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
          </div>
          <p style="text-align:right; margin:-6px 0 14px; font-size:13px;"><a href="lupa_sandi.php">Lupa kata sandi?</a></p>
          <button type="submit" class="btn">Masuk</button>
        </form>

        <p class="pindah">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
