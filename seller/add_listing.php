<?php
require_once '../includes/auth_check.php';
require_role(['admin', 'sales']);
require_once '../config/database.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }
    $seller_id = $_SESSION['user_id'];
    $brand_id = intval($_POST['brand_id']);
    $model = $conn->real_escape_string($_POST['model']);
    $year = intval($_POST['year']);
    $price = str_replace('.', '', $_POST['price']);
    $category_id = intval($_POST['category_id']);
    $description = $conn->real_escape_string($_POST['description']);
    $location = $conn->real_escape_string($_POST['location']);
    $condition_status = in_array($_POST['condition_status'] ?? '', ['baru', 'bekas'], true) ? $_POST['condition_status'] : '';
    if ($condition_status === '') {
        $error = "Pilih kondisi kendaraan.";
    }
    $image_path = '';
    if(isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0){
        $target_dir = "../assets/uploads/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_extension = strtolower(pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        $allowed = array('jpg', 'jpeg', 'png', 'webp');
        if(in_array($file_extension, $allowed)){
            if(move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)){
                $image_path = $target_file;
            } else {
                $error = "Gagal mengunggah gambar.";
            }
        } else {
            $error = "Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.";
        }
    } else {
        $error = "Gambar wajib diunggah.";
    }
    
    if(empty($error)){
        // Auto active for MVP purpose, normally pending
        $query = "INSERT INTO vehicles (seller_id, category_id, brand_id, model, year, price, condition_status, location, description, status) 
                  VALUES ($seller_id, $category_id, $brand_id, '$model', $year, $price, '$condition_status', '$location', '$description', 'active')";
        
        if($conn->query($query)){
            $vehicle_id = $conn->insert_id;
            if(!empty($image_path)){
                $conn->query("INSERT INTO vehicle_images (vehicle_id, image_path, is_primary) VALUES ($vehicle_id, '$image_path', 1)");
            }
            $success = "Iklan berhasil ditambahkan dan langsung tayang.";
        } else {
            $error = "Terjadi kesalahan sistem: " . $conn->error;
        }
    }
}

// Fetch form data
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC");
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
require_once '../includes/header.php';
?>

<?php $back_link = $_SESSION['role'] === 'admin' ? '../admin/dashboard.php' : 'dashboard_analitik.php'; ?>
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?php echo $back_link; ?>" class="w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center text-on-surface-variant hover:text-primary transition-colors">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h1 class="text-3xl font-bold text-on-surface">Pasang Iklan Kendaraan</h1>
    </div>

    <?php if($error): ?>
        <div class="bg-red-100 border-l-4 border-error text-error p-4 mb-6 rounded text-sm"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="bg-green-100 border-l-4 border-green-600 text-green-700 p-4 mb-6 rounded text-sm">
            <?php echo $success; ?> <a href="<?php echo $back_link; ?>" class="font-bold underline">Kembali ke Dashboard</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="add_listing.php" enctype="multipart/form-data" class="bg-surface-container-lowest rounded-xl shadow-sm border border-gray-100 p-6 lg:p-8 space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Merek</label>
                <select name="brand_id" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
                    <option value="">Pilih Merek...</option>
                    <?php while($b = $brands->fetch_assoc()): ?>
                        <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Kategori (Tipe)</label>
                <select name="category_id" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
                    <option value="">Pilih Kategori...</option>
                    <?php while($c = $categories->fetch_assoc()): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['type']); ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Model Spesifik (Cth: HR-V 1.5 SE CVT)</label>
                <input type="text" name="model" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
            </div>

            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Tahun Pembuatan</label>
                <input type="number" name="year" min="1990" max="<?php echo date('Y'); ?>" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all">
            </div>

            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Harga (Rp)</label>
                <input type="number" name="price" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="Contoh: 150000000">
            </div>

            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Lokasi Kendaraan</label>
                <input type="text" name="location" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all" placeholder="Contoh: Jakarta Selatan">
            </div>
            <div>
                <label class="block text-sm font-semibold text-on-surface mb-2">Kondisi</label>
                <select name="condition_status" required class="w-full h-11 px-4 bg-surface-container-low text-on-surface rounded-lg">
                    <option value="bekas">Bekas</option>
                    <option value="baru">Baru</option>
                </select>
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-on-surface mb-2">Unggah Gambar Kendaraan</label>
                <div class="relative w-full h-48 rounded-xl border-2 border-dashed border-gray-300 bg-surface-container-low flex flex-col items-center justify-center hover:bg-surface-container transition-colors cursor-pointer overflow-hidden group" id="drop-zone">
                    <input type="file" name="image_file" id="image_file" accept="image/png, image/jpeg, image/jpg, image/webp" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="previewImage(this)">
                    <div id="upload-placeholder" class="flex flex-col items-center gap-2 text-on-surface-variant pointer-events-none">
                        <span class="material-symbols-outlined text-4xl text-primary group-hover:scale-110 transition-transform">cloud_upload</span>
                        <span class="font-semibold">Klik atau seret gambar ke sini</span>
                        <span class="text-xs">Format: JPG, PNG, WEBP</span>
                    </div>
                    <img id="image-preview" class="absolute inset-0 w-full h-full object-cover hidden pointer-events-none" />
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-on-surface mb-2">Deskripsi Kondisi</label>
                <textarea name="description" rows="5" required class="w-full p-4 bg-surface-container-low text-on-surface rounded-lg focus:outline-none focus:border-primary border border-transparent transition-all"></textarea>
            </div>
        </div>

        <button type="submit" class="w-full py-4 bg-primary text-on-primary font-bold rounded-lg shadow-sm hover:bg-primary-container transition-all flex items-center justify-center gap-2">
            <span class="material-symbols-outlined">publish</span> Pasang Iklan
        </button>

    </form>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('image-preview');
    const placeholder = document.getElementById('upload-placeholder');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = "";
        preview.classList.add('hidden');
        placeholder.classList.remove('hidden');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
