<?php
/**
 * AJAX Endpoint to validate seat availability before payment
 * This provides real-time validation to prevent double-booking
 * 
 * Endpoint: validate_seat.php?flight_id=<id>&seat_id=<id>
 */

session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'available' => false,
    'message' => ''
];

try {
    // Check authentication
    if (!isset($_SESSION['uid'])) {
        $response['message'] = 'Not authenticated';
        echo json_encode($response);
        exit;
    }

    // Get parameters
    $flight_id = isset($_GET['flight_id']) ? intval($_GET['flight_id']) : null;
    $seat_id = isset($_GET['seat_id']) ? intval($_GET['seat_id']) : null;

    if (!$flight_id || !$seat_id) {
        $response['message'] = 'Missing flight_id or seat_id';
        echo json_encode($response);
        exit;
    }

    $seatService = new SeatService();

    // Check if seat is available
    $isAvailable = $seatService->isSeatAvailable($flight_id, $seat_id);

    // Get booking info if seat is booked
    $bookingInfo = null;
    if (!$isAvailable) {
        $bookingInfo = $seatService->getBookingForSeat($flight_id, $seat_id);
    }

    $seatService->disconnect();

    $response['success'] = true;
    $response['available'] = $isAvailable;
    
    if ($isAvailable) {
        $response['message'] = 'Seat is available';
    } else {
        $response['message'] = 'Seat is already booked';
        if ($bookingInfo) {
            $response['booking_info'] = [
                'seat_number' => $bookingInfo['seat_number'],
                'status' => $bookingInfo['booking_status'],
                'booked_at' => $bookingInfo['booking_time']
            ];
        }
    }

} catch (Exception $e) {
    error_log("Seat validation error: " . $e->getMessage());
    $response['success'] = false;
    $response['message'] = 'Validation error: ' . $e->getMessage();
}

echo json_encode($response);
?>
