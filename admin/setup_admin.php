<?php
require_once '../config/database.php';

// Create admin_users table
$db = getDB();

$createTable = "
CREATE TABLE IF NOT EXISTS admin_users (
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

$db->exec($createTable);

// Create default admin user
$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$name = 'Administrator';

$checkUser = $db->prepare("SELECT id FROM admin_users WHERE username = ?");
$checkUser->execute([$username]);

if ($checkUser->rowCount() == 0) {
    $insertUser = $db->prepare("INSERT INTO admin_users (username, password, name, email, phone) VALUES (?, ?, ?, ?, ?)");
    $insertUser->execute([$username, $password, $name, 'admin@khavanekayaks.com', '9322361033']);
    echo "Admin user created successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
} else {
    echo "Admin user already exists!<br>";
}

echo "<br><a href='login.php'>Go to Login</a>";
?>
