<?php
require_once '../config/database.php';
header('Content-Type: application/json');

// Buat tabel otomatis jika belum ada (tanpa foreign key agar aman terhadap tipe kolom lama)
$conn->query("CREATE TABLE IF NOT EXISTS wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_vehicle (user_id, vehicle_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'unauthorized', 'message' => 'Silakan login terlebih dahulu.']);
    exit();
}

if (($_SESSION['role'] ?? '') !== 'pembeli') {
    http_response_code(403);
    echo json_encode(['status' => 'forbidden', 'message' => 'Fitur Garasi Saya hanya untuk akun pembeli.']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// GET: daftar ID kendaraan yang ada di wishlist user
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ids = [];
    $stmt = $conn->prepare("SELECT vehicle_id FROM wishlists WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $ids[] = (int) $r['vehicle_id'];
    }
    echo json_encode(['status' => 'success', 'ids' => $ids]);
    exit();
}

// POST: toggle (tambah / hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = isset($_POST['vehicle_id']) ? (int) $_POST['vehicle_id'] : 0;
    if ($vehicle_id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'ID kendaraan tidak valid.']);
        exit();
    }

    // Pastikan kendaraan ada & aktif
    $stmt = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $vehicle_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Kendaraan tidak ditemukan.']);
        exit();
    }

    $stmt = $conn->prepare("SELECT id FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
    $stmt->bind_param("ii", $user_id, $vehicle_id);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;

    if ($exists) {
        $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
        $stmt->bind_param("ii", $user_id, $vehicle_id);
        $stmt->execute();
        echo json_encode(['status' => 'success', 'wishlisted' => false, 'message' => 'Dihapus dari Garasi Saya.']);
    } else {
        $stmt = $conn->prepare("INSERT IGNORE INTO wishlists (user_id, vehicle_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $vehicle_id);
        $stmt->execute();
        echo json_encode(['status' => 'success', 'wishlisted' => true, 'message' => 'Ditambahkan ke Garasi Saya.']);
    }
    exit();
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan.']);
