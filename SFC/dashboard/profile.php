<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit();
}
// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'update_profile') {
    require_once '../config.php';
    
    $userId = $_SESSION['user_id'];
    $fullName = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $license = trim($_POST['license']);
    $route = trim($_POST['jeepney_route']);
    
    // Basic Validation
    if (!empty($fullName) && !empty($username) && !empty($license) && !empty($route)) {
        $conn->begin_transaction();
        try {
            // Update Users Table (Username)
            $stmt1 = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt1->bind_param("si", $username, $userId);
            $stmt1->execute();
            $stmt1->close();

            // Update Drivers Table (Details)
            $stmt2 = $conn->prepare("UPDATE drivers SET full_name = ?, license_number = ?, jeepney_route = ? WHERE user_id = ?");
            $stmt2->bind_param("sssi", $fullName, $license, $route, $userId);
            $stmt2->execute();
            $stmt2->close();

            $conn->commit();

            // Update Session
            $_SESSION['full_name'] = $fullName;
            $_SESSION['username'] = $username;
            $_SESSION['license_number'] = $license;
            $_SESSION['jeepney_route'] = $route;
            
            // Redirect to refresh
            header("Location: profile.php?success=1");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Update failed: " . $e->getMessage();
        }
    } else {
        $error = "All fields are required.";
    }
}

$driverName = $_SESSION['full_name'] ?? 'Driver';
$license    = $_SESSION['license_number'] ?? '—';
$routeFull  = $_SESSION['jeepney_route'] ?? '—';
$username   = $_SESSION['username'] ?? '—';

