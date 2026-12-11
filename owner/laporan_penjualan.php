<?php
require_once '../includes/auth_check.php';
require_role(['owner', 'admin']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php';
require_once '../includes/header.php';

// Default 3 bulan terakhir (fitur #1).
[$bulan, $start, $periodeLabel, $allowed] = laporan_periode(3);
$startDt = $start . ' 00:00:00';
$sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

// Ringkasan
$stmt = $conn->prepare("SELECT COUNT(*) AS unit, COALESCE(SUM(t.amount),0) AS omzet
    FROM transactions t WHERE $ok AND $sd >= ?");
$stmt->bind_param('s', $startDt); $stmt->execute();
$sum = $stmt->get_result()->fetch_assoc();
$unit = (int)$sum['unit']; $omzet = (float)$sum['omzet'];

// Per bulan (semua bulan dalam periode ditampilkan, termasuk yang 0)
$perBulan = [];
for ($i = $bulan; $i >= 0; $i--) {
    $k = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
    if ($k >= date('Y-m', strtotime($start))) $perBulan[$k] = ['unit' => 0, 'omzet' => 0.0];
}
$stmt = $conn->prepare("SELECT DATE_FORMAT($sd, '%Y-%m') AS ym, COUNT(*) AS unit, SUM(t.amount) AS omzet
    FROM transactions t WHERE $ok AND $sd >= ? GROUP BY ym");
$stmt->bind_param('s', $startDt); $stmt->execute();
$r = $stmt->get_result();
while ($row = $r->fetch_assoc()) {
    $perBulan[$row['ym']] = ['unit' => (int)$row['unit'], 'omzet' => (float)$row['omzet']];
}
ksort($perBulan);
$maxUnit = 1; foreach ($perBulan as $m) { $maxUnit = max($maxUnit, $m['unit']); }

// Model / kendaraan terlaris (diurutkan jumlah unit, lalu omzet)
$stmt = $conn->prepare("SELECT b.name AS brand, v.model, c.type, COUNT(*) AS unit, SUM(t.amount) AS omzet
    FROM transactions t
    JOIN vehicles v ON v.id = t.vehicle_id
    JOIN brands b ON b.id = v.brand_id
    JOIN categories c ON c.id = v.category_id
    WHERE $ok AND $sd >= ?
    GROUP BY b.name, v.model, c.type
    ORDER BY unit DESC, omzet DESC, b.name ASC, v.model ASC LIMIT 10");
$stmt->bind_param('s', $startDt); $stmt->execute();
$topModel = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Mobil vs motor
$stmt = $conn->prepare("SELECT c.type, COUNT(*) AS unit, SUM(t.amount) AS omzet
    FROM transactions t JOIN vehicles v ON v.id = t.vehicle_id JOIN categories c ON c.id = v.category_id
    WHERE $ok AND $sd >= ? GROUP BY c.type");
$stmt->bind_param('s', $startDt); $stmt->execute();
$perTipe = ['mobil' => ['unit' => 0, 'omzet' => 0], 'motor' => ['unit' => 0, 'omzet' => 0]];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) { $perTipe[$row['type']] = ['unit' => (int)$row['unit'], 'omzet' => (float)$row['omzet']]; }

// Daftar transaksi penjualan
$stmt = $conn->prepare("SELECT t.id, $sd AS tgl, t.amount, t.status, b.name AS brand, v.model, c.type,
        s.name AS sales_name, bu.name AS buyer_name
    FROM transactions t
    JOIN vehicles v ON v.id = t.vehicle_id
    JOIN brands b ON b.id = v.brand_id
    JOIN categories c ON c.id = v.category_id
    JOIN users s ON s.id = v.seller_id
    JOIN users bu ON bu.id = t.buyer_id
    WHERE $ok AND $sd >= ?
    ORDER BY tgl DESC");
$stmt->bind_param('s', $startDt); $stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 space-y-8">
    <?php laporan_nav('laporan_penjualan.php', $bulan, $allowed); ?>
    <?php laporan_judul('Laporan Penjualan Terbanyak', 'Unit terjual, omzet, dan kendaraan paling laku pada periode terpilih. Hanya transaksi berstatus paid/completed yang dihitung.', $periodeLabel, $start); ?>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ([
            ['Unit Terjual', $unit, 'sell', 'bg-primary/10 text-primary'],
            ['Total Omzet', rp_short($omzet), 'payments', 'bg-tertiary/10 text-tertiary'],
            ['Mobil Terjual', $perTipe['mobil']['unit'], 'directions_car', 'bg-amber-100 text-amber-700'],
            ['Motor Terjual', $perTipe['motor']['unit'], 'two_wheeler', 'bg-rose-100 text-rose-600'],
        ] as $k): ?>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center <?php echo $k[3]; ?>"><span class="material-symbols-outlined"><?php echo $k[2]; ?></span></div>
            <div class="text-3xl font-extrabold mt-4" <?php if ($k[0] === 'Total Omzet') echo 'title="' . oh(rp_full($omzet)) . '"'; ?>><?php echo oh($k[1]); ?></div>
            <div class="text-sm text-on-surface-variant font-semibold mt-1"><?php echo oh($k[0]); ?></div>
        </div>
        <?php endforeach; ?>
    </section>

    <section class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Penjualan per Bulan</h2>
            <p class="text-sm text-on-surface-variant mb-6">Jumlah unit terjual tiap bulan</p>
            <div class="space-y-4">
                <?php foreach ($perBulan as $ym => $m): [$y, $mo] = explode('-', $ym); $w = round($m['unit'] / $maxUnit * 100); ?>
                <div>
                    <div class="flex justify-between text-sm mb-1"><span class="font-semibold"><?php echo oh(LAPORAN_BULAN[(int)$mo] . ' ' . $y); ?></span><span class="text-on-surface-variant font-bold"><?php echo $m['unit']; ?> unit &middot; <?php echo oh(rp_short($m['omzet'])); ?></span></div>
                    <div class="h-2.5 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container" style="width: <?php echo $w; ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-extrabold">Kendaraan Terlaris</h2>
            <p class="text-sm text-on-surface-variant mb-6">10 teratas berdasarkan unit terjual</p>
            <?php if (!$topModel): ?>
                <p class="text-sm text-on-surface-variant">Belum ada penjualan pada periode ini.</p>
            <?php else: ?>
            <ol class="space-y-3">
                <?php foreach ($topModel as $i => $m): ?>
                <li class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 <?php echo $i === 0 ? 'bg-amber-400 text-amber-950' : 'bg-surface-container text-on-surface-variant'; ?>"><?php echo $i + 1; ?></span>
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold truncate"><?php echo oh(nama_unit($m['brand'], $m['model'])); ?></div>
                        <div class="text-xs text-on-surface-variant capitalize"><?php echo oh($m['type']); ?></div>
                    </div>
                    <div class="text-right shrink-0"><div class="font-bold"><?php echo (int)$m['unit']; ?> unit</div><div class="text-xs text-on-surface-variant"><?php echo oh(rp_short($m['omzet'])); ?></div></div>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-extrabold">Rincian Transaksi <span class="ml-2 align-middle bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-bold"><?php echo count($daftar); ?></span></h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead><tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                    <th class="p-4">Tanggal</th><th class="p-4">Kendaraan</th><th class="p-4">Sales</th><th class="p-4">Pembeli</th><th class="p-4">Status</th><th class="p-4 text-right">Nilai</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (!$daftar): ?><tr><td colspan="6" class="p-8 text-center text-on-surface-variant">Belum ada penjualan pada periode ini.</td></tr><?php endif; ?>
                <?php foreach ($daftar as $d): ?>
                    <tr class="hover:bg-surface-container-low/60">
                        <td class="p-4 whitespace-nowrap"><?php echo oh(laporan_tgl($d['tgl'])); ?></td>
                        <td class="p-4 font-semibold"><?php echo oh(nama_unit($d['brand'], $d['model'])); ?></td>
                        <td class="p-4"><?php echo oh($d['sales_name']); ?></td>
                        <td class="p-4"><?php echo oh($d['buyer_name']); ?></td>
                        <td class="p-4"><span class="inline-block px-3 py-1 rounded-full text-xs font-bold <?php echo $d['status'] === 'completed' ? 'bg-tertiary/10 text-tertiary' : 'bg-amber-100 text-amber-700'; ?>"><?php echo $d['status'] === 'completed' ? 'Selesai' : 'Dibayar'; ?></span></td>
                        <td class="p-4 text-right font-bold"><?php echo oh(rp_full($d['amount'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require_once '../includes/footer.php'; ?>
