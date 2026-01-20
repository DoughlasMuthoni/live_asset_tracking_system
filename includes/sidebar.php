<!-- Sidebar -->
<nav class="sidebar">
    <div class="sidebar-brand">
        <h3><i class="bi bi-geo-alt-fill me-2"></i> Vehicle Tracking</h3>
        <p class="mb-0">Borehole & Solar Company</p>
    </div>
    
    <div class="sidebar-menu">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'live-map.php' ? 'active' : ''; ?>" href="live-map.php">
                    <i class="bi bi-map"></i>
                    <span>Live Map</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'vehicles.php' ? 'active' : ''; ?>" href="vehicles.php">
                    <i class="bi bi-truck"></i>
                    <span>Vehicles</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'history.php' ? 'active' : ''; ?>" href="history.php">
                    <i class="bi bi-clock-history"></i>
                    <span>History</span>
                </a>
            </li>
            <!-- In sidebar.php, update the nav items to point to actual files -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <i class="bi bi-bar-chart"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'geofences.php' ? 'active' : ''; ?>" href="geofences.php">
                    <i class="bi bi-fence"></i>
                    <span>Geofences</span>
                </a>
            </li>
            
        </ul>
        
        <h6 class="mt-4">System</h6>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="#">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#">
                    <i class="bi bi-people"></i>
                    <span>Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'alerts.php' ? 'active' : ''; ?>" href="alerts.php">
                    <i class="bi bi-bell"></i>
                    <span>Alerts</span>
                    <?php
                    // Get unread alert count
                    $unread_count = 0;
                    if (isset($conn)) {
                        $sql = "SELECT COUNT(*) as count FROM alerts WHERE is_read = FALSE";
                        $result = $conn->query($sql);
                        if ($result) {
                            $row = $result->fetch(PDO::FETCH_ASSOC);
                            $unread_count = $row['count'] ?? 0;
                        }
                    }
                    ?>
                    <?php if ($unread_count > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="#">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        
        <div class="user-profile">
            <div class="card">
                <div class="card-body p-2">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-person-fill text-white"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-0">Admin User</h6>
                            <small>IT Department</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content -->
<main class="main-content">
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg top-navbar">
        <div class="container-fluid">
            <button class="btn" type="button" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            
            <div class="d-flex align-items-center ms-auto">
                <div class="me-3">
                    <span class="badge bg-success"><i class="bi bi-circle-fill me-1"></i> Live</span>
                </div>
                <div class="dropdown">
                    <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell"></i>
                        <span class="badge bg-danger rounded-pill">5</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Notifications</h6></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-truck text-success me-2"></i> Vehicle #101 arrived</a></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-exclamation-triangle text-warning me-2"></i> Low battery</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" href="#">View all</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>