<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/app.php';

// ---------------------------------------------------------------
// Pengaturan database. Dipilih otomatis berdasarkan alamat yang diakses:
//   - localhost / 127.0.0.1 (XAMPP)  -> pengaturan LOKAL
//   - domain lain (hosting online)   -> pengaturan HOSTING dari config/credentials.php
// ---------------------------------------------------------------
$httpHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
$isLocal = in_array($httpHost, ['localhost', '127.0.0.1', '::1', '[::1]'], true) || substr($httpHost, -6) === '.local';

if ($isLocal) {
    $host     = '127.0.0.1';
    $username = 'root';
    $password = ''; // Sesuaikan dengan password database lokal Anda
    $database = 'titipgarasi_db';
    $port     = 3306;
} else {
    // Hosting online: data diambil dari config/credentials.php (tidak ikut ke GitHub).
    // Salin config/credentials.example.php menjadi config/credentials.php lalu isi datanya.
    $credFile = __DIR__ . '/credentials.php';
    if (!is_file($credFile)) {
        http_response_code(500);
        die("Konfigurasi database belum dibuat (config/credentials.php).");
    }
    $cred     = require $credFile;
    $host     = $cred['host'];
    $username = $cred['username'];
    $password = $cred['password'];
    $database = $cred['database'];
    $port     = (int)($cred['port'] ?? 3306);
}

try {
    $conn = @new mysqli($host, $username, $password, $database, $port); // @ = jangan tampilkan warning bawaan PHP
} catch (Throwable $e) {
    http_response_code(500);
    // Di lokal tampilkan detail error; di hosting cukup pesan umum (jangan bocorkan info server).
    die($isLocal ? "Koneksi database gagal: " . htmlspecialchars($e->getMessage()) : "Koneksi database gagal. Silakan coba lagi nanti.");
}

if ($conn->connect_error) {
    http_response_code(500);
    die($isLocal ? "Koneksi database gagal: " . htmlspecialchars($conn->connect_error) : "Koneksi database gagal. Silakan coba lagi nanti.");
}

// Set charset to utf8mb4 for emoji and special character support
$conn->set_charset("utf8mb4");
?>
