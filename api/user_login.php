<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON data');
    }

    $action = $input['action'] ?? '';
    $phone = $input['phone'] ?? '';
    
    if (empty($phone)) {
        throw new Exception('Phone number is required');
    }

    $db = getDB();
    
    if ($action === 'send_otp') {
        // Generate OTP (in production, send via SMS)
        $otp = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Store OTP in database with expiry (5 minutes)
        $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        
        $stmt = $db->prepare("
            INSERT INTO user_otps (phone, otp, expiry, created_at) 
            VALUES (?, ?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE 
            otp = VALUES(otp), 
            expiry = VALUES(expiry), 
            created_at = NOW()
        ");
        $stmt->execute([$phone, $otp, $expiry]);
        
        // In production, send SMS here
        // For demo purposes, we'll return the OTP
        echo json_encode([
            'success' => true,
            'message' => 'OTP sent successfully',
            'otp' => $otp, // Remove this in production
            'expires_in' => 300 // 5 minutes
        ]);
        
    } elseif ($action === 'verify_otp') {
        $otp = $input['otp'] ?? '';
        
        if (empty($otp)) {
            throw new Exception('OTP is required');
        }
        
        // Verify OTP
        $stmt = $db->prepare("
            SELECT id, phone, otp, expiry 
            FROM user_otps 
            WHERE phone = ? AND otp = ? AND expiry > NOW()
        ");
        $stmt->execute([$phone, $otp]);
        $otpRecord = $stmt->fetch();
        
        if (!$otpRecord) {
            throw new Exception('Invalid or expired OTP');
        }
        
        // Create or update user session
        $sessionToken = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $stmt = $db->prepare("
            INSERT INTO user_sessions (phone, session_token, expires_at, created_at) 
            VALUES (?, ?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE 
            session_token = VALUES(session_token), 
            expires_at = VALUES(expires_at), 
            created_at = NOW()
        ");
        $stmt->execute([$phone, $sessionToken, $expiry]);
        
        // Delete used OTP
        $stmt = $db->prepare("DELETE FROM user_otps WHERE phone = ?");
        $stmt->execute([$phone]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'session_token' => $sessionToken,
            'expires_at' => $expiry
        ]);
        
    } else {
        throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
