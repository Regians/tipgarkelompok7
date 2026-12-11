<?php
require_once '../includes/auth_check.php';
require_role(['owner', 'admin']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php';
require_once '../includes/header.php';

// Default 1 tahun terakhir (fitur #3). Peringkat berdasarkan penjualan saja;
// untuk penilaian gabungan presensi + review lihat reward_marketing.php.
[$bulan, $start, $periodeLabel, $allowed] = laporan_periode(12);
$startDt = $start . ' 00:00:00';
$sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

$stmt = $conn->prepare("SELECT u.id, u.name,
        COUNT(t.id) AS unit,
        COALESCE(SUM(t.amount), 0) AS omzet,
        COALESCE(AVG(t.amount), 0) AS rata,
        (SELECT COUNT(*) FROM vehicles vv WHERE vv.seller_id = u.id AND vv.status = 'active') AS unit_aktif,
        (SELECT COUNT(*) FROM conversations cv WHERE cv.sales_id = u.id AND cv.created_at >= ?) AS chat
    FROM users u
    LEFT JOIN vehicles v ON v.seller_id = u.id
    LEFT JOIN transactions t ON t.vehicle_id = v.id AND $ok AND $sd >= ?
    WHERE u.role = 'sales'
    GROUP BY u.id, u.name
    ORDER BY omzet DESC, unit DESC, u.name ASC");
$stmt->bind_param('ss', $startDt, $startDt); $stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sumOmzet = 0.0; $sumUnit = 0; $maxOmzet = 0.0;
foreach ($rows as $r) { $sumOmzet += (float)$r['omzet']; $sumUnit += (int)$r['unit']; $maxOmzet = max($maxOmzet, (float)$r['omzet']); }
$medal = ['bg-amber-400 text-amber-950', 'bg-slate-300 text-slate-800', 'bg-orange-300 text-orange-950'];
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 space-y-8">
    <?php laporan_nav('marketing_terbaik.php', $bulan, $allowed); ?>
    <?php laporan_judul('Marketing Berprestasi Terbaik', 'Peringkat sales berdasarkan nilai penjualan yang berhasil (paid/completed) pada periode terpilih.', $periodeLabel, $start); ?>

    <?php $podium = array_filter(array_slice($rows, 0, 3), fn($r) => (int)$r['unit'] > 0); ?>
    <?php if ($podium): ?>
    <section class="grid md:grid-cols-3 gap-4">
        <?php foreach ($podium as $i => $r): ?>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm <?php echo $i === 0 ? 'ring-2 ring-amber-300' : ''; ?>">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold <?php echo $medal[$i]; ?>"><?php echo $i + 1; ?></span>
                <div class="min-w-0"><div class="font-extrabold text-lg truncate"><?php echo oh($r['name']); ?></div>
                <?php if ($i === 0): ?><div class="text-xs font-bold text-amber-700 uppercase tracking-wider">Marketing terbaik</div><?php endif; ?></div>
            </div>
            <div class="grid grid-cols-2 gap-3 mt-5">
                <div><div class="text-2xl font-extrabold"><?php echo (int)$r['unit']; ?></div><div class="text-xs text-on-surface-variant font-semibold">Unit terjual</div></div>
                <div><div class="text-2xl font-extrabold text-primary" title="<?php echo oh(rp_full($r['omzet'])); ?>"><?php echo oh(rp_short($r['omzet'])); ?></div><div class="text-xs text-on-surface-variant font-semibold">Omzet</div></div>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-extrabold">Peringkat Seluruh Sales</h2>
            <p class="text-sm text-on-surface-variant">Diurutkan berdasarkan omzet, lalu unit terjual</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead><tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                    <th class="p-4 w-14">#</th><th class="p-4">Sales</th><th class="p-4 text-center">Unit Terjual</th><th class="p-4 text-center">Unit Aktif</th><th class="p-4 text-center">Chat Masuk</th><th class="p-4">Kontribusi Omzet</th><th class="p-4 text-right">Omzet</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (!$rows): ?><tr><td colspan="7" class="p-8 text-center text-on-surface-variant">Belum ada data sales.</td></tr><?php endif; ?>
                <?php foreach ($rows as $i => $r): $share = $sumOmzet > 0 ? round($r['omzet'] / $sumOmzet * 100) : 0; ?>
                    <tr class="hover:bg-surface-container-low/60">
                        <td class="p-4"><span class="w-7 h-7 rounded-full inline-flex items-center justify-center text-xs font-extrabold <?php echo ($i < 3 && (int)$r['unit'] > 0) ? $medal[$i] : 'bg-surface-container text-on-surface-variant'; ?>"><?php echo $i + 1; ?></span></td>
                        <td class="p-4 font-bold"><?php echo oh($r['name']); ?></td>
                        <td class="p-4 text-center font-semibold"><?php echo (int)$r['unit']; ?></td>
                        <td class="p-4 text-center"><?php echo (int)$r['unit_aktif']; ?></td>
                        <td class="p-4 text-center"><?php echo (int)$r['chat']; ?></td>
                        <td class="p-4 w-48"><div class="flex items-center gap-2"><div class="flex-1 h-2 bg-surface-container rounded-full overflow-hidden"><div class="h-full rounded-full bg-tertiary" style="width: <?php echo $share; ?>%"></div></div><span class="text-xs font-bold text-on-surface-variant w-9 text-right"><?php echo $share; ?>%</span></div></td>
                        <td class="p-4 text-right font-bold"><?php echo oh(rp_full($r['omzet'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <p class="text-sm text-on-surface-variant">Ingin penilaian yang juga memperhitungkan presensi dan review customer? Lihat <a class="text-primary font-bold hover:underline" href="reward_marketing.php?bulan=<?php echo $bulan; ?>">Laporan Reward Marketing</a>.</p>
</div>
<?php require_once '../includes/footer.php'; ?>
