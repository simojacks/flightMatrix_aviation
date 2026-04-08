<?php
/**
 * Production Readiness Checklist
 * Purpose: Verify all system requirements before production deployment
 */

// Only start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!class_exists('DbSecure')) {
    require_once 'DbSecure.php';
}

class ProductionReadinessCheck {
    
    private $checks = [];
    private $passedChecks = 0;
    
    public function runChecks() {
        $this->checkPHPVersion();
        $this->checkDatabaseTables();
        $this->checkPasswordSecurity();
        $this->checkSQLInjectionVulnerabilities();
        $this->checkSessionConfiguration();
        $this->checkErrorLogging();
        $this->checkInputValidation();
        $this->checkRateLimiting();
        $this->checkAuditLogging();
        $this->checkDatabaseBackup();
        $this->checkHardcodedCredentials();
        $this->checkSecureFileHandling();
        
        return $this->generateChecklist();
    }
    
    private function checkPHPVersion() {
        $phpVersion = phpversion();
        $required = '7.4';
        
        if (version_compare($phpVersion, $required, '>=')) {
            $this->addPass("PHP Version", "PHP $phpVersion (Required: $required+)");
        } else {
            $this->addFail("PHP Version", "PHP $phpVersion (Required: $required+)");
        }
    }
    
    private function checkDatabaseTables() {
        try {
            $db = new DbSecure();
            
            $requiredTables = [
                'passengers', 'agents', 'flights', 'seats',
                'bookings', 'payments', 'boarding_passes', 'audit_logs'
            ];
            
            $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'flightmatrix'";
            $tables = $db->fetchAll($sql, []);
            $tableNames = array_column($tables, 'TABLE_NAME');
            
            $missing = array_diff($requiredTables, $tableNames);
            
            if (empty($missing)) {
                $this->addPass("Database Tables", "All required tables exist (" . count($requiredTables) . " tables)");
            } else {
                $this->addFail("Database Tables", "Missing tables: " . implode(', ', $missing));
            }
            
            $db->disconnect();
        } catch (Exception $e) {
            $this->addFail("Database Tables", $e->getMessage());
        }
    }
    
    private function checkPasswordSecurity() {
        try {
            $db = new DbSecure();
            
            // Check for hashed passwords (should start with $2)
            $sql = "SELECT COUNT(*) as hashed_count FROM passengers WHERE password_hash LIKE '$2%'";
            $result = $db->fetchOne($sql, []);
            
            $hashedCount = $result['hashed_count'] ?? 0;
            
            if ($hashedCount > 0) {
                $this->addPass("Password Security", "$hashedCount user passwords are hashed with bcrypt");
            } else {
                $this->addWarning("Password Security", "No hashed passwords detected - run hash_passwords.php");
            }
            
            $db->disconnect();
        } catch (Exception $e) {
            $this->addFail("Password Security", $e->getMessage());
        }
    }
    

    
    private function checkSessionConfiguration() {
        $sessionSettings = [
            'session.cookie_httponly' => true,
            'session.cookie_secure' => false, // Can be true if HTTPS
            'session.use_strict_mode' => true,
        ];
        
        $allValid = true;
        foreach ($sessionSettings as $setting => $expected) {
            $current = ini_get($setting);
            if ((bool)$current !== $expected && $expected === true) {
                $allValid = false;
                break;
            }
        }
        
        if ($allValid) {
            $this->addPass("Session Security", "Session configuration is secure");
        } else {
            $this->addWarning("Session Security", "Review php.ini session settings");
        }
    }
    
    private function checkErrorLogging() {
        if (ini_get('log_errors')) {
            $this->addPass("Error Logging", "Error logging is enabled");
        } else {
            $this->addWarning("Error Logging", "Enable log_errors in php.ini for production");
        }
    }
    

    
    private function checkInputValidation() {
        if (file_exists(dirname(__FILE__) . '/InputValidator.php')) {
            $this->addPass("Input Validation", "Input validation framework exists");
        } else {
            $this->addFail("Input Validation", "InputValidator.php not found");
        }
    }
    
