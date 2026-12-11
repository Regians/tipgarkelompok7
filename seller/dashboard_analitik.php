<?php
require_once '../includes/auth_check.php';
require_role('sales');
require_once '../config/database.php';
require_once '../includes/header.php';

$seller_id = (int) $_SESSION['user_id'];

if (!function_exists('oh')) {
    function oh($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('rp_full')) {
    function rp_full($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
}
if (!function_exists('rp_short')) {
    function rp_short($n) {
        $n = (float)$n;
        if ($n >= 1000000000) return 'Rp ' . rtrim(rtrim(number_format($n / 1000000000, 1, ',', '.'), '0'), ',') . ' M';
        if ($n >= 1000000) return 'Rp ' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}

// ---------- Data ----------
$stmt = $conn->prepare("SELECT
    COUNT(*) AS total,
    COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active_count,
    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
    COALESCE(SUM(CASE WHEN status = 'terjual' THEN 1 ELSE 0 END), 0) AS sold_count,
    COALESCE(SUM(CASE WHEN status = 'active' THEN price ELSE 0 END), 0) AS inv_value
    FROM vehicles WHERE seller_id = ?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT
    COALESCE(SUM(CASE WHEN t.status IN ('paid', 'completed') THEN t.amount ELSE 0 END), 0) AS revenue,
    COALESCE(SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_booking
    FROM transactions t JOIN vehicles v ON v.id = t.vehicle_id
    WHERE v.seller_id = ?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$trx = $stmt->get_result()->fetch_assoc();

$convCount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM conversations WHERE sales_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $seller_id);
    $stmt->execute();
    $convCount = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
}

$stmt = $conn->prepare("SELECT v.*, b.name AS brand_name,
    (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS main_image
    FROM vehicles v
    JOIN brands b ON v.brand_id = b.id
    WHERE v.seller_id = ?
    ORDER BY v.created_at DESC");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$rows = [];
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $rows[] = $r; }

// ---------- Turunan ----------
$total   = (int)$stats['total'];
$active  = (int)$stats['active_count'];
$pending = (int)$stats['pending_count'];
$sold    = (int)$stats['sold_count'];
$other   = max(0, $total - $active - $pending - $sold);
$denom   = max(1, $total);
$pA = round($active / $denom * 100, 1);
$pP = round($pending / $denom * 100, 1);
$pS = round($sold / $denom * 100, 1);
$pO = max(0, round(100 - $pA - $pP - $pS, 1));
$s1 = $pA;
$s2 = min(100, $pA + $pP);
$s3 = min(100, $pA + $pP + $pS);

$hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tanggal = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 space-y-8">

    <!-- HERO -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#001a4d] via-primary to-primary-container text-white p-8 md:p-10 shadow-xl">
        <div class="absolute -top-20 -right-16 w-72 h-72 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-10 w-80 h-80 bg-tertiary-container/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div>
                <span class="inline-flex items-center gap-2 bg-white/10 border border-white/20 backdrop-blur px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">
                    <span class="material-symbols-outlined text-[16px]">storefront</span> Dashboard Sales
                </span>
                <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight mt-4">Halo, <?php echo oh($_SESSION['name'] ?? 'Sales'); ?></h1>
                <p class="text-white/75 mt-2 max-w-xl">Kelola katalog kendaraan dan tanggapi negosiasi pelanggan dengan cepat.</p>
                <p class="text-white/60 text-sm mt-3 flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">calendar_today</span> <?php echo oh($tanggal); ?></p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="../chat/index.php" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white text-primary font-bold hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-[20px]">chat</span> Pesan Pelanggan
                </a>
                <a href="add_listing.php" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-white/40 font-bold hover:bg-white/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span> Pasang Iklan Baru
                </a>
            </div>
        </div>

        <div class="relative grid sm:grid-cols-3 gap-4 mt-8">
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Nilai Inventori Aktif</div>
                <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($stats['inv_value'])); ?>"><?php echo oh(rp_short($stats['inv_value'])); ?></div>
                <div class="text-sm text-white/65 mt-1">Total harga <?php echo $active; ?> iklan aktif</div>
            </div>
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Nilai Transaksi Berhasil</div>
                <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($trx['revenue'])); ?>"><?php echo oh(rp_short($trx['revenue'])); ?></div>
                <div class="text-sm text-white/65 mt-1">Dari <?php echo $sold; ?> unit terjual</div>
            </div>
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Booking Menunggu</div>
                <div class="text-3xl font-extrabold mt-2"><?php echo (int)$trx['pending_booking']; ?></div>
                <div class="text-sm text-white/65 mt-1">Booking dari pembeli yang belum selesai</div>
            </div>
        </div>
    </section>

    <!-- KPI -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ([
            ['Total Iklan',          $total,   'inventory_2',  'bg-primary/10 text-primary'],
            ['Iklan Aktif',          $active,  'check_circle', 'bg-tertiary/10 text-tertiary'],
            ['Menunggu Verifikasi',  $pending, 'hourglass_top','bg-amber-100 text-amber-700'],
            ['Terjual',              $sold,    'sell',         'bg-rose-100 text-rose-600'],
        ] as $kpi): ?>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center <?php echo $kpi[3]; ?>">
                <span class="material-symbols-outlined"><?php echo $kpi[2]; ?></span>
            </div>
            <div class="text-3xl font-extrabold mt-4"><?php echo (int)$kpi[1]; ?></div>
            <div class="text-sm text-on-surface-variant font-semibold mt-1"><?php echo oh($kpi[0]); ?></div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- DONUT + AKSI CEPAT -->
    <section class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Komposisi Status Iklan</h2>
            <p class="text-sm text-on-surface-variant mb-6">Sebaran status seluruh iklan Anda</p>
            <div class="flex items-center gap-6">
                <div class="relative w-36 h-36 shrink-0 rounded-full" style="background: <?php echo $total > 0
                    ? "conic-gradient(#006242 0 {$s1}%, #f59e0b {$s1}% {$s2}%, #004ac6 {$s2}% {$s3}%, #cbd5e1 {$s3}% 100%)"
                    : '#e5eeff'; ?>;">
                    <div class="absolute inset-4 bg-white rounded-full flex flex-col items-center justify-center">
                        <span class="text-2xl font-extrabold leading-none"><?php echo $total; ?></span>
                        <span class="text-[11px] text-on-surface-variant font-semibold">Total iklan</span>
                    </div>
                </div>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#006242"></span><span class="font-semibold">Aktif</span><span class="text-on-surface-variant"><?php echo $active; ?></span></li>
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#f59e0b"></span><span class="font-semibold">Menunggu</span><span class="text-on-surface-variant"><?php echo $pending; ?></span></li>
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#004ac6"></span><span class="font-semibold">Terjual</span><span class="text-on-surface-variant"><?php echo $sold; ?></span></li>
                    <?php if ($other > 0): ?>
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#cbd5e1"></span><span class="font-semibold">Lainnya</span><span class="text-on-surface-variant"><?php echo $other; ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Aksi Cepat</h2>
            <p class="text-sm text-on-surface-variant mb-6">Pintasan untuk pekerjaan sehari-hari</p>
            <div class="grid sm:grid-cols-3 gap-4">
                <a href="add_listing.php" class="group p-5 rounded-2xl bg-surface border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center mb-4 group-hover:bg-primary group-hover:text-white transition-colors"><span class="material-symbols-outlined">add_circle</span></div>
                    <div class="font-bold">Pasang Iklan Baru</div>
                    <div class="text-sm text-on-surface-variant mt-1">Tambahkan unit ke katalog.</div>
                </a>
                <a href="../chat/index.php" class="group p-5 rounded-2xl bg-surface border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-tertiary/10 text-tertiary flex items-center justify-center mb-4 group-hover:bg-tertiary group-hover:text-white transition-colors"><span class="material-symbols-outlined">forum</span></div>
                    <div class="font-bold">Pesan Pelanggan</div>
                    <div class="text-sm text-on-surface-variant mt-1"><?php echo $convCount; ?> percakapan</div>
                </a>
                <a href="<?php echo BASE_URL; ?>/index.html" class="group p-5 rounded-2xl bg-surface border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center mb-4 group-hover:bg-amber-500 group-hover:text-white transition-colors"><span class="material-symbols-outlined">directions_car</span></div>
                    <div class="font-bold">Lihat Katalog</div>
                    <div class="text-sm text-on-surface-variant mt-1">Cek tampilan iklan di sisi pembeli.</div>
                </a>
            </div>
        </div>
    </section>

    <!-- INVENTORI -->
    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold">Inventori Kendaraan <span class="ml-2 align-middle bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-bold"><span id="inv-count"><?php echo count($rows); ?></span> unit</span></h2>
                <p class="text-sm text-on-surface-variant">Semua iklan yang Anda pasang</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 bg-surface-container-low rounded-xl px-3">
                    <span class="material-symbols-outlined text-primary text-[20px]">search</span>
                    <input id="inv-search" type="text" placeholder="Cari kendaraan..." class="bg-transparent py-2.5 text-sm focus:outline-none w-48">
                </div>
                <select id="inv-status" class="bg-surface-container-low rounded-xl px-3 py-2.5 text-sm font-semibold focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="pending">Menunggu</option>
                    <option value="terjual">Terjual</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <th class="p-4">Kendaraan</th><th class="p-4">Harga</th><th class="p-4">Status</th><th class="p-4">Tahun</th><th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="inv-body" class="divide-y divide-gray-100 text-sm">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="py-14 text-center text-on-surface-variant">
                        <span class="material-symbols-outlined text-5xl text-gray-300 block mb-2">inventory_2</span>
                        Anda belum memiliki iklan kendaraan.<br>
                        <a href="add_listing.php" class="text-primary font-bold hover:underline mt-2 inline-block">Pasang iklan pertama Anda</a>
                    </td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row):
                    $img = $row['main_image'] ? ltrim(preg_replace('#^(\.\./)+#', '', str_replace('\\', '/', $row['main_image'])), '/') : '';
                    $name = $row['brand_name'] . ' ' . $row['model'];
                    $st = $row['status'];
                    if ($st === 'active') { $badge = 'bg-tertiary/10 text-tertiary'; $label = 'Aktif'; }
                    elseif ($st === 'pending') { $badge = 'bg-amber-100 text-amber-700'; $label = 'Menunggu'; }
                    elseif ($st === 'terjual') { $badge = 'bg-primary/10 text-primary'; $label = 'Terjual'; }
                    else { $badge = 'bg-gray-100 text-gray-700'; $label = ucfirst($st); } ?>
                    <tr class="inv-row hover:bg-surface-container-low/60 transition-colors" data-status="<?php echo oh($st); ?>" data-search="<?php echo oh(strtolower($name)); ?>">
                        <td class="p-4">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-12 rounded-lg overflow-hidden bg-surface-container shrink-0 flex items-center justify-center">
                                    <?php if ($img): ?><img src="../<?php echo oh($img); ?>" alt="" loading="lazy" class="w-full h-full object-cover" onerror="this.style.display='none'"><?php else: ?><span class="material-symbols-outlined text-gray-400">no_photography</span><?php endif; ?>
                                </div>
                                <div>
                                    <div class="font-bold"><?php echo oh($name); ?></div>
                                    <div class="text-xs text-on-surface-variant">ID: <?php echo (int)$row['id']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="p-4 font-bold">Rp <?php echo number_format((float)$row['price'], 0, ',', '.'); ?></td>
                        <td class="p-4"><span class="inline-block px-3 py-1 rounded-full text-xs font-bold <?php echo $badge; ?>"><?php echo oh($label); ?></span></td>
                        <td class="p-4"><?php echo (int)$row['year']; ?></td>
                        <td class="p-4 text-right whitespace-nowrap">
                            <a href="../views/detail_kendaraan.php?id=<?php echo (int)$row['id']; ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-gray-200 font-semibold text-on-surface-variant hover:border-primary hover:text-primary transition-colors"><span class="material-symbols-outlined text-[16px]">visibility</span> Lihat</a>
                            <a href="edit_listing.php?id=<?php echo (int)$row['id']; ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary text-white font-semibold hover:bg-primary-container transition-colors ml-1"><span class="material-symbols-outlined text-[16px]">edit</span> Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                    <tr id="inv-empty" class="hidden"><td colspan="5" class="p-10 text-center text-on-surface-variant">Tidak ada kendaraan yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
(function () {
    const search = document.getElementById('inv-search');
    const status = document.getElementById('inv-status');
    const rows = document.querySelectorAll('.inv-row');
    const count = document.getElementById('inv-count');
    const empty = document.getElementById('inv-empty');
    function apply() {
        const q = search.value.trim().toLowerCase();
        const st = status.value;
        let n = 0;
        rows.forEach(r => {
            const ok = (!q || r.dataset.search.includes(q)) && (!st || r.dataset.status === st);
            r.classList.toggle('hidden', !ok);
            if (ok) n++;
        });
        count.textContent = n;
        if (rows.length) empty.classList.toggle('hidden', n !== 0);
    }
    search.addEventListener('input', apply);
    status.addEventListener('change', apply);
})();
</script>
<?php require_once '../includes/footer.php'; ?>
