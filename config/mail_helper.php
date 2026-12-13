<?php
// Helper pengiriman email kode 6 digit (reset sandi & 2FA)
if (!function_exists('sintverse_kirim_email')) {
  function sintverse_kirim_email(string $tujuan, string $subjek, string $isi_html): bool {
    $cfg = file_exists(__DIR__ . '/database.php') ? require __DIR__ . '/database.php' : [];
    $kontak = file_exists(__DIR__ . '/kontak.php') ? include __DIR__ . '/kontak.php' : [];
    $from_email = $cfg['mail']['from_email'] ?? ($kontak['email'] ?? 'jokitaruna@gmail.com');
    $from_name  = $cfg['mail']['from_name']  ?? 'Sintverse Store';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Reply-To: {$from_email}\r\n";

    return @mail($tujuan, $subjek, $isi_html, $headers);
  }
}
