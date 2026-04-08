<?php
session_start();
require 'file/DbSecure.php';
require 'PNRGenerator.php';

if (!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}

$uid = $_SESSION['uid'];
$flight_id = isset($_GET['flight_id']) ? intval($_GET['flight_id']) : null;

if (!$flight_id) {
    header('location:book_flight.php?error=' . urlencode('Invalid flight selection.'));
    exit;
}

try {
    $db = new DbSecure();

    // Validate flight exists
    $sql = "SELECT flight_id, flight_number FROM flights WHERE flight_id = :flight_id LIMIT 1";
    $flight = $db->fetchOne($sql, [':flight_id' => $flight_id]);
    if (!$flight) {
        throw new Exception("Invalid flight ID: $flight_id");
    }

    // Get passenger name
    $sql = "SELECT full_name FROM passengers WHERE passenger_id = :uid LIMIT 1";
    $passenger = $db->fetchOne($sql, [':uid' => $uid]);
    if (!$passenger) {
        throw new Exception("Passenger not found");
    }
    $passenger_name = $passenger['full_name'];

    // Check if user already has a booking for this flight
    $sql = "SELECT pd.p_pnr FROM passenger_details pd
            INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
            WHERE ub.uid = :uid AND pd.p_fid = :flight_id AND pd.p_status IN ('Pending Seat Selection', 'Pending Payment', 'Paid', 'Ticket Issued', 'Completed')
            LIMIT 1";
    $existingBooking = $db->fetchOne($sql, [':uid' => $uid, ':flight_id' => $flight_id]);

    if ($existingBooking) {
        // Redirect to seat selection if booking exists
        header('location:seat_selection.php?flight_id=' . $flight_id);
        exit;
    }

    // Generate unique PNR
    $pnr = PNRGenerator::generateUniquePNR($db);

    // Create passenger_details record with passenger name
    $sql = "INSERT INTO passenger_details (p_pnr, p_fid, p_full_name, p_status, p_seats, p_extra)
            VALUES (:pnr, :fid, :full_name, 'Pending Seat Selection', '', 0)";
    $db->query($sql, [':pnr' => $pnr, ':fid' => $flight_id, ':full_name' => $passenger_name]);

    // Link passenger to PNR in user_bookings
    $sql = "INSERT INTO user_bookings (uid, p_pnr) VALUES (:uid, :pnr)";
    $db->query($sql, [':uid' => $uid, ':pnr' => $pnr]);

    // Log the booking action
    $db->logAudit($uid, 'PASSENGER', "Booked flight {$flight['flight_number']} with PNR {$pnr}");

    $db->disconnect();

    // Store booking ID (PNR) and flight ID in session
    $_SESSION['current_pnr'] = $pnr;
    $_SESSION['current_flight_id'] = $flight_id;

    // Redirect to seat selection
    header('location:seat_selection.php?flight_id=' . $flight_id);
    exit;

} catch (Exception $e) {
    error_log("Booking error for flight $flight_id, user $uid: " . $e->getMessage());
    header('location:book_flight.php?error=' . urlencode('Failed to book flight. Please try again.'));
    exit;
}
?>
