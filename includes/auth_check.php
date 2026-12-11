<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function require_role($roles) {
    require_login();
    if (($_SESSION['role'] ?? '') === 'penjual') {
        $_SESSION['role'] = 'sales';
    }
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    if (!in_array($_SESSION['role'], $roles)) {
        http_response_code(403);
        die("403 Forbidden - Anda tidak memiliki akses ke halaman ini.");
    }
}

?>
