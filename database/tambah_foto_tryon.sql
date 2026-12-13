-- Menambahkan kolom foto_tryon pada tabel produk
-- Digunakan untuk menyimpan gambar baju khusus Virtual Try-On (PNG tanpa model)
-- agar foto katalog tetap bisa memakai foto model.

ALTER TABLE produk
  ADD COLUMN foto_tryon VARCHAR(255) NOT NULL DEFAULT '' AFTER gambar;
