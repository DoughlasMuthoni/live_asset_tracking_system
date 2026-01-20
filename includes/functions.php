<?php
// Common functions
function dd($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    die();
}

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    // Calculate distance between two coordinates in kilometers
    $earth_radius = 6371;
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + 
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}

function format_date($date) {
    return date('M d, Y H:i:s', strtotime($date));
}
?>