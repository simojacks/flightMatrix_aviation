<?php 
    session_start();
    require 'file/DbSecure.php';
    
    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }
    
    // Get statistics
    $db = new DbSecure();
    
    $stats = [
        'total_agents' => 0,
        'total_flights' => 0,
        'total_passengers' => 0,
        'total_bookings' => 0,
        'pending_bookings' => 0,
        'cancelled_bookings' => 0,
        'total_seats' => 0,
        'booked_seats' => 0
    ];
    
    try {
        // Get total agents
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM agents", []);
        $stats['total_agents'] = $result['count'] ?? 0;
        
        // Get total flights
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM flights", []);
        $stats['total_flights'] = $result['count'] ?? 0;
        
        // Get total passengers
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM passengers", []);
        $stats['total_passengers'] = $result['count'] ?? 0;
        
        // Get total bookings
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM bookings", []);
        $stats['total_bookings'] = $result['count'] ?? 0;
        
        // Get pending bookings
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'PENDING'", []);
        $stats['pending_bookings'] = $result['count'] ?? 0;
        
        // Get cancelled bookings
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'CANCELLED'", []);
        $stats['cancelled_bookings'] = $result['count'] ?? 0;
        
        // Get total seats
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM seats", []);
        $stats['total_seats'] = $result['count'] ?? 0;
        
        // Get booked seats
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM bookings WHERE booking_status IN ('CONFIRMED', 'RESERVED')", []);
        $stats['booked_seats'] = $result['count'] ?? 0;
    } catch (Exception $e) {
        // Handle errors gracefully
    }
    
    $db->disconnect();
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Admin Dashboard"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Admin Dashboard</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark agent-layout">
    <div class="container-fluid">
      <a class="navbar-brand" href="admin_dashboard.php"><i class="fas fa-plane"></i> FlightMatrix Aviation</a>
      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto">
          <li class="nav-item">
            <a class="nav-link" href="admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="admin_agents.php"><i class="fas fa-user-tie"></i> Agents</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="admin_flights.php"><i class="fas fa-plane-departure"></i> Flights</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="admin_passengers.php"><i class="fas fa-users"></i> Passengers</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="admin_bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="admin_seats.php"><i class="fas fa-chair"></i> Seats</a>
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
        <h1><i class="fas fa-wave-hand"></i> Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator'); ?>!</h1>
        <p>Manage flights, agents, passengers, bookings, and seats efficiently</p>
      </div>

      <!-- Statistics Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">👥</div>
          <div class="stat-label">Total Agents</div>
          <div class="stat-value"><?php echo $stats['total_agents']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">✈️</div>
          <div class="stat-label">Total Flights</div>
          <div class="stat-value"><?php echo $stats['total_flights']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">🚶</div>
          <div class="stat-label">Total Passengers</div>
          <div class="stat-value"><?php echo $stats['total_passengers']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">📋</div>
          <div class="stat-label">Total Bookings</div>
          <div class="stat-value"><?php echo $stats['total_bookings']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">⏳</div>
          <div class="stat-label">Pending Bookings</div>
          <div class="stat-value"><?php echo $stats['pending_bookings']; ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">❌</div>
          <div class="stat-label">Cancelled Bookings</div>
          <div class="stat-value"><?php echo $stats['cancelled_bookings']; ?></div>
        </div>

      </div>

      <!-- Management Sections -->
      <div class="management-section">
        <h2 class="section-title"><i class="fas fa-tasks"></i> Management Modules</h2>
        <div class="management-grid">
          <!-- Agents Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">👔</div>
            <div class="card-title">Agents Management</div>
            <div class="card-description">View and manage all system agents, assign permissions, and monitor agent activities</div>
            <a href="admin_agents.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Manage Agents
            </a>
          </div>

          <!-- Flights Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">✈️</div>
            <div class="card-title">Flights Management</div>
            <div class="card-description">Create, modify, and manage all flights; set prices and aircraft details</div>
            <a href="admin_flights.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Manage Flights
            </a>
          </div>

          <!-- Passengers Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">👥</div>
            <div class="card-title">Passengers Management</div>
            <div class="card-description">View all passengers, manage their accounts, and track booking history</div>
            <a href="admin_passengers.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Manage Passengers
            </a>
          </div>
          <!-- Seats Management -->
          <div class="management-card agent-layout">
            <div class="card-icon">🪑</div>
            <div class="card-title">Seats Management</div>
            <div class="card-description">Block, unblock, and manage seat availability across all flights</div>
            <a href="admin_seats.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> Manage Seats
            </a>
          </div>

          <!-- System Status -->
          <div class="management-card agent-layout">
            <div class="card-icon">⚙️</div>
            <div class="card-title">System Status</div>
            <div class="card-description">Monitor system health, database status, and application performance</div>
            <a href="system_status.php" class="management-btn agent-layout">
              <i class="fas fa-arrow-right"></i> View Status
            </a>
          </div>
        </div>
      </div>

      <!-- Admin Information Section -->
      <div class="info-section">
        <h3><i class="fas fa-id-card"></i> Administrator Information</h3>
        <div class="info-row">
          <div class="info-item">
            <div class="info-label">Admin Name</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator'); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Admin Email</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['admin_email']); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Admin ID</div>
            <div class="info-value"><?php echo htmlspecialchars($_SESSION['admin_id'] ?? 'N/A'); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Login Time</div>
            <div class="info-value"><?php echo date('M d, Y H:i'); ?></div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require 'footer.php'; ?>
</body>
</html>
