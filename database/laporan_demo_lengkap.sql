/* DATA DEMO LENGKAP (OPSIONAL) - untuk mencoba semua laporan dan fitur reward.
   BISA DIJALANKAN SENDIRI: tabel yang dibutuhkan dibuat otomatis dan seluruh data pendukung
   (sales, pembeli, merek, kategori, kendaraan) ikut dibuat dengan id 9000-an,
   jadi TIDAK bergantung pada isi tabel lain dan tidak bentrok dengan data asli.
   Syarat: user dengan id 3 (role sales) dan id 4 (role pembeli) ada. Itu bawaan awal aplikasi.
   Tanggal dibuat RELATIF terhadap hari ini (NOW()), jadi selalu jatuh di 3 bulan / 1 tahun terakhir.
   Aman dijalankan ulang (INSERT IGNORE). Untuk menghapus data demo: jalankan laporan_demo_hapus.sql.
   Akun demo (kata sandi: demo123): demo.rina@titipgarasi.com (sales), demo.budi@titipgarasi.com dan demo.citra@titipgarasi.com (pembeli). */

CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sales_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `check_in` datetime NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sales_day` (`sales_id`,`work_date`),
  KEY `idx_work_date` (`work_date`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* Review customer atas transaksi yang sudah selesai (satu review per transaksi) */
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `sales_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_transaction` (`transaction_id`),
  KEY `idx_sales_date` (`sales_id`,`created_at`),
  KEY `buyer_id` (`buyer_id`),
  CONSTRAINT `reviews_chk_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* Akun demo: 1 sales (Rina Marlina) dan 2 pembeli */
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `is_kyc_verified`, `is_banned`, `ban_reason`, `created_at`) VALUES
(9001, 'Rina Marlina', 'demo.rina@titipgarasi.com', '$2y$10$DCzZx7eSlnv9.yJG5rg7IObrt2E8coPXfzSx32K4/iPvoJVGL29lm', '081300009001', 'sales', 1, 0, NULL, NOW() - INTERVAL 125 DAY),
(9101, 'Budi Santoso', 'demo.budi@titipgarasi.com', '$2y$10$DCzZx7eSlnv9.yJG5rg7IObrt2E8coPXfzSx32K4/iPvoJVGL29lm', '081300009101', 'pembeli', 1, 0, NULL, NOW() - INTERVAL 125 DAY),
(9102, 'Citra Lestari', 'demo.citra@titipgarasi.com', '$2y$10$DCzZx7eSlnv9.yJG5rg7IObrt2E8coPXfzSx32K4/iPvoJVGL29lm', '081300009102', 'pembeli', 1, 0, NULL, NOW() - INTERVAL 125 DAY);

/* Kategori & merek demo (id 9000-an) */
INSERT IGNORE INTO `categories` (`id`, `name`, `type`) VALUES (9001, 'Demo Mobil', 'mobil');
INSERT IGNORE INTO `brands` (`id`, `name`, `category_id`) VALUES
(9001, 'Toyota', 9001),
(9002, 'Honda', 9001),
(9003, 'Mitsubishi', 9001),
(9004, 'Daihatsu', 9001),
(9005, 'Hyundai', 9001),
(9006, 'Suzuki', 9001);

