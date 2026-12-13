<?php
// Pengiriman email dan kode verifikasi (untuk 2FA saat masuk dan lupa kata sandi).

function email_cfg() {
  static $cfg = null;
  if ($cfg === null) {
    $cfg = require __DIR__ . '/../config/email.php';
  }
  return $cfg;
}

// Membuat kode 6 digit. Yang disimpan di sesi hanya hash-nya; kode asli hanya dikirim lewat email.
function buat_kode_verifikasi() {
  $kode = (string) random_int(100000, 999999);
  return ['kode' => $kode, 'hash' => password_hash($kode, PASSWORD_DEFAULT)];
}

function cek_kode_verifikasi($input, $hash) {
  if (!is_string($hash) || $hash === '') {
    return false;
  }
  return password_verify(trim((string) $input), $hash);
}

function kode_email_isi($nama, $kode, $menit, $keperluan) {
  $sapaan = $nama !== '' ? "Halo $nama," : "Halo,";
  return $sapaan . "\n\n"
    . "Kode untuk $keperluan kamu adalah:\n\n"
    . "    $kode\n\n"
    . "Kode ini berlaku $menit menit. Jika kamu tidak merasa memintanya, abaikan email ini.\n"
    . "Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari Sintverse.\n\n"
    . "Salam,\nTim Sintverse";
}

function kirim_email($ke, $subjek, $isi) {
  $cfg = email_cfg();
  if (($cfg['driver'] ?? 'log') === 'smtp') {
    return kirim_smtp($ke, $subjek, $isi, $cfg);
  }
  // Mode pengembangan lokal: email tidak dikirim, isinya dicatat di storage/email_log.txt
  $dir = __DIR__ . '/../storage';
  if (!is_dir($dir)) {
    @mkdir($dir, 0750, true);
  }
  $baris = "[" . date('Y-m-d H:i:s') . "] Kepada: $ke | Subjek: $subjek\n$isi\n\n";
  return @file_put_contents($dir . '/email_log.txt', $baris, FILE_APPEND | LOCK_EX) !== false;
}

function kirim_smtp($ke, $subjek, $isi, $cfg) {
  $s          = $cfg['smtp'];
  $enkripsi   = $s['enkripsi'] ?? 'tls';
  $host       = ($enkripsi === 'ssl' ? 'ssl://' : '') . $s['host'];
  $fp         = @stream_socket_client($host . ':' . $s['port'], $errno, $errstr, 15);
  if (!$fp) {
    error_log("SMTP gagal terhubung: $errstr ($errno)");
    return false;
  }
  stream_set_timeout($fp, 15);

  $dari = $cfg['pengirim']['email'];
  $nama = $cfg['pengirim']['nama'];
  $halo = $_SERVER['SERVER_NAME'] ?? 'localhost';

  $ok = smtp_harap($fp, 220) && smtp_perintah($fp, "EHLO $halo", 250);
  if ($ok && $enkripsi === 'tls') {
    $ok = smtp_perintah($fp, "STARTTLS", 220)
       && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
       && smtp_perintah($fp, "EHLO $halo", 250);
  }
  $ok = $ok
     && smtp_perintah($fp, "AUTH LOGIN", 334)
     && smtp_perintah($fp, base64_encode($s['username']), 334)
     && smtp_perintah($fp, base64_encode($s['password']), 235)
     && smtp_perintah($fp, "MAIL FROM:<$dari>", 250)
     && smtp_perintah($fp, "RCPT TO:<$ke>", 250)
     && smtp_perintah($fp, "DATA", 354);

  if ($ok) {
    $badan  = str_replace(["\r\n", "\r"], "\n", $isi);
    $badan  = preg_replace('/^\./m', '..', $badan);
    $badan  = str_replace("\n", "\r\n", $badan);
    $header = "From: =?UTF-8?B?" . base64_encode($nama) . "?= <$dari>\r\n"
      . "To: $ke\r\n"
      . "Subject: =?UTF-8?B?" . base64_encode($subjek) . "?=\r\n"
      . "Date: " . date('r') . "\r\n"
      . "MIME-Version: 1.0\r\n"
      . "Content-Type: text/plain; charset=UTF-8\r\n"
      . "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $ok = smtp_perintah($fp, $header . $badan . "\r\n.", 250);
  }

  smtp_perintah($fp, "QUIT", 221);
  fclose($fp);
  if (!$ok) {
    error_log("SMTP gagal mengirim email ke $ke");
  }
  return $ok;
}

function smtp_baca($fp) {
  $balasan = '';
  while (($baris = fgets($fp, 515)) !== false) {
    $balasan .= $baris;
    if (strlen($baris) < 4 || $baris[3] === ' ') {
      break;
    }
  }
  return $balasan;
}

function smtp_harap($fp, $kode) {
  return (int) substr(smtp_baca($fp), 0, 3) === $kode;
}

function smtp_perintah($fp, $perintah, $kode) {
  fwrite($fp, $perintah . "\r\n");
  return smtp_harap($fp, $kode);
}
