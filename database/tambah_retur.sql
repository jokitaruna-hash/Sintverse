-- Fitur retur barang (tukar barang / pengembalian dana).
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel > Go.
-- Jalankan SETELAH tambah_pembayaran_cs.sql. Cukup SATU kali.
USE sintverse_db;

CREATE TABLE IF NOT EXISTS retur_pesanan (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id        INT NOT NULL,
  user_id           INT NOT NULL,
  alasan            ENUM('Barang tidak sesuai','Barang rusak/cacat','Salah ukuran/warna','Jumlah kurang') NOT NULL,
  solusi            ENUM('tukar_barang','pengembalian_dana') NOT NULL,
  deskripsi         TEXT NOT NULL,
  bukti_foto        VARCHAR(255) NOT NULL,
  status            ENUM('menunggu','disetujui','ditolak','barang_dikirim_balik','selesai') NOT NULL DEFAULT 'menunggu',
  resi_retur        VARCHAR(60) NULL,
  catatan_admin     TEXT NULL,
  stok_dikembalikan TINYINT(1) NOT NULL DEFAULT 0,   -- 1 kalau stok sudah ditambah lagi saat retur selesai
  dibuat_pada       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_retur_pesanan (pesanan_id),            -- satu pesanan hanya boleh satu pengajuan retur
  KEY idx_retur_status (status),
  KEY idx_retur_user (user_id),
  CONSTRAINT fk_retur_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_retur_user    FOREIGN KEY (user_id)    REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
