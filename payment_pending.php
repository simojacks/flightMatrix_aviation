<?php
session_start();
require 'file/DbSecure.php';

// Ensure passenger is logged in
if (!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}

$uid = $_SESSION['uid'];
$pnr = isset($_GET['pnr']) ? trim($_GET['pnr']) : null;
$transaction_ref = isset($_GET['transaction']) ? trim($_GET['transaction']) : null;

if (!$pnr) {
    header('location:my_tickets.php?error=' . urlencode('Invalid PNR.'));
    exit;
}

$booking = null;
$flight = null;
$payment = null;
$error = null;

require_once 'file/SeatFormatter.php';

try {
    $db = new DbSecure();

    // Get booking - check payment verification status
    $sql = "SELECT pd.*, pd.p_full_name, ub.p_pnr, p.full_name, f.flight_number, f.airline_name, 
                   f.departure_city, f.arrival_city, f.departure_time, f.aircraft_type,
                   py.payment_status, py.amount, b.booking_id, b.booking_status
            FROM passenger_details pd
            INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
            INNER JOIN passengers p ON ub.uid = p.passenger_id
            LEFT JOIN flights f ON pd.p_fid = f.flight_id
            LEFT JOIN bookings b ON pd.p_fid = b.flight_id AND b.passenger_id = :uid
            LEFT JOIN payments py ON b.booking_id = py.booking_id
            WHERE ub.uid = :uid AND ub.p_pnr = :pnr
            LIMIT 1";
    $booking = $db->fetchOne($sql, [':uid' => $uid, ':pnr' => $pnr]);

    if (!$booking) {
        $error = "Booking record not found.";
    } else {
        // If payment is VERIFIED, redirect to ticket generation
        if ($booking['payment_status'] === 'VERIFIED') {
            $db->disconnect();
            header('location:qrcode.php?pnr=' . urlencode($pnr));
            exit;
        }
        
        // If payment is not PENDING, show error
        if ($booking['payment_status'] !== 'PENDING') {
            $error = "Payment status: " . htmlspecialchars($booking['payment_status'] ?? 'Unknown');
        }
    }

    $db->disconnect();
} catch (Exception $e) {
    $error = "Error loading payment status: " . $e->getMessage();
}

if ($error) {
    header('location:my_tickets.php?error=' . urlencode($error));
    exit;
}

