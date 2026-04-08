<?php
require 'file/DbSecure.php';
session_start();
if(!isset($_SESSION['uid']))
{
  header('location:loginasrs.php');
}
else {
	if(isset($_SESSION['uid'])){
		$db = new DbSecure();
		$row = $db->getPassengerById($_SESSION['uid']);
		$db->disconnect();
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<?php $title="FlightMatrix Aviation | User Profile"; ?>
	<?php require 'head.php';?>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="css/style.css">
	<style>
		/* Body Background Styling */
		body {
			position: relative;
			background: #f4f7fb !important;
		}

		/* Background image with controlled visibility */
		body::before {
			content: "";
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;

			background: 
				linear-gradient(
					rgba(10, 61, 98, 0.25),   
					rgba(30, 95, 138, 0.25)
				),
				url('../image/ASR5.jpg') no-repeat center center/cover;

			z-index: -2;
		}

		/* Soft blur layer for readability */
		body::after {
			content: "";
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;

			backdrop-filter: blur(2px);
			z-index: -1;
		}

		/* Page Structure */
		main {
			min-height: calc(100vh - 200px);
			padding: 3rem 0;
			position: relative;
		}

		.container {
			max-width: 900px;
			margin: 0 auto;
			padding: 0 1.5rem;
		}

		/* Navigation Bar Enhancement */
		.navbar {
			background: linear-gradient(135deg, #0a3d62, #1e5f8a) !important;
			padding: 1.2rem 2rem !important;
			box-shadow: 0 8px 32px rgba(10, 61, 98, 0.3) !important;
			backdrop-filter: blur(20px);
			border-bottom: 2px solid #00d9ff;
			position: sticky;
			top: 0;
			z-index: 1000;
		}

		.navbar-brand {
			font-weight: 800;
			font-size: 1.5rem;
			letter-spacing: 0.5px;
			color: #fff !important;
			transition: all 0.3s ease;
		}

		.navbar-brand:hover {
			text-shadow: 0 0 20px #00d9ff;
		}

		.nav-link {
			color: rgba(255, 255, 255, 0.9) !important;
			font-weight: 500;
			margin: 0 0.5rem;
			transition: all 0.3s ease;
			border-bottom: 2px solid transparent;
		}

		.nav-link:hover {
			color: #00d9ff !important;
			border-bottom-color: #00d9ff;
			text-shadow: 0 0 10px rgba(0, 217, 255, 0.5);
		}

		/* Back Button */
		.back-button {
			display: inline-flex;
			align-items: center;
			gap: 0.5rem;
			padding: 0.75rem 1.5rem;
			background: linear-gradient(135deg, #3498db, #2980b9);
			color: white;
			text-decoration: none;
			border-radius: 6px;
			font-weight: 600;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			margin-bottom: 2rem;
			box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
		}

		.back-button:hover {
			background: linear-gradient(135deg, #2980b9, #1c5aa0);
			transform: translateX(-4px);
			box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
			color: white;
		}

		/* Page Header */
		.page-header {
			margin-bottom: 3rem;
			text-align: left;
		}

		.page-header h1 {
			font-size: 2.5rem;
			font-weight: 800;
			color: #0a3d62;
			margin: 0;
			letter-spacing: -0.5px;
			position: relative;
			padding-bottom: 1rem;
		}

		.page-header h1::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			width: 60px;
			height: 4px;
			background: linear-gradient(90deg, #00d9ff, #3498db);
			border-radius: 2px;
		}

		/* Profile Container */
		.profile-container {
			background: white;
			border-radius: 12px;
			box-shadow: 0 10px 50px rgba(0, 0, 0, 0.08);
			overflow: hidden;
			border: 1px solid rgba(232, 238, 245, 0.8);
			transition: all 0.4s ease;
		}

		.profile-container:hover {
			box-shadow: 0 15px 60px rgba(0, 0, 0, 0.12);
		}

		/* Profile Header Section */
		.profile-header {
			background: linear-gradient(135deg, rgba(10, 61, 98, 0.05), rgba(30, 95, 138, 0.05));
			padding: 3rem 2rem;
			text-align: center;
			border-bottom: 2px solid rgba(232, 238, 245, 0.5);
			position: relative;
			overflow: hidden;
		}

		.profile-header::before {
			content: '';
			position: absolute;
			top: -50%;
			right: -10%;
			width: 300px;
			height: 300px;
			background: radial-gradient(circle, rgba(0, 217, 255, 0.1), transparent);
			border-radius: 50%;
		}

		.profile-avatar {
			width: 120px;
			height: 120px;
			border-radius: 50%;
			border: 4px solid #00d9ff;
			object-fit: cover;
			margin-bottom: 1.5rem;
			box-shadow: 0 8px 30px rgba(0, 217, 255, 0.2);
			transition: all 0.3s ease;
		}

		.profile-avatar:hover {
			transform: scale(1.05);
			box-shadow: 0 12px 40px rgba(0, 217, 255, 0.3);
		}

		.profile-header h2 {
			font-size: 1.8rem;
			font-weight: 700;
			color: #0a3d62;
			margin: 0 0 0.5rem;
			letter-spacing: -0.3px;
		}

		.profile-header p {
			color: #7f8c8d;
			font-size: 1rem;
			margin: 0;
			font-weight: 500;
		}

		/* Form Styling */
		form {
			padding: 3rem 2rem;
		}

		.form-group {
			margin-bottom: 2rem;
			position: relative;
		}

		.form-group label {
			display: block;
			font-weight: 600;
			color: #0a3d62;
			margin-bottom: 0.75rem;
			font-size: 0.95rem;
			letter-spacing: 0.3px;
			transition: all 0.3s ease;
		}

		.form-group label i {
			color: #00d9ff;
			margin-right: 0.5rem;
			font-size: 1.1rem;
		}

		.form-control {
			width: 100%;
			padding: 0.95rem 1.2rem;
			border: 2px solid #e8eef5;
			border-radius: 8px;
			font-size: 0.95rem;
			font-family: 'Segoe UI', Tahoma, sans-serif;
			background: #f8fafb;
			color: #2c3e50;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			outline: none;
		}

		.form-control:focus {
			border-color: #00d9ff;
			background: #fff;
			box-shadow: 0 0 0 3px rgba(0, 217, 255, 0.1);
			transform: translateY(-2px);
		}

		.form-control::placeholder {
			color: #bdc3c7;
		}

		.form-control:valid {
			border-color: #27ae60;
		}

		.form-control:invalid:not(:placeholder-shown) {
			border-color: #e74c3c;
		}

		.form-group small {
			display: block;
			color: #95a5a6;
			font-size: 0.85rem;
			margin-top: 0.5rem;
			font-weight: 500;
		}

		/* File Input Section */
		.file-info {
			background: linear-gradient(135deg, rgba(39, 174, 96, 0.08), rgba(46, 204, 113, 0.08));
			border: 1px solid #27ae60;
			border-radius: 6px;
			padding: 1rem;
			margin-bottom: 1rem;
			display: flex;
			align-items: center;
			gap: 0.75rem;
			color: #27ae60;
			font-weight: 600;
		}

		.file-info i {
			font-size: 1.2rem;
		}

		.file-input-wrapper {
			position: relative;
			margin-bottom: 1rem;
		}

		.file-input-wrapper input[type="file"] {
			display: none;
		}

		.file-label {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 2.5rem;
			border: 2px dashed #00d9ff;
			border-radius: 8px;
			background: linear-gradient(135deg, rgba(0, 217, 255, 0.05), rgba(52, 152, 219, 0.05));
			cursor: pointer;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			font-weight: 600;
			color: #0a3d62;
		}

		.file-label:hover {
			border-color: #3498db;
			background: linear-gradient(135deg, rgba(0, 217, 255, 0.15), rgba(52, 152, 219, 0.15));
			box-shadow: 0 4px 20px rgba(0, 217, 255, 0.15);
		}

		.file-label i {
			font-size: 2rem;
			color: #00d9ff;
			margin-bottom: 0.5rem;
		}

		/* Button Group */
		.button-group {
			display: flex;
			gap: 1.5rem;
			margin-top: 3rem;
			padding-top: 2rem;
			border-top: 2px solid #e8eef5;
		}

		button, .btn-cancel {
			flex: 1;
			padding: 1rem 1.5rem;
			border: none;
			border-radius: 8px;
			font-size: 1rem;
			font-weight: 700;
			cursor: pointer;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			letter-spacing: 0.5px;
			text-decoration: none;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 0.75rem;
			text-align: center;
		}

		.btn-update {
			background: linear-gradient(135deg, #00d9ff, #2ecc71);
			color: white;
			box-shadow: 0 6px 20px rgba(0, 217, 255, 0.3);
		}

		.btn-update:hover {
			background: linear-gradient(135deg, #2ecc71, #27ae60);
			transform: translateY(-3px);
			box-shadow: 0 8px 30px rgba(0, 217, 255, 0.4);
		}

		.btn-update:active {
			transform: translateY(-1px);
		}

		.btn-cancel {
			background: linear-gradient(135deg, #ecf0f1, #bdc3c7);
			color: #2c3e50;
			box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
		}

		.btn-cancel:hover {
			background: linear-gradient(135deg, #bdc3c7, #95a5a6);
			transform: translateY(-3px);
			box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
			color: white;
		}

		.btn-cancel:active {
			transform: translateY(-1px);
		}

		/* Message Display */
		.message-container {
			margin-bottom: 2rem;
		}

		.alert {
			padding: 1.25rem 1.5rem;
			border-radius: 8px;
			border-left: 4px solid;
			font-weight: 600;
			animation: slideDown 0.3s ease;
		}

		.alert-success {
			background: rgba(39, 174, 96, 0.1);
			color: #27ae60;
			border-left-color: #27ae60;
		}

		.alert-danger {
			background: rgba(231, 76, 60, 0.1);
			color: #e74c3c;
			border-left-color: #e74c3c;
		}

		.alert-info {
			background: rgba(52, 152, 219, 0.1);
			color: #3498db;
			border-left-color: #3498db;
		}

		@keyframes slideDown {
			from {
				opacity: 0;
				transform: translateY(-10px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* Responsive Design */
		@media (max-width: 768px) {
			.page-header h1 {
				font-size: 2rem;
			}

			.profile-header {
				padding: 2rem 1.5rem;
			}

			form {
				padding: 1.5rem 1rem;
			}

			.button-group {
				flex-direction: column;
			}

			.file-label {
				padding: 2rem 1rem;
			}

			.navbar-brand {
				font-size: 1.2rem;
			}
		}

		/* Accessibility */
		.form-control:focus-visible,
		button:focus-visible,
		.btn-cancel:focus-visible {
			outline: 2px solid #00d9ff;
			outline-offset: 2px;
		}
	</style>
</head>

<body>
	<nav class="navbar navbar-expand-lg navbar-dark">
		<a class="navbar-brand" href="Userpage.html">✈ FlightMatrix Aviation</a>
		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarMenu">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="navbarMenu">
			<ul class="navbar-nav ml-auto">
				<li class="nav-item"><a class="nav-link" href="Userpage.html">Dashboard</a></li>
				<li class="nav-item"><a class="nav-link" href="book_flight.php">Book Flight</a></li>
				<li class="nav-item"><a class="nav-link" href="my_tickets.php">My Tickets</a></li>
				<li class="nav-item"><a class="nav-link" href="bookings1.php">Completed Bookings</a></li>
				<li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
			</ul>
		</div>
	</nav>

	<main>
		<div class="container">
			
			<!-- Back Button -->
			<a href="Userpage.html" class="back-button">
				<i class="fas fa-arrow-left"></i> Back to Dashboard
			</a>



			<!-- Profile Container -->
			<div class="profile-container">
				
				<!-- Profile Header -->
				<div class="profile-header">
					<img src="image/ASR6.png" alt="profile" class="profile-avatar">
					<h2><?php echo htmlspecialchars($row['full_name'] ?? ''); ?></h2>
					<p>Manage and update your account information</p>
				</div>

				<!-- Profile Form -->
				<form action="file/updateprofile.php" method="post" enctype="multipart/form-data">
					
					<!-- User Name -->
					<div class="form-group">
						<label><i class="fas fa-user"></i> Full Name</label>
						<input type="text" name="full_name" value="<?php echo htmlspecialchars($row['full_name'] ?? ''); ?>" 
							   class="form-control" required minlength="3" maxlength="30" 
							   placeholder="Enter your full name">
					</div>

					<!-- Email -->
					<div class="form-group">
						<label><i class="fas fa-envelope"></i> Email Address</label>
						<input type="email" name="email" value="<?php echo htmlspecialchars($row['email'] ?? ''); ?>" 
							   class="form-control" required pattern=".+@gmail.com" minlength="13" maxlength="30"
							   placeholder="example@gmail.com">
					</div>

					<!-- Password -->
					<div class="form-group">
						<label><i class="fas fa-lock"></i> Password</label>
						<input type="password" name="password_hash" value="" 
							   class="form-control" minlength="6"
							   placeholder="Leave blank to keep current password • Minimum 6 characters">
							   <small>Provide a strong password with uppercase, lowercase, numbers and symbols</small>
					</div>

					<!-- Phone Number -->
					<div class="form-group">
						<label><i class="fas fa-phone"></i> Phone Number</label>
						<input type="text" name="phone" value="<?php echo htmlspecialchars($row['phone'] ?? ''); ?>" 
							   class="form-control" required pattern="[0,6-9]{1}[0-9]{9,11}"
							   placeholder="+91-XXXXXXXXXX or 10-12 digit number">
					</div>

					<!-- City -->
					<div class="form-group">
						<label><i class="fas fa-map-marker-alt"></i> City</label>
						<input type="text" name="city" value="<?php echo htmlspecialchars($row['city'] ?? ''); ?>" 
							   class="form-control" required minlength="3" maxlength="20"
							   placeholder="Your city of residence">
					</div>

					<!-- KYC Document -->
					<div class="form-group">
						<label><i class="fas fa-file-pdf"></i> KYC Document (PDF)</label>
						
						<?php if(!empty($row['pdf_file'])): ?>
							<div class="file-info">
								<i class="fas fa-check-circle"></i>
								<span><strong>Current Document:</strong> <?php echo htmlspecialchars($row['pdf_file']); ?></span>
							</div>
						<?php endif; ?>
						
						<div class="file-input-wrapper">
							<input type="file" name="pdf_file" id="pdf_file" accept="application/pdf">
							<label for="pdf_file" class="file-label">
								<i class="fas fa-cloud-upload-alt"></i>
								<span>Click to upload PDF or drag & drop</span>
							</label>
						</div>
						<small><i class="fas fa-info-circle" style="margin-right: 0.3rem;"></i>Upload your government-issued ID proof as PDF for verification</small>
					</div>

					<!-- Buttons -->
					<div class="button-group">
						<button type="submit" name="update" class="btn-update">
							<i class="fas fa-save"></i> Update Profile
						</button>
						<a href="Userpage.html" class="btn-cancel">
							<i class="fas fa-times"></i> Cancel
						</a>
					</div>
				</form>
			</div>
		</div>
	</main>


	<?php require 'footer.php'; ?>

	<script>
		// =====================================================
		// ENHANCED FILE UPLOAD INTERACTIONS
		// =====================================================
		
		const fileInput = document.getElementById('pdf_file');
		const fileLabel = document.querySelector('.file-label');
		const formControl = document.querySelectorAll('.form-control');

		if (fileLabel) {
			// Drag over effect
			fileLabel.addEventListener('dragover', (e) => {
				e.preventDefault();
				e.stopPropagation();
				fileLabel.style.background = 'linear-gradient(135deg, rgba(0, 217, 255, 0.25), rgba(52, 152, 219, 0.25))';
				fileLabel.style.borderColor = '#00d9ff';
				fileLabel.style.transform = 'scale(1.02)';
			});

			// Drag leave effect
			fileLabel.addEventListener('dragleave', (e) => {
				e.preventDefault();
				e.stopPropagation();
				fileLabel.style.background = 'linear-gradient(135deg, rgba(0, 217, 255, 0.05), rgba(52, 152, 219, 0.05))';
				fileLabel.style.borderColor = '#00d9ff';
				fileLabel.style.transform = 'scale(1)';
			});

			// Drop effect
			fileLabel.addEventListener('drop', (e) => {
				e.preventDefault();
				e.stopPropagation();
				fileInput.files = e.dataTransfer.files;
				fileLabel.style.background = 'linear-gradient(135deg, rgba(0, 217, 255, 0.15), rgba(52, 152, 219, 0.15))';
				fileLabel.style.borderColor = '#00d9ff';
				fileLabel.style.transform = 'scale(1)';
				fileInput.dispatchEvent(new Event('change'));
			});

			// File input change event
			fileInput.addEventListener('change', (e) => {
				if (fileInput.files.length > 0) {
					const fileName = fileInput.files[0].name;
					fileLabel.innerHTML = `<i class="fas fa-check-circle" style="color: #27ae60; font-size: 2rem; margin-bottom: 0.5rem;"></i><span style="color: #27ae60; font-weight: 700;">✓ ${fileName}</span>`;
					fileLabel.style.background = 'linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(46, 204, 113, 0.1))';
					fileLabel.style.borderColor = '#27ae60';
				}
			});

			// Click to upload
			fileLabel.addEventListener('click', () => {
				fileInput.click();
			});
		}

		// Form input validation with real-time feedback
		formControl.forEach(input => {
			input.addEventListener('focus', function() {
				this.parentElement.style.transform = 'translateY(-2px)';
			});

			input.addEventListener('blur', function() {
				this.parentElement.style.transform = 'translateY(0)';
			});

			// Real-time validation feedback
			input.addEventListener('input', function() {
				if (this.hasAttribute('required') && this.value === '') {
					this.style.borderColor = '#e74c3c';
				} else if (this.type === 'email' && this.value !== '' && !this.value.match('.+@gmail.com')) {
					this.style.borderColor = '#e74c3c';
				} else if (this.type === 'text' && this.name === 'phone' && this.value !== '') {
					const validPhone = this.value.match('[0,6-9]{1}[0-9]{9,11}');
					this.style.borderColor = validPhone ? '#27ae60' : '#e74c3c';
				} else if (this.value !== '') {
					this.style.borderColor = '#27ae60';
				} else {
					this.style.borderColor = '#e8eef5';
				}
			});
		});

		// Smooth scroll to messages if they exist
		const messageContainer = document.querySelector('.message-container');
		if (messageContainer && messageContainer.innerHTML.trim() !== '') {
			messageContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}

		// Button ripple effect
		function createRipple(event) {
			const button = event.currentTarget;
			const ripple = document.createElement('span');
			const rect = button.getBoundingClientRect();
			const size = Math.max(rect.width, rect.height);
			const x = event.clientX - rect.left - size / 2;
			const y = event.clientY - rect.top - size / 2;

			ripple.style.width = ripple.style.height = size + 'px';
			ripple.style.left = x + 'px';
			ripple.style.top = y + 'px';
			ripple.className = 'ripple';

			button.appendChild(ripple);

			setTimeout(() => ripple.remove(), 600);
		}

		// Add ripple effect to buttons
		const buttons = document.querySelectorAll('button, .btn-cancel');
		buttons.forEach(button => {
			button.addEventListener('click', createRipple);
		});

		// Form submission with loading state
		const form = document.querySelector('form');
		if (form) {
			form.addEventListener('submit', function(e) {
				const submitBtn = this.querySelector('.btn-update');
				const originalHTML = submitBtn.innerHTML;
				submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
				submitBtn.disabled = true;
			});
		}
	</script>

	<style>
		/* Ripple effect styling */
		button, .btn-cancel {
			position: relative;
			overflow: hidden;
		}

		.ripple {
			position: absolute;
			border-radius: 50%;
			background: rgba(255, 255, 255, 0.6);
			transform: scale(0);
			animation: ripple-animation 0.6s ease-out;
			pointer-events: none;
		}

		@keyframes ripple-animation {
			to {
				transform: scale(4);
				opacity: 0;
			}
		}
	</style>
</body>
</html>