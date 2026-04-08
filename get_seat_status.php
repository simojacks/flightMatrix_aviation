<?php
/**
 * AJAX Endpoint to get seat status for a flight
 * Returns JSON with seat availability information
 * Uses SeatService for consistent seat status across the application
 */

session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

// Set content type to JSON
header('Content-Type: application/json');

$response = [
    'success' => false,
    'seats' => [],
    'stats' => [],
    'message' => ''
];

try {
    // Check if user is logged in
    if (!isset($_SESSION['uid'])) {
        $response['message'] = 'Please login to view seat status';
        echo json_encode($response);
        exit;
    }

    // Get flight_id from request
    $flight_id = isset($_GET['flight_id']) ? intval($_GET['flight_id']) : null;

    if (!$flight_id) {
        $response['message'] = 'Invalid flight ID';
        echo json_encode($response);
        exit;
    }

    $seatService = new SeatService();

    // Use SeatService to get all seats (handles initialization automatically)
    $seats = $seatService->getAllSeats($flight_id);
    
    // Get statistics
    $stats = $seatService->getSeatStatistics($flight_id);

    $seatService->disconnect();

    $response['success'] = true;
    $response['seats'] = $seats;
    $response['stats'] = $stats;
    $response['message'] = 'Seat status retrieved successfully';

} catch (Exception $e) {
    error_log("Seat status error: " . $e->getMessage());
    $response['success'] = false;
    $response['message'] = 'Error retrieving seat status: ' . $e->getMessage();
}

echo json_encode($response);
?>

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
    error_log("Get seat status error: " . $e->getMessage());
}

echo json_encode($response);
