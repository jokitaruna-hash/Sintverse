-- Menambahkan kolom model_3d pada tabel produk
-- Digunakan untuk menyimpan file 3D pakaian (.glb) untuk 3D Viewer 360 & 3D Live AR Try-On.

ALTER TABLE produk
  ADD COLUMN model_3d VARCHAR(255) NOT NULL DEFAULT '' AFTER foto_tryon;
