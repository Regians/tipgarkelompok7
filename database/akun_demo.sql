/* Akun contoh untuk mencoba aplikasi. Kata sandi semua akun: demo123
   Ganti / hapus sebelum dipakai di server publik. Jalankan SETELAH schema.sql. */
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `is_kyc_verified`, `is_banned`, `ban_reason`) VALUES
(1, 'Administrator', 'admin@titipgarasi.com',   '$2y$10$U32CEyRvUwobyveK7Qlmg.QVNuMot/2KBN9ujontG4o2BuJYUtcyu', '080000000001', 'admin',   1, 0, NULL),
(2, 'Owner',         'owner@titipgarasi.com',   '$2y$10$U32CEyRvUwobyveK7Qlmg.QVNuMot/2KBN9ujontG4o2BuJYUtcyu', '080000000002', 'owner',   1, 0, NULL),
(3, 'Sales',         'sales@titipgarasi.com',   '$2y$10$U32CEyRvUwobyveK7Qlmg.QVNuMot/2KBN9ujontG4o2BuJYUtcyu', '080000000003', 'sales',   1, 0, NULL),
(4, 'Aminah',        'pembeli@titipgarasi.com', '$2y$10$U32CEyRvUwobyveK7Qlmg.QVNuMot/2KBN9ujontG4o2BuJYUtcyu', '080000000004', 'pembeli', 1, 0, NULL);
