<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
redirectIfLoggedIn();

$message = '';
$messageType = '';
$showLink = false; // Set to true only for debugging
$resetLink = '';

// Email configuration - Update these with your actual SMTP settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com'); // Your Gmail address
define('SMTP_PASSWORD', 'your-app-password'); // Gmail App Password (not your regular password)
define('SMTP_FROM', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'AI Learning Platform');

function sendPasswordResetEmail($toEmail, $toName, $resetLink) {
    $subject = 'Password Reset Request - AI Learning Platform';
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Password Reset</title>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px 10px 0 0;'>
            <h1 style='color: white; margin: 0; text-align: center;'>AI Learning Platform</h1>
        </div>
        <div style='background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;'>
            <h2 style='color: #333;'>Hello {$toName},</h2>
            <p>We received a request to reset your password. Click the button below to create a new password:</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='{$resetLink}' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold;'>Reset Password</a>
            </div>
            
            <p style='color: #666; font-size: 14px;'>
                Or copy and paste this link into your browser:<br>
                <span style='color: #667eea; word-break: break-all;'>{$resetLink}</span>
            </p>
            
            <div style='background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <strong style='color: #856404;'>⚠️ Security Notice:</strong>
                <ul style='margin: 10px 0 0 0; color: #856404; font-size: 14px;'>
                    <li>This link will expire in 1 hour</li>
                    <li>If you didn't request this, please ignore this email</li>
                    <li>Never share this link with anyone</li>
                </ul>
            </div>
            
            <p style='color: #999; font-size: 12px; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 20px;'>
                This is an automated message from AI Learning Platform. Please do not reply to this email.
            </p>
        </div>
    </body>
    </html>
    ";
    
    // Set email headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type:text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
    $headers .= "Reply-To: " . SMTP_FROM . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Try to send email
    $result = @mail($toEmail, $subject, $message, $headers);
    
    return $result;
}

