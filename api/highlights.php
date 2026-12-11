<?php
// Endpoint publik: mobil/merek terlaris & sales terbaik untuk halaman depan customer.
require_once '../config/database.php';
require_once '../includes/highlights.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

try {
    echo json_encode(['status' => 'success', 'data' => get_highlights($conn, 12)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal memuat data.']);
}