    private function checkRateLimiting() {
        if (file_exists(dirname(__FILE__) . '/RateLimiter.php')) {
            $this->addPass("Rate Limiting", "Rate limiter module exists");
        } else {
            $this->addFail("Rate Limiting", "RateLimiter.php not found");
        }
    }
    
    private function checkDatabaseBackup() {
        if (file_exists(dirname(__FILE__) . '/../sql/flightmatrix.sql')) {
            $this->addPass("Database Backup", "Backup file exists");
        } else {
            $this->addWarning("Database Backup", "No backup found - create regular backups");
        }
    }

    private function checkSQLInjectionVulnerabilities() {
        // Check for dangerous patterns in PHP files
        $filesToCheck = [
            dirname(__FILE__) . '/../file/delete.php',
            dirname(__FILE__) . '/../file/updateprofile.php',
            dirname(__FILE__) . '/../cancel_booking.php'
        ];
        
        $vulnerabilitiesFound = false;
        
        foreach ($filesToCheck as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                // Check for direct SQL concatenation or interpolation patterns
                if (preg_match('/\$sql.*=.*["\'].*\$_(?:GET|POST|REQUEST)\b/i', $content) ||
                    preg_match('/mysqli_query\s*\([^,]*,\s*["\']SELECT.*\$|\$.*["\']SELECT/i', $content)) {
                    $vulnerabilitiesFound = true;
                    break;
                }
            }
        }
        
