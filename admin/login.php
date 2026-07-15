<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$db = getDB();

// Make sure admin_users exists (setup_database.php usually creates it)
$db->exec("CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(15),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$identifier = trim($_POST['identifier'] ?? '');
$password   = (string)($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    header('Location: login.html?error=' . urlencode('Please enter username/email and password'));
    exit;
}

$stmt = $db->prepare("SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
$stmt->execute([$identifier, $identifier]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_phone'] = $admin['phone'];
    header('Location: dashboard.php');
    exit;
}

header('Location: login.html?error=' . urlencode('Invalid credentials'));
exit;


