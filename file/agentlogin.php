<?php
session_start();
require 'DbSecure.php';

if(isset($_POST['alogin'])){
    try {
        $db = new DbSecure();
        $aemail = $_POST['aemail'] ?? '';
        $apassword = $_POST['apassword'] ?? '';
        
        // Get agent by email
        $sql = "SELECT * FROM agents WHERE email = :email LIMIT 1";
        $agent = $db->getConnection()->fetchOne($sql, [':email' => $aemail]);
        
        if($agent === null || !password_verify($apassword, $agent['password_hash'])){
            $error = "Wrong email or password. Please try again.";
            header("location:../loginasrs.php?error=" . urlencode($error));
            exit;
        } else {
            $_SESSION['aemail'] = $agent['email'];
            $_SESSION['aname'] = $agent['full_name'];
            $_SESSION['aid'] = $agent['agent_id'];
            
            // Log agent login
            $db->logAudit($agent['agent_id'], 'AGENT', 'Logged in');
            
            $msg = $_SESSION['aname'] . ' have logged in.';
            header("location:../agent_dashboard.php?msg=" . urlencode($msg));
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

