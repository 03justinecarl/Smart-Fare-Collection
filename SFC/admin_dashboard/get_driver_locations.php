<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Strict Admin Authentication
$isAdmin = !empty($_SESSION['admin_logged_in']) || ($_SESSION['logged_in'] && ($_SESSION['user_type'] ?? '') === 'admin');
if (!$isAdmin) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access - Admins Only']);
    exit;
}

// scope=active -> only drivers with fresh GPS (faster & smaller for map polling)
// scope=all (default) -> original full list and computed status
$scope = $_GET['scope'] ?? 'all';

if ($scope === 'active') {
    $sql = "SELECT d.user_id, dl.latitude, dl.longitude, dl.last_updated,
                   u.username, d.full_name, d.jeepney_route, d.license_number, u.last_seen,
                   CASE 
                       WHEN dl.last_updated >= NOW() - INTERVAL 2 MINUTE THEN 'active'
                       ELSE 'online'
                   END as status
            FROM drivers d
            JOIN users u ON d.user_id = u.id
            JOIN driver_locations dl ON d.user_id = dl.user_id
            WHERE u.user_type = 'driver'
              AND dl.latitude IS NOT NULL AND dl.longitude IS NOT NULL
              AND (dl.last_updated >= NOW() - INTERVAL 5 MINUTE OR u.last_seen >= NOW() - INTERVAL 5 MINUTE)
            ORDER BY dl.last_updated DESC";
} else {
    // Original behavior with updated 2min cutoff
    $sql = "SELECT d.user_id, dl.latitude, dl.longitude, dl.last_updated,
                   u.username, d.full_name, d.jeepney_route, d.license_number, u.last_seen,
                   CASE
                       WHEN dl.last_updated >= NOW() - INTERVAL 2 MINUTE THEN 'active'
                       WHEN u.last_seen >= NOW() - INTERVAL 5 MINUTE THEN 'online'
                       ELSE 'offline'
                   END as status
            FROM drivers d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN driver_locations dl ON d.user_id = dl.user_id
            WHERE u.user_type = 'driver'
            ORDER BY status='active' DESC, u.last_seen DESC";
}

$result = $conn->query($sql);

$drivers = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $drivers[] = $row;
    }
}

echo json_encode([
    'success' => true,
    'scope' => $scope,
    'drivers' => $drivers,
    'server_time' => date('c')
]);
?>
