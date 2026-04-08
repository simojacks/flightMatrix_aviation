<?php 
session_start();
require 'DbSecure.php';

try {
  $db = new DbSecure();
  
  if (isset($_SESSION['uid'])) {
    // PASSENGER PROFILE UPDATE
    if(isset($_POST['update'])){
      $id = $_SESSION['uid'];
      $full_name = trim($_POST['full_name'] ?? '');
      $email = trim($_POST['email'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      $city = trim($_POST['city'] ?? '');
      $password = $_POST['password_hash'] ?? '';
      
      // Basic input validation
      if (empty($full_name) || empty($email) || empty($phone) || empty($city)) {
        $error = 'All fields are required.';
        header("location:../rprofile.php?error=" . urlencode($error));
        exit;
      }
      
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
        header("location:../rprofile.php?error=" . urlencode($error));
        exit;
      }
      
      // Check if email already exists (excluding current user)
      $checkEmailSql = "SELECT passenger_id FROM passengers WHERE email = :email AND passenger_id != :id LIMIT 1";
      $existingUser = $db->fetchOne($checkEmailSql, [':email' => $email, ':id' => $id]);
      if ($existingUser) {
        $error = 'Email already exists. Please try another email.';
        header("location:../rprofile.php?error=" . urlencode($error));
        exit;
      }

      // Update profile with new schema
      $updateSql = "UPDATE passengers SET full_name = :full_name, email = :email, phone = :phone, city = :city";
      $params = [
        ':full_name' => $full_name,
        ':email' => $email,
        ':phone' => $phone,
        ':city' => $city,
        ':id' => $id
      ];

      // If password is provided, update it
      if (!empty($password)) {
        $updateSql .= ", password_hash = :password";
        $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
      }

      // Handle PDF file upload
      $pdf_file = $_FILES['pdf_file'] ?? null;
      if ($pdf_file && $pdf_file['size'] > 0) {
        // Validate file is PDF
        if ($pdf_file['type'] === 'application/pdf' || pathinfo($pdf_file['name'], PATHINFO_EXTENSION) === 'pdf') {
          // Create upload directory if it doesn't exist
          $uploadDir = 'uploades/pdf/';
          if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
          }
          
          // Generate unique filename
          $filename = 'passenger_' . $id . '_' . time() . '.pdf';
          $filepath = $uploadDir . $filename;
          
          // Move uploaded file
          if (move_uploaded_file($pdf_file['tmp_name'], $filepath)) {
            $updateSql .= ", pdf_file = :pdf_file";
            $params[':pdf_file'] = $filename;
          } else {
            $error = 'Failed to upload PDF file.';
            header("location:../rprofile.php?error=" . urlencode($error));
            exit;
          }
        } else {
          $error = 'Please upload a valid PDF file.';
          header("location:../rprofile.php?error=" . urlencode($error));
          exit;
        }
      }

      $updateSql .= " WHERE passenger_id = :id";
      
      $stmt = $db->query($updateSql, $params);
      
      $msg = 'Your profile has been updated successfully.';
      header("location:../rprofile.php?msg=" . urlencode($msg));
      exit;
    }
  } 
  elseif (isset($_SESSION['aaid'])) {
    // AGENT PROFILE UPDATE
    if(isset($_POST['update'])){
      $id = $_SESSION['aaid'];
      $aid = trim($_POST['aid'] ?? '');
      $aname = trim($_POST['aname'] ?? '');
      $aemail = trim($_POST['aemail'] ?? '');
      $aphone = trim($_POST['aphone'] ?? '');
      $acity = trim($_POST['acity'] ?? '');
      $apassword = $_POST['apassword'] ?? '';
      
      // Basic input validation
      if (empty($aid) || empty($aname) || empty($aemail) || empty($aphone) || empty($acity)) {
        $error = 'All fields are required.';
        header("location:../aprofile.php?error=" . urlencode($error));
        exit;
      }
      
      if (!filter_var($aemail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
        header("location:../aprofile.php?error=" . urlencode($error));
        exit;
      }
      
      // Check if email or ID already exists (excluding current agent)
      $existingAgent = $db->getAgentById($id);
      
      $checkSql = "SELECT id FROM agents WHERE (aemail = :aemail OR aid = :aid) AND id != :id LIMIT 1";
      $checkParams = [':aemail' => $aemail, ':aid' => $aid, ':id' => $id];
      $checkResult = $db->fetchOne($checkSql, $checkParams);
      
      if ($checkResult) {
        $error = 'Email or Agent ID already exists. Please try different values.';
        header("location:../aprofile.php?error=" . urlencode($error));
        exit;
      }
      
      // Update agent profile
      $sql = "UPDATE agents SET aid = :aid, aname = :aname, aemail = :aemail, aphone = :aphone, acity = :acity";
      $params = [':aid' => $aid, ':aname' => $aname, ':aemail' => $aemail, ':aphone' => $aphone, ':acity' => $acity];
      
      if (!empty($apassword)) {
        $sql .= ", apassword = :apassword";
        $params[':apassword'] = $apassword; // TODO: Hash this password in future
      }
      
      $sql .= " WHERE id = :id";
      $params[':id'] = $id;
      
      $stmt = $db->query($sql, $params);
      
      $msg = 'Your profile has been updated successfully.';
      header("location:../aprofile.php?msg=" . urlencode($msg));
      exit;
    }
  }
  else {
    // No user logged in, redirect to login page
    header('location:../loginasrs.php');
    exit;
  }
} catch (Exception $e) {
  $error = "Operation failed: " . $e->getMessage();
  header("location:../rprofile.php?error=" . urlencode($error));
  exit;
} finally {
  $db->disconnect();
}