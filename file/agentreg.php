<?php
if(isset($_POST['aregister'])){
	require 'DbSecure.php';

	try {
		$db = new DbSecure();
		$employee_number = $_POST['aid'] ?? '';
		$full_name = $_POST['aname'] ?? '';
		$email = $_POST['aemail'] ?? '';
		$password = $_POST['apassword'] ?? '';
		$phone = $_POST['aphone'] ?? '';
		$city = $_POST['acity'] ?? '';

		// Validate inputs
		if(empty($employee_number) || empty($full_name) || empty($email) || empty($password) || empty($phone) || empty($city)){
			$error = "All fields are required.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}

		// Check if email already exists
		$check_email = "SELECT agent_id FROM agents WHERE email = :email LIMIT 1";
		$email_exists = $db->getConnection()->fetchOne($check_email, [':email' => $email]);
		if($email_exists){
			$error = "Email Already exists. Please try another Email.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}

		// Check if employee number already exists
		$check_id = "SELECT agent_id FROM agents WHERE employee_number = :employee_number LIMIT 1";
		$id_exists = $db->getConnection()->fetchOne($check_id, [':employee_number' => $employee_number]);
		if($id_exists){
			$error = "Agent ID Already exists. Please try another ID.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}

		// Hash password for security
		$password_hash = password_hash($password, PASSWORD_DEFAULT);

		// Register agent with all details including city
		$sql = "INSERT INTO agents (employee_number, full_name, email, phone, city, password_hash, status)
				VALUES (:employee_number, :full_name, :email, :phone, :city, :password_hash, 'ACTIVE')";
		
		$params = [
			':employee_number' => $employee_number,
			':full_name' => $full_name,
			':email' => $email,
			':phone' => $phone,
			':city' => $city,
			':password_hash' => $password_hash
		];

		$stmt = $db->getConnection()->executeQuery($sql, $params);
		
		if($db->getConnection()->getRowCount($stmt) > 0){
			$msg = "You have successfully registered as an agent. Please, login to continue.";
			header("location:../loginasrs.php?msg=" . urlencode($msg));
		} else {
			$error = "Registration failed. Please try again.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}
		$db->disconnect();
	} catch (Exception $e) {
		$error = "Registration error: " . $e->getMessage();
		header("location:../register.php?error=" . urlencode($error));
		exit;
	}
}
?>
