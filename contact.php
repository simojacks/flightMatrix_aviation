<?php 
    session_start();
?>
<!DOCTYPE html>
<html>
<head>
	<?php $title="FlightMatrix Aviation | Contact"; ?>
	<?php require 'head.php'; ?>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>FlightMatrix Aviation | Contact Us</title>
	<link rel="stylesheet" href="css/style.css">
</head>
<body>
	<nav class="navbar navbar-expand-lg navbar-dark">
		<a class="navbar-brand" href="main.php">✈️ FlightMatrix Aviation</a>
		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarContent">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="navbarContent">
			<ul class="navbar-nav ml-auto">
				<li class="nav-item">
					<a class="nav-link" href="main.php">Home</a>
				</li>
				<li class="nav-item">
					<a class="nav-link" href="about.php">About</a>
				</li>
				<li class="nav-item">
					<a class="nav-link active" href="contact.php">Contact</a>
				</li>
				<li class="nav-item">
					<a class="nav-link" href="loginasrs.php">Login/Register</a>
				</li>
			</ul>
		</div>
	</nav>

	<main>
	<!-- Page Header -->
	<div class="page-header">
		<div class="container">
			<h1 style="color: #333;"><b>Contact FlightMatrix Aviation</b></h1>
			<p><b>We're Always Here to Help You</b></p>
		</div>
	</div>

	<!-- Contact Section -->
	<section>
		<div class="container">
			<div class="contact-section">
				<h2>Get In Touch With Us</h2>

				<!-- Contact Info Cards -->
				<div class="contact-info-grid">
					<div class="contact-card">
						<i class="fas fa-envelope"></i>
						<h3>Email</h3>
						<p>Send us your inquiries anytime</p>
						<a href="mailto:jacksonmbuthia3@gmail.com">jacksonmbuthia3@gmail.com</a>
					</div>

					<div class="contact-card">
						<i class="fas fa-phone"></i>
						<h3>Phone</h3>
						<p>Call us during business hours</p>
						<a href="tel:+254798027985">+254-798-027985</a>
					</div>

					<div class="contact-card">
						<i class="fas fa-clock"></i>
						<h3>Business Hours</h3>
						<p>Monday - Sunday</p>
						<p>24/7 Customer Support Available</p>
					</div>
				</div>

				<!-- Contact Form -->
				<div class="form-section">
					<h3>Send us a Message</h3>
					<form method="POST" action="">
						<div class="form-group">
							<label for="name">Full Name</label>
							<input type="text" class="form-control" id="name" name="name" placeholder="Your Name" required>
						</div>

						<div class="form-group">
							<label for="email">Email Address</label>
							<input type="email" class="form-control" id="email" name="email" placeholder="Your Email" required>
						</div>

						<div class="form-group">
							<label for="subject">Subject</label>
							<input type="text" class="form-control" id="subject" name="subject" placeholder="Message Subject" required>
						</div>

						<div class="form-group">
							<label for="message">Message</label>
							<textarea class="form-control" id="message" name="message" rows="6" placeholder="Your Message" required></textarea>
						</div>

						<button type="submit" class="submit-btn">Send Message</button>
					</form>
				</div>
			</div>
		</div>
	</section>
	</main>

	<?php require 'footer.php'; ?>
</body>
</html>