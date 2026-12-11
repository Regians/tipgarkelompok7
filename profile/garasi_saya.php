<?php
require_once '../includes/auth_check.php';
require_login();
require_once '../config/database.php';
require_once '../includes/header.php';

$user_id = (int) $_SESSION['user_id'];

$conn->query("CREATE TABLE IF NOT EXISTS wishlists (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, vehicle_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_user_vehicle (user_id, vehicle_id), INDEX idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$stmt = $conn->prepare("SELECT v.*, b.name AS brand_name,
        (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS main_image
        FROM wishlists w
        JOIN vehicles v ON w.vehicle_id = v.id
        JOIN brands b ON v.brand_id = b.id
        WHERE w.user_id = ? AND v.status = 'active'
        ORDER BY w.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-12 min-h-[60vh]">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-8 border-b border-gray-200 pb-4 gap-2">
        <div>
            <h1 class="text-3xl font-bold text-on-surface flex items-center gap-3">
                <span class="material-symbols-outlined text-primary text-4xl" style="font-variation-settings: 'FILL' 1;">favorite</span>
                Garasi Saya (Wishlist)
                <?php if($total > 0): ?>
                <span id="wishlist-count" class="bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-semibold"><?php echo $total; ?> Unit</span>
                <?php endif; ?>
            </h1>
            <p class="text-on-surface-variant mt-2">Halo <?php echo htmlspecialchars($_SESSION['name']); ?>, ini mobil-mobil favorit yang Anda simpan.</p>
        </div>
    </div>

    <?php if($total > 0): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 lg:gap-8">
        <?php while($row = $result->fetch_assoc()):
            $img = $row['main_image'] ? ltrim(preg_replace('#^(\.\./)+#', '', str_replace('\\', '/', $row['main_image'])), '/') : '';
        ?>
        <article data-wishlist-card class="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
            <div>
                <div class="relative aspect-[4/3] overflow-hidden bg-surface-container-low">
                    <?php if($img): ?>
                        <img src="../<?php echo htmlspecialchars($img); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <?php else: ?>
                        <div class="w-full h-full flex flex-col items-center justify-center text-gray-400 gap-2">
                            <span class="material-symbols-outlined text-4xl">no_photography</span>
                            <span class="text-sm">Tidak ada foto</span>
                        </div>
                    <?php endif; ?>
                    <button type="button" data-wishlist data-vehicle-id="<?php echo $row['id']; ?>" data-api="../api/wishlist.php" data-login="../auth/login.php" onclick="toggleWishlist(this, event)" aria-label="Hapus dari Garasi" aria-pressed="true"
                        class="absolute top-3 right-3 z-10 w-10 h-10 rounded-full bg-surface-container-lowest/90 backdrop-blur-md shadow-md flex items-center justify-center hover:scale-110 transition-transform text-error">
                        <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                    </button>
                </div>
                <div class="p-5">
                    <div class="flex justify-between items-center text-xs text-on-surface-variant font-bold uppercase tracking-wider mb-2">
                        <span><?php echo htmlspecialchars($row['brand_name']); ?></span>
                        <span class="flex items-center gap-1 bg-surface-container-low px-2 py-1 rounded"><span class="material-symbols-outlined text-[12px] text-primary">location_on</span> <?php echo htmlspecialchars($row['location']); ?></span>
                    </div>
                    <h3 class="text-lg font-bold text-on-surface line-clamp-1 mb-1"><?php echo htmlspecialchars($row['model']); ?></h3>
                    <p class="text-sm text-on-surface-variant">Tahun <?php echo (int)$row['year']; ?></p>
                </div>
            </div>
            <div class="p-5 pt-0 mt-auto">
                <div class="bg-surface-container-low p-4 rounded-xl mb-4 border border-surface-container-high/50">
                    <span class="block text-xs text-on-surface-variant font-semibold mb-1">Harga OTR</span>
                    <span class="text-xl font-bold text-primary">Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></span>
                </div>
                <a href="../views/detail_kendaraan.php?id=<?php echo $row['id']; ?>" class="w-full py-3 bg-surface text-on-surface rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-primary hover:text-on-primary border border-gray-200 hover:border-transparent transition-all shadow-sm">
                    <span>Lihat Detail</span> <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
            </div>
        </article>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="bg-surface-container-lowest rounded-xl shadow-sm p-8 border border-gray-100 text-center">
        <span class="material-symbols-outlined text-6xl text-primary mb-4">favorite</span>
        <h2 class="text-2xl font-bold text-on-surface mb-2">Garasi Anda masih kosong</h2>
        <p class="text-on-surface-variant">Tekan ikon hati pada katalog atau halaman detail kendaraan untuk menyimpan mobil favorit Anda di sini.</p>
        <a href="<?php echo BASE_URL; ?>/index.html" class="inline-block mt-6 px-6 py-2 bg-primary text-on-primary rounded-lg font-bold hover:bg-primary-container transition-colors">Cari Mobil Sekarang</a>
    </div>
    <?php endif; ?>
</div>
<script src="../assets/js/wishlist.js"></script>
<?php require_once '../includes/footer.php'; ?>
