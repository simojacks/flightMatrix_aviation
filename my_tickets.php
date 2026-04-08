<?php
session_start();
require 'file/DbSecure.php';

if(!isset($_SESSION['uid'])){
  header('location:loginasrs.php');
  exit;
}

$uid = $_SESSION['uid'];
$bookings = [];
$db = null;

try {
  $db = new DbSecure();
  $sql = "SELECT pd.*, f.flight_number, f.airline_name, f.departure_city, f.arrival_city, 
                 f.departure_time, f.arrival_time,
                 DATE_FORMAT(f.departure_time, '%Y-%m-%d') as departure_date, f.price_per_seat,
                 py.payment_id, py.payment_status, py.amount, py.payment_method, py.transaction_reference, py.payment_time,
                 b.booking_id, b.booking_status
          FROM passenger_details pd
          LEFT JOIN flights f ON pd.p_fid = f.flight_id
          LEFT JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
          LEFT JOIN bookings b ON pd.p_fid = b.flight_id AND b.passenger_id = :uid
          LEFT JOIN payments py ON b.booking_id = py.booking_id
          WHERE ub.uid = :uid
          ORDER BY pd.created_at DESC";
  $bookings = $db->fetchAll($sql, [':uid' => $uid]);
} catch (Exception $e) {
  $bookings = [];
}

