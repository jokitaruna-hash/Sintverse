-- Migrasi Fitur Voucher Diskon saat Checkout Sintverse
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
-- Jalankan SATU kali.
USE sintverse_db;

CREATE TABLE IF NOT EXISTS voucher (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  kode           VARCHAR(40) NOT NULL UNIQUE,
  deskripsi      VARCHAR(150) NOT NULL DEFAULT '',
  tipe           ENUM('persen','nominal') NOT NULL DEFAULT 'persen',
  nilai          INT NOT NULL,                   -- persen (misal 12) atau nominal rupiah (misal 25000)
  maks_diskon    INT NOT NULL DEFAULT 0,         -- 0 = tanpa batas maksimum
  min_belanja    INT NOT NULL DEFAULT 0,         -- minimal subtotal belanja
  kuota          INT NOT NULL DEFAULT 0,         -- 0 = kuota tidak terbatas
  terpakai       INT NOT NULL DEFAULT 0,
  aktif          TINYINT(1) NOT NULL DEFAULT 1,
  berlaku_sampai DATETIME NULL,
  dibuat_pada    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tambah kolom voucher di tabel pesanan
ALTER TABLE pesanan
  ADD COLUMN kode_voucher   VARCHAR(40) NULL AFTER ongkir,
  ADD COLUMN diskon_voucher INT NOT NULL DEFAULT 0 AFTER kode_voucher;

-- Data awal voucher sesuai Banner 12.12 Exclusive Promo di index.php
INSERT IGNORE INTO voucher (kode, deskripsi, tipe, nilai, maks_diskon, min_belanja, kuota, aktif, berlaku_sampai) VALUES
('SINTBOS',    'Diskon 12% Promo 12.12',                     'persen', 12, 0,      0,      100, 1, '2026-12-31 23:59:59'),
('DUABELAS12', 'Diskon 12% Edisi 12.12',                     'persen', 12, 0,      0,      100, 1, '2026-12-31 23:59:59'),
('BELIBANYAK', 'Diskon 15% maks. Rp120.000 (min. Rp300rb)',  'persen', 15, 120000, 300000, 100, 1, '2026-12-31 23:59:59'),
('SINTVERSE',  'Diskon 12% Member Sintverse',                'persen', 12, 0,      0,      100, 1, '2026-12-31 23:59:59');
