<?php
session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

// Ensure passenger is logged in
if (!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}

$uid = $_SESSION['uid'];

// Get flight_id from request (check POST first for form submissions, then GET for initial page load, then session)
$flight_id = isset($_POST['flight_id']) ? intval($_POST['flight_id']) : (isset($_GET['flight_id']) ? intval($_GET['flight_id']) : (isset($_SESSION['current_flight_id']) ? intval($_SESSION['current_flight_id']) : null));

if (!$flight_id) {
    header('location:book_flight.php?error=' . urlencode('Invalid flight selection. Please search for and select a flight.'));
    exit;
}

$flight = null;
$seats = [];
$booking = null;
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : null;
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : null;
$seat_stats = null;

try {
    $db = new DbSecure();
    $seatService = new SeatService();

    // First, verify the flight exists
    $sql = "SELECT flight_id, flight_number, airline_name, departure_city, arrival_city,
                   DATE_FORMAT(departure_time, '%Y-%m-%d') as departure_date,
                   TIME_FORMAT(departure_time, '%H:%i') as departure_time,
                   TIME_FORMAT(arrival_time, '%H:%i') as arrival_time,
                   price_per_seat, aircraft_type, status
            FROM flights WHERE flight_id = :flight_id LIMIT 1";
    $flight = $db->fetchOne($sql, [':flight_id' => $flight_id]);

    if (!$flight) {
        $error = "Flight not found.";
    } else {
        // Check if user has a booking with "Pending Seat Selection" status for this flight
        $sql = "SELECT pd.*, ub.p_pnr FROM passenger_details pd
                INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                WHERE ub.uid = :uid AND pd.p_fid = :flight_id AND pd.p_status IN ('Pending Seat Selection', 'Pending Payment')
                LIMIT 1";
        $booking = $db->fetchOne($sql, [':uid' => $uid, ':flight_id' => $flight_id]);

        // If no booking found, try to retrieve from session or create on-the-fly
        if (!$booking) {
            // Try to get PNR from session
            $pnr = isset($_SESSION['current_pnr']) ? $_SESSION['current_pnr'] : null;
            
            if ($pnr) {
                // Try to fetch booking using the PNR from session
                $sql = "SELECT pd.* FROM passenger_details pd
                        WHERE pd.p_pnr = :pnr AND pd.p_fid = :flight_id AND pd.p_status IN ('Pending Seat Selection', 'Pending Payment')
                        LIMIT 1";
                $booking = $db->fetchOne($sql, [':pnr' => $pnr, ':flight_id' => $flight_id]);
            }
        }

        // Use SeatService to get all seats with consistent status
        // This will automatically initialize seats if needed
$seats = $seatService->getAllSeats($flight_id);
        $seats = is_array($seats) ? array_filter($seats, function($s) { return is_array($s); }) : [];
        $seat_stats = $seatService->getSeatStatistics($flight_id);
    }

    $seatService->disconnect();
    $db->disconnect();
} catch (Exception $e) {
    $error = "Error loading seat selection: " . $e->getMessage();
}

// If there's an error, redirect back
if ($error) {
    header('location:book_flight.php?error=' . urlencode($error));
    exit;
}

// Handle POST request for seat selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_seat = isset($_POST['selected_seat']) ? trim($_POST['selected_seat']) : null;

    if (!$selected_seat) {
        header('location:seat_selection.php?flight_id=' . $flight_id . '&error=' . urlencode('Please select a seat.'));
        exit;
    }

    try {
        $seatService = new SeatService();
        $db = new DbSecure();

        // Verify booking still exists and is in correct status
        $sql = "SELECT pd.*, ub.p_pnr FROM passenger_details pd
                INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                WHERE ub.uid = :uid AND pd.p_fid = :flight_id AND pd.p_status IN ('Pending Seat Selection', 'Pending Payment')
                LIMIT 1";
        $current_booking = $db->fetchOne($sql, [':uid' => $uid, ':flight_id' => $flight_id]);
        
        if (!$current_booking) {
            throw new Exception("Your booking is no longer valid. Please book a new flight.");
        }

        // Step 1: Convert seat number to seat_id
        $sql = "SELECT seat_id FROM seats WHERE flight_id = :flight_id AND seat_number = :seat_number LIMIT 1";
        $seat = $db->fetchOne($sql, [':flight_id' => $flight_id, ':seat_number' => $selected_seat]);

        if (!$seat) {
            throw new Exception("Selected seat not found. Please refresh the page and try again.");
        }

        $seat_id = $seat['seat_id'];


        $reservation = $seatService->reserveSeat($uid, $flight_id, $seat_id, $current_booking['p_pnr']);

        if (!$reservation || !is_array($reservation) || empty($reservation['success'])) {
            throw new Exception("Seat reservation failed. The seat may have been booked by someone else.");
        }

        // Log seat selection
        $db->logAudit($uid, 'PASSENGER', "Selected seat {$selected_seat} for PNR {$current_booking['p_pnr']} on flight {$flight['flight_number']}");

        $seatService->disconnect();
        $db->disconnect();

        // Step 3: Store booking data in session for payment processing
        // This is the ONLY place we store seat data in session
        // Payment page will re-validate before using it
        $_SESSION['booking_data'] = [
            'flight_id' => $flight_id,
            'seat_id' => $seat_id,
            'booking_id' => $reservation['booking_id'],
            'selected_seat' => $selected_seat,
            'pnr' => $current_booking['p_pnr'],
            'flight' => $flight,
            'booking' => $current_booking,
            'class' => $_SESSION['search_params']['class'] ?? 'Economy',
            'timestamp' => time()  // Track when reservation was made
        ];

        // Step 4: Redirect to payment
        // Booking data is stored in session - no PNR parameter needed
        header('location:payment.php');
        exit;

    } catch (Exception $e) {
        error_log("Seat selection error: " . $e->getMessage());
        
        // Provide user-friendly error messages for specific issues
        $errorMsg = $e->getMessage();
        if (strpos($errorMsg, 'Duplicate entry') !== false) {
            // This shouldn't happen with the new logic, but just in case
            $errorMsg = "Your previous seat selection is still active. Please refresh the page and try again.";
        } else {
            // Use the original error message
            $errorMsg = $errorMsg ?: "An error occurred during seat selection. Please try again.";
        }
        
        header('location:seat_selection.php?flight_id=' . $flight_id . '&error=' . urlencode($errorMsg));
        exit;
    }
}

