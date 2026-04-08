<?php
session_start();
require_once 'DbSecure.php';

try {
    // Check authentication
    if(!isset($_SESSION['uid'])) {
        header('location:../loginasrs.php');
        exit;
    }

    // Get search parameters
    $departure_city = isset($_POST['departure_city']) ? trim($_POST['departure_city']) : '';
    $arrival_city = isset($_POST['arrival_city']) ? trim($_POST['arrival_city']) : '';
    $departure_date = isset($_POST['departure_date']) ? trim($_POST['departure_date']) : null;
    $class = isset($_POST['class']) ? trim($_POST['class']) : '';

    // Validate inputs
    if (empty($departure_city) || empty($arrival_city)) {
        $error = "Please select both departure and arrival cities.";
        $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php?error=' . urlencode($error) : '../book_flight.php?error=' . urlencode($error);
        header("location:" . $redirect);
        exit;
    }

    if (empty($class)) {
        $error = "Please select a class.";
        $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php?error=' . urlencode($error) : '../book_flight.php?error=' . urlencode($error);
        header("location:" . $redirect);
        exit;
    }

    if ($departure_city === $arrival_city) {
        $error = "Departure and arrival cities must be different.";
        $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php?error=' . urlencode($error) : '../book_flight.php?error=' . urlencode($error);
        header("location:" . $redirect);
        exit;
    }

    // Search flights
    $db = new DbSecure();
    $criteria = [
        'departure_city' => $departure_city,
        'arrival_city' => $arrival_city,
        'departure_date' => $departure_date
    ];
    $flights = $db->searchFlights($criteria);

    if (empty($flights)) {
        $error = "No flights available for your search. Please try different cities or dates.";
        $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php?error=' . urlencode($error) : '../book_flight.php?error=' . urlencode($error);
        header("location:" . $redirect);
        exit;
    }

    // Store search results in session
    $_SESSION['search_results'] = $flights;
    $_SESSION['search_params'] = [
        'departure' => $departure_city,
        'arrival' => $arrival_city,
        'date' => $departure_date,
        'class' => $class
    ];

    $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php' : '../search_results.php';
    header("location:" . $redirect);
    exit;

} catch (Exception $e) {
    $error = "Search failed: " . $e->getMessage();
    $redirect = isset($_POST['from']) && $_POST['from'] == 'pnrinfo' ? '../pnrinfo.php?error=' . urlencode($error) : '../book_flight.php?error=' . urlencode($error);
    header("location:" . $redirect);
    exit;
} finally {
    if(isset($db)) {
        $db->disconnect();
    }
}
?>