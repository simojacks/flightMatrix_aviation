<?php
    session_start();
    require 'file/DbSecure.php';
    require_once 'production_readiness.php';

    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }

    // Initialize statistics
    $stats = [
        'total_passengers' => 0,
        'total_agents' => 0,
        'total_flights' => 0,
        'total_bookings' => 0,
        'confirmed_bookings' => 0,
        'system_status' => 'Operational'
    ];

    // Initialize production readiness checks
    $prodChecks = [];
    $passedCount = 0;
    $totalCount = 0;
    $passPercentage = 0;

    try {
        $db = new DbSecure();

        // Get total passengers
        $passengers = $db->fetchAll("SELECT COUNT(*) as count FROM passengers");
        $stats['total_passengers'] = $passengers[0]['count'] ?? 0;

        // Get total agents
        $agents = $db->fetchAll("SELECT COUNT(*) as count FROM agents");
        $stats['total_agents'] = $agents[0]['count'] ?? 0;

        // Get total flights
        $flights = $db->fetchAll("SELECT COUNT(*) as count FROM flights");
        $stats['total_flights'] = $flights[0]['count'] ?? 0;

        // Get booking statistics
        $bookings = $db->fetchAll("SELECT COUNT(*) as total, SUM(CASE WHEN booking_status = 'CONFIRMED' THEN 1 ELSE 0 END) as confirmed FROM bookings");
        $stats['total_bookings'] = $bookings[0]['total'] ?? 0;
        $stats['confirmed_bookings'] = $bookings[0]['confirmed'] ?? 0;

        $db->disconnect();

        // Run production readiness checks
        $checker = new ProductionReadinessCheck();
        $checker->runChecks();
        $prodChecks = $checker->getChecks();
        $passedCount = $checker->getPassedCount();
        $totalCount = $checker->getTotalCount();
        $passPercentage = $checker->getPassPercentage();

    } catch (Exception $e) {
        error_log("Error fetching system stats: " . $e->getMessage());
        $stats['system_status'] = 'Warning: Database connection issue';
    }
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - System Status"; ?>
<?php require 'head.php'; ?>
<head>
  <title>System Status</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
 
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary admin-layout">
    <a class="navbar-brand" href="#">✈ FlightMatrix Aviation</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_dashboard.php" style="transition: all 0.3s ease;"><i class="fas fa-chart-line"></i> Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_agents.php" style="transition: all 0.3s ease;"><i class="fas fa-users-cog"></i> Agents</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_passengers.php" style="transition: all 0.3s ease;"><i class="fas fa-users"></i> Passengers</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_flights.php" style="transition: all 0.3s ease;"><i class="fas fa-plane-departure"></i> Flights</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_bookings.php" style="transition: all 0.3s ease;"><i class="fas fa-book"></i> Bookings</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-cyan active" href="system_status.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-heartbeat"></i> System Status</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<main>
  <!-- Page Header -->
  <div class="page-header-system">
    <h2><i class="fas fa-heartbeat"></i> System Status & Readiness</h2>
  </div>

  <div class="admin-content-wrapper">
    <a href="admin_dashboard.php" class="back-button">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <!-- System Status Indicator Card -->
    <div class="admin-table-card system-status-card">
      <div class="system-status-header">
        <h2>
          <i class="fas fa-heartbeat"></i>
          System Health
        </h2>
      </div>

      <!-- Status Banner -->
      <div class="system-status-banner">
        <div class="status-indicator-dot"></div>
        <div class="status-info">
          <div class="status-title">System Status: <span class="status-badge-system operational">Operational</span></div>
          <div class="status-time"><i class="fas fa-clock"></i> Last updated: <?php echo date('M d, Y H:i:s'); ?></div>
        </div>
      </div>

    <!-- PRODUCTION READINESS CHECKLIST - MAIN FOCUS -->
    <div class="admin-table-card system-status-card">
      <div class="system-status-header">
        <h2>
          <i class="fas fa-rocket"></i>
          Production Readiness Checklist <span class="badge badge-info"><?php echo round($passPercentage, 1); ?>% Ready</span>
        </h2>
      </div>

      <table class="checklist-table">
        <thead>
          <tr>
            <th>Requirement</th>
            <th>Status</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if (!empty($prodChecks)) {
              foreach ($prodChecks as $check) {
                  $status = $check['status'];
                  $statusClass = '';
                  $statusBadge = '';
                  $icon = '';

                  if ($status === 'PASS') {
                      $statusClass = 'check-pass';
                      $statusBadge = '<span class="badge badge-success">✓ Pass</span>';
                      $icon = '<i class="fas fa-check-circle"></i>';
                  } elseif ($status === 'FAIL') {
                      $statusClass = 'check-fail';
                      $statusBadge = '<span class="badge badge-danger">✗ Fail</span>';
                      $icon = '<i class="fas fa-times-circle"></i>';
                  } else {
                      $statusClass = 'check-warning';
                      $statusBadge = '<span class="badge badge-warning">⚠️ Warning</span>';
                      $icon = '<i class="fas fa-exclamation-triangle"></i>';
                  }

                  echo '<tr class="' . $statusClass . '">';
                  echo '<td>' . $icon . ' ' . htmlspecialchars($check['check']) . '</td>';
                  echo '<td>' . $statusBadge . '</td>';
                  echo '<td>' . htmlspecialchars($check['details']) . '</td>';
                  echo '</tr>';
              }
          }
          ?>
        </tbody>
      </table>

      <!-- Summary Stats -->
      <div class="readiness-summary" style="margin-top: 20px; padding: 20px; background: linear-gradient(135deg, #f5f7fa, #fff); border-radius: 10px; border-left: 4px solid #0d6efd;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
          <?php
          $failCount = 0;
          $warningCount = 0;
          if (!empty($prodChecks)) {
              foreach ($prodChecks as $check) {
                  if ($check['status'] === 'FAIL') $failCount++;
                  elseif ($check['status'] === 'WARN') $warningCount++;
              }
          }
          ?>
          <div style="text-align: center;">
            <div style="font-size: 28px; font-weight: 700; color: #28A745;"><?php echo $passedCount; ?>/<?php echo $totalCount; ?></div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">Checks Passed</div>
          </div>
          <div style="text-align: center;">
            <div style="font-size: 28px; font-weight: 700; color: #DC3545;"><?php echo $failCount; ?></div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">Critical Issues</div>
          </div>
          <div style="text-align: center;">
            <div style="font-size: 28px; font-weight: 700; color: #FFC107;"><?php echo $warningCount; ?></div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">Warnings</div>
          </div>
          <div style="text-align: center;">
            <div style="font-size: 28px; font-weight: 700; color: #0d6efd;"><?php echo round($passPercentage, 1); ?>%</div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">Overall Ready</div>
          </div>
        </div>
      </div>
    </div>


    <!-- ACTION ITEMS TABLE -->
   

  </div>
