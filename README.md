# SINTVERSE — Platform E-Commerce Fashion (PHP Native & MySQL InnoDB)

**Sintverse** adalah aplikasi web e-commerce fashion full-stack berbasis **PHP Native Modular** dan **MySQL (InnoDB)** dengan fitur transaksi end-to-end, pelacakan pesanan, manajemen retur, layanan customer service, serta panel admin terpadu.

## Fitur Utama
- **Storefront Modern:** Hero Carousel 3 slide (Promo 12.12 klik-untuk-salin, Free Shipping, Flash Sale dengan countdown live), filter segmen Pria/Wanita/Anak, pencarian produk, wishlist per akun, dan Light/Dark Mode.
- **Detail Produk:** Galeri multi-foto, Panduan Ukuran (*Size Guide*) interaktif, pengatur kuantitas tervalidasi stok, serta Rating & Ulasan terverifikasi (khusus pembeli asli).
- **Checkout & Pembayaran:** Promo berlapis (*Beli 2 Extra Diskon 30%* + Voucher + Gratis Ongkir ≥ Rp500.000), pilihan metode **DANA, Bank BRI, dan QRIS**, kalkulasi ulang harga di server, serta transaksi database ACID (`SELECT ... FOR UPDATE`) untuk mencegah *overselling*.
- **Pelacakan Pesanan & Purna Jual:** Timeline Order Tracking 5 tahap, pembatalan langsung sebelum bayar (stok kembali otomatis), terima otomatis setelah 7 hari dikirim, pengajuan retur barang, dan tiket Customer Service.
- **Keamanan Berlapis:** `password_hash()` (bcrypt), 2FA Email OTP 6 digit, Rate Limiting login, `session_regenerate_id(true)`, Prepared Statements (anti SQL Injection), sanitasi XSS, CSRF Token (`hash_equals`), dan proxy file privat anti-IDOR (`lihat_bukti.php` + `.htaccess`).
- **Panel Admin (`admin/`):** Dashboard, notifikasi real-time di sidebar, manajemen Produk, Kategori, Voucher, Pesanan, Retur, Layanan CS, Pelanggan, dan Laporan Omzet.

## Cara Menjalankan di Lokal (XAMPP)
1. Salin folder proyek ke `C:\xampp\htdocs\sintverse`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Import file SQL di folder `database/` melalui phpMyAdmin (dimulai dari `sintverse_db.sql` lalu file migrasi `tambah_*.sql`).
4. Sesuaikan pengaturan koneksi di `config/database.php` jika diperlukan.
5. Buka `http://localhost/sintverse/` di browser.
