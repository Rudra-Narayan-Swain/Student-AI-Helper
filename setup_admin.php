<?php
/**
 * Admin User Setup Script
 * 
 * Run this file ONCE to create an admin user.
 * DELETE this file after use for security!
 * 
 * Usage: Visit this file in your browser
 * e.g., http://localhost/Student-Ai-helper/setup_admin.php
 */

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$message = '';
$messageType = '';
$adminCreated = false;

// Check if admin already exists
$checkStmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    $message = '⚠️ An admin user already exists! Only one admin is allowed.';
    $messageType = 'warning';
} else {
    // Process form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $secretKey = $_POST['secret_key'] ?? '';
        
        // Validation
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Name is required';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        // Secret key validation (change this to your own key!)
        $expectedSecretKey = 'admin_setup_2024'; // CHANGE THIS KEY!
        if (empty($secretKey)) {
            $errors[] = 'Secret key is required';
        } elseif ($secretKey !== $expectedSecretKey) {
            $errors[] = 'Invalid secret key';
        }
        
        // Check if email already exists
        if (empty($errors)) {
            $emailCheckStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $emailCheckStmt->bind_param("s", $email);
            $emailCheckStmt->execute();
            $emailCheckResult = $emailCheckStmt->get_result();
            
            if ($emailCheckResult->num_rows > 0) {
                $errors[] = 'Email already registered';
            }
        }
        
        // Create admin if no errors
        if (empty($errors)) {
            $hashedPassword = hashPassword($password);
            $role = 'admin';
            $status = 'active';
            
            $insertStmt = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->bind_param("sssss", $name, $email, $hashedPassword, $role, $status);
            
            if ($insertStmt->execute()) {
                $adminCreated = true;
                $message = '✅ Admin user created successfully! You can now login.';
                $messageType = 'success';
                
                // Log the admin creation
                logAction(1, 'admin_created', 'Admin user created: ' . $email);
            } else {
                $errors[] = 'Failed to create admin user: ' . $conn->error;
            }
        }
        
        if (!empty($errors)) {
            $message = implode('<br>', $errors);
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - AI Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .glass-card {
            background: rgba(255,255,255,0.98);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }
        .input-field {
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        .input-field:focus { 
            border-color: #667eea; 
            outline: none; 
            box-shadow: 0 0 0 3px rgba(102,126,234,0.2); 
        }
    </style>
</head>
<body>
    <div class="w-full max-w-md p-8">
        <div class="glass-card p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-gradient-to-br from-red-500 to-orange-500 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-user-shield text-white text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800">Admin Setup</h1>
                <p class="text-gray-500 mt-2">Create your admin account</p>
            </div>

            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'; ?>">
                    <div class="flex items-center">
                        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                    <?php if ($messageType === 'success'): ?>
                        <div class="mt-4 text-center">
                            <a href="login.php" class="inline-flex items-center px-6 py-3 bg-green-600 text-white rounded-xl hover:bg-green-700 transition font-bold">
                                <i class="fas fa-sign-in-alt mr-2"></i> Go to Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$adminCreated && $messageType !== 'warning'): ?>
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-purple-500"></i> Admin Name
                    </label>
                    <input type="text" name="name" required
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                           placeholder="Enter admin name"
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-purple-500"></i> Admin Email
                    </label>
                    <input type="email" name="email" required
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                           placeholder="admin@example.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-purple-500"></i> Password
                    </label>
                    <input type="password" name="password" required minlength="8"
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                           placeholder="Minimum 8 characters">
                    <p class="text-xs text-gray-500 mt-1">Use a strong password</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-purple-500"></i> Confirm Password
                    </label>
                    <input type="password" name="confirm_password" required
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                           placeholder="Confirm password">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-key mr-1 text-red-500"></i> Secret Key
                    </label>
                    <input type="password" name="secret_key" required
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                           placeholder="Enter secret key">
                    <p class="text-xs text-red-500 mt-1">
                        <i class="fas fa-info-circle mr-1"></i> 
                        Default key: admin_setup_2024<br>
                        <strong>Change this in the code after first use!</strong>
                    </p>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-red-500 to-orange-500 text-white font-bold py-3 px-6 rounded-xl text-lg hover:shadow-lg transition">
                    <i class="fas fa-user-plus mr-2"></i> Create Admin Account
                </button>
            </form>
            <?php endif; ?>

            <!-- Security Notice -->
            <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                <p class="text-sm font-semibold text-yellow-800 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Security Notice
                </p>
                <ul class="text-xs text-yellow-700 space-y-1">
                    <li>• Delete this file after creating admin</li>
                    <li>• Change the secret key in the code</li>
                    <li>• Only one admin is allowed</li>
                </ul>
            </div>

            <div class="mt-4 text-center">
                <a href="login.php" class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
