<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
redirectIfLoggedIn();

$token = sanitizeInput($_GET['token'] ?? '');
$message = '';
$messageType = '';
$validToken = false;
$userEmail = '';

if (empty($token)) {
    header("Location: forgot_password.php");
    exit();
}

// Validate token
$stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $resetRecord = $result->fetch_assoc();
    $userEmail = $resetRecord['email'];
    $validToken = true;
} else {
    $message = 'This reset link is invalid or has expired. Please request a new one.';
    $messageType = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $messageType = 'error';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'Passwords do not match.';
        $messageType = 'error';
    } else {
        $hashedPassword = hashPassword($newPassword);

        // Update password
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $updateStmt->bind_param("ss", $hashedPassword, $userEmail);
        $updateStmt->execute();

        // Delete used token
        $delStmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $delStmt->bind_param("s", $token);
        $delStmt->execute();

        $message = 'Your password has been reset successfully! You can now login.';
        $messageType = 'success';
        $validToken = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AI Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .glass-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.4); }
        .input-field {
            border: 2px solid #e2e8f0;
            transition: border-color 0.3s ease;
        }
        .input-field:focus { border-color: #667eea; outline: none; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .strength-bar { height: 4px; border-radius: 2px; transition: all 0.3s ease; }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-md p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fas fa-key text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">Reset Password</h1>
            <?php if ($validToken): ?>
                <p class="text-gray-500 mt-2">Set a new password for <strong><?php echo htmlspecialchars($userEmail); ?></strong></p>
            <?php endif; ?>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'; ?>">
                <div class="flex items-center">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle text-green-500' : 'fa-exclamation-circle text-red-500'; ?> mr-3"></i>
                    <span><?php echo $message; ?></span>
                </div>
                <?php if ($messageType === 'success'): ?>
                    <div class="mt-3">
                        <a href="login.php" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 transition">
                            <i class="fas fa-sign-in-alt mr-2"></i> Go to Login
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($validToken): ?>
        <form method="POST" action="" id="resetForm">
            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    <i class="fas fa-lock mr-1 text-purple-500"></i> New Password
                </label>
                <div class="relative">
                    <input type="password" name="new_password" id="newPassword" required minlength="6"
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700 pr-12"
                           placeholder="Enter new password" oninput="checkStrength(this.value)">
                    <button type="button" onclick="togglePassword('newPassword')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-eye" id="eyeNew"></i>
                    </button>
                </div>
                <div class="mt-2">
                    <div class="flex gap-1">
                        <div class="strength-bar flex-1 bg-gray-200" id="s1"></div>
                        <div class="strength-bar flex-1 bg-gray-200" id="s2"></div>
                        <div class="strength-bar flex-1 bg-gray-200" id="s3"></div>
                        <div class="strength-bar flex-1 bg-gray-200" id="s4"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-1" id="strengthText">Minimum 6 characters</p>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    <i class="fas fa-lock mr-1 text-purple-500"></i> Confirm Password
                </label>
                <div class="relative">
                    <input type="password" name="confirm_password" id="confirmPassword" required
                           class="input-field w-full px-4 py-3 rounded-xl text-gray-700 pr-12"
                           placeholder="Confirm new password">
                    <button type="button" onclick="togglePassword('confirmPassword')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-eye" id="eyeConfirm"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary w-full text-white font-bold py-3 px-6 rounded-xl text-lg">
                <i class="fas fa-save mr-2"></i> Reset Password
            </button>
        </form>
        <?php elseif ($messageType !== 'success'): ?>
            <div class="text-center">
                <a href="forgot_password.php" class="inline-flex items-center px-6 py-3 bg-purple-600 text-white rounded-xl hover:bg-purple-700 transition font-medium">
                    <i class="fas fa-redo mr-2"></i> Request New Reset Link
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-6 text-center">
            <a href="login.php" class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back to Login
            </a>
        </div>
    </div>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            const eye = document.getElementById('eye' + (id === 'newPassword' ? 'New' : 'Confirm'));
            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkStrength(val) {
            const bars = ['s1','s2','s3','s4'];
            const text = document.getElementById('strengthText');
            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score++;

            const colors = ['bg-red-400','bg-orange-400','bg-yellow-400','bg-green-500'];
            const labels = ['Weak','Fair','Good','Strong'];
            bars.forEach((id, i) => {
                const el = document.getElementById(id);
                el.className = 'strength-bar flex-1 ' + (i < score ? colors[score-1] : 'bg-gray-200');
            });
            text.textContent = score > 0 ? labels[score-1] + ' password' : 'Minimum 6 characters';
        }
    </script>
</body>
</html>
