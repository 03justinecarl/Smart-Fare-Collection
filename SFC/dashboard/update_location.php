<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'driver') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// 1. Rate Limiting (Reject updates within 2 seconds)
$now = time();
if (isset($_SESSION['last_location_update']) && ($now - $_SESSION['last_location_update']) < 2) {
    echo json_encode(['success' => false, 'message' => 'Rate limit exceeded']);
    exit;
}
$_SESSION['last_location_update'] = $now;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

// Get JSON data
$input = json_decode(file_get_contents('php://input'), true);

// logging
$logEntry = date('Y-m-d H:i:s') . " - User: " . ($_SESSION['user_id'] ?? 'Guest') . " - Input: " . json_encode($input) . "\n";
file_put_contents('../debug_log.txt', $logEntry, FILE_APPEND);

$lat = $input['latitude'] ?? null;
$lng = $input['longitude'] ?? null;
$userId = $_SESSION['user_id'];

if ($lat === null || $lng === null) {
    echo json_encode(['success' => false, 'message' => 'Missing coordinates']);
    exit;
}

if (!is_numeric($lat) || !is_numeric($lng)) {
    echo json_encode(['success' => false, 'message' => 'Invalid coordinates']);
    exit;
}

$lat = (float)$lat;
$lng = (float)$lng;

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    echo json_encode(['success' => false, 'message' => 'Out of range coordinates']);
    exit;
}

// Insert or Update location
// Using ON DUPLICATE KEY UPDATE to handle both cases efficiently
$sql = "INSERT INTO driver_locations (user_id, latitude, longitude, last_updated) 
        VALUES (?, ?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE 
        latitude = VALUES(latitude), 
        longitude = VALUES(longitude), 
        last_updated = NOW()";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("idd", $userId, $lat, $lng);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB execution failed']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'DB preparation failed']);
}
?>
