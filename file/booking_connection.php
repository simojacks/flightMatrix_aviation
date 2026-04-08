<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "flightmatrix";
$conn = new mysqli($servername, $username, $password, $dbname);
if(!$conn){
 die('Could not Connect MySql:' .mysqli_error($conn));
}
?>