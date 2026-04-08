<?php 
    session_start();
    require 'file/booking_connection.php';
    
    // Check if admin is logged in
    if(!isset($_SESSION['admin_email'])){
        header("location:loginasrs.php?error=Please login as admin first");
        exit;
    }

    // Handle delete agent action
    $delete_message = '';
    if(isset($_POST['delete_agent'])) {
        $agent_id = intval($_POST['agent_id']);
        
        try {
            $delete_sql = "DELETE FROM agents WHERE agent_id = ?";
            $stmt = $conn->prepare($delete_sql);
            $stmt->bind_param("i", $agent_id);
            
            if ($stmt->execute()) {
                $delete_message = '<div class="alert alert-success alert-dismissible fade show" role="alert"><strong>Success!</strong> Agent deleted successfully.<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
            } else {
                $delete_message = '<div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Error!</strong> Failed to delete agent.<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
            }
            $stmt->close();
        } catch(Exception $e) {
            $delete_message = '<div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Error!</strong> Failed to delete agent: ' . htmlspecialchars($e->getMessage()) . '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
        }
    }
    
    // Get all agents
    $agents_result = [];
    $result = $conn->query("SELECT * FROM agents ORDER BY agent_id DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $agents_result[] = $row;
        }
        $result->free();
    }
?>
<!DOCTYPE html>
<html>
<?php $title="FlightMatrix Aviation - Admin Panel | Manage Agents"; ?>
<?php require 'head.php'; ?>
<head>
  <title>Admin - Manage Agents</title>
   <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/style.css"> 

</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary admin-layout" style="box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37); border-bottom: 2px solid var(--kenya-cyan);">
    <div class="container-fluid">
      <a class="navbar-brand text-cyan admin-layout" href="admin_dashboard.php" style="font-weight: bold; font-size: 1.3em; text-shadow: 0 0 20px rgba(0, 217, 255, 0.5);">
        <i class="fas fa-users-cog"></i> FlightMatrix Aviation
      </a>
      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto">
          <li class="nav-item">
            <a class="nav-link text-light" href="admin_dashboard.php" style="transition: all 0.3s ease;"><i class="fas fa-chart-line"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-cyan active" href="admin_agents.php" style="font-weight: bold; text-shadow: 0 0 10px rgba(0, 217, 255, 0.4); transition: all 0.3s ease;"><i class="fas fa-users-cog"></i> Agents</a>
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
            <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease;"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

<main>
  <!-- Delete Message -->
  <?php echo $delete_message; ?>

  <!-- Page Header -->
  <div class="page-header-agents">
    <h2><i class="fas fa-users-cog"></i> Agents Management</h2>
  </div>

  <div class="admin-content-wrapper">
    <a href="admin_dashboard.php" class="back-button">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <!-- Agents Table Card -->
    <div class="admin-table-card">
      <h2>
        <i class="fas fa-users-cog"></i>
        All Agents
        <?php if(!empty($agents_result)): ?>
          <span class="agents-count"><?php echo count($agents_result); ?> Agent<?php echo count($agents_result) != 1 ? 's' : ''; ?></span>
        <?php endif; ?>
      </h2>

      <?php if(!empty($agents_result)): ?>
      <div class="table-responsive">
        <table class="admin-agents-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Employee Number</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($agents_result as $agent): ?>
            <tr>
              <td class="agent-id" data-label="ID"><?php echo htmlspecialchars($agent['agent_id']); ?></td>
              <td data-label="Employee Number"><strong><?php echo htmlspecialchars($agent['employee_number']); ?></strong></td>
              <td data-label="Name"><?php echo htmlspecialchars($agent['full_name']); ?></td>
              <td data-label="Email"><?php echo htmlspecialchars($agent['email']); ?></td>
              <td data-label="Phone"><?php echo htmlspecialchars($agent['phone']); ?></td>
              <td data-label="Actions">
                <button class="btn btn-action btn-view-agent" data-toggle="modal" data-target="#agentModal<?php echo $agent['agent_id']; ?>">
                  <i class="fas fa-eye"></i> View
                </button>
                <button class="btn btn-action" data-toggle="modal" data-target="#deleteModal<?php echo $agent['agent_id']; ?>" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); margin-left: 5px;">
                  <i class="fas fa-trash"></i> Delete
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Results Summary -->
      <div class="admin-results-summary">
        <i class="fas fa-info-circle"></i>
        <span><strong>Results Summary:</strong> Showing <?php echo count($agents_result); ?> agent<?php echo count($agents_result) != 1 ? 's' : ''; ?> in the system.</span>
      </div>
      <?php else: ?>
      <div class="no-agents-message">
        <i class="fas fa-search"></i>
        <h4>No Agents Found</h4>
        <p>There are no agents registered in the system yet.</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<!-- Modals - Placed Outside Table -->
<?php
  if(!empty($agents_result)){
    foreach($agents_result as $agent){
?>
<!-- Modal - View Details -->
<div class="modal fade" id="agentModal<?php echo $agent['agent_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="agentModalLabel<?php echo $agent['agent_id']; ?>" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="agentModalLabel<?php echo $agent['agent_id']; ?>">Agent Details</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <h6 class="mb-3">Personal Information</h6>
        <p><strong>Agent ID:</strong> <?php echo $agent['agent_id']; ?></p>
        <p><strong>Employee Number:</strong> <?php echo $agent['employee_number']; ?></p>
        <p><strong>Full Name:</strong> <?php echo $agent['full_name']; ?></p>
        <p><strong>Email:</strong> <?php echo $agent['email']; ?></p>
        <p><strong>Phone:</strong> <?php echo $agent['phone']; ?></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-info" style="background: linear-gradient(135deg, var(--accent-blue), var(--secondary-blue)); color: #fff; border: none; padding: 10px 24px; border-radius: 10px; font-weight: 600;" data-dismiss="modal">Close</button>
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
  if(!empty($agents_result)){
    foreach($agents_result as $agent){
?>
<div class="modal fade" id="deleteModal<?php echo $agent['agent_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel<?php echo $agent['agent_id']; ?>" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="deleteModalLabel<?php echo $agent['agent_id']; ?>">Delete Agent</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <p><strong>Are you sure you want to delete this agent?</strong></p>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($agent['full_name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($agent['email']); ?></p>
        <p style="color: #dc3545;"><strong>⚠️ Warning:</strong> This action will permanently delete the agent record. This cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <form method="POST" style="display: inline;">
          <input type="hidden" name="agent_id" value="<?php echo $agent['agent_id']; ?>">
          <button type="submit" name="delete_agent" class="btn btn-danger">Delete Agent</button>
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
