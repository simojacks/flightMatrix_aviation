<?php
if(isset($_POST['uregister'])){
	require 'DbSecure.php';

	try {
		$db = new DbSecure();
		$uname = $_POST['uname'] ?? '';
		$uemail = $_POST['uemail'] ?? '';
		$upassword = $_POST['upassword'] ?? '';
		$uphone = $_POST['uphone'] ?? '';
		$ucity = $_POST['ucity'] ?? '';
		$udob = $_POST['date_of_birth'] ?? '';
		$unationality = $_POST['nationality'] ?? '';
		$ugender = $_POST['gender'] ?? '';

		// Validate file upload
		$allowedExts = array("pdf");
		if(isset($_FILES["pdf_file"]) && $_FILES["pdf_file"]["name"]){
			$temp = explode(".", $_FILES["pdf_file"]["name"]);
			$extension = end($temp);

			if(!in_array($extension, $allowedExts)){
				$error = "Invalid file format. Only PDF is allowed.";
				header("location:../register.php?error=" . urlencode($error));
				exit;
			}

			$upload_pdf = $_FILES["pdf_file"]["name"];
			$contract_path = "uploades/pdf/$upload_pdf";

			// Check if upload directory exists
			if(!is_dir("uploades/pdf")){
				mkdir("uploades/pdf", 0755, true);
			}

			if(!copy($_FILES['pdf_file']['tmp_name'], $contract_path)){
				$error = "File upload failed.";
				header("location:../register.php?error=" . urlencode($error));
				exit;
			}
		} else {
			$error = "PDF file is required.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}

		// Check if email already exists
		if($db->emailExists($uemail)){
			$error = "Email Already exists. Please try another Email.";
			header("location:../register.php?error=" . urlencode($error));
			exit;
		}

		// Register user with prepared statement
		$data = [
			'uname' => $uname,
			'uemail' => $uemail,
			'upassword' => $upassword,
			'uphone' => $uphone,
			'ucity' => $ucity,
			'udob' => $udob,
			'unationality' => $unationality,
			'ugender' => $ugender,
			'pdf_file' => $upload_pdf
		];

		if($db->registerUser($data)){
			// Get the newly created passenger ID
			$passenger_id = $db->getConnection()->getLastInsertId();

			// Generate unique PNR for the new passenger
			if($passenger_id){
				require_once '../PNRGenerator.php';
				try {
					$pnr = PNRGenerator::generateUniquePNR($db->getConnection());
				} catch (Exception $e) {
					// PNR generation error - not critical, registration still succeeds
				}
			}

			$msg = "You have successfully registered. Please log in to continue.";
			header("location:../loginasrs.php?msg=" . urlencode($msg));
			exit;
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
