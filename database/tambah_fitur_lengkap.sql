-- Migrasi Fitur Lengkap Sintverse (Rating & Ulasan Produk + Lupa Kata Sandi)
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
-- Cukup dijalankan SATU kali.
USE sintverse_db;

CREATE TABLE IF NOT EXISTS ulasan_produk (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_produk   INT NOT NULL,
  id_user     INT NOT NULL,
  id_pesanan  INT NOT NULL,
  rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  komentar    TEXT NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ulasan_item (id_pesanan, id_produk, id_user),
  KEY idx_ulasan_produk (id_produk),
  CONSTRAINT fk_ulasan_produk  FOREIGN KEY (id_produk)  REFERENCES produk(id)  ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_user    FOREIGN KEY (id_user)    REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reset_sandi (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(150) NOT NULL,
  token_hash  VARCHAR(64) NOT NULL,
  kedaluwarsa DATETIME NOT NULL,
  dipakai     TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reset_email (email),
  KEY idx_reset_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
