<?php
/**
 * Fix Seat Numbers - Convert from numeric format to airline format
 * 
 * Converts seat_id from numeric (1, 2, 3... 300) to proper airline format (1A, 1B, 1C, 1D, 2A, 2B...)
 * With distribution:
 * - Seats 1-4 (1A, 1B, 1C, 1D): First Class
 * - Seats 5-64 (2A-16D): Business Class  
 * - Seats 65-300 (17A-75D): Economy Class
 */

require 'DbSecure.php';

try {
    $db = new DbSecure();
    
    // Get all seats to convert
    $sql = "SELECT seat_id FROM seats ORDER BY seat_id";
    $seats = $db->fetchAll($sql);
    
    if (empty($seats)) {
        echo "No seats found in database.";
        $db->disconnect();
        exit;
    }
    
    $updated = 0;
    $errors = [];
    
    foreach ($seats as $seat) {
        $seat_id = $seat['seat_id'];
        
        // Calculate row and column from seat_id
        $row = ceil($seat_id / 4);
        $col_index = ($seat_id - 1) % 4;
        $col_letter = chr(65 + $col_index); // A=65, B=66, C=67, D=68
        $formatted_seat = $row . $col_letter;
        
        // Determine seat class based on seat_id
        if ($seat_id <= 4) {
            $seat_class = 'FIRST';
        } elseif ($seat_id <= 64) {
            $seat_class = 'BUSINESS';
        } else {
            $seat_class = 'ECONOMY';
        }
        
        // Update the seat with formatted seat_number and correct class
        $update_sql = "UPDATE seats SET seat_number = :seat_number, seat_class = :seat_class WHERE seat_id = :seat_id";
        
        try {
            $db->query($update_sql, [
                ':seat_number' => $formatted_seat,
                ':seat_class' => $seat_class,
                ':seat_id' => $seat_id
            ]);
            $updated++;
        } catch (Exception $e) {
            $errors[] = "Error updating seat_id $seat_id: " . $e->getMessage();
        }
    }
    
    $db->disconnect();
    
    // Display results
    echo "<!DOCTYPE html>";
    echo "<html><head><title>Seat Number Fix</title>";
    echo "<style>
        body { font-family: Arial, sans-serif; background: #0a1f2e; color: #d0d0d0; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; background: rgba(26, 58, 82, 0.8); padding: 30px; border-radius: 10px; }
        h2 { color: #00D9FF; }
        .success { color: #00ff00; }
        .error { color: #ff4444; }
        .info { color: #00D9FF; margin: 10px 0; }
    </style></head><body>";
    
    echo "<div class='container'>";
    echo "<h2>✓ Seat Number Fix Complete</h2>";
    echo "<div class='success'>Total seats updated: <strong>$updated</strong></div>";
    
    if (!empty($errors)) {
        echo "<div class='error'><strong>Errors encountered:</strong>";
        foreach ($errors as $error) {
            echo "<div>- " . htmlspecialchars($error) . "</div>";
        }
        echo "</div>";
    } else {
        echo "<div class='success'>No errors encountered!</div>";
    }
    
    echo "<div class='info'><strong>Sample conversions:</strong></div>";
    echo "<div style='margin-left: 20px;'>";
    echo "Seat 1 → 1A (First Class)<br>";
    echo "Seat 2 → 1B (First Class)<br>";
    echo "Seat 4 → 1D (First Class)<br>";
    echo "Seat 5 → 2A (Business Class)<br>";
    echo "Seat 64 → 16D (Business Class)<br>";
    echo "Seat 65 → 17A (Economy Class)<br>";
    echo "Seat 300 → 75D (Economy Class)<br>";
    echo "</div>";
    
    echo "<div style='margin-top: 30px;'>";
    echo "<a href='../main.php' style='color: #00D9FF; text-decoration: none;'>← Return to Home</a>";
    echo "</div>";
    echo "</div>";
    echo "</body></html>";
    
} catch (Exception $e) {
    echo "Critical error: " . htmlspecialchars($e->getMessage());
}
?>
