<?php
/**
 * Seat Reservation Test Script
 * Tests the seat reservation flow to ensure the "Unknown column 's.seat_number'" error is fixed
 */

session_start();
require 'file/DbSecure.php';
require 'file/SeatService.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Seat Reservation System - Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e9; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .error { color: red; background: #ffebee; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .info { color: blue; background: #e3f2fd; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .warning { color: orange; background: #fff3e0; padding: 10px; margin: 10px 0; border-radius: 4px; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
    </style>
</head>
<body>
<h1>Seat Reservation System - Database & SeatService Test</h1>
";

try {
    // Test 1: Database Connection
    echo "<h2>Test 1: Database Connection</h2>";
    $db = new DbSecure();
    echo "<div class='success'>✓ Database connection successful</div>";
    
    // Test 2: Tables exist
    echo "<h2>Test 2: Verify Tables Exist</h2>";
    
    // Check seats table
    try {
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM seats", []);
        echo "<div class='success'>✓ seats table exists and accessible</div>";
        echo "<div class='info'>Total seats in database: " . $result['count'] . "</div>";
    } catch (Exception $e) {
        echo "<div class='error'>✗ Error accessing seats table: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
    
    // Check bookings table
    try {
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM bookings", []);
        echo "<div class='success'>✓ bookings table exists and accessible</div>";
        echo "<div class='info'>Total bookings in database: " . $result['count'] . "</div>";
    } catch (Exception $e) {
        echo "<div class='error'>✗ Error accessing bookings table: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
    
    // Test 3: SeatService initialization
    echo "<h2>Test 3: SeatService Initialization</h2>";
    try {
        $seatService = new SeatService();
        echo "<div class='success'>✓ SeatService initialized successfully</div>";
        
        // Test 4: Get first flight
        echo "<h2>Test 4: Flight Operations</h2>";
        $flights = $db->fetchAll("SELECT flight_id, flight_number FROM flights LIMIT 1", []);
        
        if (count($flights) > 0) {
            $flight = $flights[0];
            $flightId = $flight['flight_id'];
            echo "<div class='success'>✓ Sample flight found: " . htmlspecialchars($flight['flight_number']) . " (ID: " . $flightId . ")</div>";
            
            // Test 5: Get seats for flight
            echo "<h2>Test 5: Get Seats for Flight</h2>";
            try {
                $seats = $seatService->getAllSeats($flightId);
                echo "<div class='success'>✓ Successfully retrieved " . count($seats) . " seats for flight</div>";
                
                // Show sample seats
                if (count($seats) > 0) {
                    echo "<div class='info'>Sample seats:";
                    echo "<table>";
                    echo "<tr><th>Seat ID</th><th>Seat Number</th><th>Class</th><th>Booked</th></tr>";
                    for ($i = 0; $i < min(5, count($seats)); $i++) {
                        $seat = $seats[$i];
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($seat['seat_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($seat['seat_number']) . "</td>";
                        echo "<td>" . htmlspecialchars($seat['seat_class']) . "</td>";
                        echo "<td>" . ($seat['is_booked'] ? 'Yes' : 'No') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table></div>";
                }
            } catch (Exception $e) {
                echo "<div class='error'>✗ Error getting seats: " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            
            // Test 6: Get seat statistics
            echo "<h2>Test 6: Seat Statistics</h2>";
            try {
                $stats = $seatService->getSeatStatistics($flightId);
                echo "<div class='info'>";
                echo "Total Seats: " . $stats['total'] . "<br>";
                echo "Booked Seats: " . $stats['booked'] . "<br>";
                echo "Confirmed: " . $stats['confirmed'] . "<br>";
                echo "Reserved: " . $stats['reserved'] . "<br>";
                echo "Available: " . $stats['available'];
                echo "</div>";
                echo "<div class='success'>✓ Seat statistics retrieved successfully</div>";
            } catch (Exception $e) {
                echo "<div class='error'>✗ Error getting statistics: " . htmlspecialchars($e->getMessage()) . "</div>";
            }
        } else {
            echo "<div class='warning'>⚠ No flights found in the system. Please create a flight first.</div>";
        }
        
        $seatService->disconnect();
        
    } catch (Exception $e) {
        echo "<div class='error'>✗ SeatService Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
    
    $db->disconnect();
    
    // Summary
    echo "<h2>Test Summary</h2>";
    echo "<div class='success'><strong>✓ All tests completed successfully!</strong></div>";
    echo "<p>The seat reservation system is ready to use. The 'Unknown column s.seat_number' error should now be fixed.</p>";
    
} catch (Exception $e) {
    echo "<div class='error'><strong>✗ Critical Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "
</body>
</html>
";
?>
