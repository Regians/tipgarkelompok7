<?php
// Fungsi bersama untuk halaman laporan owner (penjualan, merek, marketing, reward).
date_default_timezone_set('Asia/Jakarta');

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

// Definisi "penjualan" = transaksi berstatus paid / completed (sama seperti dashboard owner).
// Tanggal penjualan = tanggal selesai (completed_at) bila ada, jika tidak tanggal transaksi.
const LAPORAN_SALE_DATE = "COALESCE(t.completed_at, t.transaction_date)";
const LAPORAN_SALE_OK   = "t.status IN ('paid', 'completed')";

/** Nama unit; hindari "Honda Honda Vario" bila model sudah memuat nama merek. */
function nama_unit($brand, $model) {
    return stripos($model, $brand) === 0 ? $model : $brand . ' ' . $model;
}

const LAPORAN_BULAN = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

/**
 * Ambil periode dari ?bulan=N. Hanya nilai yang diizinkan, selain itu pakai default.
 * Mengembalikan [jumlahBulan, tanggalMulai (Y-m-d), labelPeriode].
 * Periode = N bulan terakhir sampai hari ini (bukan hanya bulan kalender).
 */
function laporan_periode($default, array $allowed = [1, 3, 6, 12]) {
    $n = isset($_GET['bulan']) ? (int)$_GET['bulan'] : $default;
    if (!in_array($n, $allowed, true)) { $n = $default; }
    $start = date('Y-m-d', strtotime("-{$n} months"));
    $label = $n === 12 ? '1 Tahun Terakhir' : $n . ' Bulan Terakhir';
    return [$n, $start, $label, $allowed];
}

