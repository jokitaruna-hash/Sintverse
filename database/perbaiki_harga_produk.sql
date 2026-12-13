-- Perbaiki harga produk yang kurang satu angka 0 (misal 15000 -> 150000)
-- Cara pakai: phpMyAdmin > pilih database sintverse_db > tab SQL > tempel/import > Go.
-- Cukup dijalankan SATU kali.
USE sintverse_db;

UPDATE produk
SET harga = harga * 10
WHERE harga > 0 AND harga < 50000;

UPDATE produk
SET harga_asli = harga_asli * 10
WHERE harga_asli > 0 AND harga_asli < 50000;
