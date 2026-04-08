<?php
    session_start();
    require 'DbSecure.php';
    
    // Log logout before destroying session
    try {
        $db = new DbSecure();
        
        // Check which type of user is logging out
        if(isset($_SESSION['uid'])) {
            // Passenger logout
            $db->logAudit($_SESSION['uid'], 'PASSENGER', 'Logged out');
        } elseif(isset($_SESSION['aid'])) {
            // Agent logout
            $db->logAudit($_SESSION['aid'], 'AGENT', 'Logged out');
        } elseif(isset($_SESSION['admin_id'])) {
            // Admin logout
            $db->logAudit($_SESSION['admin_id'], 'ADMIN', 'Logged out');
        }
        
        $db->disconnect();
    } catch (Exception $e) {
        // Log errors but don't block logout
        error_log("Logout audit error: " . $e->getMessage());
    }
    
    session_unset();
    session_destroy();
    $msg="You have logged out.";
    header( "location:../main.php?msg=".$msg );
?>