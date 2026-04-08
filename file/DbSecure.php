<?php
/**
 * DbSecure - Secure Database Operations
 * Provides prepared statement wrappers for common CRUD operations
 * Prevents SQL injection attacks while maintaining backward compatibility
 */

require_once 'connection.php';

// Prevent double inclusion of the class definition
if (class_exists('DbSecure')) {
    return;
}

class DbSecure {
    private $conn;

    public function __construct($username = "root", $password = "", $host = "localhost", $dbname = "flightmatrix") {
        try {
            $this->conn = new Connection($username, $password, $host, $dbname);
        } catch (Exception $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Authenticate user by email and password
     * @param string $email
     * @param string $password
     * @param string $table (passengers, agents, etc)
     * @return array User data or null
     */
    public function authenticateUser($email, $password, $table = 'passengers') {
        if ($table === 'passengers') {
            // Check passengers with hashed password
            $sql = "SELECT * FROM passengers WHERE email = :email LIMIT 1";
            $user = $this->conn->fetchOne($sql, [':email' => $email]);
            if ($user && password_verify($password, $user['password_hash'])) {
                return $user;
            }
        } elseif ($table === 'agents') {
            // Check agents with hashed password (also using password_verify)
            $sql = "SELECT * FROM agents WHERE email = :email LIMIT 1";
            $user = $this->conn->fetchOne($sql, [':email' => $email]);
            if ($user && password_verify($password, $user['password_hash'])) {
                return $user;
            }
        }
        return null;
    }

    /**
     * Get user by ID
     * @param int $uid
     * @return array User data or null
     */
    public function getUserById($uid) {
        $sql = "SELECT * FROM passengers WHERE passenger_id = :uid LIMIT 1";
        return $this->conn->fetchOne($sql, [':uid' => $uid]);
    }

    /**
     * Get passenger by ID
     * @param int $pid
     * @return array Passenger data or null
     */
    public function getPassengerById($pid) {
        $sql = "SELECT * FROM passengers WHERE passenger_id = :pid LIMIT 1";
        return $this->conn->fetchOne($sql, [':pid' => $pid]);
    }

    /**
     * Get passenger bookings (alias for getUserBookings)
     * @param int $uid
     * @param string $status (optional)
     * @return array Array of bookings
     */
    public function getPassengerBookings($uid, $status = null) {
        return $this->getUserBookings($uid, $status);
    }

    /**
     * Register new user
     * @param array $data (uname, uemail, upassword, uphone, ucity, udob, unationality, ugender, pdf_file)
     * @return bool Success
     */
    public function registerUser($data) {
        $hashedPassword = password_hash($data['upassword'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO passengers (full_name, email, phone, password_hash, gender, date_of_birth, nationality, city, pdf_file, status)
                VALUES (:full_name, :email, :phone, :password_hash, :gender, :date_of_birth, :nationality, :city, :pdf_file, 'ACTIVE')";

        $params = [
            ':full_name' => $data['uname'] ?? null,
            ':email' => $data['uemail'] ?? null,
            ':phone' => $data['uphone'] ?? null,
            ':password_hash' => $hashedPassword,
            ':gender' => $data['ugender'] ?? null,
            ':date_of_birth' => $data['udob'] ?? null,
            ':nationality' => $data['unationality'] ?? null,
            ':city' => $data['ucity'] ?? null,
            ':pdf_file' => $data['pdf_file'] ?? null
        ];

        try {
            $stmt = $this->conn->executeQuery($sql, $params);
            return $this->conn->getRowCount($stmt) > 0;
        } catch (Exception $e) {
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }

    /**
     * Check if email exists
     * @param string $email
     * @return bool
     */
    public function emailExists($email) {
        $sql = "SELECT passenger_id FROM passengers WHERE email = :email LIMIT 1";
        $result = $this->conn->fetchOne($sql, [':email' => $email]);
        return $result !== null;
    }

    /**
     * Get passenger details by PNR
     * @param string $pnr
     * @return array Passenger data or null
     */
    public function getPassengerByPNR($pnr) {
        $sql = "SELECT * FROM passenger_details WHERE p_pnr = :pnr LIMIT 1";
        return $this->conn->fetchOne($sql, [':pnr' => $pnr]);
    }

    /**
     * Get bookings for user
     * @param int $uid
     * @param string $status (optional)
     * @return array Array of bookings
     */
    public function getUserBookings($uid, $status = null) {
        if ($status) {
            $sql = "SELECT pd.*, ub.uid FROM passenger_details pd 
                    JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr 
                    WHERE ub.uid = :uid AND pd.p_status = :status";
            return $this->conn->fetchAll($sql, [':uid' => $uid, ':status' => $status]);
        } else {
            $sql = "SELECT pd.*, ub.uid FROM passenger_details pd 
                    JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr 
                    WHERE ub.uid = :uid";
            return $this->conn->fetchAll($sql, [':uid' => $uid]);
        }
    }

    /**
     * Add user booking (link PNR to user)
     * @param int $uid
     * @param string $pnr
     * @return bool Success
     */
    public function addUserBooking($uid, $pnr) {
        $sql = "INSERT INTO user_bookings (uid, p_pnr) VALUES (:uid, :pnr)";
        
        try {
            $stmt = $this->conn->executeQuery($sql, [':uid' => $uid, ':pnr' => $pnr]);
            return $this->conn->getRowCount($stmt) > 0;
        } catch (Exception $e) {
            throw new Exception("Booking addition failed: " . $e->getMessage());
        }
    }

    /**
     * Check if booking already exists
     * @param int $uid
     * @param string $pnr
     * @return bool
     */
    public function bookingExists($uid, $pnr) {
        $sql = "SELECT id FROM user_bookings WHERE uid = :uid AND p_pnr = :pnr LIMIT 1";
        $result = $this->conn->fetchOne($sql, [':uid' => $uid, ':pnr' => $pnr]);
        return $result !== null;
    }

    /**
     * Update passenger booking status
     * @param string $pnr
     * @param string $status
     * @return bool Success
     */
    public function updateBookingStatus($pnr, $status) {
        $sql = "UPDATE passenger_details SET p_status = :status WHERE p_pnr = :pnr";
        
        try {
            $stmt = $this->conn->executeQuery($sql, [':status' => $status, ':pnr' => $pnr]);
            return $this->conn->getRowCount($stmt) > 0;
        } catch (Exception $e) {
            throw new Exception("Status update failed: " . $e->getMessage());
        }
    }

    /**
     * Update seat reservation
     * @param int $flight_id
     * @param string $seats (comma-separated)
     * @return bool Success
     */
    public function updateFlightSeats($flight_id, $seats) {
        $sql = "UPDATE flight_booking SET seats = :seats WHERE flight_id = :flight_id";
        
        try {
            $stmt = $this->conn->executeQuery($sql, [':seats' => $seats, ':flight_id' => $flight_id]);
            return $this->conn->getRowCount($stmt) > 0;
        } catch (Exception $e) {
            throw new Exception("Seat update failed: " . $e->getMessage());
        }
    }

    /**
     * Get flight booking seats
     * @param int $flight_id
     * @return array Flight booking data or null
     */
    public function getFlightSeats($flight_id) {
        $sql = "SELECT * FROM flight_booking WHERE flight_id = :flight_id LIMIT 1";
        return $this->conn->fetchOne($sql, [':flight_id' => $flight_id]);
    }

    /**
     * Get agent by ID
     * @param int $aid
     * @return array Agent data or null
     */
    public function getAgentById($aid) {
        $sql = "SELECT * FROM agents WHERE id = :aid LIMIT 1";
        return $this->conn->fetchOne($sql, [':aid' => $aid]);
    }

    /**
     * Fetch single row from query
     * @param string $sql
     * @param array $params
     * @return array|null
     */
    public function fetchOne($sql, $params = []) {
        return $this->conn->fetchOne($sql, $params);
    }

    /**
     * Fetch all rows from query
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchAll($sql, $params = []) {
        return $this->conn->fetchAll($sql, $params);
    }

    /**
     * Direct query execution with prepared statements
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        return $this->conn->executeQuery($sql, $params);
    }

    /**
     * Get connection object for direct access
     * @return Connection
     */
    public function getConnection() {
        return $this->conn;
    }

    /**
     * Begin a database transaction
     * @return void
     */
    public function beginTransaction() {
        $this->conn->beginTransaction();
    }

    /**
     * Commit the current transaction
     * @return void
     */
    public function commit() {
        $this->conn->commit();
    }

    /**
     * Rollback the current transaction
     * @return void
     */
    public function rollback() {
        $this->conn->rollback();
    }

    /**
     * Get the last inserted ID
     * @return int
     */
    public function getLastInsertId() {
        return $this->conn->getLastInsertId();
    }

    /**
     * Get row count from a statement
     * @param mixed $stmt
     * @return int
     */
    public function getRowCount($stmt) {
        return $this->conn->getRowCount($stmt);
    }

    /**
     * Get unique airports for dropdowns
     * @return array Array of cities
     */
    public function getUniqueAirports() {
        $sql = "SELECT DISTINCT departure_city AS city FROM flights UNION SELECT DISTINCT arrival_city AS city FROM flights ORDER BY city";
        return $this->conn->fetchAll($sql, []);
    }

    /**
     * Get all flights
     * @return array Array of all flights
     */
    public function getFlights() {
        $sql = "SELECT flight_id, flight_number, airline_name, departure_city, arrival_city,
                       DATE_FORMAT(departure_time, '%Y-%m-%d') as departure_date,
                       TIME_FORMAT(departure_time, '%H:%i') as departure_time,
                       TIME_FORMAT(arrival_time, '%H:%i') as arrival_time,
                       price_per_seat, aircraft_type, status
                FROM flights
                ORDER BY departure_time";

        return $this->conn->fetchAll($sql, []);
    }

    /**
     * Search flights based on criteria
     * @param array $criteria (departure_city, arrival_city, departure_date, class)
     * @return array Array of flights
     */
    public function searchFlights($criteria) {
        $sql = "SELECT flight_id, flight_number, airline_name, departure_city, arrival_city,
                       DATE_FORMAT(departure_time, '%Y-%m-%d') as departure_date,
                       TIME_FORMAT(departure_time, '%H:%i') as departure_time,
                       TIME_FORMAT(arrival_time, '%H:%i') as arrival_time,
                       price_per_seat, aircraft_type, status
                FROM flights
                WHERE departure_city = :departure_city
                AND arrival_city = :arrival_city";

        $params = [
            ':departure_city' => $criteria['departure_city'],
            ':arrival_city' => $criteria['arrival_city']
        ];

        if (!empty($criteria['departure_date'])) {
            $sql .= " AND DATE(departure_time) = :departure_date";
            $params[':departure_date'] = $criteria['departure_date'];
        }

        $sql .= " ORDER BY departure_time";

        return $this->conn->fetchAll($sql, $params);
    }

    /**
     * Calculate adjusted price based on flight class
     * Economy: Base price
     * Business: Base price + 10000
     * First Class: Base price + 20000
     * @param float $base_price
     * @param string $class (Economy, Business, First Class)
     * @return float Adjusted price
     */
    public function getAdjustedPrice($base_price, $class = 'Economy') {
        $class = trim(strtolower($class));
        
        switch($class) {
            case 'business':
                return $base_price + 10000;
            case 'first class':
            case 'first':
                return $base_price + 20000;
            case 'economy':
            default:
                return $base_price;
        }
    }

    /**
     * Get price surcharge for a specific class
     * @param string $class
     * @return int Surcharge amount
     */
    public function getPriceSurcharge($class = 'Economy') {
        $class = trim(strtolower($class));
        
        switch($class) {
            case 'business':
                return 10000;
            case 'first class':
            case 'first':
                return 20000;
            case 'economy':
            default:
                return 0;
        }
    }

    /**
     * Log an action to the audit_logs table
     * @param int $user_id
     * @param string $user_type (PASSENGER, AGENT, ADMIN)
     * @param string $action
     * @return bool Success
     */
    public function logAudit($user_id, $user_type, $action) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $sql = "INSERT INTO audit_logs (user_id, user_type, action, ip_address, action_time)
                    VALUES (:user_id, :user_type, :action, :ip_address, NOW())";
            $this->conn->executeQuery($sql, [
                ':user_id' => $user_id,
                ':user_type' => $user_type,
                ':action' => $action,
                ':ip_address' => $ip_address
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Audit log error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a boarding pass for a booking
     * @param int $booking_id
     * @param string $qr_code_data
     * @param string $pnr (optional)
     * @return bool Success
     */
    public function createBoardingPass($booking_id, $qr_code_data, $pnr = null) {
        try {
            $sql = "INSERT INTO boarding_passes (booking_id, p_pnr, qr_code_data, is_verified, issued_at)
                    VALUES (:booking_id, :pnr, :qr_code_data, FALSE, NOW())";
            $this->conn->executeQuery($sql, [
                ':booking_id' => $booking_id,
                ':pnr' => $pnr,
                ':qr_code_data' => $qr_code_data
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Boarding pass creation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify a boarding pass (mark it as scanned)
     * @param int $boarding_pass_id
     * @return bool Success
     */
    public function verifyBoardingPass($boarding_pass_id) {
        try {
            $sql = "UPDATE boarding_passes SET is_verified = TRUE, verified_at = NOW() 
                    WHERE boarding_pass_id = :boarding_pass_id";
            $this->conn->executeQuery($sql, [':boarding_pass_id' => $boarding_pass_id]);
            return true;
        } catch (Exception $e) {
            error_log("Boarding pass verification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Close database connection
     */
    public function disconnect() {
        $this->conn->Disconnect();
    }
}
?>
