<?php
// Determine the base URL dynamically
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$script_name = dirname($_SERVER['SCRIPT_NAME']);

// Calculate BASE_URL correctly
$base_url = rtrim($protocol . '://' . $host . $script_name, '/') . '/';

// Application configuration
define('APP_NAME', 'Borehole Drilling & Solar - Vehicle Tracking');
define('BASE_URL', $base_url);


// Map Configuration - Kenya (Nairobi)
define('MAPS_PROVIDER', 'osm'); // 'osm' or 'google'
define('DEFAULT_LAT', -1.286389);  // Nairobi latitude
define('DEFAULT_LNG', 36.817223);  // Nairobi longitude
define('DEFAULT_ZOOM', 10);        // Good zoom level for Nairobi area


// Keep Google Maps key for future use
define('GOOGLE_MAPS_API_KEY', ''); // Leave empty for now
// Bootstrap Version
define('BOOTSTRAP_VERSION', '5.3.2');

// Font Awesome Version
define('FONTAWESOME_VERSION', '6.4.2');

// Time zone
date_default_timezone_set('Africa/Nairobi');

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>