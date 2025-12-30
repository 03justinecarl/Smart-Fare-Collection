<?php
session_start();
require_once '../config.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
$stmt->bind_param('i', $userId);
$ok = $stmt->execute();

echo json_encode(['success' => $ok]);
?>
