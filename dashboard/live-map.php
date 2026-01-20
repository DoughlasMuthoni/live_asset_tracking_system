<?php
$page_title = "Live Map";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';
require_once '../includes/MapProvider.class.php';

$db = new Database();
$conn = $db->connect();
$tracker = new Tracker($conn);

// Get latest positions
$positions = $tracker->getLatestPositions();

// Initialize map provider
$mapProvider = MapProvider::getInstance();
$mapProviderType = $mapProvider->getProviderType();
$mapCenter = $mapProvider->getDefaultCenter();
$mapZoom = $mapProvider->getDefaultZoom();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Live Vehicle Tracking</h1>
                <p class="text-muted mb-0">Real-time monitoring of all vehicles on interactive map</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" onclick="fitMapToMarkers()">
                    <i class="bi bi-arrows-angle-contract"></i> Fit to Markers
                </button>
                <button class="btn btn-primary" onclick="refreshMap()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Map Controls -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-success me-2" style="width: 15px; height: 15px;"></span>
                                        <small>Moving (> 5km/h)</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-warning me-2" style="width: 15px; height: 15px;"></span>
                                        <small>Stopped/Idle</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-secondary me-2" style="width: 15px; height: 15px;"></span>
                                        <small>Inactive/Offline</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-danger me-2" style="width: 15px; height: 15px;"></span>
                                        <small>Maintenance</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="input-group input-group-sm" style="max-width: 300px;">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" id="vehicleSearch" placeholder="Search vehicles..." onkeyup="filterVehicles(this.value)">
                                    <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row">
            <!-- Map Section -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-body p-0">
                        <div id="map" style="height: 600px; width: 100%;"></div>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                Last updated: <span id="last-update-time"><?php echo date('H:i:s'); ?></span>
                                | Map Provider: <span id="map-provider-info"><?php echo $mapProviderType; ?></span>
                            </small>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-secondary" onclick="clearAllRoutes()" data-bs-toggle="tooltip" title="Clear Routes">
                                    <i class="bi bi-trash"></i> Clear Routes
                                </button>
                                <?php if ($mapProviderType === 'google'): ?>
                                <button class="btn btn-outline-secondary" onclick="toggleTraffic()" data-bs-toggle="tooltip" title="Toggle Traffic">
                                    <i class="bi bi-car-front"></i> Traffic
                                </button>
                                <?php endif; ?>
                                <button class="btn btn-outline-secondary" onclick="toggleSatellite()" data-bs-toggle="tooltip" title="Satellite View">
                                    <i class="bi bi-globe"></i> Satellite
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicle List -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Active Vehicles (<?php echo count($positions); ?>)</h5>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="autoRefresh" checked>
                            <label class="form-check-label" for="autoRefresh">Auto-refresh</label>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush" id="vehicleList" style="max-height: 550px; overflow-y: auto;">
                            <?php if (count($positions) > 0): ?>
                                <?php foreach ($positions as $index => $vehicle): ?>
                                    <div class="list-group-item list-group-item-action vehicle-item" 
                                         data-vehicle-id="<?php echo $vehicle['id']; ?>"
                                         onclick="focusVehicle(<?php echo $vehicle['id']; ?>)"
                                         style="cursor: pointer;">
                                        <div class="d-flex w-100 justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center mb-1">
                                                    <h6 class="mb-0 me-2"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h6>
                                                    <?php if ($vehicle['status'] == 'active'): ?>
                                                        <?php if ($vehicle['speed'] > 5): ?>
                                                            <span class="badge bg-success">Moving</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">Stopped</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <?php if ($vehicle['driver_name']): ?>
                                                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($vehicle['driver_name']); ?> | 
                                                    <?php endif; ?>
                                                    <i class="bi bi-speedometer2"></i> <?php echo round($vehicle['speed'], 1); ?> km/h
                                                </div>
                                                <div class="text-muted small mt-1">
                                                    <i class="bi bi-clock"></i> <?php echo date('H:i', strtotime($vehicle['gps_time'])); ?> | 
                                                    <i class="bi bi-geo-alt"></i> 
                                                    <?php echo round($vehicle['latitude'], 4); ?>, <?php echo round($vehicle['longitude'], 4); ?>
                                                </div>
                                            </div>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" type="button" 
                                                        data-bs-toggle="dropdown" aria-expanded="false" 
                                                        onclick="event.stopPropagation();">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a class="dropdown-item" href="#" onclick="focusVehicle(<?php echo $vehicle['id']; ?>); event.stopPropagation();">
                                                            <i class="bi bi-eye"></i> Focus on Map
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="history.php?vehicle_id=<?php echo $vehicle['id']; ?>" onclick="event.stopPropagation();">
                                                            <i class="bi bi-clock-history"></i> View History
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="#" onclick="event.stopPropagation();">
                                                            <i class="bi bi-exclamation-triangle"></i> Report Issue
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="list-group-item text-center py-5">
                                    <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                                    <h5 class="text-muted">No Vehicles Found</h5>
                                    <p class="text-muted small">Add vehicles or check tracker connections</p>
                                    <a href="vehicles.php" class="btn btn-primary btn-sm">
                                        <i class="bi bi-plus-circle"></i> Add Vehicle
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicle Details Modal -->
        <div class="modal fade" id="vehicleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalVehicleName"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="modalVehicleContent">
                        <!-- Content loaded via JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<!-- Add Leaflet CSS and JS for OpenStreetMap -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<!-- Add Leaflet MarkerCluster for better marker management -->
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

