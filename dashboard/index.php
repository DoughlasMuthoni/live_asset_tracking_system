<?php
$page_title = "Dashboard";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';
require_once '../includes/MapProvider.class.php'; // Add this

$db = new Database();
$conn = $db->connect();
$tracker = new Tracker($conn);

// Initialize map provider
$mapProvider = MapProvider::getInstance();
$mapProviderType = $mapProvider->getProviderType();

// Get dashboard statistics
$stats_sql = "SELECT 
    COUNT(*) as total_vehicles,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_vehicles,
    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance_vehicles
    FROM vehicles";
$stats = $conn->query($stats_sql)->fetch(PDO::FETCH_ASSOC);

// Get recent positions
$positions = $tracker->getLatestPositions();
$moving_vehicles = array_filter($positions, fn($v) => $v['speed'] > 5);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Dashboard Overview</h1>
                <p class="text-muted mb-0">Real-time monitoring of your fleet</p>
            </div>
            <div>
                <button class="btn btn-primary" onclick="refreshDashboard()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-primary border-4 shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-primary text-uppercase mb-1">
                                    Total Vehicles
                                </div>
                                <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $stats['total_vehicles']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-truck fs-1 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-success border-4 shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-success text-uppercase mb-1">
                                    Active Vehicles
                                </div>
                                <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $stats['active_vehicles']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-check-circle fs-1 text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-warning border-4 shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-warning text-uppercase mb-1">
                                    Moving Now
                                </div>
                                <div class="h5 mb-0 fw-bold text-gray-800"><?php echo count($moving_vehicles); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-speedometer2 fs-1 text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-danger border-4 shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-danger text-uppercase mb-1">
                                    In Maintenance
                                </div>
                                <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $stats['maintenance_vehicles']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-tools fs-1 text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map and Recent Activity -->
        <div class="row">
            <!-- Live Map -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-map me-2"></i>Live Vehicle Locations
                            <small class="text-muted ms-2">(<?php echo $mapProviderType; ?>)</small>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div id="map" style="height: 400px;"></div>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="row">
                            <div class="col">
                                <small class="text-muted">
                                    <i class="bi bi-circle-fill text-success me-1"></i> Moving
                                    <i class="bi bi-circle-fill text-warning ms-3 me-1"></i> Stopped
                                    <i class="bi bi-circle-fill text-secondary ms-3 me-1"></i> Offline
                                </small>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-sm btn-outline-primary" onclick="fitMapToMarkers()">
                                    <i class="bi bi-arrows-angle-contract"></i> Fit to Markers
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-clock-history me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
                            <?php if (count($positions) > 0): ?>
                                <?php foreach (array_slice($positions, 0, 8) as $vehicle): ?>
                                    <div class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h6>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($vehicle['gps_time'])); ?></small>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <span class="status-indicator 
                                                <?php echo ($vehicle['speed'] > 5) ? 'status-moving' : 'status-stopped'; ?> 
                                                me-2"></span>
                                            <small class="text-muted">
                                                <?php echo round($vehicle['speed'], 1); ?> km/h
                                                <?php if ($vehicle['driver_name']): ?>
                                                    • <?php echo htmlspecialchars($vehicle['driver_name']); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="list-group-item text-center py-4">
                                    <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                                    <p class="text-muted mb-0">No vehicles active</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicle Status Table -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-table me-2"></i>Vehicle Status Overview
                        </h5>
                        <a href="vehicles.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Vehicle
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Vehicle</th>
                                        <th>Driver</th>
                                        <th>Status</th>
                                        <th>Speed</th>
                                        <th>Last Update</th>
                                        <th>Location</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($positions) > 0): ?>
                                        <?php foreach ($positions as $vehicle): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <?php if ($vehicle['vehicle_type'] == 'drilling_rig'): ?>
                                                                <i class="bi bi-truck fs-4 text-primary"></i>
                                                            <?php elseif ($vehicle['vehicle_type'] == 'solar_installation'): ?>
                                                                <i class="bi bi-sun fs-4 text-warning"></i>
                                                            <?php else: ?>
                                                                <i class="bi bi-truck fs-4 text-secondary"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="flex-grow-1 ms-3">
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h6>
                                                            <small class="text-muted"><?php echo htmlspecialchars($vehicle['registration_number']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($vehicle['driver_name']): ?>
                                                        <?php echo htmlspecialchars($vehicle['driver_name']); ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($vehicle['driver_phone']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">No driver</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($vehicle['status'] == 'active'): ?>
                                                        <?php if ($vehicle['speed'] > 5): ?>
                                                            <span class="badge bg-success">
                                                                <i class="bi bi-play-circle"></i> Moving
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">
                                                                <i class="bi bi-pause-circle"></i> Stopped
                                                            </span>
                                                        <?php endif; ?>
                                                    <?php elseif ($vehicle['status'] == 'maintenance'): ?>
                                                        <span class="badge bg-danger">
                                                            <i class="bi bi-tools"></i> Maintenance
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">
                                                            <i class="bi bi-power"></i> Inactive
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="me-2"><?php echo round($vehicle['speed'], 1); ?> km/h</span>
                                                        <?php if ($vehicle['speed'] > 80): ?>
                                                            <i class="bi bi-exclamation-triangle text-danger" data-bs-toggle="tooltip" title="Over speed limit"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php echo date('H:i', strtotime($vehicle['gps_time'])); ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo date('M d', strtotime($vehicle['gps_time'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($vehicle['latitude'] && $vehicle['longitude']): ?>
                                                        <a href="#" onclick="focusOnVehicle(<?php echo $vehicle['id']; ?>)">
                                                            <?php echo round($vehicle['latitude'], 4); ?>, <?php echo round($vehicle['longitude'], 4); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No GPS</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="live-map.php?focus=<?php echo $vehicle['id']; ?>" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="Track">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="history.php?vehicle_id=<?php echo $vehicle['id']; ?>" class="btn btn-outline-info" data-bs-toggle="tooltip" title="History">
                                                            <i class="bi bi-clock-history"></i>
                                                        </a>
                                                        <a href="vehicles.php?edit=<?php echo $vehicle['id']; ?>" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                                                <p class="text-muted">No vehicles found. Add your first vehicle.</p>
                                                <a href="vehicles.php" class="btn btn-primary">
                                                    <i class="bi bi-plus-circle"></i> Add Vehicle
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<script>
    // Map configuration
    const mapProvider = '<?php echo $mapProviderType; ?>';
    const positions = <?php echo json_encode($positions); ?>;
    
    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Load map library and initialize
        loadMapLibrary().then(() => {
            if (positions.length > 0) {
                initMap(positions);
            } else {
                initMap([]);
            }
        });
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    
    function loadMapLibrary() {
        return new Promise((resolve, reject) => {
            if (mapProvider === 'google') {
                // Google Maps logic here
                resolve();
            } else if (mapProvider === 'openstreetmap') {
                // Load Leaflet for OpenStreetMap
                if (typeof L !== 'undefined') {
                    resolve();
                    return;
                }
                
                const leafletCSS = document.createElement('link');
                leafletCSS.rel = 'stylesheet';
                leafletCSS.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                leafletCSS.crossOrigin = '';
                document.head.appendChild(leafletCSS);
                
                const leafletScript = document.createElement('script');
                leafletScript.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                leafletScript.crossOrigin = '';
                leafletScript.onload = resolve;
                leafletScript.onerror = reject;
                document.head.appendChild(leafletScript);
            } else {
                resolve();
            }
        });
    }
    
    function initMap(positions) {
        if (mapProvider === 'openstreetmap') {
            initOpenStreetMap(positions);
        } else {
            // Google Maps initialization (simplified)
            console.log('Google Maps initialization would go here');
        }
    }
    
    function initOpenStreetMap(positions) {
        const mapElement = document.getElementById('map');
        if (!mapElement || typeof L === 'undefined') return;
        
        // Use Nigeria as default center
        window.map = L.map('map').setView([9.0765, 7.3986], 8);
        
        // Add OpenStreetMap tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19
        }).addTo(window.map);
        
        window.markers = {};
        
        // Add markers for each vehicle
        positions.forEach(vehicle => {
            if (vehicle.latitude && vehicle.longitude) {
                const lat = parseFloat(vehicle.latitude);
                const lng = parseFloat(vehicle.longitude);
                const position = [lat, lng];
                
                // Choose marker color based on status
                let markerColor = 'blue';
                if (vehicle.status !== 'active') {
                    markerColor = 'gray';
                } else if (vehicle.speed > 5) {
                    markerColor = 'green';
                } else {
                    markerColor = 'orange';
                }
                
                // Create custom icon
                const icon = L.divIcon({
                    html: `<div style="background-color: ${markerColor}; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>`,
                    className: 'custom-marker',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                });
                
                // Create marker
                const marker = L.marker(position, { icon: icon })
                    .addTo(window.map)
                    .bindTooltip(`${vehicle.vehicle_name}<br>${parseFloat(vehicle.speed).toFixed(1)} km/h`);
                
                window.markers[vehicle.id] = marker;
            }
        });
        
        // Fit map to markers if there are positions
        if (positions.length > 0) {
            fitMapToMarkers();
        }
    }
    
    function fitMapToMarkers() {
        if (!window.map || !window.markers) return;
        
        const markers = Object.values(window.markers);
        if (markers.length === 0) return;
        
        const group = new L.featureGroup(markers);
        window.map.fitBounds(group.getBounds().pad(0.1));
    }
    
    function focusOnVehicle(vehicleId) {
        if (window.map && window.markers && window.markers[vehicleId]) {
            const marker = window.markers[vehicleId];
            window.map.setView(marker.getLatLng(), 15);
        }
    }
    
    function refreshDashboard() {
        showLoading();
        fetch('<?php echo BASE_URL; ?>api/positions.php?action=latest')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Success', 'Dashboard refreshed', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                }
            })
            .finally(() => {
                hideLoading();
            });
    }
    
    function showToast(title, message, type) {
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
            document.body.removeChild(toast);
        }, 5000);
    }
    
    function showLoading() {
        // Add loading indicator
        const loader = document.createElement('div');
        loader.className = 'loading-overlay';
        loader.innerHTML = `
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        `;
        document.body.appendChild(loader);
    }
    
    function hideLoading() {
        const loader = document.querySelector('.loading-overlay');
        if (loader) {
            document.body.removeChild(loader);
        }
    }
</script>

<style>
    .status-indicator {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }
    
    .status-moving {
        background-color: #10b981;
    }
    
    .status-stopped {
        background-color: #f59e0b;
    }
    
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
</style>