function laporan_tgl($ymd) {
    $t = strtotime($ymd);
    return date('j', $t) . ' ' . LAPORAN_BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** Navigasi antar laporan + pemilih periode. */
function laporan_nav($active, $bulan, array $allowed) {
    $items = [
        'laporan_penjualan.php'  => ['Penjualan',       'receipt_long'],
        'merek_terlaris.php'     => ['Merek Terlaris',  'directions_car'],
        'marketing_terbaik.php'  => ['Marketing Terbaik','emoji_events'],
        'reward_marketing.php'   => ['Reward Marketing', 'workspace_premium'],
    ];
    echo '<div class="flex flex-wrap items-center justify-between gap-4">';
    echo '<nav class="flex flex-wrap gap-2">';
    echo '<a href="dashboard.php" class="inline-flex items-center gap-1 px-4 py-2 rounded-xl text-sm font-bold bg-white border border-gray-100 text-on-surface-variant hover:bg-surface-container-low"><span class="material-symbols-outlined text-[18px]">arrow_back</span> Dashboard</a>';
    foreach ($items as $file => [$label, $icon]) {
        $on = $file === $active;
        $cls = $on ? 'bg-primary text-white shadow-sm' : 'bg-white border border-gray-100 text-on-surface-variant hover:bg-surface-container-low';
        echo '<a href="' . oh($file) . '" class="inline-flex items-center gap-1 px-4 py-2 rounded-xl text-sm font-bold ' . $cls . '"><span class="material-symbols-outlined text-[18px]">' . oh($icon) . '</span> ' . oh($label) . '</a>';
    }
    echo '</nav>';
    echo '<form method="get" class="flex items-center gap-2">';
    foreach ($_GET as $k => $v) {
        if ($k !== 'bulan' && is_scalar($v)) echo '<input type="hidden" name="' . oh($k) . '" value="' . oh($v) . '">';
    }
    echo '<label class="text-sm font-semibold text-on-surface-variant" for="bulan">Periode</label>';
    echo '<select id="bulan" name="bulan" onchange="this.form.submit()" class="bg-white border border-gray-200 rounded-xl px-3 py-2 text-sm font-semibold focus:outline-none">';
    foreach ($allowed as $n) {
        $lbl = $n === 12 ? '1 Tahun Terakhir' : $n . ' Bulan Terakhir';
        echo '<option value="' . $n . '"' . ($n === $bulan ? ' selected' : '') . '>' . oh($lbl) . '</option>';
    }
    echo '</select></form></div>';
}

/** Judul halaman laporan (hero kecil). */
function laporan_judul($judul, $sub, $periodeLabel, $start) {
    echo '<section class="rounded-3xl bg-gradient-to-br from-[#001a4d] via-primary to-primary-container text-white p-8 shadow-xl">';
    echo '<h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">' . oh($judul) . '</h1>';
    echo '<p class="text-white/75 mt-2 max-w-2xl">' . oh($sub) . '</p>';
    echo '<p class="text-white/60 text-sm mt-3 flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">date_range</span> '
        . oh($periodeLabel) . ' &middot; ' . oh(laporan_tgl($start)) . ' s/d ' . oh(laporan_tgl(date('Y-m-d'))) . '</p>';
    echo '</section>';
}

/** Jumlah hari kerja (Senin-Jumat) dalam rentang [from, to] inklusif. */
function hari_kerja($from, $to) {
    $a = strtotime($from); $b = strtotime($to);
    if ($a === false || $b === false || $a > $b) return 0;
    $n = 0;
    for ($t = $a; $t <= $b; $t += 86400) {
        if ((int)date('N', $t) <= 5) $n++;
    }
    return $n;
}

/**
 * Hitung skor reward semua sales (fitur #4) untuk periode dari $start sampai kemarin.
 * Bobot dalam persen; dinormalisasi bila total bukan 100.
 * Skor penjualan = omzet / omzet tertinggi; presensi = hadir / hari kerja (Sen-Jum);
 * review = rata-rata rating / 5. Dipakai laporan owner dan info "Sales Terbaik" untuk customer.
 * Mengembalikan array terurut dari skor tertinggi.
 */
function hitung_reward(mysqli $conn, $start, $wj = 50, $wp = 25, $wr = 25) {
    $wTotal = $wj + $wp + $wr;
    if ($wTotal <= 0) { $wj = 50; $wp = 25; $wr = 25; $wTotal = 100; }
    $startDt = $start . ' 00:00:00';
    $kemarin = date('Y-m-d', strtotime('-1 day'));
    $sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

// Penjualan per sales
$stmt = $conn->prepare("SELECT u.id, u.name, u.created_at, COUNT(t.id) AS unit, COALESCE(SUM(t.amount), 0) AS omzet
    FROM users u
    LEFT JOIN vehicles v ON v.seller_id = u.id
    LEFT JOIN transactions t ON t.vehicle_id = v.id AND $ok AND $sd >= ?
    WHERE u.role = 'sales' GROUP BY u.id, u.name, u.created_at");
$stmt->bind_param('s', $startDt); $stmt->execute();
$sales = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $sales[(int)$r['id']] = $r; }

// Presensi: hari kerja (Sen-Jum) yang sudah lewat, mulai dari periode atau sejak akun dibuat.
$hadir = [];
$stmt = $conn->prepare("SELECT a.sales_id, COUNT(*) AS n FROM attendance a JOIN users u ON u.id = a.sales_id
    WHERE a.work_date >= GREATEST(CAST(? AS DATE), DATE(u.created_at)) AND a.work_date <= ? AND WEEKDAY(a.work_date) < 5
    GROUP BY a.sales_id");
$stmt->bind_param('ss', $start, $kemarin); $stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $hadir[(int)$r['sales_id']] = (int)$r['n']; }

// Review dalam periode
$rev = [];
$stmt = $conn->prepare("SELECT sales_id, COUNT(*) AS n, AVG(rating) AS avg_rating FROM reviews WHERE created_at >= ? GROUP BY sales_id");
$stmt->bind_param('s', $startDt); $stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $rev[(int)$r['sales_id']] = $r; }

$maxOmzet = 0.0;
foreach ($sales as $s) { $maxOmzet = max($maxOmzet, (float)$s['omzet']); }

$rank = [];
foreach ($sales as $id => $s) {
    $mulai = max($start, date('Y-m-d', strtotime($s['created_at'])));
    $hk = hari_kerja($mulai, $kemarin);
    $h = min($hadir[$id] ?? 0, $hk);
    $skorJual  = $maxOmzet > 0 ? (float)$s['omzet'] / $maxOmzet * 100 : 0;
    $skorHadir = $hk > 0 ? $h / $hk * 100 : 0;
    $nRev = (int)($rev[$id]['n'] ?? 0);
    $avg = $nRev > 0 ? (float)$rev[$id]['avg_rating'] : 0;
    $skorRev = $avg / 5 * 100;
    $total = ($skorJual * $wj + $skorHadir * $wp + $skorRev * $wr) / $wTotal;
    $rank[] = ['id' => $id, 'name' => $s['name'], 'unit' => (int)$s['unit'], 'omzet' => (float)$s['omzet'],
        'hk' => $hk, 'hadir' => $h, 'nrev' => $nRev, 'avg' => $avg,
        'sj' => $skorJual, 'sh' => $skorHadir, 'sr' => $skorRev, 'total' => $total];
}
usort($rank, fn($a, $b) => [$b['total'], $b['omzet'], $a['name']] <=> [$a['total'], $a['omzet'], $b['name']]);

    return $rank;
}
