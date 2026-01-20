<?php
class Tracker {
    private $conn;
    
    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }
    
    // Parse different tracker data formats
    public function parseTrackerData($raw_data) {
        $parsed_data = array();
        
        // Try different formats based on common tracker protocols
        
        // Format 1: CSV format (imei,lat,lon,speed,timestamp)
        if (strpos($raw_data, ',') !== false) {
            $parts = explode(',', $raw_data);
            if (count($parts) >= 5) {
                $parsed_data = array(
                    'imei' => trim($parts[0]),
                    'latitude' => floatval($parts[1]),
                    'longitude' => floatval($parts[2]),
                    'speed' => isset($parts[3]) ? floatval($parts[3]) : 0,
                    'timestamp' => isset($parts[4]) ? $parts[4] : date('Y-m-d H:i:s')
                );
            }
        }
        
        // Format 2: Query string format (?id=imei&lat=xx&lon=xx)
        elseif (strpos($raw_data, '=') !== false) {
            parse_str($raw_data, $params);
            if (isset($params['id']) && isset($params['lat']) && isset($params['lon'])) {
                $parsed_data = array(
                    'imei' => $params['id'],
                    'latitude' => floatval($params['lat']),
                    'longitude' => floatval($params['lon']),
                    'speed' => isset($params['speed']) ? floatval($params['speed']) : 0,
                    'timestamp' => isset($params['time']) ? $params['time'] : date('Y-m-d H:i:s')
                );
            }
        }
        
        // Format 3: JSON format
        elseif (json_decode($raw_data, true) !== null) {
            $json_data = json_decode($raw_data, true);
            $parsed_data = array(
                'imei' => isset($json_data['imei']) ? $json_data['imei'] : 
                         (isset($json_data['device_id']) ? $json_data['device_id'] : ''),
                'latitude' => floatval($json_data['latitude']),
                'longitude' => floatval($json_data['longitude']),
                'speed' => isset($json_data['speed']) ? floatval($json_data['speed']) : 0,
                'timestamp' => isset($json_data['timestamp']) ? $json_data['timestamp'] : 
                              (isset($json_data['time']) ? $json_data['time'] : date('Y-m-d H:i:s'))
            );
        }
        
        return $parsed_data;
    }
    
    // Save position to database
    public function savePosition($data) {
        try {
            // First, get vehicle_id from imei
            $vehicle_id = $this->getVehicleIdByIMEI($data['imei']);
            
            if (!$vehicle_id) {
                // Auto-create vehicle if not exists
                $vehicle_id = $this->createVehicleFromIMEI($data['imei']);
            }
            
            $sql = "INSERT INTO gps_positions 
                    (vehicle_id, imei, latitude, longitude, speed, direction, gps_time) 
                    VALUES (:vehicle_id, :imei, :latitude, :longitude, :speed, :direction, :gps_time)";
            
            $stmt = $this->conn->prepare($sql);
            
            // Convert timestamp if needed
            $gps_time = $this->normalizeTimestamp($data['timestamp']);
            
            $stmt->execute([
                ':vehicle_id' => $vehicle_id,
                ':imei' => $data['imei'],
                ':latitude' => $data['latitude'],
                ':longitude' => $data['longitude'],
                ':speed' => $data['speed'],
                ':direction' => isset($data['direction']) ? $data['direction'] : 0,
                ':gps_time' => $gps_time
            ]);
            
            // Update vehicle status
            $this->updateVehicleStatus($vehicle_id, $data['speed']);
            
            return $this->conn->lastInsertId();
            
        } catch(PDOException $e) {
            error_log("Save position error: " . $e->getMessage());
            return false;
        }
    }
    
    private function getVehicleIdByIMEI($imei) {
        $sql = "SELECT id FROM vehicles WHERE imei_number = :imei";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':imei' => $imei]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? $result['id'] : false;
    }
    
    private function createVehicleFromIMEI($imei) {
        $sql = "INSERT INTO vehicles (vehicle_name, registration_number, imei_number) 
                VALUES (:name, :reg, :imei)";
        $stmt = $this->conn->prepare($sql);
        
        $vehicle_name = "Vehicle-" . substr($imei, -6);
        $registration = "UNREG-" . substr($imei, -6);
        
        $stmt->execute([
            ':name' => $vehicle_name,
            ':reg' => $registration,
            ':imei' => $imei
        ]);
        
        return $this->conn->lastInsertId();
    }
    
    private function normalizeTimestamp($timestamp) {
        // Handle different timestamp formats
        if (is_numeric($timestamp)) {
            // Unix timestamp
            return date('Y-m-d H:i:s', $timestamp);
        } elseif (strtotime($timestamp) !== false) {
            // String timestamp
            return date('Y-m-d H:i:s', strtotime($timestamp));
        } else {
            // Current time
            return date('Y-m-d H:i:s');
        }
    }
    
    private function updateVehicleStatus($vehicle_id, $speed) {
        $status = ($speed > 5) ? 'moving' : 'stopped';
        
        $sql = "UPDATE vehicles SET status = 'active', updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $vehicle_id]);
        
        // Log status change if needed
    }
    
    // Get latest positions for all vehicles
    public function getLatestPositions() {
        $sql = "SELECT 
                v.id, v.vehicle_name, v.registration_number, v.vehicle_type,
                v.driver_name, v.driver_phone, v.status,
                p.latitude, p.longitude, p.speed, p.direction, p.gps_time,
                p.received_at
                FROM vehicles v
                LEFT JOIN gps_positions p ON v.id = p.vehicle_id
                WHERE p.gps_time = (
                    SELECT MAX(gps_time) 
                    FROM gps_positions 
                    WHERE vehicle_id = v.id
                )
                AND v.status = 'active'
                ORDER BY p.gps_time DESC";
        
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get vehicle position history
    public function getVehicleHistory($vehicle_id, $start_date, $end_date) {
        $sql = "SELECT * FROM gps_positions 
                WHERE vehicle_id = :vehicle_id 
                AND gps_time BETWEEN :start_date AND :end_date
                ORDER BY gps_time DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':vehicle_id' => $vehicle_id,
            ':start_date' => $start_date,
            ':end_date' => $end_date
        ]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get vehicle statistics
    public function getVehicleStats($vehicle_id, $date = null) {
        if (!$date) $date = date('Y-m-d');
        
        $sql = "SELECT 
                COUNT(*) as total_points,
                MIN(speed) as min_speed,
                MAX(speed) as max_speed,
                AVG(speed) as avg_speed,
                MIN(gps_time) as first_seen,
                MAX(gps_time) as last_seen
                FROM gps_positions 
                WHERE vehicle_id = :vehicle_id 
                AND DATE(gps_time) = :date";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':vehicle_id' => $vehicle_id, ':date' => $date]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Add to Tracker class
public function checkAlerts($vehicle_id, $position_data) {
    $alerts_generated = [];
    
    // Check speed limit
    $this->checkSpeedAlert($vehicle_id, $position_data, $alerts_generated);
    
    // Check geofence alerts
    $this->checkGeofenceAlerts($vehicle_id, $position_data, $alerts_generated);
    
    // Check battery alerts
    $this->checkBatteryAlert($vehicle_id, $position_data, $alerts_generated);
    
    // Save alerts to database
    foreach ($alerts_generated as $alert) {
        $this->saveAlert($alert);
    }
    
    return $alerts_generated;
}

private function checkSpeedAlert($vehicle_id, $position_data, &$alerts) {
    $speed_limit = 80; // Default speed limit in km/h
    
    if (isset($position_data['speed']) && $position_data['speed'] > $speed_limit) {
        $alerts[] = [
            'vehicle_id' => $vehicle_id,
            'alert_type' => 'speed_limit',
            'message' => sprintf('Speed limit exceeded: %.1f km/h (Limit: %d km/h)', 
                                $position_data['speed'], $speed_limit),
            'latitude' => $position_data['latitude'],
            'longitude' => $position_data['longitude'],
            'speed' => $position_data['speed']
        ];
    }
}

private function checkGeofenceAlerts($vehicle_id, $position_data, &$alerts) {
    // Get all active geofences
    $sql = "SELECT * FROM geofences WHERE is_active = TRUE";
    $stmt = $this->conn->query($sql);
    $geofences = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($geofences as $geofence) {
        $coords = json_decode($geofence['coordinates'], true);
        $is_inside = $this->isPointInPolygon(
            $position_data['latitude'], 
            $position_data['longitude'], 
            $coords
        );
        
        // Check if this is a new entry/exit
        $last_status = $this->getLastGeofenceStatus($vehicle_id, $geofence['id']);
        
        if ($is_inside && $last_status !== 'inside') {
            $alerts[] = [
                'vehicle_id' => $vehicle_id,
                'alert_type' => 'geofence_entry',
                'message' => sprintf('Entered geofence: %s', $geofence['name']),
                'latitude' => $position_data['latitude'],
                'longitude' => $position_data['longitude']
            ];
            $this->updateGeofenceStatus($vehicle_id, $geofence['id'], 'inside');
            
        } elseif (!$is_inside && $last_status === 'inside') {
            $alerts[] = [
                'vehicle_id' => $vehicle_id,
                'alert_type' => 'geofence_exit',
                'message' => sprintf('Exited geofence: %s', $geofence['name']),
                'latitude' => $position_data['latitude'],
                'longitude' => $position_data['longitude']
            ];
            $this->updateGeofenceStatus($vehicle_id, $geofence['id'], 'outside');
        }
    }
}

private function checkBatteryAlert($vehicle_id, $position_data, &$alerts) {
    if (isset($position_data['battery_voltage']) && $position_data['battery_voltage'] < 12.0) {
        $alerts[] = [
            'vehicle_id' => $vehicle_id,
            'alert_type' => 'battery_low',
            'message' => sprintf('Low battery: %.1f volts', $position_data['battery_voltage']),
            'latitude' => $position_data['latitude'],
            'longitude' => $position_data['longitude']
        ];
    }
}

private function saveAlert($alert_data) {
    $sql = "INSERT INTO alerts (vehicle_id, alert_type, message, latitude, longitude, speed) 
            VALUES (:vehicle_id, :alert_type, :message, :latitude, :longitude, :speed)";
    
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
        ':vehicle_id' => $alert_data['vehicle_id'],
        ':alert_type' => $alert_data['alert_type'],
        ':message' => $alert_data['message'],
        ':latitude' => $alert_data['latitude'],
        ':longitude' => $alert_data['longitude'],
        ':speed' => $alert_data['speed'] ?? 0
    ]);
    
    return $this->conn->lastInsertId();
}

// Helper function: Check if point is inside polygon
private function isPointInPolygon($lat, $lng, $polygon) {
    $inside = false;
    $x = $lng;
    $y = $lat;
    
    for ($i = 0, $j = count($polygon) - 1; $i < count($polygon); $j = $i++) {
        $xi = $polygon[$i][1];
        $yi = $polygon[$i][0];
        $xj = $polygon[$j][1];
        $yj = $polygon[$j][0];
        
        $intersect = (($yi > $y) != ($yj > $y))
            && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
        
        if ($intersect) $inside = !$inside;
    }
    
    return $inside;
}
}

?>