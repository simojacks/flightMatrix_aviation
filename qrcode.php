<?php
session_start();
require 'file/DbSecure.php';

// Sanitize input function
function sanitizeInput($input) {
  return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
if(!isset($_SESSION['uid'])){
  header('location:loginasrs.php');
  exit;
}

$uid = $_SESSION['uid'];
$pnr = isset($_GET['pnr']) ? sanitizeInput($_GET['pnr']) : null;

if (!$pnr) {
  die("Error: PNR not provided");
}

// Improved query to fetch accurate booking data
$db = new DbSecure();
$sql = "SELECT 
          pd.p_pnr,
          pd.p_full_name,
          pd.p_seats,
          pd.p_fid,
          pd.p_status,
          pd.created_at,
          f.flight_id,
          f.flight_number,
          f.airline_name,
          f.departure_city,
          f.arrival_city,
          f.departure_time,
          f.arrival_time,
          f.aircraft_type,
          DATE_FORMAT(f.departure_time, '%d %b %Y') as formatted_date,
          DATE_FORMAT(f.departure_time, '%H:%i') as formatted_depart_time,
          DATE_FORMAT(f.arrival_time, '%H:%i') as formatted_arrival_time,
          b.booking_id,
          b.booking_status,
          py.payment_status,
          py.amount
        FROM passenger_details pd
        INNER JOIN flights f ON pd.p_fid = f.flight_id
        INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
        LEFT JOIN bookings b ON pd.p_fid = b.flight_id AND b.passenger_id = :uid
        LEFT JOIN payments py ON b.booking_id = py.booking_id
        WHERE pd.p_pnr = :pnr AND ub.uid = :uid
        LIMIT 1";

$result = $db->fetchAll($sql, [':pnr' => $pnr, ':uid' => $uid]);
$ticket = $result[0] ?? null;

if (!$ticket) {
  die("Error: Booking not found or access denied");
}

$db->disconnect();

// Prepare ticket data with validation
$passengerName = sanitizeInput($ticket['p_full_name'] ?? 'N/A');
$pnrData = sanitizeInput($ticket['p_pnr'] ?? 'N/A');

// Handle seat number - p_seats might be serialized, JSON, or comma-separated
$seatsData = $ticket['p_seats'] ?? 'TBA';
if (is_string($seatsData) && !empty($seatsData)) {
  // Try to extract first seat if multiple seats stored
  $seatArray = explode(',', $seatsData);
  $seatNumber = sanitizeInput(trim($seatArray[0]));
} else {
  $seatNumber = 'TBA';
}

$flightNumber = sanitizeInput($ticket['flight_number'] ?? 'N/A');
$airline = sanitizeInput($ticket['airline_name'] ?? 'N/A');
$departure = sanitizeInput($ticket['departure_city'] ?? 'N/A');
$arrival = sanitizeInput($ticket['arrival_city'] ?? 'N/A');
$departDate = sanitizeInput($ticket['formatted_date'] ?? 'N/A');
$departTime = sanitizeInput($ticket['formatted_depart_time'] ?? 'N/A');
$arrivalTime = sanitizeInput($ticket['formatted_arrival_time'] ?? 'N/A');
$aircraft = sanitizeInput($ticket['aircraft_type'] ?? 'N/A');

// QR Code data: PNR-SEAT format
$qrData = $pnrData . '-' . $seatNumber;
?>
<?php $title = "QR Code | FlightMatrix Aviation"; ?>
<?php require 'head.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Boarding Pass - <?php echo sanitizeInput($ticket['p_full_name']); ?></title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f5f5f5;
      padding: 20px;
    }

    .page-wrapper {
      max-width: 95%;
      width: 100%;
      margin: 0 auto;
    }

    /* A4 Single Page Ticket Layout */
    .ticket-container {
      background: white;
      width: 100%;
      max-width: 850px;
      margin: 0 auto;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
      border-radius: 0 0 8px 8px;
      overflow: hidden;
      page-break-after: avoid;
      transform-origin: top center;
    }

    /* Screen display - larger size */
    @media screen {
      .ticket-container {
        max-width: 90%;
        transform: scale(0.98);
        margin-top: 20px;
        margin-bottom: 40px;
      }
    }

    #ticketContent {
      width: 100%;
      background: white;
      padding: 15px 20px;
      box-sizing: border-box;
      page-break-inside: avoid;
    }

    /* Header Section */
    .ticket-header {
      text-align: center;
      margin-bottom: 10px;
      padding-bottom: 8px;
      border-bottom: 2px solid #667eea;
    }

    .ticket-header .airline-logo {
      font-size: 22px;
      font-weight: bold;
      color: #667eea;
      margin-bottom: 3px;
    }

    .ticket-header .title {
      font-size: 16px;
      color: #333;
      font-weight: bold;
      letter-spacing: 2px;
      margin-bottom: 2px;
    }

    .ticket-header .subtitle {
      font-size: 12px;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    /* Passenger Name - Primary Display */
    .passenger-section {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 8px;
      text-align: center;
      page-break-inside: avoid;
    }

    .passenger-label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 1px;
      opacity: 0.9;
      margin-bottom: 5px;
    }

    .passenger-name {
      font-size: 22px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 1px;
      line-height: 1.2;
    }

    /* Key Information Section */
    .key-info {
      display: flex;
      justify-content: space-around;
      margin-bottom: 8px;
      padding: 8px 12px;
      background: #f9f9f9;
      border-radius: 8px;
      page-break-inside: avoid;
      gap: 6px;
    }

    .key-info-item {
      flex: 1;
      text-align: center;
      border-right: 1px solid #ddd;
    }

    .key-info-item:last-child {
      border-right: none;
    }

    .key-info-label {
      font-size: 11px;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 3px;
      font-weight: bold;
    }

    .key-info-value {
      font-size: 16px;
      color: #667eea;
      font-weight: bold;
      word-break: break-word;
    }

    /* Flight Details Grid */
    .flight-details {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-bottom: 8px;
      page-break-inside: avoid;
    }

    .detail-item {
      display: flex;
      flex-direction: column;
    }

    .detail-label {
      font-size: 11px;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 3px;
      font-weight: bold;
    }

    .detail-value {
      font-size: 13px;
      color: #333;
      font-weight: 600;
    }

    /* Route Section */
    .route-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 12px;
      background: #f0f4ff;
      border-radius: 8px;
      margin-bottom: 8px;
      page-break-inside: avoid;
    }

    .route-city {
      flex: 1;
    }

    .route-city-code {
      font-size: 18px;
      font-weight: bold;
      color: #667eea;
    }

    .route-city-name {
      font-size: 12px;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-top: 2px;
    }

    .route-arrow {
      flex-grow: 1;
      text-align: center;
      font-size: 20px;
      color: #667eea;
      margin: 0 15px;
    }

    /* QR Code Section - Positioned Bottom Right */
    .qr-section {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 10px 12px;
      background: white;
      border: 2px solid #667eea;
      border-radius: 8px;
      page-break-inside: avoid;
      margin-bottom: 8px;
      gap: 6px;
      text-align: center;
    }

    .qr-info {
      flex: 1;
    }

    .qr-info-label {
      font-size: 11px;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 3px;
      font-weight: bold;
    }

    .qr-info-value {
      font-size: 13px;
      color: #333;
      font-weight: 600;
      word-break: break-all;
      font-family: monospace;
    }

    #qrcode {
      flex-shrink: 0;
      padding: 8px;
      background: white;
      border-radius: 5px;
      text-align: center;
    }

    #qrcode canvas,
    #qrcode img {
      display: block !important;
      margin: 0 auto !important;
      width: 180px !important;
      height: 180px !important;
      max-width: 180px !important;
      max-height: 180px !important;
      image-rendering: crisp-edges;
      -ms-interpolation-mode: nearest-neighbor;
    }

    /* Footer */
    .ticket-footer {
      text-align: center;
      padding: 5px 0;
      border-top: 1px dashed #ddd;
      margin-top: 6px;
      font-size: 9px;
      color: #999;
      line-height: 1.2;
    }

    /* Buttons */
    .action-buttons {
      display: flex;
      gap: 12px;
      justify-content: center;
      align-items: center;
      margin-top: 25px;
      padding: 15px 20px;
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
      border-radius: 12px;
      flex-wrap: wrap;
    }

    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      font-size: 13px;
      cursor: pointer;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .btn-download {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      justify-content: center;
    }

    .btn-download:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
    }

    .btn-download:active {
      transform: translateY(-1px);
    }

    .btn-back {
      background: white;
      color: #667eea;
      border: 2px solid #667eea;
      justify-content: center;
    }

    .btn-back:hover {
      background: #667eea;
      color: white;
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
    }

    /* Print Styles */
    @media print {
      body {
        background: white;
        padding: 0;
        margin: 0;
      }

      .navbar {
        display: none;
      }

      .page-wrapper {
        max-width: 100%;
        margin: 0;
        padding: 0;
      }

      .ticket-container {
        box-shadow: none;
        page-break-after: avoid;
        border-radius: 0;
        max-width: 100%;
        transform: scale(1);
        margin: 0;
      }

      .action-buttons {
        display: none;
      }

      #ticketContent {
        padding: 20px 25px;
        margin: 0;
      }
    }

    /* PDF Download Optimization */
    @page {
      size: A4;
      margin: 0;
    }
  </style>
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
  <div class="page-wrapper">


    <!-- Ticket Container -->
    <div class="ticket-container">
      <div id="ticketContent">
        <!-- Header -->
        <div class="ticket-header">
          <div class="title">BOARDING PASS</div>
          <div class="subtitle">✈ Electronic Travel Document</div>
        </div>

        <!-- Passenger Section - Primary Display -->
        <div class="passenger-section">
          <div class="passenger-label">Passenger Name</div>
          <div class="passenger-name"><?php echo $passengerName; ?></div>
        </div>

        <!-- Key Information: Seat, PNR, Flight -->
        <div class="key-info">
          <div class="key-info-item">
            <div class="key-info-label">Seat</div>
            <div class="key-info-value"><?php echo $seatNumber; ?></div>
          </div>
          <div class="key-info-item">
            <div class="key-info-label">PNR</div>
            <div class="key-info-value"><?php echo $pnrData; ?></div>
          </div>
          <div class="key-info-item">
            <div class="key-info-label">Flight</div>
            <div class="key-info-value"><?php echo $flightNumber; ?></div>
          </div>
        </div>

        <!-- Route Section -->
        <div class="route-section">
          <div class="route-city">
            <div class="route-city-code"><?php echo $departure; ?></div>
          </div>
          <div class="route-arrow">→</div>
          <div class="route-city">
            <div class="route-city-code"><?php echo $arrival; ?></div>
          </div>
        </div>

        <!-- Flight Details Grid -->
        <div class="flight-details">
          <div class="detail-item">
            <div class="detail-label">Airline</div>
            <div class="detail-value"><?php echo $airline; ?></div>
          </div>
          <div class="detail-item">
            <div class="detail-label">Aircraft Type</div>
            <div class="detail-value"><?php echo $aircraft; ?></div>
          </div>
          <div class="detail-item">
            <div class="detail-label">Travel Date</div>
            <div class="detail-value"><?php echo $departDate; ?></div>
          </div>
          <div class="detail-item">
            <div class="detail-label">Departure Time</div>
            <div class="detail-value"><?php echo $departTime; ?></div>
          </div>
        </div>

        <!-- QR Code Section - Bottom Right Positioning -->
        <div class="qr-section">
          <div class="qr-info">
            <div class="qr-info-label">Booking Reference Code</div>
            <div class="qr-info-value"><?php echo $qrData; ?></div>
          </div>
          <div id="qrcode"></div>
        </div>

        <!-- Footer -->
        <div class="ticket-footer">
          <p>This is your electronic boarding pass. Please present this or your PNR at check-in.</p>
          <p style="margin-top: 5px;">Boarding Pass ID: <?php echo $pnrData; ?></p>
        </div>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
      <button class="btn btn-download" onclick="downloadTicket()">
        <i class="fas fa-download"></i> Download as PDF
      </button>
      <button class="btn btn-back" onclick="window.history.back()">
        <i class="fas fa-arrow-left"></i> Back
      </button>
    </div>
  </div>

  <script>
    // Generate QR Code on page load
    document.addEventListener('DOMContentLoaded', function() {
      const qrData = "<?php echo $qrData; ?>";
      const qrcodeDiv = document.getElementById('qrcode');
      
      if (!qrcodeDiv) return;
      
      // Clear any existing content
      qrcodeDiv.innerHTML = '';
      
      // Use QR Server API to generate QR code image
      const qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrData);
      
      const img = document.createElement('img');
      img.src = qrImageUrl;
      img.alt = 'QR Code: ' + qrData;
      img.style.width = '180px';
      img.style.height = '180px';
      img.style.maxWidth = '180px';
      img.style.maxHeight = '180px';
      img.style.display = 'block';
      img.style.margin = '0 auto';
      img.style.imageRendering = 'crisp-edges';
      img.style.msInterpolationMode = 'nearest-neighbor';
      
      qrcodeDiv.appendChild(img);
    });

    // Enhanced PDF download function
    function downloadTicket() {
      const element = document.getElementById('ticketContent');
      const passengerName = "<?php echo preg_replace('/[^A-Za-z0-9]/', '_', $passengerName); ?>";
      
      // Add slight delay to ensure QR code is rendered
      setTimeout(function() {
        const options = {
          margin: [3, 3, 3, 3],
          filename: `Boarding_Pass_${passengerName}_<?php echo $pnrData; ?>.pdf`,
          image: { 
            type: 'png', 
            quality: 0.99 
          },
          html2canvas: { 
            scale: 3,
            useCORS: true,
            allowTaint: true,
            backgroundColor: '#ffffff',
            letterRendering: true
          },
          jsPDF: { 
            orientation: 'portrait', 
            unit: 'mm', 
            format: 'a4',
            compress: false,
            precision: 16
          }
        };
        
        html2pdf().set(options).from(element).save();
      }, 300);
    }

    // Allow Enter key for download
    document.addEventListener('keydown', function(event) {
      if (event.key === 'Enter' && event.ctrlKey) {
        downloadTicket();
      }
    });
  </script>
  </script>
</body>
</html>