/* Kendaraan demo: id 9001-9022 (satu unit per transaksi). Unit terjual/dibayar berstatus terjual. */
INSERT IGNORE INTO `vehicles` (`id`, `seller_id`, `category_id`, `brand_id`, `model`, `year`, `price`, `condition_status`, `location`, `status`, `description`) VALUES
(9001, 3, 9001, 9001, 'Fortuner 2.4 VRZ 4x2 AT', 2019, 385000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9002, 3, 9001, 9001, 'Raize 1.0 Turbo GR Sport CVT', 2020, 205000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9003, 3, 9001, 9001, 'Veloz Q CVT', 2021, 240000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9004, 3, 9001, 9002, 'HR-V 1.5 E CVT', 2022, 260000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9005, 3, 9001, 9001, 'Calya 1.2 G MT', 2018, 110000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9006, 3, 9001, 9006, 'XL7 Beta AT', 2019, 185000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9007, 3, 9001, 9004, 'Rocky 1.0 Turbo X CVT', 2020, 197000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9008, 3, 9001, 9005, 'Creta Prime 1.5 IVT', 2021, 275000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9009, 3, 9001, 9001, 'Kijang Innova 2.4 G Diesel MT', 2022, 295000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9010, 9001, 9001, 9002, 'Civic Turbo 1.5 AT', 2018, 293000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9011, 9001, 9001, 9002, 'City 1.5 E CVT', 2019, 175000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9012, 9001, 9001, 9001, 'Yaris TRD Sportivo CVT', 2020, 175000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9013, 9001, 9001, 9003, 'Triton Exceed 4x4 AT', 2021, 295000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9014, 9001, 9001, 9001, 'Agya 1.2 TRD AT', 2022, 111000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9015, 9001, 9001, 9002, 'Jazz RS CVT', 2018, 195000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9016, 9001, 9001, 9001, 'Camry 2.5 V AT', 2019, 257000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9017, 9001, 9001, 9004, 'Ayla 1.2 R MT', 2020, 91000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9018, 9001, 9001, 9001, 'Hilux Double Cabin 2.4 G 4x4 MT', 2021, 345000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9019, 9001, 9001, 9002, 'Brio RS CVT', 2022, 155000000.00, 'bekas', 'Jakarta', 'terjual', 'Unit demo laporan.'),
(9020, 3, 9001, 9004, 'Terios R Deluxe AT', 2018, 175000000.00, 'bekas', 'Jakarta', 'pending', 'Unit demo laporan.'),
(9021, 9001, 9001, 9005, 'Stargazer Prime IVT', 2019, 235000000.00, 'bekas', 'Jakarta', 'active', 'Unit demo laporan.'),
(9022, 9001, 9001, 9002, 'Accord 2.4 VTi-L AT', 2020, 173000000.00, 'bekas', 'Jakarta', 'pending', 'Unit demo laporan.');

/* Transaksi demo id 9001-9022: 17 completed, 2 paid, 2 pending, 1 cancelled (pending/cancelled tidak dihitung laporan). */
INSERT IGNORE INTO `transactions` (`id`, `buyer_id`, `vehicle_id`, `amount`, `status`, `payment_method`, `transaction_date`, `completed_at`) VALUES
(9001, 4, 9001, 380000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 18 DAY),
(9002, 9101, 9002, 200000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 43 DAY),
(9003, 9102, 9003, 235000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 70 DAY, NOW() - INTERVAL 68 DAY),
(9004, 4, 9004, 255000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 100 DAY, NOW() - INTERVAL 98 DAY),
(9005, 9101, 9005, 105000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 150 DAY, NOW() - INTERVAL 148 DAY),
(9006, 9102, 9006, 180000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 200 DAY, NOW() - INTERVAL 198 DAY),
(9007, 4, 9007, 192000000.00, 'paid', 'Transfer Bank BCA', NOW() - INTERVAL 8 DAY, NULL),
(9008, 9101, 9008, 270000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 260 DAY, NOW() - INTERVAL 258 DAY),
(9009, 9102, 9009, 290000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 310 DAY, NOW() - INTERVAL 308 DAY),
(9010, 9101, 9010, 288000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 13 DAY),
(9011, 9102, 9011, 170000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 33 DAY),
(9012, 4, 9012, 170000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 60 DAY, NOW() - INTERVAL 58 DAY),
(9013, 9101, 9013, 290000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 85 DAY, NOW() - INTERVAL 83 DAY),
(9014, 9102, 9014, 106000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 120 DAY, NOW() - INTERVAL 118 DAY),
(9015, 4, 9015, 190000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 175 DAY, NOW() - INTERVAL 173 DAY),
(9016, 9101, 9016, 252000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 230 DAY, NOW() - INTERVAL 228 DAY),
(9017, 9102, 9017, 86000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 280 DAY, NOW() - INTERVAL 278 DAY),
(9018, 4, 9018, 340000000.00, 'completed', 'Transfer Bank BCA', NOW() - INTERVAL 330 DAY, NOW() - INTERVAL 328 DAY),
(9019, 9101, 9019, 150000000.00, 'paid', 'Transfer Bank BCA', NOW() - INTERVAL 5 DAY, NULL),
(9020, 4, 9020, 170000000.00, 'pending', NULL, NOW() - INTERVAL 3 DAY, NULL),
(9021, 9102, 9021, 230000000.00, 'cancelled', NULL, NOW() - INTERVAL 12 DAY, NULL),
(9022, 9102, 9022, 168000000.00, 'pending', NULL, NOW() - INTERVAL 2 DAY, NULL);

