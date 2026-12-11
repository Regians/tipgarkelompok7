<?php
require_once '../includes/auth_check.php';
require_login();
require_once '../config/database.php';
require_once '../includes/header.php';

$user_id = $_SESSION['user_id'];
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if(isset($_POST['update_profile'])){
        $name = $conn->real_escape_string($_POST['name']);
        $phone = $conn->real_escape_string($_POST['phone']);
        
        $conn->query("UPDATE users SET name='$name', phone='$phone' WHERE id=$user_id");
        $_SESSION['name'] = $name;
        $success = "Profil berhasil diperbarui.";
    } else if(isset($_POST['request_kyc'])){
        // Dummy KYC request
        $conn->query("UPDATE users SET is_kyc_verified=1 WHERE id=$user_id");
        $_SESSION['is_kyc_verified'] = 1;
        $success = "KYC berhasil diverifikasi secara instan (Mode MVP).";
    }
}

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>

<div class="max-w-4xl mx-auto px-4 py-8 min-h-screen">
    <h1 class="text-3xl font-bold text-on-surface mb-8">Manajemen Profil</h1>

    <?php if($success): ?>
        <div class="bg-green-100 border-l-4 border-green-600 text-green-700 p-4 mb-6 rounded text-sm"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Sidebar -->
        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col items-center text-center self-start">
            <div class="w-24 h-24 rounded-full bg-primary text-on-primary flex items-center justify-center text-4xl font-bold mb-4 shadow-sm">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </div>
            <h2 class="text-xl font-bold text-on-surface"><?php echo htmlspecialchars($user['name']); ?></h2>
            <p class="text-on-surface-variant text-sm mb-4"><?php echo ucfirst($user['role']); ?></p>
            
            <?php if($user['is_kyc_verified']): ?>
                <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold w-full justify-center">
                    <span class="material-symbols-outlined text-[16px]">verified</span> Terverifikasi KYC
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-bold w-full justify-center mb-2">
                    Belum Terverifikasi
                </span>
                <form method="POST">
                    <button type="submit" name="request_kyc" class="w-full py-2 bg-tertiary hover:bg-tertiary-container text-white font-bold rounded-lg text-sm transition-colors">
                        Minta Verifikasi KYC
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Main Form -->
        <div class="md:col-span-2 bg-surface-container-lowest rounded-xl shadow-sm border border-gray-100 p-6 lg:p-8">
            <h3 class="text-lg font-bold text-on-surface mb-6 border-b border-gray-100 pb-2">Informasi Dasar</h3>
            
            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-2">Email (Tidak bisa diubah)</label>
                    <input type="text" disabled value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full h-11 px-4 bg-gray-100 text-gray-500 rounded-lg border border-transparent cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-2">Nama Lengkap</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-2">Nomor Telepon / WA</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
                </div>
                <button type="submit" name="update_profile" class="px-6 py-2.5 bg-primary text-on-primary font-bold rounded-lg hover:bg-primary-container transition-colors">
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