require_once 'file/SeatFormatter.php';
?>
<html>
<?php $title="FlightMatrix Aviation | My Tickets"; ?>
<?php require 'head.php'; ?>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <a class="navbar-brand" href="Userpage.html">✈ FlightMatrix Aviation</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMenu">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item"><a class="nav-link" href="Userpage.html">Home</a></li>
        <li class="nav-item active"><a class="nav-link" href="my_tickets.php">My Tickets</a></li>
        <li class="nav-item"><a class="nav-link" href="book_flight.php">Book Flight</a></li>
        <li class="nav-item"><a class="nav-link" href="bookings1.php">Completed Bookings</a></li>
        <li class="nav-item"><a class="nav-link" href="rprofile.php">Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
      </ul>
    </div>
  </nav>

  <div class="container mt-5 mb-5">
    <div class="row mb-4">
      <div class="col-md-8">
        <h2 class="font-weight-bold text-dark">My Tickets</h2>
      </div>
    </div>
    
    <?php if (!empty($bookings)): ?>
      <div class="card shadow-sm border-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0" style="font-size: 15px; margin-bottom: 0;">
            <thead class="bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-size: 16px; font-weight: 600; letter-spacing: 0.5px;">
              <tr style="border: none;">
                <th class="py-4 px-3">PNR</th>
                <th class="py-4 px-3">Flight Number</th>
                <th class="py-4 px-3">Airline</th>
                <th class="py-4 px-3">Route</th>
                <th class="py-4 px-3">Departure</th>
                <th class="py-4 px-3">Arrival</th>
                <th class="py-4 px-3">Price</th>
                <th class="py-4 px-3">Booking Status</th>
                <th class="py-4 px-3">Payment Status</th>
                <th class="py-4 px-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $booking): ?>
                <tr class="align-middle border-bottom" style="border-bottom: 1px solid #e3e6f0 !important; transition: all 0.2s ease;">
                  <td class="py-4 px-3"><span class="badge badge-primary font-weight-bold" style="font-size: 13px; padding: 6px 10px;"><?php echo htmlspecialchars($booking['p_pnr'] ?? 'N/A'); ?></span></td>
                  <td class="py-4 px-3"><strong style="font-size: 15px;"><?php echo htmlspecialchars($booking['flight_number'] ?? 'N/A'); ?></strong></td>
                  <td class="py-4 px-3" style="font-size: 15px;"><?php echo htmlspecialchars($booking['airline_name'] ?? 'N/A'); ?></td>
                  <td class="py-4 px-3">
                    <small class="text-muted" style="font-size: 14px;"><?php echo htmlspecialchars($booking['departure_city'] ?? 'N/A'); ?></small><br>
                    <strong style="font-size: 18px; color: #667eea;">→</strong><br>
                    <small class="text-muted" style="font-size: 14px;"><?php echo htmlspecialchars($booking['arrival_city'] ?? 'N/A'); ?></small>
                  </td>
                  <td class="py-4 px-3">
                    <div style="font-weight: 600; font-size: 15px;"><?php echo htmlspecialchars($booking['departure_date'] ?? 'N/A'); ?></div>
                    <div class="text-muted" style="font-size: 13px; margin-top: 3px;"><?php echo htmlspecialchars(isset($booking['departure_time']) ? date('H:i', strtotime($booking['departure_time'])) : 'N/A'); ?></div>
                  </td>
                  <td class="py-4 px-3 text-muted" style="font-size: 14px;"><?php echo htmlspecialchars(isset($booking['arrival_time']) ? date('H:i', strtotime($booking['arrival_time'])) : 'N/A'); ?></td>
                  <td class="py-4 px-3"><strong class="text-success" style="font-size: 15px;">KES <?php echo number_format($booking['price_per_seat'] ?? 0, 2); ?></strong></td>
                  <td class="py-4 px-3">
                    <span class="badge <?php echo ($booking['booking_status'] === 'confirmed') ? 'badge-success' : (($booking['booking_status'] === 'cancelled') ? 'badge-danger' : 'badge-warning'); ?> px-3 py-2" style="font-size: 13px; font-weight: 600;">
                      <?php echo htmlspecialchars(ucfirst($booking['booking_status'] ?? 'pending')); ?>
                    </span>
                  </td>
                  <td class="py-4 px-3">
                    <span class="badge <?php echo ($booking['payment_status'] === 'VERIFIED' || $booking['payment_status'] === 'PAID') ? 'badge-success' : (($booking['payment_status'] === 'FAILED') ? 'badge-danger' : 'badge-warning'); ?> px-3 py-2" style="font-size: 13px; font-weight: 600;">
                      <?php echo htmlspecialchars(ucfirst(strtolower($booking['payment_status'] ?? 'pending'))); ?>
                    </span>
                  </td>
                  <td class="py-4 px-3">
                    <div class="btn-group btn-group-sm" role="group" style="gap: 5px; display: flex; flex-wrap: wrap;">
                      <?php 
                        // Determine resume action based on booking status
                        $resumeUrl = '#';
                        $showResume = false;
                        
                        if ($booking['booking_status'] === 'pending' || !$booking['booking_status']) {
                          $showResume = true;
                          // If payment is pending, go to payment verification page
                          if ($booking['payment_status'] === 'PENDING') {
                            $resumeUrl = 'payment_pending.php?pnr=' . htmlspecialchars($booking['p_pnr'] ?? '') . '&transaction=' . htmlspecialchars($booking['transaction_reference'] ?? '');
                          } else {
                            // Otherwise go to seat selection to continue booking
                            $resumeUrl = 'seat_selection.php?pnr=' . htmlspecialchars($booking['p_pnr'] ?? '');
                          }
                        }
                      ?>
                      
                      <?php if ($showResume): ?>
                        <a href="<?php echo $resumeUrl; ?>" class="btn btn-warning btn-sm" style="font-size: 13px; padding: 8px 12px; color: white;">
                          <i class="fa fa-play-circle"></i> Resume
                        </a>
                      <?php endif; ?>
                      
                      <a href="payment_pending.php?pnr=<?php echo htmlspecialchars($booking['p_pnr'] ?? ''); ?>" class="btn btn-info btn-sm" style="font-size: 13px; padding: 8px 12px;">
                        <i class="fa fa-ticket"></i> View Ticket
                      </a>
                      <form method="POST" action="cancel_booking.php" style="display: inline;">
                        <input type="hidden" name="pnr" value="<?php echo htmlspecialchars($booking['p_pnr'] ?? ''); ?>">
                        <button type="submit" name="cancel_booking" class="btn btn-danger btn-sm" style="font-size: 13px; padding: 8px 12px;" onclick="return confirm('Are you sure you want to permanently cancel this booking? All booking data will be removed from the system.');">
                          <i class="fa fa-trash"></i> Cancel
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php else: ?>
      <div class="card shadow-sm border-0">
        <div class="card-body text-center py-5">
          <div class="mb-3">
            <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc;"></i>
          </div>
          <h5 class="text-muted mb-2">No Tickets</h5>
          <p class="text-muted mb-4">You don't have any tickets yet.</p>
          <a href="book_flight.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plane"></i> Book a Flight
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
  
  <?php if ($db) { $db->disconnect(); } require 'footer.php'; ?>
</body>
</html>
