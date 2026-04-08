<?php
/**
 * Agent Module Handlers
 * Secure database operations for agent queries and updates
 */

require 'DbSecure.php';

class AgentHandler {
    private $db;
    
    public function __construct() {
        $this->db = new DbSecure();
    }
    
    /**
     * Get all flights with available seats
     * @return array Flight data
     */
    public function getAllFlights($limit = 100) {
        $sql = "SELECT f.flight_id, f.flight_number, f.airline_name, 
                       f.departure_city, f.arrival_city, 
                       f.departure_time, f.arrival_time, 
                       f.aircraft_type,
                       COUNT(s.seat_id) as total_seats,
                       SUM(CASE WHEN b.booking_id IS NULL THEN 1 ELSE 0 END) as available_seats
                FROM flights f
                LEFT JOIN seats s ON f.flight_id = s.flight_id
                LEFT JOIN bookings b ON s.seat_id = b.seat_id AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                GROUP BY f.flight_id
                ORDER BY f.departure_time DESC
                LIMIT :limit";
        
        return $this->db->fetchAll($sql, [':limit' => $limit]);
    }
    
    /**
     * Search flights by criteria
     * @param string $flightNumber Flight number
     * @param string $departure Departure city
     * @param string $arrival Arrival city
     * @return array Search results
     */
    public function searchFlights($flightNumber = '', $departure = '', $arrival = '') {
        $sql = "SELECT f.flight_id, f.flight_number, f.airline_name, 
                       f.departure_city, f.arrival_city, 
                       f.departure_time, f.arrival_time, 
                       f.aircraft_type,
                       COUNT(s.seat_id) as total_seats,
                       SUM(CASE WHEN b.booking_id IS NULL THEN 1 ELSE 0 END) as available_seats
                FROM flights f
                LEFT JOIN seats s ON f.flight_id = s.flight_id
                LEFT JOIN bookings b ON s.seat_id = b.seat_id AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                WHERE 1=1";
        
        $params = [];
        if (!empty($flightNumber)) {
            $sql .= " AND f.flight_number LIKE :flightNumber";
            $params[':flightNumber'] = '%' . $flightNumber . '%';
        }
        if (!empty($departure)) {
            $sql .= " AND f.departure_city LIKE :departure";
            $params[':departure'] = '%' . $departure . '%';
        }
        if (!empty($arrival)) {
            $sql .= " AND f.arrival_city LIKE :arrival";
            $params[':arrival'] = '%' . $arrival . '%';
        }
        
        $sql .= " GROUP BY f.flight_id ORDER BY f.departure_time DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get all passengers (users)
     * @param int $limit Limit results
     * @return array Passenger data
     */
    public function getAllPassengers($limit = 100) {
        $sql = "SELECT u.passenger_id, u.full_name, u.email, u.phone, u.city,
                       COUNT(ub.id) as total_bookings
                FROM passengers u
                LEFT JOIN user_bookings ub ON u.passenger_id = ub.uid
                GROUP BY u.passenger_id
                ORDER BY u.full_name ASC
                LIMIT :limit";

        return $this->db->fetchAll($sql, [':limit' => $limit]);
    }
    
    /**
     * Get passenger by ID with all bookings
     * @param int $uid User ID
     * @return array Passenger with bookings
     */
    public function getPassengerDetails($uid) {
        $sql = "SELECT u.passenger_id, u.full_name, u.email, u.phone, u.city, u.pdf_file
                FROM passengers u
                WHERE u.passenger_id = :uid";

        $passenger = $this->db->fetchOne($sql, [':uid' => $uid]);

        if ($passenger) {
            // Get all bookings for this passenger using the correct schema
            // Join passenger_details with user_bookings and flights tables
            $bookingSql = "SELECT pd.p_id, pd.p_pnr, pd.p_fid, pd.p_seats,
                                  pd.p_status, pd.p_extra, pd.created_at,
                                  f.flight_number, f.airline_name,
                                  f.departure_city, f.arrival_city,
                                  f.departure_time, f.arrival_time
                           FROM passenger_details pd
                           JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                           LEFT JOIN flights f ON pd.p_fid = f.flight_id
                           WHERE ub.uid = :uid
                           ORDER BY pd.created_at DESC";

            $passenger['bookings'] = $this->db->fetchAll($bookingSql, [':uid' => $uid]);
        }

        return $passenger;
    }
    
    /**
     * Search passengers
     * @param string $searchTerm Name, email, or phone
     * @return array Search results
     */
    public function searchPassengers($searchTerm) {
        $sql = "SELECT u.passenger_id, u.full_name, u.email, u.phone, u.city,
                       COUNT(ub.id) as total_bookings
                FROM passengers u
                LEFT JOIN user_bookings ub ON u.passenger_id = ub.uid
                WHERE u.full_name LIKE :search
                   OR u.email LIKE :search
                   OR u.phone LIKE :search
                GROUP BY u.passenger_id
                ORDER BY u.full_name ASC";

        $searchParam = '%' . $searchTerm . '%';
        return $this->db->fetchAll($sql, [':search' => $searchParam]);
    }
    
    /**
     * Get all reservations (bookings)
     * @param int $limit Limit results
     * @return array Reservation data
     */
    public function getAllReservations($limit = 100) {
        $sql = "SELECT pd.p_id, pd.p_pnr, 
                       u.full_name, u.email, u.phone, u.gender,
                       pd.p_fid, pd.p_seats, pd.p_status, pd.p_extra,
                       f.flight_number, f.airline_name, 
                       f.departure_city, f.arrival_city,
                       f.departure_time, f.arrival_time,
                       pd.created_at
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                ORDER BY pd.created_at DESC, pd.p_id DESC
                LIMIT :limit";

        return $this->db->fetchAll($sql, [':limit' => $limit]);
    }
    
    /**
     * Get reservation by PNR
     * @param string $pnr PNR number
     * @return array Reservation details
     */
    public function getReservationByPNR($pnr) {
        $sql = "SELECT pd.p_id, pd.p_pnr, 
                       u.full_name, u.email, u.phone, u.city, u.gender,
                       pd.p_fid, pd.p_seats, pd.p_status, pd.p_extra,
                       f.flight_number, f.airline_name,
                       f.departure_city, f.arrival_city,
                       f.departure_time, f.arrival_time,
                       pd.created_at
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                WHERE pd.p_pnr = :pnr";

        return $this->db->fetchOne($sql, [':pnr' => $pnr]);
    }
    
    /**
     * Search reservations
     * @param string $searchType Type: pnr, name, email
     * @param string $searchValue Value to search
     * @return array Search results
     */
    public function searchReservations($searchType, $searchValue) {
        $sql = "SELECT pd.p_id, pd.p_pnr, 
                       u.full_name, u.email, u.phone, u.gender,
                       pd.p_fid, pd.p_seats, pd.p_status, pd.p_extra,
                       f.flight_number, f.airline_name,
                       f.departure_city, f.arrival_city,
                       f.departure_time, f.arrival_time,
                       pd.created_at
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                LEFT JOIN flights f ON pd.p_fid = f.flight_id
                WHERE 1=1";

        $params = [];

        switch($searchType) {
            case 'pnr':
                $sql .= " AND pd.p_pnr = :search";
                $params[':search'] = $searchValue;
                break;
            case 'name':
                $sql .= " AND u.full_name LIKE :search";
                $params[':search'] = '%' . $searchValue . '%';
                break;
            case 'email':
                $sql .= " AND u.email LIKE :search";
                $params[':search'] = '%' . $searchValue . '%';
                break;
            case 'status':
                $sql .= " AND pd.p_status = :search";
                $params[':search'] = $searchValue;
                break;
        }

        $sql .= " ORDER BY pd.created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get reservation statistics
     * @return array Statistics
     */
    public function getReservationStats() {
        $stats = [];
        
        // Total reservations (with valid user_bookings and passengers relationships)
        $sql = "SELECT COUNT(DISTINCT pd.p_id) as total 
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id";
        $result = $this->db->fetchOne($sql, []);
        $stats['total_reservations'] = $result['total'] ?? 0;
        
        // Booked reservations
        $sql = "SELECT COUNT(DISTINCT pd.p_id) as total 
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                WHERE pd.p_status = 'Booked'";
        $result = $this->db->fetchOne($sql, []);
        $stats['booked'] = $result['total'] ?? 0;
        
        // Pending reservations
        $sql = "SELECT COUNT(DISTINCT pd.p_id) as total 
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                WHERE pd.p_status = 'Pending'";
        $result = $this->db->fetchOne($sql, []);
        $stats['pending'] = $result['total'] ?? 0;
        
        // Cancelled reservations
        $sql = "SELECT COUNT(DISTINCT pd.p_id) as total 
                FROM passenger_details pd
                JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                JOIN passengers u ON ub.uid = u.passenger_id
                WHERE pd.p_status = 'Cancelled'";
        $result = $this->db->fetchOne($sql, []);
        $stats['cancelled'] = $result['total'] ?? 0;
        
        // Total passengers
        $sql = "SELECT COUNT(*) as total FROM passengers";
        $result = $this->db->fetchOne($sql, []);
        $stats['total_passengers'] = $result['total'] ?? 0;
        
        // Total flights
        $sql = "SELECT COUNT(*) as total FROM flights";
        $result = $this->db->fetchOne($sql, []);
        $stats['total_flights'] = $result['total'] ?? 0;
        
        return $stats;
    }
    
    /**
     * Update reservation status
     * @param string $pnr PNR number
     * @param string $newStatus New status
     * @return bool Success status
     */
    public function updateReservationStatus($pnr, $newStatus) {
        $validStatuses = ['Pending', 'Booked', 'Cancelled', 'Confirmed'];
        
        if (!in_array($newStatus, $validStatuses)) {
            return false;
        }
        
        $sql = "UPDATE passenger_details 
                SET p_status = :status
                WHERE p_pnr = :pnr";
        
        try {
            $conn = $this->db->getConnection();
            $stmt = $conn->executeQuery($sql, [':status' => $newStatus, ':pnr' => $pnr]);
            $rowCount = $conn->getRowCount($stmt);
            return $rowCount > 0;
        } catch (Exception $e) {
            error_log("Error updating reservation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get flight occupancy
     * @param int $flightId Flight ID
     * @return array Occupancy details
     */
    public function getFlightOccupancy($flightId) {
        $sql = "SELECT f.flight_id, f.flight_number,
                       COUNT(s.seat_id) as total_seats,
                       SUM(CASE WHEN b.booking_id IS NULL THEN 1 ELSE 0 END) as available_seats,
                       COUNT(b.booking_id) as bookings,
                       SUM(CASE WHEN b.booking_id IS NOT NULL AND b.booking_status IN ('CONFIRMED', 'RESERVED') THEN 1 ELSE 0 END) as occupied
                FROM flights f
                LEFT JOIN seats s ON f.flight_id = s.flight_id
                LEFT JOIN bookings b ON s.seat_id = b.seat_id AND b.booking_status IN ('CONFIRMED', 'RESERVED')
                WHERE f.flight_id = :flightId
                GROUP BY f.flight_id";
        
        return $this->db->fetchOne($sql, [':flightId' => $flightId]);
    }
    
    /**
     * Disconnect database
     */
    public function disconnect() {
        $this->db->disconnect();
    }
}
?>
