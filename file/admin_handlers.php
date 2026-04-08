<?php
/**
 * Admin Action Handlers
 * Handles: Set Prices, Create/Add Flights, Block/Control Seats
 */

session_start();
require_once 'DbSecure.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("location:../loginasrs.php?error=Please login as admin first");
    exit;
}

$admin_id = $_SESSION['admin_id'] ?? null;
$response = ['success' => false, 'message' => ''];

try {
    $db = new DbSecure();
    
    // =====================================================
    // ACTION 1: SET FLIGHT PRICE
    // =====================================================
    if (isset($_POST['action']) && $_POST['action'] === 'set_price') {
        $flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : 0;
        $new_price = isset($_POST['new_price']) ? (float)$_POST['new_price'] : 0;
        
        if ($flight_id <= 0 || $new_price <= 0) {
            $response['message'] = 'Invalid flight ID or price';
        } else {
            $sql = "UPDATE flights SET price_per_seat = :price, updated_at = NOW() WHERE flight_id = :flight_id";
            $db->query($sql, [':price' => $new_price, ':flight_id' => $flight_id]);
            
            if ($admin_id) {
                $db->logAudit($admin_id, 'ADMIN', "Changed flight {$flight_id} price to KES {$new_price}");
            }
            
            $response['success'] = true;
            $response['message'] = "Price updated to KES " . number_format($new_price, 2);
        }
    }
    
    // =====================================================
    // ACTION 2: CREATE NEW FLIGHT
    // =====================================================
    elseif (isset($_POST['action']) && $_POST['action'] === 'create_flight') {
        $flight_number = isset($_POST['flight_number']) ? trim($_POST['flight_number']) : '';
        $airline_name = isset($_POST['airline_name']) ? trim($_POST['airline_name']) : '';
        $departure_city = isset($_POST['departure_city']) ? trim($_POST['departure_city']) : '';
        $arrival_city = isset($_POST['arrival_city']) ? trim($_POST['arrival_city']) : '';
        $departure_time = isset($_POST['departure_time']) ? $_POST['departure_time'] : '';
        $arrival_time = isset($_POST['arrival_time']) ? $_POST['arrival_time'] : '';
        $price_per_seat = isset($_POST['price_per_seat']) ? (float)$_POST['price_per_seat'] : 0;
        $aircraft_type = isset($_POST['aircraft_type']) ? trim($_POST['aircraft_type']) : '';
        
        // Validate inputs
        $errors = [];
        if (empty($flight_number)) $errors[] = 'Flight number is required';
        if (empty($airline_name)) $errors[] = 'Airline name is required';
        if (empty($departure_city)) $errors[] = 'Departure city is required';
        if (empty($arrival_city)) $errors[] = 'Arrival city is required';
        if (empty($departure_time)) $errors[] = 'Departure time is required';
        if (empty($arrival_time)) $errors[] = 'Arrival time is required';
        if ($price_per_seat <= 0) $errors[] = 'Price must be greater than 0';
        if (empty($aircraft_type)) $errors[] = 'Aircraft type is required';
        
        if (!empty($errors)) {
            $response['message'] = implode(', ', $errors);
        } else {
            // Check if flight number already exists
            $check = $db->fetchOne("SELECT flight_id FROM flights WHERE flight_number = :flight_number", 
                                   [':flight_number' => $flight_number]);
            
            if ($check) {
                $response['message'] = 'Flight number already exists';
            } else {
                // Insert new flight
                $sql = "INSERT INTO flights 
                        (flight_number, airline_name, departure_city, arrival_city, 
                         departure_time, arrival_time, price_per_seat, aircraft_type, status)
                        VALUES 
                        (:flight_number, :airline_name, :departure_city, :arrival_city,
                         :departure_time, :arrival_time, :price_per_seat, :aircraft_type, 'Scheduled')";
                
                $db->query($sql, [
                    ':flight_number' => $flight_number,
                    ':airline_name' => $airline_name,
                    ':departure_city' => $departure_city,
                    ':arrival_city' => $arrival_city,
                    ':departure_time' => $departure_time,
                    ':arrival_time' => $arrival_time,
                    ':price_per_seat' => $price_per_seat,
                    ':aircraft_type' => $aircraft_type
                ]);
                
                // Get the newly created flight ID
                $new_flight = $db->fetchOne("SELECT flight_id FROM flights WHERE flight_number = :flight_number ORDER BY flight_id DESC LIMIT 1",
                                           [':flight_number' => $flight_number]);
                
                if ($new_flight) {
                    $flight_id = $new_flight['flight_id'];
                    
                    // Generate seats directly in PHP (replacing stored procedure)
                    // Clear any existing seats for this flight (idempotent)
                    $db->query("DELETE FROM seats WHERE flight_id = :flight_id", [':flight_id' => $flight_id]);
                    
                    // Generate 300 seats: rows 1-50, seats A-F
                    // First class: rows 1-5 (30 seats)
                    // Business: rows 6-15 (60 seats)  
                    // Economy: rows 16-50 (210 seats)
                    $seat_values = [];
                    $params = [];
                    
                    $seat_counter = 0;
                    for ($row = 1; $row <= 50; $row++) {
                        for ($col = 0; $col < 6; $col++) {
                            $seat_counter++;
                            $seat_letter = chr(65 + $col); // A=65, B=66, etc.
                            $seat_number = $row . $seat_letter;
                            
                            // Assign class based on seat count
                            if ($seat_counter <= 30) {
                                $class_type = 'FIRST';
                            } elseif ($seat_counter <= 90) {
                                $class_type = 'BUSINESS';
                            } else {
                                $class_type = 'ECONOMY';
                            }
                            
                            $seat_values[] = "(:flight_id_{$flight_id}, :seat_num_{$seat_counter}, :class_{$seat_counter}, NOW())";
                            $params[":flight_id_{$flight_id}"] = $flight_id;
                            $params[":seat_num_{$seat_counter}"] = $seat_number;
                            $params[":class_{$seat_counter}"] = $class_type;
                        }
                    }
                    
                    // Insert all seats in one query
                    $insert_sql = "INSERT INTO seats (flight_id, seat_number, seat_class, created_at) VALUES " . implode(', ', $seat_values);
                    $db->query($insert_sql, $params);
                    
                    if ($admin_id) {
                        $db->logAudit($admin_id, 'ADMIN', "Created flight {$flight_number} ({$departure_city} to {$arrival_city})");
                    }
                    
                    $response['success'] = true;
                    $response['message'] = "Flight {$flight_number} created successfully with 300 seats";
                    $response['flight_id'] = $flight_id;
                }
            }
        }
    }
    
    // =====================================================
    // ACTION 3: BLOCK/RELEASE SEATS (Using blocked_seats table)
    // =====================================================
    elseif (isset($_POST['action']) && $_POST['action'] === 'block_seats') {
        $flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : 0;
        $action_type = isset($_POST['action_type']) ? trim($_POST['action_type']) : 'block'; // 'block' or 'release'
        $seats = isset($_POST['seats']) ? trim($_POST['seats']) : ''; // comma-separated seat numbers or "all"
        
        if ($flight_id <= 0) {
            $response['message'] = 'Invalid flight ID';
        } else if (empty($seats)) {
            $response['message'] = 'Please specify seats to block';
        } else {
            // Check if flight exists
            $flight = $db->fetchOne("SELECT flight_id FROM flights WHERE flight_id = :flight_id", [':flight_id' => $flight_id]);
            
            if (!$flight) {
                $response['message'] = 'Flight not found';
            } else {
                try {
                    // Ensure blocked_seats table exists
                    try {
                        $db->query(
                            "CREATE TABLE IF NOT EXISTS `blocked_seats` (
                              `blocked_seat_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Block record ID',
                              `flight_id` INT(11) NOT NULL COMMENT 'Flight ID',
                              `seat_id` INT(11) NOT NULL COMMENT 'Blocked seat ID',
                              `blocked_by_admin_id` INT(11) COMMENT 'Admin who blocked the seat',
                              `reason` VARCHAR(255) COMMENT 'Reason for blocking',
                              `blocked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When seat was blocked',
                              `released_at` TIMESTAMP NULL COMMENT 'When seat was released (if applicable)',
                              PRIMARY KEY (`blocked_seat_id`),
                              CONSTRAINT `fk_blocked_seats_flights` FOREIGN KEY (`flight_id`) 
                                REFERENCES `flights` (`flight_id`) ON DELETE CASCADE ON UPDATE CASCADE,
                              CONSTRAINT `fk_blocked_seats_seats` FOREIGN KEY (`seat_id`) 
                                REFERENCES `seats` (`seat_id`) ON DELETE CASCADE ON UPDATE CASCADE,
                              UNIQUE KEY `uk_flight_seat_block` (`flight_id`, `seat_id`) COMMENT 'One block per seat',
                              INDEX `idx_flight_id` (`flight_id`),
                              INDEX `idx_blocked_at` (`blocked_at`)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci",
                            []
                        );
                    } catch (Exception $tableError) {
                        // Table might already exist, continue
                        error_log("Admin blocked_seats table check: " . $tableError->getMessage());
                    }
                    
                    if ($seats === 'all') {
                        // Block/Release all seats for this flight
                        if ($action_type === 'block') {
                            // Get all seats for this flight and block them
                            $all_seats = $db->fetchAll(
                                "SELECT seat_id FROM seats WHERE flight_id = :flight_id",
                                [':flight_id' => $flight_id]
                            );
                            
                            foreach ($all_seats as $seat) {
                                try {
                                    $db->query(
                                        "INSERT IGNORE INTO blocked_seats (flight_id, seat_id, blocked_by_admin_id, reason) 
                                         VALUES (:flight_id, :seat_id, :admin_id, 'Admin blocked all seats')",
                                        [':flight_id' => $flight_id, ':seat_id' => $seat['seat_id'], ':admin_id' => $admin_id]
                                    );
                                } catch (Exception $e) {
                                    // Seat might already be blocked, continue
                                }
                            }
                            $msg = "All seats blocked for flight {$flight_id}";
                        } else {
                            // Release all blocked seats for this flight
                            $db->query(
                                "DELETE FROM blocked_seats WHERE flight_id = :flight_id AND released_at IS NULL",
                                [':flight_id' => $flight_id]
                            );
                            $msg = "All blocked seats released for flight {$flight_id}";
                        }
                    } else {
                        // Block/Release specific seats
                        $seat_list = array_map('trim', explode(',', $seats));
                        $placeholders = [];
                        $params = [':flight_id' => $flight_id];
                        
                        foreach ($seat_list as $index => $seat) {
                            $placeholders[] = ':seat_' . $index;
                            $params[':seat_' . $index] = $seat;
                        }
                        
                        if ($action_type === 'block') {
                            // Get seat IDs for these seat numbers
                            $sql = "SELECT seat_id FROM seats 
                                   WHERE flight_id = :flight_id 
                                   AND seat_number IN (" . implode(',', $placeholders) . ")";
                            
                            $found_seats = $db->fetchAll($sql, $params);
                            
                            foreach ($found_seats as $seat) {
                                try {
                                    $db->query(
                                        "INSERT IGNORE INTO blocked_seats (flight_id, seat_id, blocked_by_admin_id) 
                                         VALUES (:flight_id, :seat_id, :admin_id)",
                                        [':flight_id' => $flight_id, ':seat_id' => $seat['seat_id'], ':admin_id' => $admin_id]
                                    );
                                } catch (Exception $e) {
                                    // Seat might already be blocked
                                }
                            }
                            $msg = "Seats blocked: " . implode(', ', $seat_list);
                        } else {
                            // Release specific blocked seats
                            $sql = "DELETE FROM blocked_seats 
                                   WHERE flight_id = :flight_id 
                                   AND seat_id IN (
                                       SELECT seat_id FROM seats 
                                       WHERE flight_id = :flight_id 
                                       AND seat_number IN (" . implode(',', $placeholders) . ")
                                   )
                                   AND released_at IS NULL";
                            
                            $db->query($sql, $params);
                            $msg = "Seats released: " . implode(', ', $seat_list);
                        }
                    }
                    
                    if ($admin_id) {
                        $db->logAudit($admin_id, 'ADMIN', "{$action_type} seats on flight {$flight_id}: {$seats}");
                    }
                    
                    $response['success'] = true;
                    $response['message'] = $msg;
                    
                } catch (Exception $e) {
                    $response['message'] = 'Error processing seat block action: ' . $e->getMessage();
                }
            }
        }
    }
    
    // =====================================================
    // ACTION 4: GET FLIGHT DETAILS
    // =====================================================
    elseif (isset($_GET['action']) && $_GET['action'] === 'get_flight_details') {
        $flight_id = isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : 0;
        
        if ($flight_id > 0) {
            $flight = $db->fetchOne("SELECT * FROM flights WHERE flight_id = :flight_id", [':flight_id' => $flight_id]);
            if ($flight) {
                $response['success'] = true;
                $response['flight'] = $flight;
            } else {
                $response['message'] = 'Flight not found';
            }
        }
    }
    
    // =====================================================
    // ACTION 5: GET SEAT STATUS FOR FLIGHT
    // =====================================================
    // ACTION 5: GET SEAT STATUS FOR FLIGHT
    // =====================================================
    elseif (isset($_GET['action']) && $_GET['action'] === 'get_seat_status') {
        $flight_id = isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : 0;
        
        if ($flight_id > 0) {
            // Check if blocked_seats table exists
            $tableCheck = $db->fetchOne(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
                 WHERE TABLE_SCHEMA = (SELECT DATABASE()) AND TABLE_NAME = 'blocked_seats' LIMIT 1",
                []
            );
            
            $hasBlockedSeatsTable = $tableCheck !== null;
            
            if ($hasBlockedSeatsTable) {
                $seats = $db->fetchAll(
                    "SELECT s.seat_number, s.seat_class, 
                            CASE WHEN bs.blocked_seat_id IS NOT NULL AND bs.released_at IS NULL THEN 'BLOCKED' ELSE 'AVAILABLE' END as status
                     FROM seats s
                     LEFT JOIN blocked_seats bs ON s.seat_id = bs.seat_id AND bs.flight_id = :flight_id
                     WHERE s.flight_id = :flight_id
                     ORDER BY s.seat_number",
                    [':flight_id' => $flight_id]
                );
            } else {
                // Fallback query without blocked_seats table
                $seats = $db->fetchAll(
                    "SELECT s.seat_number, s.seat_class, 'AVAILABLE' as status
                     FROM seats s
                     WHERE s.flight_id = :flight_id
                     ORDER BY s.seat_number",
                    [':flight_id' => $flight_id]
                );
            }
            
            if ($seats) {
                $response['success'] = true;
                $response['seats'] = $seats;
                $response['total'] = count($seats);
                
                // Count blocked and available
                $blocked = 0;
                foreach ($seats as $seat) {
                    if ($seat['status'] === 'BLOCKED') {
                        $blocked++;
                    }
                }
                $response['blocked'] = $blocked;
                $response['available'] = $response['total'] - $blocked;
            } else {
                $response['message'] = 'No seats found for this flight';
            }
        }
    }
    
    $db->disconnect();
    
} catch (Exception $e) {
    error_log("Admin handler error: " . $e->getMessage());
    $response['message'] = 'Error: ' . $e->getMessage();
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
