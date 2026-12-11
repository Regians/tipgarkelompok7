<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$search = isset($_GET['q']) ? $_GET['q'] : '';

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

$vehicles = [];
$asset_root = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets');
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $image_path = $row['main_image'] ?? '';
        while (strpos($image_path, '../') === 0) {
            $image_path = substr($image_path, 3);
        }
        $image_path = ltrim(str_replace('\\', '/', $image_path), '/');
        $absolute_image_path = $image_path !== ''
            ? realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $image_path))
            : false;
        if (
            $asset_root === false ||
            $absolute_image_path === false ||
            stripos($absolute_image_path, $asset_root . DIRECTORY_SEPARATOR) !== 0
        ) {
            $image_path = '';
        }
        $row['main_image'] = $image_path;
        $vehicles[] = $row;
    }
}

echo json_encode([
    'status' => 'success',
    'count' => count($vehicles),
    'data' => $vehicles
]);
?>
