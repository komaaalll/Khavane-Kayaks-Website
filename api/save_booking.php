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
    $required = ['name', 'phone', 'email', 'date', 'slot', 'package', 'packageText', 'people', 'totalAmount'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    $db = getDB();
    
    // Capacity check: max people allowed per date+slot
    $CAPACITY_PER_SLOT = 100;
    $requestedPeople = intval($input['people']);
    $date = $input['date'];
    $slot = $input['slot'];
    
    $stmt = $db->prepare("SELECT COALESCE(SUM(people_count),0) AS used FROM bookings WHERE visit_date = ? AND time_slot = ? AND status IN ('pending','confirmed','completed')");
    $stmt->execute([$date, $slot]);
    $used = intval(($stmt->fetch()['used']) ?? 0);
    if ($used + $requestedPeople > $CAPACITY_PER_SLOT) {
        http_response_code(409);
        
        // Get alternative slots for the same date
        $stmt = $db->prepare("
            SELECT 
                time_slot,
                COALESCE(SUM(people_count),0) AS used
            FROM bookings 
            WHERE visit_date = ? 
            AND status IN ('pending','confirmed','completed')
            GROUP BY time_slot
        ");
        $stmt->execute([$date]);
        $alternativeSlots = $stmt->fetchAll();
        
        $slotAvailability = [];
        foreach ($alternativeSlots as $slotData) {
            $slotAvailability[$slotData['time_slot']] = [
                'used' => intval($slotData['used']),
                'available' => $CAPACITY_PER_SLOT - intval($slotData['used'])
            ];
        }
        
        // Get next available date
        $stmt = $db->prepare("
            SELECT visit_date, 
                   COALESCE(SUM(people_count),0) AS total_used
            FROM bookings 
            WHERE visit_date > ? 
            AND status IN ('pending','confirmed','completed')
            GROUP BY visit_date
            HAVING total_used < ?
            ORDER BY visit_date ASC
            LIMIT 1
        ");
        $stmt->execute([$date, $CAPACITY_PER_SLOT]);
        $nextAvailableDate = $stmt->fetch();
        
        echo json_encode([
            'success' => false,
            'message' => 'This time slot is full. Please choose another time slot or book for a different date.',
            'capacity' => $CAPACITY_PER_SLOT,
            'used' => $used,
            'requestedPeople' => $requestedPeople,
            'alternatives' => [
                'sameDateSlots' => $slotAvailability,
                'nextAvailableDate' => $nextAvailableDate ? $nextAvailableDate['visit_date'] : null
            ]
        ]);
        exit;
    }
    
    // Generate booking ID
    $bookingId = 'KK' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Check if booking ID exists (very rare)
    $stmt = $db->prepare("SELECT id FROM bookings WHERE booking_id = ?");
    $stmt->execute([$bookingId]);
    if ($stmt->fetch()) {
        $bookingId = 'KK' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    // Insert user if not exists
    $stmt = $db->prepare("
        INSERT INTO users (phone, name, email) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email)
    ");
    $stmt->execute([$input['phone'], $input['name'], $input['email']]);

    // Insert booking
    $stmt = $db->prepare("
        INSERT INTO bookings (
            booking_id, user_phone, name, email, visit_date, time_slot, 
            package_type, package_name, people_count, total_amount, notes, 
            status, payment_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')
    ");
    
    $stmt->execute([
        $bookingId,
        $input['phone'],
        $input['name'],
        $input['email'],
        $input['date'],
        $input['slot'],
        $input['package'],
        $input['packageText'],
        intval($input['people']),
        floatval($input['totalAmount']),
        $input['notes'] ?? ''
    ]);

    echo json_encode([
        'success' => true,
        'bookingId' => $bookingId,
        'message' => 'Booking saved successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>