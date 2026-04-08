
<?php $title="FlightMatrix Aviation | Register"; ?>
<?php require 'head.php'; ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FlightMatrix Aviation | Professional Registration</title>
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
        <p>Create Your Account & Start Flying</p>
      </div>

      <!-- Tab Navigation -->
      <ul class="nav nav-tabs justify-content-center" role="tablist">
        <li class="nav-item">
          <a class="nav-link active" data-toggle="tab" href="#user" role="tab">
            <i class="fas fa-user-plus"></i> Passenger
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" data-toggle="tab" href="#agent" role="tab">
            <i class="fas fa-id-badge"></i> Agent
          </a>
        </li>
      </ul>

      <!-- Message Display -->
      <div class="message-section">
        <?php require 'message.php'; ?>
      </div>

      <!-- Tab Content -->
      <div class="tab-content">
        <!-- Passenger Registration -->
        <div class="tab-pane fade active show" id="user" role="tabpanel">
          <form action="file/userreg.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
              <label for="uname"><i class="fas fa-user"></i> Full Name *</label>
              <input type="text" class="form-control" id="uname" name="uname" 
                     placeholder="Enter your full name" required minlength="3" maxlength="30">
              <p class="info-text">Minimum 3 characters, maximum 30 characters</p>
            </div>

            <div class="form-group">
              <label for="ucity"><i class="fas fa-map-marker-alt"></i> City *</label>
              <input type="text" class="form-control" id="ucity" name="ucity" 
                     placeholder="Enter your city" required minlength="3" maxlength="20">
              <p class="info-text">Minimum 3 characters, maximum 20 characters</p>
            </div>

            <div class="form-group">
              <label for="uphone"><i class="fas fa-phone"></i> Phone Number *</label>
              <input type="tel" class="form-control" id="uphone" name="uphone" 
                     placeholder="Enter your phone number" required pattern="[0,6-9]{1}[0-9]{9,11}">
              <p class="info-text">Must start with 0, 6, 7, 8 or 9 (10-12 digits)</p>
            </div>

            <div class="form-group">
              <label for="uemail"><i class="fas fa-envelope"></i> Email Address *</label>
              <input type="email" class="form-control" id="uemail" name="uemail" 
                     placeholder="Enter your email" required pattern=".+@gmail.com" minlength="13" maxlength="30">
              <p class="info-text">Must be a valid Gmail address</p>
            </div>

            <div class="form-group">
              <label for="upassword"><i class="fas fa-lock"></i> Password *</label>
              <input type="password" class="form-control" id="upassword" name="upassword"
                     placeholder="Create a strong password" required minlength="6">
              <p class="info-text">Minimum 6 characters</p>
            </div>

            <div class="form-group">
              <label for="date_of_birth"><i class="fas fa-calendar-alt"></i> Date of Birth</label>
              <input type="date" class="form-control" id="date_of_birth" name="date_of_birth">
            </div>

            <div class="form-group">
              <label for="gender"><i class="fas fa-venus-mars"></i> Gender</label>
              <select class="form-control" id="gender" name="gender">
                <option value="">Select Gender</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
                <option value="OTHER">Other</option>
              </select>
            </div>

            <div class="form-group">
              <label for="nationality"><i class="fas fa-flag"></i> Nationality</label>
              <input type="text" class="form-control" id="nationality" name="nationality"
                     placeholder="Enter your nationality" maxlength="50">
            </div>

            <div class="form-group">
              <label for="pdf_file"><i class="fas fa-file-pdf"></i> KYC Document (PDF) *</label>
              <input type="file" class="form-control-file" id="pdf_file" name="pdf_file"
                     accept="application/pdf" required>
              <p class="info-text">Upload your ID proof as PDF (required for verification)</p>
            </div>

            <button type="submit" name="uregister" class="btn-register" title="Create your passenger account">
              Create Passenger Account
            </button>
          </form>
        </div>

        <!-- Airport Agent Registration -->
        <div class="tab-pane fade" id="agent" role="tabpanel">
          <form action="file/agentreg.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
              <label for="aid"><i class="fas fa-id-card"></i> Personal ID *</label>
              <input type="text" class="form-control" id="aid" name="aid" 
                     placeholder="e.g., ABC123456789" required pattern="[A-Z]{3}[0-9]{9}">
              <p class="info-text">Format: 3 letters + 9 digits (e.g., ABC123456789)</p>
            </div>

            <div class="form-group">
              <label for="aname"><i class="fas fa-user"></i> Full Name *</label>
              <input type="text" class="form-control" id="aname" name="aname" 
                     placeholder="Enter your full name" required minlength="3" maxlength="30">
              <p class="info-text">Minimum 3 characters, maximum 30 characters</p>
            </div>

            <div class="form-group">
              <label for="acity"><i class="fas fa-map-marker-alt"></i> City *</label>
              <input type="text" class="form-control" id="acity" name="acity" 
                     placeholder="Enter your city" required minlength="3" maxlength="20">
              <p class="info-text">Minimum 3 characters, maximum 20 characters</p>
            </div>

            <div class="form-group">
              <label for="aphone"><i class="fas fa-phone"></i> Phone Number *</label>
              <input type="tel" class="form-control" id="aphone" name="aphone" 
                     placeholder="Enter your phone number" required pattern="[0,6-9]{1}[0-9]{9,11}">
              <p class="info-text">Must start with 0, 6, 7, 8 or 9 (10-12 digits)</p>
            </div>

            <div class="form-group">
              <label for="aemail"><i class="fas fa-envelope"></i> Email Address *</label>
              <input type="email" class="form-control" id="aemail" name="aemail" 
                     placeholder="Enter your email" required>
              <p class="info-text">Use your official email address</p>
            </div>

            <div class="form-group">
              <label for="apassword"><i class="fas fa-lock"></i> Password *</label>
              <input type="password" class="form-control" id="apassword" name="apassword" 
                     placeholder="Create a strong password" required minlength="6">
              <p class="info-text">Minimum 6 characters</p>
            </div>

            <button type="submit" name="aregister" class="btn-register" title="Create airport agent account">
              Create Agent Account
            </button>
          </form>
        </div>
      </div>

      <!-- Footer Section -->
      <div class="login-footer">
        <p>Already have an account?</p>
        <a href="loginasrs.php" class="register-btn">
          <i class="fas fa-sign-in-alt"></i> Sign In Now
        </a>
        <p style="font-size: 0.85em; margin-top: 15px; color: #a0a0a0;">
          Questions? <a href="contact.php">Contact Support</a>
        </p>
      </div>
    </div>
  </div>
  </main>

  <?php require 'footer.php' ?>
</body>
</html>