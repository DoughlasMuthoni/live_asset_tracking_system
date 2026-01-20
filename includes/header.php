<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME . (isset($page_title) ? " - $page_title" : ''); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@<?php echo BOOTSTRAP_VERSION; ?>/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/<?php echo FONTAWESOME_VERSION; ?>/css/all.min.css">
    
    <!-- Remove Google Maps API -->
    <!-- <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places,geometry&callback=initMap" async defer></script> -->

    <!-- Add Leaflet (OpenStreetMap) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Add Leaflet drawing plugin (for geofences) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>

    <!-- Add Leaflet fullscreen plugin -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.fullscreen/2.0.0/Control.FullScreen.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.fullscreen/2.0.0/Control.FullScreen.js"></script>

    <!-- Add Leaflet marker clustering -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.Default.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/leaflet.markercluster.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/custom.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/styles.css">
    
    <!-- DataTables CSS (for tables) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Select2 CSS (for better dropdowns) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <!-- SweetAlert2 for notifications -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.20/dist/sweetalert2.min.css">
    
    <style>
        /* Sidebar Container */
.sidebar {
    background-color: #111827; /* Dark black-blue */
    color: #9CA3AF; /* Light gray text */
    width: 260px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow-x: hidden;
    overflow-y: auto;
    border-right: 1px solid #374151; /* Dark border */
    box-shadow: 4px 0 15px rgba(0, 0, 0, 0.5);
}

/* Collapsed Sidebar */
.sidebar.collapsed {
    width: 70px;
}

.sidebar.collapsed .sidebar-brand h3,
.sidebar.collapsed .sidebar-brand p,
.sidebar.collapsed .nav-link span,
.sidebar.collapsed h6,
.sidebar.collapsed .user-profile {
    display: none !important;
}

.sidebar.collapsed .nav-link {
    padding: 0.875rem 0;
    justify-content: center;
}

.sidebar.collapsed .nav-link i {
    margin-right: 0;
    font-size: 1.25rem;
}

.sidebar.collapsed .sidebar-menu .nav-item {
    text-align: center;
}

/* Sidebar Brand */
.sidebar-brand {
    padding: 1.5rem 1.25rem;
    border-bottom: 1px solid #374151;
    background-color: rgba(0, 0, 0, 0.3);
    margin-bottom: 1rem;
}

.sidebar-brand h3 {
    color: #FFFFFF;
    font-weight: 600;
    margin: 0;
    font-size: 1.3rem;
    white-space: nowrap;
    display: flex;
    align-items: center;
}

.sidebar-brand p {
    color: #9CA3AF;
    font-size: 0.85rem;
    margin-top: 0.375rem;
    margin-bottom: 0;
    white-space: nowrap;
}

/* Sidebar Menu */
.sidebar-menu {
    padding: 0.5rem 0;
}

.sidebar-menu .nav {
    flex-direction: column;
    padding-left: 0;
    margin-bottom: 0;
    list-style: none;
}

.sidebar-menu .nav-item {
    margin-bottom: 0.125rem;
}

.sidebar-menu .nav-link {
    color: #D1D5DB; /* Light gray */
    padding: 0.875rem 1.5rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.875rem;
    text-decoration: none;
    white-space: nowrap;
    border-radius: 0 8px 8px 0;
    margin: 0.125rem 0.5rem;
    position: relative;
}

.sidebar-menu .nav-link:hover {
    color: #FFFFFF;
    background-color: #374151; /* Dark hover */
}

