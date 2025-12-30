<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../config.php';
$userId = (int)$_SESSION['user_id'];
$driverName = $_SESSION['full_name'] ?? 'Driver';

$stmt = $conn->prepare("SELECT id, start_time, end_time, total_passengers, total_earnings, total_km, status
                        FROM journeys WHERE user_id = ? ORDER BY start_time DESC LIMIT 50");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journey History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard_style.css">
</head>
<body>
    <div class="app-shell">
        <header class="topbar">
            <div class="profile">
                <div class="avatar"><?php echo strtoupper(substr($driverName,0,2)); ?></div>
                <div>
                    <div class="name"><?php echo htmlspecialchars($driverName); ?></div>
                    <div class="role">Journey History</div>
                </div>
            </div>
            <div class="top-actions">
                <button class="icon-btn" onclick="window.location.href='dashboard.php'"><i class="fa-solid fa-house"></i></button>
            </div>
        </header>

        <div class="list-card">
            <div class="list-header">
                <div class="list-title">Ride Sessions</div>
            </div>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="entry">
                        <div>
                            <div style="font-weight:700;text-transform:capitalize;"><?php echo htmlspecialchars($row['status']); ?></div>
                            <div class="muted" style="font-size:12px;">
                                <?php echo htmlspecialchars($row['start_time']); ?><?php if ($row['end_time']) echo ' - '.htmlspecialchars($row['end_time']); ?>
                            </div>
                             <div class="muted" style="font-size:12px;">
                                Passengers: <?php echo (int)$row['total_passengers']; ?> | Km: <?php echo number_format((float)$row['total_km'],1); ?>
                                <?php 
                                    if ($row['start_time'] && $row['end_time']) {
                                        $start = new DateTime($row['start_time']);
                                        $end = new DateTime($row['end_time']);
                                        $diff = $start->diff($end);
                                        $mins = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
                                        echo " | Duration: " . $mins . " mins";
                                    }
                                ?>
                            </div>
                        </div>
                        <div class="badge info">₱<?php echo number_format((float)$row['total_earnings'],2); ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="entry"><span class="muted">No journeys yet.</span></div>
            <?php endif; ?>
        </div>

        <nav class="bottom-nav">
            <button class="nav-item" onclick="window.location.href='dashboard.php'"><i class="fa-solid fa-house"></i><span>Home</span></button>
            <button class="nav-item" onclick="window.location.href='map.php'"><i class="fa-solid fa-map"></i><span>Map</span></button>
            <button class="nav-item active"><i class="fa-solid fa-clock-rotate-left"></i><span>History</span></button>
            <button class="nav-item" onclick="window.location.href='profile.php'"><i class="fa-solid fa-user"></i><span>Profile</span></button>
        </nav>
    </div>
</body>
</html>

