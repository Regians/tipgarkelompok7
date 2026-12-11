<?php
require_once '../includes/auth_check.php';
require_role('admin');
require_once '../config/database.php';
require_once '../includes/header.php';

// Action: Ubah Status atau Hapus
if(isset($_GET['action']) && isset($_GET['id'])){
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if($action == 'terjual') {
        $conn->query("UPDATE vehicles SET status = 'terjual' WHERE id = $id");
        // Selesaikan transaksi berjalan (pending/paid) unit ini agar tercatat di laporan penjualan.
        $conn->query("UPDATE transactions SET status = 'completed', completed_at = NOW()
                      WHERE vehicle_id = $id AND status IN ('pending', 'paid')
                      ORDER BY transaction_date DESC LIMIT 1");
    } else if($action == 'active') {
        $conn->query("UPDATE vehicles SET status = 'active' WHERE id = $id");
    } else if($action == 'delete') {
        $conn->query("DELETE FROM vehicles WHERE id = $id");
    }
    header("Location: dashboard.php");
    exit();
}

// KPI Stats
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status IN ('active', 'pending') AND category_id IN (1,2) THEN 1 ELSE 0 END) as mobil_aktif,
    SUM(CASE WHEN status IN ('active', 'pending') AND category_id IN (3,4) THEN 1 ELSE 0 END) as motor_aktif,
    SUM(CASE WHEN status = 'terjual' THEN 1 ELSE 0 END) as terjual
    FROM vehicles")->fetch_assoc();

// Data Grid
$query = "SELECT v.*, b.name as brand_name, u.name as seller_name,
          (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id ORDER BY is_primary DESC, id ASC LIMIT 1) as main_image 
          FROM vehicles v 
          JOIN brands b ON v.brand_id = b.id 
          JOIN users u ON v.seller_id = u.id
          ORDER BY v.created_at DESC";
$result = $conn->query($query);
?>

