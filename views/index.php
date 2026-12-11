<?php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/highlights.php';
$hl = get_highlights($conn, 12); // mobil/merek terlaris & sales terbaik (1 tahun)

// Cek Filter Pencarian
$search = isset($_GET['q']) ? $_GET['q'] : '';

// Mengambil data kendaraan aktif
$query = "SELECT v.*, b.name as brand_name, 
          (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id ORDER BY is_primary DESC, id ASC LIMIT 1) as main_image 
          FROM vehicles v 
          JOIN brands b ON v.brand_id = b.id 
          WHERE v.status = 'active'";

if($search != '') {
    $query .= " AND (v.model LIKE '%".$conn->real_escape_string($search)."%' OR b.name LIKE '%".$conn->real_escape_string($search)."%')";
}
$query .= " ORDER BY v.bumped_until DESC, v.created_at DESC";
$result = $conn->query($query);

// Daftar kendaraan di wishlist (khusus pembeli)
$wishlist_ids = [];
$can_wishlist = !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'pembeli';
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'pembeli') {
    $conn->query("CREATE TABLE IF NOT EXISTS wishlists (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, vehicle_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_user_vehicle (user_id, vehicle_id), INDEX idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $wl = $conn->prepare("SELECT vehicle_id FROM wishlists WHERE user_id = ?");
    $wl->bind_param("i", $_SESSION['user_id']);
    $wl->execute();
    $wr = $wl->get_result();
    while ($w = $wr->fetch_assoc()) { $wishlist_ids[] = (int)$w['vehicle_id']; }
}
?>

<div class="flex flex-col w-full">
    <!-- Hero Section dengan Ambient Glow -->
    <div class="relative w-full overflow-hidden bg-surface-container py-16 lg:py-24">
        <div class="absolute -top-32 left-1/2 -translate-x-1/2 w-[900px] h-[340px] bg-gradient-to-b from-primary/20 via-surface-container-high/20 to-transparent blur-3xl pointer-events-none -z-10"></div>
        <div class="max-w-7xl mx-auto px-4 lg:px-8 text-center relative z-10">
            <div class="inline-flex items-center gap-2 bg-surface-container-lowest px-4 py-1.5 rounded-full text-on-surface-variant text-sm mb-6 shadow-sm border border-gray-100">
                <span class="inline-block w-2 h-2 rounded-full bg-tertiary"></span>
                <span>Standar Kurasi Otomotif Terverifikasi</span>
            </div>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold tracking-tight text-on-surface mb-6">Mobil Bekas Berkualitas,<br/>Bergaransi & Transparan 100%</h1>
            <p class="text-lg text-on-surface-variant max-w-2xl mx-auto mb-10">Setiap unit melalui audit komprehensif, dilengkapi kepastian legalitas mutlak, dan fitur GasNego untuk pengalaman transaksi terbaik.</p>
            
            <!-- Kotak Pencarian -->
            <div class="bg-surface-container-lowest rounded-2xl shadow-xl p-4 lg:p-6 max-w-4xl mx-auto text-left border border-gray-100">
                <form method="GET" action="index.php" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="md:col-span-9 flex flex-col gap-2">
                        <label class="text-sm font-semibold text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[18px] text-primary">search</span> Cari Model atau Merek Kendaraan
                        </label>
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Contoh: Honda HR-V, Innova Reborn..." class="w-full bg-surface-container-low px-4 py-3.5 rounded-xl border border-transparent focus:outline-none focus:border-primary focus:bg-surface-container-lowest transition-colors text-base text-on-surface">
                    </div>
                    <div class="md:col-span-3">
                        <button type="submit" class="w-full h-[54px] bg-primary text-on-primary font-bold rounded-xl hover:bg-primary-container transition-colors shadow-md flex justify-center items-center gap-2">
                            <span class="material-symbols-outlined text-[20px]">filter_alt</span> Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bagian Katalog -->
    <section class="w-full max-w-7xl mx-auto px-4 lg:px-8 mt-16 mb-20">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-8 border-b border-gray-200 pb-4">
            <h2 class="text-2xl font-bold text-on-surface flex items-center gap-2">
                Katalog Unit Tersedia 
                <span class="bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-semibold"><?php echo $result ? $result->num_rows : 0; ?> Unit</span>
            </h2>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 lg:gap-8">
            <?php if($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <article class="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                        <div>
                            <!-- Area Gambar -->
                            <div class="relative aspect-[4/3] overflow-hidden bg-surface-container-low">
                                <?php if($row['main_image']): ?>
                                    <img src="../<?php echo htmlspecialchars(ltrim(preg_replace('#^(\.\./)+#', '', str_replace('\\', '/', $row['main_image'])), '/')); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center text-gray-400 gap-2">
                                        <span class="material-symbols-outlined text-4xl">no_photography</span>
                                        <span class="text-sm">Tidak ada foto</span>
                                    </div>
                                <?php endif; ?>
                                <?php if($can_wishlist): $on = in_array((int)$row['id'], $wishlist_ids); ?>
                                <button type="button" data-wishlist data-vehicle-id="<?php echo $row['id']; ?>" data-api="../api/wishlist.php" data-login="../auth/login.php" onclick="toggleWishlist(this, event)" aria-label="Simpan ke Garasi" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"
                                    class="absolute top-3 right-3 z-10 w-10 h-10 rounded-full bg-surface-container-lowest/90 backdrop-blur-md shadow-md flex items-center justify-center hover:scale-110 transition-transform <?php echo $on ? 'text-error' : 'text-on-surface-variant'; ?>">
                                    <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' <?php echo $on ? 1 : 0; ?>;">favorite</span>
                                </button>
                                <?php endif; ?>
                                <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                                    <span class="inline-flex items-center gap-1 bg-surface-container-lowest/90 backdrop-blur-md px-2.5 py-1 rounded-md text-tertiary text-xs font-bold shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]">verified</span> Terverifikasi
                                    </span>
                                    <?php if($row['bumped_until'] && strtotime($row['bumped_until']) > time()): ?>
                                    <span class="inline-flex items-center gap-1 bg-yellow-400 text-yellow-900 px-2.5 py-1 rounded-md text-xs font-bold shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]">bolt</span> Disundul
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Konten Info -->
                            <div class="p-5">
                                <div class="flex justify-between items-center text-xs text-on-surface-variant font-bold uppercase tracking-wider mb-2">
                                    <span><?php echo htmlspecialchars($row['brand_name']); ?></span>
                                    <span class="flex items-center gap-1 bg-surface-container-low px-2 py-1 rounded"><span class="material-symbols-outlined text-[12px] text-primary">location_on</span> <?php echo htmlspecialchars($row['location']); ?></span>
                                </div>
                                <h3 class="text-lg font-bold text-on-surface line-clamp-1 group-hover:text-primary transition-colors mb-4">
                                    <?php echo htmlspecialchars($row['model']); ?>
                                </h3>
                                
                                <div class="grid grid-cols-2 gap-2 bg-surface-container-low/50 p-3 rounded-xl text-center text-sm text-on-surface-variant border border-gray-50">
                                    <div><span class="block text-on-surface font-bold text-base"><?php echo $row['year']; ?></span> <span class="text-xs">Tahun</span></div>
                                    <div><span class="block text-on-surface font-bold text-base"><?php echo ucfirst($row['condition_status']); ?></span> <span class="text-xs">Kondisi</span></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Harga dan CTA -->
                        <div class="p-5 pt-0 mt-auto">
                            <div class="bg-surface-container-low p-4 rounded-xl mb-4 border border-surface-container-high/50">
                                <span class="block text-xs text-on-surface-variant font-semibold mb-1">Harga OTR</span>
                                <span class="text-xl font-bold text-primary">Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></span>
                            </div>
                            <a href="detail_kendaraan.php?id=<?php echo $row['id']; ?>" class="w-full py-3 bg-surface text-on-surface rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-primary hover:text-on-primary border border-gray-200 hover:border-transparent transition-all shadow-sm">
                                <span>Lihat Detail</span> <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full flex flex-col items-center justify-center py-20 text-on-surface-variant bg-surface-container-lowest rounded-2xl border border-dashed border-gray-300">
                    <span class="material-symbols-outlined text-6xl text-gray-300 mb-4">search_off</span>
                    <h3 class="text-xl font-bold text-on-surface mb-2">Tidak ada kendaraan ditemukan</h3>
                    <p>Coba gunakan kata kunci lain atau kurangi filter pencarian.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($hl['cars'] || $hl['sales']): ?>
    <section class="w-full max-w-7xl mx-auto px-4 lg:px-8 mb-20">
        <?php if ($hl['cars']): $maxB = max(array_column($hl['brands'], 'unit') ?: [1]); ?>
        <div class="mb-8 border-b border-gray-200 pb-4">
            <h2 class="text-2xl font-bold text-on-surface">Mobil Terlaris</h2>
            <p class="text-sm text-on-surface-variant mt-1">Berdasarkan unit yang benar-benar terjual dalam 1 tahun terakhir.</p>
        </div>
        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 grid sm:grid-cols-2 gap-5">
                <?php foreach ($hl['cars'] as $i => $c): ?>
                <article class="bg-white rounded-2xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl transition-shadow flex flex-col">
                    <div class="relative aspect-[16/9] bg-surface-container-low overflow-hidden">
                        <?php if ($c['image']): ?><img src="../<?php echo oh($c['image']); ?>" alt="<?php echo oh($c['model']); ?>" loading="lazy" class="w-full h-full object-cover">
                        <?php else: ?><div class="w-full h-full flex items-center justify-center text-gray-300"><span class="material-symbols-outlined text-6xl">directions_car</span></div><?php endif; ?>
                        <span class="absolute top-3 left-3 w-9 h-9 rounded-full flex items-center justify-center font-extrabold shadow <?php echo $i === 0 ? 'bg-amber-400 text-amber-950' : 'bg-white text-on-surface'; ?>"><?php echo $i + 1; ?></span>
                    </div>
                    <div class="p-5">
                        <div class="text-[11px] text-on-surface-variant font-bold uppercase tracking-wider"><?php echo oh($c['brand']); ?></div>
                        <h3 class="text-lg font-bold line-clamp-1"><?php echo oh($c['model']); ?></h3>
                        <div class="flex items-center justify-between mt-3 gap-3">
                            <span class="inline-flex items-center gap-1 text-sm font-bold text-tertiary"><span class="material-symbols-outlined text-[18px]">local_fire_department</span> <?php echo (int)$c['unit']; ?> unit terjual</span>
                            <a href="index.php?q=<?php echo urlencode($c['model']); ?>" class="text-sm font-bold text-primary hover:underline">Cari unit serupa</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-lg font-extrabold">Merek Terlaris</h3>
                <p class="text-sm text-on-surface-variant mb-5">Jumlah mobil terjual per merek</p>
                <ol class="space-y-4">
                    <?php foreach ($hl['brands'] as $i => $b): ?>
                    <li>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <a href="index.php?q=<?php echo urlencode($b['name']); ?>" class="font-bold hover:text-primary"><span class="text-on-surface-variant font-semibold mr-1"><?php echo $i + 1; ?>.</span><?php echo oh($b['name']); ?></a>
                            <span class="font-bold text-on-surface-variant"><?php echo (int)$b['unit']; ?> unit</span>
                        </div>
                        <div class="h-2.5 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container" style="width: <?php echo round($b['unit'] / $maxB * 100); ?>%"></div></div>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($hl['sales']): ?>
        <div class="<?php echo $hl['cars'] ? 'mt-16 ' : ''; ?>mb-8 border-b border-gray-200 pb-4">
            <h2 class="text-2xl font-bold text-on-surface">Sales Terbaik</h2>
            <p class="text-sm text-on-surface-variant mt-1">Dinilai dari jumlah unit terjual, kehadiran, dan ulasan pelanggan selama 1 tahun terakhir.</p>
        </div>
        <div class="grid md:grid-cols-3 gap-5">
            <?php foreach ($hl['sales'] as $i => $s): $top = $i === 0; ?>
            <article class="bg-white rounded-2xl border <?php echo $top ? 'border-amber-300 ring-2 ring-amber-200 shadow-lg' : 'border-gray-100 shadow-sm'; ?> p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center text-xl font-extrabold <?php echo $top ? 'bg-amber-400 text-amber-950' : 'bg-primary/10 text-primary'; ?>"><?php echo oh(mb_strtoupper(mb_substr(trim($s['name']), 0, 1))); ?></div>
                    <div class="min-w-0">
                        <div class="font-extrabold text-lg truncate"><?php echo oh($s['name']); ?></div>
                        <div class="text-xs font-bold uppercase tracking-wider <?php echo $top ? 'text-amber-700' : 'text-on-surface-variant'; ?>"><?php echo $top ? 'Sales Terbaik' : 'Peringkat ' . ($i + 1); ?></div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-5 pt-5 border-t border-gray-100">
                    <div><div class="text-2xl font-extrabold"><?php echo (int)$s['unit']; ?></div><div class="text-xs text-on-surface-variant font-semibold">Unit terjual</div></div>
                    <div>
                    <?php if ($s['rating'] !== null): ?>
                        <div class="text-2xl font-extrabold"><?php echo number_format($s['rating'], 1, ',', '.'); ?><span class="text-sm text-on-surface-variant font-bold"> / 5</span></div>
                        <div class="text-xs text-on-surface-variant font-semibold"><span class="text-amber-500 tracking-wider"><?php $f = (int)round($s['rating']); echo str_repeat('★', $f) . str_repeat('☆', 5 - $f); ?></span> <?php echo (int)$s['reviews']; ?> ulasan</div>
                    <?php else: ?>
                        <div class="text-sm font-bold text-on-surface-variant mt-1">Belum ada ulasan</div>
                    <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>

<script src="../assets/js/wishlist.js"></script>
<?php require_once '../includes/footer.php'; ?>
