<?php
/**
 * SeatFormatter - Consistent Seat Number Formatting
 * 
 * Provides centralized, consistent seat number formatting across the system.
 * Handles both numeric and formatted seat numbers.
 * 
 * Seat Layout: 50 rows × 6 columns (A-F) = 300 total seats
 * - Row 1A, 1B, 1C, 1D, 1E, 1F = Row 1
 * - Row 2A, 2B, 2C, 2D, 2E, 2F = Row 2
 * - ... up to Row 50A-50F
 */

class SeatFormatter {
    
    /**
     * Format a seat number to airline standard (e.g., 1A, 2B, 50F)
     * 
     * Handles both:
     * - Already-formatted seats: "1A", "2B" -> returns as-is (uppercase)
     * - Numeric seats: Not expected with 6-column layout, but handled for compatibility
     * 
     * @param mixed $seatNum - Seat number (formatted string or numeric id)
     * @return string Formatted seat number (e.g., "1A", "2B") or "N/A" if invalid
     */
    public static function format($seatNum) {
        if ($seatNum === 'Pending' || $seatNum === null || empty($seatNum)) {
            return 'N/A';
        }
        
        // If already contains letters (formatted as 1A, 2B, etc.), just return uppercase
        if (preg_match('/[A-Za-z]/', $seatNum)) {
            return strtoupper($seatNum);
        }
        
        // Handle pure numeric format (legacy - shouldn't happen with 6-column layout)
        if (is_numeric($seatNum)) {
            $seatNumber = (int)$seatNum;
            // For 6 seats per row: row = ceil($seatNumber / 6), col = (($seatNumber - 1) % 6)
            $rowNum = ceil($seatNumber / 6);
            $posInRow = ($seatNumber - 1) % 6;
            $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
            return $rowNum . $letters[$posInRow];
        }
        
        return strtoupper(trim($seatNum));
    }
    
    /**
     * Validate a seat number format
     * 
     * @param string $seatNum - Seat number to validate (e.g., "1A", "50F")
     * @return bool True if valid format, false otherwise
     */
    public static function isValid($seatNum) {
        if (!is_string($seatNum)) {
            return false;
        }
        
        // Format: Row (1-50) + Letter (A-F)
        if (preg_match('/^([1-9]|[1-4]\d|50)([A-F])$/', strtoupper($seatNum))) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Get row number from formatted seat
     * 
     * @param string $seatNum - Formatted seat (e.g., "1A", "50F")
     * @return int|null Row number (1-50) or null if invalid
     */
    public static function getRow($seatNum) {
        if (!self::isValid($seatNum)) {
            return null;
        }
        
        if (preg_match('/^(\d+)/', $seatNum, $matches)) {
            return (int)$matches[1];
        }
        
        return null;
    }
    
    /**
     * Get column letter from formatted seat
     * 
     * @param string $seatNum - Formatted seat (e.g., "1A", "50F")
     * @return string|null Column letter (A-F) or null if invalid
     */
    public static function getColumn($seatNum) {
        if (!self::isValid($seatNum)) {
            return null;
        }
        
        if (preg_match('/([A-F])$/', strtoupper($seatNum), $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
}
?>
