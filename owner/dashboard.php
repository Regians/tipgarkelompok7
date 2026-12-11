<?php
require_once '../includes/auth_check.php';
require_role(['owner', 'admin']);
require_once '../config/database.php';
require_once '../includes/header.php';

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
if (!function_exists('initial_of')) {
    function initial_of($name) {
        $name = trim((string)$name);
        if ($name === '') return '?';
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($name, 0, 1)) : strtoupper(substr($name, 0, 1));
    }
}

// ---------- Data ----------
$stats = $conn->query("SELECT
    COUNT(*) AS total_units,
    COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active_units,
    COALESCE(SUM(CASE WHEN status = 'terjual' THEN 1 ELSE 0 END), 0) AS sold_units,
    (SELECT COUNT(*) FROM transactions WHERE status IN ('paid', 'completed')) AS successful_sales,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE status IN ('paid', 'completed')) AS sales_revenue
    FROM vehicles")->fetch_assoc();

$inv = $conn->query("SELECT COALESCE(AVG(price), 0) AS avg_price, COALESCE(SUM(price), 0) AS inv_value
    FROM vehicles WHERE status = 'active'")->fetch_assoc();

$brands = [];
$brandRes = $conn->query("SELECT b.name, COUNT(v.id) AS c
    FROM vehicles v JOIN brands b ON b.id = v.brand_id
    GROUP BY b.id, b.name ORDER BY c DESC, b.name ASC LIMIT 6");
if ($brandRes) { while ($r = $brandRes->fetch_assoc()) { $brands[] = $r; } }

$salesRows = [];
$salesRes = $conn->query("SELECT u.name AS sales_name, COUNT(v.id) AS total_units,
    COALESCE(SUM(CASE WHEN v.status = 'active' THEN 1 ELSE 0 END), 0) AS active_units,
    COALESCE(SUM(CASE WHEN v.status = 'terjual' THEN 1 ELSE 0 END), 0) AS sold_units,
    COALESCE((SELECT SUM(t.amount) FROM transactions t
        JOIN vehicles tv ON tv.id = t.vehicle_id
        WHERE tv.seller_id = u.id AND t.status IN ('paid', 'completed')), 0) AS revenue
    FROM users u
    LEFT JOIN vehicles v ON v.seller_id = u.id
    WHERE u.role = 'sales'
    GROUP BY u.id, u.name
    ORDER BY revenue DESC, u.name ASC");
if ($salesRes) { while ($r = $salesRes->fetch_assoc()) { $salesRows[] = $r; } }

$catalogRows = [];
$catRes = $conn->query("SELECT v.id, v.model, v.year, v.price, v.status, b.name AS brand_name, u.name AS sales_name,
    (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS main_image
    FROM vehicles v
    JOIN brands b ON b.id = v.brand_id
    JOIN users u ON u.id = v.seller_id
    ORDER BY v.created_at DESC");
if ($catRes) { while ($r = $catRes->fetch_assoc()) { $catalogRows[] = $r; } }

// ---------- Turunan ----------
$total   = (int)$stats['total_units'];
$active  = (int)$stats['active_units'];
$sold    = (int)$stats['sold_units'];
$other   = max(0, $total - $active - $sold);
$denom   = max(1, $total);
$pActive = round($active / $denom * 100, 1);
$pSold   = round($sold / $denom * 100, 1);
$pOther  = max(0, round(100 - $pActive - $pSold, 1));
$stopA   = $pActive;
$stopB   = min(100, $pActive + $pSold);
$sellThrough = round($sold / $denom * 100);
$totalRevenue = (float)$stats['sales_revenue'];
$maxBrand = 1;
foreach ($brands as $b) { $maxBrand = max($maxBrand, (int)$b['c']); }
$sumSalesRevenue = 0;
foreach ($salesRows as $s) { $sumSalesRevenue += (float)$s['revenue']; }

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
                    <span class="material-symbols-outlined text-[16px]">monitoring</span> Dashboard Owner
                </span>
                <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight mt-4">Halo, <?php echo oh($_SESSION['name'] ?? 'Owner'); ?></h1>
                <p class="text-white/75 mt-2 max-w-xl">Pantau performa katalog dan laporan transaksi seluruh sales dalam satu tempat.</p>
                <p class="text-white/60 text-sm mt-3 flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">calendar_today</span> <?php echo oh($tanggal); ?></p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="<?php echo BASE_URL; ?>/index.html" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white text-primary font-bold hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-[20px]">storefront</span> Lihat Katalog
                </a>
                <a href="#katalog-table" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-white/40 font-bold hover:bg-white/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">table_rows</span> Daftar Unit
                </a>
            </div>
        </div>

        <div class="relative grid sm:grid-cols-3 gap-4 mt-8">
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Nilai Transaksi Berhasil</div>
                <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($totalRevenue)); ?>"><?php echo oh(rp_short($totalRevenue)); ?></div>
                <div class="text-sm text-white/65 mt-1"><?php echo (int)$stats['successful_sales']; ?> transaksi berhasil</div>
            </div>
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Nilai Inventori Aktif</div>
                <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($inv['inv_value'])); ?>"><?php echo oh(rp_short($inv['inv_value'])); ?></div>
                <div class="text-sm text-white/65 mt-1">Total harga <?php echo $active; ?> unit aktif</div>
            </div>
            <div class="bg-white/10 border border-white/15 backdrop-blur rounded-2xl p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-white/70">Rata-rata Harga Unit</div>
                <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($inv['avg_price'])); ?>"><?php echo oh(rp_short($inv['avg_price'])); ?></div>
                <div class="text-sm text-white/65 mt-1">Dari unit yang masih aktif</div>
            </div>
        </div>
    </section>

    <!-- KPI -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ([
            ['Total Unit',         $total,                          'directions_car',  'bg-primary/10 text-primary'],
            ['Unit Aktif',         $active,                         'check_circle',    'bg-tertiary/10 text-tertiary'],
            ['Unit Terjual',       $sold,                           'sell',            'bg-amber-100 text-amber-700'],
            ['Tingkat Terjual',    $sellThrough . '%',              'trending_up',     'bg-rose-100 text-rose-600'],
        ] as $kpi): ?>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center <?php echo $kpi[3]; ?>">
                <span class="material-symbols-outlined"><?php echo $kpi[2]; ?></span>
            </div>
            <div class="text-3xl font-extrabold mt-4"><?php echo oh($kpi[1]); ?></div>
            <div class="text-sm text-on-surface-variant font-semibold mt-1"><?php echo oh($kpi[0]); ?></div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- LAPORAN -->
    <section class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ([
            ['laporan_penjualan.php', 'Penjualan 3 Bulan', 'Unit & omzet terbanyak', 'receipt_long'],
            ['merek_terlaris.php',    'Merek Mobil Terlaris', 'Peringkat 1 tahun terakhir', 'directions_car'],
            ['marketing_terbaik.php', 'Marketing Terbaik', 'Prestasi sales 1 tahun', 'emoji_events'],
            ['reward_marketing.php',  'Reward Marketing', 'Penjualan, presensi, review', 'workspace_premium'],
        ] as $lk): ?>
        <a href="<?php echo $lk[0]; ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"><span class="material-symbols-outlined"><?php echo $lk[3]; ?></span></div>
            <div><div class="font-extrabold"><?php echo $lk[1]; ?></div><div class="text-sm text-on-surface-variant"><?php echo $lk[2]; ?></div></div>
        </a>
        <?php endforeach; ?>
    </section>

    <!-- GRAFIK -->
    <section class="grid lg:grid-cols-3 gap-6">
        <!-- Donut status -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Komposisi Status Unit</h2>
            <p class="text-sm text-on-surface-variant mb-6">Perbandingan unit aktif dan terjual</p>
            <div class="flex items-center gap-6">
                <div class="relative w-36 h-36 shrink-0 rounded-full" style="background: conic-gradient(#006242 0 <?php echo $stopA; ?>%, #004ac6 <?php echo $stopA; ?>% <?php echo $stopB; ?>%, #cbd5e1 <?php echo $stopB; ?>% 100%);">
                    <div class="absolute inset-4 bg-white rounded-full flex flex-col items-center justify-center">
                        <span class="text-2xl font-extrabold leading-none"><?php echo $total; ?></span>
                        <span class="text-[11px] text-on-surface-variant font-semibold">Total unit</span>
                    </div>
                </div>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#006242"></span><span class="font-semibold">Aktif</span><span class="text-on-surface-variant"><?php echo $active; ?> (<?php echo $pActive; ?>%)</span></li>
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#004ac6"></span><span class="font-semibold">Terjual</span><span class="text-on-surface-variant"><?php echo $sold; ?> (<?php echo $pSold; ?>%)</span></li>
                    <?php if ($other > 0): ?>
                    <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:#cbd5e1"></span><span class="font-semibold">Lainnya</span><span class="text-on-surface-variant"><?php echo $other; ?> (<?php echo $pOther; ?>%)</span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Merek teratas -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Merek Terbanyak</h2>
            <p class="text-sm text-on-surface-variant mb-6">Jumlah unit per merek di katalog</p>
            <?php if (empty($brands)): ?>
                <p class="text-sm text-on-surface-variant">Belum ada data.</p>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($brands as $b): $w = round(((int)$b['c'] / $maxBrand) * 100); ?>
                <div>
                    <div class="flex justify-between text-sm mb-1"><span class="font-semibold"><?php echo oh($b['name']); ?></span><span class="text-on-surface-variant font-bold"><?php echo (int)$b['c']; ?> unit</span></div>
                    <div class="h-2.5 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container" style="width: <?php echo $w; ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Peringkat sales -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Peringkat Sales</h2>
            <p class="text-sm text-on-surface-variant mb-6">Berdasarkan nilai transaksi berhasil</p>
            <?php if (empty($salesRows)): ?>
                <p class="text-sm text-on-surface-variant">Belum ada data sales.</p>
            <?php else: ?>
            <ol class="space-y-4">
                <?php foreach (array_slice($salesRows, 0, 5) as $i => $s):
                    $share = $sumSalesRevenue > 0 ? round(((float)$s['revenue'] / $sumSalesRevenue) * 100) : 0; ?>
                <li class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 <?php echo $i === 0 ? 'bg-amber-400 text-amber-950' : 'bg-surface-container text-on-surface-variant'; ?>"><?php echo $i + 1; ?></span>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between text-sm"><span class="font-semibold truncate"><?php echo oh($s['sales_name']); ?></span><span class="font-bold text-primary shrink-0 ml-2"><?php echo oh(rp_short($s['revenue'])); ?></span></div>
                        <div class="h-1.5 bg-surface-container rounded-full overflow-hidden mt-1.5"><div class="h-full rounded-full bg-tertiary" style="width: <?php echo $share; ?>%"></div></div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </section>

    <!-- LAPORAN PER SALES -->
    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-extrabold">Laporan per Sales</h2>
            <p class="text-sm text-on-surface-variant">Ringkasan unit dan transaksi setiap sales</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <th class="p-4">Sales</th><th class="p-4 text-center">Total Unit</th><th class="p-4 text-center">Aktif</th><th class="p-4 text-center">Terjual</th><th class="p-4">Tingkat Terjual</th><th class="p-4 text-right">Nilai Transaksi Berhasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (empty($salesRows)): ?>
                    <tr><td colspan="6" class="p-8 text-center text-on-surface-variant">Belum ada data sales.</td></tr>
                <?php endif; ?>
                <?php foreach ($salesRows as $row):
                    $tu = (int)$row['total_units']; $su = (int)$row['sold_units'];
                    $rate = $tu > 0 ? round($su / $tu * 100) : 0; ?>
                    <tr class="hover:bg-surface-container-low/60 transition-colors">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center font-extrabold"><?php echo oh(initial_of($row['sales_name'])); ?></div>
                                <span class="font-semibold"><?php echo oh($row['sales_name']); ?></span>
                            </div>
                        </td>
                        <td class="p-4 text-center font-semibold"><?php echo $tu; ?></td>
                        <td class="p-4 text-center"><span class="inline-block min-w-[2rem] px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-bold text-sm"><?php echo (int)$row['active_units']; ?></span></td>
                        <td class="p-4 text-center"><span class="inline-block min-w-[2rem] px-2 py-0.5 rounded-full bg-primary/10 text-primary font-bold text-sm"><?php echo $su; ?></span></td>
                        <td class="p-4 w-48">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-primary" style="width: <?php echo $rate; ?>%"></div></div>
                                <span class="text-xs font-bold text-on-surface-variant w-9 text-right"><?php echo $rate; ?>%</span>
                            </div>
                        </td>
                        <td class="p-4 text-right font-bold"><?php echo oh(rp_full($row['revenue'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- SELURUH KATALOG -->
    <section id="katalog-table" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden scroll-mt-24">
        <div class="p-6 border-b border-gray-100 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold">Seluruh Katalog <span class="ml-2 align-middle bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-bold"><span id="cat-count"><?php echo count($catalogRows); ?></span> unit</span></h2>
                <p class="text-sm text-on-surface-variant">Semua kendaraan dari seluruh sales</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 bg-surface-container-low rounded-xl px-3">
                    <span class="material-symbols-outlined text-primary text-[20px]">search</span>
                    <input id="cat-search" type="text" placeholder="Cari kendaraan / sales..." class="bg-transparent py-2.5 text-sm focus:outline-none w-56">
                </div>
                <select id="cat-status" class="bg-surface-container-low rounded-xl px-3 py-2.5 text-sm font-semibold focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="terjual">Terjual</option>
                </select>
            </div>
        </div>
        <div class="overflow-auto max-h-[560px]">
            <table class="w-full text-left">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <th class="p-4">Kendaraan</th><th class="p-4">Sales</th><th class="p-4">Tahun</th><th class="p-4">Harga</th><th class="p-4">Status</th>
                    </tr>
                </thead>
                <tbody id="cat-body" class="divide-y divide-gray-100">
                <?php foreach ($catalogRows as $item):
                    $img = $item['main_image'] ? ltrim(preg_replace('#^(\.\./)+#', '', str_replace('\\', '/', $item['main_image'])), '/') : '';
                    $name = $item['brand_name'] . ' ' . $item['model'];
                    $st = $item['status'];
                    if ($st === 'active') { $badge = 'bg-tertiary/10 text-tertiary'; $label = 'Aktif'; }
                    elseif ($st === 'terjual') { $badge = 'bg-primary/10 text-primary'; $label = 'Terjual'; }
                    else { $badge = 'bg-amber-100 text-amber-700'; $label = ucfirst($st); } ?>
                    <tr class="cat-row hover:bg-surface-container-low/60 transition-colors" data-status="<?php echo oh($st); ?>" data-search="<?php echo oh(strtolower($name . ' ' . $item['sales_name'])); ?>">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-16 h-12 rounded-lg overflow-hidden bg-surface-container shrink-0 flex items-center justify-center">
                                    <?php if ($img): ?><img src="../<?php echo oh($img); ?>" alt="" loading="lazy" class="w-full h-full object-cover" onerror="this.style.display='none'"><?php else: ?><span class="material-symbols-outlined text-gray-400">no_photography</span><?php endif; ?>
                                </div>
                                <?php if ($st === 'active'): ?>
                                    <a class="font-semibold text-primary hover:underline" href="../views/detail_kendaraan.php?id=<?php echo (int)$item['id']; ?>"><?php echo oh($name); ?></a>
                                <?php else: ?>
                                    <span class="font-semibold"><?php echo oh($name); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="p-4 text-on-surface-variant"><?php echo oh($item['sales_name']); ?></td>
                        <td class="p-4"><?php echo (int)$item['year']; ?></td>
                        <td class="p-4 font-bold"><?php echo oh(rp_full($item['price'])); ?></td>
                        <td class="p-4"><span class="inline-block px-3 py-1 rounded-full text-xs font-bold <?php echo $badge; ?>"><?php echo oh($label); ?></span></td>
                    </tr>
                <?php endforeach; ?>
                    <tr id="cat-empty" class="hidden"><td colspan="5" class="p-10 text-center text-on-surface-variant">Tidak ada kendaraan yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
(function () {
    const search = document.getElementById('cat-search');
    const status = document.getElementById('cat-status');
    const rows = document.querySelectorAll('.cat-row');
    const count = document.getElementById('cat-count');
    const empty = document.getElementById('cat-empty');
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
        empty.classList.toggle('hidden', n !== 0);
    }
    search.addEventListener('input', apply);
    status.addEventListener('change', apply);
})();
</script>
<?php require_once '../includes/footer.php'; ?>
