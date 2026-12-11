<?php
// Data sorotan untuk customer: mobil & merek terlaris (fitur #2) dan sales terbaik (fitur #3).
// Hanya menampilkan angka yang aman dibagikan ke publik (unit terjual, rating); omzet tidak ikut.
require_once __DIR__ . '/laporan_helper.php';

/** Path gambar relatif root proyek, hanya bila file benar-benar ada di folder assets. */
function highlight_image_path($path) {
    $path = (string)$path;
    while (strpos($path, '../') === 0) { $path = substr($path, 3); }
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if ($path === '') return '';
    $root = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets');
    $abs  = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($root === false || $abs === false || stripos($abs, $root . DIRECTORY_SEPARATOR) !== 0) return '';
    return $path;
}

function get_highlights(mysqli $conn, $bulan = 12) {
    $bulan = (int)$bulan > 0 ? (int)$bulan : 12;
    $start = date('Y-m-d', strtotime("-{$bulan} months"));
    $startDt = $start . ' 00:00:00';
    $sd = LAPORAN_SALE_DATE; $ok = LAPORAN_SALE_OK;

    // Merek mobil terlaris (digabung per NAMA merek)
    $stmt = $conn->prepare("SELECT b.name, COUNT(*) AS unit
        FROM transactions t JOIN vehicles v ON v.id = t.vehicle_id
        JOIN brands b ON b.id = v.brand_id JOIN categories c ON c.id = v.category_id
        WHERE $ok AND c.type = 'mobil' AND $sd >= ?
        GROUP BY b.name ORDER BY unit DESC, b.name ASC LIMIT 5");
    $stmt->bind_param('s', $startDt); $stmt->execute();
    $brands = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $brands[] = ['name' => $r['name'], 'unit' => (int)$r['unit']];
    }

    // Mobil (model) terlaris + foto salah satu unit model tsb
    $stmt = $conn->prepare("SELECT b.name AS brand, v.model, COUNT(*) AS unit, MAX(v.id) AS vid
        FROM transactions t JOIN vehicles v ON v.id = t.vehicle_id
        JOIN brands b ON b.id = v.brand_id JOIN categories c ON c.id = v.category_id
        WHERE $ok AND c.type = 'mobil' AND $sd >= ?
        GROUP BY b.name, v.model ORDER BY unit DESC, MAX($sd) DESC, v.model ASC LIMIT 4");
    $stmt->bind_param('s', $startDt); $stmt->execute();
    $carRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // ambil semua hasil dulu sebelum prepare berikutnya
    $cars = [];
    $imgStmt = $conn->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1");
    foreach ($carRows as $r) {
        $vid = (int)$r['vid'];
        $imgStmt->bind_param('i', $vid); $imgStmt->execute();
        $im = $imgStmt->get_result()->fetch_assoc();
        $cars[] = ['brand' => $r['brand'], 'model' => $r['model'], 'unit' => (int)$r['unit'],
                   'image' => highlight_image_path($im['image_path'] ?? '')];
    }

    // Sales terbaik: skor gabungan penjualan + presensi + review (bobot default 50/25/25)
    $sales = [];
    foreach (hitung_reward($conn, $start, 50, 25, 25) as $r) {
        if ($r['unit'] < 1) continue;           // belum pernah menjual: tidak ditampilkan
        $sales[] = ['name' => $r['name'], 'unit' => $r['unit'],
                    'rating' => $r['nrev'] > 0 ? round($r['avg'], 1) : null, 'reviews' => $r['nrev'],
                    'skor' => round($r['total'], 1)];
        if (count($sales) >= 3) break;
    }

    return ['periode_bulan' => $bulan, 'start' => $start, 'brands' => $brands, 'cars' => $cars, 'sales' => $sales];
}
