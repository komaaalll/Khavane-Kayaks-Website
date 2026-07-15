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

    $sessionToken = $input['session_token'] ?? '';
    $phone = $input['phone'] ?? '';
    
    $db = getDB();
    
    // If session token is provided, invalidate it
    if (!empty($sessionToken)) {
        $stmt = $db->prepare("DELETE FROM user_sessions WHERE session_token = ?");
        $stmt->execute([$sessionToken]);
    }
    
    // If phone is provided, invalidate all sessions for that phone
    if (!empty($phone)) {
        $stmt = $db->prepare("DELETE FROM user_sessions WHERE phone = ?");
        $stmt->execute([$phone]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
