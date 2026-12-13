<?php
session_start();

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$nama  = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? "");
    $email      = trim($_POST['email'] ?? "");
    $password   = $_POST['password'] ?? "";
    $konfirmasi = $_POST['konfirmasi'] ?? "";

    // Validasi
    if ($nama === "" || $email === "" || $password === "" || $konfirmasi === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Kata sandi minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi kata sandi tidak sama.";
    } else {
        require_once "config/koneksi.php";

        // Cek apakah email sudah terdaftar
        $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Email ini sudah terdaftar. Silakan masuk.";
        } else {
            // Simpan dengan password yang di-hash
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $simpan = mysqli_prepare($koneksi, "INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($simpan, "sss", $nama, $email, $hash);

            if (mysqli_stmt_execute($simpan)) {
                header("Location: login.php?daftar=berhasil");
                exit;
            }
            $error = "Pendaftaran gagal. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar - Sintverse</title>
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
      <h1>DAFTAR AKUN</h1>
      <p class="auth-sub">Buat akun Sintverse untuk belanja lebih cepat dan dapatkan promo member.</p>

      <?php if ($error): ?>
        <div class="pesan error" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" action="register.php">
        <div class="field">
          <label for="nama">Nama lengkap</label>
          <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>" required autocomplete="name">
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autocomplete="email">
        </div>
        <div class="field">
          <label for="password">Kata sandi (minimal 6 karakter)</label>
          <input type="password" id="password" name="password" required autocomplete="new-password">
        </div>
        <div class="field">
          <label for="konfirmasi">Ulangi kata sandi</label>
          <input type="password" id="konfirmasi" name="konfirmasi" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn">Daftar</button>
      </form>

      <p class="pindah">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </div>
  </main>
</body>
</html>