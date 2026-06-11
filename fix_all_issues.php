<?php
echo "=== Student AI Helper - Complete Fix Script ===\n\n";

// 1. Test database connection
echo "1. Testing database connection...\n";
$host = "localhost:3306";
$username = "root";
$password = "";
$database = "student_ai_helper";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("FAILED: Database connection failed - " . $conn->connect_error . "\n");
} else {
    echo "SUCCESS: Database connected successfully\n";
}

// 2. Check if database exists
echo "\n2. Checking if database exists...\n";
$result = $conn->query("SHOW DATABASES LIKE 'student_ai_helper'");
if ($result->num_rows > 0) {
    echo "SUCCESS: Database 'student_ai_helper' exists\n";
} else {
    die("FAILED: Database 'student_ai_helper' does not exist\n");
}

// 3. Check if tables exist
echo "\n3. Checking if required tables exist...\n";
$tables_needed = ['users', 'categories', 'subjects', 'questions', 'ai_settings', 'animation_settings'];
$tables_found = [];

$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $tables_found[] = $row[0];
}

$missing_tables = array_diff($tables_needed, $tables_found);
if (empty($missing_tables)) {
    echo "SUCCESS: All required tables exist\n";
} else {
    echo "WARNING: Missing tables: " . implode(', ', $missing_tables) . "\n";
    echo "You may need to import database.sql\n";
}

// 4. Check for existing users
echo "\n4. Checking for existing users...\n";
$result = $conn->query("SELECT id, name, email, role FROM users");
if ($result && $result->num_rows > 0) {
    echo "SUCCESS: Found " . $result->num_rows . " user(s)\n";
    while ($user = $result->fetch_assoc()) {
        echo "  - User ID: " . $user['id'] . ", Name: " . $user['name'] . ", Email: " . $user['email'] . ", Role: " . $user['role'] . "\n";
    }
} else {
    echo "INFO: No users found\n";
}

// 5. Create/update admin user
echo "\n5. Creating/updating admin user...\n";
require_once 'includes/auth.php';

$admin_email = "admin@example.com";
$admin_password = "Admin123";
$admin_name = "Administrator";

// Check if admin already exists
$stmt = $conn->prepare("SELECT id, role FROM users WHERE email = ?");
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing admin user
    $user = $result->fetch_assoc();
    $hashed_password = hashPassword($admin_password);
    $stmt = $conn->prepare("UPDATE users SET name = ?, password = ?, role = 'admin' WHERE email = ?");
    $stmt->bind_param("sss", $admin_name, $hashed_password, $admin_email);
    if ($stmt->execute()) {
        echo "SUCCESS: Updated existing admin user\n";
    } else {
        echo "ERROR: Failed to update admin user\n";
    }
} else {
    // Create new admin user
    $hashed_password = hashPassword($admin_password);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')");
    $stmt->bind_param("sss", $admin_name, $admin_email, $hashed_password);
    if ($stmt->execute()) {
        echo "SUCCESS: Created new admin user\n";
    } else {
        echo "ERROR: Failed to create admin user\n";
    }
}

// 6. Show login credentials
echo "\n=== LOGIN CREDENTIALS ===\n";
echo "Email: " . $admin_email . "\n";
echo "Password: " . $admin_password . "\n";
echo "Role: Administrator\n\n";

// 7. Test authentication
echo "6. Testing authentication...\n";
$test_stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
$test_stmt->bind_param("s", $admin_email);
$test_stmt->execute();
$test_result = $test_stmt->get_result();

if ($test_result->num_rows == 1) {
    $user = $test_result->fetch_assoc();
    if (verifyPassword($admin_password, $user['password'])) {
        echo "SUCCESS: Authentication test passed\n";
    } else {
        echo "ERROR: Authentication test failed - password verification failed\n";
    }
} else {
    echo "ERROR: Authentication test failed - user not found\n";
}

$conn->close();
echo "\n=== FIX PROCESS COMPLETED ===\n";
echo "You can now login at: http://localhost/Student-Ai-helper/login.php\n";
?>