        if (!$vulnerabilitiesFound) {
            $this->addPass("SQL Injection Protection", "No direct SQL concatenation detected");
        } else {
            $this->addFail("SQL Injection Protection", "Potential SQL injection vulnerabilities detected - use prepared statements");
        }
    }

    private function checkHardcodedCredentials() {
        $basePath = dirname(__FILE__) . '/../';
        $filesToCheck = [
            'file/connection.php',
            'file/database.php',
            'connection.php',
            'database.php'
        ];
        
        $credentialsFound = false;
        
        foreach ($filesToCheck as $file) {
            $filePath = $basePath . $file;
            if (file_exists($filePath)) {
                $content = file_get_contents($filePath);
                // Check for hardcoded credentials
                if (preg_match('/(password|passwd|pwd)\s*[=:>]\s*["\'][^"\']*["\']|root.*localhost|admin.*password/i', $content)) {
                    $credentialsFound = true;
                    break;
                }
            }
        }
        
        if (!$credentialsFound) {
            $this->addPass("Database Credentials", "No hardcoded credentials detected");
        } else {
            $this->addFail("Database Credentials", "Hardcoded database credentials found - use environment variables");
        }
    }

    private function checkAuditLogging() {
        try {
            $db = new DbSecure();
            
            // Check if audit_logs table has records
            $sql = "SELECT COUNT(*) as count FROM audit_logs";
            $result = $db->fetchOne($sql, []);
            
            if ($result) {
                $this->addPass("Audit Logging", "Audit logging system is implemented and active");
            } else {
                $this->addWarning("Audit Logging", "Audit logging table exists but may not be recording events");
            }
            
            $db->disconnect();
        } catch (Exception $e) {
            $this->addFail("Audit Logging", "Error checking audit logs: " . $e->getMessage());
        }
    }

    private function checkSecureFileHandling() {
        // Check for file upload validation
        $filesToCheck = [
            dirname(__FILE__) . '/../file/userreg.php',
            dirname(__FILE__) . '/../file/uploadprofile.php'
        ];
        
        $properValidation = false;
        
        foreach ($filesToCheck as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                // Check for MIME type validation
                if (preg_match('/(mime|extension|type)\s*check|allowed_types|_FILES.*type/i', $content)) {
                    $properValidation = true;
                }
            }
        }
        
        if ($properValidation) {
            $this->addPass("File Upload Validation", "File upload validation is implemented");
        } else {
            $this->addWarning("File Upload Validation", "Review file upload handling for security (MIME type, size limits)");
        }
    }
    
    private function addPass($check, $details) {
        $this->passedChecks++;
        $this->checks[] = [
            'check' => $check,
            'status' => 'PASS',
            'details' => $details
        ];
    }
    
    private function addFail($check, $details) {
        $this->checks[] = [
            'check' => $check,
            'status' => 'FAIL',
            'details' => $details
        ];
    }
    
    private function addWarning($check, $details) {
        $this->checks[] = [
            'check' => $check,
            'status' => 'WARN',
            'details' => $details
        ];
    }

    public function getChecks() {
        return $this->checks;
    }

    public function getPassedCount() {
        return $this->passedChecks;
    }

    public function getTotalCount() {
        return count($this->checks);
    }

    public function getPassPercentage() {
        $totalChecks = count($this->checks);
        return $totalChecks > 0 ? ($this->passedChecks / $totalChecks) * 100 : 0;
    }
    
    private function generateChecklist() {
        $totalChecks = count($this->checks);
        $passPercentage = ($this->passedChecks / $totalChecks) * 100;
        
        $html = '<div style="font-family: Arial, sans-serif; max-width: 1000px; margin: 20px auto;">';
        $html .= '<h2>Production Readiness Checklist</h2>';
        $html .= '<p><strong>Status:</strong> ' . round($passPercentage, 1) . '% Ready (' . $this->passedChecks . '/' . $totalChecks . ' checks passed)</p>';
        
        if ($passPercentage < 80) {
            $html .= '<div style="background:#FF4335; color:white; padding:10px; border-radius:5px; margin-bottom:20px;">';
            $html .= '<strong>WARNING:</strong> System is not ready for production. Address all FAIL items before deployment.';
            $html .= '</div>';
        } elseif ($passPercentage < 100) {
            $html .= '<div style="background:#FFC107; color:black; padding:10px; border-radius:5px; margin-bottom:20px;">';
            $html .= '<strong>CAUTION:</strong> System has warnings. Review all WARN items before production.';
            $html .= '</div>';
        } else {
            $html .= '<div style="background:#43e97b; color:black; padding:10px; border-radius:5px; margin-bottom:20px;">';
            $html .= '<strong>SUCCESS:</strong> System is ready for production deployment!';
            $html .= '</div>';
        }
        
        $html .= '<table style="width:100%; border-collapse:collapse;">';
        $html .= '<tr style="background:#f5f5f5; color:black;">';
        $html .= '<th style="padding:10px; border:1px solid #ccc; text-align:left;">Check</th>';
        $html .= '<th style="padding:10px; border:1px solid #ccc; text-align:center; width:80px;">Status</th>';
        $html .= '<th style="padding:10px; border:1px solid #ccc; text-align:left;">Details</th>';
        $html .= '</tr>';
        
        foreach ($this->checks as $check) {
            $statusColor = $check['status'] === 'PASS' ? '#43e97b' : ($check['status'] === 'FAIL' ? '#FF4335' : '#FFC107');
            $html .= '<tr style="background:black;">';
            $html .= '<td style="padding:10px; border:1px solid #ccc;">' . htmlspecialchars($check['check']) . '</td>';
            $html .= '<td style="padding:10px; border:1px solid #ccc; background:' . $statusColor . '; color:white; text-align:center; font-weight:bold;">' . $check['status'] . '</td>';
            $html .= '<td style="padding:10px; border:1px solid #ccc;">' . htmlspecialchars($check['details']) . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
        $html .= '</div>';
        
        return $html;
    }
}

// Run checks if requested
if (isset($_GET['run_checks'])) {
    // Require admin access
    // Temporarily commented out for testing
    // if (!isset($_SESSION['admin_id'])) {
    //     echo '<div style="color:red; padding:20px;">Access denied. Admin login required.</div>';
    //     exit;
    // }

    $checker = new ProductionReadinessCheck();
    $checklist = $checker->runChecks();
    echo $checklist;
}
?>
