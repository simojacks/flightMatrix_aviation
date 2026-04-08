<?php
session_start();
require 'file/DbSecure.php';

// Ensure agent is logged in
if (!isset($_SESSION['aid'])) {
    header('location:loginasrs.php');
    exit;
}

$aid = $_SESSION['aid'];
$pending_payments = [];
$verified_payments = [];
$failed_payments = [];
$action_result = null;

try {
    $db = new DbSecure();

    // Handle verification/rejection actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['verify_payment'])) {
            $payment_id = intval($_POST['payment_id']);
            $pnr = trim($_POST['pnr']);
            $booking_id = intval($_POST['booking_id']);

            $conn = $db->getConnection();
            $conn->beginTransaction();
            try {
                // Update payment status to VERIFIED
                $sql = "UPDATE payments SET payment_status = 'VERIFIED', updated_at = NOW() WHERE payment_id = :id";
                $db->query($sql, [':id' => $payment_id]);

                // Update passenger status from Pending Verification to Paid
                $sql = "UPDATE passenger_details SET p_status = 'Paid', updated_at = NOW() WHERE p_pnr = :pnr";
                $db->query($sql, [':pnr' => $pnr]);

                // Confirm the booking
                $sql = "UPDATE bookings SET booking_status = 'CONFIRMED', updated_at = NOW() WHERE booking_id = :id";
                $db->query($sql, [':id' => $booking_id]);

                // Log agent verification action
                $db->logAudit($aid, 'AGENT', "Verified payment for PNR {$pnr}");

                $conn->commit();
                $action_result = "success:Payment verified successfully. Passenger can now generate their ticket.";
            } catch (Exception $e) {
                $conn->rollback();
                $action_result = "error:Verification failed: " . $e->getMessage();
            }

        } elseif (isset($_POST['reject_payment'])) {
            $payment_id = intval($_POST['payment_id']);
            $pnr = trim($_POST['pnr']);
            $booking_id = intval($_POST['booking_id']);
            $reason = trim($_POST['rejection_reason'] ?? 'No reason provided');

            $conn = $db->getConnection();
            $conn->beginTransaction();
            try {
                // Update payment status to FAILED
                $sql = "UPDATE payments SET payment_status = 'FAILED', updated_at = NOW() WHERE payment_id = :id";
                $db->query($sql, [':id' => $payment_id]);

                // Update passenger status to Pending Payment (allow retry)
                $sql = "UPDATE passenger_details SET p_status = 'Pending Payment', updated_at = NOW() WHERE p_pnr = :pnr";
                $db->query($sql, [':pnr' => $pnr]);

                // Release the booking
                $sql = "DELETE FROM bookings WHERE booking_id = :id";
                $db->query($sql, [':id' => $booking_id]);

                // Log agent rejection action
                $db->logAudit($aid, 'AGENT', "Rejected payment for PNR {$pnr} - Reason: {$reason}");

                $conn->commit();
                $action_result = "success:Payment rejected. Customer can retry payment. Status updated to Pending Payment.";
            } catch (Exception $e) {
                $conn->rollback();
                $action_result = "error:Rejection failed: " . $e->getMessage();
            }
        }
    }

    // Get pending payments for verification - get PNR from user_bookings directly
    $sql = "SELECT p.payment_id, p.booking_id, p.amount, p.payment_time, p.transaction_reference,
                   ub.p_pnr, pd.p_seats, pd.p_status, pd.p_full_name,
                   pass.full_name, f.flight_number, f.airline_name, f.departure_city, f.arrival_city,
                   DATE_FORMAT(f.departure_time, '%Y-%m-%d %H:%i') as departure_time,
                   b.booking_status
            FROM payments p
            INNER JOIN bookings b ON p.booking_id = b.booking_id
            INNER JOIN passengers pass ON b.passenger_id = pass.passenger_id
            INNER JOIN flights f ON b.flight_id = f.flight_id
            INNER JOIN user_bookings ub ON ub.uid = pass.passenger_id
            LEFT JOIN passenger_details pd ON pd.p_pnr = ub.p_pnr AND pd.p_fid = f.flight_id
            WHERE p.payment_status = 'PENDING'
            GROUP BY p.payment_id
            ORDER BY p.payment_time ASC";
    $pending_payments = $db->fetchAll($sql);

    // Get recently verified payments
    $sql = "SELECT p.payment_id, p.booking_id, p.amount, p.payment_time, p.transaction_reference,
                   ub.p_pnr, f.flight_number, pd.p_full_name, pass.full_name
            FROM payments p
            INNER JOIN bookings b ON p.booking_id = b.booking_id
            INNER JOIN passengers pass ON b.passenger_id = pass.passenger_id
            INNER JOIN flights f ON b.flight_id = f.flight_id
            INNER JOIN user_bookings ub ON ub.uid = pass.passenger_id
            LEFT JOIN passenger_details pd ON pd.p_pnr = ub.p_pnr AND pd.p_fid = f.flight_id
            WHERE p.payment_status IN ('VERIFIED', 'PAID')
            GROUP BY p.payment_id
            ORDER BY p.payment_time DESC
            LIMIT 10";
    $verified_payments = $db->fetchAll($sql);

    // Get failed payments
    $sql = "SELECT p.payment_id, p.booking_id, p.amount, p.payment_time, p.transaction_reference,
                   ub.p_pnr, f.flight_number, pd.p_full_name, pass.full_name
            FROM payments p
            INNER JOIN bookings b ON p.booking_id = b.booking_id
            INNER JOIN passengers pass ON b.passenger_id = pass.passenger_id
            INNER JOIN flights f ON b.flight_id = f.flight_id
            INNER JOIN user_bookings ub ON ub.uid = pass.passenger_id
            LEFT JOIN passenger_details pd ON pd.p_pnr = ub.p_pnr AND pd.p_fid = f.flight_id
            WHERE p.payment_status = 'FAILED'
            GROUP BY p.payment_id
            ORDER BY p.payment_time DESC
            LIMIT 10";
    $failed_payments = $db->fetchAll($sql);

    $db->disconnect();
} catch (Exception $e) {
    $error = "Error loading payment data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
    <?php require 'head.php'; ?>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agent - Payment Verification</title>
    <link rel="stylesheet" href="css/style.css">
   
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary agent-layout" style="box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37); border-bottom: 2px solid var(--kenya-cyan);">
        <a class="navbar-brand text-cyan agent-layout" href="agent_dashboard.php" style="font-weight: bold; font-size: 1.3em; text-shadow: 0 0 20px rgba(0, 217, 255, 0.5);">✈ FlightMatrix Aviation</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link text-light" href="agent_dashboard.php" style="transition: all 0.3s ease; margin: 0 5px;">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="agent_flights.php" style="transition: all 0.3s ease; margin: 0 5px;">Flights</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="agent_passengers.php" style="transition: all 0.3s ease; margin: 0 5px;">Passengers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-cyan active" href="agent_payment_verification.php" style="transition: all 0.3s ease; margin: 0 5px; border-bottom: 2px solid var(--kenya-cyan);">💳 Payment Verification</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease; margin: 0 5px;">Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <main>
        <div class="container" style="max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h2><i class="fas fa-credit-card"></i> Payment Verification System</h2>

            <!-- Status Summary -->
            <div class="row g-3 mb-4">
                <div class="col-md-4 col-sm-6">
                    <div class="status-card status-pending">
                        <h4 class="status-title text-warning">⏳ Pending Verification</h4>
                        <div style="font-size: 2rem; font-weight: 700; color: #ff9800; margin-top: 12px;"><?php echo count($pending_payments); ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="status-card status-approved">
                        <h4 class="status-title text-success">✓ Verified</h4>
                        <div style="font-size: 2rem; font-weight: 700; color: #28a745; margin-top: 12px;"><?php echo count($verified_payments); ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="status-card status-failed">
                        <h4 class="status-title text-danger">✕ Failed</h4>
                        <div style="font-size: 2rem; font-weight: 700; color: #dc3545; margin-top: 12px;"><?php echo count($failed_payments); ?></div>
                    </div>
                </div>
            </div>

            <?php if ($action_result): ?>
                <?php list($type, $message) = explode(':', $action_result); ?>
                <div class="alert alert-<?php echo $type === 'success' ? 'success' : 'danger'; ?>" role="alert" style="padding: 20px; margin-bottom: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);">
                    <i class="fas fa-<?php echo $type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>" style="margin-right: 12px; font-size: 1.4em;"></i>
                    <span style="font-weight: 700; font-size: 1.1em; color: #fff; letter-spacing: 0.5px; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.3);">
                        <?php echo htmlspecialchars($message); ?>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="tab" href="#pending">
                        <i class="fas fa-hourglass-half"></i> Pending 
                        <?php if (count($pending_payments) > 0): ?>
                            <span class="badge-count"><?php echo count($pending_payments); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#verified">
                        <i class="fas fa-check-circle"></i> Verified
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#failed">
                        <i class="fas fa-times-circle"></i> Failed
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- Pending Payments -->
                <div id="pending" class="tab-pane fade show active">
                    <?php if (count($pending_payments) > 0): ?>
                        <?php foreach ($pending_payments as $payment): ?>
                            <div class="payment-card">
                                <h5>
                                    <span>
                                        <i class="fas fa-plane"></i> 
                                        <?php echo htmlspecialchars($payment['flight_number']); ?> - 
                                        <?php echo htmlspecialchars($payment['full_name']); ?>
                                    </span>
                                    <span class="badge badge-pending">PENDING</span>
                                </h5>
                                
                                <div class="payment-detail">
                                    <span>Route:</span>
                                    <span><?php echo htmlspecialchars($payment['departure_city'] . ' → ' . $payment['arrival_city']); ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Departure:</span>
                                    <span><?php echo $payment['departure_time']; ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>PNR:</span>
                                    <span><strong><?php echo htmlspecialchars($payment['p_pnr'] ?? 'N/A'); ?></strong></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Amount:</span>
                                    <span>KES <?php echo number_format($payment['amount'], 2); ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Transaction Ref:</span>
                                    <span><?php echo htmlspecialchars($payment['transaction_reference']); ?></span>
                                </div>

                                <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                                    <form method="POST" style="flex: 1; min-width: 200px;">
                                        <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                        <input type="hidden" name="booking_id" value="<?php echo $payment['booking_id']; ?>">
                                        <input type="hidden" name="pnr" value="<?php echo htmlspecialchars($payment['p_pnr'] ?? ''); ?>">
                                        
                                        <button type="submit" name="verify_payment" class="btn btn-verify" style="width: 100%;">
                                            <i class="fas fa-shield-alt"></i> Verify Payment
                                        </button>
                                    </form>
                                    
                                    <button type="button" class="btn btn-reject" style="flex: 1; min-width: 200px;" onclick="showRejectForm(<?php echo $payment['payment_id']; ?>)">
                                        <i class="fas fa-times"></i> Reject Payment
                                    </button>
                                </div>

                                <div id="reject-form-<?php echo $payment['payment_id']; ?>" style="display: none; margin-top: 20px; padding-top: 20px; border-top: 2px solid rgba(0, 217, 255, 0.2);">
                                    <form method="POST">
                                        <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                        <input type="hidden" name="booking_id" value="<?php echo $payment['booking_id']; ?>">
                                        <input type="hidden" name="pnr" value="<?php echo htmlspecialchars($payment['p_pnr'] ?? ''); ?>">
                                        
                                        <div class="form-group">
                                            <label>Rejection Reason:</label>
                                            <textarea name="rejection_reason" class="form-control" placeholder="Enter reason for rejection..." required></textarea>
                                        </div>
                                        
                                        <div style="display: flex; gap: 10px;">
                                            <button type="submit" name="reject_payment" class="btn btn-reject">
                                                <i class="fas fa-times"></i> Confirm Rejection
                                            </button>
                                            <button type="button" class="btn btn-secondary" onclick="hideRejectForm(<?php echo $payment['payment_id']; ?>)">
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> <strong>No pending payments</strong> — All payment verifications are up to date.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Verified Payments -->
                <div id="verified" class="tab-pane fade">
                    <?php if (count($verified_payments) > 0): ?>
                        <?php foreach ($verified_payments as $payment): ?>
                            <div class="payment-card">
                                <h5>
                                    <span>
                                        <i class="fas fa-plane"></i> 
                                        <?php echo htmlspecialchars($payment['flight_number']); ?> - 
                                        <?php echo htmlspecialchars($payment['full_name']); ?>
                                    </span>
                                    <span class="badge badge-verified">VERIFIED</span>
                                </h5>
                                
                                <div class="payment-detail">
                                    <span>PNR:</span>
                                    <span><strong><?php echo htmlspecialchars($payment['p_pnr'] ?? 'N/A'); ?></strong></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Amount:</span>
                                    <span>KES <?php echo number_format($payment['amount'], 2); ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Verified At:</span>
                                    <span><?php echo $payment['payment_time']; ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Transaction Ref:</span>
                                    <span><?php echo htmlspecialchars($payment['transaction_reference']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> <strong>No verified payments yet</strong> — Verified payments will appear here.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Failed Payments -->
                <div id="failed" class="tab-pane fade">
                    <?php if (count($failed_payments) > 0): ?>
                        <?php foreach ($failed_payments as $payment): ?>
                            <div class="payment-card">
                                <h5>
                                    <span>
                                        <i class="fas fa-plane"></i> 
                                        <?php echo htmlspecialchars($payment['flight_number']); ?> - 
                                        <?php echo htmlspecialchars($payment['full_name']); ?>
                                    </span>
                                    <span class="badge badge-failed">FAILED</span>
                                </h5>
                                
                                <div class="payment-detail">
                                    <span>PNR:</span>
                                    <span><strong><?php echo htmlspecialchars($payment['p_pnr'] ?? 'N/A'); ?></strong></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Amount:</span>
                                    <span>KES <?php echo number_format($payment['amount'], 2); ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Failed At:</span>
                                    <span><?php echo $payment['payment_time']; ?></span>
                                </div>
                                <div class="payment-detail">
                                    <span>Transaction Ref:</span>
                                    <span><?php echo htmlspecialchars($payment['transaction_reference']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> <strong>No failed payments</strong> — All payment attempts are proceeding well.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php require 'footer.php'; ?>

    <script>
        function showRejectForm(paymentId) {
            document.getElementById('reject-form-' + paymentId).style.display = 'block';
        }

        function hideRejectForm(paymentId) {
            document.getElementById('reject-form-' + paymentId).style.display = 'none';
        }
    </script>
</body>
</html>
