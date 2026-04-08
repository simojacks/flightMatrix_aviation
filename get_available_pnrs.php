<?php
/**
 * API Endpoint to fetch available PNRs and flight details
 * Returns JSON with available PNRs that don't have a user yet
 * If ?pnr parameter is passed, returns details for that specific PNR
 */

require 'file/DbSecure.php';

header('Content-Type: application/json');

try {
    $db = new DbSecure();
    
    // Check if a specific PNR is requested
    if(isset($_GET['pnr']) && !empty($_GET['pnr'])) {
        $pnr = trim($_GET['pnr']);
        
        // Fetch single booking details
        $sql = "SELECT pd.p_pnr as pnr, pd.p_fid as flight_id, pd.p_full_name as full_name, pd.p_seats as seat, pd.p_status as status, pd.created_at,
                       u.passenger_id, u.email, u.phone, u.gender,
                       f.flight_number, f.airline_name, f.departure_city, f.arrival_city, 
                       f.departure_time, f.arrival_time, f.aircraft_type, f.price_per_seat
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                WHERE pd.p_pnr = :pnr
                LIMIT 1";
        
        $booking = $db->fetchOne($sql, [':pnr' => $pnr]);
        
        if($booking) {
            // Format the departure date and time
            $departureDateTime = $booking['departure_time'] ?? '';
            $booking['departure_date'] = substr($departureDateTime, 0, 10);
            $booking['departure_time'] = substr($departureDateTime, 11, 5);
            
            // Determine class from seat number
            // Seats are stored as formatted names like "1A", "2B", etc.
            // Rows 1-5 = FIRST, 6-15 = BUSINESS, 16-50 = ECONOMY
            $seatNumber = $booking['seat'] ?? '';
            if(preg_match('/^(\d+)/', $seatNumber, $matches)) {
                $rowNum = (int)$matches[1];
                if($rowNum <= 5) {
                    $booking['class'] = 'FIRST';
                } elseif($rowNum <= 15) {
                    $booking['class'] = 'BUSINESS';
                } else {
                    $booking['class'] = 'ECONOMY';
                }
            } else {
                $booking['class'] = 'Economy'; // Fallback
            }
            
            echo json_encode($booking);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
        }
    } else {
        // Get all available PNRs that haven't been booked yet or are still pending
        $sql = "SELECT pd.p_pnr, pd.p_fid, pd.p_seats, pd.p_status, 
                       f.flight_number, f.departure_city, f.arrival_city, f.departure_time
                FROM passenger_details pd
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                WHERE pd.p_status IN ('Pending', 'Confirmed')
                ORDER BY f.departure_time DESC";
        
        $pnrs = $db->fetchAll($sql);
        
        // Format response
        $response = [
            'success' => true,
            'count' => count($pnrs),
            'pnrs' => $pnrs
        ];
        
        echo json_encode($response);
    }
    
    $db->disconnect();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
