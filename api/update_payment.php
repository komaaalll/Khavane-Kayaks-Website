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

    // Validate required fields
    $bookingId = $input['bookingId'] ?? '';
    $paymentMethod = $input['paymentMethod'] ?? '';
    $paymentStatus = $input['paymentStatus'] ?? '';

    if (empty($bookingId) || empty($paymentMethod) || empty($paymentStatus)) {
        throw new Exception('Missing required fields: bookingId, paymentMethod, paymentStatus');
    }

    $db = getDB();
    
    // Update booking with payment information
    $stmt = $db->prepare("
        UPDATE bookings 
        SET 
            payment_method = ?,
            payment_status = ?,
            updated_at = NOW()
        WHERE booking_id = ?
    ");
    
    $stmt->execute([$paymentMethod, $paymentStatus, $bookingId]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Booking not found');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Payment status updated successfully',
        'bookingId' => $bookingId,
        'paymentMethod' => $paymentMethod,
        'paymentStatus' => $paymentStatus
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
