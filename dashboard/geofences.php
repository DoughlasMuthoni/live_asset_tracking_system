<?php
$page_title = "Geofences Management";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';

$db = new Database();
$conn = $db->connect();

// Initialize variables
$action = '';
$geofences = [];
$geofence_types = [
    'worksite' => 'Worksite',
    'office' => 'Office',
    'warehouse' => 'Warehouse',
    'restricted' => 'Restricted Area',
    'other' => 'Other'
];

// Handle geofence operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_geofence') {
    try {
        $coordinates_json = $_POST['coordinates'] ?? '[]';
        
        // Parse to calculate bounds
        $coords = json_decode($coordinates_json, true);
        
        if (empty($coords)) {
            throw new Exception('No coordinates provided');
        }
        
        // Handle different coordinate formats
        $valid_coords = [];
        foreach ($coords as $coord) {
            if (isset($coord['lat']) && isset($coord['lng'])) {
                $valid_coords[] = [
                    'lat' => floatval($coord['lat']),
                    'lng' => floatval($coord['lng'])
                ];
            } elseif (isset($coord[0]) && isset($coord[1])) {
                $valid_coords[] = [
                    'lat' => floatval($coord[0]),
                    'lng' => floatval($coord[1])
                ];
            }
        }
        
        if (count($valid_coords) < 3) {
            throw new Exception('At least 3 points are required to create a polygon');
        }
        
        // Ensure polygon is closed (first and last points should be the same)
        $first = $valid_coords[0];
        $last = $valid_coords[count($valid_coords) - 1];
        if ($first['lat'] !== $last['lat'] || $first['lng'] !== $last['lng']) {
            $valid_coords[] = $first;
        }
        
        // Calculate bounds
        $lats = array_column($valid_coords, 'lat');
        $lngs = array_column($valid_coords, 'lng');
        
        $min_lat = min($lats);
        $max_lat = max($lats);
        $min_lng = min($lngs);
        $max_lng = max($lngs);
        $center_lat = ($min_lat + $max_lat) / 2;
        $center_lng = ($min_lng + $max_lng) / 2;
        
        // Generate WKT (Well-Known Text) for polygon
        $wkt_points = array_map(function($coord) {
            return "{$coord['lng']} {$coord['lat']}";
        }, $valid_coords);
        
        $polygon_wkt = 'POLYGON((' . implode(', ', $wkt_points) . '))';
        
        // Generate MySQL geometry from WKT
        // Use ST_GeomFromText for MySQL 5.7.6+ or MySQL 8.0+
        // For older MySQL, use GeomFromText
        $sql = "INSERT INTO geofences (
                    name, slug, type, coordinates, polygon_wkt, polygon_geom,
                    center_lat, center_lng, min_lat, max_lat, min_lng, max_lng,
                    description, color, is_active, created_at, updated_at
                ) VALUES (
                    :name, :slug, :type, :coordinates, :polygon_wkt, 
                    ST_GeomFromText(:polygon_wkt),
                    :center_lat, :center_lng, :min_lat, :max_lat, :min_lng, :max_lng,
                    :description, :color, 1, NOW(), NOW()
                )";
        
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([
            ':name' => $_POST['name'],
            ':slug' => strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $_POST['name'])),
            ':type' => $_POST['type'],
            ':coordinates' => json_encode($valid_coords),
            ':polygon_wkt' => $polygon_wkt,
            ':center_lat' => $center_lat,
            ':center_lng' => $center_lng,
            ':min_lat' => $min_lat,
            ':max_lat' => $max_lat,
            ':min_lng' => $min_lng,
            ':max_lng' => $max_lng,
            ':description' => $_POST['description'] ?? '',
            ':color' => $_POST['color'] ?? '#3B82F6'
        ]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Geofence added successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } else {
            throw new Exception('Failed to insert geofence');
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error adding geofence: ' . $e->getMessage();
        error_log("Geofence Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    }
}elseif ($action === 'delete_geofence') {
        try {
            $geofence_id = intval($_POST['geofence_id'] ?? 0);
            if ($geofence_id > 0) {
                $sql = "DELETE FROM geofences WHERE id = :id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([':id' => $geofence_id]);
                $_SESSION['success_message'] = 'Geofence deleted successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Error deleting geofence: ' . $e->getMessage();
        }
    }
}

// Get all geofences
try {
    $sql = "SELECT id, name, slug, type, coordinates, color, description, created_at, updated_at, is_active FROM geofences ORDER BY type, name";
    $stmt = $conn->query($sql);
    $geofences = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $geofences = [];
    $_SESSION['error_message'] = 'Error loading geofences: ' . $e->getMessage();
}

// Geofence types
$geofence_types = [
    'worksite' => 'Worksite',
    'office' => 'Office',
    'warehouse' => 'Warehouse',
    'restricted' => 'Restricted Area',
    'other' => 'Other'
];
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Geofences Management</h1>
                <p class="text-muted mb-0">Define virtual boundaries for vehicle tracking</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGeofenceModal">
                    <i class="bi bi-plus-circle"></i> Add Geofence
                </button>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Geofences Overview -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-primary border-4 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted small">Total Geofences</h6>
                                <h3 class="mb-0"><?php echo count($geofences); ?></h3>
                            </div>
                            <div class="icon-shape icon-lg bg-primary text-white rounded-circle">
                                <i class="bi bi-fence"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-success border-4 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted small">Active</h6>
                                <h3 class="mb-0"><?php echo count($geofences); ?></h3>
                            </div>
                            <div class="icon-shape icon-lg bg-success text-white rounded-circle">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-warning border-4 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted small">Vehicles Inside</h6>
                                <h3 class="mb-0">8</h3>
                            </div>
                            <div class="icon-shape icon-lg bg-warning text-white rounded-circle">
                                <i class="bi bi-truck"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-danger border-4 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted small">Alerts Today</h6>
                                <h3 class="mb-0">3</h3>
                            </div>
                            <div class="icon-shape icon-lg bg-danger text-white rounded-circle">
                                <i class="bi bi-bell"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map with Geofences -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Geofences Map</h5>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="refreshMap()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                            <button class="btn btn-outline-primary" onclick="fitMapToGeofences()">
                                <i class="bi bi-arrows-angle-contract"></i> Fit View
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="geofenceMap" style="height: 500px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Geofences List -->
        <div class="card shadow">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="card-title mb-0">Geofences List (<?php echo count($geofences); ?>)</h5>
                    </div>
                    <div class="col-auto">
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" id="searchGeofences" placeholder="Search geofences...">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="geofencesTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Created</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($geofences) > 0): ?>
                                <?php foreach ($geofences as $geofence): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <?php 
                                                    $icon = match($geofence['type']) {
                                                        'worksite' => 'bi-building',
                                                        'office' => 'bi-briefcase',
                                                        'warehouse' => 'bi-box-seam',
                                                        'restricted' => 'bi-exclamation-octagon',
                                                        default => 'bi-geo-alt'
                                                    };
                                                    $color = match($geofence['type']) {
                                                        'worksite' => 'text-primary',
                                                        'office' => 'text-success',
                                                        'warehouse' => 'text-warning',
                                                        'restricted' => 'text-danger',
                                                        default => 'text-secondary'
                                                    };
                                                    ?>
                                                    <i class="bi <?php echo $icon; ?> fs-4 <?php echo $color; ?>"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($geofence['name']); ?></h6>
                                                    <small class="text-muted">ID: <?php echo $geofence['id']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $geofence['type'] == 'restricted' ? 'danger' : ($geofence['type'] == 'worksite' ? 'primary' : 'secondary'); ?>">
                                                <?php echo $geofence_types[$geofence['type']] ?? 'Other'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($geofence['description']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($geofence['description'], 0, 60)); ?>...</small>
                                            <?php else: ?>
                                                <span class="text-muted">No description</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($geofence['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle"></i> Active
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="viewGeofence(<?php echo $geofence['id']; ?>)"
                                                        data-bs-toggle="tooltip" 
                                                        title="View on Map">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-secondary" 
                                                        onclick="editGeofence(<?php echo $geofence['id']; ?>)" 
                                                        data-bs-toggle="tooltip" 
                                                        title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteGeofence(<?php echo $geofence['id']; ?>, '<?php echo htmlspecialchars($geofence['name']); ?>')"
                                                        data-bs-toggle="tooltip" 
                                                        title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="bi bi-fence fs-1 text-muted mb-3"></i>
                                        <h5 class="text-muted">No Geofences Found</h5>
                                        <p class="text-muted small mb-4">Create your first geofence to monitor vehicle boundaries</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGeofenceModal">
                                            <i class="bi bi-plus-circle"></i> Create First Geofence
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Geofence Modal -->
    <div class="modal fade" id="addGeofenceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Geofence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="geofenceForm" method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_geofence">
                        <input type="hidden" name="coordinates" id="geofenceCoordinates">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Geofence Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       placeholder="e.g., Main Worksite, Office Area">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="type" class="form-label">Geofence Type</label>
                                <select class="form-select" id="type" name="type" required>
                                    <?php foreach ($geofence_types as $value => $label): ?>
                                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Describe the purpose of this geofence"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Draw Geofence on Map</label>
                            <div id="drawingMap" style="height: 300px; border-radius: 8px; overflow: hidden;"></div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i> Click on the map to draw a polygon. Click the first point to close the shape.
                                </small>
                            </div>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="startDrawing()">
                                    <i class="bi bi-pencil"></i> Start Drawing
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearDrawing()">
                                    <i class="bi bi-eraser"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitGeofenceBtn" disabled>
                            <i class="bi bi-plus-circle"></i> Create Geofence
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<!-- Add Leaflet CSS and JS for OpenStreetMap -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<!-- Add Leaflet.draw for drawing polygons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>

<script>
    // Map variables
    let geofenceMap;
    let drawingMap;
    let drawnItems = new L.FeatureGroup();
    let drawControl;
    
    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize main map
        initGeofenceMap();
        
        // Initialize drawing map in modal when shown
        const modal = document.getElementById('addGeofenceModal');
        if (modal) {
            modal.addEventListener('shown.bs.modal', function() {
                setTimeout(() => {
                    initDrawingMap();
                }, 100);
            });
        }
        
        // Search functionality
        const searchInput = document.getElementById('searchGeofences');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = document.querySelectorAll('#geofencesTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        }
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    
    function initGeofenceMap() {
        // Default center (Nigeria)
        const defaultCenter = [-1.286389, 36.817223];
        
        // Create map
        geofenceMap = L.map('geofenceMap').setView(defaultCenter, 10);
        
        // Add base tile layer (OpenStreetMap)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19,
            minZoom: 3
        }).addTo(geofenceMap);
        
        // Load existing geofences
        loadGeofences();
        
        // Add scale control
        L.control.scale().addTo(geofenceMap);
    }
    
    function initDrawingMap() {
        const drawingMapElement = document.getElementById('drawingMap');
        if (!drawingMapElement) return;
        
        // Clear any existing map
        if (drawingMap) {
            drawingMap.remove();
        }
        
        // Default center for drawing
        const defaultCenter = [-1.286389, 36.817223];
        
        // Create drawing map
        drawingMap = L.map('drawingMap').setView(defaultCenter, 13);
        
        // Add tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
            minZoom: 3
        }).addTo(drawingMap);
        
        // Initialize drawn items
        drawnItems.clearLayers();
        drawingMap.addLayer(drawnItems);
        
        // Initialize draw control
        drawControl = new L.Control.Draw({
            draw: {
                polygon: {
                    shapeOptions: {
                        color: '#3B82F6',
                        weight: 2,
                        fillColor: '#3B82F6',
                        fillOpacity: 0.3
                    },
                    allowIntersection: false,
                    drawError: {
                        color: '#e74c3c',
                        message: '<strong>Error:</strong> Polygon edges cannot cross!'
                    },
                    showArea: true,
                    metric: true
                },
                polyline: false,
                rectangle: false,
                circle: false,
                marker: false,
                circlemarker: false
            },
            edit: {
                featureGroup: drawnItems
            }
        });
        
        drawingMap.addControl(drawControl);
        
        // Handle polygon creation
        drawingMap.on(L.Draw.Event.CREATED, function (event) {
            const layer = event.layer;
            drawnItems.addLayer(layer);
            
            // Extract coordinates
            const coords = layer.getLatLngs()[0];
            const coordinates = coords.map(coord => ({
                lat: coord.lat,
                lng: coord.lng
            }));
            
            // Ensure polygon is closed
            if (coordinates.length > 0 && 
                (coordinates[0].lat !== coordinates[coordinates.length - 1].lat ||
                 coordinates[0].lng !== coordinates[coordinates.length - 1].lng)) {
                coordinates.push(coordinates[0]);
            }
            
            // Store coordinates in hidden input
            document.getElementById('geofenceCoordinates').value = JSON.stringify(coordinates);
            
            // Enable submit button
            const submitBtn = document.getElementById('submitGeofenceBtn');
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        });
    }
    
    function startDrawing() {
        if (drawControl) {
            const polygonDrawer = new L.Draw.Polygon(drawingMap, drawControl.options.draw.polygon);
            polygonDrawer.enable();
        }
    }
    
    function clearDrawing() {
        drawnItems.clearLayers();
        document.getElementById('geofenceCoordinates').value = '';
        const submitBtn = document.getElementById('submitGeofenceBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
    }
    
    function loadGeofences() {
        // Load geofences from PHP array
        const geofences = <?php echo json_encode($geofences, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        
        if (!geofences || !Array.isArray(geofences)) {
            console.error('Invalid geofences data');
            return;
        }
        
        geofences.forEach(geofence => {
            try {
                if (!geofence.coordinates) {
                    console.warn('Geofence missing coordinates:', geofence.id);
                    return;
                }
                
                const coordinates = JSON.parse(geofence.coordinates);
                if (!coordinates || !Array.isArray(coordinates) || coordinates.length === 0) {
                    console.warn('Invalid coordinates for geofence:', geofence.id);
                    return;
                }
                
                // Convert coordinates to Leaflet format
                const latLngs = coordinates.map(coord => {
                    if (coord && typeof coord === 'object') {
                        if (coord.lat !== undefined && coord.lng !== undefined) {
                            return [parseFloat(coord.lat), parseFloat(coord.lng)];
                        } else if (coord[0] !== undefined && coord[1] !== undefined) {
                            return [parseFloat(coord[0]), parseFloat(coord[1])];
                        }
                    }
                    return null;
                }).filter(coord => coord !== null);
                
                if (latLngs.length < 3) {
                    console.warn('Not enough points for polygon:', geofence.id);
                    return;
                }
                
                // Get color from geofence or default
                const color = geofence.color || '#3B82F6';
                
                // Create polygon
                const polygon = L.polygon(latLngs, {
                    color: color,
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.3,
                    className: 'geofence-polygon'
                }).addTo(geofenceMap);
                
                // Add popup with geofence info
                const popupContent = `
                    <div class="geofence-popup">
                        <h6><i class="bi bi-fence"></i> ${geofence.name ? geofence.name.replace(/['"\\]/g, '') : 'Unnamed'}</h6>
                        <p><strong>Type:</strong> ${geofence.type || 'other'}</p>
                        <p><strong>Status:</strong> Active</p>
                        <p><strong>Created:</strong> ${geofence.created_at ? new Date(geofence.created_at).toLocaleDateString() : 'Unknown'}</p>
                        ${geofence.description ? `<p>${geofence.description.replace(/['"\\]/g, '')}</p>` : ''}
                        <div class="mt-2">
                            <button class="btn btn-sm btn-primary" onclick="focusGeofence(${geofence.id})">
                                <i class="bi bi-eye"></i> Focus
                            </button>
                        </div>
                    </div>
                `;
                
                polygon.bindPopup(popupContent);
                
                // Store polygon reference by ID
                polygon.geofenceId = geofence.id;
                
            } catch (e) {
                console.error('Error loading geofence:', e, geofence);
            }
        });
    }
    
    function refreshMap() {
        // Clear all layers except base layers
        geofenceMap.eachLayer(function(layer) {
            if (layer instanceof L.Polygon) {
                geofenceMap.removeLayer(layer);
            }
        });
        
        // Reload geofences
        loadGeofences();
        
        showToast('Map Refreshed', 'Geofences reloaded successfully', 'success');
    }
    
    function fitMapToGeofences() {
        const bounds = new L.LatLngBounds();
        let hasGeofences = false;
        
        geofenceMap.eachLayer(function(layer) {
            if (layer instanceof L.Polygon) {
                bounds.extend(layer.getBounds());
                hasGeofences = true;
            }
        });
        
        if (hasGeofences) {
            geofenceMap.fitBounds(bounds.pad(0.1));
        } else {
            // Default to Nigeria view
            geofenceMap.setView([-1.286389, 36.817223], 10);
        }
    }
    
    function focusGeofence(geofenceId) {
        geofenceMap.eachLayer(function(layer) {
            if (layer instanceof L.Polygon && layer.geofenceId === geofenceId) {
                geofenceMap.fitBounds(layer.getBounds());
                layer.openPopup();
                
                // Add highlight effect
                layer.setStyle({
                    weight: 4,
                    color: '#FF0000'
                });
                
                setTimeout(() => {
                    layer.setStyle({
                        weight: 2,
                        color: layer.options.color
                    });
                }, 3000);
            }
        });
    }
    
    function viewGeofence(geofenceId) {
        focusGeofence(geofenceId);
    }
    
    function editGeofence(geofenceId) {
        showToast('Edit Mode', 'Edit functionality will be available in the next update', 'info');
    }
    
    function deleteGeofence(geofenceId, geofenceName) {
        Swal.fire({
            title: 'Delete Geofence?',
            html: `Are you sure you want to delete <strong>${geofenceName}</strong>?<br><br>
                  <small class="text-danger">This action cannot be undone.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit delete form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_geofence';
                form.appendChild(actionInput);
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'geofence_id';
                idInput.value = geofenceId;
                form.appendChild(idInput);
                
                document.body.appendChild(form);
                form.submit();
            }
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
            if (toast.parentNode) {
                document.body.removeChild(toast);
            }
        }, 3000);
    }
</script>

<style>
    .icon-shape {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
    }
    
    .icon-shape.icon-lg {
        width: 4rem;
        height: 4rem;
    }
    
    .geofence-popup {
        min-width: 200px;
    }
    
    .geofence-popup h6 {
        color: #3B82F6;
        margin-bottom: 10px;
    }
    
    .geofence-popup p {
        margin-bottom: 5px;
        font-size: 14px;
    }
    
    .geofence-polygon {
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .geofence-polygon:hover {
        fill-opacity: 0.5;
        weight: 3;
    }
</style>