<?php
session_start();
// Strict check deferred for smoother dev flow
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SFC Admin Dashboard</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="admin_style.css?v=<?php echo time(); ?>">
</head>
<body>

    <!-- SIDEBAR -->
    <nav class="sidebar">
        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-bus"></i>
            </div>
            <h2 style="font-size: 18px; margin: 0;">SFC Admin</h2>
        </div>

        <div class="nav-links">
            <a href="#overview" class="nav-item active">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Overview</span>
            </a>
            <a href="#map" class="nav-item">
                <i class="fa-solid fa-map-location-dot"></i>
                <span>Live Map</span>
            </a>
            <a href="#drivers" class="nav-item">
                <i class="fa-solid fa-users"></i>
                <span>Drivers</span>
            </a>
            <a href="#activities" class="nav-item">
                <i class="fa-solid fa-list-check"></i>
                <span>Activities</span>
            </a>
        </div>

        <div class="sidebar-footer">
            <a href="../dashboard/logout.php" class="nav-item logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- Top Bar -->
        <header class="top-bar">
            <div>
                <h1 style="margin: 0; font-size: 24px;" id="mainTitle">Dashboard</h1>
                <p style="margin: 4px 0 0; color: var(--text-secondary); font-size: 14px;" id="subTitle">Welcome back, Admin</p>
            </div>

            <div class="search-bar">
                <i class="fa-solid fa-search"></i>
                <input type="text" placeholder="Search..." id="adminSearch">
            </div>
        </header>

        <!-- Dynamic Sections -->
        
        <!-- 1. OVERVIEW -->
        <section id="overview" class="content-section active">
            <div class="hero-card">
                <h3 style="margin: 0; font-weight: 500; font-size: 16px; opacity: 0.9;">Overview</h3>
                
                <div class="hero-stats">
                    <div class="stat-item">
                        <h2 id="stat-earnings">₱ 0.00</h2>
                        <p>Total Earnings</p>
                    </div>
                    <div class="stat-item">
                        <h2 id="stat-trips">0</h2>
                        <p>Total Trips</p>
                    </div>
                </div>

                <div style="position: absolute; right: -20px; bottom: -40px; font-size: 180px; opacity: 0.1;">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>

            <h3 style="margin: 0 0 20px;">Quick Stats</h3>
            <div class="cards-grid">
                <div class="info-card">
                    <div class="icon-box blue">
                        <i class="fa-solid fa-id-card"></i>
                    </div>
                    <h3 style="margin: 0; font-size: 24px;" id="stat-drivers">0</h3>
                    <p style="margin: 5px 0 0; color: var(--text-secondary);">Total Drivers</p>
                </div>
                <div class="info-card">
                    <div class="icon-box orange">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <h3 style="margin: 0; font-size: 24px;">--</h3>
                    <p style="margin: 5px 0 0; color: var(--text-secondary);">Active Routes</p>
                </div>
                <!-- Add more cards as needed -->
            </div>
        </section>

        <!-- 2. LIVE MAP -->
        <section id="map" class="content-section">
            <div class="map-container">
                <div id="adminMap"></div>
            </div>
        </section>

        <!-- 3. DRIVERS & ACCOUNTS -->
        <section id="drivers" class="content-section">
            <div class="section-header">
                <h2>User Management</h2>
                <div class="user-filters">
                    <button class="filter-btn active" onclick="filterUserView('all')">All</button>
                    <button class="filter-btn" onclick="filterUserView('drivers')">Drivers</button>
                    <button class="filter-btn" onclick="filterUserView('admins')">Admins</button>
                </div>
            </div>

            <!-- Drivers Section -->
            <div id="drivers-section" class="list-card" style="margin-bottom: 30px;">
                <div class="list-header">
                    <h3>Driver Accounts</h3>
                    <button class="btn primary" onclick="openDriverModal()"><i class="fa-solid fa-plus"></i> Add Driver</button>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name / Username</th>
                            <th>Route</th>
                            <th>License</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="drivers-table-body">
                        <!-- Drivers Loaded via JS -->
                    </tbody>
                </table>
            </div>

            <!-- Admins Section -->
            <div id="admins-section" class="list-card">
                <div class="list-header">
                    <h3>Admin Accounts</h3>
                    <button class="btn secondary" onclick="openAdminModal()"><i class="fa-solid fa-user-shield"></i> Add Admin</button>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name / Username</th>
                            <th>Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="admins-table-body">
                        <!-- Admins Loaded via JS -->
                    </tbody>
                </table>
            </div>
        </section>
        
        <!-- 4. ACTIVITIES -->
        <section id="activities" class="content-section">
             <div class="table-container">
                <h3>Recent Activities</h3>
                <div style="overflow-x:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Earnings</th>
                                <th>Distance</th>
                                <th>Duration</th>
                                <th>Date/Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="activity-table-body">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </main>

    <!-- RIGHT PANEL -->
    <aside class="right-panel">
        <div class="panel-header">
            <h3 style="margin: 0; font-size: 18px;">Active Drivers</h3>
            <span class="count" style="font-size: 14px; color: var(--text-secondary);">(0)</span>
        </div>

        <div class="driver-list">
            <!-- Populated by JS -->
            <p style="color: var(--text-secondary); text-align: center;">Loading...</p>
        </div>

        <div class="mini-map-preview">
             <!-- Clicking this can also switch tabs -->
            <div style="position: absolute; bottom: 10px; left: 10px; z-index: 10; cursor:pointer;" onclick="document.querySelector('a[href=\'#map\']').click()">
                <span style="background: white; padding: 4px 8px; border-radius: 8px; font-size: 11px; font-weight: 600;">Live Map</span>
            </div>
        </div>
    </aside>

    <!-- Add Driver Modal -->
    <div class="modal-backdrop" id="addDriverModal">
        <div class="modal">
            <h3>Add New Driver</h3>
            <form id="addDriverForm">
                <input type="hidden" name="action" value="create_driver">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" required placeholder="e.g. Juan Delaware">
                </div>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Driver login id">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Minimum 6 chars">
                </div>

                <div class="form-group">
                    <label>License Number</label>
                    <input type="text" name="license_number" required placeholder="e.g. N02-12-123456">
                </div>

                <div class="form-group">
                    <label>Jeepney Route</label>
                    <select name="jeepney_route" required class="form-control" style="background:none;">
                        <option value="" disabled selected>Select Route</option>
                        <option value="Baclaran - Sucat/SSH via Quirino Ave">Route 1: Baclaran - Sucat/SSH via Quirino Ave</option>
                        <!-- Future Routes -->
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn ghost" onclick="closeDriverModal()">Cancel</button>
                    <button type="submit" class="btn primary">Create Driver</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD ADMIN -->
    <div id="addAdminModal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Admin</h3>
                <button onclick="closeAdminModal()" style="background:none; border:none; font-size:20px; cursor:pointer;">&times;</button>
            </div>
            <form id="addAdminForm">
                <input type="hidden" name="action" value="create_admin">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required class="form-control">
                </div>
                <button type="submit" class="btn-submit">Create Account</button>
            </form>
        </div>
    </div>

    <!-- Additional Styles for this update -->
    <style>
        .btn-new-admin {
            background: var(--primary); color: white; border: none; padding: 10px 20px;
            border-radius: 12px; cursor: pointer; font-weight: 500; display: flex; align-items: center; gap: 8px;
        }
        .btn-new-admin:hover { background: var(--primary-dark); }
        
        .modal-backdrop {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 2000;
        }
        .modal-backdrop.active { display: flex; animation: fadeIn 0.3s; }
        .modal {
            background: white; padding: 30px; border-radius: 20px; width: 400px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
        }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; color: #555; }
        .form-control {
            width: 100%; padding: 12px; border: 2px solid #eef2f5; border-radius: 12px;
            font-size: 14px; box-sizing: border-box;
        }
        .form-control:focus { outline: none; border-color: var(--primary); }
        .btn-submit {
            width: 100%; padding: 12px; background: var(--primary); color: white;
            border: none; border-radius: 12px; font-weight: 600; cursor: pointer;
        }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        
        .history-item {
            padding: 15px; border-bottom: 1px solid #eef2f5; display: flex; justify-content: space-between; align-items: center;
        }
        .history-item:last-child { border-bottom: none; }
        .history-item .info { flex: 1; }
        .history-item .stats { text-align: right; }
        .history-item .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; display: block; }
    </style>

    <!-- MODAL: DRIVER HISTORY -->
    <div id="driverHistoryModal" class="modal-backdrop">
        <div class="modal" style="width: 600px; max-width: 90%; max-height: 80vh; display: flex; flex-direction: column;">
            <div class="modal-header">
                <h3 id="historyModalTitle">Driver History</h3>
                <button onclick="closeHistoryModal()" style="background:none; border:none; font-size:20px; cursor:pointer;">&times;</button>
            </div>
            <div id="historyList" style="overflow-y: auto; flex: 1; padding: 10px 0;">
                <p style="text-align: center; color: #95a5a6;">Loading history...</p>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="admin_script.js?v=<?php echo time(); ?>"></script>
</body>
</html>
