<?php
/**
 * Fix Passwords Utility
 * Run this ONCE if users were registered with plain-text passwords.
 * DELETE THIS FILE after running!
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_ai_helper');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("<b>DB Error:</b> " . $conn->connect_error);
}

echo "<h2>Password & Admin Fix Utility</h2>";
echo "<pre>";

$action = $_GET['action'] ?? '';

// ── List all users ──────────────────────────────────────────────────
echo "=== USERS IN DATABASE ===\n";
$r = $conn->query("SELECT id, name, email, role, status, password FROM users");
$users = [];
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $users[] = $row;
        $isHashed = (substr($row['password'], 0, 4) === '$2y$' || substr($row['password'], 0, 4) === '$2a$');
        echo "ID:{$row['id']} | {$row['email']} | role:{$row['role']} | status:{$row['status']}\n";
        echo "  Password: " . ($isHashed ? "✓ Hashed (OK)" : "✗ PLAIN TEXT → needs fix") . "\n";
    }
}
if (empty($users)) {
    echo "NO USERS FOUND!\n";
}

// ── Fix plain-text passwords ────────────────────────────────────────
if ($action === 'fix_passwords') {
    echo "\n=== FIXING PLAIN TEXT PASSWORDS ===\n";
    foreach ($users as $u) {
        $isHashed = (substr($u['password'], 0, 4) === '$2y$' || substr($u['password'], 0, 4) === '$2a$');
        if (!$isHashed) {
            $newHash = password_hash($u['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $newHash, $u['id']);
            if ($stmt->execute()) {
                echo "✓ Fixed password for: {$u['email']}\n";
            } else {
                echo "✗ Failed for: {$u['email']}\n";
            }
        } else {
            echo "→ Already hashed, skip: {$u['email']}\n";
        }
    }
}

// ── Create admin user ───────────────────────────────────────────────
if ($action === 'create_admin') {
    $adminEmail = $_GET['email'] ?? 'admin@school.com';
    $adminPass  = $_GET['pass']  ?? 'Admin@123';
    $adminName  = $_GET['name']  ?? 'Administrator';

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $adminEmail);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "\n=== UPDATE EXISTING USER TO ADMIN ===\n";
        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET role='admin', status='active', password=? WHERE email=?");
        $upd->bind_param("ss", $hash, $adminEmail);
        $upd->execute();
        echo "✓ Updated {$adminEmail} to admin role with new password: {$adminPass}\n";
    } else {
        echo "\n=== CREATE ADMIN USER ===\n";
        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $ins = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')");
        $ins->bind_param("sss", $adminName, $adminEmail, $hash);
        if ($ins->execute()) {
            echo "✓ Admin created!\n  Email: {$adminEmail}\n  Password: {$adminPass}\n";
        } else {
            echo "✗ Failed: " . $conn->error . "\n";
        }
    }
}

// ── Reset specific user's password ─────────────────────────────────
if ($action === 'reset_pass' && isset($_GET['email'], $_GET['pass'])) {
    $email   = $_GET['email'];
    $newPass = $_GET['pass'];
    $hash    = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt    = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $hash, $email);
    if ($stmt->execute() && $conn->affected_rows > 0) {
        echo "\n✓ Password reset for {$email} to: {$newPass}\n";
    } else {
        echo "\n✗ No user found with email: {$email}\n";
    }
}

echo "</pre><hr>";
echo "<b>Actions (click to run):</b><br><br>";
echo "<a href='?action=fix_passwords' style='background:#333;color:#0f0;padding:8px 16px;border-radius:5px;margin:4px;display:inline-block;text-decoration:none;'>🔧 Fix Plain-Text Passwords</a><br><br>";
echo "<a href='?action=create_admin&email=admin@school.com&pass=Admin@123' style='background:#333;color:#f90;padding:8px 16px;border-radius:5px;margin:4px;display:inline-block;text-decoration:none;'>👑 Create Admin (admin@school.com / Admin@123)</a><br><br>";
echo "<b>Reset specific password:</b> <code>?action=reset_pass&email=YOUR@EMAIL&pass=NEWPASSWORD</code><br><br>";
echo "<b style='color:red'>⚠ DELETE THIS FILE after use!</b>";
?>
