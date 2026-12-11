<?php
require_once '../includes/auth_check.php';
require_role(['sales']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php'; // set timezone Asia/Jakarta + helper

$sales_id = (int)$_SESSION['user_id'];
$today = date('Y-m-d');
$flash = ''; $flashOk = true;

// Check-in: sekali per hari, hanya hari kerja (Senin-Jumat).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in'])) {
    if ((int)date('N') > 5) {
        $flash = 'Hari ini bukan hari kerja (Senin-Jumat), presensi tidak diperlukan.'; $flashOk = false;
    } else {
        $note = trim((string)($_POST['note'] ?? ''));
        if (function_exists('mb_substr')) { $note = mb_substr($note, 0, 255); } else { $note = substr($note, 0, 255); }
        $note = $note === '' ? null : $note;
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT IGNORE INTO attendance (sales_id, work_date, check_in, note) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('isss', $sales_id, $today, $now, $note);
        $stmt->execute();
        if ($stmt->affected_rows > 0) { $flash = 'Presensi berhasil dicatat pukul ' . date('H:i') . ' WIB.'; }
        else { $flash = 'Anda sudah presensi hari ini.'; $flashOk = false; }
    }
}

require_once '../includes/header.php';

$stmt = $conn->prepare("SELECT check_in FROM attendance WHERE sales_id = ? AND work_date = ?");
$stmt->bind_param('is', $sales_id, $today); $stmt->execute();
$sudah = $stmt->get_result()->fetch_assoc();

// Rekap bulan ini
$awalBulan = date('Y-m-01');
$stmt = $conn->prepare("SELECT work_date, check_in, note FROM attendance WHERE sales_id = ? AND work_date >= ? ORDER BY work_date DESC");
$stmt->bind_param('is', $sales_id, $awalBulan); $stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$hadirBulanIni = count($riwayat);
$kerjaBulanIni = hari_kerja($awalBulan, $today);
$hariIni = ['', 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
?>
<div class="max-w-3xl mx-auto px-4 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-3xl font-extrabold">Presensi Sales</h1>
        <p class="text-on-surface-variant mt-1"><?php echo oh($hariIni[(int)date('N')] . ', ' . laporan_tgl($today)); ?></p>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold <?php echo $flashOk ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>"><?php echo oh($flash); ?></div>
    <?php endif; ?>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <?php if ($sudah): ?>
            <div class="flex items-center gap-3 text-tertiary"><span class="material-symbols-outlined text-4xl">check_circle</span>
                <div><div class="font-extrabold text-lg">Sudah presensi hari ini</div><div class="text-sm text-on-surface-variant">Check-in pukul <?php echo oh(date('H:i', strtotime($sudah['check_in']))); ?> WIB</div></div></div>
        <?php elseif ((int)date('N') > 5): ?>
            <div class="flex items-center gap-3 text-on-surface-variant"><span class="material-symbols-outlined text-4xl">weekend</span><div class="font-semibold">Akhir pekan, tidak ada presensi.</div></div>
        <?php else: ?>
            <form method="post" class="space-y-4">
                <label class="block text-sm font-semibold">Catatan (opsional)
                    <input type="text" name="note" maxlength="255" placeholder="Mis. kunjungan ke showroom" class="mt-1 w-full p-3 rounded-lg bg-surface-container-low">
                </label>
                <button type="submit" name="check_in" value="1" class="w-full inline-flex items-center justify-center gap-2 bg-primary text-white font-bold py-3 rounded-xl hover:bg-primary-container transition-colors">
                    <span class="material-symbols-outlined">how_to_reg</span> Check-in Sekarang
                </button>
            </form>
        <?php endif; ?>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-extrabold">Riwayat Bulan Ini</h2>
            <span class="bg-primary/10 text-primary text-sm px-3 py-1 rounded-full font-bold"><?php echo $hadirBulanIni; ?> / <?php echo $kerjaBulanIni; ?> hari kerja</span>
        </div>
        <table class="w-full text-left">
            <thead><tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant"><th class="p-4">Tanggal</th><th class="p-4">Jam</th><th class="p-4">Catatan</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            <?php if (!$riwayat): ?><tr><td colspan="3" class="p-8 text-center text-on-surface-variant">Belum ada presensi bulan ini.</td></tr><?php endif; ?>
            <?php foreach ($riwayat as $r): ?>
                <tr><td class="p-4"><?php echo oh(laporan_tgl($r['work_date'])); ?></td><td class="p-4"><?php echo oh(date('H:i', strtotime($r['check_in']))); ?></td><td class="p-4 text-on-surface-variant"><?php echo oh($r['note'] ?? '-'); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require_once '../includes/footer.php'; ?>
