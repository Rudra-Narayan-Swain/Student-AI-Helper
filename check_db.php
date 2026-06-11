<?php
// Simple script to check database connection
require_once 'includes/db.php';

echo "Database connection successful!\n";

// Check if users table exists and has records
$sql = "SHOW TABLES LIKE 'users'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "Users table exists.\n";
    
    // Count users
    $count_sql = "SELECT COUNT(*) as count FROM users";
    $count_result = $conn->query($count_sql);
    $count_row = $count_result->fetch_assoc();
    echo "Number of users in database: " . $count_row['count'] . "\n";
    
    // Show sample user (just email and role for security)
    $sample_sql = "SELECT id, email, role, status FROM users LIMIT 5";
    $sample_result = $conn->query($sample_sql);
    echo "Sample users:\n";
    while ($row = $sample_result->fetch_assoc()) {
        echo "- ID: {$row['id']}, Email: {$row['email']}, Role: {$row['role']}, Status: {$row['status']}\n";
    }
} else {
    echo "Users table does not exist. Need to import database.sql\n";
}

$conn->close();
?>