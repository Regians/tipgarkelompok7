<?php
require_once '../includes/auth_check.php';
require_role(['sales', 'admin']);
require_once '../config/database.php';

$vehicle_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$vehicle_id) {
    http_response_code(400);
    exit('ID kendaraan tidak valid.');
}

$is_admin = $_SESSION['role'] === 'admin';
$dashboard_link = $is_admin ? '../admin/dashboard.php' : 'dashboard_analitik.php';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$owner_clause = $is_admin ? '' : ' AND seller_id = ?';
$sql = "SELECT * FROM vehicles WHERE id = ?" . $owner_clause;
$stmt = $conn->prepare($sql);
if ($is_admin) {
    $stmt->bind_param('i', $vehicle_id);
} else {
    $stmt->bind_param('ii', $vehicle_id, $_SESSION['user_id']);
}
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
if (!$vehicle) {
    http_response_code(404);
    exit('Kendaraan tidak ditemukan atau Anda tidak berhak mengubahnya.');
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }
    $model = trim($_POST['model'] ?? '');
    $year = filter_input(INPUT_POST, 'year', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $brand_id = filter_input(INPUT_POST, 'brand_id', FILTER_VALIDATE_INT);
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $condition_status = $_POST['condition_status'] ?? '';

    if ($model === '' || !$year || $year < 1900 || !$price || $price <= 0 || !$category_id || !$brand_id || $location === '' || !in_array($condition_status, ['baru', 'bekas'], true)) {
        $error = 'Lengkapi semua data dengan nilai yang valid.';
    } else {
        $image_path = null;
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $extension = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if ($_FILES['image_file']['error'] !== UPLOAD_ERR_OK || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $error = 'Unggahan gagal atau format gambar tidak didukung.';
            } else {
                $upload_dir = '../assets/uploads/';
                if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true)) {
                    $error = 'Folder unggahan tidak dapat dibuat.';
                } else {
                    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                    if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_dir . $filename)) {
                        $image_path = '../assets/uploads/' . $filename;
                    } else {
                        $error = 'Gagal menyimpan gambar yang diunggah.';
                    }
                }
            }
        }

        if ($error === '') {
            $update = $conn->prepare("UPDATE vehicles SET model = ?, year = ?, price = ?, category_id = ?, brand_id = ?, condition_status = ?, location = ?, description = ? WHERE id = ?" . ($is_admin ? '' : ' AND seller_id = ?'));
            if ($is_admin) {
                $update->bind_param('sidiisssi', $model, $year, $price, $category_id, $brand_id, $condition_status, $location, $description, $vehicle_id);
            } else {
                $update->bind_param('sidiisssii', $model, $year, $price, $category_id, $brand_id, $condition_status, $location, $description, $vehicle_id, $_SESSION['user_id']);
            }
            if ($update->execute()) {
                $vehicle = array_merge($vehicle, [
                    'model' => $model,
                    'year' => $year,
                    'price' => $price,
                    'category_id' => $category_id,
                    'brand_id' => $brand_id,
                    'condition_status' => $condition_status,
                    'location' => $location,
                    'description' => $description
                ]);
                if ($image_path !== null) {
                    $image = $conn->prepare('INSERT INTO vehicle_images (vehicle_id, image_path, is_primary) VALUES (?, ?, 1)');
                    $image->bind_param('is', $vehicle_id, $image_path);
                    $image->execute();
                    $conn->query("UPDATE vehicle_images SET is_primary = 0 WHERE vehicle_id = " . (int)$vehicle_id . " AND id <> " . (int)$conn->insert_id);
                }
                $success = 'Perubahan katalog berhasil disimpan.';
            } else {
                $error = 'Gagal menyimpan perubahan: ' . $update->error;
            }
        }
    }
}

$categories = $conn->query('SELECT id, name, type FROM categories ORDER BY name');
$brands = $conn->query('SELECT id, name FROM brands ORDER BY name');
require_once '../includes/header.php';
?>
<div class="max-w-3xl mx-auto px-4 py-10">
    <h1 class="text-3xl font-bold mb-6">Edit Kendaraan</h1>
    <?php if ($error !== ''): ?><div class="p-4 mb-4 bg-red-100 text-red-800 rounded-lg"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="p-4 mb-4 bg-green-100 text-green-800 rounded-lg"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="bg-white p-6 rounded-xl border border-gray-100 shadow-sm grid sm:grid-cols-2 gap-4">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <label class="font-semibold">Model<input name="model" required value="<?php echo htmlspecialchars($vehicle['model']); ?>" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Tahun<input name="year" type="number" required value="<?php echo (int)$vehicle['year']; ?>" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Harga (Rp)<input name="price" type="number" min="1" step="1" required value="<?php echo htmlspecialchars((string)$vehicle['price']); ?>" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Lokasi<input name="location" required value="<?php echo htmlspecialchars($vehicle['location']); ?>" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"></label>
        <label class="font-semibold">Kondisi<select name="condition_status" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"><option value="bekas" <?php echo $vehicle['condition_status'] === 'bekas' ? 'selected' : ''; ?>>Bekas</option><option value="baru" <?php echo $vehicle['condition_status'] === 'baru' ? 'selected' : ''; ?>>Baru</option></select></label>
        <label class="font-semibold">Kategori<select name="category_id" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"><?php while ($category = $categories->fetch_assoc()): ?><option value="<?php echo (int)$category['id']; ?>" <?php echo (int)$vehicle['category_id'] === (int)$category['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name'] . ' (' . $category['type'] . ')'); ?></option><?php endwhile; ?></select></label>
        <label class="font-semibold">Merek<select name="brand_id" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"><?php while ($brand = $brands->fetch_assoc()): ?><option value="<?php echo (int)$brand['id']; ?>" <?php echo (int)$vehicle['brand_id'] === (int)$brand['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($brand['name']); ?></option><?php endwhile; ?></select></label>
        <label class="sm:col-span-2 font-semibold">Deskripsi<textarea name="description" rows="4" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low"><?php echo htmlspecialchars($vehicle['description'] ?? ''); ?></textarea></label>
        <label class="sm:col-span-2 font-semibold">Ganti foto (opsional)<input name="image_file" type="file" accept=".jpg,.jpeg,.png,.webp" class="block mt-2"></label>
        <div class="sm:col-span-2 flex gap-3"><button class="px-5 py-3 bg-primary text-white rounded-lg font-bold">Simpan perubahan</button><a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="px-5 py-3 bg-gray-100 rounded-lg font-bold">Kembali</a></div>
    </form>
</div>
<?php require_once '../includes/footer.php'; ?>
