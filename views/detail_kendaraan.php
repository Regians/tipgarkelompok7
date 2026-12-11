<?php
require_once '../config/database.php';
require_once '../includes/header.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query = "SELECT v.*, b.name as brand_name, u.name as seller_name, u.phone as seller_phone, u.is_kyc_verified 
          FROM vehicles v 
          JOIN brands b ON v.brand_id = b.id 
          JOIN users u ON v.seller_id = u.id
          WHERE v.id = $id AND v.status = 'active'";
$result = $conn->query($query);

if($result->num_rows == 0){
    echo "<div class='text-center py-20 text-on-surface text-xl font-bold'>Kendaraan tidak ditemukan.</div>";
    require_once '../includes/footer.php';
    exit();
}

$vehicle = $result->fetch_assoc();

// Get Images
$img_query = "SELECT * FROM vehicle_images WHERE vehicle_id = $id ORDER BY is_primary DESC, id ASC";
$img_result = $conn->query($img_query);
$images = [];
while($img = $img_result->fetch_assoc()){
    $images[] = $img['image_path'];
}

// Get Specs
$spec_query = "SELECT sa.attribute_name, vs.attribute_value 
               FROM vehicle_specs vs 
               JOIN spec_attributes sa ON vs.attribute_id = sa.id 
               WHERE vs.vehicle_id = $id";
$spec_result = $conn->query($spec_query);
$specs = [];
if($spec_result) {
    while($spec = $spec_result->fetch_assoc()){
        $specs[] = $spec;
    }
}

