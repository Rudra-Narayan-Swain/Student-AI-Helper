<?php
// Script to create a test user in the database
require_once 'includes/db.php';

// Check if users table exists
$table_check = $conn->query("SHOW TABLES LIKE 'users'");
if ($table_check->num_rows == 0) {
    echo "Error: Users table does not exist. Import database.sql first.<br>";
    exit;
}

// Hash a test password
$test_password = password_hash('password123', PASSWORD_DEFAULT);

// Insert a test user
$stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $name, $email, $phone, $hashed_password, $role, $status);

$name = 'Test User';
$email = 'test@example.com';
$phone = '+1234567890';
$hashed_password = $test_password;
$role = 'user';
$status = 'active';

if ($stmt->execute()) {
    echo "Test user created successfully!<br>";
    echo "Email: test@example.com<br>";
    echo "Password: password123<br>";
} else {
    echo "Error creating test user: " . $conn->error . "<br>";
    
    // Check if user already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "A user with email 'test@example.com' already exists.<br>";
    }
}

// Also create an admin user
$admin_name = 'Admin User';
$admin_email = 'admin@example.com';
$admin_phone = '+1234567891';
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$admin_role = 'admin';
$admin_status = 'active';

$stmt2 = $conn->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
$stmt2->bind_param("ssssss", $admin_name, $admin_email, $admin_phone, $admin_password, $admin_role, $admin_status);

if ($stmt2->execute()) {
    echo "Admin user created successfully!<br>";
    echo "Email: admin@example.com<br>";
    echo "Password: admin123<br>";
} else {
    echo "Error creating admin user: " . $conn->error . "<br>";
    
    // Check if admin user already exists
    $check_admin = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_admin->bind_param("s", $admin_email);
    $check_admin->execute();
    if ($check_admin->get_result()->num_rows > 0) {
        echo "An admin user with email 'admin@example.com' already exists.<br>";
    }
}

$conn->close();
?>