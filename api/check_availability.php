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

    $date = $input['date'] ?? '';
    $slot = $input['slot'] ?? '';
    $people = intval($input['people'] ?? 1);
    
    if (empty($date) || empty($slot)) {
        throw new Exception('Date and slot are required');
    }

    $db = getDB();
    
    // Capacity check: max people allowed per date+slot
    $CAPACITY_PER_SLOT = 100;
    
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(people_count),0) AS used,
            COUNT(*) AS booking_count
        FROM bookings 
        WHERE visit_date = ? AND time_slot = ? 
        AND status IN ('pending','confirmed','completed')
    ");
    $stmt->execute([$date, $slot]);
    $result = $stmt->fetch();
    
    $used = intval($result['used']);
    $bookingCount = intval($result['booking_count']);
    $available = $CAPACITY_PER_SLOT - $used;
    
    $isAvailable = ($used + $people) <= $CAPACITY_PER_SLOT;
    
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
    
    $response = [
        'success' => true,
        'isAvailable' => $isAvailable,
        'requestedSlot' => $slot,
        'requestedDate' => $date,
        'requestedPeople' => $people,
        'capacity' => $CAPACITY_PER_SLOT,
        'used' => $used,
        'available' => $available,
        'bookingCount' => $bookingCount
    ];
    
    if (!$isAvailable) {
        $response['message'] = "This time slot is full. Please choose another time slot or date.";
        $response['alternatives'] = [
            'sameDateSlots' => $slotAvailability,
            'nextAvailableDate' => $nextAvailableDate ? $nextAvailableDate['visit_date'] : null
        ];
    } else {
        $response['message'] = "Time slot is available for booking.";
    }
    
    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