/* Review customer untuk transaksi selesai (9005 dan 9014 sengaja tanpa review). */
INSERT IGNORE INTO `reviews` (`transaction_id`, `buyer_id`, `sales_id`, `rating`, `comment`, `created_at`) VALUES
(9001, 4, 3, 5, 'Sales sangat membantu dan jujur soal kondisi unit.', NOW() - INTERVAL 17 DAY),
(9002, 9101, 3, 4, 'Proses cepat, unit sesuai foto.', NOW() - INTERVAL 42 DAY),
(9003, 9102, 3, 5, 'Ramah, nego mudah, surat-surat lengkap.', NOW() - INTERVAL 67 DAY),
(9004, 4, 3, 4, 'Pelayanan baik, hanya antar jemput unit agak telat.', NOW() - INTERVAL 97 DAY),
(9006, 9102, 3, 5, 'Sangat puas, responsif lewat chat.', NOW() - INTERVAL 197 DAY),
(9008, 9101, 3, 4, 'Unit terawat, harga wajar.', NOW() - INTERVAL 257 DAY),
(9009, 9102, 3, 5, 'Rekomendasi! Balik nama dibantu sampai selesai.', NOW() - INTERVAL 307 DAY),
(9010, 9101, 9001, 4, 'Respon cepat dan informatif.', NOW() - INTERVAL 12 DAY),
(9011, 9102, 9001, 3, 'Unit bagus tapi administrasi agak lama.', NOW() - INTERVAL 32 DAY),
(9012, 4, 9001, 4, 'Sesuai harapan.', NOW() - INTERVAL 57 DAY),
(9013, 9101, 9001, 5, 'Penjelasan unit detail, tidak memaksa.', NOW() - INTERVAL 82 DAY),
(9015, 4, 9001, 3, 'Cukup baik, follow up kurang cepat.', NOW() - INTERVAL 172 DAY),
(9016, 9101, 9001, 4, 'Pelayanan ramah dan profesional.', NOW() - INTERVAL 227 DAY),
(9017, 9102, 9001, 3, 'Biasa saja, unit sesuai deskripsi.', NOW() - INTERVAL 277 DAY),
(9018, 4, 9001, 4, 'Transaksi lancar.', NOW() - INTERVAL 327 DAY);

/* Presensi demo: hari kerja (Sen-Jum) 120 hari terakhir. Sales id 3 hadir sekitar 90%, sales lain sekitar 70%. */
INSERT IGNORE INTO `attendance` (`sales_id`, `work_date`, `check_in`, `note`)
SELECT u.id, d.dt,
       TIMESTAMP(d.dt, SEC_TO_TIME(7*3600 + 1800 + ((u.id*37 + DAYOFYEAR(d.dt)*13) % 3600))), 'demo'
FROM (
  WITH RECURSIVE d AS (
    SELECT CURDATE() - INTERVAL 120 DAY AS dt
    UNION ALL
    SELECT dt + INTERVAL 1 DAY FROM d WHERE dt < CURDATE() - INTERVAL 1 DAY
  ) SELECT dt FROM d
) d
JOIN `users` u ON u.id IN (3, 9001)
WHERE WEEKDAY(d.dt) < 5
  AND (DAYOFYEAR(d.dt) * 7) % 10 < IF(u.id = 3, 9, 7);
