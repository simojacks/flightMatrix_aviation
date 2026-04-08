<?php
/**
 * PNR Generator Utility
 * Generates unique PNR codes and manages PNR-related operations
 */

class PNRGenerator {
    
    /**
     * Generate a unique PNR code
     * Format: 2 letters + 6 digits (e.g., BK123456)
     * @param mysqli/PDO connection $conn
     * @return string Unique PNR code
     */
    public static function generateUniquePNR($conn) {
        $maxAttempts = 100;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            // Generate random PNR: 2 letters + 6 digits
            $letters = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2);
            $digits = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $pnr = $letters . $digits;
            
            // Check if PNR already exists
            try {
                $sql = "SELECT COUNT(*) as count FROM passenger_details WHERE p_pnr = :pnr";
                if (method_exists($conn, 'fetchOne')) {
                    // DbSecure connection
                    $result = $conn->fetchOne($sql, [':pnr' => $pnr]);
                    $exists = $result['count'] > 0;
                } else {
                    // Direct PDO connection
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([':pnr' => $pnr]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $exists = $result['count'] > 0;
                }
                
                if (!$exists) {
                    return $pnr;
                }
            } catch (Exception $e) {
                error_log("Error checking PNR uniqueness: " . $e->getMessage());
            }
            
            $attempt++;
        }
        
        throw new Exception("Failed to generate unique PNR after $maxAttempts attempts");
    }
    
    /**
     * Create a new PNR record for a passenger
     * @param DbSecure|Connection $conn Database connection (DbSecure or Connection class)
     * @param string $pnr The PNR code
     * @param int|null $flight_id Optional flight ID
     * @return int|string The p_id (primary key) of the created record
     */
    public static function createPNRRecord($conn, $pnr, $flight_id = null) {
        try {
            $sql = "INSERT INTO passenger_details (p_pnr, p_fid, p_status, p_seats, p_extra) 
                    VALUES (:pnr, :fid, 'Pending', '', 0)";
            
            $params = [
                ':pnr' => $pnr,
                ':fid' => $flight_id
            ];
            
            if (method_exists($conn, 'executeQuery')) {
                // DbSecure connection
                $conn->executeQuery($sql, $params);
                // Get the last insert ID using DbSecure's public method
                $lastId = $conn->getLastInsertId();
            } else {
                // Direct Connection object
                $conn->executeQuery($sql, $params);
                $lastId = $conn->getLastInsertId();
            }
            
            return $lastId;
        } catch (Exception $e) {
            throw new Exception("Failed to create PNR record: " . $e->getMessage());
        }
    }
    
    /**
     * Link a passenger to their PNR
     * @param mysqli/PDO $conn Database connection
     * @param int $passenger_id The passenger ID
     * @param string $pnr The PNR code
     * @return bool True if successful
     */
    public static function linkPassengerToPNR($conn, $passenger_id, $pnr) {
        try {
            $sql = "INSERT INTO user_bookings (uid, p_pnr) VALUES (:uid, :pnr)";
            
            $params = [
                ':uid' => $passenger_id,
                ':pnr' => $pnr
            ];
            
            if (method_exists($conn, 'executeQuery')) {
                // DbSecure connection
                $conn->executeQuery($sql, $params);
            } else {
                // Direct PDO connection
                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
            }
            
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to link passenger to PNR: " . $e->getMessage());
        }
    }
}
?>
