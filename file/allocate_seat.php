<?php
session_start();
require 'DbSecure.php';

// Ensure agent is logged in
if (!isset($_SESSION['aemail'])) {
    header('location:../loginasrs.php?error=Please login as agent first');
    exit;
}

// Get parameters from POST request
$p_pnr = isset($_POST['p_pnr']) ? trim($_POST['p_pnr']) : null;
$p_seats = isset($_POST['p_seats']) ? trim($_POST['p_seats']) : null;

// Return JSON response
header('Content-Type: application/json');

// Validate inputs
if (!$p_pnr) {
    echo json_encode(['success' => false, 'message' => 'PNR is required']);
    exit;
}

try {
    $db = new DbSecure();
    
    // Get booking details
    $booking = $db->getPassengerByPNR($p_pnr);
    
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found for this PNR']);
        exit;
    }
    
    // Check if booking status is Pending
    if ($booking['p_status'] !== 'Pending') {
        echo json_encode(['success' => false, 'message' => 'Booking is not in Pending status. Current status: ' . $booking['p_status']]);
        exit;
    }
    
    // Allocate seats if provided
    if ($p_seats) {
        // Get flight details
        $flight_id = $booking['p_fid'];
        
        // Update booking with allocated seats
        $db->updateFlightSeats($flight_id, $p_seats);
        
        // Update booking status to "Confirmed"
        $db->updateBookingStatus($p_pnr, 'Confirmed');
        
        echo json_encode([
            'success' => true,
            'message' => 'Seats allocated successfully!',
            'pnr' => $p_pnr,
            'seats' => $p_seats
        ]);
    } else {
        // Just mark as confirmed without specific seat allocation
        $db->updateBookingStatus($p_pnr, 'Confirmed');
        
        echo json_encode([
            'success' => true,
            'message' => 'Booking confirmed successfully!',
            'pnr' => $p_pnr
        ]);
    }
    
    $db->disconnect();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
