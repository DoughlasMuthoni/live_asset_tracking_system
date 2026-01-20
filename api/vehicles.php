<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

$database = new Database();
$conn = $database->connect();

$response = array('success' => false);

// Handle different HTTP methods
$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // Get all vehicles or specific vehicle
        $vehicle_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($vehicle_id > 0) {
            // Get single vehicle
            $sql = "SELECT * FROM vehicles WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $vehicle_id]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle) {
                // Get latest position
                $sql_pos = "SELECT * FROM gps_positions 
                           WHERE vehicle_id = :id 
                           ORDER BY gps_time DESC LIMIT 1";
                $stmt_pos = $conn->prepare($sql_pos);
                $stmt_pos->execute([':id' => $vehicle_id]);
                $position = $stmt_pos->fetch(PDO::FETCH_ASSOC);
                
                $vehicle['last_position'] = $position;
                
                $response = array(
                    'success' => true,
                    'vehicle' => $vehicle
                );
            } else {
                $response = array(
                    'success' => false,
                    'message' => 'Vehicle not found'
                );
            }
        } else {
            // Get all vehicles
            $sql = "SELECT * FROM vehicles ORDER BY status DESC, vehicle_name";
            $stmt = $conn->query($sql);
            $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = array(
                'success' => true,
                'count' => count($vehicles),
                'vehicles' => $vehicles
            );
        }
        break;
        
    case 'POST':
        // Add new vehicle or update
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }
        
        if (isset($data['id']) && $data['id'] > 0) {
            // Update existing vehicle
            $sql = "UPDATE vehicles SET 
                    vehicle_name = :name,
                    registration_number = :reg,
                    imei_number = :imei,
                    vehicle_type = :type,
                    driver_name = :driver,
                    driver_phone = :phone,
                    status = :status
                    WHERE id = :id";
                    
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([
                ':name' => $data['vehicle_name'],
                ':reg' => $data['registration_number'],
                ':imei' => $data['imei_number'],
                ':type' => $data['vehicle_type'],
                ':driver' => $data['driver_name'],
                ':phone' => $data['driver_phone'],
                ':status' => $data['status'],
                ':id' => $data['id']
            ]);
            
            $response = array(
                'success' => $result,
                'message' => $result ? 'Vehicle updated' : 'Update failed'
            );
        } else {
            // Add new vehicle
            $sql = "INSERT INTO vehicles 
                    (vehicle_name, registration_number, imei_number, vehicle_type, driver_name, driver_phone, status) 
                    VALUES (:name, :reg, :imei, :type, :driver, :phone, :status)";
                    
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([
                ':name' => $data['vehicle_name'],
                ':reg' => $data['registration_number'],
                ':imei' => $data['imei_number'],
                ':type' => $data['vehicle_type'],
                ':driver' => $data['driver_name'],
                ':phone' => $data['driver_phone'],
                ':status' => $data['status']
            ]);
            
            $response = array(
                'success' => $result,
                'message' => $result ? 'Vehicle added' : 'Add failed',
                'vehicle_id' => $result ? $conn->lastInsertId() : 0
            );
        }
        break;
        
    case 'DELETE':
        // Delete vehicle (soft delete by marking as inactive)
        parse_str(file_get_contents("php://input"), $delete_vars);
        $vehicle_id = isset($delete_vars['id']) ? intval($delete_vars['id']) : 0;
        
        if ($vehicle_id > 0) {
            $sql = "UPDATE vehicles SET status = 'inactive' WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([':id' => $vehicle_id]);
            
            $response = array(
                'success' => $result,
                'message' => $result ? 'Vehicle deactivated' : 'Deactivation failed'
            );
        }
        break;
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>