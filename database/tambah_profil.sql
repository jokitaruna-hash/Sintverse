-- Migrasi Fitur Halaman Profil User Sintverse
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
-- Jalankan SATU kali.
USE sintverse_db;

ALTER TABLE users
  ADD COLUMN username    VARCHAR(50) NULL UNIQUE AFTER nama,
  ADD COLUMN telepon     VARCHAR(25) NULL AFTER email,
  ADD COLUMN alamat      TEXT NULL AFTER telepon,
  ADD COLUMN bio         VARCHAR(255) NULL AFTER alamat,
  ADD COLUMN avatar      VARCHAR(255) NULL AFTER bio,
  ADD COLUMN two_factor  TINYINT(1) NOT NULL DEFAULT 0 AFTER avatar,
  ADD COLUMN notif_email TINYINT(1) NOT NULL DEFAULT 1 AFTER two_factor,
  ADD COLUMN notif_push  TINYINT(1) NOT NULL DEFAULT 1 AFTER notif_email,
  ADD COLUMN tema        ENUM('light','dark') NOT NULL DEFAULT 'light' AFTER notif_push;
