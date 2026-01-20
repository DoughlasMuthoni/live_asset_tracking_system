<?php
$page_title = "Reports & Analytics";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

$db = new Database();
$conn = $db->connect();
$tracker = new Tracker($conn);

// Get date range
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'overview';

// Get all vehicles
$vehicles_sql = "SELECT id, vehicle_name, registration_number FROM vehicles WHERE status = 'active' ORDER BY vehicle_name";
$vehicles = $conn->query($vehicles_sql)->fetchAll(PDO::FETCH_ASSOC);

// Get report data
$report_data = [];
if ($report_type === 'mileage' && isset($_GET['vehicle_id'])) {
    $vehicle_id = intval($_GET['vehicle_id']);
    // Calculate mileage report
    $report_data = getMileageReport($conn, $vehicle_id, $start_date, $end_date);
} elseif ($report_type === 'fuel') {
    $report_data = getFuelConsumptionReport($conn, $start_date, $end_date);
} else {
    $report_data = getOverviewReport($conn, $start_date, $end_date);
}

// Helper functions for reports
function getOverviewReport($conn, $start_date, $end_date) {
    $sql = "SELECT 
        COUNT(DISTINCT vehicle_id) as total_vehicles,
        COUNT(*) as total_trips,
        SUM(speed) as total_speed,
        AVG(speed) as avg_speed,
        MAX(speed) as max_speed,
        COUNT(DISTINCT DATE(gps_time)) as active_days
        FROM gps_positions 
        WHERE gps_time BETWEEN :start_date AND :end_date";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':start_date' => $start_date . ' 00:00:00', ':end_date' => $end_date . ' 23:59:59']);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getMileageReport($conn, $vehicle_id, $start_date, $end_date) {
    // Simplified mileage calculation (in production, you'd use proper distance calculation)
    $sql = "SELECT 
        DATE(gps_time) as date,
        COUNT(*) as data_points,
        MIN(speed) as min_speed,
        MAX(speed) as max_speed,
        AVG(speed) as avg_speed,
        SUM(speed * 0.01) as estimated_km, -- Simplified estimation
        COUNT(CASE WHEN speed > 0 THEN 1 END) as moving_points
        FROM gps_positions 
        WHERE vehicle_id = :vehicle_id 
        AND gps_time BETWEEN :start_date AND :end_date
        GROUP BY DATE(gps_time)
        ORDER BY date";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':vehicle_id' => $vehicle_id,
        ':start_date' => $start_date . ' 00:00:00',
        ':end_date' => $end_date . ' 23:59:59'
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFuelConsumptionReport($conn, $start_date, $end_date) {
    // This would connect to fuel tracking data in a real system
    return [
        'total_fuel' => 0,
        'avg_consumption' => 0,
        'estimated_cost' => 0
    ];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Reports & Analytics</h1>
                <p class="text-muted mb-0">Generate insights and performance reports</p>
            </div>
            <div>
                <button class="btn btn-primary" onclick="exportReport()">
                    <i class="bi bi-download"></i> Export Report
                </button>
            </div>
        </div>

        <!-- Report Filters -->
        <div class="card shadow mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Report Parameters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label for="report_type" class="form-label">Report Type</label>
                        <select class="form-select" id="report_type" name="report_type" onchange="updateReportForm()">
                            <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                            <option value="mileage" <?php echo $report_type === 'mileage' ? 'selected' : ''; ?>>Mileage Report</option>
                            <option value="fuel" <?php echo $report_type === 'fuel' ? 'selected' : ''; ?>>Fuel Consumption</option>
                            <option value="maintenance" <?php echo $report_type === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="driver" <?php echo $report_type === 'driver' ? 'selected' : ''; ?>>Driver Performance</option>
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
                    
                    <!-- Vehicle Selector (shown for mileage report) -->
                    <div class="col-md-3" id="vehicleSelector" style="<?php echo $report_type === 'mileage' ? '' : 'display: none;'; ?>">
                        <label for="vehicle_id" class="form-label">Select Vehicle</label>
                        <select class="form-select" id="vehicle_id" name="vehicle_id">
                            <option value="">All Vehicles</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['id']; ?>" 
                                    <?php echo (isset($_GET['vehicle_id']) && $_GET['vehicle_id'] == $vehicle['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-filter"></i> Generate Report
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Content -->
        <div class="row">
            <!-- Summary Cards -->
            <div class="col-12 mb-4">
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-primary border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Total Vehicles</h6>
                                        <h3 class="mb-0"><?php echo $report_data['total_vehicles'] ?? '0'; ?></h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-primary text-white rounded-circle">
                                        <i class="bi bi-truck"></i>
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
                                        <h6 class="text-muted small">Total Trips</h6>
                                        <h3 class="mb-0"><?php echo $report_data['total_trips'] ?? '0'; ?></h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-success text-white rounded-circle">
                                        <i class="bi bi-signpost-split"></i>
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
                                        <h6 class="text-muted small">Avg Speed</h6>
                                        <h3 class="mb-0"><?php echo isset($report_data['avg_speed']) ? round($report_data['avg_speed'], 1) : '0'; ?> km/h</h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-warning text-white rounded-circle">
                                        <i class="bi bi-speedometer2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-info border-4 shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted small">Active Days</h6>
                                        <h3 class="mb-0"><?php echo $report_data['active_days'] ?? '0'; ?></h3>
                                    </div>
                                    <div class="icon-shape icon-lg bg-info text-white rounded-circle">
                                        <i class="bi bi-calendar-check"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Performance Overview</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart" height="300"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Vehicle Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="vehicleDistributionChart" height="300"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Report Table -->
            <div class="col-12 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <?php echo $report_type === 'mileage' ? 'Mileage Report' : 'Detailed Report'; ?>
                        </h5>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="printReport()">
                                <i class="bi bi-printer"></i> Print
                            </button>
                            <button class="btn btn-outline-primary" onclick="exportToPDF()">
                                <i class="bi bi-file-pdf"></i> PDF
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <?php if ($report_type === 'mileage' && is_array($report_data) && count($report_data) > 0): ?>
                                <table class="table table-hover" id="mileageTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Data Points</th>
                                            <th>Moving Points</th>
                                            <th>Min Speed</th>
                                            <th>Max Speed</th>
                                            <th>Avg Speed</th>
                                            <th>Est. Distance (km)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($report_data as $row): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                                <td><?php echo $row['data_points']; ?></td>
                                                <td><?php echo $row['moving_points']; ?></td>
                                                <td><?php echo round($row['min_speed'], 1); ?> km/h</td>
                                                <td><?php echo round($row['max_speed'], 1); ?> km/h</td>
                                                <td><?php echo round($row['avg_speed'], 1); ?> km/h</td>
                                                <td><?php echo round($row['estimated_km'], 1); ?> km</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-primary">
                                            <td><strong>Total</strong></td>
                                            <td><?php echo array_sum(array_column($report_data, 'data_points')); ?></td>
                                            <td><?php echo array_sum(array_column($report_data, 'moving_points')); ?></td>
                                            <td>-</td>
                                            <td>-</td>
                                            <td>-</td>
                                            <td><strong><?php echo round(array_sum(array_column($report_data, 'estimated_km')), 1); ?> km</strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-bar-chart fs-1 text-muted mb-3"></i>
                                    <h5 class="text-muted">No Report Data</h5>
                                    <p class="text-muted">Select report parameters and generate a report.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Insights -->
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Insights & Recommendations</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6><i class="bi bi-lightbulb me-2"></i> Fleet Optimization</h6>
                                    <p class="mb-0">Consider optimizing routes during peak hours to reduce fuel consumption by up to 15%.</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning">
                                    <h6><i class="bi bi-exclamation-triangle me-2"></i> Maintenance Alert</h6>
                                    <p class="mb-0">2 vehicles are approaching scheduled maintenance based on mileage thresholds.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <h6>Key Performance Indicators</h6>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <i class="bi bi-check-circle-fill text-success fs-4"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0">98.5%</h6>
                                            <small class="text-muted">Uptime Rate</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <i class="bi bi-fuel-pump-fill text-warning fs-4"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0">8.5 km/L</h6>
                                            <small class="text-muted">Avg Fuel Efficiency</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <i class="bi bi-clock-history text-info fs-4"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0">6.2 hrs</h6>
                                            <small class="text-muted">Avg Daily Utilization</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Initialize charts
    document.addEventListener('DOMContentLoaded', function() {
        // Performance Chart
        const perfCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(perfCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Total Distance (km)',
                    data: [145, 189, 156, 230, 210, 89, 67],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Avg Speed (km/h)',
                    data: [45, 52, 48, 55, 49, 38, 32],
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Value'
                        }
                    }
                }
            }
        });
        
        // Vehicle Distribution Chart
        const distCtx = document.getElementById('vehicleDistributionChart').getContext('2d');
        const distributionChart = new Chart(distCtx, {
            type: 'doughnut',
            data: {
                labels: ['Drilling Rigs', 'Solar Vans', 'Support Trucks', 'Water Tankers', 'Others'],
                datasets: [{
                    data: [12, 8, 15, 5, 3],
                    backgroundColor: [
                        '#3B82F6',
                        '#10B981',
                        '#F59E0B',
                        '#EF4444',
                        '#8B5CF6'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });
        
        // Initialize DataTable if we have mileage data
        <?php if ($report_type === 'mileage' && is_array($report_data) && count($report_data) > 0): ?>
            if ($.fn.DataTable) {
                $('#mileageTable').DataTable({
                    pageLength: 10,
                    order: [[0, 'desc']],
                    responsive: true
                });
            }
        <?php endif; ?>
    });
    
    // Show/hide vehicle selector based on report type
    function updateReportForm() {
        const reportType = document.getElementById('report_type').value;
        const vehicleSelector = document.getElementById('vehicleSelector');
        
        if (reportType === 'mileage') {
            vehicleSelector.style.display = 'block';
        } else {
            vehicleSelector.style.display = 'none';
        }
    }
    
    function resetFilters() {
        document.getElementById('report_type').value = 'overview';
        document.getElementById('start_date').value = '<?php echo date('Y-m-01'); ?>';
        document.getElementById('end_date').value = '<?php echo date('Y-m-d'); ?>';
        document.getElementById('vehicle_id').value = '';
        document.getElementById('vehicleSelector').style.display = 'none';
    }
    
    function exportReport() {
        const reportType = document.getElementById('report_type').value;
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;
        const vehicleId = document.getElementById('vehicle_id').value;
        
        let url = `export-report.php?type=${reportType}&start=${startDate}&end=${endDate}`;
        if (vehicleId) {
            url += `&vehicle_id=${vehicleId}`;
        }
        
        window.open(url, '_blank');
    }
    
    function printReport() {
        window.print();
    }
    
    function exportToPDF() {
        showToast('Coming Soon', 'PDF export feature will be available in the next update', 'info');
    }
</script>