// Get the selected class for auto-filtering
$selectedClass = isset($_SESSION['search_params']['class']) ? strtoupper($_SESSION['search_params']['class']) : 'all';
// Map common class names to database values
if ($selectedClass === 'FIRST CLASS') {
    $selectedClass = 'FIRST';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <title>Seat Selection - FlightMatrix Aviation</title>
    <style>
        /* =====================================================
           PROFESSIONAL SEAT SELECTION STYLING
        ===================================================== */

        :root {
            --primary-blue: #0a3d62;
            --secondary-blue: #1e5f8a;
            --accent-blue: #3498db;
            --kenya-cyan: #00d9ff;
            --light-bg: #f4f7fb;
            --white: #ffffff;
            --text-dark: #2c3e50;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --card-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        body {
            position: relative;
            background: var(--light-bg) !important;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
        }

        /* Background image with controlled visibility */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                linear-gradient(
                    rgba(10, 61, 98, 0.25),   
                    rgba(30, 95, 138, 0.25)
                ),
                url('../image/ASR5.jpg') no-repeat center center/cover;
            z-index: -2;
        }

        /* Soft blur layer for readability */
        body::after {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(2px);
            z-index: -1;
        }

        /* Navigation Bar */
        .navbar {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue)) !important;
            padding: 1.2rem 2rem !important;
            box-shadow: 0 8px 32px rgba(10, 61, 98, 0.3) !important;
            backdrop-filter: blur(20px);
            border-bottom: 2px solid var(--kenya-cyan);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            letter-spacing: 0.5px;
            color: var(--white) !important;
            transition: all 0.3s ease;
        }

        .navbar-brand:hover {
            text-shadow: 0 0 20px var(--kenya-cyan);
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .nav-link:hover {
            color: var(--kenya-cyan) !important;
            border-bottom-color: var(--kenya-cyan);
            text-shadow: 0 0 10px rgba(0, 217, 255, 0.5);
        }

        /* Main Content */
        main {
            min-height: calc(100vh - 200px);
            padding: 3rem 0;
            position: relative;
            z-index: 2;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 1.5rem;
            position: relative;
            z-index: 2;
        }

        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--accent-blue), #2980b9);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .back-button:hover {
            background: linear-gradient(135deg, #2980b9, #1c5aa0);
            transform: translateX(-4px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
            color: white;
        }

        /* Alert Styling */
        .alert {
            border-radius: 12px;
            border: 1px solid;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            animation: slideDown 0.4s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.08));
            border-color: #e74c3c;
            color: #c0392b;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(46, 204, 113, 0.08));
            border-color: #27ae60;
            color: #229954;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Flight Info Card */
        .flight-info-card {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(232, 238, 245, 0.8);
            backdrop-filter: blur(10px);
            animation: fadeInScale 0.6s ease-out;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .flight-info-card h3 {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 1.5rem;
            letter-spacing: -0.5px;
        }

        .flight-info-card i {
            color: var(--kenya-cyan);
            margin-right: 0.8rem;
        }

        .flight-info-card .col-md-3 {
            padding: 1rem;
            border-right: 1px solid rgba(232, 238, 245, 0.5);
        }

        .flight-info-card .col-md-3:last-child {
            border-right: none;
        }

        .flight-info-card strong {
            color: var(--secondary-blue);
            font-weight: 700;
            display: block;
            margin-bottom: 0.5rem;
        }

        /* Seat Selection Container */
        .seat-selection-container {
            background: var(--white);
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(232, 238, 245, 0.8);
            backdrop-filter: blur(10px);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .seat-selection-container h4 {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 2rem !important;
            letter-spacing: 0.5px;
        }

        /* Seat Filter Section */
        .seat-filter-section {
            background: linear-gradient(135deg, rgba(10, 61, 98, 0.05), rgba(0, 217, 255, 0.03));
            border: 1px solid rgba(0, 217, 255, 0.2);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group label {
            font-weight: 700;
            color: var(--primary-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .filter-group label i {
            color: var(--kenya-cyan);
        }

        .seat-class-btn {
            padding: 0.6rem 1.5rem;
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .seat-class-btn:disabled {
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            opacity: 1;
            cursor: default;
        }

        .seat-count-display {
            background: rgba(0, 217, 255, 0.15);
            border-left: 3px solid var(--kenya-cyan);
            padding: 12px 15px;
            border-radius: 6px;
            font-weight: 600;
            color: var(--primary-blue);
            font-size: 0.95rem;
        }

        /* Legend Section */
        .legend-section {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: rgba(0, 217, 255, 0.08);
            border-radius: 10px;
        }

        .legend {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .legend-seat {
            width: 40px;
            height: 40px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.9rem;
        }

        .legend-available {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .legend-selected {
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            color: white;
        }

        .legend-occupied {
            background: #bdc3c7;
            color: #7f8c8d;
        }

        /* Aircraft Container */
        .aircraft-container {
            text-align: center;
            margin-bottom: 2rem;
        }

        .aircraft {
            background: linear-gradient(135deg, rgba(10, 61, 98, 0.08), rgba(0, 217, 255, 0.05));
            border: 2px solid rgba(0, 217, 255, 0.3);
            border-radius: 15px;
            padding: 2rem;
        }

        .aircraft-header {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0, 217, 255, 0.3);
        }

        .aircraft-header i {
            color: var(--kenya-cyan);
            margin-right: 0.8rem;
        }

        /* Seat Rows */
        .seat-rows {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .seat-row {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            animation: fadeIn 0.5s ease-out backwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .row-number {
            width: 40px;
            font-weight: 700;
            color: var(--primary-blue);
            font-size: 0.9rem;
            text-align: center;
        }

        .seat-group-left,
        .seat-group-right {
            display: flex;
            gap: 0.8rem;
        }

        .aisle-gap {
            width: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #bdc3c7;
            font-weight: 700;
        }

        /* Seat Styling */
        .seat {
            width: 45px;
            height: 45px;
            padding: 0;
            border: 2px solid;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.75rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .seat.available {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border-color: #27ae60;
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
        }

        .seat.available:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(46, 204, 113, 0.5);
        }

        .seat.available:active {
            transform: scale(0.98);
        }

        /* Seat Status and Type Combination Styling */
        
        /* ===== AVAILABLE SEATS ===== */
        /* Window Available */
        .seat[data-type="window"].available {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-color: #c0392b;
            border-width: 2px;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
            color: white;
            font-weight: 700;
            position: relative;
        }

        .seat[data-type="window"].available:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 18px rgba(231, 76, 60, 0.7), inset 0 0 8px rgba(255, 255, 255, 0.2);
            border-color: #a93226;
        }

        /* Aisle Available */
        .seat[data-type="aisle"].available {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            border-color: #e67e22;
            border-width: 2px;
            box-shadow: 0 4px 12px rgba(243, 156, 18, 0.4);
            color: white;
            font-weight: 700;
            position: relative;
        }

        .seat[data-type="aisle"].available:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 18px rgba(243, 156, 18, 0.7), inset 0 0 8px rgba(255, 255, 255, 0.2);
            border-color: #d35400;
        }

        /* Middle Available */
        .seat[data-type="middle"].available {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            border-color: #8e44ad;
            border-width: 2px;
            box-shadow: 0 4px 12px rgba(155, 89, 182, 0.4);
            color: white;
            font-weight: 700;
            position: relative;
        }

        .seat[data-type="middle"].available:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 18px rgba(155, 89, 182, 0.7), inset 0 0 8px rgba(255, 255, 255, 0.2);
            border-color: #7d3c98;
        }

        /* ===== SELECTED SEATS ===== */
        /* Window Selected */
        .seat[data-type="window"].selected {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-color: #fff;
            border-width: 3px;
            box-shadow: 0 0 0 2px #c0392b, 0 6px 20px rgba(192, 57, 43, 0.6), inset 0 0 10px rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 800;
            position: relative;
            content: "✓";
        }

        .seat[data-type="window"].selected::after {
            content: "✓";
            position: absolute;
            top: -8px;
            right: -8px;
            background: #27ae60;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 900;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(39, 174, 96, 0.5);
        }

        /* Aisle Selected */
        .seat[data-type="aisle"].selected {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            border-color: #fff;
            border-width: 3px;
            box-shadow: 0 0 0 2px #e67e22, 0 6px 20px rgba(230, 126, 34, 0.6), inset 0 0 10px rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 800;
            position: relative;
        }

        .seat[data-type="aisle"].selected::after {
            content: "✓";
            position: absolute;
            top: -8px;
            right: -8px;
            background: #27ae60;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 900;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(39, 174, 96, 0.5);
        }

        /* Middle Selected */
        .seat[data-type="middle"].selected {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            border-color: #fff;
            border-width: 3px;
            box-shadow: 0 0 0 2px #8e44ad, 0 6px 20px rgba(142, 68, 173, 0.6), inset 0 0 10px rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 800;
            position: relative;
        }

        .seat[data-type="middle"].selected::after {
            content: "✓";
            position: absolute;
            top: -8px;
            right: -8px;
            background: #27ae60;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 900;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(39, 174, 96, 0.5);
        }

        /* ===== BOOKED/OCCUPIED SEATS ===== */
        /* Window Booked */
        .seat[data-type="window"].occupied,
        .seat[data-type="window"].blocked {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            background-image: 
                repeating-linear-gradient(45deg, 
                    transparent, 
                    transparent 8px, 
                    rgba(0, 0, 0, 0.2) 8px, 
                    rgba(0, 0, 0, 0.2) 16px),
                linear-gradient(135deg, #e74c3c, #c0392b);
            border-color: #c0392b;
            border-width: 2px;
            color: rgba(0, 0, 0, 0.5);
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .seat[data-type="window"].occupied::after,
        .seat[data-type="window"].blocked::after {
            content: "✕";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: 900;
            font-size: 1.1em;
            color: rgba(0, 0, 0, 0.6);
        }

        /* Aisle Booked */
        .seat[data-type="aisle"].occupied,
        .seat[data-type="aisle"].blocked {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            background-image: 
                repeating-linear-gradient(45deg, 
                    transparent, 
                    transparent 8px, 
                    rgba(0, 0, 0, 0.2) 8px, 
                    rgba(0, 0, 0, 0.2) 16px),
                linear-gradient(135deg, #f39c12, #e67e22);
            border-color: #e67e22;
            border-width: 2px;
            color: rgba(0, 0, 0, 0.5);
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .seat[data-type="aisle"].occupied::after,
        .seat[data-type="aisle"].blocked::after {
            content: "✕";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: 900;
            font-size: 1.1em;
            color: rgba(0, 0, 0, 0.6);
        }

        /* Middle Booked */
        .seat[data-type="middle"].occupied,
        .seat[data-type="middle"].blocked {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            background-image: 
                repeating-linear-gradient(45deg, 
                    transparent, 
                    transparent 8px, 
                    rgba(0, 0, 0, 0.2) 8px, 
                    rgba(0, 0, 0, 0.2) 16px),
                linear-gradient(135deg, #9b59b6, #8e44ad);
            border-color: #8e44ad;
            border-width: 2px;
            color: rgba(0, 0, 0, 0.5);
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .seat[data-type="middle"].occupied::after,
        .seat[data-type="middle"].blocked::after {
            content: "✕";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: 900;
            font-size: 1.1em;
            color: rgba(0, 0, 0, 0.6);
        }

        /* Seat Form */
        #seatForm {
            margin-bottom: 2rem;
        }

        .seat-form-button {
            width: 100%;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, var(--kenya-cyan), #2ecc71);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1.05rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(0, 217, 255, 0.3);
            margin-top: 2rem;
        }

        .seat-form-button:hover {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 217, 255, 0.4);
        }

        .seat-form-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .seat {
                width: 40px;
                height: 40px;
                font-size: 0.7rem;
            }

            .seat-row {
                gap: 0.7rem;
            }

            .legend {
                gap: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .flight-info-card {
                padding: 1.5rem;
            }

            .flight-info-card .col-md-3 {
                border-right: none;
                border-bottom: 1px solid rgba(232, 238, 245, 0.5);
                padding: 1rem 0;
            }

            .flight-info-card .col-md-3:last-child {
                border-bottom: none;
            }

            .seat-selection-container {
                padding: 1.5rem;
            }

            .seat {
                width: 38px;
                height: 38px;
                font-size: 0.65rem;
            }

            .seat-row {
                gap: 0.6rem;
            }

            .row-number {
                width: 35px;
                font-size: 0.8rem;
            }

            .legend {
                gap: 1rem;
                flex-direction: column;
            }

            .legend-item {
                justify-content: center;
            }
            
            .legend-item small {
                display: block !important;
            }
        }

        @media (max-width: 576px) {
            main {
                padding: 1.5rem 0;
            }

            .flight-info-card h3 {
                font-size: 1.2rem;
            }

            .seat-selection-container h4 {
                font-size: 1.1rem;
            }

            .seat {
                width: 35px;
                height: 35px;
                font-size: 0.6rem;
            }

            .seat-row {
                gap: 0.5rem;
            }

            .row-number {
                width: 30px;
                font-size: 0.75rem;
            }

            .filter-group {
                flex-direction: column;
                align-items: flex-start;
            }

            .legend-item {
                font-size: 0.9rem;
            }

            .legend-seat {
                width: 35px;
                height: 35px;
                font-size: 0.8rem;
            }
        }

        /* Button Styling - Proceed to Payment */
        .btn-confirm {
            padding: 1rem 2rem;
            background: linear-gradient(135deg, var(--kenya-cyan), #2ecc71);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 800;
            font-size: 1.05rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(0, 217, 255, 0.3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .btn-confirm:hover:not(:disabled) {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(0, 217, 255, 0.4);
        }

        .btn-confirm:active:not(:disabled) {
            transform: translateY(-1px);
        }

        .btn-confirm:disabled {
            background: linear-gradient(135deg, #bdc3c7, #95a5a6);
            cursor: not-allowed;
            opacity: 0.6;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn-confirm i {
            font-size: 1.2rem;
        }

        .booking-status-message {
            margin-top: 1rem;
            color: var(--kenya-cyan);
            font-weight: 600;
            font-size: 0.95rem;
            animation: slideDown 0.4s ease;
        }

        /* Accessibility */
        .seat:focus,
        .seat-form-button:focus,
        .btn-confirm:focus {
            outline: 2px solid var(--kenya-cyan);
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="Userpage.html">✈ FlightMatrix Aviation</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item"><a class="nav-link" href="Userpage.html">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="book_flight.php">Book Flight</a></li>
                <li class="nav-item"><a class="nav-link" href="my_tickets.php">My Tickets</a></li>
                <li class="nav-item"><a class="nav-link" href="bookings1.php">Completed Bookings</a></li>
                <li class="nav-item"><a class="nav-link" href="rprofile.php">Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <main>
        <div style="margin-bottom: 100px;">
            <!-- Display Error Messages -->
            <?php if ($error): ?>
                <div class="container mt-3">
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <strong>Error:</strong> <?php echo $error; ?>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Display Success Messages -->
            <?php if ($success): ?>
                <div class="container mt-3">
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <strong>Success:</strong> <?php echo $success; ?>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="container">
                <a href="search_results.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Results
                </a>
                
                <div class="flight-info-card">
                    <h3 class="text-center">
                        <i class="fas fa-plane"></i> <?php echo htmlspecialchars($flight['flight_number']); ?> - <?php echo htmlspecialchars($flight['airline_name']); ?>
                    </h3>
                    <div class="row text-center">
                        <div class="col-md-3">
                            <strong><i class="fas fa-map-marker-alt"></i> From:</strong><br><?php echo htmlspecialchars($flight['departure_city']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-location-dot"></i> To:</strong><br><?php echo htmlspecialchars($flight['arrival_city']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-calendar"></i> Date:</strong><br><?php echo htmlspecialchars($flight['departure_date']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-clock"></i> Time:</strong><br><?php echo htmlspecialchars($flight['departure_time']); ?> - <?php echo htmlspecialchars($flight['arrival_time']); ?>
                        </div>
                    </div>
                </div>

                <div class="seat-selection-container">
                    <h4 class="text-center">
                        <i class="fas fa-chair"></i> Select Your Preferred Seat
                    </h4>

                    <!-- Filter Section -->
                    <div class="seat-filter-section">
                        <div class="filter-group">
                            <label><i class="fas fa-crown"></i> Class:</label>
                            <div class="filter-buttons">
                                <?php
                        $classLabels = [
                            'FIRST' => 'First Class',
                            'BUSINESS' => 'Business',
                            'ECONOMY' => 'Economy'
                        ];
                        
                        $classToDisplay = $selectedClass;
                        if ($classToDisplay === 'ECONOMY') {
                            $classToDisplay = 'ECONOMY';
                        } elseif ($classToDisplay === 'BUSINESS') {
                            $classToDisplay = 'BUSINESS';
                        } elseif (strtoupper($classToDisplay) === 'FIRST CLASS' || $classToDisplay === 'FIRST') {
                            $classToDisplay = 'FIRST';
                        }
                        
                        echo '<button type="button" class="seat-class-btn active" data-class="' . $classToDisplay . '" disabled>' . $classLabels[$classToDisplay] . '</button>';
                        ?>
                    </div>
                </div>
                <div style="background: rgba(0, 217, 255, 0.1); padding: 10px; border-radius: 6px; margin-top: 10px; border-left: 3px solid #00D9FF; color: #b0b0b0; font-size: 0.9em;">
                    <i class="fas fa-info-circle"></i> You have booked a <strong><?php echo $classLabels[$classToDisplay]; ?></strong> ticket. Only seats in your class are available for selection.
                </div>

                
                <hr style="margin: 1.5rem 0; border: none; height: 1px; background: rgba(0, 217, 255, 0.2);">
                
                <div style="font-weight: 700; color: var(--primary-blue); margin-bottom: 1rem; font-size: 1rem;">
                    <i class="fas fa-chair"></i> Seat Locations & Status
                </div>
                
                <div class="legend" style="gap: 1.5rem;">
                    <div class="legend-item" style="flex-direction: column; align-items: center; text-align: center;">
                        <div style="display: flex; gap: 0.5rem; margin-bottom: 0.8rem;">
                            <div class="legend-seat" style="background: linear-gradient(135deg, #e74c3c, #c0392b); border: 2px solid #c0392b; color: white; font-weight: 700;">A</div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #e74c3c, #c0392b); border: 3px solid #fff; box-shadow: 0 0 0 2px #c0392b; color: white; font-weight: 800; position: relative;">A<span style="position: absolute; top: -12px; right: -12px; background: #27ae60; color: white; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 900; border: 1px solid white;">✓</span></div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #e74c3c, #c0392b); background-image: repeating-linear-gradient(45deg, transparent, transparent 4px, rgba(0,0,0,0.2) 4px, rgba(0,0,0,0.2) 8px), linear-gradient(135deg, #e74c3c, #c0392b); border: 2px solid #c0392b; color: rgba(0,0,0,0.5); opacity: 0.65; font-weight: 600;">✕</div>
                        </div>
                        <span style="font-weight: 600;">Window Seat<br><small style="font-size: 0.85em; color: #7f8c8d;">(Better view)</small></span>
                    </div>
                    
                    <div class="legend-item" style="flex-direction: column; align-items: center; text-align: center;">
                        <div style="display: flex; gap: 0.5rem; margin-bottom: 0.8rem;">
                            <div class="legend-seat" style="background: linear-gradient(135deg, #f39c12, #e67e22); border: 2px solid #e67e22; color: white; font-weight: 700;">A</div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #f39c12, #e67e22); border: 3px solid #fff; box-shadow: 0 0 0 2px #e67e22; color: white; font-weight: 800; position: relative;">A<span style="position: absolute; top: -12px; right: -12px; background: #27ae60; color: white; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 900; border: 1px solid white;">✓</span></div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #f39c12, #e67e22); background-image: repeating-linear-gradient(45deg, transparent, transparent 4px, rgba(0,0,0,0.2) 4px, rgba(0,0,0,0.2) 8px), linear-gradient(135deg, #f39c12, #e67e22); border: 2px solid #e67e22; color: rgba(0,0,0,0.5); opacity: 0.65; font-weight: 600;">✕</div>
                        </div>
                        <span style="font-weight: 600;">Aisle Seat<br><small style="font-size: 0.85em; color: #7f8c8d;">(Easy access)</small></span>
                    </div>
                    
                    <div class="legend-item" style="flex-direction: column; align-items: center; text-align: center;">
                        <div style="display: flex; gap: 0.5rem; margin-bottom: 0.8rem;">
                            <div class="legend-seat" style="background: linear-gradient(135deg, #9b59b6, #8e44ad); border: 2px solid #8e44ad; color: white; font-weight: 700;">A</div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #9b59b6, #8e44ad); border: 3px solid #fff; box-shadow: 0 0 0 2px #8e44ad; color: white; font-weight: 800; position: relative;">A<span style="position: absolute; top: -12px; right: -12px; background: #27ae60; color: white; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 900; border: 1px solid white;">✓</span></div>
                            <div class="legend-seat" style="background: linear-gradient(135deg, #9b59b6, #8e44ad); background-image: repeating-linear-gradient(45deg, transparent, transparent 4px, rgba(0,0,0,0.2) 4px, rgba(0,0,0,0.2) 8px), linear-gradient(135deg, #9b59b6, #8e44ad); border: 2px solid #8e44ad; color: rgba(0,0,0,0.5); opacity: 0.65; font-weight: 600;">✕</div>
                        </div>
                        <span style="font-weight: 600;">Middle Seat<br><small style="font-size: 0.85em; color: #7f8c8d;">(Budget friendly)</small></span>
                    </div>
                </div>
                
                <div style="margin-top: 1rem; font-size: 0.9em; color: #7f8c8d; text-align: center;">
                    <strong style="color: var(--primary-blue);">Status</strong>: Available (full color) • Selected (white border + ✓) • Booked (diagonal stripe + ✕)
                </div>
            </div>

            <!-- Aircraft Seat Map -->
            <div class="aircraft-container">
                <div class="aircraft">
                    <div class="aircraft-header">
                        <i class="fas fa-plane-departure"></i> Seat Map - <?php echo $classLabels[$classToDisplay]; ?>
                    </div>
                    <div style="text-align: center; font-size: 0.9em; color: #b0b0b0; margin-bottom: 12px;">
                        <?php 
                        $seatCounts = ['FIRST' => 30, 'BUSINESS' => 60, 'ECONOMY' => 210];
                        $rowInfo = [
                            'FIRST' => 'Rows 1-5',
                            'BUSINESS' => 'Rows 6-15',
                            'ECONOMY' => 'Rows 16-50'
                        ];
                        echo $seatCounts[$classToDisplay] . ' seats available • ' . $rowInfo[$classToDisplay];
                        ?>
                    </div>
                    
                    <form id="seatForm" action="seat_selection.php" method="POST">
                        <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                        <input type="hidden" name="selected_seat" id="selectedSeat" value="">

                        <div class="seat-rows" id="seatGrid">
                            <?php
                            // Helper function to determine seat type based on position
function getSeatType($seatNumber) {
                                // Extract column letter from formatted seat (e.g., "1A" -> "A", "15F" -> "F")
                                if (preg_match('/([A-F])$/', strtoupper($seatNumber), $matches)) {
                                    $colLetter = $matches[1];
                                    $colIndex = ord($colLetter) - ord('A'); // A=0, B=1, C=2, D=3, E=4, F=5
                                    
                                    // 3-3 layout: Window-Middle-Aisle | Aisle-Middle-Window
                                    // Left side: A(window), B(middle), C(aisle)
                                    // Right side: D(aisle), E(middle), F(window)
                                    if ($colIndex == 0 || $colIndex == 5) {
                                        return 'window';
                                    } elseif ($colIndex == 2 || $colIndex == 3) {
                                        return 'aisle';
                                    } else {
                                        return 'middle';
                                    }
                                }
                                // Fallback for numeric format
                                $posInRow = ((int)$seatNumber - 1) % 6;
                                if ($posInRow == 0 || $posInRow == 5) {
                                    return 'window';
                                } elseif ($posInRow == 2 || $posInRow == 3) {
                                    return 'aisle';
                                } else {
                                    return 'middle';
                                }
                            }

                            // Helper function to format seat number from database format to airline format
                            // Database now stores formatted names (1A, 2B, etc.) directly
                            function formatSeatNumber($seatNumber) {
                                // If already formatted (contains letters), return as-is
                                if (preg_match('/[A-Za-z]/', $seatNumber)) {
                                    return strtoupper($seatNumber);
                                }
                                // Handle numeric format for backward compatibility
                                $seatNum = (int)$seatNumber;
                                $rowNum = ceil($seatNum / 6);
                                $posInRow = (($seatNum - 1) % 6);
                                $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                                return $rowNum . $letters[$posInRow];
                            }

                            // Helper function to get seat class from seat number (works with formatted names like 1A, 2B)
                            function getSeatClass($seatNum) {
                                $seatNum = $seatNum ?? '';
                                // Extract row number from formatted seat (e.g., "1A" -> 1)
                                if (preg_match('/^(\d+)/', $seatNum, $matches)) {
                                    $rowNum = (int)$matches[1];
                                } else {
                                    // Fallback to numeric conversion
                                    $rowNum = (int)$seatNum;
                                }
                                
                                // Rows 1-5 = FIRST, 6-15 = BUSINESS, 16-50 = ECONOMY
                                if ($rowNum <= 5) {
                                    return 'FIRST';
                                } elseif ($rowNum <= 15) {
                                    return 'BUSINESS';
                                } else {
                                    return 'ECONOMY';
                                }
                            }

                            // Class ranges for all classes (using new row-based system: 1-50 rows)
                            $classRanges = [
                                'FIRST' => ['startRow' => 1, 'endRow' => 5],      // Rows 1-5 = 30 seats
                                'BUSINESS' => ['startRow' => 6, 'endRow' => 15],  // Rows 6-15 = 60 seats
                                'ECONOMY' => ['startRow' => 16, 'endRow' => 50]   // Rows 16-50 = 210 seats
                            ];
                            
                            $classData = $classRanges[$classToDisplay];
                            $useGeneratedSeats = false;
                            
                            // Check if we have seats from database and if they include our class
                            if (!empty($seats)) {
                                // Organize seats into rows (6 seats per row, formatted as 1A-1F, 2A-2F, etc.)
                                $rows = [];
                                
                                foreach ($seats as $seat) {
                                    if (!is_array($seat) || !isset($seat['seat_number'])) {
                                        continue;
                                    }
                                    // Extract row number from formatted seat (e.g., "1A" -> 1)
                                    if (preg_match('/^(\d+)([A-F])$/', strtoupper($seat['seat_number']), $matches)) {
                                        $rowNum = (int)$matches[1];
                                    } else {
                                        // Fallback: try numeric conversion
                                        $rowNum = (int)ceil((int)$seat['seat_number'] / 6);
                                    }
                                    
                                    if (!isset($rows[$rowNum])) {
                                        $rows[$rowNum] = [];
                                    }
                                    $rows[$rowNum][] = $seat;
                                }
                                
                                // Count seats for current class in database
                                $classSeatsCount = 0;
                                foreach ($seats as $seat) {
                                    if (!is_array($seat) || !isset($seat['seat_number'])) {
                                        continue;
                                    }
                                    // Determine class by row number (more reliable with formatted names)
                                    $calculatedClass = getSeatClass($seat['seat_number']);
                                    if ($calculatedClass === $classToDisplay) {
                                        $classSeatsCount++;
                                    }
                                }
                                
                                // If no seats found for this class, use generated seats
                                if ($classSeatsCount === 0) {
                                    $useGeneratedSeats = true;
                                }
                            } else {
                                $useGeneratedSeats = true;
                            }

                            if (!$useGeneratedSeats && !empty($seats)) {
                                // Display seats organized by row (formatted seats like 1A, 1B,... 50F)
                                $rows = [];
                                
                                // Group seats by row number
                                foreach ($seats as $seat) {
                                    // Extract row number from formatted seat (e.g., "1A" -> 1)
                                    if (preg_match('/^(\d+)([A-F])$/', strtoupper($seat['seat_number']), $matches)) {
                                        $rowNum = (int)$matches[1];
                                        if (!isset($rows[$rowNum])) {
                                            $rows[$rowNum] = [];
                                        }
                                        $rows[$rowNum][] = $seat;
                                    }
                                }
                                
                                // Display each row
                                foreach ($rows as $rowNum => $rowSeats) {
                                    // Determine seat class for this row
                                    if ($rowNum <= 5) {
                                        $rowClass = 'FIRST';
                                    } elseif ($rowNum <= 15) {
                                        $rowClass = 'BUSINESS';
                                    } else {
                                        $rowClass = 'ECONOMY';
                                    }
                                    
                                    // Skip rows that don't belong to this class
                                    if ($rowClass !== $classToDisplay) {
                                        continue;
                                    }
                                    
                                    echo '<div class="seat-row">';
                                    echo '<div class="row-number">' . $rowNum . '</div>';
                                    
                                    // Create map of seats in this row for quick lookup
                                    $seatMap = [];
                                    foreach ($rowSeats as $seat) {
                                        if (!is_array($seat) || !isset($seat['seat_number'])) {
                                            continue;
                                        }
                                        $seatMap[strtoupper($seat['seat_number'])] = $seat;
                                    }
                                    
// Left side (seats A-C)
                                    echo '<div class="seat-group-left">';
                                    for ($col = 0; $col < 3; $col++) {
                                        $colLetter = chr(65 + $col); // A=65, B=66, C=67
                                        $seatName = $rowNum . $colLetter;
                                        
                                        if (isset($seatMap[$seatName])) {
                                            $seat = $seatMap[$seatName];
                                            if ($seat['is_blocked']) {
                                                $seatClass = 'seat blocked';
                                                $status = 'Blocked';
                                            } elseif ($seat['is_booked']) {
                                                $seatClass = 'seat occupied';
                                                $status = 'Occupied';
                                            } else {
                                                $seatClass = 'seat available';
                                                $status = 'Available';
                                            }
                                            $formattedSeatNumber = formatSeatNumber($seat['seat_number']);
                                            $seatType = getSeatType($seatName);
                                            
                                            echo '<div class="' . $seatClass . '" data-seat="' . htmlspecialchars($seat['seat_number']) . '" data-type="' . $seatType . '" title="' . $status . ' ' . ucfirst($seatType) . ' seat">' . htmlspecialchars($formattedSeatNumber) . '</div>';
                                        }
                                    }
                                    echo '</div>';
                                    
                                    // Aisle divider
                                    echo '<div class="aisle-divider">║</div>';
                                    
                                    // Right side (seats D-F)
                                    echo '<div class="seat-group-right">';
                                    for ($col = 3; $col < 6; $col++) {
                                        $colLetter = chr(65 + $col); // D=68, E=69, F=70
                                        $seatName = $rowNum . $colLetter;
                                        
                                        if (isset($seatMap[$seatName])) {
                                            $seat = $seatMap[$seatName];
                                            if ($seat['is_blocked']) {
                                                $seatClass = 'seat blocked';
                                                $status = 'Blocked';
                                            } elseif ($seat['is_booked']) {
                                                $seatClass = 'seat occupied';
                                                $status = 'Occupied';
                                            } else {
                                                $seatClass = 'seat available';
                                                $status = 'Available';
                                            }
                                            $formattedSeatNumber = formatSeatNumber($seat['seat_number']);
                                            $seatType = getSeatType($seatName);
                                            
                                            echo '<div class="' . $seatClass . '" data-seat="' . htmlspecialchars($seat['seat_number']) . '" data-type="' . $seatType . '" title="' . $status . ' ' . ucfirst($seatType) . ' seat">' . htmlspecialchars($formattedSeatNumber) . '</div>';
                                        }
                                    }
                                    echo '</div>';
                                    
                                    echo '</div>';
                                }
                            } else {
                                // Fallback: Generate default seats with proper row/class filtering
                                $seatsPerRow = 6;
                                
                                // Display only rows for the selected class
                                for ($row = $classData['startRow']; $row <= $classData['endRow']; $row++) {
                                    echo '<div class="seat-row">';
                                    echo '<div class="row-number">' . $row . '</div>';
                                    
                                    echo '<div class="seat-group-left">';
                                    for ($col = 0; $col < 3; $col++) {
                                        $colLetter = chr(65 + $col); // A=65, B=66, C=67
                                        $formattedSeatNum = $row . $colLetter;
                                        
                                        // Check if this seat is booked or blocked in database
                                        $isBooked = false;
                                        $isBlocked = false;
                                        if (!empty($seats)) {
                                            foreach ($seats as $dbSeat) {
                                                if (!is_array($dbSeat) || !isset($dbSeat['seat_number'])) {
                                                    continue;
                                                }
                                                if (strtoupper($dbSeat['seat_number']) === $formattedSeatNum) {
                                                    if ($dbSeat['is_booked']) {
                                                        $isBooked = true;
                                                    }
                                                    if ($dbSeat['is_blocked']) {
                                                        $isBlocked = true;
                                                    }
                                                    break;
                                                }
                                            }
                                        }
                                        
                                        if ($isBlocked) {
                                            $seatClass = 'seat blocked';
                                        } elseif ($isBooked) {
                                            $seatClass = 'seat occupied';
                                        } else {
                                            $seatClass = 'seat available';
                                        }
                                        $seatType = getSeatType($formattedSeatNum);
                                        echo '<div class="' . $seatClass . '" data-seat="' . $formattedSeatNum . '" data-type="' . $seatType . '" title="' . ($isBlocked ? 'Blocked' : ($isBooked ? 'Occupied' : 'Available')) . ' ' . ucfirst($seatType) . ' seat">' . $formattedSeatNum . '</div>';
                                    }
                                    echo '</div>';
                                    
                                    echo '<div class="aisle-divider">║</div>';
                                    
                                    echo '<div class="seat-group-right">';
                                    for ($col = 3; $col < 6; $col++) {
                                        $colLetter = chr(65 + $col); // D=68, E=69, F=70
                                        $formattedSeatNum = $row . $colLetter;
                                        
                                        // Check if this seat is booked or blocked in database
                                        $isBooked = false;
                                        $isBlocked = false;
                                        if (!empty($seats)) {
                                            foreach ($seats as $dbSeat) {
                                                if (!is_array($dbSeat) || !isset($dbSeat['seat_number'])) {
                                                    continue;
                                                }
                                                if (strtoupper($dbSeat['seat_number']) === $formattedSeatNum) {
                                                    if ($dbSeat['is_booked']) {
                                                        $isBooked = true;
                                                    }
                                                    if ($dbSeat['is_blocked']) {
                                                        $isBlocked = true;
                                                    }
                                                    break;
                                                }
                                            }
                                        }
                                        
                                        if ($isBlocked) {
                                            $seatClass = 'seat blocked';
                                        } elseif ($isBooked) {
                                            $seatClass = 'seat occupied';
                                        } else {
                                            $seatClass = 'seat available';
                                        }
                                        $seatType = getSeatType($formattedSeatNum);
                                        echo '<div class="' . $seatClass . '" data-seat="' . $formattedSeatNum . '" data-type="' . $seatType . '" title="' . ($isBlocked ? 'Blocked' : ($isBooked ? 'Occupied' : 'Available')) . ' ' . ucfirst($seatType) . ' seat">' . $formattedSeatNum . '</div>';
                                    }
                                    echo '</div>';
                                    
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>

                        <div class="seat-info-display" id="seatInfoDisplay">
                            Click on a seat to select
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn-confirm" id="confirmBtn" disabled>
                                <i class="fas fa-credit-card"></i> Proceed to Payment
                            </button>
                            <?php if (isset($booking) && is_array($booking) && isset($booking['p_status']) && $booking['p_status'] == 'Pending Payment'): ?>
                                <p class="booking-status-message">You have already selected a seat. Proceed to payment.</p>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Helper function to format seat number (database stores formatted names like 1A, 2B)
        function formatSeatNumber(seatNum) {
            // If already formatted with letters, return as-is
            if (/[A-Za-z]/.test(seatNum)) {
                return seatNum.toUpperCase();
            }
            // Handle numeric format for backward compatibility
            const seatNumber = parseInt(seatNum);
            const rowNum = Math.ceil(seatNumber / 6);
            const posInRow = (seatNumber - 1) % 6;
            const letters = ['A', 'B', 'C', 'D', 'E', 'F'];
            return rowNum + letters[posInRow];
        }

        // Helper to determine seat class by row number (seats stored as 1A, 2B, etc.)
        function determineSeatClass(seatNum) {
            // Extract row number from formatted seat (e.g., "1A" -> 1)
            const match = seatNum.toString().match(/^(\d+)/);
            const rowNum = match ? parseInt(match[1]) : parseInt(seatNum);
            // Rows 1-5 = FIRST, 6-15 = BUSINESS, 16-50 = ECONOMY
            if (rowNum <= 5) return 'FIRST';
            if (rowNum <= 15) return 'BUSINESS';
            return 'ECONOMY';
        }

        $(document).ready(function() {
            let selectedSeat = null;
            let currentClassFilter = '<?php echo $selectedClass; ?>';

            // Initialize available seats count
            updateAvailableCount();

            // Update available seats count
            function updateAvailableCount() {
                // Count seats by finding all visible, not-hidden, available seats
                let countVisible = 0;
                
                $('.seat').each(function() {
                    const $seat = $(this);
                    const seatNum = parseInt($seat.data('seat'));
                    const isHidden = $seat.hasClass('hidden');
                    const isOccupied = $seat.hasClass('occupied');
                    const seatClass = determineSeatClass(seatNum);
                    
                    // Count if it's for the current class, not hidden, and not occupied
                    if (!isHidden && !isOccupied && seatClass === currentClassFilter) {
                        countVisible++;
                    }
                });
                
                console.log('Available seats for ' + currentClassFilter + ':', countVisible);
                $('#availableCount').text(countVisible);
            }

            // Seat selection - handles formatted seat names like 1A, 2B, etc.
            $(document).on('click', '.seat:not(.occupied):not(.hidden)', function() {
                const seatNum = $(this).data('seat'); // This is now a formatted name like "1A"
                const seatClass = determineSeatClass(seatNum);
                
                // Verify seat is clickable and belongs to user's class
                if ($(this).hasClass('occupied') || $(this).hasClass('hidden')) {
                    return false;
                }
                
                if (seatClass !== currentClassFilter) {
                    alert('This seat is not available in your booked class.');
                    return false;
                }

                // Remove previous selection
                $('.seat.selected').removeClass('selected').addClass('available');

                // Select new seat
                $(this).removeClass('available').addClass('selected');
                selectedSeat = seatNum; // Store the formatted seat name
                
                // Update hidden input
                $('#selectedSeat').val(seatNum);
                let formattedSeatNumber = formatSeatNumber(seatNum);

                // Update display
                let seatInfo = '<strong style="color: #4caf50;">✓ Seat ' + formattedSeatNumber + ' selected</strong>';
                $('#seatInfoDisplay').html(seatInfo).addClass('selected');
                $('#selectedDisplay').text(formattedSeatNumber);

                // Enable confirm button
                $('#confirmBtn').prop('disabled', false);
            });

            // Prevent form submission without seat selection
            $('#seatForm').submit(function(e) {
                if (!selectedSeat) {
                    e.preventDefault();
                    alert('Please select a seat before proceeding to payment.');
                    return false;
                }
            });

            // Prevent clicking occupied seats
            $(document).on('click', '.seat.occupied', function() {
                alert('This seat is already booked. Please select another seat.');
            });

            // Prevent clicking blocked seats
            $(document).on('click', '.seat.blocked', function() {
                alert('This seat is blocked by administration. Please select another seat.');
            });
        });
    </script>
</body>
</html>
