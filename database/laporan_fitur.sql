/* Migrasi fitur laporan JUAL BELI & reward marketing */
/* Jalankan SEKALI di database titipgarasi_db (phpMyAdmin > SQL). */
/* Aman dijalankan ulang (IF NOT EXISTS). */

/* Presensi harian sales (satu check-in per sales per hari) */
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