</main>

<style>
/* Checklist Table Styles */
.checklist-table {
  width: 100%;
  border-collapse: collapse;
}

.checklist-table thead {
  background: linear-gradient(135deg, #667eea, #764ba2);
  color: white;
}

.checklist-table th {
  padding: 18px 18px;
  text-align: left;
  font-weight: 600;
  font-size: 16px;
}

.checklist-table td {
  padding: 16px 18px;
  border-bottom: 1px solid #e0e0e0;
  font-size: 15px;
  font-weight: 600;
}

.checklist-table tbody tr:hover {
  background: #f9f9f9;
}

.checklist-table tr.check-pass { border-left: 4px solid #28A745; }
.checklist-table tr.check-fail { border-left: 4px solid #DC3545; }
.checklist-table tr.check-warning { border-left: 4px solid #FFC107; }

/* Action Table Styles */
.action-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 0;
}

.action-table thead {
  background: #f5f5f5;
  border-bottom: 2px solid #ddd;
}

.action-table th {
  padding: 12px 14px;
  text-align: left;
  font-weight: 600;
  font-size: 13px;
  color: #0a3d62;
}

.action-table td {
  padding: 11px 14px;
  border-bottom: 1px solid #e0e0e0;
  font-size: 12px;
  font-weight: 500;
}

.action-table tbody tr:hover {
  background: #f9f9f9;
}

.action-critical thead { background: rgba(220, 53, 69, 0.08); border-bottom-color: #DC3545; }
.action-critical tr { border-left: 3px solid #DC3545; }

.action-medium thead { background: rgba(255, 193, 7, 0.08); border-bottom-color: #FFC107; }
.action-medium tr { border-left: 3px solid #FFC107; }

.action-low thead { background: rgba(0, 217, 255, 0.08); border-bottom-color: #00d9ff; }
.action-low tr { border-left: 3px solid #00d9ff; }

/* Responsive */
@media (max-width: 768px) {
  .checklist-table, .action-table {
    font-size: 14px;
  }

  .checklist-table th, .action-table th {
    padding: 14px;
    font-size: 15px;
  }

  .checklist-table td, .action-table td {
    padding: 12px 14px;
  }
}

@media (max-width: 576px) {
  .checklist-table, .action-table {
    font-size: 12px;
  }

  .checklist-table th, .action-table th {
    padding: 12px;
    font-size: 13px;
  }

  .checklist-table td, .action-table td {
    padding: 10px 12px;
  }
}
</style>

  </div>
</main>

<style>
/* Requirements Overview Styles */
.requirements-overview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 15px;
  margin-bottom: 25px;
}

.requirement-card {
  text-align: center;
  padding: 18px;
  border-radius: 10px;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
}

.requirement-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.req-complete { background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(52, 211, 153, 0.1)); border-color: #28A745; }
.req-warning { background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(253, 180, 92, 0.1)); border-color: #FFC107; }

.req-percentage { font-size: 28px; font-weight: 700; color: #0a3d62; margin-bottom: 5px; }
.req-label { font-weight: 600; color: #0a3d62; font-size: 13px; margin-bottom: 3px; }
.req-subtext { font-size: 11px; color: #666; }

/* Features */
.features-section {
  margin-bottom: 25px;
  padding: 20px;
  background: linear-gradient(135deg, rgba(10, 61, 98, 0.03), rgba(0, 217, 255, 0.03));
  border-radius: 10px;
  border-left: 4px solid #00d9ff;
}

.section-title {
  margin-bottom: 15px;
  color: #0a3d62;
  font-weight: 600;
  font-size: 14px;
}

.features-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 12px;
}

.feature-item {
  display: flex;
  gap: 10px;
  padding: 12px;
  border-radius: 8px;
  background: #fff;
  border: 1px solid #e8e8e8;
  font-size: 12px;
}

.feature-item i { font-size: 16px; min-width: 18px; margin-top: 2px; }
.feature-complete i { color: #28A745; }
.feature-pending i { color: #FFC107; }

.feature-name { font-weight: 600; color: #0a3d62; display: block; margin-bottom: 2px; }
.feature-status { color: #666; }

/* Checklist */
.readiness-checklist {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 12px;
}

.check-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  border-radius: 8px;
  border-left: 4px solid;
  background: #f9f9f9;
  font-size: 13px;
}

.check-pass { border-color: #28A745; }
.check-pass i { color: #28A745; }
.check-fail { border-color: #DC3545; }
.check-fail i { color: #DC3545; }
.check-warning { border-color: #FFC107; }
.check-warning i { color: #FFC107; }

/* Gaps */
.gaps-section { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #e8e8e8; }
.gaps-section:last-child { border-bottom: none; }

.gaps-title { margin-bottom: 12px; color: #0a3d62; font-weight: 600; font-size: 14px; }

.gap-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px;
  margin-bottom: 10px;
  border-radius: 8px;
  border-left: 4px solid;
  background: #f9f9f9;
  font-size: 12px;
}

.gap-critical { border-color: #DC3545; background: rgba(220, 53, 69, 0.05); }
.gap-medium { border-color: #FFC107; background: rgba(255, 193, 7, 0.05); }

.gap-item i { font-size: 16px; min-width: 18px; margin-top: 2px; }
.gap-critical i { color: #DC3545; }
.gap-medium i { color: #FFC107; }

.gap-item strong { color: #0a3d62; display: block; margin-bottom: 2px; }

@media (max-width: 768px) {
  .requirements-overview-grid { grid-template-columns: repeat(2, 1fr); }
  .features-list { grid-template-columns: 1fr; }
  .readiness-checklist { grid-template-columns: 1fr; }
}
</style>




</body>
  <?php require 'footer.php'; ?>
</html>
