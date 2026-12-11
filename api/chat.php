<?php
require_once '../config/database.php';
header('Content-Type: application/json; charset=utf-8');

function chat_response($status, $payload, $http_status = 200) {
    http_response_code($http_status);
    echo json_encode(array_merge(['status' => $status], $payload));
    exit;
}

if (!isset($_SESSION['user_id'])) {
    chat_response('error', ['message' => 'Silakan login terlebih dahulu.'], 401);
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$is_manager = in_array($role, ['admin', 'owner'], true);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        chat_response('error', ['message' => 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.'], 403);
    }
}

if ($action === 'start' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'pembeli') {
        chat_response('error', ['message' => 'Hanya pembeli yang dapat memulai negosiasi.'], 403);
    }
    $vehicle_id = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);
    if (!$vehicle_id) {
        chat_response('error', ['message' => 'Kendaraan tidak valid.'], 400);
    }
    $vehicle = $conn->prepare("SELECT v.seller_id FROM vehicles v JOIN users u ON u.id = v.seller_id WHERE v.id = ? AND v.status = 'active' AND u.role IN ('sales', 'penjual', 'admin')");
    $vehicle->bind_param('i', $vehicle_id);
    $vehicle->execute();
    $vehicle_row = $vehicle->get_result()->fetch_assoc();
    if (!$vehicle_row) {
        chat_response('error', ['message' => 'Kendaraan tidak tersedia untuk negosiasi.'], 404);
    }
    $sales_id = (int)$vehicle_row['seller_id'];
    $create = $conn->prepare('INSERT IGNORE INTO conversations (vehicle_id, buyer_id, sales_id) VALUES (?, ?, ?)');
    $create->bind_param('iii', $vehicle_id, $user_id, $sales_id);
    $create->execute();
    $find = $conn->prepare('SELECT id FROM conversations WHERE vehicle_id = ? AND buyer_id = ?');
    $find->bind_param('ii', $vehicle_id, $user_id);
    $find->execute();
    chat_response('success', ['conversation_id' => (int)$find->get_result()->fetch_assoc()['id']]);
}

if ($action === 'list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!in_array($role, ['pembeli', 'sales', 'penjual', 'admin', 'owner'], true)) {
        chat_response('error', ['message' => 'Akses ditolak.'], 403);
    }
    $where = $is_manager ? '1 = 1' : ($role === 'pembeli' ? 'c.buyer_id = ?' : 'c.sales_id = ?');
    $sql = "SELECT c.id, c.vehicle_id, c.buyer_id, c.sales_id, v.model,
            b.name AS buyer_name, s.name AS sales_name,
            (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
            (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message_at
            FROM conversations c
            JOIN vehicles v ON v.id = c.vehicle_id
            JOIN users b ON b.id = c.buyer_id
            JOIN users s ON s.id = c.sales_id
            WHERE $where ORDER BY COALESCE(last_message_at, c.created_at) DESC";
    $stmt = $conn->prepare($sql);
    if (!$is_manager) {
        $stmt->bind_param('i', $user_id);
    }
    $stmt->execute();
    chat_response('success', ['conversations' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'messages' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $conversation_id = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT);
    $after_id = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
    if (!$conversation_id) {
        chat_response('error', ['message' => 'Percakapan tidak valid.'], 400);
    }
    $access = $conn->prepare('SELECT buyer_id, sales_id FROM conversations WHERE id = ?');
    $access->bind_param('i', $conversation_id);
    $access->execute();
    $participants = $access->get_result()->fetch_assoc();
    if (!$participants || (!$is_manager && (int)$participants['buyer_id'] !== $user_id && (int)$participants['sales_id'] !== $user_id)) {
        chat_response('error', ['message' => 'Anda tidak memiliki akses ke percakapan ini.'], 403);
    }
    $after_id = max(0, (int)$after_id);
    $messages = $conn->prepare('SELECT m.id, m.sender_id, u.name AS sender_name, m.body, m.created_at FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT 100');
    $messages->bind_param('ii', $conversation_id, $after_id);
    $messages->execute();
    chat_response('success', ['messages' => $messages->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $conversation_id = filter_input(INPUT_POST, 'conversation_id', FILTER_VALIDATE_INT);
    $body = trim($_POST['body'] ?? '');
    if (!$conversation_id || $body === '' || mb_strlen($body) > 2000) {
        chat_response('error', ['message' => 'Pesan wajib diisi dan maksimal 2.000 karakter.'], 400);
    }
    $access = $conn->prepare('SELECT buyer_id, sales_id FROM conversations WHERE id = ?');
    $access->bind_param('i', $conversation_id);
    $access->execute();
    $participants = $access->get_result()->fetch_assoc();
    if (!$participants || (!$is_manager && (int)$participants['buyer_id'] !== $user_id && (int)$participants['sales_id'] !== $user_id)) {
        chat_response('error', ['message' => 'Anda tidak memiliki akses ke percakapan ini.'], 403);
    }
    $insert = $conn->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)');
    $insert->bind_param('iis', $conversation_id, $user_id, $body);
    if (!$insert->execute()) {
        chat_response('error', ['message' => 'Pesan gagal dikirim.'], 500);
    }
    $conn->query('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = ' . (int)$conversation_id);
    chat_response('success', ['message_id' => (int)$insert->insert_id]);
}

chat_response('error', ['message' => 'Aksi chat tidak dikenal.'], 400);
