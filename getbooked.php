<?php
session_start();
require_once('DbSecure.php');

// Session validation
if (!isset($_SESSION['uid'])) {
  header('location:../loginasrs.php');
  exit;
}

$uid = $_SESSION['uid'];
$uname = null;
$uphone = null;
$ucity = null;

try {
  $db = new DbSecure();
  
  // Fetch user details from database
  $user = $db->query("SELECT full_name, phone, city FROM passengers WHERE passenger_id = ?", [$uid]);
  
  if ($user && !empty($user)) {
    $uname = $user[0]['uname'];
    $uphone = $user[0]['uphone'];
    $ucity = $user[0]['ucity'];
  }
  
  $db->disconnect();
} catch (Exception $e) {
  error_log("Error in getbooked.php: " . $e->getMessage());
}