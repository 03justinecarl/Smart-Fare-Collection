// GPS Background Service
// Included in all dashboard pages to keep location running

(function () {
    console.log('GPS Service Loaded');

    /* ===================== CONFIG ===================== */
    const STORAGE_KEY = 'sfc_gps_active';
    const LAT_KEY = 'sfc_last_lat';
    const LNG_KEY = 'sfc_last_lng';
    const DIST_KEY = 'sfc_total_dist';

    // Server send optimization
    const MIN_SEND_INTERVAL_MS = 5000;
    const MIN_MOVE_METERS = 10;
    const MAX_ACCURACY_METERS = 60;

    // UI anti-drift
    const MIN_UI_MOVE_METERS = 8;
    const UI_MAX_ACCURACY_METERS = 40;

    /* ===================== STATE ===================== */
    let lastSentAt = 0;
    let lastSentLat = null;
    let lastSentLng = null;

    let lastUiLat = null;
    let lastUiLng = null;

    let totalDistMeters = parseFloat(localStorage.getItem(DIST_KEY) || '0');

    let gpsWatchId = null;
    let heartbeatInterval = null;
    let inFlightController = null;

    let isTracking = false;
    let isSimulating = false;
    let currentAccuracy = null;

    /* ===================== HELPERS ===================== */
    function toRad(deg) { return deg * Math.PI / 180; }

    function distanceMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(a));
    }

    function shouldSend(lat, lng, accuracy) {
        if (accuracy > MAX_ACCURACY_METERS) return false;
        if (lastSentLat === null || lastSentLng === null) return true;

        const moved = distanceMeters(lastSentLat, lastSentLng, lat, lng);
        const elapsed = Date.now() - lastSentAt;

        return moved >= MIN_MOVE_METERS || elapsed >= MIN_SEND_INTERVAL_MS;
    }

    function shouldUpdateUI(lat, lng, accuracy) {
        if (accuracy > UI_MAX_ACCURACY_METERS) return false;
        if (lastUiLat === null || lastUiLng === null) return true;

        return distanceMeters(lastUiLat, lastUiLng, lat, lng) >= MIN_UI_MOVE_METERS;
    }

    /* ===================== UI HELPERS ===================== */
    function setStartButtonState(state) {
        // state: 'idle' | 'searching' | 'active'
        const btn = document.getElementById('startSimBtn');
        if (!btn) return;

        const icon = btn.querySelector('i');

        if (state === 'searching') {
            btn.disabled = true;
            btn.style.opacity = "0.85";
            btn.style.cursor = "not-allowed";
            btn.style.background = "#f39c12"; // orange
            if (icon) icon.className = "fa-solid fa-spinner fa-spin";
            btn.title = "Searching GPS...";
            return;
        }

        btn.disabled = false;
        btn.style.opacity = "1";
        btn.style.cursor = "pointer";
        btn.title = "";

        if (state === 'active') {
            btn.style.background = "#e74c3c"; // red
            if (icon) icon.className = "fa-solid fa-stop";
        } else {
            btn.style.background = "#2ecc71"; // green
            if (icon) icon.className = "fa-solid fa-play";
        }
    }

    function updateUI(active) {
        setStartButtonState(active ? 'active' : 'idle');

        // Dashboard "Start Route" button (if present)
        const dashboardBtn = document.getElementById('startRoute');
        if (dashboardBtn) {
            if (active) {
                dashboardBtn.classList.add('stop-red');
                dashboardBtn.classList.remove('start-green');
                dashboardBtn.innerHTML = '<i class="fa-solid fa-stop"></i> End Route';
            } else {
                dashboardBtn.classList.add('start-green');
                dashboardBtn.classList.remove('stop-red');
                dashboardBtn.innerHTML = '<i class="fa-solid fa-play"></i> Start Route';
            }
        }
    }

    function renderLastKnownLocationIfAvailable() {
        const lat = parseFloat(localStorage.getItem(LAT_KEY));
        const lng = parseFloat(localStorage.getItem(LNG_KEY));
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return false;

        if (typeof updateMapVisuals === 'function') {
            // Prime UI baseline so the anti-drift filter doesn't block the first draw
            lastUiLat = lat;
            lastUiLng = lng;
            updateMapVisuals(lat, lng);
            return true;
        }
        return false;
    }

    /* ===================== HEARTBEAT ===================== */
    function sendHeartbeat() {
        const path = window.location.pathname.includes('dashboard')
            ? 'heartbeat.php'
            : 'dashboard/heartbeat.php';
        fetch(path).catch(() => { });
    }

    sendHeartbeat();
    heartbeatInterval = setInterval(sendHeartbeat, 30000);

    /* ===================== GPS START ===================== */
    function startTracking() {
        if (gpsWatchId) return;

        isTracking = true;
        isSimulating = false;

        if (!navigator.geolocation) {
            console.warn('Geolocation not supported');
            setStartButtonState('idle');
            return;
        }

        console.log('Starting Real GPS Tracking...');
        setStartButtonState('searching');

        // Show last known immediately (so it doesn't feel "slow" when returning)
        renderLastKnownLocationIfAvailable();

        const statusEl = document.getElementById('connectionStatus');
        if (statusEl) {
            statusEl.textContent = "● Searching GPS...";
            statusEl.style.color = "#f39c12";
        }

        /* -------- FAST FIX (SAFE + CACHED) -------- */
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                if (!isTracking) return;
                const { latitude: lat, longitude: lng, accuracy: acc } = pos.coords;

                if (typeof updateMapVisuals === 'function' && shouldUpdateUI(lat, lng, acc)) {
                    lastUiLat = lat;
                    lastUiLng = lng;
                    updateMapVisuals(lat, lng);
                }
            },
            () => { },
            { enableHighAccuracy: false, timeout: 3000, maximumAge: 15000 }
        );

        /* -------- WATCH POSITION -------- */
        gpsWatchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (!isTracking) return;

                const { latitude: lat, longitude: lng, accuracy: acc } = pos.coords;
                currentAccuracy = acc;

                localStorage.setItem(LAT_KEY, lat);
                localStorage.setItem(LNG_KEY, lng);

                // Cumulative Distance Calculation
                if (lastSentLat !== null && lastSentLng !== null) {
                    const delta = distanceMeters(lastSentLat, lastSentLng, lat, lng);
                    // Only add if accuracy is decent and movement is realistic
                    if (acc < MAX_ACCURACY_METERS && delta > 2 && delta < 500) {
                        totalDistMeters += delta;
                        localStorage.setItem(DIST_KEY, totalDistMeters.toFixed(2));
                    }
                }

                if (statusEl) {
                    statusEl.textContent = "● GPS Active";
                    statusEl.style.color = "#2ecc71";
                }

                // Once we have a real GPS reading, mark active
                setStartButtonState('active');

                // UI update (anti-drift)
                if (typeof updateMapVisuals === 'function' && shouldUpdateUI(lat, lng, acc)) {
                    lastUiLat = lat;
                    lastUiLng = lng;
                    updateMapVisuals(lat, lng);
                }

                // Server update (throttled)
                if (shouldSend(lat, lng, acc)) {
                    lastSentAt = Date.now();
                    lastSentLat = lat;
                    lastSentLng = lng;
                    sendLocation(lat, lng);
                }
            },
            (err) => {
                console.warn('GPS Error:', err);

                const statusEl = document.getElementById('connectionStatus');
                if (statusEl) {
                    statusEl.textContent = "● GPS Signal Lost";
                    statusEl.style.color = "#e74c3c";
                }

                // If user denied permission, stop & reset UI
                if (err.code === err.PERMISSION_DENIED) stopTracking();
            },
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
        );
    }

    function stopTracking() {
        isTracking = false;
        isSimulating = false;

        if (gpsWatchId) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }

        const path = window.location.pathname.includes('dashboard')
            ? 'delete_location.php'
            : 'dashboard/delete_location.php';

        fetch(path, { method: 'POST' }).catch(() => { });

        const statusEl = document.getElementById('connectionStatus');
        if (statusEl) {
            statusEl.textContent = "● GPS Ready";
            statusEl.style.color = "#2ecc71";
        }

        updateUI(false);
    }

    /* ===================== SEND LOCATION ===================== */
    function sendLocation(lat, lng) {
        const path = window.location.pathname.includes('dashboard')
            ? 'update_location.php'
            : 'dashboard/update_location.php';

        if (inFlightController) inFlightController.abort();
        inFlightController = new AbortController();

        fetch(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ latitude: lat, longitude: lng }),
            signal: inFlightController.signal,
            keepalive: true
        }).catch(() => { });
    }

    /* ===================== PUBLIC API ===================== */
    window.GPSService = {
        start(isResume = false) {
            localStorage.setItem(STORAGE_KEY, 'true');
            if (!isResume) {
                totalDistMeters = 0;
                localStorage.setItem(DIST_KEY, '0');
            }
            updateUI(true);           // flips the button immediately
            startTracking();          // sets searching, then active when GPS arrives
        },
        stop() {
            localStorage.setItem(STORAGE_KEY, 'false');
            // We keep DIST_KEY for final read before full reset
            stopTracking();
        },
        isActive() {
            return isTracking;
        },
        getDistance() {
            return totalDistMeters / 1000; // in km
        },
        getAccuracy() {
            return currentAccuracy;
        },
        showNotification(title, msg, type) {
            // Re-exposing notification if needed, though bell is removed, 
            // the system alerts still use this.
            console.log(`[${type.toUpperCase()}] ${title}: ${msg}`);
            if (typeof window.showSFCAlert === 'function') {
                window.showSFCAlert(title, msg, type);
            } else {
                alert(`${title}: ${msg}`);
            }
        }
    };

    /* ===================== RESUME UI/LOCATION ON RETURN ===================== */
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            // instantly show last known point when returning to tab/page
            renderLastKnownLocationIfAvailable();

            // quick cached fix to speed up "current" location
            if (isTracking && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const { latitude: lat, longitude: lng, accuracy: acc } = pos.coords;
                        if (typeof updateMapVisuals === 'function' && shouldUpdateUI(lat, lng, acc)) {
                            lastUiLat = lat;
                            lastUiLng = lng;
                            updateMapVisuals(lat, lng);
                        }
                    },
                    () => { },
                    { enableHighAccuracy: false, timeout: 2500, maximumAge: 15000 }
                );
            }
        }
    });

    /* ===================== AUTO START ===================== */
    document.addEventListener('DOMContentLoaded', () => {
        const active = localStorage.getItem(STORAGE_KEY) === 'true';
        updateUI(active);
        renderLastKnownLocationIfAvailable();

        if (active) {
            startTracking();
        }
    });

})();
