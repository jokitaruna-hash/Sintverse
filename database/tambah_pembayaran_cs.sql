-- Fitur pembayaran, verifikasi admin, riwayat pesanan, dan customer service (CS).
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
-- Cukup dijalankan SATU kali. (Kalau memakai sintverse_db.sql terbaru, ini sudah termasuk.)
USE sintverse_db;

ALTER TABLE pesanan
  MODIFY status ENUM('menunggu_pembayaran','diproses','dikirim','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  ADD COLUMN ongkir INT NOT NULL DEFAULT 0 AFTER total,
  ADD COLUMN metode_bayar VARCHAR(30) NULL AFTER alamat,
  ADD COLUMN status_bayar ENUM('belum','menunggu_verifikasi','lunas','ditolak') NOT NULL DEFAULT 'belum' AFTER metode_bayar,
  ADD COLUMN bukti_bayar VARCHAR(255) NULL AFTER status_bayar,
  ADD COLUMN catatan_bayar VARCHAR(255) NULL AFTER bukti_bayar,
  ADD COLUMN dibayar_pada DATETIME NULL AFTER catatan_bayar,
  ADD COLUMN no_resi VARCHAR(60) NULL AFTER dibayar_pada,
  ADD COLUMN dibatalkan_alasan VARCHAR(255) NULL AFTER no_resi;

-- Pesanan lama (sebelum fitur ini) dianggap sudah lunas
UPDATE pesanan SET status_bayar = 'lunas' WHERE status IN ('diproses','dikirim','selesai');

CREATE TABLE IF NOT EXISTS cs_tiket (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  id_user         INT NOT NULL,
  id_pesanan      INT NULL,
  subjek          VARCHAR(120) NOT NULL,
  status          ENUM('terbuka','dijawab','ditutup') NOT NULL DEFAULT 'terbuka',
  dibaca_user     TINYINT(1) NOT NULL DEFAULT 1,
  dibaca_admin    TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cs_tiket_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cs_pesan (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_tiket    INT NOT NULL,
  pengirim    ENUM('user','admin') NOT NULL,
  id_pengirim INT NOT NULL,
  isi         TEXT NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cs_pesan_tiket FOREIGN KEY (id_tiket) REFERENCES cs_tiket(id) ON DELETE CASCADE
) ENGINE=InnoDB;
