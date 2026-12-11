<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(isset($_SESSION['user_id'])){
    header("Location: " . BASE_URL . "/index.html");
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $phone = $conn->real_escape_string($_POST['phone']);
    $role = 'pembeli';

    // Check email
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if($check->num_rows > 0){
        $error = "Email sudah terdaftar. Silakan gunakan email lain atau masuk.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        $query = "INSERT INTO users (name, email, password, phone, role) VALUES ('$name', '$email', '$hashed_password', '$phone', '$role')";
        
        if($conn->query($query)){
            $success = "Registrasi berhasil! Silakan masuk.";
        } else {
            $error = "Terjadi kesalahan sistem. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Daftar - TitipGarasi</title>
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
    <header class="w-full bg-surface-container-lowest shadow-sm h-20 flex items-center px-6 lg:px-12">
        <a href="<?php echo BASE_URL; ?>/index.html" class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-3xl">directions_car</span>
            <span class="font-bold text-xl tracking-tight text-on-surface">TitipGarasi</span>
        </a>
    </header>

    <main class="flex-1 flex items-center justify-center p-4 py-12">
        <div class="w-full max-w-md bg-surface-container-lowest rounded-xl shadow-xl p-8 border border-gray-100">
            <h1 class="text-3xl font-bold text-on-surface mb-2">Daftar Akun Baru</h1>
            <p class="text-on-surface-variant mb-6 text-sm">Bergabung dengan ribuan pembeli dan penjual terverifikasi lainnya.</p>
            
            <?php if($error): ?>
                <div class="bg-red-100 border-l-4 border-error text-error p-4 mb-6 rounded text-sm">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="bg-green-100 border-l-4 border-green-600 text-green-700 p-4 mb-6 rounded text-sm">
                    <?php echo $success; ?> <a href="login.php" class="font-bold underline">Login disini</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1" for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="Sesuai KTP">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1" for="email">Email</label>
                    <input type="email" id="email" name="email" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="nama@email.com">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1" for="phone">Nomor Telepon/WA</label>
                    <input type="text" id="phone" name="phone" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="0812xxxxxx">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1" for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="Minimal 6 karakter">
                </div>
                <p class="text-sm text-on-surface-variant">Pendaftaran publik dibuat sebagai akun pembeli. Akun sales dan owner dibuat oleh admin.</p>
                
                <button type="submit" class="w-full h-11 mt-4 bg-primary hover:bg-primary-container text-on-primary font-bold rounded-lg flex items-center justify-center gap-2 shadow-md transition-all">
                    <span>Buat Akun</span>
                </button>
            </form>

            <div class="mt-6 text-center text-sm text-on-surface-variant">
                Sudah memiliki akun? <a href="login.php" class="text-primary font-bold hover:underline">Masuk</a>
            </div>
        </div>
    </main>
</body>
</html>
