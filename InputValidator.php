<?php
/**
 * InputValidator - Comprehensive Input Validation Framework
 * Purpose: Validate and sanitize all user inputs to prevent security vulnerabilities
 * Supports: Email, Phone, Names, Dates, Passwords, Flight Data, PNR Codes, etc.
 */

class InputValidator {
    
    /**
     * Validate email address
     * @param string $email
     * @return bool
     */
    public static function validateEmail($email) {
        if (empty($email)) {
            return false;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate phone number (basic format)
     * @param string $phone
     * @return bool
     */
    public static function validatePhone($phone) {
        if (empty($phone)) {
            return false;
        }
        // Allow digits, spaces, dashes, parentheses, and plus sign
        return preg_match('/^[\d\s\-\(\)\+]{7,20}$/', $phone) === 1;
    }

    /**
     * Validate full name (letters, spaces, hyphens)
     * @param string $name
     * @return bool
     */
    public static function validateName($name) {
        if (empty($name) || strlen($name) > 100) {
            return false;
        }
        return preg_match('/^[a-zA-Z\s\-\']{2,100}$/', $name) === 1;
    }

    /**
     * Validate date of birth (YYYY-MM-DD format)
     * @param string $dob
     * @return bool
     */
    public static function validateDateOfBirth($dob) {
        if (empty($dob)) {
            return false;
        }
        
        // Check format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            return false;
        }
        
        // Validate date
        $date = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$date || $date->format('Y-m-d') !== $dob) {
            return false;
        }
        
        // Check age (must be at least 1 year old)
        $now = new DateTime();
        $minAge = new DateTime('-1 year');
        
        return $date <= $minAge;
    }

    /**
     * Validate password strength
     * @param string $password
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validatePassword($password) {
        $errors = [];
        
        if (empty($password)) {
            $errors[] = "Password is required";
            return ['valid' => false, 'errors' => $errors];
        }
        
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain uppercase letters";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain lowercase letters";
        }
        
        if (!preg_match('/[\d]/', $password)) {
            $errors[] = "Password must contain numbers";
        }
        
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "Password must contain special characters";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Validate flight number
     * @param string $flightNumber
     * @return bool
     */
    public static function validateFlightNumber($flightNumber) {
        if (empty($flightNumber)) {
            return false;
        }
        // Typical format: 2-3 letters followed by 1-4 digits
        return preg_match('/^[A-Z]{2,3}\d{1,4}$/', $flightNumber) === 1;
    }

    /**
     * Validate seat number (e.g., 12A, 5K)
     * @param string $seat
     * @return bool
     */
    public static function validateSeatNumber($seat) {
        if (empty($seat)) {
            return false;
        }
        // Seat format: 1-3 digits followed by 1-2 letters
        return preg_match('/^\d{1,3}[A-Z]{1,2}$/', $seat) === 1;
    }

    /**
     * Validate PNR code (e.g., ABC123)
     * @param string $pnr
     * @return bool
     */
    public static function validatePNR($pnr) {
        if (empty($pnr)) {
            return false;
        }
        // PNR: 6 alphanumeric characters
        return preg_match('/^[A-Z0-9]{6}$/', $pnr) === 1;
    }

    /**
     * Validate integer within range
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return bool
     */
    public static function validateInteger($value, $min = null, $max = null) {
        if (!is_numeric($value) || (int)$value !== (float)$value) {
            return false;
        }
        
        $int = (int)$value;
        
        if ($min !== null && $int < $min) {
            return false;
        }
        
        if ($max !== null && $int > $max) {
            return false;
        }
        
        return true;
    }

    /**
     * Validate gender
     * @param string $gender
     * @return bool
     */
    public static function validateGender($gender) {
        if (empty($gender)) {
            return false;
        }
        return in_array($gender, ['M', 'F', 'OTHER'], true);
    }

    /**
     * Validate nationality
     * @param string $nationality
     * @return bool
     */
    public static function validateNationality($nationality) {
        if (empty($nationality) || strlen($nationality) > 50) {
            return false;
        }
        // Allow letters, spaces, hyphens
        return preg_match('/^[a-zA-Z\s\-]{2,50}$/', $nationality) === 1;
    }

    /**
     * Validate city name
     * @param string $city
     * @return bool
     */
    public static function validateCity($city) {
        if (empty($city) || strlen($city) > 100) {
            return false;
        }
        return preg_match('/^[a-zA-Z\s\-]{2,100}$/', $city) === 1;
    }

    /**
     * Validate booking status
     * @param string $status
     * @return bool
     */
    public static function validateBookingStatus($status) {
        if (empty($status)) {
            return false;
        }
        $validStatuses = ['CONFIRMED', 'PENDING', 'CANCELLED', 'NO_SHOW'];
        return in_array(strtoupper($status), $validStatuses, true);
    }

    /**
     * Validate payment status
     * @param string $status
     * @return bool
     */
    public static function validatePaymentStatus($status) {
        if (empty($status)) {
            return false;
        }
        $validStatuses = ['PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'];
        return in_array(strtoupper($status), $validStatuses, true);
    }

