<?php
session_start();

// Protect route if not logged in
if (empty($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit();
}

$driverName = $_SESSION['full_name'] ?? 'Driver';
$userType   = $_SESSION['user_type'] ?? 'driver';
$driverRoute = $_SESSION['jeepney_route'] ?? '';
?>
<script>
    window.DRIVER_ROUTE = "<?php echo htmlspecialchars($driverRoute); ?>";
</script>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Driver Dashboard</title>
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
                    <div class="role">Jeepney Driver</div>
                    <div id="gpsAccuracy"></div>
                </div>
            </div>
            <div class="top-actions">
                <button class="icon-btn" id="settingsBtn"><i class="fa-solid fa-gear"></i></button>
            </div>
        </header>

        <div class="cards-row">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <div class="stat-value" id="passengerCount">0</div>
                <div class="stat-label">Passengers</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon money"><i class="fa-solid fa-money-bill-wave"></i></div>
                <div class="stat-value">₱<span id="earnings">0.00</span></div>
                <div class="stat-label">Today's Earnings</div>
                <div class="pill-row">
                    <button class="pill" id="addFare"><i class="fa-solid fa-plus"></i> Add Fare</button>
                </div>
            </div>
        </div>

        <div class="cta-column">
            <button class="cta-btn primary start-green" id="startRoute"><i class="fa-solid fa-play"></i> Start Route</button>
            <button class="cta-btn secondary" id="generateQr"><i class="fa-solid fa-qrcode"></i> Generate QR</button>
        </div>

        <div class="summary-card">
            <div class="summary-title">Today's Summary</div>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="icon-circle"><i class="fa-solid fa-binoculars"></i></div>
                    <div>
                        <div class="summary-value"><span id="totalKm">0.0</span> km</div>
                        <div class="summary-label">Distance</div>
                    </div>
                </div>
                <div class="summary-item">
                    <div class="icon-circle"><i class="fa-regular fa-clock"></i></div>
                    <div>
                        <div class="summary-value"><span id="totalMinutes">0</span> mins</div>
                        <div class="summary-label">Duration</div>
                    </div>
                </div>
                <div class="summary-item">
                    <div class="icon-circle"><i class="fa-solid fa-star"></i></div>
                    <div>
                        <div class="summary-value">4.8</div>
                        <div class="summary-label">Rating</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="list-card">
            <div class="list-header">
                <div class="list-title">Ride Sessions</div>
                <a class="view-all" href="history.php" id="viewAllFares">View All</a>
            </div>
            <div id="fareList">
                <div class="entry"><span class="muted">No fares yet</span></div>
            </div>
        </div>

        <nav class="bottom-nav">
            <button class="nav-item active" id="navHome"><i class="fa-solid fa-house"></i><span>Home</span></button>
            <button class="nav-item" id="navMap"><i class="fa-solid fa-map"></i><span>Map</span></button>
            <button class="nav-item" id="navHistory"><i class="fa-solid fa-clock-rotate-left"></i><span>History</span></button>
            <button class="nav-item" id="navProfile"><i class="fa-solid fa-user"></i><span>Profile</span></button>
        </nav>
    </div>

    <div class="modal-backdrop" id="fareModal">
        <div class="modal">
            <h3>Add Fare</h3>
            <div class="field">
                <label>Origin</label>
                <select id="originSelect" class="form-control">
                    <option value="" disabled selected>Select Origin</option>
                </select>
            </div>
            <div class="field">
                <label>Destination</label>
                <select id="destinationSelect" class="form-control">
                    <option value="" disabled selected>Select Destination</option>
                </select>
            </div>
            <input type="hidden" id="distanceInput" value="0"> <!-- Hidden for compatibility -->
            <div id="distanceDisplay" style="text-align:center; font-weight:bold; color:var(--primary); margin-bottom:10px;">
                Distance: 0 km
            </div>
            <div class="field">
                <label>Number of passengers</label>
                <input type="number" min="1" step="1" id="passengerInput" placeholder="e.g. 3" value="1" />
            </div>
            <div class="field">
                <label>Passenger type</label>
                <select id="riderType">
                    <option value="regular">Regular</option>
                    <option value="student">Student (20% off)</option>
                    <option value="senior">Senior (20% off)</option>
                </select>
            </div>
            <div class="modal-actions">
                <button class="btn ghost" id="cancelFare">Cancel</button>
                <button class="btn primary" id="confirmFare">Add</button>
            </div>
        </div>
    </div>

    <script src="gps_service.js?v=<?php echo time(); ?>"></script>
    <script src="dashboard_script.js?v=<?php echo time(); ?>"></script>
</body>
</html>