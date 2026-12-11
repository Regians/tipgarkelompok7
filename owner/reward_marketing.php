<?php
require_once '../includes/auth_check.php';
require_role(['owner', 'admin']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php';
require_once '../includes/header.php';

// Fitur #4: skor reward = penjualan + presensi + review customer, dengan bobot yang bisa diatur.
[$bulan, $start, $periodeLabel, $allowed] = laporan_periode(12);
$startDt = $start . ' 00:00:00';
$today = date('Y-m-d');
$kemarin = date('Y-m-d', strtotime('-1 day'));
$sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

// Bobot (persen). Default 50/25/25; dinormalisasi bila total bukan 100.
$wj = isset($_GET['w_jual'])   ? max(0, min(100, (int)$_GET['w_jual']))   : 50;
$wp = isset($_GET['w_hadir'])  ? max(0, min(100, (int)$_GET['w_hadir']))  : 25;
$wr = isset($_GET['w_review']) ? max(0, min(100, (int)$_GET['w_review'])) : 25;
if ($wj + $wp + $wr === 0) { $wj = 50; $wp = 25; $wr = 25; }
$wTotal = $wj + $wp + $wr;

$rank = hitung_reward($conn, $start, $wj, $wp, $wr);

function predikat($t) {
    if ($t >= 80) return ['Sangat Baik', 'bg-tertiary/10 text-tertiary'];
    if ($t >= 60) return ['Baik', 'bg-primary/10 text-primary'];
    if ($t >= 40) return ['Cukup', 'bg-amber-100 text-amber-700'];
    return ['Perlu Ditingkatkan', 'bg-rose-100 text-rose-600'];
}
$medal = ['bg-amber-400 text-amber-950', 'bg-slate-300 text-slate-800', 'bg-orange-300 text-orange-950'];

// Review terbaru
$stmt = $conn->prepare("SELECT r.rating, r.comment, r.created_at, s.name AS sales_name, bu.name AS buyer_name
    FROM reviews r JOIN users s ON s.id = r.sales_id JOIN users bu ON bu.id = r.buyer_id
    WHERE r.created_at >= ? ORDER BY r.created_at DESC LIMIT 8");
$stmt->bind_param('s', $startDt); $stmt->execute();
$latest = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8 space-y-8">
    <?php laporan_nav('reward_marketing.php', $bulan, $allowed); ?>
    <?php laporan_judul('Reward Marketing Terbaik', 'Penilaian gabungan tiga indikator: penjualan, presensi, dan review customer. Peringkat 1 adalah kandidat penerima reward.', $periodeLabel, $start); ?>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-lg font-extrabold">Bobot Penilaian</h2>
        <p class="text-sm text-on-surface-variant mb-4">Atur bobot (%) lalu hitung ulang. Jika totalnya bukan 100, bobot dinormalisasi otomatis.</p>
        <form method="get" class="flex flex-wrap items-end gap-4">
            <input type="hidden" name="bulan" value="<?php echo $bulan; ?>">
            <?php foreach ([['w_jual', 'Penjualan', $wj], ['w_hadir', 'Presensi', $wp], ['w_review', 'Review Customer', $wr]] as [$n, $l, $v]): ?>
            <label class="text-sm font-semibold"><?php echo $l; ?>
                <input type="number" name="<?php echo $n; ?>" min="0" max="100" value="<?php echo $v; ?>" class="mt-1 block w-28 p-2.5 rounded-lg bg-surface-container-low">
            </label>
            <?php endforeach; ?>
            <button class="px-5 py-2.5 bg-primary text-white font-bold rounded-lg hover:bg-primary-container transition-colors">Hitung Ulang</button>
        </form>
        <p class="text-xs text-on-surface-variant mt-4 leading-relaxed">
            <b>Skor penjualan</b> = omzet sales &divide; omzet tertinggi &times; 100. &nbsp;
            <b>Skor presensi</b> = hari hadir &divide; hari kerja (Senin-Jumat, sampai kemarin) &times; 100. &nbsp;
            <b>Skor review</b> = rata-rata rating &divide; 5 &times; 100 (0 bila belum ada review).
        </p>
    </section>

    <?php if ($rank && $rank[0]['total'] > 0): ?>
    <section class="grid md:grid-cols-3 gap-4">
        <?php foreach (array_slice($rank, 0, 3) as $i => $r): [$pl, $pc] = predikat($r['total']); ?>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm <?php echo $i === 0 ? 'ring-2 ring-amber-300' : ''; ?>">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold <?php echo $medal[$i]; ?>"><?php echo $i + 1; ?></span>
                <div class="min-w-0"><div class="font-extrabold text-lg truncate"><?php echo oh($r['name']); ?></div>
                <?php if ($i === 0): ?><div class="text-xs font-bold text-amber-700 uppercase tracking-wider">Kandidat reward</div><?php endif; ?></div>
            </div>
            <div class="flex items-end justify-between mt-5">
                <div class="text-4xl font-extrabold text-primary"><?php echo number_format($r['total'], 1, ',', '.'); ?></div>
                <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $pc; ?>"><?php echo $pl; ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100"><h2 class="text-xl font-extrabold">Rincian Skor per Indikator</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead><tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                    <th class="p-4 w-14">#</th><th class="p-4">Sales</th>
                    <th class="p-4">Penjualan (<?php echo $wj; ?>%)</th><th class="p-4">Presensi (<?php echo $wp; ?>%)</th><th class="p-4">Review (<?php echo $wr; ?>%)</th>
                    <th class="p-4 text-right">Skor Akhir</th><th class="p-4">Predikat</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (!$rank): ?><tr><td colspan="7" class="p-8 text-center text-on-surface-variant">Belum ada data sales.</td></tr><?php endif; ?>
                <?php foreach ($rank as $i => $r): [$pl, $pc] = predikat($r['total']); ?>
                    <tr class="hover:bg-surface-container-low/60">
                        <td class="p-4"><span class="w-7 h-7 rounded-full inline-flex items-center justify-center text-xs font-extrabold <?php echo $i < 3 && $r['total'] > 0 ? $medal[$i] : 'bg-surface-container text-on-surface-variant'; ?>"><?php echo $i + 1; ?></span></td>
                        <td class="p-4 font-bold"><?php echo oh($r['name']); ?></td>
                        <td class="p-4"><div class="font-semibold"><?php echo number_format($r['sj'], 1, ',', '.'); ?></div><div class="text-xs text-on-surface-variant"><?php echo $r['unit']; ?> unit &middot; <?php echo oh(rp_short($r['omzet'])); ?></div></td>
                        <td class="p-4"><div class="font-semibold"><?php echo number_format($r['sh'], 1, ',', '.'); ?></div><div class="text-xs text-on-surface-variant"><?php echo $r['hadir']; ?> / <?php echo $r['hk']; ?> hari kerja</div></td>
                        <td class="p-4"><div class="font-semibold"><?php echo number_format($r['sr'], 1, ',', '.'); ?></div><div class="text-xs text-on-surface-variant"><?php echo $r['nrev'] ? number_format($r['avg'], 1, ',', '.') . ' / 5 dari ' . $r['nrev'] . ' review' : 'Belum ada review'; ?></div></td>
                        <td class="p-4 text-right text-xl font-extrabold text-primary"><?php echo number_format($r['total'], 1, ',', '.'); ?></td>
                        <td class="p-4"><span class="inline-block px-3 py-1 rounded-full text-xs font-bold <?php echo $pc; ?>"><?php echo $pl; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-lg font-extrabold mb-4">Review Customer Terbaru</h2>
        <?php if (!$latest): ?><p class="text-sm text-on-surface-variant">Belum ada review pada periode ini.</p><?php endif; ?>
        <ul class="divide-y divide-gray-100">
            <?php foreach ($latest as $l): ?>
            <li class="py-3">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-amber-500 tracking-wider"><?php echo str_repeat('★', (int)$l['rating']) . str_repeat('☆', 5 - (int)$l['rating']); ?></span>
                    <span class="font-semibold"><?php echo oh($l['sales_name']); ?></span>
                    <span class="text-on-surface-variant">&middot; oleh <?php echo oh($l['buyer_name']); ?> &middot; <?php echo oh(laporan_tgl($l['created_at'])); ?></span>
                </div>
                <?php if ($l['comment']): ?><p class="text-sm text-on-surface-variant mt-1"><?php echo oh($l['comment']); ?></p><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require_once '../includes/footer.php'; ?>
