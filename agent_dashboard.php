<?php 
    session_start();
    require 'file/agent_handlers.php';
    
    // Check if agent is logged in
    if(!isset($_SESSION['aemail'])){
        header("location:loginasrs.php?error=Please login first");
        exit;
    }
    
    // Get statistics
    $agent = new AgentHandler();
    $stats = $agent->getReservationStats();
    $agent->disconnect();
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Agent Dashboard"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Agent Dashboard</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark agent-layout">
    <div class="container-fluid">
      <a class="navbar-brand" href="agent_dashboard.php"><i class="fas fa-plane"></i> FlightMatrix Aviation</a>
      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto">
          <li class="nav-item">
            <a class="nav-link" href="agent_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="agent_flights.php"><i class="fas fa-plane-departure"></i> Flights</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="agent_passengers.php"><i class="fas fa-users"></i> Passengers</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="agent_payment_verification.php"><i class="fas fa-credit-card"></i> Verify Payments</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="agent_scan_qr.php"><i class="fas fa-qrcode"></i> Scan QR Code</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="loginasrs.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="dashboard-theme agent-layout">
    <div class="container-fluid">
      <!-- Welcome Section -->
      <div class="welcome-section">
        <h1><i class="fas fa-wave-hand"></i> Welcome, <?php echo htmlspecialchars($_SESSION['aname']); ?>!</h1>
        <p>Manage flights, passengers, payments, and reservations efficiently</p>
      </div>

      <!-- Statistics Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">📊</div>
          <div class="stat-label">Total Reservations</div>
          <div class="stat-value"><?php echo $stats['total_reservations']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">✈️</div>
          <div class="stat-label">Total Flights</div>
          <div class="stat-value"><?php echo $stats['total_flights']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">👥</div>
          <div class="stat-label">Total Passengers</div>
          <div class="stat-value"><?php echo $stats['total_passengers']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">❌</div>
          <div class="stat-label">Cancelled Reservations</div>
          <div class="stat-value"><?php echo $stats['cancelled']; ?></div>
        </div>
      </div>

      <!-- Management Sections -->
      <div class="management-section">
        <h2 class="section-title"><i class="fas fa-tasks"></i> Management Modules</h2>
        <div class="management-grid">
          <!-- Flights Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">✈️</div>
            <div class="card-title">Flights Management</div>
            <div class="card-description">View all available flights with seat occupancy and comprehensive booking details</div>
            <a href="agent_flights.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> View Flights
            </a>
          </div>

          <!-- Passengers Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">👥</div>
            <div class="card-title">Passengers Management</div>
            <div class="card-description">View all system passengers and manage their booking history</div>
            <a href="agent_passengers.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Manage Passengers
            </a>
          </div>

          <!-- Payment Verification -->
          <div class="management-card agent-layout">
            <div class="card-icon">💳</div>
            <div class="card-title">Payment Verification</div>
            <div class="card-description">Verify and manage all passenger payment transactions securely</div>
            <a href="agent_payment_verification.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Verify Payments
            </a>
          </div>

          <!-- QR Code Scanning -->
          <div class="management-card agent-layout">
            <div class="card-icon">📱</div>
            <div class="card-title">QR Code Verification</div>
            <div class="card-description">Scan passenger booking QR codes to verify reservations quickly</div>
            <a href="agent_scan_qr.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Scan QR Code
            </a>
          </div>
        </div>
      </div>

      <!-- Agent Information Section -->
      <div class="info-section">
        <h3><i class="fas fa-id-card"></i> Agent Information</h3>
        <div class="info-row">
          <div class="info-item">
            <div class="info-label">Agent Name</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['aname']); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Agent Email</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['aemail']); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Agent ID</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['aid'] ?? 'N/A'); ?></div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require 'footer.php'; ?>
</body>
</html>
