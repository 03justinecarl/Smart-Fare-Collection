<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

// Strict Admin Authentication
$isAdmin = !empty($_SESSION['admin_logged_in']) || (!empty($_SESSION['logged_in']) && ($_SESSION['user_type'] ?? '') === 'admin');
if (!$isAdmin) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access - Admins Only']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get_users') {
    // Fetch all users with their details
    $users = [];
    
    // Get Drivers
    $sqlDriver = "SELECT u.id, u.username, u.status, 'driver' as type, d.full_name, d.license_number, d.jeepney_route 
                  FROM users u 
                  JOIN drivers d ON u.id = d.user_id";
    $resDriver = $conn->query($sqlDriver);
    while($row = $resDriver->fetch_assoc()) $users[] = $row;
    
    // Get Admins
    $sqlAdmin = "SELECT u.id, u.username, u.status, 'admin' as type, a.full_name, a.admin_level 
                 FROM users u 
                 JOIN admins a ON u.id = a.user_id";
    $resAdmin = $conn->query($sqlAdmin);
    if($resAdmin) {
        while($row = $resAdmin->fetch_assoc()) {
            $row['jeepney_route'] = 'N/A';
            $row['license_number'] = 'N/A';
            $users[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'users' => $users]);
    exit;
}

// HANDLE CREATE ADMIN
if ($action === 'create_admin') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
    
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    
    if(!$username || !$password || !$fullname) {
        echo json_encode(['success' => false, 'message' => 'Missing fields']);
        exit;
    }
    
    // Check duplicate
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    if($check->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username taken']);
        exit;
    }
    
    $conn->begin_transaction();
    try {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        // Insert User
        $stmt = $conn->prepare("INSERT INTO users (username, password_hash, user_type, status) VALUES (?, ?, 'admin', 'active')");
        $stmt->bind_param("ss", $username, $hash);
        $stmt->execute();
        $uid = $conn->insert_id;
        
        // Insert Admin
        $stmt2 = $conn->prepare("INSERT INTO admins (user_id, full_name, admin_level) VALUES (?, ?, 'admin')");
        $stmt2->bind_param("is", $uid, $fullname);
        $stmt2->execute();
        
        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// HANDLE CREATE DRIVER
if ($action === 'create_driver') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $license  = trim($_POST['license_number'] ?? '');
    $route    = trim($_POST['jeepney_route'] ?? '');

    if(!$username || !$password || !$fullname || !$license || !$route) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }

    // Check username
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    if($check->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already taken']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $conn->begin_transaction();

    try {
        // 1. Insert User
        $stmt = $conn->prepare("INSERT INTO users (username, password_hash, user_type, status) VALUES (?, ?, 'driver', 'active')");
        $stmt->bind_param("ss", $username, $hash);
        $stmt->execute();
        $newId = $conn->insert_id;

        // 2. Insert Driver Profile
        $stmt2 = $conn->prepare("INSERT INTO drivers (user_id, full_name, license_number, jeepney_route) VALUES (?, ?, ?, ?)");
        $stmt2->bind_param("isss", $newId, $fullname, $license, $route);
        $stmt2->execute();

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
    }
    exit;
}

// HANDLE DELETE USER
if ($action === 'delete_user') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
    $uid = (int)($_POST['user_id'] ?? 0);
    
    // Prevent deleting self (basic check)
    if($uid == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete yourself']);
        exit;
    }

    // Deleting from users table should cascade if foreign keys are set up correctly.
    // Otherwise we might need manual cleanup, but let's assume cascade or try generic delete.
    if($conn->query("DELETE FROM users WHERE id = $uid")) {
         echo json_encode(['success' => true]);
    } else {
         echo json_encode(['success' => false, 'message' => 'Delete failed']);
    }
    exit;
}

if ($action === 'get_activities') {
    // Fetch recent completed journeys
    // Use LEFT JOIN to include journeys even if driver profile is corrupted/missing
    $sql = "SELECT j.*, COALESCE(d.full_name, u.username) as full_name 
            FROM journeys j 
            LEFT JOIN users u ON j.user_id = u.id 
            LEFT JOIN drivers d ON u.id = d.user_id 
            ORDER BY j.start_time DESC LIMIT 20";
    
    $res = $conn->query($sql);
    $activities = [];
    if($res) {
        while($row = $res->fetch_assoc()) $activities[] = $row;
    }
    echo json_encode(['success' => true, 'activities' => $activities]);
    exit;
}

if ($action === 'get_driver_history') {
    $uid = (int)($_GET['user_id'] ?? 0);
    if (!$uid) {
        echo json_encode(['success' => false, 'message' => 'No user ID provided']);
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM journeys WHERE user_id = ? ORDER BY start_time DESC LIMIT 50");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $history = [];
    while($row = $res->fetch_assoc()) $history[] = $row;
    
    echo json_encode(['success' => true, 'history' => $history]);
    exit;
}
?>
