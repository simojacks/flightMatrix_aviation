<?php
session_start();
require 'DbSecure.php';

// Verify user is logged in
if (!isset($_SESSION['uid'])) {
    header("location:../loginasrs.php?error=Please login first");
    exit;
}

// Validate and sanitize input
$ubid = isset($_GET['ubid']) ? intval($_GET['ubid']) : 0;

if ($ubid <= 0) {
    header("location:../pnrinfo.php?error=" . urlencode("Invalid booking ID"));
    exit;
}

try {
    $db = new DbSecure();
    
    // Verify the booking belongs to the current user before deleting
    $verifySQL = "SELECT uid FROM user_bookings WHERE id = :ubid LIMIT 1";
    $booking = $db->fetchOne($verifySQL, [':ubid' => $ubid]);
    
    if (!$booking || $booking['uid'] != $_SESSION['uid']) {
        throw new Exception("Unauthorized: You cannot delete this booking");
    }
    
    // Delete the booking using prepared statement
    $deleteSQL = "DELETE FROM user_bookings WHERE id = :ubid";
    $db->query($deleteSQL, [':ubid' => $ubid]);
    
    $msg = "Booking deleted successfully";
    header("location:../pnrinfo.php?msg=" . urlencode($msg));
    exit;
    
} catch (Exception $e) {
    error_log("Booking deletion error: " . $e->getMessage());
    $error = "Error deleting booking: " . htmlspecialchars($e->getMessage());
    header("location:../pnrinfo.php?error=" . urlencode($error));
    exit;
}
?>