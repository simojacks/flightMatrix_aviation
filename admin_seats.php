<?php
    session_start();
    require 'file/DbSecure.php';
    require 'file/SeatService.php';

    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }

    $flight_id = isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : 0;
    $flights = [];
    $flight_details = null;
    $seats = [];
    $seat_stats = null;

    try {
        $db = new DbSecure();
        $seatService = new SeatService();

        // Get all flights if flight_id is not specified or for dropwdown
        $flights = $db->fetchAll(
            "SELECT flight_id, flight_number, departure_city, arrival_city, departure_time 
             FROM flights 
             ORDER BY departure_time DESC",
            []
        );

        // Get selected flight details and seats if specified
        if ($flight_id > 0) {
            $flight_details = $db->fetchOne(
                "SELECT * FROM flights WHERE flight_id = :flight_id",
                [':flight_id' => $flight_id]
            );

            if ($flight_details) {
                // Use SeatService to get seats with blocking status
                $seats = $seatService->getAllSeats($flight_id);
                $seat_stats = $seatService->getSeatStatistics($flight_id);
            }
        }

        $seatService->disconnect();
        $db->disconnect();
    } catch (Exception $e) {
        error_log("Error fetching seat data: " . $e->getMessage());
    }

    // Count blocked and available seats from stats
    $blocked_count = $seat_stats['blocked'] ?? 0;
    $available_count = $seat_stats['available'] ?? 0;
    $total_count = $seat_stats['total'] ?? 0;
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Admin | Manage Seat Blocks"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Admin - Manage Seats</title>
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
          <a class="nav-link text-light" href="admin_flights.php" style="transition: all 0.3s ease;"><i class="fas fa-plane-departure"></i> Flights</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="admin_bookings.php" style="transition: all 0.3s ease;"><i class="fas fa-book"></i> Bookings</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-cyan active" href="admin_seats.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-chair"></i> Seat Management</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

  <main>
    <!-- Page Header -->
    <div class="page-header-seats">
      <h2><i class="fas fa-chair"></i> Seat Management</h2>
    </div>

    <div class="admin-content-wrapper">
      <a href="admin_flights.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Flights
      </a>

      <!-- Seats Management Card -->
      <div class="admin-table-card admin-seats-card">
        <div class="seats-card-header">
          <h2>
            <i class="fas fa-chair"></i>
            Manage Flight Seats
          </h2>
        </div>

        <!-- Flight Selection Panel -->
        <div class="flight-selection-panel">
          <div class="form-group">
            <label for="flight_select"><i class="fas fa-plane"></i> Select Flight</label>
            <select class="form-control seats-flight-select professional-dropdown" id="flight_select" onchange="loadFlightSeats()">
              <option value="">-- Choose a flight --</option>
              <?php foreach($flights as $f): ?>
                <option value="<?php echo $f['flight_id']; ?>" 
                        <?php echo ($flight_id === $f['flight_id']) ? 'selected' : ''; ?>
                        data-departure="<?php echo htmlspecialchars($f['departure_city']); ?>"
                        data-arrival="<?php echo htmlspecialchars($f['arrival_city']); ?>"
                        data-time="<?php echo date('M d, H:i', strtotime($f['departure_time'])); ?>">
                  <?php echo htmlspecialchars($f['flight_number']); ?> - 
                  <?php echo htmlspecialchars($f['departure_city']); ?> to 
                  <?php echo htmlspecialchars($f['arrival_city']); ?> 
                  (<?php echo date('M d, H:i', strtotime($f['departure_time'])); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <?php if ($flight_details): ?>
          <!-- Flight Details Banner -->
          <div class="flight-details-banner">
            <div class="flight-info">
              <span class="flight-number"><i class="fas fa-plane-departure"></i> <?php echo htmlspecialchars($flight_details['flight_number']); ?></span>
              <span class="flight-route"><?php echo htmlspecialchars($flight_details['departure_city']); ?> <i class="fas fa-arrow-right"></i> <?php echo htmlspecialchars($flight_details['arrival_city']); ?></span>
              <span class="flight-time"><i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y H:i', strtotime($flight_details['departure_time'])); ?></span>
            </div>
          </div>

          <!-- Seat Stats -->
          <div class="seat-stats-container">
            <div class="stat-card stat-total">
              <div class="stat-icon">
                <i class="fas fa-chair"></i>
              </div>
              <div class="stat-content">
                <div class="stat-value"><?php echo $total_count; ?></div>
                <div class="stat-label">Total Seats</div>
              </div>
            </div>
            <div class="stat-card stat-available">
              <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="stat-content">
                <div class="stat-value"><?php echo $available_count; ?></div>
                <div class="stat-label">Available</div>
              </div>
            </div>
            <div class="stat-card stat-blocked">
              <div class="stat-icon">
                <i class="fas fa-ban"></i>
              </div>
              <div class="stat-content">
                <div class="stat-value"><?php echo $blocked_count; ?></div>
                <div class="stat-label">Blocked</div>
              </div>
            </div>
          </div>

          <!-- Seat Grid Section with Professional Layout -->
          <div class="seat-grid-section-professional">
            <h3><i class="fas fa-grid-2"></i> Seat Map</h3>
            
            <!-- Legend -->
            <div class="seat-legend-admin">
              <h5>Seat Status & Classes</h5>
              <div class="legend-grid-admin">
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin available">A</div>
                  <span class="legend-text-admin">Available</span>
                </div>
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin blocked">B</div>
                  <span class="legend-text-admin">Blocked</span>
                </div>
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin first-class">F</div>
                  <span class="legend-text-admin">First Class</span>
                </div>
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin business-class">B</div>
                  <span class="legend-text-admin">Business</span>
                </div>
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin economy-class">E</div>
                  <span class="legend-text-admin">Economy</span>
                </div>
                <div class="legend-item-admin">
                  <div class="legend-color-box-admin selected">S</div>
                  <span class="legend-text-admin">Selected</span>
                </div>
              </div>
            </div>

            <!-- Airplane Seat Map -->
            <div class="airplane-seat-map">
              <div class="cockpit-admin">✈ COCKPIT</div>
              
              <div class="seat-map-container-admin">
                <?php 
                  $seatsByClass = [];
                  foreach($seats as $seat) {
                    $class = $seat['seat_class'] ?? 'ECONOMY';
                    if (!isset($seatsByClass[$class])) {
                      $seatsByClass[$class] = [];
                    }
                    $seatsByClass[$class][] = $seat;
                  }
                  
                  // Order classes
                  $classOrder = ['FIRST', 'BUSINESS', 'ECONOMY'];
                  foreach($classOrder as $class) {
                    if (!isset($seatsByClass[$class])) continue;
                    $classSeats = $seatsByClass[$class];
                ?>
                
                <div class="seat-class-section">
                  <div class="seat-class-header-admin">
                    <?php 
                      if($class === 'FIRST') {
                        echo '⭐ First Class';
                      } elseif($class === 'BUSINESS') {
                        echo '💼 Business Class';
                      } else {
                        echo '✈ Economy Class';
                      }
                    ?>
                  </div>
                  
                  <div class="seat-rows-admin">
                    <?php 
                      // Organize seats by row
                      $rows = [];
                      foreach($classSeats as $seat) {
                        $rowNum = (int)substr($seat['seat_number'], 0, -1);
                        if (!isset($rows[$rowNum])) {
                          $rows[$rowNum] = [];
                        }
                        $rows[$rowNum][] = $seat;
                      }
                      ksort($rows);
                      
                      foreach($rows as $rowNum => $rowSeats) {
                    ?>
                    <div class="seat-row-admin">
                      <div class="row-label-admin"><?php echo $rowNum; ?></div>
                      <div class="row-seats-admin">
                        <?php foreach($rowSeats as $seat): 
                          $is_blocked = $seat['is_blocked'] == 1;
                          $seat_status = $is_blocked ? 'blocked' : 'available';
                          $seat_class_lower = strtolower($seat['seat_class'] ?? 'ECONOMY');
                          $seat_class_lower = str_replace('_', '-', $seat_class_lower);
                        ?>
                          <div class="seat-admin seat-<?php echo $seat_status; ?> seat-<?php echo $seat_class_lower; ?>" 
                               data-seat="<?php echo $seat['seat_number']; ?>"
                               data-status="<?php echo $seat_status; ?>"
                               data-class="<?php echo $seat['seat_class']; ?>"
                               onclick="toggleSeat(this, '<?php echo $seat['seat_number']; ?>')" 
                               title="<?php echo $seat['seat_number']; ?> - <?php echo $seat['seat_class']; ?>">
                            <?php echo htmlspecialchars(substr($seat['seat_number'], -1)); ?>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <?php } ?>
                  </div>
                </div>
                <?php } ?>
              </div>
            </div>

            <!-- Selected Seats Display -->
            <div class="selected-seats-display-admin">
              <label for="selected_seats"><i class="fas fa-list"></i> Selected Seats</label>
              <div class="selected-seats-box">
                <span id="selected_seats_display" class="selected-seats-count">None selected</span>
              </div>
            </div>
          </div>

          <!-- Seat Action Form -->
          <div class="seat-action-section">
            <h3><i class="fas fa-cogs"></i> Block/Release Seats</h3>
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="seat_action">Action</label>
                  <select class="form-control seats-action-select" id="seat_action">
                    <option value="block">Block Seats</option>
                    <option value="release">Release Seats</option>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>&nbsp;</label>
                  <div class="bulk-action-buttons">
                    <button type="button" class="btn btn-action btn-block-all" onclick="blockAllSeats()">
                      <i class="fas fa-lock"></i> Block All
                    </button>
                    <button type="button" class="btn btn-action btn-release-all" onclick="releaseAllSeats()">
                      <i class="fas fa-unlock"></i> Release All
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="selected_seats"><i class="fas fa-list"></i> Selected Seats (comma-separated)</label>
              <textarea class="form-control seats-selected-textarea" id="selected_seats" rows="2" placeholder="e.g., 1A, 1B, 1C" readonly></textarea>
            </div>

            <div class="seat-action-buttons">
              <button type="button" class="btn btn-action btn-apply-changes" onclick="submitSeatAction()">
                <i class="fas fa-check-circle"></i> Apply Changes
              </button>
              <button type="button" class="btn btn-action btn-clear-selection" onclick="clearSelection()">
                <i class="fas fa-times-circle"></i> Clear Selection
              </button>
            </div>
          </div>
        <?php else: ?>
          <div class="no-flight-selected">
            <i class="fas fa-plane"></i>
            <h4>No Flight Selected</h4>
            <p>Select a flight from the dropdown above to manage its seats.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>


  <script>
    let selectedSeats = [];

    function toggleSeat(element, seatNumber) {
      element.classList.toggle('selected');
      
      if (selectedSeats.includes(seatNumber)) {
        selectedSeats = selectedSeats.filter(s => s !== seatNumber);
      } else {
        selectedSeats.push(seatNumber);
      }
      
      updateSelectedSeatsDisplay();
    }

    function updateSelectedSeatsDisplay() {
      // Update textarea with selected seats
      const textareaEl = document.getElementById('selected_seats');
      if (textareaEl) {
        textareaEl.value = selectedSeats.join(', ');
      }
      
      // Update display element if it exists
      const displayEl = document.getElementById('selected_seats_display');
      if (displayEl) {
        if (selectedSeats.length === 0) {
          displayEl.innerHTML = 'None selected';
          displayEl.className = 'selected-seats-count';
        } else {
          displayEl.innerHTML = '<strong>' + selectedSeats.length + ' seat' + (selectedSeats.length !== 1 ? 's' : '') + ':</strong> ' + selectedSeats.join(', ');
          displayEl.className = 'selected-seats-count active';
        }
      }
    }

    function clearSelection() {
      selectedSeats = [];
      document.querySelectorAll('.seat-admin.selected').forEach(el => {
        el.classList.remove('selected');
      });
      updateSelectedSeatsDisplay();
    }

    function blockAllSeats() {
      if (confirm('Are you sure you want to block ALL seats for this flight?')) {
        submitAction('all', 'block');
      }
    }

    function releaseAllSeats() {
      if (confirm('Are you sure you want to release ALL blocked seats for this flight?')) {
        submitAction('all', 'release');
      }
    }

    function submitSeatAction() {
      if (selectedSeats.length === 0) {
        alert('Please select seats to modify');
        return;
      }

      const action = document.getElementById('seat_action').value;
      submitAction(selectedSeats.join(', '), action);
    }

    function submitAction(seats, actionType) {
      const flightId = document.getElementById('flight_select').value;

      if (!flightId) {
        alert('Please select a flight');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'block_seats');
      formData.append('flight_id', flightId);
      formData.append('seats', seats);
      formData.append('action_type', actionType);

      fetch('./file/admin_handlers.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert(data.message);
          location.reload();
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while processing your request');
      });
    }

    function loadFlightSeats() {
      const flightId = document.getElementById('flight_select').value;
      if (flightId) {
        window.location.href = '?flight_id=' + flightId;
      }
    }
  </script>

  <?php require 'footer.php'; ?>
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
