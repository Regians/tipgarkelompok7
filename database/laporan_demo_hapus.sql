/* Menghapus SEMUA data demo dari laporan_demo_lengkap.sql (hanya id 9000-an dan presensi bercatatan 'demo').
   Data asli Anda tidak tersentuh. */
DELETE FROM `reviews` WHERE `transaction_id` BETWEEN 9001 AND 9022;
DELETE FROM `transactions` WHERE `id` BETWEEN 9001 AND 9022;
DELETE FROM `attendance` WHERE `note` = 'demo';
DELETE FROM `vehicles` WHERE `id` BETWEEN 9001 AND 9022;
DELETE FROM `brands` WHERE `id` BETWEEN 9001 AND 9006;
DELETE FROM `categories` WHERE `id` = 9001;
DELETE FROM `users` WHERE `id` IN (9001, 9101, 9102);
