<?php
// API untuk halaman Komparasi: mengembalikan kategori dan spesifikasi kendaraan.
// Contoh: api/compare.php?ids=101,102
require_once '../config/database.php';
header('Content-Type: application/json; charset=utf-8');

// Ambil dan validasi daftar ID (hanya angka positif, tanpa duplikat, maksimal 4)
$ids = [];
foreach (explode(',', $_GET['ids'] ?? '') as $part) {
    $n = (int) trim($part);
    if ($n > 0) {
        $ids[$n] = $n;
    }
}
$ids = array_values($ids);

if (count($ids) === 0 || count($ids) > 4) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Parameter ids tidak valid']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

// 1) Kategori kendaraan (hanya yang aktif, sama seperti katalog)
$sql = "SELECT v.id, c.name AS category_name, c.type AS category_type
        FROM vehicles v
        JOIN categories c ON c.id = v.category_id
        WHERE v.status = 'active' AND v.id IN ($placeholders)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[(int) $row['id']] = [
        'id'            => (int) $row['id'],
        'category_name' => $row['category_name'],
        'category_type' => $row['category_type'],
        'specs'         => new stdClass(), // objek kosong agar JSON selalu {} bukan []
    ];
}
$stmt->close();

// 2) Spesifikasi (nama atribut => nilai)
if (count($data) > 0) {
    $sql = "SELECT vs.vehicle_id, sa.attribute_name, vs.attribute_value
            FROM vehicle_specs vs
            JOIN spec_attributes sa ON sa.id = vs.attribute_id
            WHERE vs.vehicle_id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $vid = (int) $row['vehicle_id'];
        if (isset($data[$vid])) {
            $data[$vid]['specs']->{$row['attribute_name']} = $row['attribute_value'];
        }
    }
    $stmt->close();
}

echo json_encode([
    'status' => 'success',
    'data'   => array_values($data),
], JSON_UNESCAPED_UNICODE);
