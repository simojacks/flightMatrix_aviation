<?php
session_start();
if(!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}
require 'file/DbSecure.php';

try {
    $db = new DbSecure();
    $locations = $db->getUniqueAirports();
    $db->disconnect();
} catch (Exception $e) {
    $locations = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
    <link href="https://fonts.googleapis.com/css?family=Dosis:300,400,700" rel="stylesheet"/>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <title>Book Flight - FlightMatrix Aviation</title>
    <style>
        body {
            position: relative;
            background: #f4f7fb !important;
        }

        /* Background image with controlled visibility */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;

            background: 
                linear-gradient(
                    rgba(10, 61, 98, 0.25),   
                    rgba(30, 95, 138, 0.25)
                ),
                url('../image/ASR5.jpg') no-repeat center center/cover;

            z-index: -2;
        }

        /* Soft blur layer for readability */
        body::after {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;

            backdrop-filter: blur(2px);
            z-index: -1;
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
        <li class="nav-item"><a class="nav-link" href="Userpage.html">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="my_tickets.php">My Tickets</a></li>
        <li class="nav-item"><a class="nav-link" href="bookings1.php">Completed Bookings</a></li>
        <li class="nav-item"><a class="nav-link" href="rprofile.php">Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
      </ul>
    </div>
  </nav>
  <main>
    <div class="container">
            <!-- Page Header -->
            <div class="page-header" style="background: linear-gradient(135deg, #0a3d62, #1e5f8a); padding: 40px 30px; border-radius: 16px; margin-bottom: 40px; box-shadow: 0 8px 25px rgba(10, 61, 98, 0.15); border-left: 6px solid #00d9ff;">
                <h1 style="color: #fff; margin: 0; font-size: 2.2rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);">✈️ Book Your Flight</h1>
                <p style="color: rgba(255, 255, 255, 0.9); margin: 8px 0 0 0; font-size: 1.05rem;">Find and book your perfect flight in just a few clicks</p>
            </div>
            <?php require 'message.php'; ?>

            <!-- Search Form -->
            <div class="search-container" style="background: linear-gradient(135deg, #fff, #f8fafc); border: 2px solid #e0e7f1; border-radius: 16px; padding: 40px 30px; margin-bottom: 40px; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);">
                <h3 style="color: #0a3d62; font-weight: 900; margin-bottom: 30px; font-size: 1.6rem; display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-search" style="color: #3498db; font-size: 1.5rem;"></i> Find Your Perfect Flight
                </h3>

                <form method="POST" action="file/flight_search.php">
                    <div class="row" style="margin-bottom: 20px;">
                        <div class="col-md-6 form-group" style="margin-bottom: 0;">
                            <label for="departure_city" style="font-size: 1.05rem; font-weight: 700; color: #0a3d62; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-plane-departure" style="color: #3498db; font-size: 1.1rem;"></i> Departure City
                            </label>
                            <select class="form-control" name="departure_city" id="departure_city" required style="height: 50px; font-size: 1rem; border-radius: 10px; border: 2px solid #e0e7f1; padding: 12px 16px; transition: all 0.3s ease; font-weight: 600;">
                                <option value="" style="color: #999;">-- Select Departure City --</option>
                                <?php foreach($locations as $loc): ?>
                                    <option value="<?php echo htmlspecialchars($loc['city']); ?>" style="color: #0a3d62; font-weight: 600;">
                                        <?php echo htmlspecialchars($loc['city']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 form-group" style="margin-bottom: 0;">
                            <label for="arrival_city" style="font-size: 1.05rem; font-weight: 700; color: #0a3d62; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-plane-arrival" style="color: #3498db; font-size: 1.1rem;"></i> Arrival City
                            </label>
                            <select class="form-control" name="arrival_city" id="arrival_city" required style="height: 50px; font-size: 1rem; border-radius: 10px; border: 2px solid #e0e7f1; padding: 12px 16px; transition: all 0.3s ease; font-weight: 600;">
                                <option value="" style="color: #999;">-- Select Arrival City --</option>
                                <?php foreach($locations as $loc): ?>
                                    <option value="<?php echo htmlspecialchars($loc['city']); ?>" style="color: #0a3d62; font-weight: 600;">
                                        <?php echo htmlspecialchars($loc['city']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row" style="margin-bottom: 30px;">
                        <div class="col-md-12 form-group" style="margin-bottom: 0;">
                            <label for="class" style="font-size: 1.05rem; font-weight: 700; color: #0a3d62; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-crown" style="color: #3498db; font-size: 1.1rem;"></i> Cabin Class
                            </label>
                            <select class="form-control" name="class" id="class" required style="height: 50px; font-size: 1rem; border-radius: 10px; border: 2px solid #e0e7f1; padding: 12px 16px; transition: all 0.3s ease; font-weight: 600;">
                                <option value="" style="color: #999;">-- Select Cabin Class --</option>
                                <option value="Economy" style="color: #0a3d62; font-weight: 600;">Economy</option>
                                <option value="Business" style="color: #0a3d62; font-weight: 600;">Business</option>
                                <option value="First Class" style="color: #0a3d62; font-weight: 600;">First Class</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 14px 40px; border: none; border-radius: 10px; font-size: 1.1rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 10px; box-shadow: 0 6px 20px rgba(52, 152, 219, 0.3); width: 100%;">
                        <i class="fas fa-search" style="font-size: 1.2rem;"></i> Search Flights
                    </button>
                </form>
            </div>

            <!-- Info Section -->
            <div class="info-section" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-top: 40px;">
                <div style="background: linear-gradient(135deg, #fff, #f8fafc); border: 2px solid #e0e7f1; border-radius: 14px; padding: 30px; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06); transition: all 0.3s ease;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #3498db, #2980b9); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h4 style="color: #0a3d62; font-weight: 700; margin-bottom: 12px; font-size: 1.1rem;">Select Your Route</h4>
                    <p style="color: #666; margin: 0; line-height: 1.6; font-size: 0.95rem;">Choose your departure and arrival cities from our extensive network of destinations worldwide.</p>
                </div>

                <div style="background: linear-gradient(135deg, #fff, #f8fafc); border: 2px solid #e0e7f1; border-radius: 14px; padding: 30px; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06); transition: all 0.3s ease;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #3498db, #2980b9); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);">
                        <i class="fas fa-crown"></i>
                    </div>
                    <h4 style="color: #0a3d62; font-weight: 700; margin-bottom: 12px; font-size: 1.1rem;">Pick Your Class</h4>
                    <p style="color: #666; margin: 0; line-height: 1.6; font-size: 0.95rem;">Select from Economy, Business, or First Class based on your comfort and budget preferences.</p>
                </div>

                <div style="background: linear-gradient(135deg, #fff, #f8fafc); border: 2px solid #e0e7f1; border-radius: 14px; padding: 30px; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06); transition: all 0.3s ease;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #3498db, #2980b9); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h4 style="color: #0a3d62; font-weight: 700; margin-bottom: 12px; font-size: 1.1rem;">Review & Confirm</h4>
                    <p style="color: #666; margin: 0; line-height: 1.6; font-size: 0.95rem;">Review available flights, compare prices, and confirm your booking in seconds.</p>
                </div>
            </div>
        </div>
    </div>
  </main>

    <style>
        /* Sidebar Navigation Hover Effects */
        .side-navbar .nav-link:hover {
            background-color: rgba(52, 152, 219, 0.15) !important;
            color: #0a3d62 !important;
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.1) !important;
        }

        /* Search Button Hover */
        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4) !important;
        }

        /* Form Control Focus */
        .form-control:focus {
            border-color: #3498db !important;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25) !important;
        }

        /* Info Cards Hover */
        .info-section > div:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(52, 152, 219, 0.15) !important;
            border-color: #3498db !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .side-navbar {
                width: 220px !important;
            }

            .main-content {
                margin-left: 220px !important;
                padding: 25px !important;
            }

            .page-header {
                padding: 25px 20px !important;
            }

            .page-header h1 {
                font-size: 1.8rem !important;
            }

            .search-container {
                padding: 25px 20px !important;
            }

            .info-section {
                grid-template-columns: 1fr !important;
                gap: 15px !important;
            }
        }

        @media (max-width: 576px) {
            .side-navbar {
                width: 100%;
                height: auto;
                position: relative;
                border-right: none;
                border-bottom: 2px solid #00d9ff;
                padding: 15px 0;
                margin-bottom: 20px;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .side-navbar ul {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                padding: 0 10px;
            }

            .side-navbar li {
                margin-bottom: 0 !important;
                flex: 1;
                min-width: 100px;
            }

            .side-navbar .nav-link {
                padding: 10px 8px !important;
                font-size: 0.75rem;
            }

            .page-header {
                padding: 20px 15px !important;
            }

            .page-header h1 {
                font-size: 1.4rem !important;
                margin-bottom: 10px !important;
            }

            .page-header p {
                font-size: 0.9rem !important;
            }

            .progress-indicator {
                padding: 20px !important;
                margin-bottom: 25px !important;
            }

            .progress-steps {
                gap: 8px !important;
            }

            .step-number {
                width: 40px !important;
                height: 40px !important;
                font-size: 1rem !important;
            }

            .progress-arrow {
                display: none;
            }

            .search-container {
                padding: 20px 15px !important;
                margin-bottom: 25px !important;
            }

            .search-container h3 {
                font-size: 1.3rem !important;
                margin-bottom: 20px !important;
            }

            .info-section {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
                margin-top: 20px !important;
            }

            .info-section > div {
                padding: 20px !important;
            }

            .info-section h4 {
                font-size: 1rem !important;
            }

            .info-section p {
                font-size: 0.85rem !important;
            }

            button[type="submit"] {
                padding: 12px 20px !important;
                font-size: 1rem !important;
            }
        }
    </style>
</body>
</html>
