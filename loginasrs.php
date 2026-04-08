<?php 
session_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FlightMatrix Aviation | Professional Login</title>
  <?php $title="FlightMatrix Aviation | Login"; ?>
  <?php require 'head.php'; ?>
  <link rel="stylesheet" type="text/css" href="css/style.css">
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
          <a class="nav-link active" href="main.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="about.php">About</a>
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
  <div class="login-wrapper">
    <div class="login-container">
      <!-- Header Section -->
      <div class="login-header">
        <h1>✈️ FlightMatrix Aviation</h1>
        <p>Your Journey, Our Priority</p>
      </div>

      <!-- Tab Navigation -->
      <ul class="nav nav-tabs justify-content-center" role="tablist">
        <li class="nav-item">
          <a class="nav-link" data-toggle="tab" href="#user" role="tab">
            <i class="fas fa-user"></i> Passenger
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" data-toggle="tab" href="#agent" role="tab">
            <i class="fas fa-id-badge"></i> Agent
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" data-toggle="tab" href="#admin" role="tab">
            <i class="fas fa-lock"></i> Admin
          </a>
        </li>
      </ul>

      <!-- Message Display -->
      <div class="message-section">
        <?php require 'message.php'; ?>
      </div>

      <!-- Tab Content -->
      <div class="tab-content">
        <!-- Passenger Login -->
        <div class="tab-pane fade" id="user" role="tabpanel">
          <form action="file/userlogin.php" method="post">
            <div class="form-group">
              <label for="uemail"><i class="fas fa-envelope"></i> Email Address</label>
              <input type="email" class="form-control" id="uemail" name="uemail" 
                     placeholder="Enter your email" required>
            </div>
            <div class="form-group">
              <label for="upassword"><i class="fas fa-lock"></i> Password</label>
              <input type="password" class="form-control" id="upassword" name="upassword" 
                     placeholder="Enter your password" required>
            </div>
            <button type="submit" name="ulogin" class="btn-login" title="Sign in to your passenger account">
              Login as Passenger
            </button>
          </form>
        </div>

        <!-- Airport Agent Login -->
        <div class="tab-pane fade active show" id="agent" role="tabpanel">
          <form action="file/agentlogin.php" method="post">
            <div class="form-group">
              <label for="aemail"><i class="fas fa-envelope"></i> Email Address</label>
              <input type="email" class="form-control" id="aemail" name="aemail" 
                     placeholder="Enter your email" required>
            </div>
            <div class="form-group">
              <label for="apassword"><i class="fas fa-lock"></i> Password</label>
              <input type="password" class="form-control" id="apassword" name="apassword" 
                     placeholder="Enter your password" required>
            </div>
            <button type="submit" name="alogin" class="btn-login" title="Sign in to airport agent account">
              Login as Agent
            </button>
          </form>
        </div>

        <!-- Admin Login -->
        <div class="tab-pane fade" id="admin" role="tabpanel">
          <form action="file/adminlogin.php" method="post">
            <div class="form-group">
              <label for="admin_email"><i class="fas fa-envelope"></i> Email Address</label>
              <input type="email" class="form-control" id="admin_email" name="admin_email" 
                     placeholder="Enter admin email" required>
            </div>
            <div class="form-group">
              <label for="admin_password"><i class="fas fa-lock"></i> Password</label>
              <input type="password" class="form-control" id="admin_password" name="admin_password" 
                     placeholder="Enter admin password" required>
            </div>
            <button type="submit" name="adminlogin" class="btn-login" title="Sign in to admin account">
              Login as Admin
            </button>
          </form>
        </div>
      </div>

      <!-- Footer Section -->
      <div class="login-footer">
        <p>Don't have an account yet?</p>
        <a href="register.php" class="register-btn">
          <i class="fas fa-user-plus"></i> Create Account
        </a>
        <p style="font-size: 0.85em; margin-top: 15px; color: #a0a0a0;">
          Need help? <a href="contact.php">Contact Support</a>
        </p>
      </div>
    </div>
  </div>
  </main>

  <?php require 'footer.php' ?>
</body>
</html>