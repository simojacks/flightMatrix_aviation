<?php 
    session_start();
    require 'file/agent_handlers.php';
    
    // Check if agent is logged in
    if(!isset($_SESSION['aemail'])){
        header("location:loginasrs.php?error=Please login first");
        exit;
    }
    
    // Initialize search parameters
    $search_flight_number = isset($_GET['flight_number']) ? trim($_GET['flight_number']) : '';
    $search_departure = isset($_GET['departure']) ? trim($_GET['departure']) : '';
    $search_arrival = isset($_GET['arrival']) ? trim($_GET['arrival']) : '';
    
    // Get flights using AgentHandler
    $agent = new AgentHandler();
    
    if(!empty($search_flight_number) || !empty($search_departure) || !empty($search_arrival)) {
        $flights = $agent->searchFlights($search_flight_number, $search_departure, $search_arrival);
    } else {
        $flights = $agent->getAllFlights();
    }
    
    $agent->disconnect();
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Agent | Flights Management"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Agent - Manage Flights</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css">  
</head>
<body class="agent-flights-page">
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
            <a class="nav-link text-cyan active" href="agent_flights.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-plane-departure"></i> Flights</a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-light" href="agent_passengers.php" style="transition: all 0.3s ease;"><i class="fas fa-users"></i> Passengers</a>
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
    <div class="page-header-flights">
      <h2><i class="fas fa-plane-departure"></i> Flights Management</h2>
    </div>

    <div class="container" style="max-width: 1200px; margin-left: auto; margin-right: auto; padding: 40px 20px;">
      <a href="agent_dashboard.php" class="back-button" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg, rgba(52, 152, 219, 0.15), rgba(30, 95, 138, 0.1)); color: var(--accent-blue); border: 2px solid var(--accent-blue); border-radius: 10px; text-decoration: none; font-weight: 600; transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1); margin-bottom: 30px; font-size: 0.95rem;">
        <i class="fas fa-arrow-left" style="font-size: 1rem;"></i> Back to Dashboard
      </a>

      <!-- Search Form -->
<div class="flights-search-card">
        <h3 style="color: var(--primary-blue); font-weight: 700; margin-top: 0; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-size: 1.5rem;">
          <i class="fas fa-search" style="color: var(--accent-blue); font-size: 1.4rem;"></i> Search Flights
        </h3>
        <form method="GET" action="">
          <div class="row" style="align-items: flex-end;">
            <div class="col-md-3" style="margin-bottom: 0;">
              <div class="form-group" style="margin-bottom: 0;">
                <label for="flight_number" style="font-size: 1.05rem; font-weight: 600; color: var(--primary-blue); margin-bottom: 12px;">Flight Number</label>
                <input type="text" class="form-control" id="flight_number" name="flight_number" 
                       placeholder="e.g., FM101" value="<?php echo htmlspecialchars($search_flight_number); ?>"
                       style="height: 50px; font-size: 1.1rem; border-radius: 10px; padding: 12px 16px;">
              </div>
            </div>
            <div class="col-md-3" style="margin-bottom: 0;">
              <div class="form-group" style="margin-bottom: 0;">
                <label for="departure" style="font-size: 1.05rem; font-weight: 600; color: var(--primary-blue); margin-bottom: 12px;">Departure City</label>
                <input type="text" class="form-control" id="departure" name="departure" 
                       placeholder="e.g., Nairobi" value="<?php echo htmlspecialchars($search_departure); ?>"
                       style="height: 50px; font-size: 1.1rem; border-radius: 10px; padding: 12px 16px;">
              </div>
            </div>
            <div class="col-md-3" style="margin-bottom: 0;">
              <div class="form-group" style="margin-bottom: 0;">
                <label for="arrival" style="font-size: 1.05rem; font-weight: 600; color: var(--primary-blue); margin-bottom: 12px;">Arrival City</label>
                <input type="text" class="form-control" id="arrival" name="arrival" 
                       placeholder="e.g., Mombasa" value="<?php echo htmlspecialchars($search_arrival); ?>"
                       style="height: 50px; font-size: 1.1rem; border-radius: 10px; padding: 12px 16px;">
              </div>
            </div>
            <div class="col-md-3" style="margin-bottom: 0; padding-left: 10px;">
              <div style="display: flex; gap: 12px; flex-direction: column; height: 100%;">
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 50px; font-size: 1.05rem; font-weight: 600; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 0;">
                  <i class="fas fa-search" style="font-size: 1.2rem;"></i> Search
                </button>
                <a href="agent_flights.php" class="btn btn-light" style="width: 100%; height: 50px; font-size: 1.05rem; font-weight: 600; border-radius: 10px; text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 0;">
                  <i class="fas fa-redo" style="font-size: 1.2rem;"></i> Reset
                </a>
              </div>
            </div>
          </div>
        </form>
      </div>

      <!-- Flights Table Card -->
      <div class="flights-table-card">
        <h2>
          <i class="fas fa-list-ul"></i>
          Available Flights
          <?php if(!empty($flights) && count($flights) > 0): ?>
            <span class="flights-count"><?php echo count($flights); ?> Flight<?php echo count($flights) != 1 ? 's' : ''; ?></span>
          <?php endif; ?>
        </h2>

        <?php if(!empty($flights) && count($flights) > 0): ?>
