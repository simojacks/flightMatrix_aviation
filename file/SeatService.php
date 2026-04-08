<?php
/**
 * SeatService - Unified Seat Management Service
 * 
 * Provides atomic, transaction-safe seat operations to prevent
 * double-booking and ensure consistent seat status across the system.
 * 
 * Usage:
 *   $seatService = new SeatService();
 *   $result = $seatService->reserveSeat($passengerId, $flightId, $seatId, $pnr);
 *   $available = $seatService->getAvailableSeats($flightId);
 *   // ... etc
 */

require_once 'DbSecure.php';

class SeatService {
    
    private $db;
    private $tablesInitialized = false;
    
    public function __construct() {
        $this->db = new DbSecure();
        // Ensure tables exist immediately upon initialization
        $this->initializeAllTables();
    }
    
    /**
     * Initialize all required seating tables
     * Called automatically on construction
     */
    private function initializeAllTables() {
        if ($this->tablesInitialized) {
            return; // Already initialized
        }
        
        try {
            // Create seats table if it doesn't exist or has wrong schema
            $this->createSeatsTableIfNeeded();
            
            // Create bookings table if it doesn't exist or has wrong schema
            $this->createBookingsTableIfNeeded();
            
            $this->tablesInitialized = true;
            error_log("SeatService: All tables initialized successfully");
        } catch (Exception $e) {
            error_log("SeatService: Warning - table initialization encountered error: " . $e->getMessage());
            // Don't throw - allow queries to attempt and use the validation/fix in ensureSeatingTablesExist()
        }
    }
    
