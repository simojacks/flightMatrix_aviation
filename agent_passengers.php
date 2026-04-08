<?php 
    session_start();
    require 'file/connection.php';
    $conn = new Connection();
    
    // Check if agent is logged in
    if(!isset($_SESSION['aemail'])){
        header("location:loginasrs.php?error=Please login first");
        exit;
    }
    
    // Get all passengers with booking count and latest booking status
    $passengers = $conn->fetchAll("
        SELECT p.*, 
               COUNT(DISTINCT pd.p_pnr) as booking_count,
               (SELECT pd2.p_status FROM passenger_details pd2
                INNER JOIN user_bookings ub2 ON pd2.p_pnr = ub2.p_pnr
                WHERE ub2.uid = p.passenger_id 
                ORDER BY pd2.created_at DESC LIMIT 1) as latest_booking_status,
               (SELECT py2.payment_status FROM payments py2
                INNER JOIN bookings b2 ON py2.booking_id = b2.booking_id
                INNER JOIN user_bookings ub2 ON b2.flight_id IN (SELECT p_fid FROM passenger_details WHERE p_pnr = ub2.p_pnr)
                WHERE ub2.uid = p.passenger_id
                ORDER BY py2.created_at DESC LIMIT 1) as latest_payment_status
        FROM passengers p
        LEFT JOIN user_bookings ub ON p.passenger_id = ub.uid
        LEFT JOIN passenger_details pd ON ub.p_pnr = pd.p_pnr
        GROUP BY p.passenger_id
        ORDER BY p.passenger_id DESC
    ");
    
    // Update latest_booking_status to show "Verified" if payment is verified
    foreach($passengers as &$passenger) {
        if($passenger['latest_payment_status'] === 'VERIFIED') {
            $passenger['latest_booking_status'] = 'Verified';
        }
    }
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Agent | Passengers Management"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Agent - Manage Passengers</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 

</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary agent-layout" 
       style="box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37); border-bottom: 2px solid var(--kenya-cyan);">
    <div class="container-fluid">
      <a class="navbar-brand text-cyan agent-layout" href="agent_dashboard.php" 
         style="font-weight: bold; font-size: 1.3em; text-shadow: 0 0 20px rgba(0, 217, 255, 0.5);">
         <i class="fas fa-plane"></i> FlightMatrix Aviation
      </a>
      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto">
          <li class="nav-item">
            <a class="nav-link text-light" href="agent_dashboard.php" style="transition: all 0.3s ease;"><i class="fas fa-chart-line"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-light" href="agent_flights.php" style="transition: all 0.3s ease;"><i class="fas fa-plane-departure"></i> Flights</a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-cyan active" href="agent_passengers.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-users"></i> Passengers</a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease;"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main>
    <!-- Page Header -->
    <div class="page-header-passengers">
      <h2><i class="fas fa-users"></i> Passengers Management</h2>
    </div>

    <div class="container" style="max-width: 1200px; margin-left: auto; margin-right: auto;">
      <a href="agent_dashboard.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
      </a>

      <!-- Passengers Table Card -->
      <div class="passengers-table-card">
        <h2>
          <i class="fas fa-users"></i>
          All Passengers
          <?php if(!empty($passengers) && count($passengers) > 0): ?>
            <span class="passengers-count"><?php echo count($passengers); ?> Passenger<?php echo count($passengers) != 1 ? 's' : ''; ?></span>
          <?php endif; ?>
        </h2>

        <?php if(!empty($passengers) && count($passengers) > 0): ?>
          <div class="table-responsive passengers-table-shell">
            <table class="agent-passengers-table">
              <colgroup>
                <col class="col-id">
                <col class="col-name">
                <col class="col-email">
                <col class="col-phone">
                <col class="col-status">
                <col class="col-bookings">
                <col class="col-latest">
                <col class="col-actions">
              </colgroup>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Full Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Status</th>
                  <th>Bookings</th>
                  <th>Latest Booking</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($passengers as $passenger): ?>
                  <?php
                    $passengerId = isset($passenger['passenger_id']) ? htmlspecialchars($passenger['passenger_id']) : 'N/A';
                    $fullName = isset($passenger['full_name']) && trim($passenger['full_name']) !== '' ? htmlspecialchars($passenger['full_name']) : 'N/A';
                    $email = isset($passenger['email']) && trim($passenger['email']) !== '' ? htmlspecialchars($passenger['email']) : 'N/A';
                    $phone = isset($passenger['phone']) && trim($passenger['phone']) !== '' ? htmlspecialchars($passenger['phone']) : 'N/A';
                    $bookingCount = isset($passenger['booking_count']) ? intval($passenger['booking_count']) : 0;
                  ?>
                  <tr>
                    <td class="passenger-id-cell" data-label="ID">
                      <span class="passenger-id"><?php echo $passengerId; ?></span>
                    </td>
                    <td data-label="Full Name">
                      <div class="table-primary-text"><?php echo $fullName; ?></div>
                    </td>
                    <td data-label="Email">
                      <div class="table-primary-text table-text-break"><?php echo $email; ?></div>
                    </td>
                    <td data-label="Phone">
                      <div class="table-primary-text"><?php echo $phone; ?></div>
                    </td>
                    <td data-label="Status">
                      <?php 
                        $status = isset($passenger['status']) ? $passenger['status'] : 'Active';
                        if($status === 'Active') {
                          echo '<span class="status-badge confirmed">Active</span>';
                        } elseif($status === 'Inactive') {
                          echo '<span class="status-badge">Inactive</span>';
                        } elseif($status === 'Suspended') {
                          echo '<span class="status-badge pending">Suspended</span>';
                        } else {
                          echo '<span class="status-badge">Active</span>';
                        }
                      ?>
                    </td>
                    <td data-label="Bookings">
                      <div class="bookings-metric"><?php echo $bookingCount; ?></div>
                    </td>
                    <td data-label="Latest Booking">
                      <?php 
                        $latest = isset($passenger['latest_booking_status']) ? $passenger['latest_booking_status'] : 'Verified';
                        if($latest === 'Verified') {
                          echo '<span class="status-badge confirmed">✓ Verified</span>';
                        } elseif(strpos($latest, 'Pending') !== false) {
                          echo '<span class="status-badge pending">Pending</span>';
                        } elseif($latest === 'Paid') {
                          echo '<span class="status-badge confirmed">Paid</span>';
                        } elseif($latest === 'Ticket Issued') {
                          echo '<span class="status-badge confirmed">Issued</span>';
                        } elseif($latest === 'Completed') {
                          echo '<span class="status-badge">Completed</span>';
                        } elseif($latest === 'Cancelled') {
                          echo '<span class="status-badge cancelled">Cancelled</span>';
                        } else {
                          echo '<span class="status-badge confirmed">✓ Verified</span>';
                        }
                      ?>
                    </td>
                    <td data-label="Actions">
                      <button class="btn btn-action btn-view-passenger" data-toggle="modal" data-target="#userModal<?php echo $passenger['passenger_id']; ?>">
                        <i class="fas fa-eye"></i> View
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Results Summary -->
          <div class="passengers-results-summary">
            <i class="fas fa-info-circle"></i>
            <span><strong>Results Summary:</strong> Showing <?php echo count($passengers); ?> passenger<?php echo count($passengers) != 1 ? 's' : ''; ?> in the system.</span>
          </div>

        <?php else: ?>
          <div class="no-passengers-message">
            <i class="fas fa-search"></i>
            <h4>No Passengers Found</h4>
            <p>There are no passengers registered in the system yet.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Modals - Placed Outside Table -->
  <?php
    if(!empty($passengers) && count($passengers) > 0){
      foreach($passengers as $passenger){
  ?>
  <!-- Modal - View Details Pane -->
  <div class="modal fade" id="userModal<?php echo $passenger['passenger_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="userModalLabel<?php echo $passenger['passenger_id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="userModalLabel<?php echo $passenger['passenger_id']; ?>">Passenger Details</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <h6 class="mb-3">Personal Information</h6>
          <p><strong>Name:</strong> <?php echo $passenger['full_name']; ?></p>
          <p><strong>Email:</strong> <?php echo $passenger['email']; ?></p>
          <p><strong>Phone:</strong> <?php echo $passenger['phone']; ?></p>
          <p><strong>DOB:</strong> <?php echo $passenger['date_of_birth']; ?></p>
          <p><strong>Nationality:</strong> <?php echo $passenger['nationality']; ?></p>
          <p><strong>Gender:</strong> <?php echo $passenger['gender']; ?></p>
          <p><strong>Status:</strong> <?php echo $passenger['status']; ?></p>
          
          <hr>
          <h6 class="mb-3">Booking History</h6>
          <p><strong>Total Bookings:</strong> <?php echo $passenger['booking_count']; ?></p>
          <?php
            $booking_history = $conn->fetchAll("
                SELECT DISTINCT pd.p_pnr, pd.p_fid, pd.p_status, pd.created_at,
                       f.flight_number, f.airline_name, f.departure_time, f.arrival_time,
                       py.payment_status, b.booking_id
                FROM user_bookings ub
                INNER JOIN passenger_details pd ON ub.p_pnr = pd.p_pnr
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                LEFT JOIN bookings b ON pd.p_fid = b.flight_id AND b.passenger_id = :uid
                LEFT JOIN payments py ON b.booking_id = py.booking_id
                WHERE ub.uid = :uid 
                ORDER BY pd.created_at DESC 
                LIMIT 5
            ", [':uid' => $passenger['passenger_id']]);
            
            if(!empty($booking_history)){
                echo '<div class="table-responsive"><table class="table table-sm table-striped">';
                echo '<thead><tr><th>PNR</th><th>Flight</th><th>Booked</th><th>Status</th></tr></thead><tbody>';
                foreach($booking_history as $booking){
                    $status_badge = '';
                    // Show "Verified" if payment is verified (regardless of other status)
                    if($booking['payment_status'] == 'VERIFIED') {
                        $status_badge = '<span class="badge badge-success">✓ Verified</span>';
                    } else if(strpos($booking['p_status'], 'Pending') !== false) {
                        $status_badge = '<span class="badge badge-warning">' . $booking['p_status'] . '</span>';
                    } else if($booking['p_status'] == 'Paid') {
                        $status_badge = '<span class="badge badge-info">Paid</span>';
                    } else if($booking['p_status'] == 'Ticket Issued') {
                        $status_badge = '<span class="badge badge-success">Issued</span>';
                    } else if($booking['p_status'] == 'Completed') {
                        $status_badge = '<span class="badge badge-secondary">Completed</span>';
                    } else if($booking['p_status'] == 'Cancelled') {
                        $status_badge = '<span class="badge badge-danger">Cancelled</span>';
                    }
                    $flight_display = ($booking['flight_number'] ?? 'N/A') . ' (' . ($booking['airline_name'] ?? 'N/A') . ')';
                    echo '<tr>';
                    echo '<td>' . ($booking['p_pnr'] ?? 'N/A') . '</td>';
                    echo '<td>' . $flight_display . '</td>';
                    echo '<td>' . (isset($booking['created_at']) ? date('M d, Y', strtotime($booking['created_at'])) : 'N/A') . '</td>';
                    echo '<td>' . $status_badge . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
            } else {
                echo '<p class="text-muted">No bookings found.</p>';
            }
          ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-info" style="background: linear-gradient(135deg, var(--accent-blue), var(--secondary-blue)); color: #fff; border: none; padding: 10px 24px; border-radius: 10px; font-weight: 600;" data-dismiss="modal">Close</button>
        </div>
    </div>
  </div>
  <?php
      }
    }
  ?>
  <?php require 'footer.php'; ?>
</body>
</html>
