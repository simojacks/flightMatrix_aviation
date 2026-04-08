<?php
session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

// Ensure user or agent is logged in
if (!isset($_SESSION['uid']) && !isset($_SESSION['aemail'])) {
    header('location:loginasrs.php');
    exit;
}

$uid = isset($_SESSION['uid']) ? $_SESSION['uid'] : null;
$is_agent = isset($_SESSION['aemail']);
$flight_id = isset($_GET['flight_id']) ? intval($_GET['flight_id']) : null;

if (!$flight_id) {
    header('location:book_flight.php?error=' . urlencode('Invalid flight selection.'));
    exit;
}

$flight = null;
$seats = [];
$seat_stats = null;
$error = null;
$booked_seats_by_passenger = [];

try {
    $db = new DbSecure();
    $seatService = new SeatService();

    // Fetch flight details
    $sql = "SELECT flight_id, flight_number, airline_name, departure_city, arrival_city,
                   DATE_FORMAT(departure_time, '%Y-%m-%d') as departure_date,
                   TIME_FORMAT(departure_time, '%H:%i') as departure_time,
                   TIME_FORMAT(arrival_time, '%H:%i') as arrival_time,
                   price_per_seat, aircraft_type, status
            FROM flights WHERE flight_id = :flight_id LIMIT 1";
    $flight = $db->fetchOne($sql, [':flight_id' => $flight_id]);

    if (!$flight) {
        $error = "Flight not found.";
    } else {
        // Get all seats with their real-time status
        $seats = $seatService->getAllSeats($flight_id);
        $seats = is_array($seats) ? array_filter($seats, function($s) { return is_array($s); }) : [];
        
        // Get comprehensive seat statistics
        $seat_stats = $seatService->getSeatStatistics($flight_id);
        
        // Get booked seats with passenger information for agent view
        if ($is_agent) {
            $sql = "SELECT s.seat_number, p.full_name, b.booking_status, b.booking_time,
                           pass.passenger_id
                    FROM bookings b
                    INNER JOIN seats s ON b.seat_id = s.seat_id
                    INNER JOIN passengers pass ON b.passenger_id = pass.passenger_id
                    LEFT JOIN passenger_details p ON pass.passenger_id = p.p_passenger_id
                    WHERE b.flight_id = :flight_id
                    ORDER BY s.seat_number";
            $booked_seats_by_passenger = $db->fetchAll($sql, [':flight_id' => $flight_id]) ?? [];
        }
    }

    $seatService->disconnect();
    $db->disconnect();
} catch (Exception $e) {
    $error = "Error loading seats: " . $e->getMessage();
}

// Function to determine seat status with icon and color
function getSeatStatus($seat) {
    if ($seat['is_blocked']) {
        return 'blocked';
    } elseif ($seat['is_booked']) {
        return $seat['booking_status'] === 'CONFIRMED' ? 'confirmed' : 'reserved';
    } else {
        return 'available';
    }
}

// Function to get seat class label
function getSeatClassLabel($seatClass) {
    $labels = [
        'FIRST' => 'First Class',
        'BUSINESS' => 'Business Class',
        'ECONOMY' => 'Economy Class'
    ];
    return $labels[$seatClass] ?? $seatClass;
}

