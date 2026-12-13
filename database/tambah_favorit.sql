-- Migrasi Fitur Favorit Per Akun User Sintverse
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
USE sintverse_db;

CREATE TABLE IF NOT EXISTS favorit_user (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_user     INT NOT NULL,
  id_produk   INT NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_favorit_user_produk (id_user, id_produk),
  CONSTRAINT fk_fav_user   FOREIGN KEY (id_user)   REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_fav_produk FOREIGN KEY (id_produk) REFERENCES produk(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