// Simplify Route Display (get "Route X" only)
$routeDisplay = $routeFull;
if (preg_match('/^(Route \d+)/i', $routeFull, $matches)) {
    $routeDisplay = $matches[1];
} elseif (strpos($routeFull, 'Baclaran') !== false) {
     // Fallback if specific format Route 1 is not explicit but it is known
     $routeDisplay = "Route 1"; 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard_style.css?v=<?php echo time()+1; ?>">
</head>
<body>
    <div class="app-shell">
        <div class="profile-page-content">
            <!-- Header -->
            <div class="profile-header-new">
                <div class="profile-info">
                    <div class="avatar-large"><?php echo strtoupper(substr($driverName,0,2)); ?></div>
                    <div>
                        <div class="name-large"><?php echo htmlspecialchars($driverName); ?></div>
                        <div class="role-small">Jeepney Driver</div>
                    </div>
                </div>
                <button class="settings-icon-btn" onclick="openEditModal()"><i class="fa-solid fa-gear"></i></button>
            </div>

            <!-- Link -->
            <div class="link-center">
                <a href="#" onclick="openEditModal(); return false;">Edit Profile Details</a>
            </div>

            <!-- Account Card -->
            <div class="account-card">
                <h3>Account</h3>
                <div class="account-info">
                    <div class="info-row">
                        <span class="info-label">License Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($license); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Jeepney Route</span>
                        <span class="info-value"><?php echo htmlspecialchars($routeDisplay); ?></span>
                    </div>
                </div>
            </div>

            <div class="divider-line"></div>

            <!-- Menu Buttons -->
            <div class="menu-list">
                <button class="menu-btn" onclick="openHelpModal()"><i class="fa-solid fa-circle-question"></i> Help and Support</button>
                <button class="menu-btn" onclick="openEditModal()"><i class="fa-solid fa-gear"></i> Settings and Privacy</button>
                <button class="menu-btn" onclick="openTermsModal()"><i class="fa-solid fa-file-contract"></i> Terms and Policies</button>
            </div>



            <button class="menu-btn logout-btn" onclick="window.location.href='logout.php'">Log out</button>
        </div>

        <!-- Edit Profile Modal -->
        <div id="editModal" class="modal-backdrop">
            <div class="modal">
                <div class="modal-header">
                    <h3>Edit Profile</h3>
                    <button onclick="closeEditModal()" class="close-btn">&times;</button>
                </div>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="field">
                        <label>Full name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($driverName); ?>" required />
                    </div>
                    <div class="field">
                        <label>Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required />
                    </div>
                    <div class="field">
                        <label>License number</label>
                        <input type="text" name="license" value="<?php echo htmlspecialchars($license); ?>" required />
                    </div>
                    <div class="field">
                        <label>Route</label>
                        <div style="position:relative;">
                             <select name="jeepney_route" required class="form-control" style="width:100%; padding:12px; border:2px solid #edf2f7; border-radius:12px; background:white; appearance:none; -webkit-appearance:none;">
                                <option value="Baclaran - Sucat/SSH via Quirino Ave" <?php echo ($routeFull === 'Baclaran - Sucat/SSH via Quirino Ave') ? 'selected' : ''; ?>>Route 1: Baclaran - Sucat/SSH via Quirino Ave</option>
                                <!-- Future Routes -->
                            </select>
                             <i class="fas fa-chevron-down" style="position:absolute; right:15px; top:50%; transform:translateY(-50%); color:#7f8c8d; pointer-events:none;"></i>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button class="btn ghost" type="button" onclick="closeEditModal()">Cancel</button>
                        <button class="btn primary" type="submit">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Help and Support Modal -->
        <div id="helpModal" class="modal-backdrop">
            <div class="modal">
                <div class="modal-header">
                    <h3>Help & Support</h3>
                    <button onclick="closeHelpModal()" class="close-btn">&times;</button>
                </div>
                <div class="modal-body" style="padding:10px 0;">
                    <div style="margin-bottom:15px;">
                        <h4 style="margin:0 0 5px 0;"><i class="fa-solid fa-phone" style="color:var(--primary); margin-right:8px;"></i> Emergency Hotline</h4>
                        <p style="margin:0; font-size:14px; color:#718096;">Call 911 or (02) 8-364-3232</p>
                    </div>
                    <div style="margin-bottom:15px;">
                        <h4 style="margin:0 0 5px 0;"><i class="fa-solid fa-envelope" style="color:var(--primary); margin-right:8px;"></i> Technical Support</h4>
                        <p style="margin:0; font-size:14px; color:#718096;">Email: support@sfc.ph</p>
                    </div>
                    <div style="margin-bottom:15px;">
                        <h4 style="margin:0 0 5px 0;"><i class="fa-solid fa-book" style="color:var(--primary); margin-right:8px;"></i> Driver Guide</h4>
                        <p style="margin:0; font-size:14px; color:#718096;">Scan QR in terminal for manual.</p>
                    </div>
                </div>
                <button class="btn ghost" style="width:100%;" onclick="closeHelpModal()">Close</button>
            </div>
        </div>

        <!-- Terms and Policies Modal -->
        <div id="termsModal" class="modal-backdrop">
            <div class="modal" style="width:500px; max-width:90%;">
                <div class="modal-header">
                    <h3>Terms & Policies</h3>
                    <button onclick="closeTermsModal()" class="close-btn">&times;</button>
                </div>
                <div class="modal-body" style="padding:10px 0; max-height:300px; overflow-y:auto; font-size:13px; line-height:1.6; color:#4a5568;">
                    <p><strong>1. Driver Responsibilities:</strong> Drivers must ensure the accuracy of GPS tracking during active routes.</p>
                    <p><strong>2. Fare Management:</strong> Fares must be calculated based on the official distances provided by the system.</p>
                    <p><strong>3. Data Privacy:</strong> Location data is handled securely and used only for operational and safety purposes.</p>
                    <p><strong>4. Code of Conduct:</strong> Professional behavior is expected at all times when interacting with the SFC platform.</p>
                </div>
                <button class="btn primary" style="width:100%; margin-top:20px;" onclick="closeTermsModal()">I Understand</button>
            </div>
        </div>

        <style>
            .close-btn { background:none; border:none; font-size:24px; cursor:pointer; color:#a0aec0; }
            .close-btn:hover { color:#2d3748; }
            .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
            .modal-header h3 { margin:0; font-size:20px; color:#2d3748; }
        </style>

        <script>
            function openEditModal() { document.getElementById('editModal').style.display = 'flex'; }
            function closeEditModal() { document.getElementById('editModal').style.display = 'none'; }
            
            function openHelpModal() { document.getElementById('helpModal').style.display = 'flex'; }
            function closeHelpModal() { document.getElementById('helpModal').style.display = 'none'; }
            
            function openTermsModal() { document.getElementById('termsModal').style.display = 'flex'; }
            function closeTermsModal() { document.getElementById('termsModal').style.display = 'none'; }

            // Close modals when clicking outside
            window.onclick = function(event) {
                const edit = document.getElementById('editModal');
                const help = document.getElementById('helpModal');
                const terms = document.getElementById('termsModal');
                if (event.target == edit) edit.style.display = "none";
                if (event.target == help) help.style.display = "none";
                if (event.target == terms) terms.style.display = "none";
            }
        </script>

        <nav class="bottom-nav">
            <button class="nav-item" onclick="window.location.href='dashboard.php'"><i class="fa-solid fa-house"></i><span>Home</span></button>
            <button class="nav-item" onclick="window.location.href='map.php'"><i class="fa-solid fa-map"></i><span>Map</span></button>
            <button class="nav-item" onclick="window.location.href='history.php'"><i class="fa-solid fa-clock-rotate-left"></i><span>History</span></button>
            <button class="nav-item active"><i class="fa-solid fa-user"></i><span>Profile</span></button>
        </nav>
    </div>
</body>
</html>