// Organize seats by row for display
function organizeSeatsByRow($seats) {
    $rows = [];
    foreach ($seats as $seat) {
        $rowNum = (int)substr($seat['seat_number'], 0, -1);
        if (!isset($rows[$rowNum])) {
            $rows[$rowNum] = [];
        }
        $rows[$rowNum][] = $seat;
    }
    ksort($rows);
    return $rows;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Map - FlightMatrix Aviation</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --dark-gradient: linear-gradient(135deg, #2d3436 0%, #000000 100%);
            --primary-blue: #2c3e50;
            --secondary-blue: #3498db;
            --accent-blue: #3498db;
            
            --first-class-color: #FFD700;
            --first-class-light: #FFF8E1;
            --business-class-color: #1E90FF;
            --business-class-light: #E3F2FD;
            --economy-class-color: #28A745;
            --economy-class-light: #E8F5E9;
            
            --available-color: #4CAF50;
            --available-light: #E8F5E9;
            --occupied-color: #F44336;
            --occupied-light: #FFEBEE;
            --blocked-color: #9C27B0;
            --blocked-light: #F3E5F5;
            
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.15);
            --shadow-xl: 0 12px 32px rgba(0, 0, 0, 0.18);
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            padding: 0;
            margin: 0;
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #333;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: linear-gradient(90deg, var(--primary-blue), var(--secondary-blue));
            padding: 12px 0;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.12);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            padding: 8px 0;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.15);
        }

        .navbar .container {
            padding-left: 30px;
            padding-right: 30px;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            letter-spacing: 0.5px;
            color: #fff !important;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .navbar-brand img {
            height: 40px;
            width: auto;
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover {
            transform: scale(1.02);
        }

        .navbar-brand:hover img {
            filter: brightness(1.1);
        }

        .navbar-toggler {
            border: none;
            padding: 8px 12px;
            transition: all 0.3s ease;
        }

        .navbar-toggler:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.3);
            border-radius: 6px;
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }

        .navbar-nav {
            gap: 8px;
        }

        .nav-item {
            margin: 0;
        }

        .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            padding: 10px 18px !important;
            margin: 0 5px;
            border-radius: 8px;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            font-weight: 500;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .navbar-nav .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--accent-blue);
            transform: translateX(-50%);
            transition: width 0.35s ease;
        }

        .navbar-nav .nav-link:hover {
            color: var(--accent-blue) !important;
            background: rgba(255, 255, 255, 0.1);
            padding-left: 20px !important;
            padding-right: 20px !important;
        }

        .navbar-nav .nav-link:hover::before {
            width: 80%;
        }

        .container {
            max-width: 900px;
            padding: 30px 15px;
        }

        .seat-view-container {
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow-xl);
            padding: 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .seat-view-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .flight-header {
            background: var(--primary-gradient);
            color: white;
            padding: 32px;
            border-radius: 12px;
            margin-bottom: 35px;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .flight-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: pulse 8s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.1; }
            50% { transform: scale(1.1); opacity: 0.2; }
        }

        .flight-header > * {
            position: relative;
            z-index: 1;
        }

        .flight-header h2 {
            margin: 0;
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .flight-route {
            font-size: 1.15rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
            opacity: 0.95;
        }

        .flight-route-arrow {
            font-size: 1.4rem;
            animation: slideRight 2s ease-in-out infinite;
        }

        @keyframes slideRight {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(4px); }
        }

        .flight-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-top: 20px;
        }

        .flight-detail-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 16px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .flight-detail-item:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.35);
            transform: translateY(-2px);
        }

        .flight-detail-label {
            font-size: 0.8rem;
            opacity: 0.85;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .flight-detail-value {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #222;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 3px solid;
            border-image: var(--primary-gradient) 1;
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title::before {
            content: '';
            width: 8px;
            height: 8px;
            background: var(--primary-gradient);
            border-radius: 50%;
        }

        .seat-statistics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 18px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            border: 2px solid #e8e8e8;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: var(--shadow-lg);
            border-color: transparent;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card.available {
            border-color: var(--available-color);
            background: linear-gradient(135deg, var(--available-light) 0%, white 100%);
        }

        .stat-card.occupied {
            border-color: var(--occupied-color);
            background: linear-gradient(135deg, var(--occupied-light) 0%, white 100%);
        }

        .stat-card.blocked {
            border-color: var(--blocked-color);
            background: linear-gradient(135deg, var(--blocked-light) 0%, white 100%);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 8px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card.available .stat-number {
            color: var(--available-color);
            -webkit-text-fill-color: var(--available-color);
        }

        .stat-card.occupied .stat-number {
            color: var(--occupied-color);
            -webkit-text-fill-color: var(--occupied-color);
        }

        .stat-card.blocked .stat-number {
            color: var(--blocked-color);
            -webkit-text-fill-color: var(--blocked-color);
        }

        .stat-label {
            font-size: 0.95rem;
            color: #555;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .legend {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: var(--shadow-sm);
        }

        .legend h5 {
            margin-bottom: 12px;
            font-weight: 700;
            color: #222;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: inline;
        }

        .legend-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .legend-item:hover {
            transform: translateX(2px);
            box-shadow: var(--shadow-sm);
        }

        .legend-color-box {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 2px solid #999;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }

        .legend-item-text {
            font-size: 0.85rem;
            color: #333;
            line-height: 1.3;
        }

        .legend-item-text strong {
            font-weight: 700;
            color: #222;
        }

        .seat-map-container {
            background: linear-gradient(to bottom, #fafbfc, #ffffff);
            padding: 36px;
            border-radius: 12px;
            margin-bottom: 35px;
            border: 2px solid #e8e8e8;
            overflow-x: auto;
            box-shadow: var(--shadow-sm);
        }

        .airplane {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 0 auto;
            max-width: 650px;
        }

        .cockpit {
            width: 85%;
            height: 50px;
            background: var(--dark-gradient);
            border-radius: 0 0 50px 50px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .cockpit::before {
            content: '';
            position: absolute;
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            top: 5px;
            left: 20%;
        }

        .cockpit::after {
            content: '';
            position: absolute;
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            top: 5px;
            right: 20%;
        }

        .seat-rows {
            display: flex;
            flex-direction: column;
            gap: 22px;
            width: 100%;
        }

        .seat-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(-10px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .row-label {
            width: 48px;
            text-align: center;
            font-weight: 700;
            color: #667eea;
            font-size: 0.95rem;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            padding: 6px;
            border-radius: 6px;
        }

        .row-seats {
            display: flex;
            gap: 10px;
        }

        .seat {
            width: 44px;
            height: 44px;
            border: 2px solid;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            text-transform: uppercase;
        }

        .seat:hover:not([disabled]) {
            transform: scale(1.12) rotateY(10deg);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
            z-index: 10;
        }

        .seat[disabled] {
            cursor: not-allowed;
        }

        /* Available Seats */
        .seat.available {
            background: linear-gradient(135deg, var(--available-light) 0%, white 100%);
            border-color: var(--available-color);
            color: var(--available-color);
            box-shadow: 0 2px 6px rgba(76, 175, 80, 0.15);
        }

        .seat.available:hover {
            background: var(--available-color);
            color: white;
            box-shadow: 0 6px 18px rgba(76, 175, 80, 0.35);
        }

        /* Occupied/Booked Seats - Solid Red */
        .seat.occupied,
        .seat.confirmed,
        .seat.reserved {
            background: #F44336;
            border-color: #D32F2F;
            color: #D32F2F;
            opacity: 1;
            box-shadow: 0 4px 12px rgba(244, 67, 54, 0.35);
        }

        .seat.occupied:hover,
        .seat.confirmed:hover,
        .seat.reserved:hover {
            box-shadow: 0 6px 18px rgba(244, 67, 54, 0.5);
            transform: scale(1.08);
            z-index: 100;
        }


        /* Blocked Seats */
        .seat.blocked {
            background: linear-gradient(135deg, var(--blocked-light) 0%, white 100%);
            border-color: var(--blocked-color);
            color: var(--blocked-color);
            opacity: 0.5;
            box-shadow: 0 2px 6px rgba(156, 39, 176, 0.1);
        }

        /* Seat Classes */
        .seat.first-class {
            border-width: 3px;
            background: linear-gradient(135deg, #FFF8E1 0%, #FFFDE7 100%);
            border-color: var(--first-class-color);
            color: #F57F17;
            box-shadow: 0 3px 10px rgba(255, 215, 0, 0.25);
        }

        .seat.first-class.available:hover {
            background: var(--first-class-color);
            color: #333;
            box-shadow: 0 6px 20px rgba(255, 215, 0, 0.4);
        }

        .seat.first-class.occupied,
        .seat.first-class.confirmed,
        .seat.first-class.reserved {
            background: #F44336 !important;
            border-color: #D32F2F !important;
            color: #D32F2F !important;
        }

        .seat.business-class {
            border-width: 2px;
            background: linear-gradient(135deg, var(--business-class-light) 0%, #E8EAF6 100%);
            border-color: var(--business-class-color);
            color: var(--business-class-color);
        }

        .seat.business-class.available:hover {
            background: var(--business-class-color);
            color: white;
            box-shadow: 0 6px 20px rgba(30, 144, 255, 0.35);
        }

        .seat.business-class.occupied,
        .seat.business-class.confirmed,
        .seat.business-class.reserved {
            background: #F44336 !important;
            border-color: #D32F2F !important;
            color: #D32F2F !important;
        }

        .seat.economy-class {
            border-width: 2px;
        }

        .seat.economy-class.occupied,
        .seat.economy-class.confirmed,
        .seat.economy-class.reserved {
            background: #F44336 !important;
            border-color: #D32F2F !important;
            color: #D32F2F !important;
        }

        .seat-class-label {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 20px;
            padding: 12px 16px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-left: 4px solid;
            border-image: var(--primary-gradient) 1;
            border-radius: 6px;
            text-align: center;
            width: 100%;
            color: #667eea;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .gap {
            width: 20px;
        }

        .exit {
            width: 44px;
            height: 44px;
            border: 2px dashed #bbb;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f9f9f9;
            color: #999;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .action-buttons {
            display: none;
        }

        .btn {
            display: none;
        }

        .btn-primary {
            display: none;
        }

        .btn-secondary {
            display: none;
        }

        .error-message {
            background: linear-gradient(135deg, var(--occupied-light) 0%, #FFF5F5 100%);
            border-left: 4px solid var(--occupied-color);
            color: #C62828;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: var(--shadow-sm);
            font-weight: 500;
        }

        .error-message strong {
            color: #B71C1C;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .navbar-nav {
                margin-top: 15px;
            }

            .navbar-nav .nav-link {
                padding: 8px 12px !important;
            }

            .seat-view-container {
                padding: 20px;
            }

            .flight-header {
                padding: 20px;
            }

            .flight-header h2 {
                font-size: 1.5rem;
            }

            .flight-details {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .seat {
                width: 38px;
                height: 38px;
                font-size: 0.65rem;
            }

            .row-label {
                width: 40px;
                font-size: 0.85rem;
            }

            .seat-row {
                gap: 10px;
            }

            .row-seats {
                gap: 8px;
            }

            .gap {
                width: 16px;
            }

            .legend-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .section-title {
                font-size: 1.2rem;
                margin-bottom: 18px;
            }

            .seat-statistics {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 2rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .seat-view-container {
                padding: 15px;
            }

            .flight-header {
                padding: 15px;
            }

            .flight-header h2 {
                font-size: 1.2rem;
            }

            .flight-route {
                font-size: 1rem;
                gap: 10px;
            }

            .seat {
                width: 35px;
                height: 35px;
                font-size: 0.6rem;
            }

            .row-label {
                width: 35px;
                font-size: 0.75rem;
            }

            .cockpit {
                font-size: 0.75rem;
            }

            .legend-color-box {
                width: 40px;
                height: 40px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="<?php echo $is_agent ? 'agent_dashboard.php' : 'main.php'; ?>"><i class="fas fa-plane"></i> FlightMatrix Aviation</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav ml-auto">
                <?php if($is_agent): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="agent_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="agent_flights.php"><i class="fas fa-plane-departure"></i> Flights</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="agent_passengers.php"><i class="fas fa-users"></i> Passengers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="loginasrs.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="main.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <div class="container">
        <?php if($is_agent): ?>
        <div style="margin-bottom: 30px; animation: slideUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);">
            <a href="agent_flights.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; color: #3498db; border: 2px solid #3498db; border-radius: 10px; text-decoration: none; font-weight: 600; transition: all 0.3s ease;">
                <i class="fas fa-arrow-left"></i> Back to Flights
            </a>
        </div>
        <?php endif; ?>
        <div class="seat-view-container">
            <!-- Flight Header -->
            <?php if ($flight): ?>
                <div class="flight-header">
                    <h2><?php echo htmlspecialchars($flight['airline_name']); ?> - Flight <?php echo htmlspecialchars($flight['flight_number']); ?></h2>
                    <div class="flight-route">
                        <span><?php echo htmlspecialchars($flight['departure_city']); ?></span>
                        <span class="flight-route-arrow">→</span>
                        <span><?php echo htmlspecialchars($flight['arrival_city']); ?></span>
                    </div>
                    <div class="flight-details">
                        <div class="flight-detail-item">
                            <div class="flight-detail-label">Departure Date</div>
                            <div class="flight-detail-value"><?php echo htmlspecialchars($flight['departure_date']); ?></div>
                        </div>
                        <div class="flight-detail-item">
                            <div class="flight-detail-label">Departure Time</div>
                            <div class="flight-detail-value"><?php echo htmlspecialchars($flight['departure_time']); ?></div>
                        </div>
                        <div class="flight-detail-item">
                            <div class="flight-detail-label">Arrival Time</div>
                            <div class="flight-detail-value"><?php echo htmlspecialchars($flight['arrival_time']); ?></div>
                        </div>
                        <div class="flight-detail-item">
                            <div class="flight-detail-label">Aircraft</div>
                            <div class="flight-detail-value"><?php echo htmlspecialchars($flight['aircraft_type']); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Seat Statistics - REAL-TIME STATUS -->
                <?php if ($seat_stats): ?>
                    <div class="section-title">🛫 Real-Time Seat Status & Availability</div>
                    <div class="seat-statistics" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 35px; padding: 20px; background: #f8f9ff; border-radius: 12px; border-left: 4px solid var(--primary-gradient);">
                        
                        <!-- Available Seats -->
                        <div class="stat-card available" style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo $seat_stats['available'] ?? 0; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">✓ Available Seats</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Ready for booking</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">⭐</div>
                        </div>

                        <!-- Confirmed Bookings -->
                        <div class="stat-card" style="background: linear-gradient(135deg, #F44336 0%, #e53935 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo $seat_stats['confirmed'] ?? 0; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">✔ Confirmed Bookings</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Paid & ready for flight</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">✔</div>
                        </div>

                        <!-- Reserved (Pending Payment) -->
                        <div class="stat-card" style="background: linear-gradient(135deg, #FF9800 0%, #f57c00 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(255, 152, 0, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo $seat_stats['reserved'] ?? 0; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">⏳ Pending Payment</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Reserved, awaiting payment</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">⏳</div>
                        </div>

                        <!-- Blocked Seats -->
                        <div class="stat-card blocked" style="background: linear-gradient(135deg, #9C27B0 0%, #8e24aa 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo $seat_stats['blocked'] ?? 0; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">🚫 Blocked Seats</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Unavailable for booking</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">🚫</div>
                        </div>

                        <!-- Total Seats -->
                        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo $seat_stats['total'] ?? 0; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">✈ Total Seats</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Aircraft capacity</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">✈</div>
                        </div>

                        <!-- Occupancy Rate -->
                        <div class="stat-card" style="background: linear-gradient(135deg, #00BCD4 0%, #00acc1 100%); color: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0, 188, 212, 0.3); position: relative; overflow: hidden;">
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2.5em; font-weight: 800; margin-bottom: 8px;"><?php echo ($seat_stats['total'] > 0 ? round(($seat_stats['confirmed'] / $seat_stats['total']) * 100) : 0) . '%'; ?></div>
                                <div style="font-size: 0.95em; font-weight: 600; opacity: 0.95; text-transform: uppercase; letter-spacing: 0.5px;">📊 Occupancy Rate</div>
                                <div style="font-size: 0.85em; opacity: 0.85; margin-top: 8px;">Confirmed against total</div>
                            </div>
                            <div style="position: absolute; top: 0; right: 0; opacity: 0.1; font-size: 3.5em;">📊</div>
                        </div>
                    </div>

                    <!-- Seat Status Summary Row -->
                    <div style="background: white; border-radius: 10px; padding: 18px 24px; margin-bottom: 30px; border-left: 4px solid #667eea; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
                        <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 200px;">
                                <strong style="color: #333; font-size: 1.05em;">Last Updated:</strong>
                                <span style="color: #666; margin-left: 8px;"><?php echo date('Y-m-d H:i:s'); ?></span>
                            </div>
                            <div style="flex: 1; min-width: 200px;">
                                <strong style="color: #333; font-size: 1.05em;">Flight Status:</strong>
                                <span style="color: #4CAF50; margin-left: 8px; font-weight: 600; text-transform: uppercase;"><?php echo htmlspecialchars($flight['status'] ?? 'Unknown'); ?></span>
                            </div>
                            <div style="flex: 1; min-width: 200px;">
                                <strong style="color: #333; font-size: 1.05em;">Booked Rate:</strong>
                                <span style="color: #F44336; margin-left: 8px; font-weight: 600;"><?php echo ($seat_stats['total'] > 0 ? round((($seat_stats['confirmed'] + $seat_stats['reserved']) / $seat_stats['total']) * 100) : 0); ?>%</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Legend -->
                <div class="legend">
                    <h5>Seat Legend</h5>
                    <div class="legend-grid">
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: linear-gradient(135deg, var(--available-light) 0%, white 100%); border-color: var(--available-color); color: var(--available-color);">✓</div>
                            <div class="legend-item-text"><strong>Available</strong> - Open for booking</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: linear-gradient(135deg, #D32F2F 0%, #F44336 100%); border-color: #D32F2F; color: white; font-weight: 800;">✓</div>
                            <div class="legend-item-text"><strong>Confirmed</strong> - Payment completed</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: linear-gradient(135deg, #FF9800 0%, #FFA726 100%); border-color: #F57C00; color: white; font-weight: 700;">⏳</div>
                            <div class="legend-item-text"><strong>Reserved</strong> - Payment pending</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: linear-gradient(135deg, var(--blocked-light) 0%, white 100%); border-color: var(--blocked-color); color: var(--blocked-color); opacity: 0.5;">—</div>
                            <div class="legend-item-text"><strong>Blocked</strong> - Cannot be booked</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: var(--first-class-color); border-color: #DAA520; font-size: 0.7rem;">1ST</div>
                            <div class="legend-item-text"><strong>First Class</strong> - Premium seating</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: var(--business-class-color); border-color: #004B9F; color: white; font-size: 0.7rem;">BIZ</div>
                            <div class="legend-item-text"><strong>Business Class</strong> - Standard comfort</div>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box" style="background: var(--economy-class-color); border-color: #1B5E20; color: white; font-size: 0.7rem;">ECO</div>
                            <div class="legend-item-text"><strong>Economy Class</strong> - Budget seating</div>
                        </div>
                    </div>
                </div>

                <!-- Seat Map -->
                <div class="section-title">Aircraft Seat Map</div>
                <div class="seat-map-container">
                    <div class="airplane">
                        <div class="cockpit">✈ Cockpit ✈</div>

                        <?php
                        $seatsByRow = organizeSeatsByRow($seats);
                        $currentClass = null;
                        
                        // Create a map of seat_number to passenger info for quick lookup
                        $passengerMap = [];
                        foreach ($booked_seats_by_passenger as $booking) {
                            $passengerMap[$booking['seat_number']] = [
                                'name' => $booking['full_name'] ?? 'Unknown',
                                'status' => $booking['booking_status'],
                                'time' => $booking['booking_time']
                            ];
                        }

                        foreach ($seatsByRow as $rowNum => $rowSeats) {
                            // Get the class of the first seat in this row
                            $rowClass = $rowSeats[0]['seat_class'] ?? 'ECONOMY';

                            // Display class label when transitioning between classes
                            if ($rowClass !== $currentClass) {
                                echo '<div class="seat-class-label">' . getSeatClassLabel($rowClass) . '</div>';
                                $currentClass = $rowClass;
                            }

                            echo '<div class="seat-row">';
                            echo '<div class="row-label">' . $rowNum . '</div>';
                            echo '<div class="row-seats">';

                            // Sort seats by column letter
                            usort($rowSeats, function($a, $b) {
                                $colA = substr($a['seat_number'], -1);
                                $colB = substr($b['seat_number'], -1);
                                return strcmp($colA, $colB);
                            });

                            $lastCol = null;
                            foreach ($rowSeats as $seat) {
                                $col = substr($seat['seat_number'], -1);

                                // Add gap in middle (between C and D for 6-seat rows)
                                if ($lastCol !== null && $col > $lastCol && ord($col) - ord($lastCol) > 1) {
                                    echo '<div class="gap"></div>';
                                }

                                $status = getSeatStatus($seat);
                                $seatClass = strtolower(str_replace('_', '-', $seat['seat_class'])) . '-class';
                                $disabled = ($status !== 'available') ? 'disabled' : '';
                                
                                // Prepare passenger info for agents viewing confirmed seats
                                $passengerInfo = '';
                                $dataAttrs = 'data-seat-id="' . htmlspecialchars($seat['seat_id']) . '" data-seat-number="' . htmlspecialchars($seat['seat_number']) . '"';
                                
                                if ($is_agent && isset($passengerMap[$seat['seat_number']]) && $status === 'confirmed') {
                                    $pInfo = $passengerMap[$seat['seat_number']];
                                    $passengerInfo = htmlspecialchars($pInfo['name'] ?? 'Unknown');
                                    $dataAttrs .= ' data-passenger="' . $passengerInfo . '" title="' . htmlspecialchars($seat['seat_number']) . ' - ' . ucfirst($status) . ' (' . $passengerInfo . ')"';
                                } else {
                                    $dataAttrs .= ' title="' . htmlspecialchars($seat['seat_number']) . ' - ' . ucfirst($status) . '"';
                                }

                                echo sprintf(
                                    '<div class="seat %s %s" %s %s>%s</div>',
                                    $seatClass,
                                    $status,
                                    $dataAttrs,
                                    $disabled,
                                    htmlspecialchars(substr($seat['seat_number'], -1))
                                );

                                $lastCol = $col;
                            }

                            echo '</div>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>

            <?php else: ?>
                <div class="error-message">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require 'footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