$formatted_seat = SeatFormatter::format($booking['p_seats']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Verification | FlightMatrix Aviation</title>
    <style>
        /* CSS Variables - Design System */
        :root {
            --primary-blue: #0a3d62;
            --secondary-blue: #1e5f8a;
            --accent-blue: #3498db;
            --kenya-cyan: #00d9ff;
            --light-bg: #f4f7fb;
            --white: #ffffff;
            --dark-gray: #2c3e50;
            --light-gray: #ecf0f1;
            --success-green: #27ae60;
            --warning-orange: #f39c12;
            --danger-red: #e74c3c;
            --transition-smooth: cubic-bezier(0.3, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-gray);
            background: fixed;
            background-image: 
                linear-gradient(135deg, rgba(10, 61, 98, 0.75) 0%, rgba(30, 95, 138, 0.65) 50%, rgba(52, 152, 219, 0.55) 100%),
                url('image/ASR5.jpg');
            background-attachment: fixed;
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(ellipse at 20% 50%, rgba(0, 217, 255, 0.1) 0%, transparent 50%),
                        radial-gradient(ellipse at 80% 80%, rgba(52, 152, 219, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        /* Navigation Bar */
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
            border-bottom: 2px solid var(--kenya-cyan);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .navbar-custom .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--white) !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            letter-spacing: 0.5px;
        }

        .navbar-custom .navbar-brand i {
            color: var(--kenya-cyan);
            margin-right: 10px;
        }

        /* Main Container */
        main {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Page Title */
        h2 {
            color: var(--white);
            font-weight: 700;
            margin-bottom: 2rem;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.6s var(--transition-smooth);
            text-align: center;
        }

        h2 i {
            color: var(--kenya-cyan);
            margin-right: 12px;
            animation: spin 3s linear infinite;
        }

        /* Status Pending Section */
        .status-pending {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            animation: fadeIn 0.8s var(--transition-smooth);
        }

        .status-pending h3 {
            color: var(--primary-blue);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .status-pending p {
            color: var(--dark-gray);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 0.8rem;
        }

        .transaction-ref {
            background: linear-gradient(135deg, var(--light-bg) 0%, var(--white) 100%);
            padding: 1rem;
            border-left: 4px solid var(--kenya-cyan);
            border-radius: 8px;
            margin: 1.5rem 0;
            font-weight: 600;
        }

        /* Progress Indicator */
        .progress-indicator {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 2.5rem 0;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            min-width: 120px;
        }

        .step-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 0.8rem;
            transition: all 0.4s var(--transition-smooth);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .step-circle.completed {
            background: linear-gradient(135deg, var(--success-green) 0%, #229954 100%);
            color: var(--white);
            animation: scaleIn 0.6s var(--transition-smooth);
        }

        .step-circle.current {
            background: linear-gradient(135deg, var(--kenya-cyan) 0%, var(--accent-blue) 100%);
            color: var(--white);
            animation: pulse 2s infinite;
        }

        .step-circle.pending {
            background: linear-gradient(135deg, var(--light-gray) 0%, #bdc3c7 100%);
            color: var(--dark-gray);
        }

        .step-label {
            color: var(--dark-gray);
            font-size: 0.95rem;
            font-weight: 600;
            text-align: center;
        }

        .progress-arrow {
            color: var(--secondary-blue);
            font-size: 1.5rem;
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        .progress-arrow.inactive {
            opacity: 0.3;
        }

        /* Info Text */
        .info-text, .auto-refresh-text {
            background: rgba(52, 152, 219, 0.1);
            border-left: 3px solid var(--accent-blue);
            padding: 0.8rem 1.2rem;
            border-radius: 6px;
            margin: 1rem 0;
            color: var(--dark-gray);
            font-size: 0.95rem;
        }

        .info-text i, .auto-refresh-text i {
            color: var(--accent-blue);
            margin-right: 8px;
        }

        /* Info Panel */
        .info-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            animation: slideUp 0.8s var(--transition-smooth) 0.2s both;
        }

        .info-panel h4 {
            color: var(--primary-blue);
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .info-panel h4 i {
            color: var(--kenya-cyan);
            margin-right: 10px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(44, 62, 80, 0.1);
            transition: background 0.3s var(--transition-smooth);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row:hover {
            background: rgba(0, 217, 255, 0.05);
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }

        .info-label {
            color: var(--secondary-blue);
            font-weight: 600;
            font-size: 0.95rem;
        }

        .info-value {
            color: var(--dark-gray);
            font-size: 0.95rem;
            text-align: right;
        }

        .info-row.total-amount {
            background: linear-gradient(135deg, rgba(0, 217, 255, 0.1) 0%, rgba(52, 152, 219, 0.1) 100%);
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            font-size: 1.1rem;
            border: 1px solid var(--kenya-cyan);
        }

        .info-row.total-amount .info-value {
            color: var(--primary-blue);
            font-size: 1.2rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            animation: slideUp 0.8s var(--transition-smooth) 0.4s both;
            justify-content: center;
        }

        .btn-check-status, .btn-back-nav, .btn-cancel-booking {
            flex: 1;
            min-width: 150px;
            padding: 0.9rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s var(--transition-smooth);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .btn-check-status {
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--kenya-cyan) 100%);
            color: var(--white);
        }

        .btn-check-status:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(52, 152, 219, 0.4);
            color: var(--white);
            text-decoration: none;
        }

        .btn-check-status:disabled {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            cursor: not-allowed;
            transform: none;
            opacity: 0.7;
        }

        .btn-back-nav {
            background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--primary-blue) 100%);
            color: var(--white);
        }

        .btn-back-nav:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(30, 95, 138, 0.4);
            color: var(--white);
            text-decoration: none;
        }

        .btn-cancel-booking {
            background: linear-gradient(135deg, var(--danger-red) 0%, #c0392b 100%);
            color: var(--white);
        }

        .btn-cancel-booking:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(231, 76, 60, 0.4);
            color: var(--white);
            text-decoration: none;
        }

        .btn-check-status i, .btn-back-nav i, .btn-cancel-booking i {
            margin-right: 8px;
        }

        /* Support Info */
        .support-info {
            display: flex;
            gap: 1.5rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            animation: slideUp 0.8s var(--transition-smooth) 0.6s both;
        }

        .support-info i {
            font-size: 2rem;
            color: var(--kenya-cyan);
            flex-shrink: 0;
        }

        .support-info p {
            color: var(--dark-gray);
            margin: 0.4rem 0;
            line-height: 1.6;
        }

        .support-info p:first-child {
            font-weight: 700;
            color: var(--primary-blue);
            font-size: 1.1rem;
        }

        .support-info p strong {
            color: var(--accent-blue);
            font-weight: 600;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.5);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 4px 15px rgba(0, 217, 255, 0.4), inset 0 0 10px rgba(0, 217, 255, 0.2);
            }
            50% {
                box-shadow: 0 4px 25px rgba(0, 217, 255, 0.6), inset 0 0 15px rgba(0, 217, 255, 0.3);
            }
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .status-pending, .info-panel, .support-info {
                padding: 1.5rem;
            }

            h2 {
                font-size: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .progress-indicator {
                gap: 0.5rem;
            }

            .progress-step {
                min-width: 90px;
            }

            .step-circle {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }

            .progress-arrow {
                font-size: 1.2rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-check-status, .btn-back-nav, .btn-cancel-booking {
                width: 100%;
                min-width: auto;
            }

            .support-info {
                flex-direction: column;
                text-align: center;
            }

            .support-info i {
                font-size: 1.5rem;
            }

            .info-row {
                flex-direction: column;
                gap: 0.5rem;
            }

            .info-label {
                margin-bottom: 0.3rem;
            }

            .info-value {
                text-align: left;
                font-weight: 600;
            }
        }

        @media (max-width: 576px) {
            .status-pending, .info-panel, .support-info {
                padding: 1rem;
                border-radius: 12px;
            }

            h2 {
                font-size: 1.3rem;
                margin-bottom: 1rem;
            }

            .step-circle {
                width: 45px;
                height: 45px;
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }

            .step-label {
                font-size: 0.8rem;
            }

            .progress-arrow {
                display: none;
            }

            .progress-indicator {
                flex-direction: column;
                gap: 0.5rem;
            }

            .btn-check-status, .btn-back-nav, .btn-cancel-booking {
                padding: 0.8rem 1rem;
                font-size: 0.85rem;
            }

            .info-panel h4 {
                font-size: 1.1rem;
            }

            main {
                padding: 1rem 0;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar-custom">
        <div class="container-fluid">
            <span class="navbar-brand">
                <i class="fas fa-plane"></i> FlightMatrix Aviation
            </span>
        </div>
    </nav>

    <main>
        <div class="container">
            <h2><i class="fas fa-hourglass-half"></i> Payment Verification Pending</h2>

            <div class="status-pending">
                <h3>Payment Under Review</h3>
                <p>Your payment has been received and is currently being verified by our agent.</p>
                <p class="transaction-ref">Transaction Reference: <strong><?php echo htmlspecialchars($transaction_ref ?? 'Processing'); ?></strong></p>
                
                <!-- Progress Indicator -->
                <div class="progress-indicator">
                    <div class="progress-step">
                        <div class="step-circle completed">✓</div>
                        <div class="step-label">Payment Submitted</div>
                    </div>
                    <div class="progress-arrow">→</div>
                    <div class="progress-step">
                        <div class="step-circle current">⧗</div>
                        <div class="step-label">Agent Verifying</div>
                    </div>
                    <div class="progress-arrow inactive">→</div>
                    <div class="progress-step">
                        <div class="step-circle pending">3</div>
                        <div class="step-label">Generate Ticket</div>
                    </div>
                </div>
                
                <p class="info-text">
                    <i class="fas fa-info-circle"></i> Estimated verification time: 5-15 minutes
                </p>
                <p class="auto-refresh-text">
                    This page will automatically refresh to check verification status.
                </p>
            </div>

            <div class="info-panel">
                <h4><i class="fas fa-plane"></i> Flight Details</h4>
                <div class="info-row">
                    <span class="info-label">Flight:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($booking['flight_number'] . ' - ' . $booking['airline_name']); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Route:</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['departure_city'] . ' → ' . $booking['arrival_city']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Departure:</span>
                    <span class="info-value"><?php echo date('Y-m-d H:i', strtotime($booking['departure_time'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Seat:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($formatted_seat); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">PNR:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($pnr); ?></strong></span>
                </div>
                <div class="info-row total-amount">
                    <span class="info-label">Amount:</span>
                    <span class="info-value"><strong>KES <?php echo $booking['amount'] ? number_format($booking['amount'], 2) : '0.00'; ?></strong></span>
                </div>
            </div>

            <div class="action-buttons">
                <button type="button" id="checkStatusBtn" class="btn-check-status">
                    <i class="fas fa-sync-alt"></i> Check Status Now
                </button>
                <a href="my_tickets.php" class="btn-back-nav">
                    <i class="fas fa-arrow-left"></i> Back to Bookings
                </a>
                <form method="POST" action="cancel_booking.php" style="display: inline;">
                    <input type="hidden" name="pnr" value="<?php echo htmlspecialchars($pnr); ?>">
                    <button type="submit" name="cancel_booking" class="btn-cancel-booking" 
                            onclick="return confirm('Are you sure you want to cancel this booking? Your seat will be released.');">
                        <i class="fas fa-times"></i> Cancel Booking
                    </button>
                </form>
            </div>

            <div class="support-info">
                <i class="fas fa-headset"></i>
                <div>
                    <p><strong>Need help?</strong></p>
                    <p>Verification typically takes 5-15 minutes. This page automatically checks every 10 seconds.</p>
                    <p>Still waiting after 30 minutes? Contact support at <strong>+254 798 027 985</strong></p>
                </div>
            </div>
        </div>
    </main>

    <?php require 'footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        // Manual check button click handler
        document.getElementById('checkStatusBtn').addEventListener('click', function() {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
            
            setTimeout(function() {
                location.reload();
            }, 500);
        });

        // Auto-refresh every 10 seconds to check for verification status
        let checkCount = 0;
        const autoCheckInterval = setInterval(function() {
            checkCount++;
            fetch(window.location.href, {
                method: 'GET',
                headers: {
                    'Cache-Control': 'no-cache'
                }
            })
            .then(response => response.text())
            .then(html => {
                // Check if page content changed (indicating verification status update)
                if (html.includes('qrcode.php')) {
                    // Verification completed, redirect will happen
                    location.reload();
                }
                
                // After 30 checks (5 minutes), increase interval to 30 seconds
                if (checkCount === 30) {
                    clearInterval(autoCheckInterval);
                    setInterval(function() {
                        fetch(window.location.href, {
                            method: 'GET',
                            headers: {
                                'Cache-Control': 'no-cache'
                            }
                        })
                        .then(response => response.text())
                        .then(html => {
                            if (html.includes('qrcode.php')) {
                                location.reload();
                            }
                        })
                        .catch(error => console.log('Extended refresh check:', error));
                    }, 30000);
                }
            })
            .catch(error => console.log('Auto refresh check:', error));
        }, 10000);

        // Stop interval when page visibility changes
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(autoCheckInterval);
            }
        });
    </script>
</body>
</html>
