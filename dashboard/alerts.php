<?php
$page_title = "Alerts & Notifications";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

$db = new Database();
$conn = $db->connect();
$tracker = new Tracker($conn);

// Alert types configuration
$alert_types = [
    'geofence_entry' => 'Geofence Entry',
    'geofence_exit' => 'Geofence Exit',
    'speed_limit' => 'Speed Limit Exceeded',
    'ignition_on' => 'Ignition On',
    'ignition_off' => 'Ignition Off',
    'battery_low' => 'Low Battery',
    'power_cut' => 'Power Cut',
    'overspeed' => 'Overspeed',
    'towing' => 'Towing Alert',
    'idle_time' => 'Excessive Idle Time'
];

// Handle alert actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'mark_read') {
        $alert_id = intval($_POST['alert_id'] ?? 0);
        if ($alert_id > 0) {
            $sql = "UPDATE alerts SET is_read = TRUE, read_at = NOW() WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $alert_id]);
        }
    } elseif ($action === 'mark_all_read') {
        $sql = "UPDATE alerts SET is_read = TRUE, read_at = NOW() WHERE is_read = FALSE";
        $conn->exec($sql);
    } elseif ($action === 'clear_all') {
        $sql = "DELETE FROM alerts WHERE is_read = TRUE AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $conn->exec($sql);
    }
}

// Get alerts with filters
$filter_type = $_GET['type'] ?? 'all';
$filter_status = $_GET['status'] ?? 'unread';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];

if ($filter_type !== 'all') {
    $where_conditions[] = "alert_type = :type";
    $params[':type'] = $filter_type;
}

if ($filter_status === 'unread') {
    $where_conditions[] = "is_read = FALSE";
} elseif ($filter_status === 'read') {
    $where_conditions[] = "is_read = TRUE";
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get alerts
$sql = "SELECT a.*, v.vehicle_name, v.registration_number 
        FROM alerts a 
        LEFT JOIN vehicles v ON a.vehicle_id = v.id 
        $where_clause 
        ORDER BY created_at DESC 
        LIMIT :limit OFFSET :offset";

$stmt = $conn->prepare($sql);
$params[':limit'] = $limit;
$params[':offset'] = $offset;

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}

$stmt->execute();
$alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get counts
$count_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_read = FALSE THEN 1 ELSE 0 END) as unread,
    SUM(CASE WHEN alert_type = 'speed_limit' AND is_read = FALSE THEN 1 ELSE 0 END) as speed_alerts,
    SUM(CASE WHEN alert_type = 'geofence_entry' AND is_read = FALSE THEN 1 ELSE 0 END) as geofence_alerts
    FROM alerts";

