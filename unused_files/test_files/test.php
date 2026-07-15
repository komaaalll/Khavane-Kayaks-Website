<?php
echo "Testing admin panel...<br>";

// Test database connection
try {
    require_once '../config/database.php';
    $db = getDB();
    echo "✅ Database connection successful<br>";
    
    // Test if bookings table exists
    $stmt = $db->prepare("SHOW TABLES LIKE 'bookings'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo "✅ Bookings table exists<br>";
        
        // Get booking count
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM bookings");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "📊 Total bookings: " . $count . "<br>";
    } else {
        echo "❌ Bookings table not found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='login.php'>Go to Login</a>";
?>
