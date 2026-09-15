<?php
require_once 'includes/auth.php';

$db_connection_error = false;
try {
    require_once 'includes/db.php';
    require_once 'includes/functions.php';
} catch (Exception $e) {
    $db_connection_error = true;
    $db_error_message = $e->getMessage();
}

redirectIfLoggedIn();

$errors = [];

if (!$db_connection_error && $_SERVER['REQUEST_METHOD'] == 'POST') {
    // Use trim/filter for email (NOT htmlspecialchars - that corrupts the value for DB lookup)
    $email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    if (empty($email))    $errors[] = "Email is required";
    if (empty($password)) $errors[] = "Password is required";

    if (empty($errors)) {
        // Debug: Check if the query is prepared correctly
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
        if (!$stmt) {
            $errors[] = "Database error. Please try again. Error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            // Debug: Check how many rows were returned
            $num_rows = $result->num_rows;
            if ($num_rows == 1) {
                $user = $result->fetch_assoc();
                if ($user['status'] == 'blocked') {
                    $errors[] = "Your account has been blocked. Please contact administrator.";
                } elseif (password_verify($password, $user['password'])) {
                    // Set session data
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name']    = $user['name'];
                    $_SESSION['email']   = $user['email'];
                    $_SESSION['role']    = $user['role'];
                    $_SESSION['last_activity'] = time();

                    if ($remember) {
                        setcookie("user_email", $email, time() + (86400 * 30), "/");
                    }

                    // Log the action (ignore errors - don't let missing table block login)
                    try {
                        if (function_exists('logAction')) {
                            $role_label = $user['role'] == 'admin' ? 'Admin' : 'Student';
                            logAction($user['id'], 'login', $role_label . ' login from ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
                        }
                    } catch (Exception $logErr) {
                        // Log silently fails - don't block login
                    }

                    if ($user['role'] == 'admin') {
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: student/dashboard.php");
                    }
                    exit();
                } else {
                    // Debug: Wrong password
                    $errors[] = "Invalid email or password";
                }
            } else {
                // Debug: No user found with that email
                $errors[] = "Invalid email or password";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — AI Learning Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php $cssPath = 'assets/css/style.css'; ?>
    <link rel="stylesheet" href="<?php echo $cssPath; ?>">
</head>
<body>

<!-- Floating Orbs -->
<div class="auth-orb" style="width:400px;height:400px;top:-100px;left:-100px;animation-duration:10s;"></div>
<div class="auth-orb" style="width:300px;height:300px;bottom:-80px;right:-80px;background:radial-gradient(circle,rgba(6,182,212,0.15),transparent 70%);animation-duration:7s;animation-delay:-3s;"></div>
<div class="auth-orb" style="width:200px;height:200px;top:50%;right:10%;background:radial-gradient(circle,rgba(236,72,153,0.12),transparent 70%);animation-duration:9s;animation-delay:-5s;"></div>

<div class="auth-wrap">
    <div class="auth-card animate-slideUp">
        <!-- Logo -->
        <div class="auth-logo">
            <div class="auth-logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <h1>AI<span>Learn</span></h1>
        </div>

        <!-- Title -->
        <div class="auth-title">
            <h2>Welcome back! 👋</h2>
            <p>Sign in to continue your learning journey</p>
        </div>

        <!-- DB Error -->
        <?php if ($db_connection_error): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-triangle" style="margin-right:0.5rem;"></i>
            <strong>Database Error:</strong> Start MySQL in XAMPP, create the <code>student_ai_helper</code> database, and import <code>database.sql</code>.
        </div>
        <?php elseif (!empty($errors)): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle" style="margin-right:0.5rem;"></i>
            <?php echo implode('<br>', $errors); ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label class="form-label"><i class="fas fa-envelope"></i>Email Address</label>
                <div class="form-control-icon">
                    <i class="fas fa-envelope form-icon"></i>
                    <input type="email" name="email" id="email" class="form-control"
                        placeholder="your@email.com"
                        value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''); ?>"
                        required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label"><i class="fas fa-lock"></i>Password</label>
                <div class="form-control-icon">
                    <i class="fas fa-lock form-icon"></i>
                    <input type="password" name="password" id="password" class="form-control"
                        placeholder="Enter your password" required>
                    <i class="fas fa-eye form-icon-right" id="togglePass" onclick="togglePassword()"></i>
                </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
                <label class="form-check">
                    <input type="checkbox" name="remember" class="form-check-input" <?php echo isset($_COOKIE['user_email']) ? 'checked' : ''; ?>>
                    <span class="form-check-label">Remember me</span>
                </label>
                <a href="forgot_password.php" style="font-size:0.875rem;color:var(--neon-purple-lt);font-weight:600;">Forgot password?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>

        <div class="auth-divider"><span>or continue with</span></div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:0.5rem;">
            <button class="btn btn-outline" type="button">
                <i class="fab fa-google" style="color:#EA4335;margin-right:0.4rem;"></i> Google
            </button>
            <button class="btn btn-outline" type="button">
                <i class="fab fa-microsoft" style="color:#00A4EF;margin-right:0.4rem;"></i> Microsoft
            </button>
        </div>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const pw = document.getElementById('password');
    const icon = document.getElementById('togglePass');
    if (pw.type === 'password') { pw.type = 'text'; icon.className = 'fas fa-eye-slash form-icon-right'; }
    else { pw.type = 'password'; icon.className = 'fas fa-eye form-icon-right'; }
}

document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Signing in...';
    btn.disabled = true;
});
</script>
</body>
</html>