// Cek status wishlist (khusus pembeli)
$is_wishlisted = false;
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'pembeli') {
    $conn->query("CREATE TABLE IF NOT EXISTS wishlists (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, vehicle_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_user_vehicle (user_id, vehicle_id), INDEX idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $wl = $conn->prepare("SELECT id FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
    $wl->bind_param("ii", $_SESSION['user_id'], $id);
    $wl->execute();
    $is_wishlisted = $wl->get_result()->num_rows > 0;
}

$main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/800x600?text=No+Image';

// Default specs extraction for quick view (if available)
$odometer = "N/A";
$transmission = "N/A";
$plat = "N/A";
foreach($specs as $s){
    if(strtolower($s['attribute_name']) == 'jarak tempuh' || strtolower($s['attribute_name']) == 'odometer') $odometer = $s['attribute_value'];
    if(strtolower($s['attribute_name']) == 'transmisi') $transmission = $s['attribute_value'];
    if(strtolower($s['attribute_name']) == 'plat nomor') $plat = $s['attribute_value'];
}
?>

<div class="flex flex-col w-full">
    <!-- Breadcrumb -->
    <section class="w-full bg-surface-container-low py-4">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 flex items-center justify-between">
            <nav class="flex items-center gap-2 text-on-surface-variant text-sm overflow-x-auto whitespace-nowrap">
                <a href="<?php echo BASE_URL; ?>/index.html" class="hover:text-primary transition-colors">Katalog</a>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                <span class="text-on-surface font-semibold truncate"><?php echo htmlspecialchars($vehicle['brand_name'] . ' ' . $vehicle['model']); ?></span>
            </nav>
        </div>
    </section>

    <section class="w-full py-8 lg:py-12">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- Left Side: Gallery -->
                <div class="lg:col-span-7 flex flex-col gap-4">
                    <div class="relative w-full aspect-[16/10] bg-surface-container rounded-xl overflow-hidden shadow-sm flex items-center justify-center">
                        <img id="mainVehicleImage" src="<?php echo htmlspecialchars($main_image); ?>" onerror="this.onerror=null; this.outerHTML='<div class=\\'w-full h-full flex flex-col items-center justify-center text-gray-400 gap-2 bg-gray-100\\'><span class=\\'material-symbols-outlined text-6xl\\'>no_photography</span><span class=\\'font-bold\\'>Gagal memuat foto</span></div>';" class="w-full h-full object-cover" />
                        <div class="absolute top-4 left-4 flex flex-wrap gap-2 z-10">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold rounded-full shadow-sm">
                                <span class="material-symbols-outlined text-[16px]">verified</span> Terverifikasi
                            </span>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
                        <?php foreach($images as $idx => $img): ?>
                        <button type="button" class="thumb-btn opacity-70 hover:opacity-100 aspect-[4/3] rounded-lg overflow-hidden bg-surface-container-high transition-all <?php echo $idx==0 ? 'ring-2 ring-primary opacity-100' : ''; ?>" onclick="changeImage('<?php echo htmlspecialchars($img); ?>', this)">
                            <img src="<?php echo htmlspecialchars($img); ?>" onerror="this.onerror=null; this.outerHTML='<div class=\\'w-full h-full flex items-center justify-center text-gray-400 bg-gray-100\\'><span class=\\'material-symbols-outlined\\'>no_photography</span></div>';" class="w-full h-full object-cover"/>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Right Side: Info -->
                <div class="lg:col-span-5 flex flex-col gap-4 bg-surface-container-lowest p-6 rounded-xl shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-surface-container-low text-primary text-sm rounded-md">
                            <span class="material-symbols-outlined text-[16px]">location_on</span>
                            <?php echo htmlspecialchars($vehicle['location']); ?>
                        </span>
                    </div>

                    <div class="space-y-1">
                        <h1 class="text-2xl font-bold text-on-surface"><?php echo htmlspecialchars($vehicle['brand_name'] . ' ' . $vehicle['model']); ?></h1>
                        <p class="text-sm text-on-surface-variant">Tahun <?php echo $vehicle['year']; ?></p>
                    </div>

                    <div class="bg-surface-container-low p-4 rounded-lg flex flex-col gap-1">
                        <span class="text-xs uppercase text-on-surface-variant font-semibold">Harga Tunai OTR</span>
                        <div class="text-3xl font-bold text-primary tracking-tight">Rp <?php echo number_format($vehicle['price'], 0, ',', '.'); ?></div>
                        <span class="text-sm text-tertiary font-semibold flex items-center gap-1 mt-1">
                            <span class="material-symbols-outlined text-[16px]">handshake</span> Harga Bisa Nego
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="p-2.5 bg-surface-container-low rounded-lg flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[20px]">speed</span>
                            <div>
                                <span class="block text-xs text-on-surface-variant">Jarak Tempuh</span>
                                <span class="font-semibold text-on-surface"><?php echo htmlspecialchars($odometer); ?></span>
                            </div>
                        </div>
                        <div class="p-2.5 bg-surface-container-low rounded-lg flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[20px]">settings</span>
                            <div>
                                <span class="block text-xs text-on-surface-variant">Transmisi</span>
                                <span class="font-semibold text-on-surface"><?php echo htmlspecialchars($transmission); ?></span>
                            </div>
                        </div>
                        <div class="col-span-2 p-2.5 bg-surface-container-low rounded-lg flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-tertiary text-[20px]">verified_user</span>
                                <span class="font-semibold text-on-surface">Plat: <?php echo htmlspecialchars($plat); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 mt-4">
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'pembeli'): ?>
                        <a href="../chat/index.php?vehicle_id=<?php echo $id; ?>" class="w-full py-3.5 bg-primary hover:bg-primary-container text-white rounded-xl font-bold flex items-center justify-center gap-2 shadow-md transition-all">
                            <span class="material-symbols-outlined">chat</span>
                            <span>Chat & Negosiasi dengan Sales</span>
                        </a>
                        <?php elseif(!isset($_SESSION['user_id'])): ?>
                        <a href="../auth/login.php?vehicle_id=<?php echo $id; ?>" class="w-full py-3.5 bg-primary hover:bg-primary-container text-white rounded-xl font-bold flex items-center justify-center gap-2 shadow-md transition-all">
                            <span class="material-symbols-outlined">chat</span>
                            <span>Masuk untuk Chat & Negosiasi</span>
                        </a>
                        <?php else: ?>
                        <a href="../chat/index.php" class="w-full py-3.5 bg-primary hover:bg-primary-container text-white rounded-xl font-bold flex items-center justify-center gap-2 shadow-md transition-all">
                            <span class="material-symbols-outlined">chat</span>
                            <span>Buka Inbox Chat</span>
                        </a>
                        <?php endif; ?>

                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'pembeli'): ?>
                        <form method="POST" action="beli_proses.php">
                            <input type="hidden" name="vehicle_id" value="<?php echo $id; ?>">
                            <input type="hidden" name="amount" value="<?php echo $vehicle['price']; ?>">
                            <button type="submit" class="w-full py-3.5 mt-2 bg-tertiary hover:bg-tertiary-container text-on-tertiary rounded-xl font-bold flex items-center justify-center gap-2 shadow-md transition-all">
                                <span class="material-symbols-outlined text-[20px]">shopping_cart</span>
                                <span>Booking Kendaraan Ini</span>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if(!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'pembeli'): ?>
                        <button type="button" data-wishlist data-vehicle-id="<?php echo $id; ?>" data-api="../api/wishlist.php" data-login="../auth/login.php?vehicle_id=<?php echo $id; ?>" onclick="toggleWishlist(this, event)" aria-pressed="<?php echo $is_wishlisted ? 'true' : 'false'; ?>"
                            class="w-full py-3.5 bg-surface-container-lowest border-2 border-gray-200 hover:border-error rounded-xl font-bold flex items-center justify-center gap-2 transition-all <?php echo $is_wishlisted ? 'text-error' : 'text-on-surface-variant'; ?>">
                            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' <?php echo $is_wishlisted ? 1 : 0; ?>;">favorite</span>
                            <span class="wishlist-label"><?php echo $is_wishlisted ? 'Tersimpan di Garasi' : 'Simpan ke Garasi'; ?></span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Specs & Description -->
            <div class="mt-8 bg-surface-container-lowest p-6 rounded-xl shadow-sm">
                <h3 class="text-xl font-bold text-on-surface mb-4">Deskripsi & Spesifikasi Kendaraan</h3>
                <p class="text-on-surface-variant whitespace-pre-wrap mb-6"><?php echo htmlspecialchars($vehicle['description']); ?></p>
                
                <h4 class="font-bold text-on-surface mb-3">Spesifikasi Tambahan:</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach($specs as $s): ?>
                        <div class="flex flex-col p-3 bg-surface-container-low rounded-lg">
                            <span class="text-xs text-on-surface-variant font-semibold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">info</span>
                                <?php echo htmlspecialchars($s['attribute_name']); ?>
                            </span>
                            <span class="text-sm font-bold text-on-surface mt-1"><?php echo htmlspecialchars($s['attribute_value']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </section>
</div>

<script src="../assets/js/wishlist.js"></script>
<script>
function changeImage(src, btn) {
    document.getElementById('mainVehicleImage').src = src;
    document.querySelectorAll('.thumb-btn').forEach(b => {
        b.classList.remove('ring-2', 'ring-primary', 'opacity-100');
        b.classList.add('opacity-70');
    });
    btn.classList.remove('opacity-70');
    btn.classList.add('ring-2', 'ring-primary', 'opacity-100');
}
</script>

<?php require_once '../includes/footer.php'; ?>
