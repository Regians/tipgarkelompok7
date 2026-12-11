<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect jika sudah login
if(isset($_SESSION['user_id'])){
    header("Location: " . BASE_URL . "/index.html");
    exit();
}

$error = '';
$vehicle_id = filter_input(INPUT_GET, 'vehicle_id', FILTER_VALIDATE_INT) ?: 0;

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($query);

    if($result->num_rows > 0){
        $user = $result->fetch_assoc();
        if($user['is_banned'] == 1){
            $error = "Akun Anda telah dinonaktifkan. Alasan: " . htmlspecialchars($user['ban_reason']);
        } else if(password_verify($password, $user['password'])){
            // Login sukses
            session_regenerate_id();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['is_kyc_verified'] = $user['is_kyc_verified'];
            
            if($user['role'] == 'admin'){
                header("Location: ../admin/dashboard.php");
            } else if($user['role'] == 'owner'){
                header("Location: ../owner/dashboard.php");
            } else if($user['role'] == 'sales' || $user['role'] == 'penjual'){
                header("Location: ../seller/dashboard_analitik.php");
            } else {
                header("Location: " . ($vehicle_id > 0 ? "../chat/index.php?vehicle_id=" . $vehicle_id : BASE_URL . "/index.html"));
            }
            exit();
        } else {
            $error = "Email atau Kata Sandi salah.";
        }
    } else {
        $error = "Email atau Kata Sandi salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Login - TitipGarasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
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
                        error: "#ba1a1a"
                    },
                    fontFamily: {
                        sans: ["Plus Jakarta Sans", "sans-serif"]
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="../assets/css/theme.css"/>
</head>
<body class="tg-auth bg-surface font-sans text-on-surface min-h-screen flex flex-col justify-between">
    <!-- Header Minimal -->
    <header class="w-full bg-surface-container-lowest shadow-sm h-20 flex items-center px-6 lg:px-12">
        <a href="<?php echo BASE_URL; ?>/index.html" class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-3xl">directions_car</span>
            <span class="font-bold text-xl tracking-tight text-on-surface">TitipGarasi</span>
        </a>
    </header>

    <main class="flex-1 flex flex-col items-center justify-center p-4 gap-4">
        <div class="w-full max-w-md bg-surface-container-lowest rounded-xl shadow-xl p-8 border border-gray-100">
            <h1 class="text-3xl font-bold text-on-surface mb-2">Masuk ke Akun</h1>
            <p class="text-on-surface-variant mb-6 text-sm">Pantau status transaksi dan iklan Anda dalam satu kendali transparan.</p>
            
            <?php if($error): ?>
                <div class="bg-red-100 border-l-4 border-error text-error p-4 mb-6 rounded text-sm">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-5" autocomplete="off">
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1" for="email">Email Terdaftar</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-gray-400">mail</span>
                        <input type="email" id="email" name="email" required class="w-full h-11 pl-11 pr-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="nama@email.com" autocomplete="off">
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-on-surface" for="password">Kata Sandi</label>
                    </div>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-gray-400">lock</span>
                        <input type="password" id="password" name="password" required class="w-full h-11 pl-11 pr-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="Masukkan kata sandi" autocomplete="new-password">
                    </div>
                </div>
                
                <button type="submit" class="w-full h-11 mt-4 bg-primary hover:bg-primary-container text-on-primary font-bold rounded-lg flex items-center justify-center gap-2 shadow-md transition-all">
                    <span>Masuk Sekarang</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
            </form>

            <div class="mt-6 text-center text-sm text-on-surface-variant">
                Belum memiliki akun TitipGarasi? <a href="register.php" class="text-primary font-bold hover:underline">Daftar Gratis</a>
            </div>
        </div>
        <section class="w-full max-w-md bg-blue-50 border border-blue-100 rounded-xl p-5 text-sm">
            <h2 class="font-bold text-on-surface mb-1">Akun Demo</h2>
            <p class="text-on-surface-variant mb-3">Gunakan akun berikut untuk mencoba fitur berdasarkan peran:</p>
            <div class="space-y-2 text-on-surface">
                <p><strong>Admin:</strong> admin@titipgarasi.com</p>
                <p><strong>Owner:</strong> owner@titipgarasi.com</p>
                <p><strong>Sales:</strong> sales@titipgarasi.com</p>
                <p><strong>Pembeli:</strong> pembeli@titipgarasi.com</p>
                <p class="pt-2 border-t border-blue-200"><strong>Kata sandi semua akun:</strong> password</p>
            </div>
        </section>
    </main>
</body>
</html>
