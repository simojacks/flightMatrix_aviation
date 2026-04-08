<?php 
    session_start();
    require 'file/connection.php';
    $conn = new Connection();

    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }

    // Handle delete passenger action
    $delete_message = '';
    if(isset($_POST['delete_passenger'])) {
        $passenger_id = intval($_POST['passenger_id']);
        
        try {
            // Delete passenger details through user_bookings relationship
            $conn->executeQuery("DELETE FROM passenger_details WHERE p_pnr IN (SELECT p_pnr FROM user_bookings WHERE uid = :uid)", [':uid' => $passenger_id]);
            
            // Delete related bookings
            $conn->executeQuery("DELETE FROM user_bookings WHERE uid = :uid", [':uid' => $passenger_id]);
            
            // Delete passenger
            $conn->executeQuery("DELETE FROM passengers WHERE passenger_id = :passenger_id", [':passenger_id' => $passenger_id]);
            
            $delete_message = '<div class="alert alert-success alert-dismissible fade show" role="alert"><strong>Success!</strong> Passenger deleted successfully.<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
        } catch(Exception $e) {
            $delete_message = '<div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Error!</strong> Failed to delete passenger: ' . htmlspecialchars($e->getMessage()) . '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
        }
    }

    // Get search and filter parameters
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';

    // Build query based on filters
    $whereClause = "1=1";
    $params = [];
    
    if(!empty($searchTerm)) {
        $whereClause .= " AND (p.full_name LIKE :search_name OR p.email LIKE :search_email OR p.passenger_id LIKE :search_id OR p.phone LIKE :search_phone)";
        $params[':search_name'] = '%' . $searchTerm . '%';
        $params[':search_email'] = '%' . $searchTerm . '%';
        $params[':search_id'] = '%' . $searchTerm . '%';
        $params[':search_phone'] = '%' . $searchTerm . '%';
    }
    
    if($statusFilter !== 'all') {
        $whereClause .= " AND p.status = :status";
        $params[':status'] = $statusFilter;
    }

    // Get all passengers with booking count and latest booking status
    $passengers = $conn->fetchAll("
        SELECT DISTINCT p.*, 
               COUNT(DISTINCT ub.p_pnr) as booking_count,
               (SELECT pd2.p_status FROM passenger_details pd2
                WHERE pd2.p_pnr IN (
                    SELECT p_pnr FROM user_bookings WHERE uid = p.passenger_id
                )
                ORDER BY pd2.created_at DESC LIMIT 1) as latest_booking_status,
               (SELECT py2.payment_status FROM payments py2
                INNER JOIN bookings b2 ON py2.booking_id = b2.booking_id
                INNER JOIN user_bookings ub2 ON b2.flight_id IN (SELECT p_fid FROM passenger_details WHERE p_pnr = ub2.p_pnr)
                WHERE ub2.uid = p.passenger_id
                ORDER BY py2.created_at DESC LIMIT 1) as latest_payment_status,
               (SELECT CASE 
                    WHEN COUNT(DISTINCT ub3.p_pnr) > 0 AND 
                         COUNT(DISTINCT ub3.p_pnr) = SUM(CASE WHEN pd3.p_status = 'Ticket Issued' AND py3.payment_status = 'VERIFIED' THEN 1 ELSE 0 END)
                    THEN 1
                    ELSE 0
                END
                FROM user_bookings ub3
                LEFT JOIN passenger_details pd3 ON ub3.p_pnr = pd3.p_pnr
                LEFT JOIN bookings b3 ON b3.passenger_id IN (SELECT uid FROM user_bookings WHERE p_pnr = ub3.p_pnr)
                LEFT JOIN payments py3 ON py3.booking_id = b3.booking_id
                WHERE ub3.uid = p.passenger_id) as all_verified
        FROM passengers p
        LEFT JOIN user_bookings ub ON p.passenger_id = ub.uid
        WHERE $whereClause
        GROUP BY p.passenger_id
        ORDER BY p.passenger_id DESC
    ", $params);
    
    // Update latest_booking_status to show "Verified" if payment is verified
    foreach($passengers as &$passenger) {
        if($passenger['latest_payment_status'] === 'VERIFIED') {
            $passenger['latest_booking_status'] = 'Verified';
        }
    }

    // Get statistics
    $statsSql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN p.status = 'Active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN p.status = 'Inactive' THEN 1 ELSE 0 END) as inactive,
                    COUNT(DISTINCT ub.p_pnr) as total_bookings
                 FROM passengers p
                 LEFT JOIN user_bookings ub ON p.passenger_id = ub.uid";
    $statsResult = $conn->fetchOne($statsSql, []);
    $stats = [
        'total' => $statsResult['total'] ?? 0,
        'active' => $statsResult['active'] ?? 0,
        'inactive' => $statsResult['inactive'] ?? 0,
        'total_bookings' => $statsResult['total_bookings'] ?? 0
    ];
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Admin | Passengers Management"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Admin - Manage Passengers</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 
  
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <a class="navbar-brand" href="admin_dashboard.php">✈ FlightMatrix Aviation</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_agents.php">Agents</a></li>
        <li class="nav-item"><a class="nav-link active" href="admin_passengers.php">Passengers</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_flights.php">Flights</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_bookings.php">Bookings</a></li>
        <li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
      </ul>
    </div>
  </nav>

  <main>
    <!-- Delete Message -->
    <?php echo $delete_message; ?>

    <!-- Page Header -->
    <div class="page-header">
      <h2>👥 Passengers Management</h2>
      <p>View all system passengers and their booking history</p>
    </div>
    <!-- Search and Filter -->
    <div class="search-container">
      <form method="GET" action="">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Search Passengers</label>
              <input type="text" name="search" class="form-control" placeholder="Search by Name, Email, ID, or Phone..." value="<?php echo htmlspecialchars($searchTerm); ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>&nbsp;</label>
<button type="submit" class="btn btn-primary btn-block admin-layout">🔍 Search</button>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>&nbsp;</label>
<a href="admin_passengers.php" class="btn btn-secondary btn-block admin-layout">↻ Reset</a>
            </div>
          </div>
        </div>
        <div class="filter-buttons">
          <a href="?status=all<?php echo !empty($searchTerm) ? '&search=' . htmlspecialchars($searchTerm) : ''; ?>" class="btn btn-outline-primary filter-btn <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">All</a>
          <a href="?status=Active<?php echo !empty($searchTerm) ? '&search=' . htmlspecialchars($searchTerm) : ''; ?>" class="btn btn-outline-primary filter-btn <?php echo $statusFilter === 'Active' ? 'active' : ''; ?>">Active</a>
          <a href="?status=Inactive<?php echo !empty($searchTerm) ? '&search=' . htmlspecialchars($searchTerm) : ''; ?>" class="btn btn-outline-primary filter-btn <?php echo $statusFilter === 'Inactive' ? 'active' : ''; ?>">Inactive</a>
        </div>
      </form>
    </div>

    <!-- Passengers Table -->
    <div class="table-container">
      <h2>All Passengers</h2>
      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Status</th>
              <th>Bookings</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
              if(!empty($passengers) && count($passengers) > 0){
                foreach($passengers as $passenger){
            ?>
            <tr>
              <td><?php echo $passenger['passenger_id']; ?></td>
              <td><strong><?php echo htmlspecialchars($passenger['full_name']); ?></strong></td>
              <td><?php echo htmlspecialchars($passenger['email']); ?></td>
              <td><?php echo htmlspecialchars($passenger['phone']); ?></td>
              <td><span class="badge badge-<?php echo $passenger['status'] == 'Active' ? 'success' : 'secondary'; ?>"><?php echo $passenger['status']; ?></span></td>
              <td><span class="badge badge-primary"><?php echo $passenger['booking_count']; ?></span></td>
              <td>
                <button class="btn btn-info btn-sm admin-layout" data-toggle="modal" data-target="#userModal<?php echo $passenger['passenger_id']; ?>">View Details</button>
                <button class="btn btn-danger btn-sm admin-layout" data-toggle="modal" data-target="#deleteModal<?php echo $passenger['passenger_id']; ?>" style="margin-left: 5px;">Delete</button>
              </td>
            </tr>
            <?php
                }
              } else {
            ?>
            <tr><td colspan="7" class="text-center">No passengers found</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Back Button -->
    <div class="back-button-container">
      <a href="admin_dashboard.php" class="btn btn-secondary admin-layout">← Back to Dashboard</a>
    </div>
  </main>

  <!-- Modals - Outside Table -->
  <?php
    if(!empty($passengers) && count($passengers) > 0){
      foreach($passengers as $passenger){
  ?>
  <div class="modal fade" id="userModal<?php echo $passenger['passenger_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="userModalLabel<?php echo $passenger['passenger_id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="userModalLabel<?php echo $passenger['passenger_id']; ?>">Passenger Details</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <h6 class="mb-3">Personal Information</h6>
          <p><strong>Name:</strong> <?php echo htmlspecialchars($passenger['full_name']); ?></p>
          <p><strong>Email:</strong> <?php echo htmlspecialchars($passenger['email']); ?></p>
          <p><strong>Phone:</strong> <?php echo htmlspecialchars($passenger['phone']); ?></p>
          <p><strong>DOB:</strong> <?php echo htmlspecialchars($passenger['date_of_birth']); ?></p>
          <p><strong>Nationality:</strong> <?php echo htmlspecialchars($passenger['nationality']); ?></p>
          <p><strong>Gender:</strong> <?php echo htmlspecialchars($passenger['gender']); ?></p>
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
                    } else if(strpos($booking['p_status'], 'Pending') !== false) { $status_badge = '<span class="badge badge-warning">' . htmlspecialchars($booking['p_status']) . '</span>'; }
                    else if($booking['p_status'] == 'Paid') { $status_badge = '<span class="badge badge-info">Paid</span>'; }
                    else if($booking['p_status'] == 'Ticket Issued') { $status_badge = '<span class="badge badge-success">Issued</span>'; }
                    else if($booking['p_status'] == 'Completed') { $status_badge = '<span class="badge badge-secondary">Completed</span>'; }
                    else if($booking['p_status'] == 'Cancelled') { $status_badge = '<span class="badge badge-danger">Cancelled</span>'; }
                    $flight_display = ($booking['flight_number'] ?? 'N/A') . ' (' . ($booking['airline_name'] ?? 'N/A') . ')';
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($booking['p_pnr'] ?? 'N/A') . '</td>';
                    echo '<td>' . htmlspecialchars($flight_display) . '</td>';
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
          <button type="button" class="btn btn-info" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
  <?php
      }
    }
  ?>

  <!-- Delete Confirmation Modals -->
  <?php
    if(!empty($passengers) && count($passengers) > 0){
      foreach($passengers as $passenger){
  ?>
  <div class="modal fade" id="deleteModal<?php echo $passenger['passenger_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel<?php echo $passenger['passenger_id']; ?>" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="deleteModalLabel<?php echo $passenger['passenger_id']; ?>">Delete Passenger</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p><strong>Are you sure you want to delete this passenger?</strong></p>
          <p><strong>Name:</strong> <?php echo htmlspecialchars($passenger['full_name']); ?></p>
          <p><strong>Email:</strong> <?php echo htmlspecialchars($passenger['email']); ?></p>
          <p style="color: #dc3545;"><strong>⚠️ Warning:</strong> This action will delete the passenger and all their booking records. This cannot be undone.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <form method="POST" style="display: inline;">
            <input type="hidden" name="passenger_id" value="<?php echo $passenger['passenger_id']; ?>">
            <button type="submit" name="delete_passenger" class="btn btn-danger" onclick="return true;">Delete Passenger</button>
          </form>
        </div>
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

