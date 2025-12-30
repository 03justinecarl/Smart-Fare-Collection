<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit();
}
$driverName = $_SESSION['full_name'] ?? 'Driver';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <title>Live GPS Map</title>
    <!-- Leaflet CSS (No Integrity Check) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- App CSS -->
    <link rel="stylesheet" href="dashboard_style.css?v=<?php echo time() + 5000; ?>">
    <script src="gps_service.js?v=<?php echo time(); ?>"></script>
    <style>
        body, html {
            margin: 0; padding: 0; height: 100%; width: 100%; min-height: 100vh; overflow: hidden;
            background: #eaf1ff; /* Fallback */
        }
        #map {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 1;
            width: 100vw;
            height: 100vh;
        }
        /* Leaflet Fallback Fixes */
        .leaflet-container { background: #eaf1ff; }
        .leaflet-tile-pane { opacity: 1 !important; }
        .leaflet-tile { visibility: visible !important; border: none !important; }
        
        /* Mobile App Floating Header */
        .map-header {
            position: absolute;
            top: 20px; 
            left: 20px; 
            right: 20px;
            z-index: 100;
            background: #fff;
            padding: 16px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .map-header-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-icon-circle {
            width: 40px; height: 40px;
            background: #1cb5e0;
            border-radius: 50%;
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 18px;
        }

        .header-text {
            display: flex;
            flex-direction: column;
        }
        .header-title { font-weight: 800; font-size: 16px; color: #0f1b2d; }
        .header-subtitle { font-size: 12px; color: #0a99c2; font-weight: 600; }

        /* Floating Bottom Nav - Override defaults */
        .bottom-nav {
            z-index: 100;
            position: absolute;
            bottom: 0;
            background: #fff;
            border-top: 1px solid rgba(0,0,0,0.05);
            padding-bottom: 15px; /* iOS Home Indicator box safe area */
        }
    </style>
</head>
<body>

    <div id="map"></div>

    <div class="map-header">
        <div class="map-header-content">
            <div class="header-icon-circle">
                <?php echo strtoupper(substr($driverName,0,1)); ?>
            </div>
            <div class="header-text">
                <span class="header-title">Live Map</span>
                <span class="header-subtitle" id="connectionStatus">● GPS Active</span>
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button class="icon-btn" id="startSimBtn" onclick="startSimulation()" style="width: 48px; height: 48px; border-radius: 14px; background: #2ecc71; color: white; border: none; box-shadow: 0 4px 15px rgba(46, 204, 113, 0.4); font-size: 20px;">
                <i class="fa-solid fa-play"></i>
            </button>
            <button class="icon-btn" onclick="map.invalidateSize()" style="width: 48px; height: 48px; border-radius: 14px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; color: #555;">
                <i class="fa-solid fa-rotate"></i>
            </button>
            <button class="icon-btn" onclick="recenterMap()" style="width: 36px; height: 36px; border-radius: 10px;">
                <i class="fa-solid fa-location-crosshairs"></i>
            </button>
        </div>
    </div>

    <nav class="bottom-nav">
        <button class="nav-item" onclick="window.location.href='dashboard.php'"><i class="fa-solid fa-house"></i><span>Home</span></button>
        <button class="nav-item active"><i class="fa-solid fa-map"></i><span>Map</span></button>
        <button class="nav-item" onclick="window.location.href='history.php'"><i class="fa-solid fa-clock-rotate-left"></i><span>History</span></button>
        <button class="nav-item" onclick="window.location.href='profile.php'"><i class="fa-solid fa-user"></i><span>Profile</span></button>
    </nav>

    <!-- Leaflet JS (No Integrity Check) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        // Initialize Map
        var map = L.map('map', {
            zoomControl: false,
            attributionControl: false,
            fadeAnimation: false, 
            zoomAnimation: false  
        }).setView([14.5995, 120.9842], 13);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            keepBuffer: 20,           
            updateWhenIdle: false     
        }).addTo(map);

        var marker;
        var hasCentered = false; 
        var currentLat, currentLng; 

        function updateLocation(position) {
            var lat = position.coords.latitude;
            var lng = position.coords.longitude;
            currentLat = lat;
            currentLng = lng;

            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                var customIcon = L.divIcon({
                    className: 'custom-pin',
                    html: '<div style="background-color: #1cb5e0; width: 18px; height: 18px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.4);"></div>',
                    iconSize: [24, 24],
                    iconAnchor: [12, 12]
                });
                marker = L.marker([lat, lng], {icon: customIcon}).addTo(map);
            }

            // Center map on first location update
            if (!hasCentered) {
                map.setView([lat, lng], 16);
                hasCentered = true;
            }
            // NO LONGER CALLING sendLocationToServer here
            // GPSService handles all server updates globally
        }

        // --- Fast Initial Load ---
        // Try to show the marker immediately using cached data while waiting for fresh GPS
        if (window.GPSService && window.GPSService.getLastLocation) {
            const lastLoc = window.GPSService.getLastLocation();
            if (lastLoc) {
                console.log('Restoring cached position for instant load:', lastLoc);
                updateLocation({ coords: lastLoc });
            }
        }

        // Send location data to backend
        // Note: This is now primarily called by updateMapVisuals from gps_service.js
        // Status updates are handled by gps_service.js to prevent flickering
        function sendLocationToServer(lat, lng) {
            fetch('update_location.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    latitude: lat,
                    longitude: lng
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.warn('Location update failed:', data.message);
                }
            })
            .catch(error => {
                console.warn('Network error sending location:', error);
            });
        }

        function recenterMap() {
            if(currentLat && currentLng) {
                map.setView([currentLat, currentLng], 16);
            } else {
                if (window.GPSService) window.GPSService.showNotification('GPS Signal', 'Searching for GPS signal...', 'warning');
                else alert("Searching for GPS signal...");
            }
        }

        function startSimulation() {
            if(!window.GPSService) {
                console.warn("GPSService not ready yet...");
                setTimeout(startSimulation, 500);
                return;
            }
            
            if(window.GPSService.isActive()) {
                window.GPSService.stop();
            } else {
                window.GPSService.start();
            }
        }



        function handleError(error) {
            console.warn("GPS Error:", error);
            const statusEl = document.getElementById('connectionStatus');
            if(statusEl) {
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        statusEl.textContent = "● GPS Denied";
                        if (window.GPSService) window.GPSService.showNotification('Location Access', "Please allow Location Access to use the driver map.", 'error');
                        else alert("Please allow Location Access to use the driver map.");
                        break;
                    case error.POSITION_UNAVAILABLE:
                        statusEl.textContent = "● Signal Weak";
                        break;
                    case error.TIMEOUT:
                        statusEl.textContent = "● GPS Timeout";
                        break;
                    default:
                        statusEl.textContent = "● GPS Error";
                }
                statusEl.style.color = "#e74c3c";
            }
        }

        // GPS tracking is now handled by gps_service.js
        // The GPSService will call updateMapVisuals() to update the map
        if (navigator.geolocation) {
             const statusEl = document.getElementById('connectionStatus');
             if(statusEl) {
                 statusEl.textContent = "● GPS Ready";
                 statusEl.style.color = "#2ecc71";
             }
        } else {
            if (window.GPSService) window.GPSService.showNotification('Not Supported', "Geolocation is not supported by this browser.", 'error');
            else alert("Geolocation is not supported by this browser.");
        }

        // Ensure map resizes correctly
        const mapDiv = document.getElementById('map');
        if (typeof ResizeObserver !== 'undefined' && mapDiv) {
            const resizeObserver = new ResizeObserver(() => {
                map.invalidateSize();
            });
            resizeObserver.observe(mapDiv);
        }

        window.addEventListener('load', function() {
            setTimeout(() => map.invalidateSize(), 500);
        });
        
        // Expose function for Global Service interactions
        window.updateMapVisuals = function(lat, lng) {
             updateLocation({coords: {latitude: lat, longitude: lng}});
        };
    </script>
</body>
</html>