    /**
     * Create or fix the seats table
     */
    private function createSeatsTableIfNeeded() {
        try {
            // Test if seats table exists AND has seat_number column
            // This is critical - table might exist but with wrong schema
            $result = $this->db->fetchOne("SELECT seat_id, seat_number FROM seats LIMIT 1", []);
            
            // Check if table has FIRST class support in ENUM
            try {
                $this->db->query("INSERT INTO seats (flight_id, seat_number, seat_class) VALUES (0, 'TEST', 'FIRST') ON DUPLICATE KEY UPDATE seat_class='FIRST'", []);
                error_log("SeatService: seats table exists with correct schema including FIRST class");
                return; // All good, table is correct
            } catch (Exception $enumCheckError) {
                error_log("SeatService: Detected old ENUM without FIRST class - dropping and recreating table");
                // Old ENUM doesn't support FIRST, need to drop and recreate
                throw $enumCheckError;
            }
        } catch (Exception $e) {
            // Table doesn't exist OR has wrong ENUM
            error_log("SeatService: Creating/fixing seats table - " . $e->getMessage());
            
            // Try to drop if exists (in case it has wrong schema)
            try {
                $this->db->query("DROP TABLE IF EXISTS seats", []);
                error_log("SeatService: Dropped existing seats table");
            } catch (Exception $dropError) {
                error_log("SeatService: Warning dropping seats table: " . $dropError->getMessage());
            }
            
            // Create the table with correct schema
            $sql = "CREATE TABLE `seats` (
                      `seat_id` INT(11) NOT NULL AUTO_INCREMENT,
                      `flight_id` INT(11) NOT NULL,
                      `seat_number` VARCHAR(5) NOT NULL,
                      `seat_class` ENUM('FIRST', 'BUSINESS', 'ECONOMY') NOT NULL DEFAULT 'ECONOMY',
                      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                      PRIMARY KEY (`seat_id`),
                      UNIQUE KEY `uk_flight_seat` (`flight_id`, `seat_number`),
                      INDEX `idx_flight_id` (`flight_id`),
                      INDEX `idx_seat_class` (`seat_class`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            
            try {
                $this->db->query($sql, []);
                error_log("SeatService: seats table created successfully with all columns including FIRST class");
            } catch (Exception $createError) {
                error_log("SeatService: Critical error creating seats table: " . $createError->getMessage());
                throw $createError;
            }
        }
    }
    
    /**
     * Create or fix the bookings table
     */
    private function createBookingsTableIfNeeded() {
        try {
            // Test if bookings table exists with required columns
            $this->db->fetchOne("SELECT booking_id, flight_id, seat_id, booking_status FROM bookings LIMIT 1", []);
            // If we get here, table exists with correct columns
            error_log("SeatService: bookings table exists with correct schema");
        } catch (Exception $e) {
            // Table doesn't exist OR missing required columns
            error_log("SeatService: Creating/fixing bookings table - " . $e->getMessage());
            
            // Try to drop if exists (in case it has wrong schema)
            try {
                $this->db->query("DROP TABLE IF EXISTS bookings", []);
                error_log("SeatService: Dropped existing bookings table");
            } catch (Exception $dropError) {
                error_log("SeatService: Warning dropping bookings table: " . $dropError->getMessage());
            }
            
            // Create the table with correct schema
            $sql = "CREATE TABLE `bookings` (
                      `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
                      `passenger_id` INT(11),
                      `flight_id` INT(11) NOT NULL,
                      `seat_id` INT(11) NOT NULL,
                      `booking_status` ENUM('RESERVED', 'CONFIRMED', 'CANCELLED') NOT NULL DEFAULT 'RESERVED',
                      `booking_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                      PRIMARY KEY (`booking_id`),
                      UNIQUE KEY `uk_flight_seat` (`flight_id`, `seat_id`),
                      INDEX `idx_passenger_id` (`passenger_id`),
                      INDEX `idx_flight_id` (`flight_id`),
                      INDEX `idx_booking_status` (`booking_status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            
            try {
                $this->db->query($sql, []);
                error_log("SeatService: bookings table created successfully with all columns");
            } catch (Exception $createError) {
                error_log("SeatService: Critical error creating bookings table: " . $createError->getMessage());
                throw $createError;
            }
        }
    }
    
    /**
     * Check if blocked_seats table exists
     * @return bool
     */
    private function blockedSeatsTableExists() {
        try {
            $result = $this->db->fetchOne(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
                 WHERE TABLE_SCHEMA = (SELECT DATABASE()) AND TABLE_NAME = 'blocked_seats' LIMIT 1",
                []
            );
            return $result !== null;
        } catch (Exception $e) {
            error_log("SeatService: Could not check blocked_seats table: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all seats for a flight with their current booking status
     * 
     * @param int $flightId
     * @return array Array of seat objects with status
     */
    public function getAllSeats($flightId) {
        try {
            // Ensure tables exist first
            $this->ensureSeatingTablesExist();
            
            // Initialize seats if they don't exist (idempotent)
            $this->initializeFlightSeats($flightId);
            
            // Verify FIRST class seats exist - if not, fix them
            $checkFirst = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM seats WHERE flight_id = :flight_id AND seat_class = 'FIRST'",
                [':flight_id' => $flightId]
            );
            
            if (!$checkFirst || $checkFirst['count'] == 0) {
                error_log("getAllSeats: No FIRST class seats found for flight $flightId - fixing");
                try {
                    // Fix the seat distribution (rows 1-5 = FIRST, 6-15 = BUSINESS, 16-50 = ECONOMY)
                    $this->db->query(
                        "UPDATE seats SET seat_class = 'FIRST' 
                         WHERE flight_id = :flight_id AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) <= 5",
                        [':flight_id' => $flightId]
                    );
                    
                    $this->db->query(
                        "UPDATE seats SET seat_class = 'BUSINESS' 
                         WHERE flight_id = :flight_id 
                         AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) BETWEEN 6 AND 15",
                        [':flight_id' => $flightId]
                    );
                    
                    $this->db->query(
                        "UPDATE seats SET seat_class = 'ECONOMY' 
                         WHERE flight_id = :flight_id AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) >= 16",
                        [':flight_id' => $flightId]
                    );
                    
                    error_log("getAllSeats: Successfully fixed seat classes for flight $flightId");
                } catch (Exception $fixError) {
                    error_log("getAllSeats: Warning - could not fix seat classes: " . $fixError->getMessage());
                }
            }
            
            // Build query conditionally based on whether blocked_seats table exists
            $hasBlockedSeatsTable = $this->blockedSeatsTableExists();
            
            if ($hasBlockedSeatsTable) {
                $sql = "SELECT s.seat_id, s.seat_number, s.seat_class,
                               CASE WHEN b.booking_id IS NOT NULL THEN 1 ELSE 0 END as is_booked,
                               CASE WHEN bs.blocked_seat_id IS NOT NULL AND bs.released_at IS NULL THEN 1 ELSE 0 END as is_blocked,
                               b.booking_status, b.passenger_id, b.booking_time
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        LEFT JOIN blocked_seats bs ON s.seat_id = bs.seat_id 
                            AND bs.flight_id = :flight_id 
                            AND bs.released_at IS NULL
                        WHERE s.flight_id = :flight_id
                        ORDER BY s.seat_number";
            } else {
                // Fallback query without blocked_seats table
                $sql = "SELECT s.seat_id, s.seat_number, s.seat_class,
                               CASE WHEN b.booking_id IS NOT NULL THEN 1 ELSE 0 END as is_booked,
                               0 as is_blocked,
                               b.booking_status, b.passenger_id, b.booking_time
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        WHERE s.flight_id = :flight_id
                        ORDER BY s.seat_number";
            }
            
            return $this->db->fetchAll($sql, [':flight_id' => $flightId]);
        } catch (Exception $e) {
            throw new Exception("Error retrieving seats: " . $e->getMessage());
        }
    }
    
    /**
     * Get available seats for a flight, optionally filtered by class
     * 
     * @param int $flightId
     * @param string $seatClass (optional) - 'ECONOMY', 'BUSINESS', or 'FIRST' for all
     * @return array Array of available seat numbers
     */
    public function getAvailableSeats($flightId, $seatClass = null) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            $hasBlockedSeatsTable = $this->blockedSeatsTableExists();
            
            if ($hasBlockedSeatsTable) {
                $sql = "SELECT s.seat_id, s.seat_number, s.seat_class
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        LEFT JOIN blocked_seats bs ON s.seat_id = bs.seat_id 
                            AND bs.flight_id = :flight_id 
                            AND bs.released_at IS NULL
                        WHERE s.flight_id = :flight_id
                        AND b.booking_id IS NULL
                        AND bs.blocked_seat_id IS NULL";
            } else {
                // Fallback without blocked_seats table
                $sql = "SELECT s.seat_id, s.seat_number, s.seat_class
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        WHERE s.flight_id = :flight_id
                        AND b.booking_id IS NULL";
            }
            
            $params = [':flight_id' => $flightId];
            
            if ($seatClass) {
                $sql .= " AND s.seat_class = :seat_class";
                $params[':seat_class'] = $seatClass;
            }
            
            $sql .= " ORDER BY s.seat_number";
            
            return $this->db->fetchAll($sql, $params);
        } catch (Exception $e) {
            throw new Exception("Error retrieving available seats: " . $e->getMessage());
        }
    }
    
    /**
     * Get booked/reserved seats for a flight
     * 
     * @param int $flightId
     * @return array Array of booked seat information
     */
    public function getBookedSeats($flightId) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            $sql = "SELECT s.seat_id, s.seat_number, s.seat_class, b.passenger_id, b.booking_status, b.booking_time
                    FROM seats s
                    INNER JOIN bookings b ON s.seat_id = b.seat_id 
                        AND b.flight_id = :flight_id 
                        AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                    WHERE s.flight_id = :flight_id
                    ORDER BY s.seat_number";
            
            return $this->db->fetchAll($sql, [':flight_id' => $flightId]);
        } catch (Exception $e) {
            throw new Exception("Error retrieving booked seats: " . $e->getMessage());
        }
    }
    
    /**
     * Reserve a seat for a passenger (atomic operation with pessimistic locking)
     * 
     * This method MUST be called within a transaction to ensure atomicity.
     * It uses FOR UPDATE locking to prevent race conditions.
     * 
     * @param int $passengerId
     * @param int $flightId
     * @param int $seatId
     * @param string $pnr - PNR for passenger_details update
     * @return array Booking record with booking_id
     * @throws Exception If seat is unavailable or booking fails
     */
    public function reserveSeat($passengerId, $flightId, $seatId, $pnr) {
        try {
            // Ensure tables exist before proceeding
            $this->ensureSeatingTablesExist();
            
            $this->db->beginTransaction();
            
            try {
                // Step 0: Check if this passenger already has a RESERVED booking for this flight
                // If they do, we need to remove it before creating a new one
                $sql = "SELECT booking_id, seat_id FROM bookings 
                        WHERE passenger_id = :passenger_id AND flight_id = :flight_id 
                        AND booking_status = 'RESERVED'";
                
                $existingUserBooking = $this->db->fetchOne($sql, [
                    ':passenger_id' => $passengerId, 
                    ':flight_id' => $flightId
                ]);
                
                // If there's an existing reservation and it's for a DIFFERENT seat, delete it
                // This allows the user to change their seat selection before payment
                if ($existingUserBooking && $existingUserBooking['seat_id'] != $seatId) {
                    error_log("Seat change detected: Passenger $passengerId changing from seat {$existingUserBooking['seat_id']} to $seatId on flight $flightId");
                    $sql = "DELETE FROM bookings WHERE booking_id = :booking_id";
                    $this->db->query($sql, [':booking_id' => $existingUserBooking['booking_id']]);
                } elseif ($existingUserBooking && $existingUserBooking['seat_id'] == $seatId) {
                    // Same seat selected again - just return the existing booking
                    error_log("Seat re-selection detected: Passenger $passengerId re-selecting seat $seatId on flight $flightId");
                    $bookingId = $existingUserBooking['booking_id'];
                    
                    $this->db->commit();
                    
                    return [
                        'success' => true,
                        'booking_id' => $bookingId,
                        'seat_id' => $seatId,
                        'message' => 'Seat already reserved'
                    ];
                }
                
                // Step 1: Lock the seat row for update (pessimistic locking)
                // This prevents other transactions from modifying it
                $sql = "SELECT seat_id FROM seats 
                        WHERE seat_id = :seat_id AND flight_id = :flight_id 
                        FOR UPDATE";
                
                $seatLock = $this->db->fetchOne($sql, [':seat_id' => $seatId, ':flight_id' => $flightId]);
                
                if (!$seatLock) {
                    throw new Exception("Seat not found");
                }
                
                // Step 2: Check if seat is available (with lock held)
                $sql = "SELECT booking_id FROM bookings 
                        WHERE seat_id = :seat_id AND flight_id = :flight_id 
                        AND booking_status IN ('CONFIRMED', 'RESERVED')";
                
                $existingBooking = $this->db->fetchOne($sql, [':seat_id' => $seatId, ':flight_id' => $flightId]);
                
                if ($existingBooking) {
                    throw new Exception("Seat already booked by another passenger");
                }
                
                // Step 3: Insert the new booking (now we can safely do this with lock held)
                $sql = "INSERT INTO bookings (passenger_id, flight_id, seat_id, booking_status) 
                        VALUES (:passenger_id, :flight_id, :seat_id, 'RESERVED')";
                
                $stmt = $this->db->query($sql, [
                    ':passenger_id' => $passengerId,
                    ':flight_id' => $flightId,
                    ':seat_id' => $seatId
                ]);
                
                // Get the inserted booking ID
                $bookingId = $this->db->getLastInsertId();
                
                // Step 4: Update passenger_details with seat and status
                if ($pnr) {
                    $sql = "SELECT seat_number FROM seats WHERE seat_id = :seat_id";
                    $seatInfo = $this->db->fetchOne($sql, [':seat_id' => $seatId]);
                    
                    $sql = "UPDATE passenger_details 
                            SET p_seats = :seat_number, p_status = 'Pending Payment' 
                            WHERE p_pnr = :pnr";
                    
                    $this->db->query($sql, [
                        ':seat_number' => $seatInfo['seat_number'],
                        ':pnr' => $pnr
                    ]);
                }
                
                $this->db->commit();
                
                return [
                    'success' => true,
                    'booking_id' => $bookingId,
                    'seat_id' => $seatId,
                    'status' => 'RESERVED'
                ];
                
            } catch (Exception $e) {
                $this->db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            throw new Exception("Seat reservation failed: " . $e->getMessage());
        }
    }
    
    /**
     * Confirm a reservation (change status from RESERVED to CONFIRMED)
     * Called after successful payment
     * 
     * @param int $bookingId
     * @param string $pnr
     * @return bool Success
     */
    public function confirmReservation($bookingId, $pnr = null) {
        try {
            $this->db->beginTransaction();
            
            try {
                // Lock the booking for consistency
                $sql = "SELECT booking_id FROM bookings WHERE booking_id = :booking_id FOR UPDATE";
                $booking = $this->db->fetchOne($sql, [':booking_id' => $bookingId]);
                
                if (!$booking) {
                    throw new Exception("Booking not found");
                }
                
                // Confirm the booking
                $sql = "UPDATE bookings SET booking_status = 'CONFIRMED' WHERE booking_id = :booking_id";
                $this->db->query($sql, [':booking_id' => $bookingId]);
                
                // Update passenger status if PNR provided
                if ($pnr) {
                    $sql = "UPDATE passenger_details SET p_status = 'Paid' WHERE p_pnr = :pnr";
                    $this->db->query($sql, [':pnr' => $pnr]);
                }
                
                $this->db->commit();
                
                return true;
                
            } catch (Exception $e) {
                $this->db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            throw new Exception("Confirmation failed: " . $e->getMessage());
        }
    }
    
    /**
     * Release/cancel a reservation (e.g., user cancels before payment)
     * 
     * @param int $bookingId
     * @return bool Success
     */
    public function releaseReservation($bookingId) {
        try {
            $this->db->beginTransaction();
            
            try {
                // Get booking details first
                $sql = "SELECT * FROM bookings WHERE booking_id = :booking_id FOR UPDATE";
                $booking = $this->db->fetchOne($sql, [':booking_id' => $bookingId]);
                
                if (!$booking) {
                    throw new Exception("Booking not found");
                }
                
                // Delete the booking (release the seat)
                $sql = "DELETE FROM bookings WHERE booking_id = :booking_id";
                $this->db->query($sql, [':booking_id' => $bookingId]);
                
                // Reset passenger status if applicable
                if ($booking['passenger_id']) {
                    $sql = "UPDATE passenger_details SET p_status = 'Pending Seat Selection' 
                            WHERE p_pnr = (SELECT p_pnr FROM user_bookings WHERE uid = :uid LIMIT 1)";
                    $this->db->query($sql, [':uid' => $booking['passenger_id']]);
                }
                
                $this->db->commit();
                
                return true;
                
            } catch (Exception $e) {
                $this->db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            throw new Exception("Release failed: " . $e->getMessage());
        }
    }
    
    /**
     * Check if a specific seat is available
     * 
     * @param int $flightId
     * @param int $seatId
     * @return bool True if available, false if booked or blocked
     */
    public function isSeatAvailable($flightId, $seatId) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            // Check if seat is booked
            $sql = "SELECT booking_id FROM bookings 
                    WHERE flight_id = :flight_id AND seat_id = :seat_id 
                    AND booking_status IN ('CONFIRMED', 'RESERVED')
                    LIMIT 1";
            
            $booking = $this->db->fetchOne($sql, [
                ':flight_id' => $flightId,
                ':seat_id' => $seatId
            ]);
            
            if ($booking !== null) {
                return false; // Seat is booked
            }
            
            // Check if seat is blocked (only if table exists)
            $hasBlockedSeatsTable = $this->blockedSeatsTableExists();
            
            if ($hasBlockedSeatsTable) {
                $sql = "SELECT blocked_seat_id FROM blocked_seats 
                        WHERE flight_id = :flight_id AND seat_id = :seat_id 
                        AND released_at IS NULL
                        LIMIT 1";
                
                $blocked = $this->db->fetchOne($sql, [
                    ':flight_id' => $flightId,
                    ':seat_id' => $seatId
                ]);
                
                return $blocked === null; // Available only if not blocked
            }
            
            return true; // Available (blocked_seats table doesn't exist)
            
        } catch (Exception $e) {
            throw new Exception("Error checking seat availability: " . $e->getMessage());
        }
    }
    
    /**
     * Get seat occupancy statistics for a flight
     * 
     * @param int $flightId
     * @return array Statistics including total, booked, available, blocked, reserved
     */
    public function getSeatStatistics($flightId) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            $hasBlockedSeatsTable = $this->blockedSeatsTableExists();
            
            if ($hasBlockedSeatsTable) {
                $sql = "SELECT 
                            COUNT(s.seat_id) as total_seats,
                            SUM(CASE WHEN b.booking_status = 'CONFIRMED' THEN 1 ELSE 0 END) as confirmed_seats,
                            SUM(CASE WHEN b.booking_status = 'RESERVED' THEN 1 ELSE 0 END) as reserved_seats,
                            SUM(CASE WHEN bs.blocked_seat_id IS NOT NULL AND bs.released_at IS NULL THEN 1 ELSE 0 END) as blocked_seats,
                            SUM(CASE WHEN b.booking_id IS NULL AND bs.blocked_seat_id IS NULL THEN 1 ELSE 0 END) as available_seats
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        LEFT JOIN blocked_seats bs ON s.seat_id = bs.seat_id 
                            AND bs.flight_id = :flight_id 
                            AND bs.released_at IS NULL
                        WHERE s.flight_id = :flight_id";
            } else {
                // Fallback without blocked_seats table
                $sql = "SELECT 
                            COUNT(s.seat_id) as total_seats,
                            SUM(CASE WHEN b.booking_status = 'CONFIRMED' THEN 1 ELSE 0 END) as confirmed_seats,
                            SUM(CASE WHEN b.booking_status = 'RESERVED' THEN 1 ELSE 0 END) as reserved_seats,
                            0 as blocked_seats,
                            SUM(CASE WHEN b.booking_id IS NULL THEN 1 ELSE 0 END) as available_seats
                        FROM seats s
                        LEFT JOIN bookings b ON s.seat_id = b.seat_id 
                            AND b.flight_id = :flight_id 
                            AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                        WHERE s.flight_id = :flight_id";
            }
            
            $stats = $this->db->fetchOne($sql, [':flight_id' => $flightId]);
            
            return [
                'total' => (int)$stats['total_seats'],
                'confirmed' => (int)($stats['confirmed_seats'] ?? 0),
                'reserved' => (int)($stats['reserved_seats'] ?? 0),
                'blocked' => (int)($stats['blocked_seats'] ?? 0),
                'available' => (int)($stats['available_seats'] ?? 0),
                'booked' => ((int)($stats['confirmed_seats'] ?? 0) + (int)($stats['reserved_seats'] ?? 0))
            ];
            
        } catch (Exception $e) {
            throw new Exception("Error calculating statistics: " . $e->getMessage());
        }
    }
    
    /**
     * Initialize seats for a flight (idempotent - safe to call multiple times)
     * Creates default 300 seats (50 rows × 6 seats) if they don't exist
     * Automatically fixes seats that had old class assignments
     * 
     * @param int $flightId
     * @return bool Success
     */
    private function initializeFlightSeats($flightId) {
        /**
         * AIRCRAFT SEATING CONFIGURATION - 300 Total Seats
         * 
         * Structure:
         * - Layout: 6 seats per row, 3-3 configuration (A-B-C | D-E-F)
         * - Total Rows: 50 (numbered 1-50)
         * 
         * Class Distribution (Non-overlapping):
         * - FIRST CLASS:     Rows 1-5 (1A-5F)       - 30 seats   - 5 rows × 6 seats
         * - BUSINESS CLASS:  Rows 6-15 (6A-15F)    - 60 seats   - 10 rows × 6 seats
         * - ECONOMY CLASS:   Rows 16-50 (16A-50F)  - 210 seats  - 35 rows × 6 seats
         * - TOTAL: 300 seats
         * 
         * Seat Numbering Format: {ROW}{LETTER}
         * - 1A, 1B, 1C, 1D, 1E, 1F = Row 1 (6 seats)
         * - 2A, 2B, 2C, 2D, 2E, 2F = Row 2 (6 seats)
         * - ...
         * - 50A, 50B, 50C, 50D, 50E, 50F = Row 50 (6 seats)
         */
        try {
            // Check if seats already exist for this flight
            $sql = "SELECT COUNT(*) as count FROM seats WHERE flight_id = :flight_id";
            $result = $this->db->fetchOne($sql, [':flight_id' => $flightId]);
            
            if ($result && $result['count'] > 0) {
                // Seats exist - verify and fix FIRST class assignments
                $checkFirst = $this->db->fetchOne(
                    "SELECT COUNT(*) as count FROM seats WHERE flight_id = :flight_id AND seat_class = 'FIRST'",
                    [':flight_id' => $flightId]
                );
                
                // If no FIRST class seats found, we need to update the distribution
                if (!$checkFirst || $checkFirst['count'] == 0) {
                    error_log("Flight $flightId missing FIRST class seats - updating distribution");
                    
                    try {
                        // Update rows 1-5 to FIRST class (1A-5F = 30 seats)
                        $this->db->query(
                            "UPDATE seats SET seat_class = 'FIRST' 
                             WHERE flight_id = :flight_id AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) <= 5",
                            [':flight_id' => $flightId]
                        );
                        
                        // Update rows 6-15 to BUSINESS class (6A-15F = 60 seats)
                        $this->db->query(
                            "UPDATE seats SET seat_class = 'BUSINESS' 
                             WHERE flight_id = :flight_id 
                             AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) BETWEEN 6 AND 15",
                            [':flight_id' => $flightId]
                        );
                        
                        // Update rows 16-50 to ECONOMY class (16A-50F = 210 seats)
                        $this->db->query(
                            "UPDATE seats SET seat_class = 'ECONOMY' 
                             WHERE flight_id = :flight_id AND CAST(SUBSTRING(seat_number, 1, LENGTH(seat_number)-1) AS UNSIGNED) >= 16",
                            [':flight_id' => $flightId]
                        );
                        
                        error_log("Seat classes updated for flight $flightId: FIRST(Rows 1-5), BUSINESS(Rows 6-15), ECONOMY(Rows 16-50)");
                    } catch (Exception $updateError) {
                        error_log("Critical: Could not update seat classes: " . $updateError->getMessage());
                        throw $updateError;
                    }
                }
                
                return true; // Already initialized for this flight
            }
            
            // Start transaction for atomic initialization
            $this->db->beginTransaction();
            
            try {
                // Create 300 seats in 3 classes:
                // FIRST CLASS: Rows 1-5 (1A-5F) = 30 seats
                // BUSINESS CLASS: Rows 6-15 (6A-15F) = 60 seats
                // ECONOMY CLASS: Rows 16-50 (16A-50F) = 210 seats
                
                for ($row = 1; $row <= 50; $row++) {
                    for ($col = 0; $col < 6; $col++) {
                        // Create seat number like 1A, 1B, 1C, 1D, 1E, 1F, 2A, etc.
                        $col_letter = chr(65 + $col); // A=65, B=66, C=67, D=68, E=69, F=70
                        $seatNumber = $row . $col_letter;
                        
                        // Assign class based on row number
                        if ($row <= 5) {
                            $seatClass = 'FIRST';      // Rows 1-5 (30 seats)
                        } elseif ($row <= 15) {
                            $seatClass = 'BUSINESS';   // Rows 6-15 (60 seats)
                        } else {
                            $seatClass = 'ECONOMY';    // Rows 16-50 (210 seats)
                        }
                        
                        // Use INSERT IGNORE to handle race conditions
                        $sql = "INSERT IGNORE INTO seats (flight_id, seat_number, seat_class) 
                                VALUES (:flight_id, :seat_number, :seat_class)";
                        
                        $this->db->query($sql, [
                            ':flight_id' => $flightId,
                            ':seat_number' => $seatNumber,
                            ':seat_class' => $seatClass
                        ]);
                    }
                }
                
                $this->db->commit();
                error_log("Seats initialized for flight $flightId - Total: 300 (FIRST: 30, BUSINESS: 60, ECONOMY: 210), Layout: 50 rows × 6 seats");
                return true;
                
            } catch (Exception $e) {
                try {
                    $this->db->query("ROLLBACK", []);
                } catch (Exception $re) {}
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Seat initialization error for flight $flightId: " . $e->getMessage());
            return true; // Return true anyway - seats might have been created by another process
        }
    }
    
    /**
     * Create the seats table (assumes it doesn't exist or has been dropped)
     * @return void
     */
    
    /**
     * Ensure both seating tables exist before operations
     * This is mainly a safety check since tables are initialized in constructor
     * @return void
     */
    private function ensureSeatingTablesExist() {
        try {
            // Validate that both tables exist with required columns
            // This is more thorough than just checking if tables exist
            $this->db->fetchOne("SELECT seat_id, seat_number FROM seats LIMIT 1", []);
            $this->db->fetchOne("SELECT booking_id, flight_id, seat_id FROM bookings LIMIT 1", []);
            
            error_log("SeatService: Seating tables validated with correct schema");
        } catch (Exception $e) {
            error_log("SeatService: Seating tables fail validation - attempting to fix: " . $e->getMessage());
            // If validation fails, try to recreate tables
            try {
                $this->createSeatsTableIfNeeded();
                $this->createBookingsTableIfNeeded();
                error_log("SeatService: Tables recreated after validation failure");
            } catch (Exception $fixError) {
                error_log("SeatService: Critical - Error fixing seating tables: " . $fixError->getMessage());
                throw new Exception("Failed to ensure seating tables exist: " . $fixError->getMessage());
            }
        }
    }
    
    
    /**
     * Clean up old reservations (e.g., cancel reservations older than 24 hours)
     * Useful for releasing seats from incomplete transactions
     * 
     * @param int $hoursOld - Release reservations older than this many hours
     * @return int Number of reservations released
     */
    public function releaseOldReservations($hoursOld = 24) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            $sql = "DELETE FROM bookings 
                    WHERE booking_status = 'RESERVED' 
                    AND booking_time < DATE_SUB(NOW(), INTERVAL :hours HOUR)";
            
            $stmt = $this->db->query($sql, [':hours' => $hoursOld]);
            
            return $this->db->getRowCount($stmt);
            
        } catch (Exception $e) {
            throw new Exception("Error releasing old reservations: " . $e->getMessage());
        }
    }
    
    /**
     * Get booking details for a specific seat
     * 
     * @param int $flightId
     * @param int $seatId
     * @return array|null Booking information or null if available
     */
    public function getBookingForSeat($flightId, $seatId) {
        try {
            // Ensure tables exist with proper schema
            $this->ensureSeatingTablesExist();
            
            $sql = "SELECT b.booking_id, b.passenger_id, b.booking_status, b.booking_time,
                           s.seat_number, s.seat_class,
                           p.full_name, p.email
                    FROM bookings b
                    LEFT JOIN seats s ON b.seat_id = s.seat_id
                    LEFT JOIN passengers p ON b.passenger_id = p.passenger_id
                    WHERE b.flight_id = :flight_id AND b.seat_id = :seat_id
                    AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                    LIMIT 1";
            
            return $this->db->fetchOne($sql, [
                ':flight_id' => $flightId,
                ':seat_id' => $seatId
            ]);
            
        } catch (Exception $e) {
            throw new Exception("Error retrieving booking information: " . $e->getMessage());
        }
    }
    
    /**
     * Disconnect from database
     */
    public function disconnect() {
        $this->db->disconnect();
    }
}
?>
