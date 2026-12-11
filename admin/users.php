<?php
require_once '../includes/auth_check.php';
require_role('admin');
require_once '../config/database.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }
    $name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    if ($name === '' || !$email || !in_array($role, ['owner', 'sales', 'admin', 'pembeli'], true) || strlen($password) < 8) {
        $error = 'Isi data dengan benar. Kata sandi minimal 8 karakter.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $name, $email, $phone, $hash, $role);
        try {
            if ($stmt->execute()) {
                $success = 'Akun ' . $role . ' berhasil dibuat.';
            } else {
                $error = 'Akun gagal dibuat: ' . $stmt->error;
            }
        } catch (mysqli_sql_exception $exception) {
            $error = $exception->getCode() === 1062
                ? 'Email tersebut sudah terdaftar.'
                : 'Akun gagal dibuat: ' . $exception->getMessage();
        }
    }
}

$users = $conn->query('SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC');
require_once '../includes/header.php';
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-10">
    <h1 class="text-3xl font-bold mb-2">Manajemen Akun</h1>
    <p class="text-on-surface-variant mb-6">Buat akun owner dan sales. Pendaftaran publik hanya tersedia untuk pembeli.</p>
    <?php if ($error !== ''): ?><div class="p-4 mb-4 bg-red-100 text-red-800 rounded-lg"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="p-4 mb-4 bg-green-100 text-green-800 rounded-lg"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form method="post" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <label class="font-semibold">Nama<input name="name" required class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Email<input name="email" type="email" required class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Telepon<input name="phone" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Peran<select name="role" required class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"><option value="sales">Sales</option><option value="owner">Owner</option><option value="pembeli">Pembeli</option><option value="admin">Admin</option></select></label>
        <label class="font-semibold">Kata sandi awal<input name="password" type="password" minlength="8" required class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <div class="flex items-end"><button class="w-full p-3 bg-primary text-white rounded-lg font-bold">Buat Akun</button></div>
    </form>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-left">
            <thead><tr class="bg-surface-container-low text-sm"><th class="p-4">Nama</th><th class="p-4">Email</th><th class="p-4">Telepon</th><th class="p-4">Peran</th><th class="p-4">Dibuat</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            <?php while ($user = $users->fetch_assoc()): ?>
                <tr><td class="p-4 font-semibold"><?php echo htmlspecialchars($user['name']); ?></td><td class="p-4"><?php echo htmlspecialchars($user['email']); ?></td><td class="p-4"><?php echo htmlspecialchars($user['phone'] ?? ''); ?></td><td class="p-4"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td><td class="p-4"><?php echo htmlspecialchars($user['created_at']); ?></td></tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