.sidebar-menu .nav-link.active {
    color: #FFFFFF;
    background: linear-gradient(90deg, #3B82F6, #1D4ED8); /* Blue gradient for active */
    font-weight: 500;
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.sidebar-menu .nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 24px;
    background-color: #60A5FA; /* Light blue indicator */
    border-radius: 0 2px 2px 0;
}

.sidebar-menu .nav-link i {
    color: #9CA3AF;
    width: 20px;
    text-align: center;
    font-size: 1.125rem;
    transition: color 0.2s;
}

.sidebar-menu .nav-link:hover i,
.sidebar-menu .nav-link.active i {
    color: #FFFFFF;
}

.sidebar-menu .badge {
    font-size: 0.7rem;
    padding: 0.2em 0.6em;
    margin-left: auto;
}

/* Sidebar Sections */
.sidebar-menu h6 {
    color: #6B7280;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 1.25rem 1.5rem 0.5rem;
    margin: 1rem 0 0.5rem;
    border-top: 1px solid #374151;
    white-space: nowrap;
}

/* User Profile Card */
.user-profile {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 1rem;
    background-color: rgba(0, 0, 0, 0.4);
    border-top: 1px solid #374151;
    backdrop-filter: blur(10px);
}

.user-profile .card {
    background-color: rgba(31, 41, 55, 0.8);
    border: 1px solid #4B5563;
    border-radius: 8px;
    overflow: hidden;
}

.user-profile .card-body {
    padding: 0.875rem;
}

.user-profile h6 {
    color: #FFFFFF;
    font-size: 0.9rem;
    margin: 0;
    border: none;
    padding: 0;
}

.user-profile small {
    color: #9CA3AF;
    font-size: 0.8rem;
}

.user-profile .flex-shrink-0 div {
    background: linear-gradient(135deg, #3B82F6, #1D4ED8);
    border-radius: 50%;
}

/* ============================================
   MAIN CONTENT AREA
   ============================================ */

.main-content {
    margin-left: 260px;
    padding: 1.5rem;
    min-height: 100vh;
    background-color: #F9FAFB; /* Light gray background */
    transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar.collapsed + .main-content {
    margin-left: 70px;
}

/* ============================================
   TOP NAVIGATION BAR
   ============================================ */

.top-navbar {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    margin-bottom: 1.5rem;
    border: 1px solid #E5E7EB;
}

#sidebarToggle {
    background: #3B82F6;
    border: none;
    color: white;
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

#sidebarToggle:hover {
    background: #2563EB;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.top-navbar .badge {
    font-size: 0.75rem;
    padding: 0.25em 0.65em;
    font-weight: 500;
}

.top-navbar .dropdown-toggle {
    background: #F3F4F6;
    border: 1px solid #E5E7EB;
    color: #374151;
    border-radius: 10px;
    padding: 0.5rem 1rem;
    transition: all 0.2s;
}

.top-navbar .dropdown-toggle:hover {
    background: #E5E7EB;
    border-color: #D1D5DB;
}

.top-navbar .dropdown-menu {
    border: 1px solid #E5E7EB;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border-radius: 12px;
    padding: 0.5rem 0;
    min-width: 280px;
}

.top-navbar .dropdown-item {
    padding: 0.625rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #374151;
    transition: all 0.2s;
}

.top-navbar .dropdown-item:hover {
    background-color: #F9FAFB;
    color: #111827;
}

/* ============================================
   RESPONSIVE DESIGN
   ============================================ */

@media (max-width: 992px) {
    .sidebar {
        width: 240px;
    }
    
    .main-content {
        margin-left: 240px;
        padding: 1.25rem;
    }
    
    .sidebar.collapsed + .main-content {
        margin-left: 70px;
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 260px;
        transform: translateX(-100%);
        box-shadow: 6px 0 25px rgba(0, 0, 0, 0.6);
    }
    
    .sidebar.expanded {
        transform: translateX(0);
    }
    
    .sidebar.collapsed {
        width: 70px;
        transform: translateX(-70px);
    }
    
    .sidebar.collapsed.expanded {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0 !important;
        padding: 1rem;
    }
    
    .top-navbar {
        padding: 0.875rem 1.25rem;
    }
}

/* ============================================
   SIDEBAR SCROLLBAR
   ============================================ */

.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #4B5563;
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #6B7280;
}

/* ============================================
   ANIMATIONS
   ============================================ */

@keyframes fadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.sidebar-menu .nav-link span {
    animation: fadeInLeft 0.3s ease;
}

/* ============================================
   CARD STYLES (Keep existing)
   ============================================ */

.card {
    border: none;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    border-radius: 12px;
    margin-bottom: 1.5rem;
    background: #FFFFFF;
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.card-header {
    background-color: #FFFFFF;
    border-bottom: 1px solid #E5E7EB;
    padding: 1.25rem;
    border-radius: 12px 12px 0 0 !important;
    font-weight: 600;
    color: #111827;
}

/* ============================================
   BUTTON STYLES
   ============================================ */

.btn-primary {
    background: linear-gradient(135deg, #3B82F6, #1D4ED8);
    border: none;
    border-radius: 8px;
    padding: 0.625rem 1.25rem;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #2563EB, #1E40AF);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* ============================================
   TABLE STYLES
   ============================================ */

.table th {
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #E5E7EB;
    padding: 1rem;
    background-color: #F9FAFB;
}

.table td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid #E5E7EB;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: #F9FAFB;
}
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div id="loading-spinner" class="position-fixed top-50 start-50 translate-middle" style="z-index: 9999; display: none;">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>