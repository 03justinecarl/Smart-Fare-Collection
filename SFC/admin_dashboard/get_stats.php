<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

$stats = [
    'total_drivers' => 0,
    'active_now' => 0,
    'total_trips' => 0,
    'total_earnings' => 0
];

// 1. Total Drivers
$sql = "SELECT COUNT(*) as count FROM drivers";
$res = $conn->query($sql);
if ($res) $stats['total_drivers'] = $res->fetch_assoc()['count'];

// 2. Active Now
$sql = "SELECT COUNT(*) as count FROM driver_locations WHERE last_updated >= NOW() - INTERVAL 10 MINUTE";
$res = $conn->query($sql);
if ($res) $stats['active_now'] = $res->fetch_assoc()['count'];

// 3. Stats from Journeys
$sql = "SELECT COUNT(*) as trips, SUM(total_earnings) as earnings FROM journeys WHERE status = 'completed'";
$res = $conn->query($sql);
if ($res) {
    $row = $res->fetch_assoc();
    $stats['total_trips'] = $row['trips'];
    $stats['total_earnings'] = (float)$row['earnings'];
}

echo json_encode(['success' => true, 'stats' => $stats]);
?>
