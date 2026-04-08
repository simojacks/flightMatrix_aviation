<?php
/**
 * Initialize Seats for All Flights
 * 
 * This script ensures all flights have seats initialized in the seats table.
 * It creates 300 seats (001-300) for each flight that doesn't already have seats.
 * Run this script once when setting up the project to ensure no occupied seats initially.
 */

require 'DbSecure.php';

try {
    $db = new DbSecure();
    
    // Get all flights
    $sql = "SELECT flight_id FROM flights";
    $flights = $db->fetchAll($sql);
    
    if (empty($flights)) {
        echo "No flights found in database.";
        $db->disconnect();
        exit;
    }
    
    $seatsCreated = 0;
    
    foreach ($flights as $flight) {
        $flight_id = $flight['flight_id'];
        
        // Check if this flight already has seats
        $sql = "SELECT COUNT(*) as count FROM seats WHERE flight_id = :flight_id";
        $result = $db->fetchOne($sql, [':flight_id' => $flight_id]);
        
        if ($result['count'] == 0) {
            // Create 300 seats for this flight (75 rows x 4 seats per row)
            // Distribution: 4 First Class + 60 Business + 210 Economy = 300 total
            for ($i = 1; $i <= 300; $i++) {
                // Convert numeric ID to airline format (1A, 1B, 1C, 1D, 2A, ..., 75D)
                $row = ceil($i / 4);
                $col_index = ($i - 1) % 4;
                $col_letter = chr(65 + $col_index); // A=65, B=66, C=67, D=68
                $seat_number = $row . $col_letter;
                
                // Determine class: First=1-4, Business=5-64, Economy=65-300
                if ($i <= 4) {
                    $seat_class = 'FIRST';
                } elseif ($i <= 64) {
                    $seat_class = 'BUSINESS';
                } else {
                    $seat_class = 'ECONOMY';
                }
                
                $sql = "INSERT INTO seats (flight_id, seat_number, seat_class) VALUES (:flight_id, :seat_number, :seat_class)";
                $db->query($sql, [
                    ':flight_id' => $flight_id,
                    ':seat_number' => $seat_number,
                    ':seat_class' => $seat_class
                ]);
                
                $seatsCreated++;
            }
            echo "✓ Created 300 seats for Flight ID: $flight_id<br>";
        } else {
            echo "✓ Flight ID $flight_id already has seats initialized<br>";
        }
    }
    
    $db->disconnect();
    
    echo "<hr>";
    echo "<strong>Total seats created: $seatsCreated</strong><br>";
    echo "All flights now have available seats. You can start the booking process with no occupied seats!<br>";
    echo "<a href='../main.php' style='color: #0066cc;'>← Return to Home</a>";
    
} catch (Exception $e) {
    echo "Error initializing seats: " . htmlspecialchars($e->getMessage());
}
?>
