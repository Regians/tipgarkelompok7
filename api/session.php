<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Ambil data terbaru dari database
    $stmt = $conn->prepare("SELECT name, role, is_kyc_verified FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Update session jika perlu
        $_SESSION['name'] = $row['name'];
        $_SESSION['role'] = $row['role'] === 'penjual' ? 'sales' : $row['role'];
        $_SESSION['is_kyc_verified'] = $row['is_kyc_verified'];
        
        echo json_encode([
            'status' => 'logged_in',
            'user_id' => $user_id,
            'name' => $row['name'],
            'role' => $_SESSION['role'],
            'is_kyc_verified' => $row['is_kyc_verified']
        ]);
    } else {
        echo json_encode(['status' => 'logged_out']);
    }
} else {
    echo json_encode(['status' => 'logged_out']);
}
?>
