<?php
// Database Setup Script
// Run this file once to create all tables

require_once 'config/database.php';

echo "<h2>Khavane Kayaks Database Setup</h2>";

try {
    $db = getDB();
    echo "<p>✅ Database connection successful</p>";

    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(15) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
    echo "<p>✅ Users table created</p>";

    // Create bookings table
    $sql = "CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id VARCHAR(20) UNIQUE NOT NULL,
        user_phone VARCHAR(15) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        visit_date DATE NOT NULL,
        time_slot VARCHAR(20) NOT NULL,
        package_type VARCHAR(50) NOT NULL,
        package_name VARCHAR(100) NOT NULL,
        people_count INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        notes TEXT,
        status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
        payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
    echo "<p>✅ Bookings table created</p>";

    // Create reviews table
    $sql = "CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        visit_date ENUM('Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec') NOT NULL,
        group_types TEXT NULL,
        title VARCHAR(120) NOT NULL,
        review TEXT NOT NULL,
        photos TEXT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        user_phone VARCHAR(15),
        user_name VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
    echo "<p>✅ Reviews table created</p>";

    // Create admin_users table
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(15),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
    echo "<p>✅ Admin users table created</p>";

    // Insert default admin user
    $stmt = $db->prepare("SELECT id FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO admin_users (username, password, name, email, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', $password, 'Administrator', 'admin@khavanekayaks.com', '9322361033']);
        echo "<p>✅ Default admin user created (username: admin, password: admin123)</p>";
    } else {
        echo "<p>ℹ️ Admin user already exists</p>";
    }

    // Insert sample data
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = '9137083019'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $stmt = $db->prepare("INSERT INTO users (phone, name, email) VALUES (?, ?, ?)");
        $stmt->execute(['9137083019', 'Test User', 'test@example.com']);
        echo "<p>✅ Sample user created</p>";
    }

    $stmt = $db->prepare("SELECT id FROM bookings WHERE booking_id = 'KK20241201001'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $stmt = $db->prepare("INSERT INTO bookings (booking_id, user_phone, name, email, visit_date, time_slot, package_type, package_name, people_count, total_amount, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['KK20241201001', '9137083019', 'Test User', 'test@example.com', '2024-12-15', 'morning', 'mangrove', 'Mangrove Trail – ₹299', 2, 598.00, 'confirmed', 'paid']);
        echo "<p>✅ Sample booking created</p>";
    }

    $stmt = $db->prepare("SELECT id FROM reviews WHERE title = 'Amazing experience!'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $stmt = $db->prepare("INSERT INTO reviews (rating, visit_date, group_types, title, review, status, user_phone, user_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([5, 'Nov', '["Family"]', 'Amazing experience!', 'Great kayaking experience with family. Very safe and beautiful route.', 'approved', '9137083019', 'Test User']);
        echo "<p>✅ Sample review created</p>";
    }

    echo "<h3>🎉 Database setup completed successfully!</h3>";
    echo "<p><a href='admin/login.php'>Go to Admin Login</a></p>";
    echo "<p><a href='index.html'>Go to Website</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
