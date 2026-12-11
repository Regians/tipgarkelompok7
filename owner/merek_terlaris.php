<?php
require_once '../includes/auth_check.php';
require_role(['owner', 'admin']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php';
require_once '../includes/header.php';

// Default 1 tahun terakhir, khusus mobil (fitur #2).
[$bulan, $start, $periodeLabel, $allowed] = laporan_periode(12);
$startDt = $start . ' 00:00:00';
$sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

$stmt = $conn->prepare("SELECT b.name, COUNT(*) AS unit, SUM(t.amount) AS omzet, AVG(t.amount) AS rata
    FROM transactions t
    JOIN vehicles v ON v.id = t.vehicle_id
    JOIN brands b ON b.id = v.brand_id
    JOIN categories c ON c.id = v.category_id
    WHERE $ok AND c.type = 'mobil' AND $sd >= ?
    GROUP BY b.name
    ORDER BY unit DESC, omzet DESC, b.name ASC");
$stmt->bind_param('s', $startDt); $stmt->execute();
$brands = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Catatan: tabel brands menyimpan satu baris merek per kategori (mis. Toyota SUV, Toyota MPV),
// jadi pengelompokan memakai NAMA merek agar tidak terpecah.
// Model terlaris per merek (untuk kolom "Model terlaris")
$stmt = $conn->prepare("SELECT b.name AS brand_name, v.model, COUNT(*) AS unit
    FROM transactions t
    JOIN vehicles v ON v.id = t.vehicle_id
    JOIN brands b ON b.id = v.brand_id
    JOIN categories c ON c.id = v.category_id
    WHERE $ok AND c.type = 'mobil' AND $sd >= ?
    GROUP BY b.name, v.model ORDER BY unit DESC, v.model ASC");
$stmt->bind_param('s', $startDt); $stmt->execute();
$topModel = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    if (!isset($topModel[$r['brand_name']])) $topModel[$r['brand_name']] = $r['model'];
}

$totalUnit = 0; $totalOmzet = 0.0; $maxUnit = 1;
foreach ($brands as $b) { $totalUnit += (int)$b['unit']; $totalOmzet += (float)$b['omzet']; $maxUnit = max($maxUnit, (int)$b['unit']); }
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 space-y-8">
    <?php laporan_nav('merek_terlaris.php', $bulan, $allowed); ?>
    <?php laporan_judul('Merek Mobil Terlaris', 'Peringkat merek mobil berdasarkan unit yang benar-benar terjual (transaksi paid/completed), bukan jumlah stok di katalog.', $periodeLabel, $start); ?>

    <?php if ($brands): $top = $brands[0]; ?>
    <section class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Merek Terlaris</div>
            <div class="text-3xl font-extrabold mt-2 text-primary"><?php echo oh($top['name']); ?></div>
            <div class="text-sm text-on-surface-variant mt-1"><?php echo (int)$top['unit']; ?> unit terjual</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Total Mobil Terjual</div>
            <div class="text-3xl font-extrabold mt-2"><?php echo $totalUnit; ?> unit</div>
            <div class="text-sm text-on-surface-variant mt-1"><?php echo count($brands); ?> merek</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Total Omzet Mobil</div>
            <div class="text-3xl font-extrabold mt-2" title="<?php echo oh(rp_full($totalOmzet)); ?>"><?php echo oh(rp_short($totalOmzet)); ?></div>
        </div>
    </section>
    <?php endif; ?>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-extrabold">Peringkat Merek</h2>
            <p class="text-sm text-on-surface-variant">Diurutkan berdasarkan unit terjual, lalu omzet</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead><tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                    <th class="p-4 w-14">#</th><th class="p-4">Merek</th><th class="p-4">Unit Terjual</th><th class="p-4">Pangsa</th><th class="p-4">Model Terlaris</th><th class="p-4 text-right">Rata-rata Harga</th><th class="p-4 text-right">Omzet</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (!$brands): ?><tr><td colspan="7" class="p-8 text-center text-on-surface-variant">Belum ada penjualan mobil pada periode ini.</td></tr><?php endif; ?>
                <?php foreach ($brands as $i => $b):
                    $share = $totalUnit > 0 ? round($b['unit'] / $totalUnit * 100) : 0;
                    $w = round($b['unit'] / $maxUnit * 100); ?>
                    <tr class="hover:bg-surface-container-low/60">
                        <td class="p-4"><span class="w-7 h-7 rounded-full inline-flex items-center justify-center text-xs font-extrabold <?php echo $i === 0 ? 'bg-amber-400 text-amber-950' : 'bg-surface-container text-on-surface-variant'; ?>"><?php echo $i + 1; ?></span></td>
                        <td class="p-4 font-bold"><?php echo oh($b['name']); ?></td>
                        <td class="p-4 w-56">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2.5 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container" style="width: <?php echo $w; ?>%"></div></div>
                                <span class="font-bold w-14 text-right"><?php echo (int)$b['unit']; ?> unit</span>
                            </div>
                        </td>
                        <td class="p-4 font-semibold text-on-surface-variant"><?php echo $share; ?>%</td>
                        <td class="p-4"><?php echo oh($topModel[$b['name']] ?? '-'); ?></td>
                        <td class="p-4 text-right"><?php echo oh(rp_short($b['rata'])); ?></td>
                        <td class="p-4 text-right font-bold"><?php echo oh(rp_full($b['omzet'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require_once '../includes/footer.php'; ?>