<div class="flex flex-col w-full min-h-screen bg-surface">
    <!-- Header Area -->
    <div class="bg-surface-container-lowest border-b border-gray-100 py-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-96 h-96 bg-primary/5 rounded-full blur-3xl -z-10 translate-x-1/3 -translate-y-1/2"></div>
        <div class="max-w-7xl mx-auto px-4 lg:px-8 w-full">
            <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 bg-primary/10 text-primary px-3 py-1 rounded-full text-xs font-bold mb-3">
                        <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span> Administrator
                    </div>
                    <h1 class="text-3xl md:text-4xl font-extrabold text-on-surface tracking-tight">Manajemen Inventaris</h1>
                    <p class="text-on-surface-variant mt-2 text-sm md:text-base max-w-2xl">Pusat kendali seluruh stok kendaraan Dealer. Pantau performa, edit, atau hapus listing kendaraan secara real-time.</p>
                </div>
                <a href="../seller/add_listing.php" class="bg-primary text-on-primary px-6 py-3 rounded-xl font-bold hover:bg-primary-container hover:shadow-lg hover:shadow-primary/30 transition-all duration-300 flex items-center justify-center gap-2 shrink-0">
                    <span class="material-symbols-outlined">add_circle</span> Tambah Kendaraan
                </a>
                <a href="users.php" class="bg-tertiary text-on-tertiary px-6 py-3 rounded-xl font-bold hover:bg-tertiary-container transition-all flex items-center justify-center gap-2 shrink-0">
                    <span class="material-symbols-outlined">manage_accounts</span> Kelola Akun
                </a>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 w-full flex-1">
        
        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-8">
            <div class="bg-surface-container-lowest p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center relative overflow-hidden group">
                <div class="absolute right-0 top-0 w-16 h-16 bg-blue-50 rounded-bl-full flex items-center justify-center -mr-4 -mt-4 transition-transform group-hover:scale-110">
                    <span class="material-symbols-outlined text-blue-500 text-2xl mr-2 mt-2">inventory</span>
                </div>
                <span class="text-xs md:text-sm font-bold text-on-surface-variant uppercase tracking-wider mb-1">Total Unit</span>
                <div class="text-3xl md:text-4xl font-black text-on-surface"><?php echo $stats['total'] ?? 0; ?></div>
            </div>
            
            <div class="bg-surface-container-lowest p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center relative overflow-hidden group">
                <div class="absolute right-0 top-0 w-16 h-16 bg-green-50 rounded-bl-full flex items-center justify-center -mr-4 -mt-4 transition-transform group-hover:scale-110">
                    <span class="material-symbols-outlined text-green-500 text-2xl mr-2 mt-2">directions_car</span>
                </div>
                <span class="text-xs md:text-sm font-bold text-on-surface-variant uppercase tracking-wider mb-1">Mobil Tersedia</span>
                <div class="text-3xl md:text-4xl font-black text-on-surface"><?php echo $stats['mobil_aktif'] ?? 0; ?></div>
            </div>
            
            <div class="bg-surface-container-lowest p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center relative overflow-hidden group">
                <div class="absolute right-0 top-0 w-16 h-16 bg-orange-50 rounded-bl-full flex items-center justify-center -mr-4 -mt-4 transition-transform group-hover:scale-110">
                    <span class="material-symbols-outlined text-orange-500 text-2xl mr-2 mt-2">two_wheeler</span>
                </div>
                <span class="text-xs md:text-sm font-bold text-on-surface-variant uppercase tracking-wider mb-1">Motor Tersedia</span>
                <div class="text-3xl md:text-4xl font-black text-on-surface"><?php echo $stats['motor_aktif'] ?? 0; ?></div>
            </div>

            <div class="bg-surface-container-lowest p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center relative overflow-hidden group">
                <div class="absolute right-0 top-0 w-16 h-16 bg-purple-50 rounded-bl-full flex items-center justify-center -mr-4 -mt-4 transition-transform group-hover:scale-110">
                    <span class="material-symbols-outlined text-purple-500 text-2xl mr-2 mt-2">sell</span>
                </div>
                <span class="text-xs md:text-sm font-bold text-on-surface-variant uppercase tracking-wider mb-1">Total Terjual</span>
                <div class="text-3xl md:text-4xl font-black text-primary"><?php echo $stats['terjual'] ?? 0; ?></div>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-surface-container-lowest rounded-2xl shadow-xl shadow-gray-200/40 border border-gray-100 overflow-hidden">
            <div class="p-6 md:p-8 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-on-surface">Daftar Semua Kendaraan</h2>
                    <p class="text-sm text-on-surface-variant mt-1">Kelola data spesifik masing-masing unit</p>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="bg-surface-container-low/50 text-on-surface-variant text-xs uppercase tracking-widest">
                            <th class="py-4 px-6 font-bold w-16 text-center">No</th>
                            <th class="py-4 px-6 font-bold">Detail Kendaraan</th>
                            <th class="py-4 px-6 font-bold">Harga OTR</th>
                            <th class="py-4 px-6 font-bold">Status</th>
                            <th class="py-4 px-6 font-bold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-on-surface">
                        <?php if($result->num_rows > 0): ?>
                            <?php $no = 1; while($row = $result->fetch_assoc()):
                                $image_path = $row['main_image'] ?? '';
                                while (strpos($image_path, '../') === 0) {
                                    $image_path = substr($image_path, 3);
                                }
                                $image_path = ltrim(str_replace('\\', '/', $image_path), '/');
                                $asset_root = realpath(__DIR__ . '/../assets');
                                $absolute_image_path = $image_path !== ''
                                    ? realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $image_path))
                                    : false;
                                $image_url = $asset_root !== false &&
                                    $absolute_image_path !== false &&
                                    stripos($absolute_image_path, $asset_root . DIRECTORY_SEPARATOR) === 0
                                    ? '../' . $image_path
                                    : '';
                            ?>
                            <tr class="hover:bg-surface-container-low/30 transition-colors group">
                                <td class="py-4 px-6 text-center text-on-surface-variant font-medium"><?php echo $no++; ?></td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-16 h-12 bg-gray-200 rounded-lg overflow-hidden flex-shrink-0 border border-gray-200">
                                            <?php if($image_url !== ''): ?>
                                                <img src="<?php echo htmlspecialchars($image_url); ?>" onerror="this.onerror=null; this.parentNode.innerHTML='<div class=&quot;w-full h-full flex items-center justify-center bg-gray-100 text-gray-400&quot;><span class=&quot;material-symbols-outlined text-xl&quot;>no_photography</span></div>';" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center bg-gray-100 text-gray-400">
                                                    <span class="material-symbols-outlined text-xl">no_photography</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-on-surface text-base group-hover:text-primary transition-colors">
                                                <?php echo htmlspecialchars($row['brand_name'] . ' ' . $row['model']); ?>
                                            </div>
                                            <div class="text-xs text-on-surface-variant mt-0.5 flex items-center gap-2">
                                                <span>Tahun <?php echo $row['year']; ?></span>
                                                <span class="w-1 h-1 rounded-full bg-gray-300"></span>
                                                <span><?php echo htmlspecialchars($row['seller_name']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="font-mono text-primary font-bold text-base">
                                        Rp <?php echo number_format($row['price'], 0, ',', '.'); ?>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if($row['status'] == 'active' || $row['status'] == 'pending'): ?>
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-50 text-green-700 rounded-full border border-green-200">
                                            <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                                            <span class="text-xs font-extrabold tracking-wide">Tersedia</span>
                                        </div>
                                    <?php elseif($row['status'] == 'terjual'): ?>
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 text-gray-600 rounded-full border border-gray-200">
                                            <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                            <span class="text-xs font-extrabold tracking-wide">Terjual</span>
                                        </div>
                                    <?php else: ?>
                                        <span class="px-3 py-1.5 bg-gray-100 text-gray-800 rounded-full text-xs font-bold"><?php echo ucfirst($row['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <a href="../views/detail_kendaraan.php?id=<?php echo $row['id']; ?>" target="_blank" class="w-8 h-8 rounded-full bg-surface-container hover:bg-primary hover:text-white text-on-surface flex items-center justify-center transition-colors" title="Lihat Halaman">
                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>
                                        <a href="../seller/edit_listing.php?id=<?php echo (int)$row['id']; ?>" class="w-8 h-8 rounded-full bg-surface-container hover:bg-primary hover:text-white text-on-surface flex items-center justify-center transition-colors" title="Edit Kendaraan">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>
                                        
                                        <?php if($row['status'] == 'active' || $row['status'] == 'pending'): ?>
                                            <a href="?action=terjual&id=<?php echo $row['id']; ?>" onclick="return confirm('Tandai sebagai terjual?')" class="w-8 h-8 rounded-full bg-surface-container hover:bg-yellow-500 hover:text-white text-on-surface flex items-center justify-center transition-colors" title="Tandai Terjual">
                                                <span class="material-symbols-outlined text-[18px]">sell</span>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?action=delete&id=<?php echo $row['id']; ?>" onclick="return confirm('Hapus kendaraan ini?')" class="w-8 h-8 rounded-full bg-surface-container hover:bg-red-500 hover:text-white text-error flex items-center justify-center transition-colors" title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="py-16 text-center">
                                    <div class="flex flex-col items-center justify-center text-gray-400">
                                        <span class="material-symbols-outlined text-5xl mb-3">inbox</span>
                                        <p class="text-on-surface-variant font-medium">Belum ada data kendaraan.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
