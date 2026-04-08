
DROP DATABASE IF EXISTS `flightmatrix`;

-- Create database
CREATE DATABASE IF NOT EXISTS `flightmatrix` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `flightmatrix`;

-- ============================================================================
-- TABLE 1: passengers
-- Description: Passenger user accounts with authentication credentials
-- ============================================================================
CREATE TABLE `passengers` (
  `passenger_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Unique passenger identifier',
  `full_name` VARCHAR(100) NOT NULL COMMENT 'Passenger full name',
  `email` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Email (unique, used for login)',
  `phone` VARCHAR(20) NOT NULL COMMENT 'Phone number',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Hashed password (bcrypt)',
  `gender` ENUM('M', 'F', 'OTHER') COMMENT 'Passenger gender',
  `date_of_birth` DATE COMMENT 'Date of birth',
  `nationality` VARCHAR(50) COMMENT 'Passenger nationality',
  `city` VARCHAR(100) COMMENT 'Passenger city',
  `pdf_file` VARCHAR(255) COMMENT 'KYC PDF file name',
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE' COMMENT 'Account status',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Account creation timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  PRIMARY KEY (`passenger_id`),
  UNIQUE KEY `uk_email` (`email`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 2: agents
-- Description: Airline agent accounts with authentication credentials
-- ============================================================================
CREATE TABLE `agents` (
  `agent_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Unique agent identifier',
  `employee_number` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Employee number (unique)',
  `full_name` VARCHAR(100) NOT NULL COMMENT 'Agent full name',
  `email` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Email (unique, used for login)',
  `phone` VARCHAR(20) NOT NULL COMMENT 'Phone number',
  `city` VARCHAR(100) COMMENT 'Agent city',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Hashed password (bcrypt)',
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE' COMMENT 'Account status',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Account creation timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  PRIMARY KEY (`agent_id`),
  UNIQUE KEY `uk_employee_number` (`employee_number`),
  UNIQUE KEY `uk_email` (`email`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 3: flights
-- Description: Flight information and scheduling
-- ============================================================================
-- Create flights table
CREATE TABLE IF NOT EXISTS `flights` (
  `flight_id` INT PRIMARY KEY AUTO_INCREMENT,
  `flight_number` VARCHAR(10) NOT NULL UNIQUE,
  `airline_name` VARCHAR(100) NOT NULL,
  `departure_city` VARCHAR(100) NOT NULL,
  `arrival_city` VARCHAR(100) NOT NULL,
  `departure_time` DATETIME NOT NULL,
  `arrival_time` DATETIME NOT NULL,
  `price_per_seat` DECIMAL(10, 2) NOT NULL,
  `aircraft_type` VARCHAR(50),
  `status` ENUM('Scheduled', 'Boarding', 'Departed', 'Delayed', 'Cancelled') DEFAULT 'Scheduled',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE 4: passenger_details
-- Create passenger_details table
CREATE TABLE IF NOT EXISTS `passenger_details` (
  `p_id` INT PRIMARY KEY AUTO_INCREMENT,
  `p_pnr` VARCHAR(10) NOT NULL UNIQUE,
  `p_fid` INT,
  `p_full_name` VARCHAR(100) COMMENT 'Passenger full name',
  `p_seats` LONGTEXT,
  `p_status` ENUM('Pending Seat Selection', 'Pending Payment', 'Pending Verification', 'Paid', 'Ticket Issued', 'Completed', 'Cancelled') DEFAULT 'Pending Seat Selection',
  `p_extra` DECIMAL(10, 2) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pnr (p_pnr),
  INDEX idx_status (p_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 5: user_bookings

CREATE TABLE IF NOT EXISTS `user_bookings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `uid` INT NOT NULL,
  `p_pnr` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_user_bookings_passenger` FOREIGN KEY (uid) 
    REFERENCES passengers(passenger_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_bookings_pnr` FOREIGN KEY (p_pnr) 
    REFERENCES passenger_details(p_pnr) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY unique_user_pnr (uid, p_pnr),
  INDEX idx_uid (uid),
  INDEX idx_pnr (p_pnr)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 6: seats
CREATE TABLE seats (
    seat_id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    seat_number VARCHAR(5) NOT NULL,
    seat_class VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE 7: bookings
-- Description: Passenger seat bookings (prevents double-booking via UNIQUE)
-- ============================================================================
CREATE TABLE `bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Booking identifier',
  `passenger_id` INT(11) NOT NULL COMMENT 'Passenger making booking',
  `flight_id` INT(11) NOT NULL COMMENT 'Flight being booked',
  `seat_id` INT(11) NOT NULL COMMENT 'Seat being booked',
  `booking_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Booking creation time',
  `booking_status` ENUM('CONFIRMED', 'CANCELLED') NOT NULL DEFAULT 'CONFIRMED' COMMENT 'Booking status',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  PRIMARY KEY (`booking_id`),
  CONSTRAINT `fk_bookings_passengers` FOREIGN KEY (`passenger_id`) 
    REFERENCES `passengers` (`passenger_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_flights` FOREIGN KEY (`flight_id`) 
    REFERENCES `flights` (`flight_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_seats` FOREIGN KEY (`seat_id`) 
    REFERENCES `seats` (`seat_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY `uk_flight_seat_booking` (`flight_id`, `seat_id`) COMMENT 'Prevent seat double-booking',
  INDEX `idx_passenger_id` (`passenger_id`),
  INDEX `idx_flight_id` (`flight_id`),
  INDEX `idx_booking_status` (`booking_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 7_B: blocked_seats
-- Description: Administrative seat blocking (separate from bookings)
-- ============================================================================
CREATE TABLE `blocked_seats` (
  `blocked_seat_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Block record ID',
  `flight_id` INT(11) NOT NULL COMMENT 'Flight ID',
  `seat_id` INT(11) NOT NULL COMMENT 'Blocked seat ID',
  `blocked_by_admin_id` INT(11) COMMENT 'Admin who blocked the seat',
  `reason` VARCHAR(255) COMMENT 'Reason for blocking',
  `blocked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When seat was blocked',
  `released_at` TIMESTAMP NULL COMMENT 'When seat was released (if applicable)',
  PRIMARY KEY (`blocked_seat_id`),
  CONSTRAINT `fk_blocked_seats_flights` FOREIGN KEY (`flight_id`) 
    REFERENCES `flights` (`flight_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blocked_seats_seats` FOREIGN KEY (`seat_id`) 
    REFERENCES `seats` (`seat_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `uk_flight_seat_block` (`flight_id`, `seat_id`) COMMENT 'One block per seat',
  INDEX `idx_flight_id` (`flight_id`),
  INDEX `idx_blocked_at` (`blocked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 8: payments
-- Description: Payment tracking and transaction records
-- ============================================================================
CREATE TABLE `payments` (
  `payment_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Payment identifier',
  `booking_id` INT(11) NOT NULL COMMENT 'Associated booking',
  `amount` DECIMAL(10, 2) NOT NULL COMMENT 'Payment amount',
  `payment_method` VARCHAR(50) NOT NULL COMMENT 'Payment method',
  `payment_status` ENUM('PENDING', 'VERIFIED', 'PAID', 'FAILED', 'CANCELLED') NOT NULL DEFAULT 'PENDING' COMMENT 'Payment status',
  `transaction_reference` VARCHAR(100) UNIQUE COMMENT 'External transaction reference',
  `payment_time` DATETIME COMMENT 'Payment completion time',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  PRIMARY KEY (`payment_id`),
  CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`booking_id`) 
    REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `uk_transaction_reference` (`transaction_reference`),
  INDEX `idx_booking_id` (`booking_id`),
  INDEX `idx_payment_status` (`payment_status`),
  INDEX `idx_payment_time` (`payment_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- ============================================================================
-- TABLE 9: boarding_passes
-- Description: Digital boarding pass with QR code data
-- ============================================================================
CREATE TABLE `boarding_passes` (
  `boarding_pass_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Boarding pass identifier',
  `booking_id` INT(11) NOT NULL UNIQUE COMMENT 'Associated booking (one-to-one)',
  `p_pnr` VARCHAR(10) COMMENT 'PNR reference for easy lookup',
  `qr_code_data` TEXT NOT NULL COMMENT 'QR code data (encrypted booking info)',
  `is_verified` BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Whether boarding pass has been scanned/verified',
  `issued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Boarding pass issuance time',
  `verified_at` DATETIME COMMENT 'Time of boarding verification',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  PRIMARY KEY (`boarding_pass_id`),
  CONSTRAINT `fk_boarding_passes_bookings` FOREIGN KEY (`booking_id`) 
    REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_booking_id` (`booking_id`),
  INDEX `idx_pnr` (`p_pnr`),
  INDEX `idx_is_verified` (`is_verified`),
  INDEX `idx_verified_at` (`verified_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 10: audit_logs
-- Description: System audit trail for compliance and debugging
-- ============================================================================
CREATE TABLE `audit_logs` (
  `log_id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'Log identifier',
  `user_id` INT(11) COMMENT 'User ID (passenger_id, agent_id, or admin_id)',
  `user_type` ENUM('PASSENGER', 'AGENT', 'ADMIN') COMMENT 'Type of user performing action',
  `action` VARCHAR(255) NOT NULL COMMENT 'Action description',
  `action_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Action timestamp',
  `ip_address` VARCHAR(45) COMMENT 'IP address of user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
  PRIMARY KEY (`log_id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_user_type` (`user_type`),
  INDEX `idx_action_time` (`action_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 11: admins
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `admin_name` VARCHAR(100) DEFAULT NULL,
  `admin_email` VARCHAR(150) NOT NULL UNIQUE,
  `admin_password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO admin (admin_name, admin_email, admin_password)
VALUES ('Jackson Njenga', 'admin@flightmatrix.com', 'admin123');

-- 72 unique flights covering all city-to-city combinations
INSERT INTO `flights`
(`flight_number`, `airline_name`, `departure_city`, `arrival_city`,
 `departure_time`, `arrival_time`, `price_per_seat`, `aircraft_type`, `status`)
VALUES
('FM101','Flight Matrix Aviation','Nairobi','Mombasa','2026-02-15 06:00:00','2026-02-15 07:30:00',20000,'Boeing 737','Scheduled'),
('FM102','Flight Matrix Aviation','Nairobi','Kisumu','2026-02-15 07:00:00','2026-02-15 08:30:00',22000,'Airbus A320','Scheduled'),
('FM103','Flight Matrix Aviation','Nairobi','London','2026-02-15 08:00:00','2026-02-15 18:00:00',150000,'Boeing 787','Scheduled'),
('FM104','Flight Matrix Aviation','Nairobi','Paris','2026-02-15 09:00:00','2026-02-15 19:00:00',145000,'Boeing 787','Scheduled'),
('FM105','Flight Matrix Aviation','Nairobi','New York','2026-02-15 10:00:00','2026-02-15 22:00:00',200000,'Boeing 787','Scheduled'),
('FM106','Flight Matrix Aviation','Nairobi','Tokyo','2026-02-15 11:00:00','2026-02-16 01:00:00',210000,'Boeing 787','Scheduled'),
('FM107','Flight Matrix Aviation','Nairobi','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),
('FM108','Flight Matrix Aviation','Nairobi','Dubai','2026-02-15 13:00:00','2026-02-15 21:00:00',120000,'Airbus A350','Scheduled'),
('FM109','Flight Matrix Aviation','Nairobi','Amsterdam','2026-02-15 14:00:00','2026-02-15 22:00:00',135000,'Boeing 787','Scheduled'),

('FM110','Flight Matrix Aviation','Mombasa','Nairobi','2026-02-15 06:30:00','2026-02-15 08:00:00',20000,'Boeing 737','Scheduled'),
('FM111','Flight Matrix Aviation','Mombasa','Kisumu','2026-02-15 07:30:00','2026-02-15 09:00:00',22000,'Airbus A320','Scheduled'),
('FM112','Flight Matrix Aviation','Mombasa','London','2026-02-15 08:30:00','2026-02-15 18:30:00',150000,'Boeing 787','Scheduled'),
('FM113','Flight Matrix Aviation','Mombasa','Paris','2026-02-15 09:30:00','2026-02-15 19:30:00',145000,'Boeing 787','Scheduled'),
('FM114','Flight Matrix Aviation','Mombasa','New York','2026-02-15 10:30:00','2026-02-15 22:30:00',200000,'Boeing 787','Scheduled'),
('FM115','Flight Matrix Aviation','Mombasa','Tokyo','2026-02-15 11:30:00','2026-02-16 01:30:00',210000,'Boeing 787','Scheduled'),
('FM116','Flight Matrix Aviation','Mombasa','Seoul','2026-02-15 12:30:00','2026-02-16 02:30:00',205000,'Boeing 787','Scheduled'),
('FM117','Flight Matrix Aviation','Mombasa','Dubai','2026-02-15 13:30:00','2026-02-15 21:30:00',120000,'Airbus A350','Scheduled'),
('FM118','Flight Matrix Aviation','Mombasa','Amsterdam','2026-02-15 14:30:00','2026-02-15 22:30:00',135000,'Boeing 787','Scheduled'),

('FM119','Flight Matrix Aviation','Kisumu','Nairobi','2026-02-15 06:00:00','2026-02-15 07:30:00',20000,'Boeing 737','Scheduled'),
('FM120','Flight Matrix Aviation','Kisumu','Mombasa','2026-02-15 07:00:00','2026-02-15 08:30:00',22000,'Airbus A320','Scheduled'),
('FM121','Flight Matrix Aviation','Kisumu','London','2026-02-15 08:00:00','2026-02-15 18:00:00',150000,'Boeing 787','Scheduled'),
('FM122','Flight Matrix Aviation','Kisumu','Paris','2026-02-15 09:00:00','2026-02-15 19:00:00',145000,'Boeing 787','Scheduled'),
('FM123','Flight Matrix Aviation','Kisumu','New York','2026-02-15 10:00:00','2026-02-15 22:00:00',200000,'Boeing 787','Scheduled'),
('FM124','Flight Matrix Aviation','Kisumu','Tokyo','2026-02-15 11:00:00','2026-02-16 01:00:00',210000,'Boeing 787','Scheduled'),
('FM125','Flight Matrix Aviation','Kisumu','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),
('FM126','Flight Matrix Aviation','Kisumu','Dubai','2026-02-15 13:00:00','2026-02-15 21:00:00',120000,'Airbus A350','Scheduled'),
('FM127','Flight Matrix Aviation','Kisumu','Amsterdam','2026-02-15 14:00:00','2026-02-15 22:00:00',135000,'Boeing 787','Scheduled'),

('FM128','Flight Matrix Aviation','London','Nairobi','2026-02-15 06:00:00','2026-02-15 16:00:00',150000,'Boeing 787','Scheduled'),
('FM129','Flight Matrix Aviation','London','Mombasa','2026-02-15 07:00:00','2026-02-15 17:00:00',150000,'Boeing 787','Scheduled'),
('FM130','Flight Matrix Aviation','London','Kisumu','2026-02-15 08:00:00','2026-02-15 18:00:00',150000,'Boeing 787','Scheduled'),
('FM131','Flight Matrix Aviation','London','Paris','2026-02-15 09:00:00','2026-02-15 19:00:00',140000,'Boeing 787','Scheduled'),
('FM132','Flight Matrix Aviation','London','New York','2026-02-15 10:00:00','2026-02-15 22:00:00',200000,'Boeing 787','Scheduled'),
('FM133','Flight Matrix Aviation','London','Tokyo','2026-02-15 11:00:00','2026-02-16 01:00:00',210000,'Boeing 787','Scheduled'),
('FM134','Flight Matrix Aviation','London','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),
('FM135','Flight Matrix Aviation','London','Dubai','2026-02-15 13:00:00','2026-02-15 21:00:00',120000,'Airbus A350','Scheduled'),
('FM136','Flight Matrix Aviation','London','Amsterdam','2026-02-15 14:00:00','2026-02-15 22:00:00',135000,'Boeing 787','Scheduled'),

('FM137','Flight Matrix Aviation','Paris','Nairobi','2026-02-15 06:00:00','2026-02-15 16:00:00',145000,'Boeing 787','Scheduled'),
('FM138','Flight Matrix Aviation','Paris','Mombasa','2026-02-15 07:00:00','2026-02-15 17:00:00',145000,'Boeing 787','Scheduled'),
('FM139','Flight Matrix Aviation','Paris','Kisumu','2026-02-15 08:00:00','2026-02-15 18:00:00',145000,'Boeing 787','Scheduled'),
('FM140','Flight Matrix Aviation','Paris','London','2026-02-15 09:00:00','2026-02-15 19:00:00',140000,'Boeing 787','Scheduled'),
('FM141','Flight Matrix Aviation','Paris','New York','2026-02-15 10:00:00','2026-02-15 22:00:00',200000,'Boeing 787','Scheduled'),
('FM142','Flight Matrix Aviation','Paris','Tokyo','2026-02-15 11:00:00','2026-02-16 01:00:00',210000,'Boeing 787','Scheduled'),
('FM143','Flight Matrix Aviation','Paris','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),
('FM144','Flight Matrix Aviation','Paris','Dubai','2026-02-15 13:00:00','2026-02-15 21:00:00',120000,'Airbus A350','Scheduled'),

('FM145','Flight Matrix Aviation','New York','Nairobi','2026-02-15 06:00:00','2026-02-15 18:00:00',200000,'Boeing 787','Scheduled'),
('FM146','Flight Matrix Aviation','New York','Mombasa','2026-02-15 07:00:00','2026-02-15 19:00:00',200000,'Boeing 787','Scheduled'),
('FM147','Flight Matrix Aviation','New York','Kisumu','2026-02-15 08:00:00','2026-02-15 20:00:00',200000,'Boeing 787','Scheduled'),
('FM148','Flight Matrix Aviation','New York','London','2026-02-15 09:00:00','2026-02-15 19:00:00',200000,'Boeing 787','Scheduled'),
('FM149','Flight Matrix Aviation','New York','Paris','2026-02-15 10:00:00','2026-02-15 20:00:00',200000,'Boeing 787','Scheduled'),
('FM150','Flight Matrix Aviation','New York','Tokyo','2026-02-15 11:00:00','2026-02-16 01:00:00',210000,'Boeing 787','Scheduled'),
('FM151','Flight Matrix Aviation','New York','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),

('FM152','Flight Matrix Aviation','Tokyo','Nairobi','2026-02-15 06:00:00','2026-02-15 18:00:00',210000,'Boeing 787','Scheduled'),
('FM153','Flight Matrix Aviation','Tokyo','Mombasa','2026-02-15 07:00:00','2026-02-15 19:00:00',210000,'Boeing 787','Scheduled'),
('FM154','Flight Matrix Aviation','Tokyo','Kisumu','2026-02-15 08:00:00','2026-02-15 20:00:00',210000,'Boeing 787','Scheduled'),
('FM155','Flight Matrix Aviation','Tokyo','London','2026-02-15 09:00:00','2026-02-15 19:00:00',210000,'Boeing 787','Scheduled'),
('FM156','Flight Matrix Aviation','Tokyo','Paris','2026-02-15 10:00:00','2026-02-15 20:00:00',210000,'Boeing 787','Scheduled'),
('FM157','Flight Matrix Aviation','Tokyo','New York','2026-02-15 11:00:00','2026-02-15 23:00:00',210000,'Boeing 787','Scheduled'),
('FM158','Flight Matrix Aviation','Tokyo','Seoul','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),

('FM159','Flight Matrix Aviation','Seoul','Nairobi','2026-02-15 06:00:00','2026-02-15 18:00:00',205000,'Boeing 787','Scheduled'),
('FM160','Flight Matrix Aviation','Seoul','Mombasa','2026-02-15 07:00:00','2026-02-15 19:00:00',205000,'Boeing 787','Scheduled'),
('FM161','Flight Matrix Aviation','Seoul','Kisumu','2026-02-15 08:00:00','2026-02-15 20:00:00',205000,'Boeing 787','Scheduled'),
('FM162','Flight Matrix Aviation','Seoul','London','2026-02-15 09:00:00','2026-02-15 19:00:00',205000,'Boeing 787','Scheduled'),
('FM163','Flight Matrix Aviation','Seoul','Paris','2026-02-15 10:00:00','2026-02-15 20:00:00',205000,'Boeing 787','Scheduled'),
('FM164','Flight Matrix Aviation','Seoul','New York','2026-02-15 11:00:00','2026-02-15 23:00:00',205000,'Boeing 787','Scheduled'),
('FM165','Flight Matrix Aviation','Seoul','Tokyo','2026-02-15 12:00:00','2026-02-16 02:00:00',205000,'Boeing 787','Scheduled'),
('FM166','Flight Matrix Aviation','Seoul','Amsterdam','2026-02-15 13:00:00','2026-02-15 21:00:00',205000,'Boeing 787','Scheduled'),


('FM167','Flight Matrix Aviation','Dubai','Nairobi','2026-02-15 06:00:00','2026-02-15 14:00:00',120000,'Boeing 737','Scheduled'),
('FM168','Flight Matrix Aviation','Dubai','Mombasa','2026-02-15 07:00:00','2026-02-15 15:00:00',100000,'Boeing 737','Scheduled'),
('FM169','Flight Matrix Aviation','Dubai','Kisumu','2026-02-15 10:00:00','2026-02-15 18:00:00',130000,'Boeing 737','Scheduled'),
('FM170','Flight Matrix Aviation','Dubai','Paris','2026-02-15 10:00:00','2026-02-15 18:00:00',120000,'Boeing 737','Scheduled'),
('FM171','Flight Matrix Aviation','Dubai','New York','2026-02-15 11:00:00','2026-02-15 23:00:00',120000,'Boeing 787','Scheduled'),
('FM172','Flight Matrix Aviation','Dubai','Tokyo','2026-02-15 12:00:00','2026-02-16 00:00:00',135000,'Boeing 787','Scheduled'),
('FM173','Flight Matrix Aviation','Dubai','Seoul','2026-02-15 13:00:00','2026-02-16 01:00:00',135000,'Boeing 787','Scheduled'),
('FM174','Flight Matrix Aviation','Dubai','Amsterdam','2026-02-15 14:00:00','2026-02-15 22:00:00',135000,'Boeing 787','Scheduled'),

('FM175','Flight Matrix Aviation','Amsterdam','Nairobi','2026-02-15 06:00:00','2026-02-15 16:00:00',135000,'Boeing 787','Scheduled'),
('FM176','Flight Matrix Aviation','Amsterdam','Mombasa','2026-02-15 07:00:00','2026-02-15 17:00:00',135000,'Boeing 787','Scheduled'),
('FM177','Flight Matrix Aviation','Amsterdam','Kisumu','2026-02-15 08:00:00','2026-02-15 18:00:00',135000,'Boeing 787','Scheduled'),
('FM178','Flight Matrix Aviation','Amsterdam','London','2026-02-15 09:00:00','2026-02-15 19:00:00',135000,'Boeing 787','Scheduled'),
('FM179','Flight Matrix Aviation','Amsterdam','Paris','2026-02-15 10:00:00','2026-02-15 20:00:00',135000,'Boeing 787','Scheduled'),
('FM180','Flight Matrix Aviation','Amsterdam','Dubai','2026-02-15 10:00:00','2026-02-15 20:00:00',135000,'Boeing 787','Scheduled'),
('FM181','Flight Matrix Aviation','Amsterdam','New York','2026-02-15 11:00:00','2026-02-15 23:00:00',135000,'Boeing 787','Scheduled'),

-- Flights from existing cities to Kampala
('FM182','Flight Matrix Aviation','Nairobi','Kampala','2026-02-15 08:00:00','2026-02-15 09:30:00',35000,'Boeing 737','Scheduled'),
('FM183','Flight Matrix Aviation','Mombasa','Kampala','2026-02-15 09:00:00','2026-02-15 10:30:00',40000,'Boeing 737','Scheduled'),
('FM184','Flight Matrix Aviation','Kisumu','Kampala','2026-02-15 07:00:00','2026-02-15 08:30:00',32000,'Boeing 737','Scheduled'),
('FM185','Flight Matrix Aviation','London','Kampala','2026-02-15 08:00:00','2026-02-15 18:00:00',155000,'Boeing 787','Scheduled'),
('FM186','Flight Matrix Aviation','Paris','Kampala','2026-02-15 09:00:00','2026-02-15 19:00:00',150000,'Boeing 787','Scheduled'),
('FM187','Flight Matrix Aviation','New York','Kampala','2026-02-15 10:00:00','2026-02-15 22:00:00',210000,'Boeing 787','Scheduled'),
('FM188','Flight Matrix Aviation','Tokyo','Kampala','2026-02-15 11:00:00','2026-02-16 01:00:00',215000,'Boeing 787','Scheduled'),
('FM189','Flight Matrix Aviation','Seoul','Kampala','2026-02-15 12:00:00','2026-02-16 02:00:00',210000,'Boeing 787','Scheduled'),
('FM190','Flight Matrix Aviation','Dubai','Kampala','2026-02-15 10:00:00','2026-02-15 18:00:00',125000,'Boeing 737','Scheduled'),
('FM191','Flight Matrix Aviation','Amsterdam','Kampala','2026-02-15 11:00:00','2026-02-15 21:00:00',140000,'Boeing 787','Scheduled'),

-- Flights from existing cities to Nakuru
('FM192','Flight Matrix Aviation','Nairobi','Nakuru','2026-02-15 07:00:00','2026-02-15 08:00:00',18000,'Boeing 737','Scheduled'),
('FM193','Flight Matrix Aviation','Mombasa','Nakuru','2026-02-15 08:00:00','2026-02-15 09:00:00',25000,'Boeing 737','Scheduled'),
('FM194','Flight Matrix Aviation','Kisumu','Nakuru','2026-02-15 06:00:00','2026-02-15 07:00:00',20000,'Boeing 737','Scheduled'),
('FM195','Flight Matrix Aviation','London','Nakuru','2026-02-15 07:00:00','2026-02-15 17:00:00',152000,'Boeing 787','Scheduled'),
('FM196','Flight Matrix Aviation','Paris','Nakuru','2026-02-15 08:00:00','2026-02-15 18:00:00',148000,'Boeing 787','Scheduled'),
('FM197','Flight Matrix Aviation','New York','Nakuru','2026-02-15 09:00:00','2026-02-15 21:00:00',208000,'Boeing 787','Scheduled'),
('FM198','Flight Matrix Aviation','Tokyo','Nakuru','2026-02-15 10:00:00','2026-02-16 00:00:00',213000,'Boeing 787','Scheduled'),
('FM199','Flight Matrix Aviation','Seoul','Nakuru','2026-02-15 11:00:00','2026-02-16 01:00:00',208000,'Boeing 787','Scheduled'),
('FM200','Flight Matrix Aviation','Dubai','Nakuru','2026-02-15 09:00:00','2026-02-15 17:00:00',122000,'Boeing 737','Scheduled'),
('FM201','Flight Matrix Aviation','Amsterdam','Nakuru','2026-02-15 10:00:00','2026-02-15 20:00:00',138000,'Boeing 787','Scheduled'),

-- Flights from existing cities to Kigali
('FM202','Flight Matrix Aviation','Nairobi','Kigali','2026-02-15 08:30:00','2026-02-15 10:00:00',38000,'Boeing 737','Scheduled'),
('FM203','Flight Matrix Aviation','Mombasa','Kigali','2026-02-15 09:30:00','2026-02-15 11:00:00',42000,'Boeing 737','Scheduled'),
('FM204','Flight Matrix Aviation','Kisumu','Kigali','2026-02-15 07:30:00','2026-02-15 09:00:00',35000,'Boeing 737','Scheduled'),
('FM205','Flight Matrix Aviation','London','Kigali','2026-02-15 08:30:00','2026-02-15 18:30:00',158000,'Boeing 787','Scheduled'),
('FM206','Flight Matrix Aviation','Paris','Kigali','2026-02-15 09:30:00','2026-02-15 19:30:00',153000,'Boeing 787','Scheduled'),
('FM207','Flight Matrix Aviation','New York','Kigali','2026-02-15 10:30:00','2026-02-15 22:30:00',212000,'Boeing 787','Scheduled'),
('FM208','Flight Matrix Aviation','Tokyo','Kigali','2026-02-15 11:30:00','2026-02-16 01:30:00',217000,'Boeing 787','Scheduled'),
('FM209','Flight Matrix Aviation','Seoul','Kigali','2026-02-15 12:30:00','2026-02-16 02:30:00',212000,'Boeing 787','Scheduled'),
('FM210','Flight Matrix Aviation','Dubai','Kigali','2026-02-15 10:30:00','2026-02-15 18:30:00',128000,'Boeing 737','Scheduled'),
('FM211','Flight Matrix Aviation','Amsterdam','Kigali','2026-02-15 11:30:00','2026-02-15 21:30:00',143000,'Boeing 787','Scheduled'),

-- Flights from Kampala to existing cities
('FM212','Flight Matrix Aviation','Kampala','Nairobi','2026-02-15 10:00:00','2026-02-15 11:30:00',35000,'Boeing 737','Scheduled'),
('FM213','Flight Matrix Aviation','Kampala','Mombasa','2026-02-15 11:00:00','2026-02-15 12:30:00',40000,'Boeing 737','Scheduled'),
('FM214','Flight Matrix Aviation','Kampala','Kisumu','2026-02-15 09:00:00','2026-02-15 10:30:00',32000,'Boeing 737','Scheduled'),
('FM215','Flight Matrix Aviation','Kampala','London','2026-02-15 10:00:00','2026-02-15 20:00:00',155000,'Boeing 787','Scheduled'),
('FM216','Flight Matrix Aviation','Kampala','Paris','2026-02-15 11:00:00','2026-02-15 21:00:00',150000,'Boeing 787','Scheduled'),
('FM217','Flight Matrix Aviation','Kampala','New York','2026-02-15 12:00:00','2026-02-16 00:00:00',210000,'Boeing 787','Scheduled'),
('FM218','Flight Matrix Aviation','Kampala','Tokyo','2026-02-15 13:00:00','2026-02-16 03:00:00',215000,'Boeing 787','Scheduled'),
('FM219','Flight Matrix Aviation','Kampala','Seoul','2026-02-15 14:00:00','2026-02-16 04:00:00',210000,'Boeing 787','Scheduled'),
('FM220','Flight Matrix Aviation','Kampala','Dubai','2026-02-15 12:00:00','2026-02-15 20:00:00',125000,'Boeing 737','Scheduled'),
('FM221','Flight Matrix Aviation','Kampala','Amsterdam','2026-02-15 13:00:00','2026-02-15 23:00:00',140000,'Boeing 787','Scheduled'),

-- Flights from Nakuru to existing cities
('FM222','Flight Matrix Aviation','Nakuru','Nairobi','2026-02-15 09:00:00','2026-02-15 10:00:00',18000,'Boeing 737','Scheduled'),
('FM223','Flight Matrix Aviation','Nakuru','Mombasa','2026-02-15 10:00:00','2026-02-15 11:00:00',25000,'Boeing 737','Scheduled'),
('FM224','Flight Matrix Aviation','Nakuru','Kisumu','2026-02-15 08:00:00','2026-02-15 09:00:00',20000,'Boeing 737','Scheduled'),
('FM225','Flight Matrix Aviation','Nakuru','London','2026-02-15 09:00:00','2026-02-15 19:00:00',152000,'Boeing 787','Scheduled'),
('FM226','Flight Matrix Aviation','Nakuru','Paris','2026-02-15 10:00:00','2026-02-15 20:00:00',148000,'Boeing 787','Scheduled'),
('FM227','Flight Matrix Aviation','Nakuru','New York','2026-02-15 11:00:00','2026-02-15 23:00:00',208000,'Boeing 787','Scheduled'),
('FM228','Flight Matrix Aviation','Nakuru','Tokyo','2026-02-15 12:00:00','2026-02-16 02:00:00',213000,'Boeing 787','Scheduled'),
('FM229','Flight Matrix Aviation','Nakuru','Seoul','2026-02-15 13:00:00','2026-02-16 03:00:00',208000,'Boeing 787','Scheduled'),
('FM230','Flight Matrix Aviation','Nakuru','Dubai','2026-02-15 11:00:00','2026-02-15 19:00:00',122000,'Boeing 737','Scheduled'),
('FM231','Flight Matrix Aviation','Nakuru','Amsterdam','2026-02-15 12:00:00','2026-02-15 22:00:00',138000,'Boeing 787','Scheduled'),

-- Flights from Kigali to existing cities
('FM232','Flight Matrix Aviation','Kigali','Nairobi','2026-02-15 10:30:00','2026-02-15 12:00:00',38000,'Boeing 737','Scheduled'),
('FM233','Flight Matrix Aviation','Kigali','Mombasa','2026-02-15 11:30:00','2026-02-15 13:00:00',42000,'Boeing 737','Scheduled'),
('FM234','Flight Matrix Aviation','Kigali','Kisumu','2026-02-15 09:30:00','2026-02-15 11:00:00',35000,'Boeing 737','Scheduled'),
('FM235','Flight Matrix Aviation','Kigali','London','2026-02-15 10:30:00','2026-02-15 20:30:00',158000,'Boeing 787','Scheduled'),
('FM236','Flight Matrix Aviation','Kigali','Paris','2026-02-15 11:30:00','2026-02-15 21:30:00',153000,'Boeing 787','Scheduled'),
('FM237','Flight Matrix Aviation','Kigali','New York','2026-02-15 12:30:00','2026-02-16 00:30:00',212000,'Boeing 787','Scheduled'),
('FM238','Flight Matrix Aviation','Kigali','Tokyo','2026-02-15 13:30:00','2026-02-16 03:30:00',217000,'Boeing 787','Scheduled'),
('FM239','Flight Matrix Aviation','Kigali','Seoul','2026-02-15 14:30:00','2026-02-16 04:30:00',212000,'Boeing 787','Scheduled'),
('FM240','Flight Matrix Aviation','Kigali','Dubai','2026-02-15 12:30:00','2026-02-15 20:30:00',128000,'Boeing 737','Scheduled'),
('FM241','Flight Matrix Aviation','Kigali','Amsterdam','2026-02-15 13:30:00','2026-02-15 23:30:00',143000,'Boeing 787','Scheduled'),

-- Flights between new cities (Kampala, Nakuru, Kigali)
('FM242','Flight Matrix Aviation','Kampala','Nakuru','2026-02-15 09:00:00','2026-02-15 10:30:00',22000,'Boeing 737','Scheduled'),
('FM243','Flight Matrix Aviation','Nakuru','Kampala','2026-02-15 11:00:00','2026-02-15 12:30:00',22000,'Boeing 737','Scheduled'),
('FM244','Flight Matrix Aviation','Kampala','Kigali','2026-02-15 10:00:00','2026-02-15 11:00:00',25000,'Boeing 737','Scheduled'),
('FM245','Flight Matrix Aviation','Kigali','Kampala','2026-02-15 12:00:00','2026-02-15 13:00:00',25000,'Boeing 737','Scheduled'),
('FM246','Flight Matrix Aviation','Nakuru','Kigali','2026-02-15 08:30:00','2026-02-15 09:30:00',28000,'Boeing 737','Scheduled'),
('FM247','Flight Matrix Aviation','Kigali','Nakuru','2026-02-15 10:30:00','2026-02-15 11:30:00',28000,'Boeing 737','Scheduled'),

-- Additional return routes from original cities to new cities (completing bidirectional connectivity)
('FM248','Flight Matrix Aviation','Paris','Amsterdam','2026-02-15 10:00:00','2026-02-15 20:00:00',135000,'Boeing 787','Scheduled'),
('FM249','Flight Matrix Aviation','Amsterdam','Paris','2026-02-15 11:00:00','2026-02-15 21:00:00',135000,'Boeing 787','Scheduled'),
('FM250','Flight Matrix Aviation','New York','Dubai','2026-02-15 12:00:00','2026-02-16 00:00:00',145000,'Boeing 787','Scheduled'),
('FM251','Flight Matrix Aviation','Dubai','New York','2026-02-15 13:00:00','2026-02-16 01:00:00',145000,'Boeing 787','Scheduled'),
('FM252','Flight Matrix Aviation','New York','Amsterdam','2026-02-15 13:00:00','2026-02-16 01:00:00',135000,'Boeing 787','Scheduled'),
('FM253','Flight Matrix Aviation','Amsterdam','New York','2026-02-15 14:00:00','2026-02-16 02:00:00',135000,'Boeing 787','Scheduled'),
('FM254','Flight Matrix Aviation','Tokyo','Dubai','2026-02-15 14:00:00','2026-02-16 02:00:00',135000,'Boeing 787','Scheduled'),
('FM255','Flight Matrix Aviation','Dubai','Tokyo','2026-02-15 15:00:00','2026-02-16 03:00:00',135000,'Boeing 787','Scheduled'),
('FM256','Flight Matrix Aviation','Tokyo','Amsterdam','2026-02-15 15:00:00','2026-02-16 03:00:00',145000,'Boeing 787','Scheduled'),
('FM257','Flight Matrix Aviation','Amsterdam','Tokyo','2026-02-15 16:00:00','2026-02-16 04:00:00',145000,'Boeing 787','Scheduled'),
('FM258','Flight Matrix Aviation','Seoul','Dubai','2026-02-15 16:00:00','2026-02-16 04:00:00',135000,'Boeing 787','Scheduled'),
('FM259','Flight Matrix Aviation','Dubai','Seoul','2026-02-15 17:00:00','2026-02-16 05:00:00',135000,'Boeing 787','Scheduled'),
('FM260','Flight Matrix Aviation','Seoul','Amsterdam','2026-02-15 17:00:00','2026-02-16 05:00:00',145000,'Boeing 787','Scheduled'),
('FM261','Flight Matrix Aviation','Amsterdam','Seoul','2026-02-15 18:00:00','2026-02-16 06:00:00',145000,'Boeing 787','Scheduled'),
('FM262','Flight Matrix Aviation','Dubai','London','2026-02-15 18:00:00','2026-02-16 02:00:00',120000,'Boeing 787','Scheduled'),
('FM263','Flight Matrix Aviation','London','Dubai','2026-02-15 19:00:00','2026-02-16 03:00:00',120000,'Airbus A350','Scheduled'),

-- Return routes from new cities to original cities (completing city pairs)
('FM264','Flight Matrix Aviation','London','Kampala','2026-02-15 11:00:00','2026-02-15 21:00:00',160000,'Boeing 787','Scheduled'),
('FM265','Flight Matrix Aviation','Paris','Kampala','2026-02-15 12:00:00','2026-02-15 22:00:00',155000,'Boeing 787','Scheduled'),
('FM266','Flight Matrix Aviation','Amsterdam','Kampala','2026-02-15 14:30:00','2026-02-16 00:30:00',145000,'Boeing 787','Scheduled'),
('FM267','Flight Matrix Aviation','New York','Kampala','2026-02-15 13:30:00','2026-02-16 01:30:00',215000,'Boeing 787','Scheduled'),
('FM268','Flight Matrix Aviation','Tokyo','Kampala','2026-02-15 14:30:00','2026-02-16 04:30:00',220000,'Boeing 787','Scheduled'),
('FM269','Flight Matrix Aviation','Seoul','Kampala','2026-02-15 15:30:00','2026-02-16 05:30:00',215000,'Boeing 787','Scheduled'),
('FM270','Flight Matrix Aviation','Dubai','Kampala','2026-02-15 13:30:00','2026-02-15 21:30:00',130000,'Boeing 737','Scheduled'),
('FM271','Flight Matrix Aviation','London','Nakuru','2026-02-15 10:30:00','2026-02-15 20:30:00',157000,'Boeing 787','Scheduled'),
('FM272','Flight Matrix Aviation','Paris','Nakuru','2026-02-15 11:30:00','2026-02-15 21:30:00',152000,'Boeing 787','Scheduled'),
('FM273','Flight Matrix Aviation','Amsterdam','Nakuru','2026-02-15 13:30:00','2026-02-15 23:30:00',142000,'Boeing 787','Scheduled'),
('FM274','Flight Matrix Aviation','New York','Nakuru','2026-02-15 12:30:00','2026-02-16 00:30:00',213000,'Boeing 787','Scheduled'),
('FM275','Flight Matrix Aviation','Tokyo','Nakuru','2026-02-15 13:30:00','2026-02-16 03:30:00',218000,'Boeing 787','Scheduled'),
('FM276','Flight Matrix Aviation','Seoul','Nakuru','2026-02-15 14:30:00','2026-02-16 04:30:00',213000,'Boeing 787','Scheduled'),
('FM277','Flight Matrix Aviation','Dubai','Nakuru','2026-02-15 12:30:00','2026-02-15 20:30:00',127000,'Boeing 737','Scheduled'),
('FM278','Flight Matrix Aviation','London','Kigali','2026-02-15 11:30:00','2026-02-15 21:30:00',163000,'Boeing 787','Scheduled'),
('FM279','Flight Matrix Aviation','Paris','Kigali','2026-02-15 12:30:00','2026-02-15 22:30:00',158000,'Boeing 787','Scheduled'),
('FM280','Flight Matrix Aviation','Amsterdam','Kigali','2026-02-15 14:30:00','2026-02-16 00:30:00',148000,'Boeing 787','Scheduled'),
('FM281','Flight Matrix Aviation','New York','Kigali','2026-02-15 14:00:00','2026-02-16 02:00:00',217000,'Boeing 787','Scheduled'),
('FM282','Flight Matrix Aviation','Tokyo','Kigali','2026-02-15 15:00:00','2026-02-16 05:00:00',222000,'Boeing 787','Scheduled'),
('FM283','Flight Matrix Aviation','Seoul','Kigali','2026-02-15 16:00:00','2026-02-16 06:00:00',217000,'Boeing 787','Scheduled'),
('FM284','Flight Matrix Aviation','Dubai','Kigali','2026-02-15 14:00:00','2026-02-15 22:00:00',133000,'Boeing 737','Scheduled');

-- Make sure seat_id is AUTO_INCREMENT
-- ALTER TABLE seats MODIFY seat_id INT AUTO_INCREMENT PRIMARY KEY;

DELIMITER $$

CREATE PROCEDURE generate_seats(IN flightId INT)
BEGIN
    DECLARE row_num INT DEFAULT 1;
    DECLARE seat_letter CHAR(1);
    DECLARE seat_counter INT DEFAULT 0;
    DECLARE class_type VARCHAR(20);

    -- Clear any existing seats for this flight (idempotent)
    DELETE FROM seats WHERE flight_id = flightId;

    WHILE seat_counter < 300 DO
        
        -- Loop through seat letters A-F
        SET seat_letter = 'A';
        WHILE seat_letter <= 'F' AND seat_counter < 300 DO
            
            SET seat_counter = seat_counter + 1;
            
            -- Assign class based on seat count
            -- FIRST: rows 1-5 (30 seats)
            -- BUSINESS: rows 6-15 (60 seats)
            -- ECONOMY: rows 16-50 (210 seats)
            IF seat_counter <= 30 THEN
                SET class_type = 'FIRST';
            ELSEIF seat_counter <= 90 THEN
                SET class_type = 'BUSINESS';
            ELSE
                SET class_type = 'ECONOMY';
            END IF;

            INSERT INTO seats (flight_id, seat_number, seat_class, created_at)
            VALUES (
                flightId,
                CONCAT(row_num, seat_letter),
                class_type,
                NOW()
            );

            -- Move to next letter
            SET seat_letter = CHAR(ASCII(seat_letter) + 1);
        END WHILE;

        SET row_num = row_num + 1;

    END WHILE;

END$$

DELIMITER ;

-- Run procedure for existing flight
CALL generate_seats(1);




COMMIT;