<script>
    // Vehicle positions from PHP
    const vehiclePositions = <?php echo json_encode($positions); ?>;
    const mapProvider = '<?php echo $mapProviderType; ?>';
    
    // Map configuration for OpenStreetMap
    const mapConfig = {
        provider: mapProvider,
        center: [<?php echo $mapCenter['lat']; ?>, <?php echo $mapCenter['lng']; ?>],
        zoom: <?php echo $mapZoom; ?>,
        minZoom: 3,
        maxZoom: 19
    };

    // Map variables
    let map;
    let markers = {};
    let markerCluster;
    let satelliteLayer;
    let currentView = 'roadmap';

    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Load and initialize map (OpenStreetMap)
        initializeMap();
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Setup auto-refresh
        setupAutoRefresh();
        
        // Start real-time updates if needed
        if (typeof startRealTimeUpdates === 'function') {
            startRealTimeUpdates();
        }
    });
    
    function initializeMap() {
        // Initialize OpenStreetMap
        map = L.map('map').setView(mapConfig.center, mapConfig.zoom);
        
        // Add base tile layer (OpenStreetMap)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: mapConfig.maxZoom,
            minZoom: mapConfig.minZoom
        }).addTo(map);
        
        // Add satellite layer (optional)
        satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
            maxZoom: mapConfig.maxZoom,
            minZoom: mapConfig.minZoom
        });
        
        // Initialize marker cluster
        markerCluster = L.markerClusterGroup({
            maxClusterRadius: 50,
            iconCreateFunction: function (cluster) {
                const count = cluster.getChildCount();
                let size = 'small';
                if (count > 100) size = 'large';
                else if (count > 10) size = 'medium';
                
                return L.divIcon({
                    html: `<div class="cluster-marker cluster-${size}">${count}</div>`,
                    className: 'custom-cluster',
                    iconSize: L.point(40, 40)
                });
            }
        });
        
        map.addLayer(markerCluster);
        
        // Add markers for vehicles
        if (vehiclePositions.length > 0) {
            updateMapMarkers(vehiclePositions);
        }
        
        // Add scale control
        L.control.scale().addTo(map);
        
        // Add zoom control with better position
        map.zoomControl.setPosition('topright');
    }
    
    function createVehicleMarker(vehicle) {
        if (!vehicle.latitude || !vehicle.longitude) return null;
        
        const lat = parseFloat(vehicle.latitude);
        const lng = parseFloat(vehicle.longitude);
        
        // Choose marker color based on status
        let markerColor = '#3B82F6'; // Blue for normal
        let iconClass = 'bi-geo-alt';
        
        if (vehicle.status !== 'active') {
            markerColor = '#6B7280'; // Gray for inactive
            iconClass = 'bi-power';
        } else if (vehicle.speed > 5) {
            markerColor = '#10B981'; // Green for moving
            iconClass = 'bi-play-circle';
        } else {
            markerColor = '#F59E0B'; // Orange for stopped
            iconClass = 'bi-pause-circle';
        }
        
        // Create custom marker
        const markerHtml = `
            <div class="vehicle-marker" style="background-color: ${markerColor};">
                <i class="bi ${iconClass}"></i>
            </div>
        `;
        
        const icon = L.divIcon({
            html: markerHtml,
            className: 'custom-vehicle-marker',
            iconSize: [32, 32],
            iconAnchor: [16, 32]
        });
        
        const marker = L.marker([lat, lng], { 
            icon: icon,
            title: vehicle.vehicle_name
        });
        
        // Add tooltip
        marker.bindTooltip(`
            <div class="vehicle-tooltip">
                <strong>${vehicle.vehicle_name}</strong><br>
                Speed: ${parseFloat(vehicle.speed).toFixed(1)} km/h<br>
                Status: ${vehicle.status}<br>
                ${vehicle.driver_name ? `Driver: ${vehicle.driver_name}` : ''}
            </div>
        `, {
            direction: 'top',
            offset: [0, -16]
        });
        
        // Add click event
        marker.on('click', function(e) {
            focusVehicle(vehicle.id);
        });
        
        return marker;
    }
    
    function updateMapMarkers(positions) {
        // Clear existing markers
        markerCluster.clearLayers();
        markers = {};
        
        // Add new markers
        positions.forEach(vehicle => {
            const marker = createVehicleMarker(vehicle);
            if (marker) {
                markers[vehicle.id] = marker;
                markerCluster.addLayer(marker);
            }
        });
        
        // If no positions, ensure map has at least default view
        if (positions.length === 0) {
            map.setView(mapConfig.center, mapConfig.zoom);
        }
    }
    
    function fitMapToMarkers() {
        if (!map || Object.keys(markers).length === 0) {
            map.setView(mapConfig.center, mapConfig.zoom);
            return;
        }
        
        // Create bounds from all markers
        const markerGroup = L.featureGroup(Object.values(markers));
        const bounds = markerGroup.getBounds();
        
        if (bounds.isValid()) {
            map.fitBounds(bounds.pad(0.1)); // Add 10% padding
        }
    }
    
    function setupAutoRefresh() {
        const autoRefreshToggle = document.getElementById('autoRefresh');
        const refreshInterval = 30000; // 30 seconds
        
        let refreshTimer = null;
        
        function startAutoRefresh() {
            if (refreshTimer) clearInterval(refreshTimer);
            refreshTimer = setInterval(refreshMap, refreshInterval);
        }
        
        function stopAutoRefresh() {
            if (refreshTimer) {
                clearInterval(refreshTimer);
                refreshTimer = null;
            }
        }
        
        // Initial state
        if (autoRefreshToggle.checked) {
            startAutoRefresh();
        }
        
        // Toggle auto-refresh
        autoRefreshToggle.addEventListener('change', function() {
            if (this.checked) {
                startAutoRefresh();
                showToast('Auto-refresh enabled', 'Map will update every 30 seconds', 'info');
            } else {
                stopAutoRefresh();
                showToast('Auto-refresh disabled', 'Map updates paused', 'warning');
            }
        });
    }
    
    function refreshMap() {
        fetch('<?php echo BASE_URL; ?>api/positions.php?action=latest')
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Update vehicle positions
                    vehiclePositions.length = 0;
                    data.positions.forEach(pos => vehiclePositions.push(pos));
                    
                    // Update map markers
                    updateMapMarkers(data.positions);
                    
                    // Update vehicle list
                    updateVehicleList(data.positions);
                    
                    // Update timestamp
                    document.getElementById('last-update-time').textContent = 
                        new Date().toLocaleTimeString();
                    
                    // Show notification
                    const movingCount = data.positions.filter(v => v.speed > 5).length;
                    showToast('Map Updated', `${data.positions.length} vehicles, ${movingCount} moving`, 'success');
                } else {
                    throw new Error(data.message || 'Failed to update map');
                }
            })
            .catch(error => {
                console.error('Refresh error:', error);
                showToast('Update Failed', 'Could not fetch vehicle data', 'error');
            });
    }
    
    function focusVehicle(vehicleId) {
        // Highlight in list
        document.querySelectorAll('.vehicle-item').forEach(item => {
            item.classList.remove('active', 'bg-light');
            if (parseInt(item.dataset.vehicleId) === vehicleId) {
                item.classList.add('active', 'bg-light');
                // Scroll into view
                item.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        
        // Find vehicle and center map on it
        const vehicle = vehiclePositions.find(v => v.id === vehicleId);
        if (!vehicle || !vehicle.latitude || !vehicle.longitude) return;
        
        const lat = parseFloat(vehicle.latitude);
        const lng = parseFloat(vehicle.longitude);
        
        if (map) {
            map.setView([lat, lng], 16);
            
            // Highlight marker
            if (markers[vehicleId]) {
                const marker = markers[vehicleId];
                marker.openTooltip();
                
                // Add pulsing effect
                marker.getElement().classList.add('pulse');
                setTimeout(() => {
                    if (marker.getElement()) {
                        marker.getElement().classList.remove('pulse');
                    }
                }, 2000);
            }
        }
        
        // Show vehicle details
        showVehicleDetails(vehicleId);
    }
    
    function showVehicleDetails(vehicleId) {
        const vehicle = vehiclePositions.find(v => v.id === vehicleId);
        if (!vehicle) return;
        
        const modal = new bootstrap.Modal(document.getElementById('vehicleModal'));
        document.getElementById('modalVehicleName').textContent = vehicle.vehicle_name;
        
        // Format last update time
        const lastUpdate = new Date(vehicle.gps_time);
        const formattedTime = lastUpdate.toLocaleString();
        
        const content = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Vehicle Information</h6>
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Registration:</strong></td>
                            <td>${vehicle.registration_number || 'N/A'}</td>
                        </tr>
                        <tr>
                            <td><strong>IMEI:</strong></td>
                            <td>${vehicle.imei_number || 'N/A'}</td>
                        </tr>
                        <tr>
                            <td><strong>Type:</strong></td>
                            <td>${vehicle.vehicle_type ? vehicle.vehicle_type.replace('_', ' ') : 'N/A'}</td>
                        </tr>
                        <tr>
                            <td><strong>Driver:</strong></td>
                            <td>${vehicle.driver_name || 'Not assigned'}</td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td>${vehicle.driver_phone || 'N/A'}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Current Status</h6>
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Speed:</strong></td>
                            <td>
                                ${parseFloat(vehicle.speed).toFixed(1)} km/h
                                ${vehicle.speed > 80 ? '<span class="badge bg-danger ms-2">Over Speed</span>' : ''}
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Location:</strong></td>
                            <td>${parseFloat(vehicle.latitude).toFixed(6)}, ${parseFloat(vehicle.longitude).toFixed(6)}</td>
                        </tr>
                        <tr>
                            <td><strong>Last Update:</strong></td>
                            <td>${formattedTime}</td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td>
                                ${vehicle.status === 'active' ? 
                                    (vehicle.speed > 5 ? 
                                        '<span class="badge bg-success">Moving</span>' : 
                                        '<span class="badge bg-warning">Stopped</span>') : 
                                    '<span class="badge bg-secondary">Inactive</span>'}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="mt-3">
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="history.php?vehicle_id=${vehicleId}" class="btn btn-outline-primary">
                        <i class="bi bi-clock-history"></i> View History
                    </a>
                    <a href="vehicles.php?edit=${vehicleId}" class="btn btn-primary">
                        <i class="bi bi-pencil"></i> Edit Vehicle
                    </a>
                </div>
            </div>
        `;
        
        document.getElementById('modalVehicleContent').innerHTML = content;
        modal.show();
    }
    
    function filterVehicles(searchTerm) {
        const items = document.querySelectorAll('.vehicle-item');
        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            item.style.display = text.includes(searchTerm.toLowerCase()) ? '' : 'none';
        });
    }
    
    function clearSearch() {
        document.getElementById('vehicleSearch').value = '';
        filterVehicles('');
    }
    
    function toggleSatellite() {
        if (!map) return;
        
        if (currentView === 'roadmap') {
            // Switch to satellite
            map.eachLayer(function(layer) {
                if (layer instanceof L.TileLayer && layer._url.includes('openstreetmap')) {
                    map.removeLayer(layer);
                }
            });
            satelliteLayer.addTo(map);
            currentView = 'satellite';
            showToast('Satellite View', 'Switched to satellite imagery', 'info');
        } else {
            // Switch back to roadmap
            map.eachLayer(function(layer) {
                if (layer instanceof L.TileLayer && layer._url.includes('arcgisonline')) {
                    map.removeLayer(layer);
                }
            });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: mapConfig.maxZoom,
                minZoom: mapConfig.minZoom
            }).addTo(map);
            currentView = 'roadmap';
            showToast('Map View', 'Switched to roadmap view', 'info');
        }
    }
    
    function updateVehicleList(positions) {
        const vehicleList = document.getElementById('vehicleList');
        if (!vehicleList) return;
        
        if (positions.length === 0) {
            vehicleList.innerHTML = `
                <div class="list-group-item text-center py-5">
                    <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                    <h5 class="text-muted">No Vehicles Found</h5>
                    <p class="text-muted small">Add vehicles or check tracker connections</p>
                    <a href="vehicles.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> Add Vehicle
                    </a>
                </div>
            `;
            return;
        }
        
        const listItems = positions.map(vehicle => `
            <div class="list-group-item list-group-item-action vehicle-item" 
                 data-vehicle-id="${vehicle.id}"
                 onclick="focusVehicle(${vehicle.id})"
                 style="cursor: pointer;">
                <div class="d-flex w-100 justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center mb-1">
                            <h6 class="mb-0 me-2">${vehicle.vehicle_name}</h6>
                            ${vehicle.status === 'active' ? 
                                (vehicle.speed > 5 ? 
                                    '<span class="badge bg-success">Moving</span>' : 
                                    '<span class="badge bg-warning">Stopped</span>') : 
                                '<span class="badge bg-secondary">Inactive</span>'}
                        </div>
                        <div class="text-muted small">
                            ${vehicle.driver_name ? 
                                `<i class="bi bi-person"></i> ${vehicle.driver_name} | ` : ''}
                            <i class="bi bi-speedometer2"></i> ${parseFloat(vehicle.speed).toFixed(1)} km/h
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="bi bi-clock"></i> ${new Date(vehicle.gps_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})} | 
                            <i class="bi bi-geo-alt"></i> 
                            ${parseFloat(vehicle.latitude).toFixed(4)}, ${parseFloat(vehicle.longitude).toFixed(4)}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
        
        vehicleList.innerHTML = listItems;
    }
    
    function clearAllRoutes() {
        // Implementation for clearing routes if you have route layers
        showToast('Routes Cleared', 'All route history cleared from map', 'info');
    }
    
    function showToast(title, message, type) {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <strong>${title}</strong>: ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        setTimeout(() => {
            if (toast.parentNode) {
                document.body.removeChild(toast);
            }
        }, 5000);
    }
    // WebSocket connection for real-time updates
function connectWebSocket() {
    const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    const wsHost = window.location.hostname;
    const wsPort = 8080; // Your WebSocket server port
    const wsUrl = `${wsProtocol}//${wsHost}:${wsPort}/tracking`;
    
    const socket = new WebSocket(wsUrl);
    
    socket.onopen = function(e) {
        console.log('WebSocket connected');
        // Request current positions
        socket.send(JSON.stringify({
            type: 'get_positions'
        }));
    };
    
    socket.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        switch(data.type) {
            case 'all_positions':
                // Update map with all positions
                updateMap(data.positions);
                break;
                
            case 'vehicle_update':
                // Update single vehicle position
                updateVehiclePosition(data.data);
                break;
                
            case 'new_alert':
                // Show alert notification
                showAlertNotification(data.alert);
                break;
        }
    };
    
    socket.onclose = function(event) {
        console.log('WebSocket disconnected');
        // Attempt to reconnect after 5 seconds
        setTimeout(connectWebSocket, 5000);
    };
    
    socket.onerror = function(error) {
        console.error('WebSocket error:', error);
    };
    
    return socket;
}

// Update vehicle position on map
function updateVehiclePosition(vehicleData) {
    if (window.markers && window.markers[vehicleData.vehicle_id]) {
        const marker = window.markers[vehicleData.vehicle_id];
        const newLatLng = [vehicleData.latitude, vehicleData.longitude];
        
        // Smooth animation
        marker.setLatLng(newLatLng);
        
        // Update tooltip
        marker.setTooltipContent(`
            ${vehicleData.vehicle_name || vehicleData.vehicle_id}<br>
            Speed: ${vehicleData.speed} km/h<br>
            Last: ${new Date(vehicleData.timestamp).toLocaleTimeString()}
        `);
        
        // Update vehicle list
        updateVehicleListItem(vehicleData);
    }
}

// Show alert notification
function showAlertNotification(alert) {
    const alertSound = document.getElementById('alertSound');
    if (alertSound) {
        alertSound.play().catch(e => console.log('Audio play failed:', e));
    }
    
    showToast(alert.type.toUpperCase(), alert.message, 'danger');
    
    // Update alert badge
    const badge = document.querySelector('.alert-badge');
    if (badge) {
        const currentCount = parseInt(badge.textContent) || 0;
        badge.textContent = currentCount + 1;
        badge.style.display = 'inline-block';
    }
}

// Call this when page loads
document.addEventListener('DOMContentLoaded', function() {
    connectWebSocket();
});
</script>

<style>
    /* Custom marker styles */
    .vehicle-marker {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        border: 2px solid white;
        box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        cursor: pointer;
    }
    
    .vehicle-marker i {
        font-size: 14px;
    }
    
    .custom-vehicle-marker {
        background: transparent !important;
        border: none !important;
    }
    
    /* Marker pulse effect */
    .pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
        }
    }
    
    /* Cluster marker styles */
    .cluster-marker {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #3B82F6;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        border: 3px solid white;
        box-shadow: 0 2px 5px rgba(0,0,0,0.3);
    }
    
    .cluster-small {
        width: 40px;
        height: 40px;
        font-size: 14px;
    }
    
    .cluster-medium {
        width: 50px;
        height: 50px;
        font-size: 16px;
    }
    
    .cluster-large {
        width: 60px;
        height: 60px;
        font-size: 18px;
    }
    
    /* Tooltip styles */
    .vehicle-tooltip {
        font-size: 12px;
        max-width: 200px;
    }
    
    /* List item hover effect */
    .vehicle-item:hover {
        background-color: #f8f9fa;
    }
    
    .vehicle-item.active {
        background-color: #e7f1ff;
        border-left: 4px solid #3B82F6;
    }
    
    /* Loading overlay */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(255, 255, 255, 0.8);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    
    /* Map container adjustments */
    #map {
        border-radius: 8px;
        overflow: hidden;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        #map {
            height: 400px;
        }
        
        .card-footer .btn-group {
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .card-footer .btn-group .btn {
            margin-bottom: 5px;
        }
    }
</style>