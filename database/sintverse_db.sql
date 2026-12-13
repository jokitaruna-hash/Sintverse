-- =====================================================================
-- DATABASE SINTVERSE  (instalasi baru)
-- Cara pakai: phpMyAdmin > tab Import > pilih file ini > Go
--
-- PERHATIAN: file ini MENGHAPUS lalu membuat ulang semua tabel.
-- Akun dan data lama di tabel-tabel ini akan hilang.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sintverse_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sintverse_db;

-- Hapus tabel lama (urutan dibalik karena ada relasi)
DROP TABLE IF EXISTS cs_pesan;
DROP TABLE IF EXISTS cs_tiket;
DROP TABLE IF EXISTS detail_pesanan;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 1. users : akun pelanggan dan admin (dipakai login.php & register.php)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,              -- hasil password_hash()
  role        ENUM('user','admin') NOT NULL DEFAULT 'user',
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. kategori : kelompok produk (dipakai form produk admin)
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. produk : katalog baju
--    untuk = halaman menu tempat produk tampil (PRIA / WANITA / ANAK)
-- ---------------------------------------------------------------------
CREATE TABLE produk (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nama         VARCHAR(150) NOT NULL,
  deskripsi    TEXT,
  harga        INT NOT NULL,                      -- harga setelah diskon
  harga_asli   INT NOT NULL,                      -- harga sebelum diskon
  stok         INT NOT NULL DEFAULT 0,
  jumlah_warna INT NOT NULL DEFAULT 1,
  gambar       VARCHAR(255),
  foto_tambahan TEXT NULL,                        -- nama file foto lain, dipisah koma (maks. 4)
  foto_ai      TINYINT(1) NOT NULL DEFAULT 0,     -- 1 = foto model dibuat dengan AI (tampil label)
  video_tiktok VARCHAR(300) NULL,                 -- alamat video TikTok lengkap
  link_tiktok  VARCHAR(600) NULL,                 -- link afiliasi TikTok Shop (kalau diisi: beli di TikTok)
  untuk        ENUM('pria','wanita','unisex','anak') NOT NULL DEFAULT 'unisex',
  id_kategori  INT NULL,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. pesanan : satu baris = satu transaksi pelanggan
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  total   INT NOT NULL,                           -- sudah termasuk ongkir
  ongkir  INT NOT NULL DEFAULT 0,
  alamat  TEXT NOT NULL,
  metode_bayar  VARCHAR(30) NULL,                 -- kunci metode di config/pembayaran.php
  status_bayar  ENUM('belum','menunggu_verifikasi','lunas','ditolak') NOT NULL DEFAULT 'belum',
  bukti_bayar   VARCHAR(255) NULL,                -- nama file bukti di uploads/bukti/
  catatan_bayar VARCHAR(255) NULL,                -- alasan admin menolak bukti
  dibayar_pada  DATETIME NULL,
  no_resi       VARCHAR(60) NULL,
  dibatalkan_alasan VARCHAR(255) NULL,
  status  ENUM('menunggu_pembayaran','diproses','dikirim','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  tanggal TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pesanan_user FOREIGN KEY (id_user)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. detail_pesanan : isi (barang) di dalam setiap pesanan
-- ---------------------------------------------------------------------
CREATE TABLE detail_pesanan (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL,
  id_produk  INT NOT NULL,
  jumlah     INT NOT NULL,
  ukuran     VARCHAR(10),
  harga      INT NOT NULL,                        -- harga satuan saat dibeli
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES pesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
    REFERENCES produk(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. cs_tiket + cs_pesan : customer service (percakapan pembeli dan admin)
-- ---------------------------------------------------------------------
CREATE TABLE cs_tiket (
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

CREATE TABLE cs_pesan (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_tiket    INT NOT NULL,
  pengirim    ENUM('user','admin') NOT NULL,
  id_pengirim INT NOT NULL,
  isi         TEXT NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cs_pesan_tiket FOREIGN KEY (id_tiket) REFERENCES cs_tiket(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DATA AWAL
-- =====================================================================

-- Akun demo (GANTI password ini sebelum dipakai sungguhan)
--   admin@sintverse.com  / admin123  (admin)
--   user@sintverse.com   / user123   (pelanggan)
INSERT INTO users (nama, email, password, role) VALUES
('Admin Sintverse', 'admin@sintverse.com', '$2y$10$YZB8kkn/qWl/HYxPHdA52.2ftU2ztHxqQQulc0wcveG9RC.bjoiRC', 'admin'),
('Pelanggan Demo',  'user@sintverse.com',  '$2y$10$AUAc3aXOoKdQbb5QuGxj7.9E6WLWjeICGMMsHm3Eiglmllgsrrmgq', 'user');

INSERT INTO kategori (nama_kategori) VALUES
('Pria Streetwear'), ('Hoodie Unisex'), ('Jaket Unisex'), ('Jaket Pria'),
('Wanita Basic'), ('Wanita Denim'), ('Aksesori'), ('Anak');

-- Produk (sama dengan isi data_produk.php)
INSERT INTO produk (nama, deskripsi, harga, harga_asli, stok, jumlah_warna, gambar, untuk, id_kategori) VALUES
('Kaos Oversized Hitam',  'Kaos katun tebal potongan oversized.',     150000, 200000, 50, 5, 'tee-black.jpg',      'pria',   (SELECT id FROM kategori WHERE nama_kategori = 'Pria Streetwear')),
('Hoodie Boxy Krem',      'Hoodie fleece nyaman potongan boxy.',      315000, 450000, 30, 4, 'hoodie-sand.jpg',    'unisex', (SELECT id FROM kategori WHERE nama_kategori = 'Hoodie Unisex')),
('Celana Cargo Hijau',    'Celana cargo banyak saku.',                280000, 350000, 25, 3, 'cargo-olive.jpg',    'pria',   (SELECT id FROM kategori WHERE nama_kategori = 'Pria Streetwear')),
('Jaket Track Navy',      'Jaket track ringan untuk harian.',         405000, 450000, 20, 6, 'jacket-navy.jpg',    'unisex', (SELECT id FROM kategori WHERE nama_kategori = 'Jaket Unisex')),
('Kaos Crop Putih Polos', 'Kaos crop basic bahan adem.',              119000, 170000, 40, 8, 'crop-white.jpg',     'wanita', (SELECT id FROM kategori WHERE nama_kategori = 'Wanita Basic')),
('Jeans Wide Washed',     'Jeans wide leg warna washed.',             349000, 499000, 15, 2, 'jeans-washed.jpg',   'wanita', (SELECT id FROM kategori WHERE nama_kategori = 'Wanita Denim')),
('Topi Sintverse',        'Topi dengan logo bordir Sintverse.',        99000, 110000, 60, 7, 'cap.jpg',            'unisex', (SELECT id FROM kategori WHERE nama_kategori = 'Aksesori')),
('Jaket Windbreaker Abu', 'Windbreaker tahan angin dan gerimis.',     385000, 550000,  8, 3, 'windbreaker.jpg',    'pria',   (SELECT id FROM kategori WHERE nama_kategori = 'Jaket Pria')),
('Kaos Anak Dino',        'Kaos anak motif dinosaurus, bahan lembut.', 89000, 120000, 35, 4, 'kaos-anak.jpg',      'anak',   (SELECT id FROM kategori WHERE nama_kategori = 'Anak')),
('Hoodie Anak Mini',      'Hoodie anak hangat dan ringan.',           159000, 220000,  6, 3, 'hoodie-anak.jpg',    'anak',   (SELECT id FROM kategori WHERE nama_kategori = 'Anak'));

-- Contoh pesanan, supaya halaman Pesanan & Dashboard admin tidak kosong
INSERT INTO pesanan (id_user, total, alamat, status, status_bayar, metode_bayar) VALUES
((SELECT id FROM users WHERE email = 'user@sintverse.com'), 465000, 'Jl. Contoh No. 12, Palembang, Sumatera Selatan', 'diproses', 'lunas', 'bca'),
((SELECT id FROM users WHERE email = 'user@sintverse.com'), 349000, 'Jl. Contoh No. 12, Palembang, Sumatera Selatan', 'dikirim', 'lunas', 'bca');

INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, ukuran, harga) VALUES
((SELECT MIN(id) FROM pesanan), (SELECT id FROM produk WHERE nama = 'Kaos Oversized Hitam'), 1, 'L', 150000),
((SELECT MIN(id) FROM pesanan), (SELECT id FROM produk WHERE nama = 'Hoodie Boxy Krem'),     1, 'M', 315000),
((SELECT MAX(id) FROM pesanan), (SELECT id FROM produk WHERE nama = 'Jeans Wide Washed'),    1, '30', 349000);
