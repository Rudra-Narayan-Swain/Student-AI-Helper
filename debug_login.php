<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Diagnostic</h2>";
echo "<pre>";

// 1. Test DB connection
echo "1. Testing DB connection...\n";
define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_ai_helper');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        echo "   DB FAILED: " . $conn->connect_error . "\n";
        die("</pre><b>Fix your DB connection first!</b>");
    }
    echo "   DB OK\n";
} catch (Exception $e) {
    echo "   DB EXCEPTION: " . $e->getMessage() . "\n";
    die("</pre><b>Fix your DB connection first!</b>");
}

// 2. Check users table
echo "2. Checking users table...\n";
$r = $conn->query("SHOW TABLES LIKE 'users'");
if ($r->num_rows == 0) {
    echo "   users table MISSING!\n";
} else {
    echo "   users table OK\n";
}

// 3. Check columns in users table
echo "3. Checking users table columns...\n";
$r = $conn->query("DESCRIBE users");
while($row = $r->fetch_assoc()) {
    echo "   col: " . $row['Field'] . " | type: " . $row['Type'] . " | default: " . $row['Default'] . "\n";
}

// 4. List users
echo "4. Existing users:\n";
$r = $conn->query("SELECT id, name, email, role, status, password FROM users LIMIT 10");
if ($r) {
    if ($r->num_rows == 0) {
        echo "   NO USERS FOUND! You need to register first.\n";
    } else {
        while($row = $r->fetch_assoc()) {
            echo "   ID:" . $row['id'] . " | " . $row['email'] . " | role:" . $row['role'] . " | status:" . $row['status'] . "\n";
            // Check if password looks like bcrypt
            $isHashed = (substr($row['password'], 0, 4) === '$2y$' || substr($row['password'], 0, 4) === '$2a$');
            echo "      Password: " . ($isHashed ? "bcrypt hash (OK)" : "PLAIN TEXT (problem!)") . "\n";
        }
    }
} else {
    echo "   Error: " . $conn->error . "\n";
}

// 5. Test password verification
echo "5. Testing password_verify with known password 'test123'...\n";
$testHash = password_hash('test123', PASSWORD_DEFAULT);
echo "   Hash test: " . (password_verify('test123', $testHash) ? "OK" : "FAILED") . "\n";

// 6. Check system_logs table (needed by logAction)
echo "6. Checking system_logs table...\n";
$r = $conn->query("SHOW TABLES LIKE 'system_logs'");
echo "   system_logs: " . ($r->num_rows > 0 ? "EXISTS" : "MISSING - logAction will fail!") . "\n";

// 7. Check if functions.php can be loaded from here
echo "7. Testing include of includes/functions.php...\n";
// We won't actually include it (would cause session issues), just check file existence
echo "   functions.php exists: " . (file_exists('includes/functions.php') ? "YES" : "NO") . "\n";
echo "   db.php exists in root: " . (file_exists('db.php') ? "YES" : "NO (this is a problem if functions.php requires 'db.php')") . "\n";
echo "   db.php exists in includes/: " . (file_exists('includes/db.php') ? "YES" : "NO") . "\n";

// 8. Check what path functions.php uses for db.php
echo "8. Checking relative path in functions.php...\n";
$content = file_get_contents('includes/functions.php');
preg_match("/require.*db\.php/", $content, $matches);
echo "   functions.php has: " . ($matches[0] ?? "no require for db.php") . "\n";

// 9. Simulate login with a test email
echo "9. Simulating login check...\n";
$testEmail = isset($_GET['email']) ? $_GET['email'] : '';
if ($testEmail) {
    $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
    $stmt->bind_param("s", $testEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        echo "   Found user: " . $user['name'] . " | role: " . $user['role'] . " | status: " . $user['status'] . "\n";
        if (isset($_GET['pass'])) {
            $passResult = password_verify($_GET['pass'], $user['password']);
            echo "   Password check: " . ($passResult ? "CORRECT" : "WRONG") . "\n";
        }
    } else {
        echo "   No user found with email: $testEmail\n";
    }
}

echo "</pre>";
echo "<hr>";
echo "<b>To test password:</b> Add ?email=YOUR_EMAIL&pass=YOUR_PASS to the URL<br>";
echo "<b>WARNING: Delete this file after debugging!</b>";
?>
