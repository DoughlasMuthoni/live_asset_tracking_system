<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

$database = new Database();
$conn = $database->connect();
$tracker = new Tracker($conn);

$response = array();

// Get parameters
$action = isset($_GET['action']) ? $_GET['action'] : 'latest';
$vehicle_id = isset($_GET['vehicle_id']) ? intval($_GET['vehicle_id']) : 0;
$imei = isset($_GET['imei']) ? $_GET['imei'] : '';

switch($action) {
    case 'latest':
        $positions = $tracker->getLatestPositions();
        $response = array(
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'count' => count($positions),
            'positions' => $positions
        );
        break;
        
    case 'vehicle':
        if ($vehicle_id > 0) {
            $sql = "SELECT * FROM gps_positions 
                    WHERE vehicle_id = :vehicle_id 
                    ORDER BY gps_time DESC 
                    LIMIT 100";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':vehicle_id' => $vehicle_id]);
            $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = array(
                'success' => true,
                'positions' => $positions
            );
        } else {
            $response = array(
                'success' => false,
                'message' => 'Vehicle ID required'
            );
        }
        break;
        
    case 'imei':
        if (!empty($imei)) {
            $sql = "SELECT * FROM gps_positions 
                    WHERE imei = :imei 
                    ORDER BY gps_time DESC 
                    LIMIT 50";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':imei' => $imei]);
            $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = array(
                'success' => true,
                'positions' => $positions
            );
        } else {
            $response = array(
                'success' => false,
                'message' => 'IMEI required'
            );
        }
        break;
        
    case 'history':
        $start_date = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d 00:00:00');
        $end_date = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d 23:59:59');
        
        if ($vehicle_id > 0) {
            $positions = $tracker->getVehicleHistory($vehicle_id, $start_date, $end_date);
            $response = array(
                'success' => true,
                'count' => count($positions),
                'positions' => $positions
            );
        } else {
            $response = array(
                'success' => false,
                'message' => 'Vehicle ID required for history'
            );
        }
        break;
        
    default:
        $response = array(
            'success' => false,
            'message' => 'Invalid action'
        );
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>