<?php
// Pengaturan database & pengiriman email Sintverse (dibaca oleh config/koneksi.php)
return [
  'host'    => 'localhost',
  'user'    => 'root',
  'pass'    => '',
  'db'      => 'sintverse_db',
  'charset' => 'utf8mb4',
  'mail'    => [
    'from_email' => 'jokitaruna@gmail.com',
    'from_name'  => 'Sintverse Store',
  ],
];
