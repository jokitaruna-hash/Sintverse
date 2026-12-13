<?php
// Pengaturan pembayaran Sintverse.
// Hanya metode DANA, Bank BRI, dan QRIS yang aktif sesuai kebutuhan toko.
return [
  // Batas waktu pembayaran (menit). Lewat dari ini, pesanan dibatalkan otomatis dan stok dikembalikan.
  'batas_menit' => 30,

  'metode' => [
    'dana' => [
      'nama'      => 'DANA',
      'label'     => 'E-Wallet DANA',
      'rekening'  => '081271544113',
      'atas_nama' => 'RITA WATI',
      'tipe'      => 'ewallet',
    ],
    'bri' => [
      'nama'      => 'Bank BRI',
      'label'     => 'Transfer Bank BRI',
      'rekening'  => '805301010660506',
      'atas_nama' => 'MUHAMAD TARUNA PUTRA',
      'tipe'      => 'bank',
    ],
    'qris' => [
      'nama'      => 'QRIS',
      'label'     => 'QRIS (DANA / BRI / Semua E-Wallet)',
      'rekening'  => 'NMID: ID1026000012458',
      'atas_nama' => 'SINTVERSE DIGITAL UNIVERSE',
      'tipe'      => 'qris',
    ],
  ],
];
