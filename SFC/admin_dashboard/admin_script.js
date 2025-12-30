document.addEventListener('DOMContentLoaded', function () {

    // Tab Switching
    const navItems = document.querySelectorAll('.nav-item');
    const sections = document.querySelectorAll('.content-section');
    let mapInitialized = false;
    let adminMap = null;
    let driverMarkers = {};

    // Helper function to calculate time ago (moved to broader scope)
    function timeAgo(timestamp) {
        if (!timestamp) return 'Never';
        // Handle MySQL format (YYYY-MM-DD HH:MM:SS) for cross-browser compatibility
        const then = new Date(timestamp.replace(' ', 'T'));
        if (isNaN(then.getTime())) return 'Recently'; // Fallback

        const now = new Date();
        const seconds = Math.floor((now - then) / 1000);

        // If time is in the future (timezone mismatch), treat as 'Just now'
        if (seconds < 60) return 'Just now';
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return `${minutes}m ago`;
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        const days = Math.floor(hours / 24);
        return `${days}d ago`;
    }

    // ===== Optimized Polling (reduces server load & avoids polling when tab not visible) =====
    let pollTimers = { map: null, list: null, stats: null };
    let pollControllers = { map: null, list: null, stats: null };
    let currentTab = 'overview';

    function clearPollers() {
        Object.values(pollTimers).forEach(t => t && clearInterval(t));
        pollTimers = { map: null, list: null, stats: null };
        Object.values(pollControllers).forEach(c => c && c.abort && c.abort());
        pollControllers = { map: null, list: null, stats: null };
    }

    function safeFetch(key, url, onJson) {
        // Cancel any in-flight request of the same type
        if (pollControllers[key]) pollControllers[key].abort();
        const ctrl = new AbortController();
        pollControllers[key] = ctrl;

        return fetch(url, { signal: ctrl.signal, cache: 'no-store' })
            .then(res => res.json())
            .then(onJson)
            .catch(err => {
                if (err.name !== 'AbortError') console.error('Fetch error:', url, err);
            });
    }

    function startPollersForTab(tabId) {
        clearPollers();
        currentTab = tabId;

        // Pause polling completely if the page is hidden (saves battery & server)
        if (document.hidden) return;

        if (tabId === 'map') {
            // Fast polling only for ACTIVE drivers (map markers)
            fetchActiveDriversForMap();
            pollTimers.map = setInterval(fetchActiveDriversForMap, 5000);

            // Slower polling for the right-side list (all drivers)
            fetchAllDriversForList();
            pollTimers.list = setInterval(fetchAllDriversForList, 15000);

            // Stats are not critical while on map; fetch occasionally
            fetchStats();
            pollTimers.stats = setInterval(fetchStats, 30000);
        } else if (tabId === 'overview') {
            fetchStats();
            pollTimers.stats = setInterval(fetchStats, 15000);
        }
        // Other tabs: no background polling needed
    }

    // Fetch only active drivers for the map
    function fetchActiveDriversForMap() {
        safeFetch('map', 'get_driver_locations.php?scope=active', (data) => {
            if (data.success && data.drivers) updateMapMarkers(data.drivers);
        });
    }

    // Fetch full driver list for the right panel (less frequent)
    function fetchAllDriversForList() {
        safeFetch('list', 'get_driver_locations.php?scope=all', (data) => {
            if (data.success && data.drivers) updateRightPanelList(data.drivers);
        });
    }

    // When tab visibility changes, pause/resume polling
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearPollers();
        } else {
            startPollersForTab(currentTab);
        }
    });

    navItems.forEach(item => {
        item.addEventListener('click', (e) => {
            if (item.classList.contains('logout')) return; // Let default link behavior work

            e.preventDefault();
            const href = item.getAttribute('href');
            if (!href || !href.startsWith('#')) return;
            const targetId = href.substring(1);

            // Update UI
            navItems.forEach(n => n.classList.remove('active'));
            item.classList.add('active');

            sections.forEach(s => s.classList.remove('active'));
            document.getElementById(targetId).classList.add('active');

            // Handle Map Resize
            if (targetId === 'map' && !mapInitialized) {
                initMap();
                mapInitialized = true;
            } else if (targetId === 'map') {
                setTimeout(() => adminMap.invalidateSize(), 200);
            }

            // Start/stop optimized polling depending on active tab
            startPollersForTab(targetId);

            // Update Header Text
            const titles = {
                'overview': 'Dashboard',
                'map': 'Live Map',
                'drivers': 'User Management',
                'activities': 'Recent Activities'
            };
            const mainTitle = document.getElementById('mainTitle');
            if (mainTitle) mainTitle.textContent = titles[targetId] || 'Dashboard';
        });
    });

    // SEARCH FUNCTIONALITY
    const adminSearch = document.getElementById('adminSearch');
    if (adminSearch) {
        adminSearch.addEventListener('input', function (e) {
            const term = e.target.value.toLowerCase().trim();

            // Filter Driver Table
            const driverRows = document.querySelectorAll('#drivers-table-body tr');
            driverRows.forEach(row => {
                if (row.cells.length < 2) return; // Skip "No drivers found"
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });

            // Filter Admin Table
            const adminRows = document.querySelectorAll('#admins-table-body tr');
            adminRows.forEach(row => {
                if (row.cells.length < 2) return; // Skip "No admins found"
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });

            // Filter Activities Table
            const activityRows = document.querySelectorAll('#activity-table-body tr');
            activityRows.forEach(row => {
                if (row.cells.length < 2) return; // Skip "No activity found"
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // Initialize Map
    function initMap() {
        adminMap = L.map('adminMap', {
            zoomControl: false
        }).setView([14.5995, 120.9842], 13);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(adminMap);

        // Add Zoom Control to bottom right
        L.control.zoom({ position: 'bottomright' }).addTo(adminMap);

        // Start optimized polling for map tab
        startPollersForTab('map');
    }

    // Fetch Locations
    function fetchDriverLocations() {
        fetch('get_driver_locations.php')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.drivers) {
                    updateMapMarkers(data.drivers);
                    updateRightPanelList(data.drivers);
                }
            })
            .catch(err => console.error('Error fetching locations:', err));

        // Since stats are cheap, let's just fetch them periodically
        fetchStats();
    }

    // ✅ UPDATED: Driver Profile Markers (Initial + Floating Name Tag)
    function updateMapMarkers(drivers) {
        if (!adminMap) return;

        // Show drivers who are active OR online but have coordinates
        const visibleDrivers = drivers.filter(d => (d.status === 'active' || d.status === 'online') && d.latitude && d.longitude);
        const currentIds = visibleDrivers.map(d => String(d.user_id));

        // Remove markers that are no longer present in the response
        for (let userId in driverMarkers) {
            if (!currentIds.includes(String(userId))) {
                adminMap.removeLayer(driverMarkers[userId]);
                delete driverMarkers[userId];
            }
        }

        // Update / Add markers
        visibleDrivers.forEach(driver => {
            const { user_id, latitude, longitude, full_name, jeepney_route, license_number, last_updated, status } = driver;

            const initial = (full_name || '?').charAt(0).toUpperCase();
            const safeName = full_name || 'Unknown';

            // Popup content (kept from your current design)
            const timeText = timeAgo(last_updated);
            const popupContent = `
                <div style="font-family: 'Inter', sans-serif;">
                    <div style="font-weight: 800; color: #2d3436; font-size: 14px; margin-bottom: 2px;">${safeName}</div>
                    <div style="color: #636e72; font-size: 12px; margin-bottom: 4px;">${jeepney_route || ''}</div>
                    <div style="display: flex; align-items: center; gap: 5px; font-size: 11px;">
                        <span style="color: #2d3436; font-weight: 600;">${String(status || '').charAt(0).toUpperCase() + String(status || '').slice(1)}</span>
                        <span style="color: #b2bec3;">• ${timeText}</span>
                    </div>
                </div>
            `;

            // Marker HTML (NEW)
            const markerHtml = `
                <div class="driver-marker">
                    <div class="driver-marker-circle marker-${status}">
                        ${initial}
                    </div>
                    <div class="driver-marker-label">${safeName}</div>
                </div>
            `;

            if (driverMarkers[user_id]) {
                // Update existing marker
                driverMarkers[user_id].setLatLng([latitude, longitude]);
                driverMarkers[user_id].setPopupContent(popupContent);

                // Update marker HTML if name/status changed
                const icon = driverMarkers[user_id].getIcon();
                if (icon && icon.options) {
                    const newIcon = L.divIcon({
                        className: 'custom-driver-icon',
                        html: markerHtml,
                        iconSize: [140, 44],
                        iconAnchor: [70, 22]
                    });
                    driverMarkers[user_id].setIcon(newIcon);
                }
            } else {
                // Create new marker
                const marker = L.marker([latitude, longitude], {
                    icon: L.divIcon({
                        className: 'custom-driver-icon',
                        html: markerHtml,
                        iconSize: [140, 44],
                        iconAnchor: [70, 22]
                    })
                }).addTo(adminMap);

                // Auto-center map on first driver if not moved by user
                if (visibleDrivers.length > 0 && !window.mapCenteredOnce) {
                    const group = new L.featureGroup(Object.values(driverMarkers));
                    if (group.getLayers().length > 0) {
                        adminMap.fitBounds(group.getBounds().pad(0.5));
                        window.mapCenteredOnce = true;
                    }
                }

                marker.bindPopup(popupContent, { offset: [0, -10] });

                // Show popup on hover
                marker.on('mouseover', function () { this.openPopup(); });
                marker.on('mouseout', function () { this.closePopup(); });

                driverMarkers[user_id] = marker;
            }
        });
    }

    function updateRightPanelList(drivers) {
        const listContainer = document.querySelector('.driver-list');
        if (!listContainer) return;

        listContainer.innerHTML = '';

        if (!drivers || drivers.length === 0) {
            listContainer.innerHTML = '<p style="color:#bdc3c7; text-align:center; margin-top:20px;">No drivers found</p>';
            return;
        }

        drivers.forEach(driver => {
            let statusDot = 'offline';
            let statusText = `Last: ${timeAgo(driver.last_seen || driver.last_updated)}`;
            let avatarColor = '#95a5a6';

            if (driver.status === 'active') {
                statusDot = 'online';
                statusText = 'GPS Active';
                avatarColor = '#2ecc71';
            } else if (driver.status === 'online') {
                statusDot = 'away';
                statusText = 'Online (GPS Off)';
                avatarColor = '#3498db';
            }

            const html = `
                <div class="driver-item" style="cursor:pointer;" onclick="showDriverHistory(${driver.user_id}, '${driver.full_name}')">
                    <div class="driver-avatar" style="background-color: ${avatarColor}; display:grid; place-items:center; color:white; font-weight:bold;">
                        ${driver.full_name.charAt(0)}
                    </div>
                    <div class="driver-info">
                        <h4>${driver.full_name}</h4>
                        <p style="font-size:11px; color:#7f8c8d;">${statusText}</p>
                    </div>
                    <div class="status-dot ${statusDot}"></div>
                </div>
            `;
            listContainer.insertAdjacentHTML('beforeend', html);
        });

        // Update header count (Active OR Online)
        const activeCount = drivers.filter(d => d.status === 'active' || d.status === 'online').length;
        const headerCount = document.querySelector('.panel-header .count');
        if (headerCount) headerCount.textContent = `(${activeCount})`;
    }

    function fetchStats() {
        fetch('get_stats.php')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.stats) {
                    document.getElementById('stat-earnings').textContent = '₱ ' + Number(data.stats.total_earnings).toLocaleString();
                    document.getElementById('stat-trips').textContent = data.stats.total_trips;
                    document.getElementById('stat-drivers').textContent = data.stats.total_drivers;
                }
            });
    }

    // ===== DATA FETCHING FOR TAB TABLES =====

    // Fetch Users when tab is clicked
    document.querySelector('a[href="#drivers"]')?.addEventListener('click', loadUsers);

    function loadUsers() {
        fetch('admin_actions.php?action=get_users')
            .then(res => res.json())
            .then(data => {
                const driverBody = document.getElementById('drivers-table-body');
                const adminBody = document.getElementById('admins-table-body');

                if (!driverBody || !adminBody) return;

                driverBody.innerHTML = '';
                adminBody.innerHTML = '';

                if (data.success && data.users) {
                    data.users.forEach(u => {
                        if (u.type === 'admin') {
                            const badgeClass = u.status === 'active' ? 'badge success' : 'badge danger';
                            const row = `
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <div style="width:36px; height:36px; background:#e3f2fd; color:#3498db; border-radius:10px; display:grid; place-items:center; font-weight:bold;">${u.full_name.charAt(0)}</div>
                                            <div>
                                                <div style="font-weight:600; color:#2c3e50;">${u.full_name}</div>
                                                <div style="font-size:12px; color:#95a5a6;">@${u.username}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span style="color:#7f8c8d; font-size:13px; font-weight:500;">${u.admin_level || 'Standard'}</span></td>
                                    <td><span class="${badgeClass}">${u.status}</span></td>
                                </tr>
                            `;
                            adminBody.insertAdjacentHTML('beforeend', row);
                        } else {
                            const badgeClass = u.status === 'active' ? 'badge success' : 'badge danger';
                            const row = `
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px; cursor:pointer;" onclick="showDriverHistory(${u.id}, '${u.full_name}')">
                                            <div style="width:36px; height:36px; background:#e8f5e9; color:#2ecc71; border-radius:10px; display:grid; place-items:center; font-weight:bold;">${u.full_name.charAt(0)}</div>
                                            <div>
                                                <div style="font-weight:600; color:#2c3e50;">${u.full_name}</div>
                                                <div style="font-size:12px; color:#95a5a6;">@${u.username}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:#2c3e50; font-weight:500;">${u.jeepney_route || 'N/A'}</td>
                                    <td style="color:#7f8c8d; font-family:monospace;">${u.license_number || '-'}</td>
                                    <td><span class="${badgeClass}">${u.status}</span></td>
                                    <td>
                                        <button class="btn trash-btn" onclick="deleteUser(${u.id})" style="background:#fff5f5; color:#ff7675; width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; transition:all 0.2s; padding:0;">
                                            <i class="fa-solid fa-trash-can" style="font-size:14px;"></i>
                                        </button>
                                    </td>
                                </tr>
                            `;
                            driverBody.insertAdjacentHTML('beforeend', row);
                        }
                    });

                    if (driverBody.innerHTML === '') driverBody.innerHTML = '<tr><td colspan="5">No drivers found</td></tr>';
                    if (adminBody.innerHTML === '') adminBody.innerHTML = '<tr><td colspan="3">No admins found</td></tr>';
                }
            });
    }

    // Fetch Activities when tab is clicked
    document.querySelector('a[href="#activities"]')?.addEventListener('click', loadActivities);

    function loadActivities() {
        console.log('Loading activities...');
        fetch('admin_actions.php?action=get_activities')
            .then(res => res.json())
            .then(data => {
                const tbody = document.getElementById('activity-table-body');
                if (!tbody) return;
                tbody.innerHTML = '';

                if (data.success && data.activities && data.activities.length > 0) {
                    data.activities.forEach(a => {
                        const amount = Number(a.total_earnings || 0).toFixed(2);
                        const distance = Number(a.total_km || 0).toFixed(2);
                        const statusBadge = a.status === 'completed' ? 'badge success' : 'badge warning';

                        // Calculate Duration
                        let durationDisplay = '--';
                        if (a.start_time && a.end_time) {
                            const start = new Date(a.start_time);
                            const end = new Date(a.end_time);
                            const diffMins = Math.floor((end - start) / 60000);
                            durationDisplay = diffMins + ' mins';
                        } else if (a.status === 'ongoing') {
                            durationDisplay = 'Active';
                        }

                        const row = `
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div style="width:36px; height:36px; background:#fff3e0; color:#e67e22; border-radius:10px; display:grid; place-items:center;">
                                            <i class="fa-solid fa-clock-rotate-left"></i>
                                        </div>
                                        <div>
                                            <div style="font-weight:600; color:#2c3e50;">${a.full_name || 'Unknown Driver'}</div>
                                            <div style="font-size:11px; color:#95a5a6;">Journey ID: #${a.id}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight:600; color:#27ae60;">+ ₱ ${amount}</div>
                                </td>
                                <td>
                                    <div style="font-weight:600; color:#3498db;">${distance} km</div>
                                </td>
                                <td>
                                    <div style="font-size:13px; color:#7f8c8d;">${durationDisplay}</div>
                                </td>
                                <td>
                                    <div style="font-size:13px; color:#7f8c8d;">
                                        <i class="fa-regular fa-calendar" style="margin-right:6px; opacity:0.7;"></i>${a.start_time}
                                    </div>
                                </td>
                                <td><span class="${statusBadge}">${a.status || 'Ongoing'}</span></td>
                            </tr>
                        `;
                        tbody.insertAdjacentHTML('beforeend', row);
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px; color:#95a5a6;">No recent activities found</td></tr>';
                }
            })
            .catch(err => console.error('Error loading activities:', err));
    }

    // ===== MODAL LOGIC =====
    window.openAdminModal = function () { document.getElementById('addAdminModal').classList.add('active'); }
    window.closeAdminModal = function () { document.getElementById('addAdminModal').classList.remove('active'); }

    window.openDriverModal = function () { document.getElementById('addDriverModal').classList.add('active'); }
    window.closeDriverModal = function () { document.getElementById('addDriverModal').classList.remove('active'); }

    // Create Admin
    document.getElementById('addAdminForm').addEventListener('submit', function (e) {
        e.preventDefault();
        submitForm(new FormData(this), 'admin');
    });

    // Create Driver
    document.getElementById('addDriverForm').addEventListener('submit', function (e) {
        e.preventDefault();
        submitForm(new FormData(this), 'driver');
    });

    function submitForm(formData, type) {
        fetch('admin_actions.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(type === 'admin' ? 'Admin created!' : 'Driver created!');
                    if (type === 'admin') closeAdminModal(); else closeDriverModal();
                    loadUsers();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }

    // Delete User
    window.deleteUser = function (id) {
        if (!confirm('Are you sure you want to delete this user? This cannot be undone.')) return;

        const fd = new FormData();
        fd.append('action', 'delete_user');
        fd.append('user_id', id);

        fetch('admin_actions.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    loadUsers();
                } else {
                    alert('Failed to delete: ' + data.message);
                }
            });
    }

    // Filter User View
    window.filterUserView = function (view) {
        // Update Buttons
        document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');

        const drivers = document.getElementById('drivers-section');
        const admins = document.getElementById('admins-section');

        if (view === 'all') {
            drivers.style.display = 'block';
            admins.style.display = 'block';
        } else if (view === 'drivers') {
            drivers.style.display = 'block';
            admins.style.display = 'none';
        } else if (view === 'admins') {
            drivers.style.display = 'none';
            admins.style.display = 'block';
        }
    }

    // Driver History Drill-down
    window.showDriverHistory = function (userId, driverName) {
        const modal = document.getElementById('driverHistoryModal');
        const title = document.getElementById('historyModalTitle');
        const list = document.getElementById('historyList');

        if (!modal || !list) return;

        title.textContent = `History: ${driverName}`;
        list.innerHTML = '<p style="text-align: center; color: #95a5a6; padding: 20px;">Loading history...</p>';
        modal.classList.add('active');

        fetch(`admin_actions.php?action=get_driver_history&user_id=${userId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.history && data.history.length > 0) {
                    list.innerHTML = data.history.map(j => {
                        const date = new Date(j.start_time).toLocaleString();
                        const earnings = Number(j.total_earnings || 0).toFixed(2);
                        const distance = Number(j.total_km || 0).toFixed(1);

                        let duration = '--';
                        if (j.end_time) {
                            const diff = Math.floor((new Date(j.end_time) - new Date(j.start_time)) / 60000);
                            duration = diff + ' mins';
                        } else if (j.status === 'ongoing') {
                            duration = 'Active';
                        }

                        return `
                            <div class="history-item">
                                <div class="info">
                                    <span class="label" style="color: ${j.status === 'completed' ? '#2ecc71' : '#f1c40f'}">${j.status}</span>
                                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 2px;">${date}</div>
                                    <div style="font-size: 12px; color: #7f8c8d;">${j.total_passengers} pax | ${duration}</div>
                                </div>
                                <div class="stats">
                                    <div style="font-weight: 700; color: #27ae60;">₱ ${earnings}</div>
                                    <div style="font-size: 12px; color: #3498db;">${distance} km</div>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    list.innerHTML = '<p style="text-align: center; color: #95a5a6; padding: 20px;">No journey history found.</p>';
                }
            })
            .catch(err => {
                console.error('Error fetching driver history:', err);
                list.innerHTML = '<p style="text-align: center; color: #e74c3c; padding: 20px;">Error loading history.</p>';
            });
    };

    window.closeHistoryModal = function () {
        document.getElementById('driverHistoryModal')?.classList.remove('active');
    };

    // Initial load
    fetchStats();
    fetchDriverLocations(); // Pre-fetch locations
    loadUsers(); // Pre-load users
    loadActivities(); // Pre-load activities
});
