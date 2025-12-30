<?php
session_start();
header('Content-Type: application/json');
require_once '../config.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'driver') {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'start') {
    $stmt = $conn->prepare("INSERT INTO journeys (user_id, start_time, status) VALUES (?, NOW(), 'ongoing')");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'DB error']);
        exit;
    }
    $stmt->bind_param('i', $userId);
    $ok = $stmt->execute();
    if (!$ok) {
        echo json_encode(['success' => false, 'message' => 'Could not start journey']);
        exit;
    }
    echo json_encode(['success' => true, 'journey_id' => $conn->insert_id]);
    exit;
}

if ($action === 'stop') {
    $journeyId = (int)($_POST['journey_id'] ?? 0);
    $passengers = (int)($_POST['passengers'] ?? 0);
    $earnings = (float)($_POST['earnings'] ?? 0);
    $totalKm = (float)($_POST['total_km'] ?? 0);

    if ($journeyId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid journey']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE journeys 
        SET end_time = NOW(), total_passengers = ?, total_earnings = ?, total_km = ?, status = 'completed'
        WHERE id = ? AND user_id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'DB error']);
        exit;
    }
    $stmt->bind_param('iddii', $passengers, $earnings, $totalKm, $journeyId, $userId);
    $ok = $stmt->execute();
    if (!$ok) {
        echo json_encode(['success' => false, 'message' => 'Could not stop journey']);
        exit;
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'check_status') {
    $stmt = $conn->prepare("SELECT id, start_time FROM journeys WHERE user_id = ? AND status = 'ongoing' ORDER BY id DESC LIMIT 1");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'DB error']);
        exit;
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'active' => true, 'journey_id' => $row['id'], 'start_time' => $row['start_time']]);
    } else {
        echo json_encode(['success' => true, 'active' => false]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);

