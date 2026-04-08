<?php 
    session_start();
?>
<!DOCTYPE html>
<html>
<head>
	<?php $title="FlightMatrix Aviation | About"; ?>
	<?php require 'head.php'; ?>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>FlightMatrix Aviation | About Us</title>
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
					<a class="nav-link active" href="about.php">About</a>
				</li>
				<li class="nav-item">
					<a class="nav-link" href="contact.php">Contact</a>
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
			<h1 style="color: #333;"><b>About FlightMatrix Aviation</b></h1>
		</div>
	</div>

	<!-- About Section -->
	<section>
		<div class="container">
			<div class="about-section">
				<h2>Who We Are</h2>
				<div class="about-content">
					<div class="about-image">
						<img src="image/ASR4.jpg" alt="FlightMatrix Aviation">
					</div>
					<div class="about-text">
						<h3>Your Premier Airline Partner</h3>
						<p>
							<span class="highlight">FlightMatrix Aviation</span> is dedicated to revolutionizing the air travel experience through innovative seat reservation technology. We empower passengers to take control of their journey with an intuitive, secure, and seamless booking platform.
						</p>
						<p>
							At the heart of our mission is a commitment to passenger comfort and convenience. Every feature we develop, every system we build, is designed with you in mind.
						</p>

						<h4 style="color: var(--kenya-cyan); font-weight: 700; margin-top: 30px; margin-bottom: 15px;">Our Core Values</h4>
						<ul class="feature-list">
							<li><strong>Excellence:</strong> We strive for perfection in every reservation</li>
							<li><strong>Security:</strong> Your data and transactions are protected with enterprise-grade encryption</li>
							<li><strong>Innovation:</strong> Cutting-edge technology for seamless bookings</li>
							<li><strong>Customer Care:</strong> 24/7 support dedicated to your needs</li>
							<li><strong>Reliability:</strong> Trusted by thousands of passengers daily</li>
						</ul>

						<a href="contact.php" class="cta-button">Get in Touch</a>
					</div>
				</div>
			</div>
		</div>
	</section>
	</main>

	<?php require 'footer.php'; ?>

</body>
</html>