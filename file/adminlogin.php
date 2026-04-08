<?php
session_start();
require 'DbSecure.php';

if(isset($_POST['adminlogin'])){
    try {
        $db = new DbSecure();
        $admin_email = $_POST['admin_email'] ?? '';
        $admin_password = $_POST['admin_password'] ?? '';
        
        // Get admin by email using prepared statement
        $sql = "SELECT * FROM admin WHERE admin_email = :admin_email LIMIT 1";
        $admin = $db->getConnection()->fetchOne($sql, [':admin_email' => $admin_email]);
        
        if($admin === null){
            $error = "Wrong email or password. Please try again.";
            header("location:../loginasrs.php?error=" . urlencode($error));
        } else {
            // Verify password - support both bcrypt and plain text for backward compatibility
            $password_valid = false;
            
            if(substr($admin['admin_password'], 0, 4) === '$2y$' || substr($admin['admin_password'], 0, 4) === '$2a$'){
                // Bcrypt hashed password
                $password_valid = password_verify($admin_password, $admin['admin_password']);
            } else {
                // Plain text password (for backward compatibility with existing database)
                $password_valid = ($admin_password === $admin['admin_password']);
            }
            
            if(!$password_valid){
                $error = "Wrong email or password. Please try again.";
                header("location:../loginasrs.php?error=" . urlencode($error));
            } else {
                $_SESSION['admin_email'] = $admin['admin_email'];
                $_SESSION['admin_name'] = !empty($admin['admin_name']) ? $admin['admin_name'] : 'Administrator';
                $_SESSION['admin_id'] = $admin['id'];
                
                // Log admin login
                $db->logAudit($admin['id'], 'ADMIN', 'Logged in');
                
                $msg = "Admin logged in successfully.";
                header("location:../admin_dashboard.php?msg=" . urlencode($msg));
            }
        }
        $db->disconnect();
    } catch (Exception $e) {
        $error = "Login failed. Please try again.";
        header("location:../loginasrs.php?error=" . urlencode($error));
    }
}
?>