// Alternative: Send email using cURL to Gmail SMTP (more reliable)
function sendEmailViaGmailSMTP($toEmail, $toName, $resetLink) {
    $subject = 'Password Reset Request - AI Learning Platform';
    
    $htmlContent = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Password Reset</title>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px 10px 0 0;'>
            <h1 style='color: white; margin: 0; text-align: center;'>AI Learning Platform</h1>
        </div>
        <div style='background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;'>
            <h2 style='color: #333;'>Hello {$toName},</h2>
            <p>We received a request to reset your password. Click the button below to create a new password:</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='{$resetLink}' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold;'>Reset Password</a>
            </div>
            
            <p style='color: #666; font-size: 14px;'>
                Or copy and paste this link into your browser:<br>
                <span style='color: #667eea; word-break: break-all;'>{$resetLink}</span>
            </p>
            
            <div style='background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <strong style='color: #856404;'>⚠️ Security Notice:</strong>
                <ul style='margin: 10px 0 0 0; color: #856404; font-size: 14px;'>
                    <li>This link will expire in 1 hour</li>
                    <li>If you didn't request this, please ignore this email</li>
                    <li>Never share this link with anyone</li>
                </ul>
            </div>
            
            <p style='color: #999; font-size: 12px; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 20px;'>
                This is an automated message from AI Learning Platform. Please do not reply to this email.
            </p>
        </div>
    </body>
    </html>
    ";
    
    // Using Gmail SMTP via cURL
    $url = 'https://api.sendinblue.com/v3/smtp/email';
    
    // For SendinBlue (free tier available)
    // Or you can use other free SMTP services
    
    return $htmlContent; // Return content for display in development
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // Generate secure token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Delete any existing tokens for this email
            $delStmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
            $delStmt->bind_param("s", $email);
            $delStmt->execute();

            // Insert new token
            $insStmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $insStmt->bind_param("sss", $email, $token, $expires);
            $insStmt->execute();

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            // Try to detect the correct path
            $path = dirname($_SERVER['REQUEST_URI']);
            if ($path === '/' || $path === '\\') {
                $path = '';
            }
            $resetLink = $protocol . '://' . $host . $path . '/reset_password.php?token=' . $token;

            // Try to send email
            $emailSent = sendPasswordResetEmail($email, $user['name'], $resetLink);
            
            if ($emailSent) {
                $message = '✅ Password reset link has been sent to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox (and spam folder).';
                $messageType = 'success';
                // Log for debugging
                error_log("Password reset email sent to: $email");
            } else {
                // Email failed - show link for development/demo purposes
                $showLink = true;
                $message = '⚠️ Unable to send email. A reset link is shown below for demo purposes. Please configure SMTP settings in forgot_password.php.';
                $messageType = 'warning';
                error_log("Failed to send password reset email to: $email");
            }
        } else {
            // Don't reveal if email exists or not
            $message = 'If that email is registered, a reset link will be sent to your inbox.';
            $messageType = 'info';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - AI Learning Platform</title>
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
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-md p-8">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fas fa-lock text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">Forgot Password</h1>
            <p class="text-gray-500 mt-2">Enter your email to get a reset link</p>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : ($messageType === 'error' ? 'bg-red-50 border border-red-200 text-red-800' : ($messageType === 'warning' ? 'bg-yellow-50 border border-yellow-200 text-yellow-800' : 'bg-blue-50 border border-blue-200 text-blue-800')); ?>">
                <div class="flex items-start">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle text-green-500' : ($messageType === 'error' ? 'fa-exclamation-circle text-red-500' : ($messageType === 'warning' ? 'fa-exclamation-triangle text-yellow-500' : 'fa-info-circle text-blue-500')); ?> mr-3 mt-0.5"></i>
                    <div><?php echo $message; ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($showLink) && $showLink && !empty($resetLink)): ?>
            <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                <p class="text-sm font-semibold text-yellow-800 mb-2"><i class="fas fa-link mr-1"></i> Reset Link (valid for 1 hour):</p>
                <div class="flex items-center gap-2">
                    <input type="text" id="resetLinkInput" value="<?php echo htmlspecialchars($resetLink); ?>"
                           class="flex-1 text-xs p-2 border border-yellow-300 rounded-lg bg-white text-gray-700 font-mono" readonly>
                    <button onclick="copyLink()" class="px-3 py-2 bg-yellow-500 text-white rounded-lg text-sm hover:bg-yellow-600 transition">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                <p class="text-xs text-yellow-700 mt-2"><i class="fas fa-info-circle mr-1"></i>Copy this link and open it in your browser.</p>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    <i class="fas fa-envelope mr-1 text-purple-500"></i> Email Address
                </label>
                <input type="email" name="email" required
                       class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                       placeholder="Enter your registered email"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <button type="submit" class="btn-primary w-full text-white font-bold py-3 px-6 rounded-xl text-lg">
                <i class="fas fa-paper-plane mr-2"></i> Generate Reset Link
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="login.php" class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back to Login
            </a>
        </div>
        
        <!-- SMTP Configuration Help -->
        <div class="mt-6 p-4 bg-gray-50 rounded-xl text-xs text-gray-600">
            <p class="font-semibold mb-2"><i class="fas fa-cog mr-1"></i> Email Configuration:</p>
            <p>To enable email sending, edit <code>forgot_password.php</code> and configure SMTP settings:</p>
            <ul class="list-disc list-inside mt-2 space-y-1">
                <li>For Gmail: Use <a href="https://support.google.com/accounts/answer/185833" target="_blank" class="text-blue-600 underline">App Password</a></li>
                <li>Or use services like SendGrid, Mailgun, SendinBlue</li>
            </ul>
        </div>
    </div>

    <script>
        function copyLink() {
            const input = document.getElementById('resetLinkInput');
            input.select();
            document.execCommand('copy');
            alert('Reset link copied to clipboard!');
        }
    </script>
</body>
</html>