<div class="table-responsive flights-responsive flights-table-shell">
              <table class="agent-flights-table">
                <colgroup>
                  <col class="col-flight">
                  <col class="col-departure">
                  <col class="col-arrival">
                  <col class="col-deptime">
                  <col class="col-arrtime">
                  <col class="col-status">
                  <col class="col-actions">
                </colgroup>
                <thead>
                  <tr>
                    <th>Flight Number</th>
                    <th>Departure</th>
                    <th>Arrival</th>
                    <th>Departure Time</th>
                    <th>Arrival Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($flights as $flight): ?>
                    <tr>
                      <td class="flight-number" data-label="Flight Number">
                        <?php echo isset($flight['flight_number']) ? htmlspecialchars($flight['flight_number']) : 'N/A'; ?>
                      </td>
                      <td data-label="Departure">
                        <strong><?php echo isset($flight['departure_city']) ? htmlspecialchars($flight['departure_city']) : 'N/A'; ?></strong>
                      </td>
                      <td data-label="Arrival">
                        <strong><?php echo isset($flight['arrival_city']) ? htmlspecialchars($flight['arrival_city']) : 'N/A'; ?></strong>
                      </td>
                      <td data-label="Departure Time">
                        <small><?php 
                          $dept_time = isset($flight['departure_time']) ? $flight['departure_time'] : '';
                          if($dept_time) {
                            echo date('M d, Y • H:i', strtotime($dept_time));
                          } else {
                            echo 'N/A';
                          }
                        ?></small>
                      </td>
                      <td data-label="Arrival Time">
                        <small><?php 
                          $arr_time = isset($flight['arrival_time']) ? $flight['arrival_time'] : '';
                          if($arr_time) {
                            echo date('M d, Y • H:i', strtotime($arr_time));
                          } else {
                            echo 'N/A';
                          }
                        ?></small>
                      </td>
                      <td data-label="Status">
                        <?php 
                          $status = isset($flight['status']) ? strtolower($flight['status']) : 'scheduled';
                          $status_display = ucfirst($status);
                          
                          if($status === 'scheduled') {
                            $status_class = 'flights-status-badge scheduled';
                          } elseif($status === 'boarding') {
                            $status_class = 'flights-status-badge boarding';
                          } elseif($status === 'departed') {
                            $status_class = 'flights-status-badge departed';
                          } elseif($status === 'cancelled') {
                            $status_class = 'flights-status-badge cancelled';
                          } else {
                            $status_class = 'flights-status-badge';
                          }
                        ?>
                        <span class="<?php echo $status_class; ?>"><?php echo $status_display; ?></span>
                      </td>
                      <td data-label="Actions">
                        <a href="view_seats.php?flight_id=<?php echo isset($flight['flight_id']) ? urlencode($flight['flight_id']) : ''; ?>" class="btn-action btn-view-seats">
                          <i class="fas fa-chair"></i>View Seats
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Results Summary -->
            <div class="flights-results-summary">
              <i class="fas fa-info-circle"></i>
              <span><strong>Results Summary:</strong> Showing <?php echo count($flights); ?> flight<?php echo count($flights) != 1 ? 's' : ''; ?> matching your search criteria.</span>
            </div>

          <!-- Results Summary -->
          <div class="flights-results-summary">
            <i class="fas fa-info-circle"></i>
            <span><strong>Results Summary:</strong> Showing <?php echo count($flights); ?> flight<?php echo count($flights) != 1 ? 's' : ''; ?> matching your search criteria.</span>
          </div>

        <?php else: ?>
          <div class="agent-flights-table no-flights">
            <i class="fas fa-search"></i>
            <h4>No Flights Found</h4>
            <p>We couldn't find any flights matching your search criteria. Try adjusting your search parameters.</p>
          </div>
        <?php endif; ?>
      </div>

      <!-- Back Button -->
      <div class="back-button-container" style="text-align: center; margin-top: 50px; padding-top: 30px; border-top: 1px solid #e8eef5;">
        <a href="agent_dashboard.php" class="btn" style="padding: 14px 32px; background: linear-gradient(135deg, rgba(52, 152, 219, 0.15), rgba(30, 95, 138, 0.1)); color: var(--accent-blue); border: 2px solid var(--accent-blue); border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.95rem; transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1); display: inline-flex; align-items: center; gap: 10px;">
          <i class="fas fa-arrow-left" style="font-size: 1rem;"></i> Back to Dashboard
        </a>
      </div>
    </div>
  </main>

  <?php require 'footer.php'; ?>

</body>
</html>
