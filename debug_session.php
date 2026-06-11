<?php
// Debug script to check session functionality
session_start();

echo "<h2>Session Debug Info</h2>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Name: " . session_name() . "<br>";
echo "Session Status: ";
switch (session_status()) {
    case PHP_SESSION_DISABLED:
        echo "Sessions are disabled";
        break;
    case PHP_SESSION_NONE:
        echo "Sessions are enabled, but no session exists";
        break;
    case PHP_SESSION_ACTIVE:
        echo "Sessions are enabled, and a session exists";
        break;
}

echo "<h3>Current Session Data:</h3>";
foreach ($_SESSION as $key => $value) {
    if (is_array($value)) {
        echo "$key: " . json_encode($value) . "<br>";
    } else {
        echo "$key: $value<br>";
    }
}

echo "<h3>Request Method:</h3>";
echo $_SERVER['REQUEST_METHOD'] . "<br>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data:</h3>";
    foreach ($_POST as $key => $value) {
        if (is_array($value)) {
            echo "$key: " . json_encode($value) . "<br>";
        } else {
            echo "$key: " . htmlspecialchars($value) . "<br>";
        }
    }
}

echo "<h3>Cookie Data:</h3>";
foreach ($_COOKIE as $key => $value) {
    echo "$key: $value<br>";
}

echo "<h3>Server Info:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
?>