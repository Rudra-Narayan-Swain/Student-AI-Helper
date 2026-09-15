<?php
// Database configuration
// Copy this file to db.php and fill in your credentials
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');      // Change this
define('DB_PASS', '');          // Change this
define('DB_NAME', 'student_ai_helper');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
} catch (Exception $e) {
    die("<div style='background-color:#fee;border:1px solid #fcc;padding:15px;margin:10px;border-radius:8px;font-family:sans-serif;'>
         <h3 style='color:#c00;margin:0 0 8px'>Database Connection Error</h3>
         <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
         <p>1. Start MySQL in XAMPP Control Panel<br>2. Import database.sql into phpMyAdmin<br>3. Update credentials in includes/db.php</p>
         </div>");
}
?>
