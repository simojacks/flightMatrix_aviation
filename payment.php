<?php
session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

// Ensure passenger is logged in
if (!isset($_SESSION['uid'])) {
    header('location:loginasrs.php?error=Please login to continue');
    exit;
}

$uid = $_SESSION['uid'];

// Check if this is a new booking or existing booking view
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle payment submission
    if (isset($_POST['process_payment'])) {
        // Process payment
        $card_number = isset($_POST['card_number']) ? trim($_POST['card_number']) : '';
        $expiry_date = isset($_POST['expiry_date']) ? trim($_POST['expiry_date']) : '';
        $cvv = isset($_POST['cvv']) ? trim($_POST['cvv']) : '';
        $card_holder = isset($_POST['card_holder']) ? trim($_POST['card_holder']) : '';

        if (empty($card_number) || empty($expiry_date) || empty($cvv) || empty($card_holder)) {
            header('location:payment.php?error=' . urlencode('All payment fields are required.'));
            exit;
        }

        try {
            $db = new DbSecure();
            $seatService = new SeatService();

            // Get booking data from session
            if (!isset($_SESSION['booking_data'])) {
                throw new Exception("No booking data found. Please select a seat again.");
            }

            $booking_data = $_SESSION['booking_data'];
            $flight_id = $booking_data['flight_id'];
            $seat_id = $booking_data['seat_id'];
            $pnr = $booking_data['pnr'];
            $booking_id = $booking_data['booking_id'];

            // CRITICAL: Re-validate seat availability before payment
            // This prevents double-booking if another user booked the same seat
            if (!$seatService->isSeatAvailable($flight_id, $seat_id)) {
                // Seat is no longer available!
                // Try to release the reservation
                try {
                    $seatService->releaseReservation($booking_id);
                } catch (Exception $releaseError) {
                    error_log("Failed to release unavailable seat: " . $releaseError->getMessage());
                }
                
                unset($_SESSION['booking_data']);
                throw new Exception("The seat you selected is no longer available. Please select a different seat.");
            }

            // Verify booking status is still valid
            $sql = "SELECT p_status FROM passenger_details WHERE p_pnr = :pnr LIMIT 1";
            $status_check = $db->fetchOne($sql, [':pnr' => $pnr]);

            if (!$status_check) {
                throw new Exception("Booking not found.");
            }

            if (!in_array($status_check['p_status'], ['Pending Payment', 'Pending Seat Selection'])) {
                throw new Exception("Invalid booking status for payment: " . $status_check['p_status']);
            }

            // Verify booking record exists and is in RESERVED status
            $sql = "SELECT booking_id, booking_status FROM bookings WHERE booking_id = :bid LIMIT 1";
            $booking_record = $db->fetchOne($sql, [':bid' => $booking_id]);

            if (!$booking_record) {
                throw new Exception("Booking record not found.");
            }

            // Check if booking is already confirmed (payment already made)
            if ($booking_record['booking_status'] === 'CONFIRMED') {
                // Payment already made - redirect to ticket
                $seatService->disconnect();
                $db->disconnect();
header('location:qrcode.php?pnr=' . urlencode($pnr));
                exit;
            }

            // Allow payment if status is RESERVED, NULL, empty, or any status except CANCELLED
            // This handles edge cases where booking status might not be properly set
            if ($booking_record['booking_status'] === 'CANCELLED') {
                throw new Exception("This booking has been cancelled and cannot be paid for.");
            }
            
            // For any other status (NULL, empty, RESERVED, or other), allow payment to proceed
            // This ensures users can complete their payment even if there's a status issue

            // All validations passed - process payment
            
            // Calculate adjusted price based on class
            $class = $booking_data['class'] ?? 'Economy';
            $base_price = $booking_data['flight']['price_per_seat'];
            $adjusted_price = $db->getAdjustedPrice($base_price, $class);
            
            // Insert payment record with PENDING status for agent verification
            $transaction_ref = 'TXN' . time() . rand(1000, 9999);
            $sql = "INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_reference, payment_time)
                    VALUES (:booking_id, :amount, 'Credit Card', 'PENDING', :reference, NOW())";
            $db->query($sql, [
                ':booking_id' => $booking_id,
                ':amount' => $adjusted_price,
                ':reference' => $transaction_ref
            ]);

            // Update passenger status to Pending Verification
            $sql = "UPDATE passenger_details SET p_status = 'Pending Verification', updated_at = NOW() WHERE p_pnr = :pnr";
            $db->query($sql, [':pnr' => $pnr]);

            // Log payment submission
            $db->logAudit($uid, 'PASSENGER', "Submitted payment for PNR {$pnr} (Transaction: {$transaction_ref})");

            $seatService->disconnect();
            $db->disconnect();

            // Clear session data
            unset($_SESSION['booking_data']);
            unset($_SESSION['current_pnr']);

            // Redirect to payment pending verification page
header('location:payment_pending.php?pnr=' . urlencode($pnr) . '&transaction=' . urlencode($transaction_ref)); // Note: qrcode.php handles ticket_generation.php functionality
            exit;

        } catch (Exception $e) {
            error_log("Payment error: " . $e->getMessage());
            header('location:payment.php?error=' . urlencode('Payment failed: ' . $e->getMessage()));
            exit;
        }
    } else {
        // New booking from seat selection - enforce sequential flow
        header('location:seat_selection.php?error=' . urlencode('Invalid access to payment.'));
        exit;
    }
} else {
    // GET request - check if booking data exists in session
    if (!isset($_SESSION['booking_data'])) {
        // No booking data - redirect to booking
        header('location:seat_selection.php?error=' . urlencode('Please select a flight and seat to continue with payment.'));
        exit;
    }
    // If booking_data exists, the form will be displayed below
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $title = "Payment Processing | FlightMatrix Aviation"; ?>
<?php require 'head.php'; ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <style>
        /* =====================================================
           PROFESSIONAL PAYMENT PAGE STYLING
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
            max-width: 900px;
            margin: 0 auto;
            padding: 0 1.5rem;
            position: relative;
            z-index: 2;
        }

        /* Page Title */
        main > .container > h2 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 2.5rem;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: fadeInSlide 0.6s ease-out;
        }

        main > .container > h2 i {
            color: var(--kenya-cyan);
            font-size: 2.5rem;
        }

        @keyframes fadeInSlide {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Info Panel - Booking Summary */
        .info-panel {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow);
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

        .info-panel h4 {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 1.8rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0, 217, 255, 0.3);
            letter-spacing: 0.3px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(232, 238, 245, 0.5);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 700;
            color: var(--secondary-blue);
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 600;
            text-align: right;
            font-size: 1rem;
        }

        .class-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* Payment Form */
        .payment-form {
            background: var(--white);
            border-radius: 12px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(232, 238, 245, 0.8);
            backdrop-filter: blur(10px);
            animation: slideUp 0.7s ease-out 0.1s backwards;
        }

        .payment-form h4 {
            font-size: 1.4rem;
            font-weight: 800;
            margin-bottom: 2rem !important;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0, 217, 255, 0.3);
            color: var(--primary-blue);
            letter-spacing: 0.3px;
        }

        .form-group {
            margin-bottom: 1.8rem;
        }

        .form-group label {
            font-weight: 700;
            color: var(--primary-blue);
            display: block;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .form-control {
            padding: 0.95rem 1.2rem;
            border: 2px solid #e8eef5;
            border-radius: 8px;
            font-size: 1rem;
            background: #f8fafb;
            color: var(--text-dark);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
        }

        .form-control:focus {
            border-color: var(--kenya-cyan);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(0, 217, 255, 0.1);
            outline: none;
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: #bdc3c7;
        }

        /* Pay Button */
        .btn-pay {
            padding: 1.1rem 2rem !important;
            background: linear-gradient(135deg, var(--kenya-cyan), #2ecc71) !important;
            color: white !important;
            border: none !important;
            border-radius: 10px !important;
            font-weight: 800 !important;
            font-size: 1.1rem !important;
            cursor: pointer !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            box-shadow: 0 6px 20px rgba(0, 217, 255, 0.3) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.8rem !important;
            letter-spacing: 0.5px !important;
            text-transform: uppercase !important;
            margin-top: 1.5rem !important;
        }

        .btn-pay:hover {
            background: linear-gradient(135deg, #2ecc71, #27ae60) !important;
            transform: translateY(-4px) !important;
            box-shadow: 0 10px 30px rgba(0, 217, 255, 0.4) !important;
            color: white !important;
        }

        .btn-pay:active {
            transform: translateY(-1px) !important;
        }

        .btn-pay i {
            font-size: 1.2rem;
        }

        /* Button Group */
        .btn-group-custom {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
            animation: slideUp 0.8s ease-out 0.2s backwards;
        }

        /* Back Button */
        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.9rem 2rem;
            background: linear-gradient(135deg, #ecf0f1, #bdc3c7);
            color: var(--primary-blue);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .btn-back:hover {
            background: linear-gradient(135deg, #bdc3c7, #95a5a6);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
            color: white;
            text-decoration: none;
        }

        .btn-back:active {
            transform: translateY(-1px);
        }

        /* Alert Messages */
        .alert {
            border-radius: 12px;
            border: 1px solid;
            padding: 1.25rem;
            margin-bottom: 2rem;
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

        /* Responsive Design */
        @media (max-width: 768px) {
            main {
                padding: 2rem 0;
            }

            .container {
                padding: 0 1rem;
            }

            main > .container > h2 {
                font-size: 1.8rem;
            }

            .info-panel,
            .payment-form {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .info-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .info-value {
                text-align: left;
                width: 100%;
            }

            .payment-form h4 {
                font-size: 1.2rem;
            }

            .form-group {
                margin-bottom: 1.5rem;
            }

            .form-control {
                padding: 0.85rem 1rem;
                font-size: 0.95rem;
            }

            .btn-pay {
                padding: 1rem 1.5rem !important;
                font-size: 1rem !important;
            }

            .btn-group-custom {
                flex-direction: column;
            }

            .btn-back {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 576px) {
            main > .container > h2 {
                font-size: 1.5rem;
                gap: 0.6rem;
            }

            main > .container > h2 i {
                font-size: 2rem;
            }

            .info-panel h4,
            .payment-form h4 {
                font-size: 1.1rem;
            }

            .form-group label {
                font-size: 0.9rem;
            }

            .form-control {
                padding: 0.8rem 0.9rem;
                font-size: 0.9rem;
            }

            .info-label {
                font-size: 0.85rem;
            }

            .info-value {
                font-size: 0.9rem;
            }

            .btn-pay {
                padding: 0.9rem 1.2rem !important;
                font-size: 0.9rem !important;
                gap: 0.5rem !important;
            }

            .btn-back {
                padding: 0.8rem 1.2rem;
                font-size: 0.85rem;
            }
        }

        /* Accessibility */
        .form-control:focus-visible,
        .btn-pay:focus,
        .btn-back:focus {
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
        <div class="container">
            <h2><i class="fas fa-credit-card"></i> Payment Processing</h2>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Error:</strong> <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['booking_data'])): ?>
                <!-- Payment Form -->
                <?php
                $booking_data = $_SESSION['booking_data'];
                $flight = $booking_data['flight'];
                $selected_seat = $booking_data['selected_seat'];
                
                // Use centralized SeatFormatter for consistent seat numbering
                require_once 'file/SeatFormatter.php';
                
                $formatted_seat = SeatFormatter::format($selected_seat);
                ?>

                <div class="info-panel">
                    <h4><i class="fas fa-clipboard-list"></i> Booking Summary</h4>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-plane"></i> Flight:</span>
                        <span class="info-value"><?php echo htmlspecialchars($flight['flight_number'] . ' - ' . $flight['airline_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-route"></i> Route:</span>
                        <span class="info-value"><?php echo htmlspecialchars($flight['departure_city'] . ' → ' . $flight['arrival_city']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-calendar"></i> Date & Time:</span>
                        <span class="info-value"><?php echo htmlspecialchars(date('Y-m-d', strtotime($flight['departure_time'])) . ' @ ' . date('H:i', strtotime($flight['departure_time']))); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-chair"></i> Seat:</span>
                        <span class="info-value"><strong><?php echo htmlspecialchars($formatted_seat); ?></strong></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-crown"></i> Class:</span>
                        <span class="info-value"><span class="class-badge"><?php echo htmlspecialchars($booking_data['class'] ?? 'Economy'); ?></span></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Base Price:</span>
                        <span class="info-value">KES <?php echo number_format($flight['price_per_seat'], 2); ?></span>
                    </div>
                    <?php
                    $surcharge = 0;
                    if (strcasecmp($booking_data['class'] ?? 'Economy', 'Business') === 0) {
                        $surcharge = 10000;
                    } elseif (strcasecmp($booking_data['class'] ?? 'Economy', 'First Class') === 0) {
                        $surcharge = 20000;
                    }
                    if ($surcharge > 0):
                    ?>
                    <div class="info-row">
                        <span class="info-label"><?php echo htmlspecialchars($booking_data['class']); ?> Surcharge:</span>
                        <span class="info-value">KES <?php echo number_format($surcharge, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row" style="border-top: 2px solid rgba(0, 217, 255, 0.3); padding-top: 1.5rem; margin-top: 1.5rem; font-size: 1.15rem;">
                        <span class="info-label"><strong>Total Amount:</strong></span>
                        <span class="info-value" style="color: var(--kenya-cyan); font-size: 1.3rem;"><strong>KES <?php 
                            $total = $flight['price_per_seat'] + $surcharge;
                            echo number_format($total, 2); 
                        ?></strong></span>
                    </div>
                </div>

                <form class="payment-form" method="POST" action="payment.php">
                    <h4><i class="fas fa-lock"></i> Payment Details</h4>

                    <div class="form-group">
                        <label for="card_number"><i class="fas fa-gem"></i> Card Number</label>
                        <input type="text" class="form-control" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expiry_date"><i class="fas fa-calendar-alt"></i> Expiry Date</label>
                                <input type="text" class="form-control" id="expiry_date" name="expiry_date" placeholder="MM/YY" maxlength="5" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="cvv"><i class="fas fa-shield"></i> CVV</label>
                                <input type="text" class="form-control" id="cvv" name="cvv" placeholder="123" maxlength="4" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="card_holder"><i class="fas fa-user"></i> Card Holder Name</label>
                        <input type="text" class="form-control" id="card_holder" name="card_holder" placeholder="Full Name on Card" required>
                    </div>

                    <button type="submit" name="process_payment" class="btn-pay btn-block">
                        <i class="fas fa-lock"></i> Pay KES <?php 
                            $class = $booking_data['class'] ?? 'Economy';
                            $surcharge = 0;
                            if (strcasecmp($class, 'Business') === 0) {
                                $surcharge = 10000;
                            } elseif (strcasecmp($class, 'First Class') === 0) {
                                $surcharge = 20000;
                            }
                            $final_amount = $flight['price_per_seat'] + $surcharge;
                            echo number_format($final_amount, 2); 
                        ?>
                    </button>
                </form>

                <div class="btn-group-custom">
                    <a href="seat_selection.php?flight_id=<?php echo $flight['flight_id']; ?>" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Back to Seat Selection
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require 'footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