    /**
     * Validate payment method
     * @param string $method
     * @return bool
     */
    public static function validatePaymentMethod($method) {
        if (empty($method)) {
            return false;
        }
        $validMethods = ['CREDIT_CARD', 'DEBIT_CARD', 'BANK_TRANSFER', 'WALLET'];
        return in_array(strtoupper($method), $validMethods, true);
    }

    /**
     * Validate currency code (ISO 4217)
     * @param string $currency
     * @return bool
     */
    public static function validateCurrency($currency) {
        if (empty($currency) || strlen($currency) !== 3) {
            return false;
        }
        return preg_match('/^[A-Z]{3}$/', $currency) === 1;
    }

    /**
     * Validate price (decimal number)
     * @param mixed $price
     * @return bool
     */
    public static function validatePrice($price) {
        if (empty($price) && $price !== '0' && $price !== 0) {
            return false;
        }
        return filter_var($price, FILTER_VALIDATE_FLOAT) !== false && $price >= 0;
    }

    /**
     * Validate time format (HH:MM)
     * @param string $time
     * @return bool
     */
    public static function validateTime($time) {
        if (empty($time)) {
            return false;
        }
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
    }

    /**
     * Validate date format (YYYY-MM-DD)
     * @param string $date
     * @return bool
     */
    public static function validateDate($date) {
        if (empty($date)) {
            return false;
        }
        
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Validate datetime format (YYYY-MM-DD HH:MM:SS)
     * @param string $datetime
     * @return bool
     */
    public static function validateDateTime($datetime) {
        if (empty($datetime)) {
            return false;
        }
        
        if (!preg_match('/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $datetime)) {
            return false;
        }
        
        $parsed = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
        return $parsed && $parsed->format('Y-m-d H:i:s') === $datetime;
    }

    /**
     * Sanitize string input (remove dangerous characters)
     * @param string $input
     * @return string
     */
    public static function sanitizeString($input) {
        if (!is_string($input)) {
            return '';
        }
        
        // Remove null bytes
        $input = str_replace("\0", '', $input);
        
        // Trim whitespace
        $input = trim($input);
        
        // HTML encode for safe display
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize email
     * @param string $email
     * @return string
     */
    public static function sanitizeEmail($email) {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }

    /**
     * Sanitize integer
     * @param mixed $value
     * @return int
     */
    public static function sanitizeInteger($value) {
        return (int)filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Sanitize float
     * @param mixed $value
     * @return float
     */
    public static function sanitizeFloat($value) {
        return (float)filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    /**
     * Validate array of email addresses
     * @param array $emails
     * @return bool
     */
    public static function validateEmailArray($emails) {
        if (!is_array($emails) || empty($emails)) {
            return false;
        }
        
        foreach ($emails as $email) {
            if (!self::validateEmail($email)) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Validate that string length is within acceptable range
     * @param string $str
     * @param int $minLength
     * @param int $maxLength
     * @return bool
     */
    public static function validateLength($str, $minLength, $maxLength) {
        if (!is_string($str)) {
            return false;
        }
        
        $length = strlen($str);
        return $length >= $minLength && $length <= $maxLength;
    }

    /**
     * Validate required fields in array
     * @param array $data
     * @param array $requiredFields
     * @return array ['valid' => bool, 'missing' => array]
     */
    public static function validateRequired($data, $requiredFields) {
        $missing = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $missing[] = $field;
            }
        }
        
        return [
            'valid' => empty($missing),
            'missing' => $missing
        ];
    }

    /**
     * Validate credit card number (Luhn algorithm)
     * @param string $cardNumber
     * @return bool
     */
    public static function validateCreditCard($cardNumber) {
        // Remove spaces and dashes
        $cardNumber = preg_replace('/[\s\-]/', '', $cardNumber);
        
        if (!preg_match('/^\d{13,19}$/', $cardNumber)) {
            return false;
        }
        
        // Luhn algorithm
        $sum = 0;
        $doubled = false;
        
        for ($i = strlen($cardNumber) - 1; $i >= 0; $i--) {
            $digit = (int)$cardNumber[$i];
            
            if ($doubled) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            
            $sum += $digit;
            $doubled = !$doubled;
        }
        
        return ($sum % 10) === 0;
    }

    /**
     * Validate CVV (3-4 digits)
     * @param string $cvv
     * @return bool
     */
    public static function validateCVV($cvv) {
        if (empty($cvv)) {
            return false;
        }
        return preg_match('/^\d{3,4}$/', $cvv) === 1;
    }

    /**
     * Validate URL
     * @param string $url
     * @return bool
     */
    public static function validateURL($url) {
        if (empty($url)) {
            return false;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validate IP address
     * @param string $ip
     * @return bool
     */
    public static function validateIP($ip) {
        if (empty($ip)) {
            return false;
        }
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
}
?>
