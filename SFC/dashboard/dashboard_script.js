document.addEventListener('DOMContentLoaded', () => {
    console.log('Dashboard Script Init...');

    const ROUTES = {
        "Baclaran - Sucat/SSH via Quirino Ave": [
            { name: "Baclaran (LRT/Church)", km: 0.0 },
            { name: "Heritage / EDSA Ext", km: 1.2 },
            { name: "MIA Road / Coastal", km: 2.5 },
            { name: "Tambo / Paranaque", km: 3.5 },
            { name: "Santo Niño (Quirino Ave)", km: 5.0 },
            { name: "Ibayo", km: 6.5 },
            { name: "Kabihasnan", km: 8.0 },
            { name: "San Dionisio", km: 9.5 },
            { name: "SM Sucat", km: 11.0 },
            { name: "Sucat Tawid / SLEX", km: 13.0 }
        ]
    };

    const state = {
        passengers: 0,
        earnings: 0,
        totalKm: 0,
        trips: 0,
        totalMinutes: 0,
        fares: [],
        journeyId: null,
        running: false,
        startTime: null,
        timerInterval: null,
        currentRoute: window.DRIVER_ROUTE || ''
    };

    const els = {
        passengerCount: document.getElementById('passengerCount'),
        earnings: document.getElementById('earnings'),
        totalKm: document.getElementById('totalKm'),
        fareList: document.getElementById('fareList'),
        totalMinutes: document.getElementById('totalMinutes'),
        modal: document.getElementById('fareModal'),
        distanceInput: document.getElementById('distanceInput'),
        riderType: document.getElementById('riderType'),
        passengerInput: document.getElementById('passengerInput'),
        startRoute: document.getElementById('startRoute'),
        originSelect: document.getElementById('originSelect'),
        destinationSelect: document.getElementById('destinationSelect'),
        distanceDisplay: document.getElementById('distanceDisplay'),
        settingsBtn: document.getElementById('settingsBtn'),
        generateQr: document.getElementById('generateQr'),
        navHome: document.getElementById('navHome'),
        navMap: document.getElementById('navMap'),
        navHistory: document.getElementById('navHistory'),
        navProfile: document.getElementById('navProfile'),
        addFare: document.getElementById('addFare'),
        cancelFare: document.getElementById('cancelFare'),
        confirmFare: document.getElementById('confirmFare'),
        gpsAccuracy: document.getElementById('gpsAccuracy')
    };

    function formatMoney(v) {
        return (typeof v === 'number') ? v.toFixed(2) : '0.00';
    }

    function updateGpsUI() {
        if (!els.gpsAccuracy || !window.GPSService) return;
        const acc = window.GPSService.getAccuracy();

        if (acc === null) {
            els.gpsAccuracy.innerHTML = '';
            return;
        }

        let qualityClass = 'gps-good';
        let label = 'Good';
        let icon = 'check-circle';

        if (acc > 80) {
            qualityClass = 'gps-bad';
            label = 'Bad (Move Outdoors)';
            icon = 'times-circle';
        } else if (acc > 30) {
            qualityClass = 'gps-weak';
            label = 'Weak';
            icon = 'exclamation-circle';
        }

        els.gpsAccuracy.innerHTML = `
            <div class="gps-quality-indicator ${qualityClass}">
                <i class="fa-solid fa-${icon}"></i>
                <span>GPS: ${label}</span>
                <span class="gps-quality-text">${acc.toFixed(0)}m</span>
            </div>
        `;
    }

    function calcFare(distanceKm, type) {
        const d = Math.max(0, distanceKm);
        const base = 13;
        const extra = Math.max(0, d - 4) * 1.8;
        let fare = base + extra;
        if (type === 'student' || type === 'senior') {
            fare *= 0.8; // 20% discount
        }
        return Math.max(0, fare);
    }

    function updateLiveStats() {
        if (!state.running) return;

        updateGpsUI(); // Call updateGpsUI here

        // Update Duration
        if (state.startTime) {
            const now = new Date();
            const start = new Date(state.startTime);
            const diffMs = now - start;
            const diffMins = Math.floor(diffMs / 60000);
            const diffSecs = Math.floor((diffMs % 60000) / 1000);

            if (els.totalMinutes) {
                if (diffMins < 60) {
                    els.totalMinutes.textContent = `${diffMins}:${diffSecs.toString().padStart(2, '0')}`;
                } else {
                    const hrs = Math.floor(diffMins / 60);
                    const mins = diffMins % 60;
                    els.totalMinutes.textContent = `${hrs}h ${mins}m`;
                }
            }
            state.totalMinutes = diffMins;
        }

        // Update Distance from GPSService
        if (window.GPSService && typeof window.GPSService.getDistance === 'function') {
            const dist = window.GPSService.getDistance();
            state.totalKm = dist;
            if (els.totalKm) els.totalKm.textContent = dist.toFixed(2);
        }
    }

    function startTimer() {
        if (state.timerInterval) clearInterval(state.timerInterval);
        state.timerInterval = setInterval(updateLiveStats, 1000);
        updateLiveStats();
    }

    function stopTimer() {
        if (state.timerInterval) {
            clearInterval(state.timerInterval);
            state.timerInterval = null;
        }
    }

    function render() {
        if (els.passengerCount) els.passengerCount.textContent = state.passengers;
        if (els.earnings) els.earnings.textContent = formatMoney(state.earnings);

        if (!state.running) {
            if (els.totalKm) els.totalKm.textContent = state.totalKm.toFixed(1);
            if (els.totalMinutes) els.totalMinutes.textContent = state.totalMinutes;
        }

        if (els.fareList) {
            if (state.fares.length === 0) {
                els.fareList.innerHTML = '<div class="entry"><span class="label" style="color:var(--muted);">No fares yet</span></div>';
            } else {
                els.fareList.innerHTML = state.fares.slice(-10).reverse().map(f => `
                    <div class="entry">
                        <div>
                            <div style="font-weight:700;">₱${formatMoney(f.amount)}</div>
                            <div style="color:var(--muted); font-size:12px;">${f.distance} km • ${f.typeLabel} • ${f.pax || 1} pax</div>
                        </div>
                        <span class="badge ${f.type === 'regular' ? 'info' : 'success'}">${f.typeLabel}</span>
                    </div>
                `).join('');
            }
        }

        if (els.startRoute) {
            if (state.running) {
                els.startRoute.innerHTML = '<i class="fa-solid fa-stop"></i> Stop Journey';
                els.startRoute.classList.remove('start-green');
                els.startRoute.classList.add('stop-red');
            } else {
                els.startRoute.innerHTML = '<i class="fa-solid fa-play"></i> Start Route';
                els.startRoute.classList.remove('stop-red');
                els.startRoute.classList.add('start-green');
            }
        }
    }

    function showModal(show) {
        if (!els.modal) return;
        els.modal.style.display = show ? 'flex' : 'none';
        if (show) {
            const routeStops = ROUTES[state.currentRoute];
            if (routeStops && els.originSelect && els.originSelect.options.length <= 1) {
                els.originSelect.innerHTML = '<option value="" disabled selected>Select Origin</option>';
                els.destinationSelect.innerHTML = '<option value="" disabled selected>Select Destination</option>';
                routeStops.forEach((stop) => {
                    const opt1 = document.createElement('option');
                    opt1.value = stop.km;
                    opt1.text = stop.name;
                    els.originSelect.add(opt1);

                    const opt2 = document.createElement('option');
                    opt2.value = stop.km;
                    opt2.text = stop.name;
                    els.destinationSelect.add(opt2);
                });
            }
            if (els.originSelect) els.originSelect.value = "";
            if (els.destinationSelect) els.destinationSelect.value = "";
            if (els.distanceInput) els.distanceInput.value = "0";
            if (els.distanceDisplay) els.distanceDisplay.textContent = "Distance: 0.0 km";
            if (els.riderType) els.riderType.value = 'regular';
        }
    }

    function updateDistance() {
        if (!els.originSelect || !els.destinationSelect) return;
        const startKm = parseFloat(els.originSelect.value);
        const endKm = parseFloat(els.destinationSelect.value);

        if (!isNaN(startKm) && !isNaN(endKm)) {
            const dist = Math.abs(endKm - startKm);
            if (els.distanceInput) els.distanceInput.value = dist.toFixed(1);
            if (els.distanceDisplay) els.distanceDisplay.textContent = `Distance: ${dist.toFixed(1)} km`;
        } else {
            if (els.distanceInput) els.distanceInput.value = "0";
            if (els.distanceDisplay) els.distanceDisplay.textContent = "Distance: 0.0 km";
        }
    }

    // Attach Listeners
    els.originSelect?.addEventListener('change', updateDistance);
    els.destinationSelect?.addEventListener('change', updateDistance);

    els.addFare?.addEventListener('click', () => {
        if (!state.running) {
            if (window.GPSService) window.GPSService.showNotification('Journey Required', 'Start the journey first.', 'warning');
            else alert('Start the journey first.');
            return;
        }
        showModal(true);
    });

    els.cancelFare?.addEventListener('click', () => showModal(false));

    els.confirmFare?.addEventListener('click', () => {
        const dist = parseFloat(els.distanceInput?.value || '0');
        const type = els.riderType?.value || 'regular';
        const pax = parseInt(els.passengerInput?.value || '1', 10);

        if (isNaN(dist) || dist < 0) {
            if (window.GPSService) window.GPSService.showNotification('Invalid Data', 'Please enter a valid distance.', 'error');
            else alert('Please enter a valid distance.');
            return;
        }

        const fare = calcFare(dist, type);
        const typeLabel = type === 'regular' ? 'Regular' : (type === 'student' ? 'Student (20% off)' : 'Senior (20% off)');
        const totalFare = fare * pax;

        state.earnings += totalFare;
        state.passengers += pax;
        state.trips += pax;
        // Journey total distance is now tracked by GPS, we don't add individual fare's segments to the total.

        state.fares.push({ amount: totalFare, distance: dist.toFixed(1), type, typeLabel, pax });

        render();
        showModal(false);

        if (els.distanceInput) els.distanceInput.value = '0';
        if (els.originSelect) els.originSelect.value = "";
        if (els.destinationSelect) els.destinationSelect.value = "";
        if (els.passengerInput) els.passengerInput.value = '1';
        if (els.riderType) els.riderType.value = 'regular';
    });

    els.startRoute?.addEventListener('click', async () => {
        if (state.running) await stopJourney();
        else await startJourney();
    });

    // API Calls
    async function startJourney() {
        try {
            const res = await fetch('journey_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=start'
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Start failed');

            state.running = true;
            state.journeyId = data.journey_id;
            state.startTime = new Date().toISOString();

            if (window.GPSService) window.GPSService.start();

            state.passengers = 0;
            state.earnings = 0;
            state.totalKm = 0;
            state.trips = 0;
            state.fares = [];

            render();
            startTimer();
        } catch (e) {
            if (window.GPSService) window.GPSService.showNotification('Error', e.message, 'error');
            else alert(e.message);
        }
    }

    async function stopJourney() {
        if (!state.journeyId) {
            state.running = false;
            stopTimer();
            render();
            return;
        }
        try {
            // Final distance sync
            if (window.GPSService && typeof window.GPSService.getDistance === 'function') {
                state.totalKm = window.GPSService.getDistance();
            }

            const payload = new URLSearchParams({
                action: 'stop',
                journey_id: state.journeyId,
                passengers: state.passengers,
                earnings: state.earnings.toFixed(2),
                total_km: state.totalKm.toFixed(2)
            });
            const res = await fetch('journey_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: payload.toString()
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Stop failed');

            state.running = false;
            state.journeyId = null;
            state.startTime = null;
            stopTimer();

            if (window.GPSService) window.GPSService.stop();

            state.passengers = 0;
            state.earnings = 0;
            state.totalKm = 0;
            state.trips = 0;
            state.fares = [];
            render();
        } catch (e) {
            if (window.GPSService) window.GPSService.showNotification('Error', e.message, 'error');
            else alert(e.message);
        }
    }

    async function checkJourneyStatus() {
        try {
            const formData = new FormData();
            formData.append('action', 'check_status');
            const res = await fetch('journey_api.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success && data.active) {
                state.running = true;
                state.journeyId = data.journey_id;
                state.startTime = data.start_time;

                if (window.GPSService && !window.GPSService.isActive()) {
                    window.GPSService.start(true);
                }
                startTimer();
            } else {
                state.running = false;
                stopTimer();
            }
            render();
        } catch (err) {
            console.error('Status check failed', err);
        }
    }

    // Nav Handlers
    els.navHome?.addEventListener('click', () => window.location.href = 'dashboard.php');
    els.navProfile?.addEventListener('click', () => window.location.href = 'profile.php');
    els.navHistory?.addEventListener('click', () => window.location.href = 'history.php');
    els.navMap?.addEventListener('click', () => window.location.href = 'map.php');

    els.settingsBtn?.addEventListener('click', () => window.location.href = 'profile.php');

    els.generateQr?.addEventListener('click', () => {
        const msg = 'Generating your personalized route QR code...';
        if (window.GPSService) window.GPSService.showNotification('QR Code', msg, 'info');
        else alert(msg);
    });

    // Init
    checkJourneyStatus();
});