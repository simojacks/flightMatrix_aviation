<?php 
    session_start();
    require 'file/DbSecure.php';
    $db = new DbSecure();

    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }

    // Initialize search parameters
    $search_flight_number = isset($_GET['flight_number']) ? trim($_GET['flight_number']) : '';
    $search_departure = isset($_GET['departure_city']) ? trim($_GET['departure_city']) : '';
    $search_arrival = isset($_GET['arrival_city']) ? trim($_GET['arrival_city']) : '';

    // Build the query based on search parameters
    $sql = "SELECT f.flight_id, f.flight_number, f.airline_name, f.departure_city, f.arrival_city,
                   f.departure_time, f.arrival_time,
                   f.price_per_seat, f.aircraft_type, f.status
            FROM flights f
            WHERE 1=1";
    
    $params = [];

    if (!empty($search_flight_number)) {
        $sql .= " AND flight_number LIKE :flight_number";
        $params[':flight_number'] = '%' . $search_flight_number . '%';
    }

    if (!empty($search_departure)) {
        $sql .= " AND departure_city LIKE :departure_city";
        $params[':departure_city'] = '%' . $search_departure . '%';
    }

    if (!empty($search_arrival)) {
        $sql .= " AND arrival_city LIKE :arrival_city";
        $params[':arrival_city'] = '%' . $search_arrival . '%';
    }

    $sql .= " GROUP BY f.flight_id ORDER BY f.departure_time DESC";

    // Get flights based on search criteria
    $flights_result = $db->fetchAll($sql, $params);

    // Get unique cities for dropdown
    $cities_result = $db->fetchAll("SELECT DISTINCT departure_city AS city FROM flights UNION SELECT DISTINCT arrival_city AS city FROM flights ORDER BY city", []);
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Admin Panel | Manage Flights"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Admin - Manage Flights</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 
  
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
          <a class="nav-link text-cyan active" href="admin_flights.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-plane-departure"></i> Flights</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_bookings.php" style="transition: all 0.3s ease;"><i class="fas fa-book"></i> Bookings</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<main>
  <!-- Page Header -->
  <div class="page-header-flights">
    <h2><i class="fas fa-plane-departure"></i> Flights Management</h2>
  </div>

  <div class="admin-content-wrapper">
    <a href="admin_dashboard.php" class="back-button">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <!-- Flights Table Card -->
    <div class="admin-table-card admin-flights-card">
      <div class="flights-card-header">
        <h2>
          <i class="fas fa-plane-departure"></i>
          All Flights
          <?php if(!empty($flights_result)): ?>
            <span class="flights-count"><?php echo count($flights_result); ?> Flight<?php echo count($flights_result) != 1 ? 's' : ''; ?></span>
          <?php endif; ?>
        </h2>
        <div class="action-buttons-header">
          <button class="btn btn-action btn-create-flight" data-toggle="modal" data-target="#createFlightModal">
            <i class="fas fa-plus"></i> New Flight
          </button>
          <a href="admin_seats.php" class="btn btn-action btn-manage-seats">
            <i class="fas fa-lock"></i> Manage Seats
          </a>
        </div>
      </div>

      <!-- Search Form -->
      <div class="flights-search-panel">
        <form method="GET" action="" class="row g-2">
          <div class="col-md-2">
            <div class="form-group">
              <label for="flight_number">Flight Number</label>
              <input type="text" class="form-control" id="flight_number" name="flight_number" 
                     placeholder="e.g., FM101" value="<?php echo htmlspecialchars($search_flight_number); ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label for="departure_city">Departure City</label>
              <input type="text" class="form-control" id="departure_city" name="departure_city" 
                     placeholder="e.g., Nairobi" value="<?php echo htmlspecialchars($search_departure); ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label for="arrival_city">Arrival City</label>
              <input type="text" class="form-control" id="arrival_city" name="arrival_city" 
                     placeholder="e.g., Mombasa" value="<?php echo htmlspecialchars($search_arrival); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-action btn-search-flights" style="width: 100%;"><i class="fas fa-search"></i> Search</button>
            <a href="admin_flights.php" class="btn btn-action btn-reset-flights" style="width: 100%; margin-top: 8px;"><i class="fas fa-redo"></i> Reset</a>
          </div>
        </form>
      </div>

      <!-- Flights Table -->
      <?php if(!empty($flights_result)): ?>
      <div class="table-responsive">
        <table class="admin-flights-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Flight Number</th>
              <th>Airline</th>
              <th>Route</th>
              <th>Departure</th>
              <th>Arrival</th>
              <th>Price</th>
              <th>Aircraft</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($flights_result as $flight): ?>
            <tr>
              <td class="flight-id" data-label="ID"><?php echo htmlspecialchars($flight['flight_id']); ?></td>
              <td data-label="Flight Number"><strong><?php echo htmlspecialchars($flight['flight_number']); ?></strong></td>
              <td data-label="Airline"><?php echo htmlspecialchars($flight['airline_name']); ?></td>
              <td data-label="Route">
                <div><?php echo htmlspecialchars($flight['departure_city']); ?></div>
                <small style="color: #909090;">→ <?php echo htmlspecialchars($flight['arrival_city']); ?></small>
              </td>
              <td data-label="Departure"><?php echo date('M d, Y', strtotime($flight['departure_time'])); ?><br><small><?php echo date('H:i', strtotime($flight['departure_time'])); ?></small></td>
              <td data-label="Arrival"><?php echo date('M d, Y', strtotime($flight['arrival_time'])); ?><br><small><?php echo date('H:i', strtotime($flight['arrival_time'])); ?></small></td>
              <td data-label="Price" class="flight-price"><strong>KES <?php echo number_format($flight['price_per_seat'], 0); ?></strong></td>
              <td data-label="Aircraft"><?php echo htmlspecialchars($flight['aircraft_type']); ?></td>
              <td data-label="Status">
                <?php 
                  $status_class = '';
                  switch($flight['status']) {
                    case 'Scheduled': $status_class = 'status-scheduled'; break;
                    case 'Boarding': $status_class = 'status-boarding'; break;
                    case 'Departed': $status_class = 'status-departed'; break;
                    case 'Delayed': $status_class = 'status-delayed'; break;
                    case 'Cancelled': $status_class = 'status-cancelled'; break;
                    default: $status_class = 'status-scheduled';
                  }
                ?>
                <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($flight['status']); ?></span>
              </td>
              <td data-label="Actions">
                <button class="btn btn-action btn-edit-price" onclick="editPrice(<?php echo $flight['flight_id']; ?>, <?php echo $flight['price_per_seat']; ?>, '<?php echo htmlspecialchars($flight['flight_number']); ?>')">
                  <i class="fas fa-dollar-sign"></i> Price
                </button>
                <a href="admin_seats.php?flight_id=<?php echo $flight['flight_id']; ?>" class="btn btn-action btn-manage-flight-seats">
                  <i class="fas fa-lock"></i> Seats
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Results Summary -->
      <div class="admin-results-summary">
        <i class="fas fa-info-circle"></i>
        <span><strong>Results Summary:</strong> Showing <?php echo count($flights_result); ?> flight<?php echo count($flights_result) != 1 ? 's' : ''; ?> in the system.</span>
      </div>
      <?php else: ?>
      <div class="no-flights-message">
        <i class="fas fa-plane"></i>
        <h4>No Flights Found</h4>
        <p>There are no flights matching your search criteria. Create a new flight to get started.</p>
        <button class="btn btn-action btn-create-flight" data-toggle="modal" data-target="#createFlightModal">
          <i class="fas fa-plus"></i> Create New Flight
        </button>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>


  <script src="https://kit.fontawesome.com/a076d05399.js"></script>
  
  <!-- Admin Actions Script -->
  <script>
    function editPrice(flightId, currentPrice, flightNumber) {
      document.getElementById('editFlightId').value = flightId;
      document.getElementById('editPriceValue').value = currentPrice;
      document.getElementById('editFlightLabel').textContent = flightNumber;
      $('#editPriceModal').modal('show');
    }

    function submitPriceForm() {
      const flightId = document.getElementById('editFlightId').value;
      const newPrice = document.getElementById('editPriceValue').value;

      if (!newPrice || newPrice <= 0) {
        alert('Please enter a valid price');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'set_price');
      formData.append('flight_id', flightId);
      formData.append('new_price', newPrice);

      fetch('./file/admin_handlers.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert(data.message);
          $('#editPriceModal').modal('hide');
          location.reload();
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(error => console.error('Error:', error));
    }

    function submitCreateFlightForm() {
      const flightNumber = document.getElementById('createFlightNumber').value;
      const airlineName = document.getElementById('createAirlineName').value;
      const departureCity = document.getElementById('createDepartureCity').value;
      const arrivalCity = document.getElementById('createArrivalCity').value;
      const departureTime = document.getElementById('createDepartureTime').value;
      const arrivalTime = document.getElementById('createArrivalTime').value;
      const price = document.getElementById('createPrice').value;
      const aircraftType = document.getElementById('createAircraftType').value;

      if (!flightNumber || !airlineName || !departureCity || !arrivalCity || !departureTime || !arrivalTime || !price || !aircraftType) {
        alert('Please fill in all fields');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'create_flight');
      formData.append('flight_number', flightNumber);
      formData.append('airline_name', airlineName);
      formData.append('departure_city', departureCity);
      formData.append('arrival_city', arrivalCity);
      formData.append('departure_time', departureTime);
      formData.append('arrival_time', arrivalTime);
      formData.append('price_per_seat', price);
      formData.append('aircraft_type', aircraftType);

      fetch('./file/admin_handlers.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert(data.message);
          $('#createFlightModal').modal('hide');
          document.getElementById('createFlightForm').reset();
          location.reload();
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(error => console.error('Error:', error));
    }
  </script>

  <!-- Modal: Edit Flight Price -->
  <div class="modal fade" id="editPriceModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Price - Flight <span id="editFlightLabel"></span></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="editPriceValue">Price per Seat (KES)</label>
            <input type="number" class="form-control" id="editPriceValue" placeholder="Enter new price" step="0.01" min="1">
          </div>
          <input type="hidden" id="editFlightId">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" onclick="submitPriceForm()">Update Price</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Create New Flight -->
  <div class="modal fade" id="createFlightModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Create New Flight</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="createFlightForm">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createFlightNumber">Flight Number (e.g., FM101)</label>
                  <input type="text" class="form-control" id="createFlightNumber" placeholder="Flight Number" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createAirlineName">Airline Name</label>
                  <input type="text" class="form-control" id="createAirlineName" placeholder="Airline Name" required>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createDepartureCity">Departure City</label>
                  <input type="text" class="form-control" id="createDepartureCity" placeholder="e.g., Nairobi" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createArrivalCity">Arrival City</label>
                  <input type="text" class="form-control" id="createArrivalCity" placeholder="e.g., Mombasa" required>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createDepartureTime">Departure Time</label>
                  <input type="datetime-local" class="form-control" id="createDepartureTime" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createArrivalTime">Arrival Time</label>
                  <input type="datetime-local" class="form-control" id="createArrivalTime" required>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createPrice">Price per Seat (KES)</label>
                  <input type="number" class="form-control" id="createPrice" placeholder="Price" step="0.01" min="1" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="createAircraftType">Aircraft Type (e.g., Boeing 787)</label>
                  <input type="text" class="form-control" id="createAircraftType" placeholder="Aircraft Type" required>
                </div>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-success" onclick="submitCreateFlightForm()">Create Flight</button>
        </div>
      </div>
    </div>
  </div>

  <?php require 'footer.php'; ?>
</body>
</html>
