<?php
session_start();
require 'DbSecure.php';

if(isset($_POST['ulogin'])){
    try {
        $db = new DbSecure();
        $uemail = $_POST['uemail'] ?? '';
        $upassword = $_POST['upassword'] ?? '';
        
        // Authenticate user with prepared statement
        $user = $db->authenticateUser($uemail, $upassword, 'passengers');

        if($user === null){
            $error = "Wrong email or password. Please try again.";
            header("location:../loginasrs.php?error=" . urlencode($error));
            exit;
        } else {
            $_SESSION['uemail'] = $user['email'];
            $_SESSION['uname'] = $user['full_name'];
            $_SESSION['uid'] = $user['passenger_id'];
            
            // Log passenger login
            $db->logAudit($user['passenger_id'], 'PASSENGER', 'Logged in');
            
            $msg = $_SESSION['uname'] . ' have logged in.';
            header("location:../Userpage.html?msg=" . urlencode($msg));
            exit;
        }
        $db->disconnect();
    } catch (Exception $e) {
        $error = "Login failed. Please try again.";
        header("location:../loginasrs.php?error=" . urlencode($error));
        exit;
    }
}
?>