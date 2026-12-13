<?php
// Pengaturan email Sintverse (untuk kode 2FA dan lupa kata sandi).
//
// driver:
//   'log'  = email TIDAK dikirim. Isinya dicatat di storage/email_log.txt.
//            Dipakai untuk pengembangan lokal (XAMPP).
//   'smtp' = email dikirim sungguhan lewat SMTP. Isi bagian 'smtp' di bawah.
//
// Untuk Gmail: aktifkan verifikasi 2 langkah, lalu buat "App Password" (bukan sandi akun biasa).
return [
  'driver'   => 'log',
  'pengirim' => [
    'email' => 'no-reply@sintverse.com',   // untuk Gmail, isi dengan alamat Gmail yang dipakai di 'username'
    'nama'  => 'Sintverse',
  ],
  'smtp' => [
    'host'     => 'smtp.gmail.com',
    'port'     => 587,
    'enkripsi' => 'tls',                  // 'tls' untuk port 587, 'ssl' untuk port 465
    'username' => '',
    'password' => '',                     // App Password
  ],
];
