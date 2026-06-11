<?php
// Database configuration
define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_ai_helper');

// Create connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Ensure all required tables exist (functions.php should be loaded before db.php)
    if (function_exists('ensureAllTablesExist')) {
        ensureAllTablesExist();
    }
    
} catch (Exception $e) {
    die("<div style='background-color: #fee; border: 1px solid #fcc; padding: 10px; margin: 10px; border-radius: 5px;'>
         <h3>Database Connection Error</h3>
         <p><strong>Error:</strong> " . $e->getMessage() . "</p>
         <p><strong>Possible Solutions:</strong></p>
         <ul>
             <li>Make sure XAMPP is running and MySQL service is started</li>
             <li>Check if the database 'student_ai_helper' exists</li>
             <li>Verify database credentials in this file</li>
         </ul>
         </div>");
}
?>