-- Jalankan sekali sebagai root (phpMyAdmin > SQL).
-- GANTI sandi di bawah, lalu samakan dengan config/database.php.
CREATE USER IF NOT EXISTS 'sintverse_app'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_SANDI_KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP ON sintverse_db.* TO 'sintverse_app'@'localhost';
FLUSH PRIVILEGES;
