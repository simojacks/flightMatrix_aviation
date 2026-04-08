<?php
/**
 * Rate Limiting for Login Attempts
 * Purpose: Prevent brute force attacks by limiting failed login attempts
 */

class RateLimiter {
    
    private static $maxAttempts = 5;
    private static $lockoutTime = 900; // 15 minutes in seconds
    
    /**
     * Get the key for storing rate limit data
     */
    private static function getLimitKey($identifier) {
        return 'rate_limit_' . md5($identifier);
    }
    
    /**
     * Check if an identifier (IP/Email) is rate limited
     */
    public static function isLimited($identifier) {
        $key = self::getLimitKey($identifier);
        
        if (!isset($_SESSION[$key])) {
            return false;
        }
        
        $limitData = $_SESSION[$key];
        $currentTime = time();
        
        // Check if lockout period has expired
        if ($currentTime - $limitData['last_attempt'] > self::$lockoutTime) {
            unset($_SESSION[$key]);
            return false;
        }
        
        // Check if max attempts exceeded
        return $limitData['attempts'] >= self::$maxAttempts;
    }
    
    /**
     * Record a failed login attempt
     */
    public static function recordFailedAttempt($identifier) {
        $key = self::getLimitKey($identifier);
        $currentTime = time();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => $currentTime,
                'last_attempt' => $currentTime
            ];
        } else {
            $_SESSION[$key]['attempts']++;
            $_SESSION[$key]['last_attempt'] = $currentTime;
            
            // Reset if lockout period expired
            if ($currentTime - $_SESSION[$key]['first_attempt'] > self::$lockoutTime) {
                $_SESSION[$key] = [
                    'attempts' => 1,
                    'first_attempt' => $currentTime,
                    'last_attempt' => $currentTime
                ];
            }
        }
    }
    
    /**
     * Clear rate limit for an identifier
     */
    public static function clearLimit($identifier) {
        $key = self::getLimitKey($identifier);
        unset($_SESSION[$key]);
    }
    
    /**
     * Get remaining attempts
     */
    public static function getRemainingAttempts($identifier) {
        $key = self::getLimitKey($identifier);
        
        if (!isset($_SESSION[$key])) {
            return self::$maxAttempts;
        }
        
        $attempts = $_SESSION[$key]['attempts'];
        $remaining = self::$maxAttempts - $attempts;
        
        return max(0, $remaining);
    }
    
    /**
     * Get time until lockout is lifted (in seconds)
     */
    public static function getTimeUntilReset($identifier) {
        $key = self::getLimitKey($identifier);
        
        if (!isset($_SESSION[$key])) {
            return 0;
        }
        
        $currentTime = time();
        $resetTime = $_SESSION[$key]['last_attempt'] + self::$lockoutTime;
        $timeRemaining = $resetTime - $currentTime;
        
        return max(0, $timeRemaining);
    }
    
    /**
     * Get user-friendly lockout message
     */
    public static function getLockoutMessage($identifier) {
        $timeRemaining = self::getTimeUntilReset($identifier);
        $minutes = ceil($timeRemaining / 60);
        
        return "Too many login attempts. Please try again in " . $minutes . " minute(s).";
    }
}

// Ensure session is started before using RateLimiter
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
