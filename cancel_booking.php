<?php
session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

// Ensure passenger is logged in
if (!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $uid = $_SESSION['uid'];
    $pnr = isset($_POST['pnr']) ? trim($_POST['pnr']) : null;

    if (!$pnr) {
        header('location:my_tickets.php?error=' . urlencode('Invalid PNR.'));
        exit;
    }

    try {
        $db = new DbSecure();
        $seatService = new SeatService();

        // Verify the booking belongs to this user and is in cancellable status
        $sql = "SELECT pd.*, ub.uid, b.booking_id, b.seat_id FROM passenger_details pd
                INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                LEFT JOIN bookings b ON pd.p_fid = b.flight_id AND b.passenger_id = :uid
                WHERE ub.uid = :uid AND pd.p_pnr = :pnr 
                LIMIT 1";
        
        $booking = $db->fetchOne($sql, [':uid' => $uid, ':pnr' => $pnr]);

        if (!$booking) {
            throw new Exception("Booking not found or cannot be cancelled in current status.");
        }

        // Begin cancellation process
        $db->beginTransaction();

        try {
            // Release the seat reservation if booking exists
            if ($booking['booking_id']) {
                $seatService->releaseReservation($booking['booking_id']);
                
                // Delete payments
                $sql = "DELETE FROM payments WHERE booking_id = :booking_id";
                $db->query($sql, [':booking_id' => $booking['booking_id']]);
                
                // Delete bookings
                $sql = "DELETE FROM bookings WHERE booking_id = :booking_id";
                $db->query($sql, [':booking_id' => $booking['booking_id']]);
            }

            // Delete from user_bookings
            $sql = "DELETE FROM user_bookings WHERE p_pnr = :pnr AND uid = :uid";
            $db->query($sql, [':pnr' => $pnr, ':uid' => $uid]);

            // Delete from passenger_details
            $sql = "DELETE FROM passenger_details WHERE p_pnr = :pnr";
            $db->query($sql, [':pnr' => $pnr]);

            // Log the cancellation
            $db->logAudit($uid, 'PASSENGER', "Cancelled booking with PNR {$pnr}");

            $db->commit();
            $seatService->disconnect();
            $db->disconnect();

            header('location:my_tickets.php?success=' . urlencode('Booking cancelled successfully. All booking data has been permanently removed.'));
            exit;

        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }

    } catch (Exception $e) {
        error_log("Booking cancellation error: " . $e->getMessage());
        header('location:my_tickets.php?error=' . urlencode('Cancellation failed: ' . $e->getMessage()));
        exit;
    }
} else {
    header('location:my_tickets.php');
    exit;
}
?>
