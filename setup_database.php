<?php
// Database setup script
require_once 'includes/db.php';

echo "<h2>Setting up database...</h2>";

// Read the SQL file content
$sql_file = file_get_contents('database.sql');

if ($sql_file === false) {
    die("Could not read database.sql file");
}

// Split the SQL file into individual statements
$statements = explode(';', $sql_file);

$success_count = 0;
$error_count = 0;

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        if ($conn->query($statement) === TRUE) {
            $success_count++;
        } else {
            echo "Error executing statement: " . $conn->error . "<br>";
            $error_count++;
        }
    }
}

echo "<h3>Database setup completed!</h3>";
echo "Successful statements: $success_count<br>";
echo "Errors: $error_count<br>";

// Now check if users exist and create test users if none exist
$user_count_result = $conn->query("SELECT COUNT(*) as count FROM users");
$user_count = $user_count_result->fetch_assoc()['count'];

if ($user_count == 0) {
    echo "<h3>No users found. Creating test users...</h3>";
    
    // Create a test user
    $test_password_hash = password_hash('password123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    
    $name = 'Test User';
    $email = 'test@example.com';
    $phone = '+1234567890';
    $password = $test_password_hash;
    $role = 'user';
    $status = 'active';
    
    if ($stmt->execute([$name, $email, $phone, $password, $role, $status])) {
        echo "Test user created successfully!<br>";
        echo "Email: test@example.com<br>";
        echo "Password: password123<br>";
    } else {
        echo "Error creating test user: " . $conn->error . "<br>";
    }
    
    // Create an admin user
    $admin_password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt2 = $conn->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    
    $admin_name = 'Admin User';
    $admin_email = 'admin@example.com';
    $admin_phone = '+1234567891';
    $admin_password = $admin_password_hash;
    $admin_role = 'admin';
    $admin_status = 'active';
    
    if ($stmt2->execute([$admin_name, $admin_email, $admin_phone, $admin_password, $admin_role, $admin_status])) {
        echo "Admin user created successfully!<br>";
        echo "Email: admin@example.com<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Error creating admin user: " . $conn->error . "<br>";
    }
} else {
    echo "<h3>Found $user_count existing users in the database.</h3>";
    
    // Show existing users (without passwords)
    $users_result = $conn->query("SELECT id, name, email, role, status FROM users LIMIT 10");
    echo "<h4>Existing users:</h4>";
    while ($user = $users_result->fetch_assoc()) {
        echo "ID: {$user['id']}, Name: {$user['name']}, Email: {$user['email']}, Role: {$user['role']}, Status: {$user['status']}<br>";
    }
}

$conn->close();

echo "<br><a href='login.php'>Go to Login Page</a>";
?>