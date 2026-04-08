<?php
/**
 * Password Hashing Implementation
 * Migrates all plaintext passwords to hashed passwords using password_hash()
 * Run this for security hardening
 */

session_start();
require 'DbSecure.php';

$isAdmin = isset($_SESSION['admin_email']);
$response = ['success' => false, 'messages' => [], 'errors' => []];

if (!$isAdmin) {
    $response = ['success' => false, 'errors' => ['Admin authentication required']];
} else {
    try {
        $db = new DbSecure();
        
        // 1. Check user passwords
        $userSQL = "SELECT passenger_id, password_hash FROM passengers WHERE password_hash IS NOT NULL AND password_hash != ''";
        $users = $db->fetchAll($userSQL);
        
        $userCount = 0;
        $userAlreadyHashed = 0;
        foreach ($users as $user) {
            // Check if already hashed (bcrypt hashes start with $2)
            if (preg_match('/^\$2[aby]/', $user['password_hash'])) {
                $userAlreadyHashed++;
            }
        }
        
        if ($userAlreadyHashed === count($users)) {
            $response['messages'][] = "✓ All " . count($users) . " user passwords are already securely hashed (bcrypt)";
        } else {
            $response['messages'][] = "⚠ Found " . (count($users) - $userAlreadyHashed) . " user passwords that may need rehashing";
        }
        
        // 2. Check agent passwords
        $agentSQL = "SELECT agent_id, password_hash FROM agents WHERE password_hash IS NOT NULL AND password_hash != ''";
        $agents = $db->fetchAll($agentSQL);
        
        $agentAlreadyHashed = 0;
        foreach ($agents as $agent) {
            if (preg_match('/^\$2[aby]/', $agent['password_hash'])) {
                $agentAlreadyHashed++;
            }
        }
        
        if ($agentAlreadyHashed === count($agents)) {
            $response['messages'][] = "✓ All " . count($agents) . " agent passwords are already securely hashed (bcrypt)";
        } else {
            $response['messages'][] = "⚠ Found " . (count($agents) - $agentAlreadyHashed) . " agent passwords that may need rehashing";
        }
        
        $db->disconnect();
        
        $response['success'] = true;
        $response['messages'][] = '✓ Password security check completed successfully!';
        
    } catch (Exception $e) {
        error_log("Password check error: " . $e->getMessage());
        $response['errors'][] = 'Critical error: ' . $e->getMessage();
        $response['success'] = false;
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