$counts = $conn->query($count_sql)->fetch(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Alerts & Notifications</h1>
                <p class="text-muted mb-0">Monitor vehicle alerts and system notifications</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" onclick="markAllAsRead()">
                    <i class="bi bi-check-all"></i> Mark All Read
                </button>
                <button class="btn btn-outline-danger" onclick="clearOldAlerts()">
                    <i class="bi bi-trash"></i> Clear Old
                </button>
            </div>
        </div>

        <!-- Alert Statistics -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-start border-primary border-4 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted small">Total Alerts</h6>
                                <h3 class="mb-0"><?php echo $counts['total'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-shape icon-lg bg-primary text-white rounded-circle">
                                <i class="bi bi-bell"></i>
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
                                <h6 class="text-muted small">Unread Alerts</h6>
                                <h3 class="mb-0"><?php echo $counts['unread'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-shape icon-lg bg-danger text-white rounded-circle">
                                <i class="bi bi-exclamation-triangle"></i>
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
                                <h6 class="text-muted small">Speed Alerts</h6>
                                <h3 class="mb-0"><?php echo $counts['speed_alerts'] ?? 0; ?></h3>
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
                                <h6 class="text-muted small">Geofence Alerts</h6>
                                <h3 class="mb-0"><?php echo $counts['geofence_alerts'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-shape icon-lg bg-info text-white rounded-circle">
                                <i class="bi bi-fence"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card shadow mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Filter Alerts</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-4">
                        <label for="type" class="form-label">Alert Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <?php foreach ($alert_types as $value => $label): ?>
                                <option value="<?php echo $value; ?>" <?php echo $filter_type === $value ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="unread" <?php echo $filter_status === 'unread' ? 'selected' : ''; ?>>Unread Only</option>
                            <option value="read" <?php echo $filter_status === 'read' ? 'selected' : ''; ?>>Read Only</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Alerts List -->
        <div class="card shadow">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Recent Alerts</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (count($alerts) > 0): ?>
                        <?php foreach ($alerts as $alert): ?>
                            <div class="list-group-item list-group-item-action <?php echo !$alert['is_read'] ? 'bg-light' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <h6 class="mb-0 me-2">
                                                <?php 
                                                $icon = match($alert['alert_type']) {
                                                    'speed_limit', 'overspeed' => 'bi-speedometer2 text-warning',
                                                    'geofence_entry', 'geofence_exit' => 'bi-fence text-info',
                                                    'ignition_on', 'ignition_off' => 'bi-power text-success',
                                                    'battery_low', 'power_cut' => 'bi-battery text-danger',
                                                    'towing' => 'bi-truck text-danger',
                                                    'idle_time' => 'bi-clock text-secondary',
                                                    default => 'bi-bell text-primary'
                                                };
                                                ?>
                                                <i class="bi <?php echo $icon; ?> me-2"></i>
                                                <?php echo $alert_types[$alert['alert_type']] ?? $alert['alert_type']; ?>
                                            </h6>
                                            <?php if (!$alert['is_read']): ?>
                                                <span class="badge bg-danger rounded-pill">New</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <p class="mb-2">
                                            <?php if ($alert['vehicle_name']): ?>
                                                <strong><?php echo htmlspecialchars($alert['vehicle_name']); ?></strong> 
                                                (<?php echo htmlspecialchars($alert['registration_number']); ?>)
                                                <br>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($alert['message']); ?>
                                        </p>
                                        
                                        <div class="d-flex align-items-center text-muted small">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo date('M d, Y H:i:s', strtotime($alert['created_at'])); ?>
                                            
                                            <?php if ($alert['latitude'] && $alert['longitude']): ?>
                                                <span class="mx-2">•</span>
                                                <i class="bi bi-geo-alt me-1"></i>
                                                <?php echo round($alert['latitude'], 4); ?>, <?php echo round($alert['longitude'], 4); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="flex-shrink-0 ms-3">
                                        <div class="btn-group btn-group-sm">
                                            <?php if (!$alert['is_read']): ?>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="action" value="mark_read">
                                                    <input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-success" title="Mark as read">
                                                        <i class="bi bi-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="live-map.php?lat=<?php echo $alert['latitude']; ?>&lng=<?php echo $alert['longitude']; ?>" 
                                               class="btn btn-outline-primary" title="View on Map">
                                                <i class="bi bi-map"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="list-group-item text-center py-5">
                            <i class="bi bi-bell-slash fs-1 text-muted mb-3"></i>
                            <h5 class="text-muted">No Alerts Found</h5>
                            <p class="text-muted">All caught up! No alerts to display.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if (count($alerts) >= $limit): ?>
                    <div class="card-footer bg-white">
                        <nav aria-label="Alerts pagination">
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page-1; ?>&type=<?php echo $filter_type; ?>&status=<?php echo $filter_status; ?>">
                                            Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <li class="page-item active">
                                    <span class="page-link">Page <?php echo $page; ?></span>
                                </li>
                                
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page+1; ?>&type=<?php echo $filter_type; ?>&status=<?php echo $filter_status; ?>">
                                        Next
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<script>
    function markAllAsRead() {
        Swal.fire({
            title: 'Mark all as read?',
            text: 'This will mark all unread alerts as read.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, mark all',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'mark_all_read';
                form.appendChild(actionInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    function clearOldAlerts() {
        Swal.fire({
            title: 'Clear old alerts?',
            html: 'This will permanently delete read alerts older than 30 days.<br><br><small class="text-danger">This action cannot be undone.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, clear them',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'clear_all';
                form.appendChild(actionInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    // Auto-refresh alerts every 30 seconds
    setInterval(() => {
        const unreadBadge = document.querySelector('.badge.bg-danger.rounded-pill');
        if (unreadBadge && parseInt(unreadBadge.textContent) > 0) {
            window.location.reload();
        }
    }, 30000);
</script>