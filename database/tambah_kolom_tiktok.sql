-- Tambah kolom foto tambahan, label AI, video TikTok, dan link afiliasi ke tabel produk.
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go
-- Cukup dijalankan SATU kali. (Kalau memakai sintverse_db.sql terbaru, kolomnya sudah ada.)
USE sintverse_db;

ALTER TABLE produk
  ADD COLUMN foto_tambahan TEXT NULL AFTER gambar,
  ADD COLUMN foto_ai TINYINT(1) NOT NULL DEFAULT 0 AFTER foto_tambahan,
  ADD COLUMN video_tiktok VARCHAR(300) NULL AFTER foto_ai,
  ADD COLUMN link_tiktok VARCHAR(600) NULL AFTER video_tiktok;
