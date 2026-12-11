<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vehicle_id'])) {
    $buyer_id = $_SESSION['user_id'];
    $vehicle_id = intval($_POST['vehicle_id']);
    $amount = floatval($_POST['amount']);

    // Check if vehicle exists and is active
    $check = $conn->query("SELECT id FROM vehicles WHERE id = $vehicle_id AND status = 'active'");
    if ($check->num_rows > 0) {
        $query = "INSERT INTO transactions (buyer_id, vehicle_id, amount, status) VALUES ($buyer_id, $vehicle_id, $amount, 'pending')";
        if ($conn->query($query)) {
            // Optional: update vehicle status to 'pending' or 'terjual'
            $conn->query("UPDATE vehicles SET status = 'pending' WHERE id = $vehicle_id");
            echo "<script>alert('Pembelian berhasil dibuat! Silakan hubungi penjual untuk proses pembayaran.'); window.location.href='" . BASE_URL . "/index.html';</script>";
            exit();
        } else {
            echo "<script>alert('Gagal membuat transaksi.'); window.history.back();</script>";
            exit();
        }
    } else {
        echo "<script>alert('Kendaraan tidak tersedia.'); window.history.back();</script>";
        exit();
    }
}
header("Location: " . BASE_URL . "/index.html");
exit();
?>
