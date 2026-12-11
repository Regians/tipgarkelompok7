<?php
require_once __DIR__ . '/../config/app.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Update session with fresh data from database if logged in
if (isset($_SESSION['user_id']) && isset($conn)) {
    $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if($r = $res->fetch_assoc()) {
        $_SESSION['name'] = $r['name'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>TitipGarasi - Marketplace Kendaraan Online</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#004ac6",
                        "primary-container": "#2563eb",
                        "on-primary": "#ffffff",
                        "surface": "#eef3ff",
                        "on-surface": "#0b1c30",
                        "surface-container": "#dce9ff",
                        "surface-container-low": "#e7f0ff",
                        "surface-container-lowest": "#ffffff",
                        "on-surface-variant": "#434655",
                        tertiary: "#006242",
                        "on-tertiary": "#ffffff",
                        "tertiary-container": "#007d55",
                        error: "#ba1a1a"
                    },
                    fontFamily: {
                        sans: ["Plus Jakarta Sans", "sans-serif"]
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/theme.css"/>
</head>
<body class="bg-surface font-sans text-on-surface antialiased min-h-screen flex flex-col">
<header class="fixed top-0 left-0 right-0 w-full z-50 bg-surface-container-lowest/90 backdrop-blur-md shadow-sm border-b border-gray-100">
    <div class="h-20 max-w-7xl mx-auto px-4 lg:px-8 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2 shrink-0">
            <span class="material-symbols-outlined text-primary text-3xl">directions_car</span>
            <a href="<?php echo BASE_URL; ?>/index.html" class="font-bold text-xl tracking-tight text-on-surface hover:text-primary transition-colors">TitipGarasi</a>
        </div>
        <nav class="hidden xl:flex items-center gap-6">
            <a href="<?php echo BASE_URL; ?>/index.html" class="text-on-surface-variant hover:text-on-surface transition-colors">Katalog Kendaraan</a>
            <a href="<?php echo BASE_URL; ?>/kalkulator_kredit.html" class="text-on-surface-variant hover:text-on-surface transition-colors">Simulasi Kredit</a>
            <a href="<?php echo BASE_URL; ?>/komparasi.html" class="text-on-surface-variant hover:text-on-surface transition-colors">Komparasi</a>
        </nav>
        <div class="flex items-center gap-4 shrink-0">
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php if($_SESSION['role'] === 'sales' || $_SESSION['role'] === 'penjual'): ?>
                    <a href="../seller/dashboard_analitik.php" class="hidden md:inline-flex items-center gap-1 bg-tertiary text-on-tertiary px-4 py-2 rounded-lg font-semibold hover:bg-tertiary-container transition-colors shadow-sm">Dashboard Sales</a>
                    <a href="../seller/presensi.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Presensi</a>
                    <a href="../chat/index.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Pesan</a>
                <?php elseif($_SESSION['role'] === 'owner'): ?>
                    <a href="../owner/dashboard.php" class="hidden md:inline-flex items-center gap-1 bg-tertiary text-on-tertiary px-4 py-2 rounded-lg font-semibold hover:bg-tertiary-container transition-colors shadow-sm">Dashboard Owner</a>
                    <a href="../owner/laporan_penjualan.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Laporan</a>
                <?php elseif($_SESSION['role'] === 'admin'): ?>
                    <a href="../admin/dashboard.php" class="hidden md:inline-flex items-center gap-1 bg-tertiary text-on-tertiary px-4 py-2 rounded-lg font-semibold hover:bg-tertiary-container transition-colors shadow-sm">Panel Admin</a>
                    <a href="../owner/laporan_penjualan.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Laporan</a>
                    <a href="../admin/users.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Akun</a>
                    <a href="../chat/index.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Pesan</a>
                <?php elseif($_SESSION['role'] === 'pembeli'): ?>
                    <a href="../profile/garasi_saya.php" class="hidden md:inline-flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg font-semibold hover:bg-primary-container transition-colors shadow-sm"><span class="material-symbols-outlined text-[18px]">favorite</span> Garasi Saya</a>
                    <a href="../chat/index.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Pesan</a>
                    <a href="../profile/transaksi_saya.php" class="hidden md:inline-flex items-center gap-1 text-primary font-semibold hover:underline">Transaksi Saya</a>
                <?php endif; ?>
                <a href="../profile/my_profile.php" class="flex items-center gap-2 text-on-surface font-semibold hover:bg-surface-container-low px-3 py-2 rounded-lg transition-colors border border-transparent hover:border-gray-200">
                    <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-on-primary shadow-sm">
                        <span class="material-symbols-outlined text-[18px]">person</span>
                    </div>
                    <span><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></span>
                </a>
                <a href="../auth/logout.php" class="text-error font-semibold hover:underline text-sm ml-2">Logout</a>
            <?php else: ?>
                <a href="../auth/login.php" class="hidden md:inline-flex items-center font-semibold text-primary px-4 py-2 rounded-lg border border-primary hover:bg-surface-container-low transition-colors">Masuk / Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="w-full pt-20 flex-1">
