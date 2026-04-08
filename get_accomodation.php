<?php 
// Require secure database class
require_once('DbSecure.php');

// Session validation
if(!isset($_SESSION['uid'])){
  header('location:loginasrs.php');
  exit;
}

$uid = $_SESSION['uid'];
$p_pnr = isset($_GET['p_pnr']) ? $_GET['p_pnr'] : null;
$p_class = $_SESSION['accomodation'] ?? null;

try {
  if ($p_pnr) {
    $db = new DbSecure();
    $passenger = $db->getPassengerByPNR($p_pnr);
    if ($passenger) {
      $p_class = $passenger['p_class'];
    }
    $db->disconnect();
  }
} catch (Exception $e) {
  error_log("Error in get_accomodation.php: " . $e->getMessage());
}