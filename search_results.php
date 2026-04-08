<?php
session_start();
require 'file/DbSecure.php';

if(!isset($_SESSION['uid'])) {
    header('location:loginasrs.php');
    exit;
}

if (!isset($_SESSION['search_results'])) {
    header('location:book_flight.php?error=' . urlencode('No search results available. Please search again.'));
    exit;
}

$flights = $_SESSION['search_results'];
$search_params = $_SESSION['search_params'] ?? [];

// Initialize DbSecure for price calculations
$db = new DbSecure();
?>
<!DOCTYPE html>
<html lang="en">
<?php $title = "Flight Results | FlightMatrix Aviation"; ?>
<?php require 'head.php'; ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <style>
        /* =====================================================
           PROFESSIONAL SEARCH RESULTS STYLING
        ===================================================== */

        :root {
            --primary-blue: #0a3d62;
            --secondary-blue: #1e5f8a;
            --accent-blue: #3498db;
            --kenya-cyan: #00d9ff;
            --light-bg: #f4f7fb;
            --white: #ffffff;
            --text-dark: #2c3e50;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --card-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        body {
            position: relative;
            background: var(--light-bg) !important;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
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

        /* Navigation Bar */
        .navbar {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue)) !important;
            padding: 1.2rem 2rem !important;
            box-shadow: 0 8px 32px rgba(10, 61, 98, 0.3) !important;
            backdrop-filter: blur(20px);
            border-bottom: 2px solid var(--kenya-cyan);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            letter-spacing: 0.5px;
            color: var(--white) !important;
            transition: all 0.3s ease;
        }

        .navbar-brand:hover {
            text-shadow: 0 0 20px var(--kenya-cyan);
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .nav-link:hover {
            color: var(--kenya-cyan) !important;
            border-bottom-color: var(--kenya-cyan);
            text-shadow: 0 0 10px rgba(0, 217, 255, 0.5);
        }

        /* Main Content */
        main {
            min-height: calc(100vh - 200px);
            padding: 3rem 0;
            position: relative;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 1.5rem;
            position: relative;
            z-index: 2;
        }

        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--accent-blue), #2980b9);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .back-button:hover {
            background: linear-gradient(135deg, #2980b9, #1c5aa0);
            transform: translateX(-4px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
            color: white;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 3rem;
            padding: 2rem;
            background: linear-gradient(135deg, rgba(10, 61, 98, 0.1), rgba(30, 95, 138, 0.08));
            border-radius: 12px;
            border-left: 4px solid var(--kenya-cyan);
            backdrop-filter: blur(10px);
        }

        .page-header h2 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0 0 0.5rem 0;
            letter-spacing: -0.5px;
        }

        .page-header i {
            color: var(--kenya-cyan);
            margin-right: 0.8rem;
        }

        .page-header p {
            color: var(--text-dark);
            font-size: 1rem;
            margin: 0;
            font-weight: 500;
        }

        .page-header strong {
            color: var(--secondary-blue);
            font-weight: 700;
        }

        /* Alerts */
        .alert {
            border-radius: 12px;
            border: 1px solid;
            padding: 1.5rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
            animation: slideDown 0.4s ease;
        }

        .alert-warning {
            background: linear-gradient(135deg, rgba(241, 196, 15, 0.1), rgba(243, 156, 18, 0.08));
            border-color: #f39c12;
            color: #8B6914;
        }

        .alert h4 {
            font-weight: 700;
            margin-bottom: 0.8rem;
            margin-top: 0;
        }

        .alert p {
            margin: 0 0 1rem 0;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Flight Card */
        .flight-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.8rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(232, 238, 245, 0.8);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            animation: fadeIn 0.5s ease-out backwards;
            backdrop-filter: blur(10px);
        }

        .flight-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .flight-card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .flight-card:nth-child(3) {
            animation-delay: 0.3s;
        }

        .flight-card:nth-child(n+4) {
            animation-delay: calc(0.1s * (var(--index, 1) - 3));
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .flight-card:hover {
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.12);
            transform: translateY(-6px);
            border-color: var(--kenya-cyan);
        }

        /* Flight Info */
        .flight-number {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 1rem;
            letter-spacing: 0.5px;
        }

        .flight-number-sub {
            font-size: 0.85rem;
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .flight-info {
            color: var(--text-dark);
            line-height: 1.8;
        }

        .flight-info strong {
            display: block;
            font-size: 1.1rem;
            color: var(--primary-blue);
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .flight-time {
            display: block;
            font-size: 1rem;
            color: var(--secondary-blue);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .flight-info small {
            display: block;
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Price Section */
        .price {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--kenya-cyan), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .price-label {
            font-size: 0.8rem;
            color: #7f8c8d;
            font-weight: 600;
            -webkit-text-fill-color: unset;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 0.3rem;
        }

        /* Book Button */
        .btn-select {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.9rem 1.8rem;
            background: linear-gradient(135deg, var(--kenya-cyan), #2ecc71);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(0, 217, 255, 0.3);
            text-align: center;
            width: 100%;
            border: none;
            cursor: pointer;
        }

        .btn-select:hover {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 217, 255, 0.4);
            color: white;
        }

        .btn-select:active {
            transform: translateY(-1px);
        }

        .btn-select i {
            font-size: 1.1rem;
        }

        /* Bootstrap Button Override */
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue), #2980b9) !important;
            border: none !important;
            padding: 0.75rem 1.5rem !important;
            font-weight: 700 !important;
            border-radius: 8px !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3) !important;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #1c5aa0) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4) !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .page-header {
                padding: 1.5rem;
                margin-bottom: 2rem;
            }

            .page-header h2 {
                font-size: 1.5rem;
            }

            .flight-card {
                padding: 1.2rem;
                margin-bottom: 1rem;
            }

            .flight-card .row {
                display: flex;
                flex-direction: column;
            }

            .flight-card .col-md-8,
            .flight-card .col-md-4 {
                width: 100%;
                margin-bottom: 1rem;
            }

            .text-right {
                text-align: left !important;
            }

            .price {
                margin-bottom: 1rem;
            }

            .btn-select {
                width: 100%;
            }

            main {
                padding: 2rem 0;
            }
        }

        /* Accessibility */
        .back-button:focus,
        .btn-select:focus,
        .btn-primary:focus {
            outline: 2px solid var(--kenya-cyan);
            outline-offset: 2px;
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
                <li class="nav-item"><a class="nav-link" href="book_flight.php">Book Flight</a></li>
                <li class="nav-item"><a class="nav-link" href="my_tickets.php">My Tickets</a></li>
                <li class="nav-item"><a class="nav-link" href="bookings1.php">Completed Bookings</a></li>
                <li class="nav-item"><a class="nav-link" href="rprofile.php">Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="loginasrs.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <main>
        <div class="container">
            <a href="book_flight.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Search
            </a>

            <div class="page-header">
                <h2><i class="fas fa-search"></i> Flight Search Results</h2>
            </div>

            <?php require 'message.php'; ?>

            <?php if (empty($flights)): ?>
                <div class="alert alert-warning">
                    <h4>✈️ No flights found</h4>
                    <p>Please try different search criteria or dates.</p>
                    <a href="book_flight.php" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search Again
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($flights as $flight): ?>
                    <div class="flight-card">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="flight-number">
                                    <?php echo htmlspecialchars($flight['flight_number']); ?>
                                    <span class="flight-number-sub"><?php echo htmlspecialchars($flight['airline_name']); ?></span>
                                </div>
                                <div class="flight-info">
                                    <strong><?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?></strong>
                                    <span class="flight-time"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($flight['departure_time']); ?> - <?php echo htmlspecialchars($flight['arrival_time']); ?></span>
                                    <small><i class="fas fa-plane"></i> <?php echo htmlspecialchars($flight['aircraft_type']); ?> • <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($flight['status']); ?></small>
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                <div class="price">
                                    KES <?php 
                                        $adjusted_price = $db->getAdjustedPrice(
                                            $flight['price_per_seat'], 
                                            $search_params['class'] ?? 'Economy'
                                        );
                                        echo number_format($adjusted_price, 2); 
                                    ?>
                                    <div class="price-label">per seat</div>
                                </div>
                                <a href="book_flight_handler.php?flight_id=<?php echo $flight['flight_id']; ?>" class="btn-select">
                                    <i class="fas fa-ticket-alt"></i> Book Flight
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
