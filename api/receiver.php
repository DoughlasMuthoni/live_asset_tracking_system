<?php
// Enable CORS for tracker devices
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// For preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load configuration and classes
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/Database.class.php';
require_once '../includes/Tracker.class.php';

// Initialize database connection
$database = new Database();
$conn = $database->connect();
$tracker = new Tracker($conn);

// Log file
$log_file = '../logs/tracker.log';

// Get raw data
$raw_data = file_get_contents('php://input');

// Also check GET parameters (some trackers send via GET)
if (empty($raw_data) && !empty($_GET)) {
    $raw_data = http_build_query($_GET);
}

// Log raw data
if (!empty($raw_data)) {
    $log_entry = date('Y-m-d H:i:s') . " | " . $_SERVER['REMOTE_ADDR'] . " | " . $raw_data . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

// Parse the data
$parsed_data = $tracker->parseTrackerData($raw_data);

$response = array('success' => false, 'message' => 'No valid data received');

if (!empty($parsed_data['imei']) && !empty($parsed_data['latitude']) && !empty($parsed_data['longitude'])) {
    // Save to database
    $result = $tracker->savePosition($parsed_data);
    
    if ($result) {
        // ==================== NEW CODE STARTS HERE ====================
        // Push to WebSocket server for real-time updates
        
        // Get vehicle info
        $vehicle_id = $tracker->getVehicleIdByIMEI($parsed_data['imei']);
        
        if ($vehicle_id) {
            // Create data for WebSocket
            $ws_data = [
                'type' => 'position_update',
                'vehicle_id' => $vehicle_id,
                'imei' => $parsed_data['imei'],
                'latitude' => $parsed_data['latitude'],
                'longitude' => $parsed_data['longitude'],
                'speed' => $parsed_data['speed'] ?? 0,
                'direction' => $parsed_data['direction'] ?? 0,
                'timestamp' => $parsed_data['timestamp'] ?? date('Y-m-d H:i:s'),
                'position_id' => $result
            ];
            
            // Push to WebSocket server
            $this->pushToWebSocket($ws_data);
            
            // Check for alerts
            $alerts = $tracker->checkAlerts($vehicle_id, $parsed_data);
            
            // If alerts generated, push them too
            if (!empty($alerts)) {
                foreach ($alerts as $alert) {
                    $alert_data = [
                        'type' => 'alert',
                        'alert' => $alert
                    ];
                    $this->pushToWebSocket($alert_data);
                    
                    // Also send SMS/Email notifications if configured
                    $this->sendAlertNotifications($alert);
                }
            }
        }
        // ==================== NEW CODE ENDS HERE ====================
        
        $response = array(
            'success' => true,
            'message' => 'Position saved',
            'position_id' => $result,
            'data' => $parsed_data
        );
        http_response_code(200);
    } else {
        $response = array(
            'success' => false,
            'message' => 'Failed to save position'
        );
        http_response_code(500);
    }
} else {
    // Test endpoint or invalid data
    $response = array(
        'success' => false,
        'message' => 'Invalid or incomplete data',
        'received_data' => $raw_data,
        'parsed_data' => $parsed_data
    );
    http_response_code(400);
}

// Send response
echo json_encode($response, JSON_PRETTY_PRINT);

// ==================== NEW FUNCTIONS ====================

/**
 * Push data to WebSocket server
 */
private function pushToWebSocket($data) {
    try {
        // WebSocket server URL (running on localhost:8080)
        $ws_url = 'ws://localhost:8080/tracking';
        
        // You can use Ratchet client or simple socket connection
        // Method 1: Using ZeroMQ (recommended for production)
        $this->pushViaZeroMQ($data);
        
        // Method 2: Using HTTP to WebSocket bridge
        // $this->pushViaHttpBridge($data);
        
    } catch (Exception $e) {
        error_log("WebSocket push error: " . $e->getMessage());
    }
}

/**
 * Push via ZeroMQ (more reliable)
 */
private function pushViaZeroMQ($data) {
    // Check if ZeroMQ extension is installed
    if (class_exists('ZMQSocket')) {
        $context = new ZMQContext();
        $socket = $context->getSocket(ZMQ::SOCKET_PUSH, 'tracker_push');
        $socket->connect("tcp://localhost:5555");
        $socket->send(json_encode($data));
        $socket->disconnect("tcp://localhost:5555");
    } else {
        // Fallback to HTTP request
        $this->pushViaHttp($data);
    }
}

/**
 * Push via HTTP to WebSocket bridge
 */
private function pushViaHttp($data) {
    $url = 'http://localhost:8081/push'; // Your WebSocket server HTTP endpoint
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    curl_exec($ch);
    curl_close($ch);
}

/**
 * Send alert notifications via SMS/Email
 */
private function sendAlertNotifications($alert) {
    // Send SMS (using Africa's Talking, Twilio, or local provider)
    if (defined('SMS_ENABLED') && SMS_ENABLED) {
        $this->sendSMSAlert($alert);
    }
    
    // Send Email
    if (defined('EMAIL_ENABLED') && EMAIL_ENABLED) {
        $this->sendEmailAlert($alert);
    }
    
    // Send Telegram/WhatsApp (if configured)
    if (defined('TELEGRAM_BOT_TOKEN')) {
        $this->sendTelegramAlert($alert);
    }
}

/**
 * Send SMS via Africa's Talking (Kenya)
 */
private function sendSMSAlert($alert) {
    $username = defined('AT_USERNAME') ? AT_USERNAME : 'sandbox';
    $apiKey = defined('AT_API_KEY') ? AT_API_KEY : '';
    $recipients = defined('ALERT_PHONE_NUMBERS') ? ALERT_PHONE_NUMBERS : '';
    
    if (empty($apiKey) || empty($recipients)) return;
    
    $message = "ALERT: {$alert['message']} - Vehicle: {$alert['vehicle_id']}";
    
    $url = 'https://api.africastalking.com/version1/messaging';
    $data = [
        'username' => $username,
        'to' => $recipients,
        'message' => $message
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'apiKey: ' . $apiKey,
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}
?>