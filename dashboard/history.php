<?php
$page_title = "History & Reports";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

$db = new Database();
$conn = $db->connect();
$tracker = new Tracker($conn);

// Get all vehicles for dropdown
$sql = "SELECT id, vehicle_name, registration_number FROM vehicles ORDER BY vehicle_name";
$stmt = $conn->query($sql);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected vehicle and date range
$selected_vehicle = isset($_GET['vehicle_id']) ? intval($_GET['vehicle_id']) : ($vehicles[0]['id'] ?? 0);
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$export_format = isset($_GET['export']) ? $_GET['export'] : '';

// Get vehicle history if vehicle selected
$history = array();
$vehicle_stats = array();
$selected_vehicle_info = array();

if ($selected_vehicle > 0) {
    // Get vehicle info
    $sql = "SELECT * FROM vehicles WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $selected_vehicle]);
    $selected_vehicle_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_vehicle_info) {
        // Get history
        $history = $tracker->getVehicleHistory($selected_vehicle, $start_date . ' 00:00:00', $end_date . ' 23:59:59');
        
        // Get vehicle stats
        $vehicle_stats = $tracker->getVehicleStats($selected_vehicle, $start_date);
        
        // Export functionality
        if ($export_format === 'csv' && count($history) > 0) {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="vehicle_history_' . $selected_vehicle_info['registration_number'] . '_' . $start_date . '_to_' . $end_date . '.csv"');
            
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Time', 'Latitude', 'Longitude', 'Speed (km/h)', 'Direction', 'Ignition', 'Received At']);
            
            foreach ($history as $record) {
                fputcsv($output, [
                    $record['gps_time'],
                    $record['latitude'],
                    $record['longitude'],
                    $record['speed'],
                    $record['direction'],
                    $record['ignition_status'] ? 'On' : 'Off',
                    $record['received_at']
                ]);
            }
            
            fclose($output);
            exit();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Vehicle History & Reports</h1>
                <p class="text-muted mb-0">View historical data and generate reports</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" onclick="printReport()">
                    <i class="bi bi-printer"></i> Print Report
                </button>
                <?php if ($selected_vehicle > 0 && count($history) > 0): ?>
                    <a href="?vehicle_id=<?php echo $selected_vehicle; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&export=csv" 
                       class="btn btn-primary">
                        <i class="bi bi-download"></i> Export CSV
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="card shadow mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Filter History</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-4">
                        <label for="vehicle_id" class="form-label">Select Vehicle</label>
                        <select class="form-select" id="vehicle_id" name="vehicle_id" required>
                            <option value="">-- Choose Vehicle --</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['id']; ?>" 
                                    <?php echo $selected_vehicle == $vehicle['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicle['vehicle_name']); ?> 
                                    (<?php echo htmlspecialchars($vehicle['registration_number']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $start_date; ?>" required>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $end_date; ?>" required>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($selected_vehicle > 0 && $selected_vehicle_info): ?>
            <!-- Vehicle Info Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-truck"></i> <?php echo htmlspecialchars($selected_vehicle_info['vehicle_name']); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <?php 
                                    $icon = match($selected_vehicle_info['vehicle_type']) {
                                        'drilling_rig' => 'bi-truck',
                                        'solar_installation' => 'bi-sun',
                                        'water_tanker' => 'bi-droplet',
                                        default => 'bi-truck'
                                    };
                                    ?>
                                    <i class="bi <?php echo $icon; ?> fs-1 text-primary"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($selected_vehicle_info['registration_number']); ?></h6>
                                    <small class="text-muted">Registration</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label text-muted small">IMEI Number</label>
                                <p class="mb-0"><?php echo htmlspecialchars($selected_vehicle_info['imei_number']); ?></p>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label text-muted small">Driver</label>
                                <p class="mb-0">
                                    <?php if ($selected_vehicle_info['driver_name']): ?>
                                        <?php echo htmlspecialchars($selected_vehicle_info['driver_name']); ?>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($selected_vehicle_info['driver_phone']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label text-muted small">Status</label>
                                <p class="mb-0">
                                    <?php if ($selected_vehicle_info['status'] == 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif ($selected_vehicle_info['status'] == 'maintenance'): ?>
                                        <span class="badge bg-warning">Maintenance</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($vehicle_stats && $vehicle_stats['total_points'] > 0): ?>
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-primary border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Data Points</h6>
                                        <h3 class="mb-0"><?php echo $vehicle_stats['total_points']; ?></h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-primary text-white rounded-circle">
                                        <i class="bi bi-database"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-success border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Avg Speed</h6>
                                        <h3 class="mb-0"><?php echo round($vehicle_stats['avg_speed'], 1); ?> km/h</h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-success text-white rounded-circle">
                                        <i class="bi bi-speedometer2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-warning border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Max Speed</h6>
                                        <h3 class="mb-0"><?php echo round($vehicle_stats['max_speed'], 1); ?> km/h</h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-warning text-white rounded-circle">
                                        <i class="bi bi-graph-up-arrow"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-info border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Min Speed</h6>
                                        <h3 class="mb-0"><?php echo round($vehicle_stats['min_speed'], 1); ?> km/h</h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-info text-white rounded-circle">
                                        <i class="bi bi-graph-down-arrow"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-danger border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">First Seen</h6>
                                        <h6 class="mb-0"><?php echo date('H:i', strtotime($vehicle_stats['first_seen'])); ?></h6>
                                        <small class="text-muted"><?php echo date('M d', strtotime($vehicle_stats['first_seen'])); ?></small>
                                    </div>
                                    <div class="icon-shape icon-lg bg-danger text-white rounded-circle">
                                        <i class="bi bi-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-6 mb-3">
                        <div class="card border-start border-secondary border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Last Seen</h6>
                                        <h6 class="mb-0"><?php echo date('H:i', strtotime($vehicle_stats['last_seen'])); ?></h6>
                                        <small class="text-muted"><?php echo date('M d', strtotime($vehicle_stats['last_seen'])); ?></small>
                                    </div>
                                    <div class="icon-shape icon-lg bg-secondary text-white rounded-circle">
                                        <i class="bi bi-clock-history"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Speed Over Time</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="speedChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Speed Distribution</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="speedDistributionChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- History Table -->
                <div class="card shadow">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            Position History (<?php echo count($history); ?> records)
                        </h5>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="exportToJSON()">
                                <i class="bi bi-code-slash"></i> JSON
                            </button>
                            <button class="btn btn-outline-primary" onclick="exportToPDF()">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm" id="historyTable">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Latitude</th>
                                        <th>Longitude</th>
                                        <th>Speed</th>
                                        <th>Direction</th>
                                        <th>Ignition</th>
                                        <th>Received</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history as $record): ?>
                                        <tr>
                                            <td>
                                                <?php echo date('H:i:s', strtotime($record['gps_time'])); ?>
                                                <br>
                                                <small class="text-muted"><?php echo date('M d', strtotime($record['gps_time'])); ?></small>
                                            </td>
                                            <td><?php echo $record['latitude']; ?></td>
                                            <td><?php echo $record['longitude']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $record['speed'] > 80 ? 'danger' : ($record['speed'] > 40 ? 'warning' : 'success'); ?>">
                                                    <?php echo round($record['speed'], 1); ?> km/h
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="bi bi-compass me-1"></i>
                                                    <?php echo round($record['direction'], 0); ?>°
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($record['ignition_status']): ?>
                                                    <span class="badge bg-success">On</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Off</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo date('H:i:s', strtotime($record['received_at'])); ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewOnMap(<?php echo $record['latitude']; ?>, <?php echo $record['longitude']; ?>)"
                                                        data-bs-toggle="tooltip" 
                                                        title="View on Map">
                                                    <i class="bi bi-map"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <script>
                    // Prepare data for charts
                    const historyData = <?php echo json_encode($history); ?>;
                    const chartLabels = historyData.map(record => 
                        new Date(record.gps_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})
                    ).reverse();
                    
                    const chartSpeeds = historyData.map(record => parseFloat(record.speed)).reverse();
                    
                    // Create speed chart
                    const speedCtx = document.getElementById('speedChart').getContext('2d');
                    const speedChart = new Chart(speedCtx, {
                        type: 'line',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                label: 'Speed (km/h)',
                                data: chartSpeeds,
                                borderColor: '#1a73e8',
                                backgroundColor: 'rgba(26, 115, 232, 0.1)',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 2,
                                pointHoverRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Speed (km/h)'
                                    },
                                    grid: {
                                        drawBorder: false
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        maxTicksLimit: 10
                                    }
                                }
                            }
                        }
                    });
                    
                    // Create speed distribution chart
                    const distributionCtx = document.getElementById('speedDistributionChart').getContext('2d');
                    
                    // Categorize speeds
                    const speedRanges = [0, 20, 40, 60, 80, 100];
                    const speedCounts = new Array(speedRanges.length - 1).fill(0);
                    
                    chartSpeeds.forEach(speed => {
                        for (let i = 0; i < speedRanges.length - 1; i++) {
                            if (speed >= speedRanges[i] && speed < speedRanges[i + 1]) {
                                speedCounts[i]++;
                                break;
                            }
                        }
                    });
                    
                    const distributionChart = new Chart(distributionCtx, {
                        type: 'bar',
                        data: {
                            labels: ['0-20', '20-40', '40-60', '60-80', '80+'],
                            datasets: [{
                                label: 'Vehicles',
                                data: speedCounts,
                                backgroundColor: [
                                    '#198754',
                                    '#0dcaf0',
                                    '#ffc107',
                                    '#fd7e14',
                                    '#dc3545'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Count'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Speed Range (km/h)'
                                    }
                                }
                            }
                        }
                    });
                    
                    function viewOnMap(lat, lng) {
                        window.open('live-map.php?lat=' + lat + '&lng=' + lng, '_blank');
                    }
                    
                    function exportToJSON() {
                        const dataStr = JSON.stringify(historyData, null, 2);
                        const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
                        
                        const exportFileDefaultName = 'vehicle_history_<?php echo $selected_vehicle_info['registration_number']; ?>.json';
                        
                        const linkElement = document.createElement('a');
                        linkElement.setAttribute('href', dataUri);
                        linkElement.setAttribute('download', exportFileDefaultName);
                        linkElement.click();
                    }
                    
                    function exportToPDF() {
                        showToast('Coming Soon', 'PDF export feature will be available soon', 'info');
                    }
                    
                    function printReport() {
                        window.print();
                    }
                    
                    // Initialize DataTable
                    document.addEventListener('DOMContentLoaded', function() {
                        if ($.fn.DataTable) {
                            $('#historyTable').DataTable({
                                pageLength: 25,
                                order: [[0, 'desc']],
                                responsive: true,
                                language: {
                                    search: "Search history:",
                                    lengthMenu: "Show _MENU_ entries",
                                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                                    paginate: {
                                        first: "First",
                                        last: "Last",
                                        next: "Next",
                                        previous: "Previous"
                                    }
                                }
                            });
                        }
                    });
                </script>
            <?php else: ?>
                <!-- No Data Message -->
                <div class="card shadow">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-clock-history fs-1 text-muted mb-3"></i>
                        <h5 class="text-muted">No Data Found</h5>
                        <p class="text-muted mb-4">No position data available for the selected date range.</p>
                        <a href="live-map.php" class="btn btn-primary">
                            <i class="bi bi-map"></i> Go to Live Map
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($selected_vehicle > 0): ?>
            <!-- Vehicle Not Found -->
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <i class="bi bi-exclamation-triangle fs-1 text-warning mb-3"></i>
                    <h5 class="text-warning">Vehicle Not Found</h5>
                    <p class="text-muted">The selected vehicle does not exist or has been deleted.</p>
                    <a href="vehicles.php" class="btn btn-primary">
                        <i class="bi bi-truck"></i> Go to Vehicles
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- No Vehicle Selected -->
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                    <h5 class="text-muted">No Vehicle Selected</h5>
                    <p class="text-muted">Please select a vehicle from the dropdown to view its history.</p>
                    <a href="vehicles.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Vehicles First
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

<?php include '../includes/footer.php'; ?>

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
    
    @media print {
        .sidebar, .btn, .no-print, .card-header .btn-group {
            display: none !important;
        }
        
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        
        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
        }
    }
</style>
