<?php
require_once 'includes/auth.php';

$db_connection_error = false;
try {
    require_once 'includes/db.php';
    require_once 'includes/functions.php';
} catch (Exception $e) { $db_connection_error = true; }

redirectIfLoggedIn();

$errors = []; $success = false;

if (!$db_connection_error && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = sanitizeInput($_POST['name']);
    $email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $phone    = sanitizeInput($_POST['phone'] ?? '');

    if (empty($name))     $errors[] = "Full name is required";
    if (empty($email))    $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($password)) $errors[] = "Password is required";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm) $errors[] = "Passwords do not match";

    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "This email is already registered";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
            $stmt->bind_param("ssss", $name, $email, $phone, $hash);
            if ($stmt->execute()) {
                $userId = $conn->insert_id;
                try { if (function_exists('logAction')) logAction($userId, 'register', 'New student registered'); } catch (Exception $e) {}
                $_SESSION['user_id'] = $userId;
                $_SESSION['name']    = $name;
                $_SESSION['email']   = $email;
                $_SESSION['role']    = 'user';
                $_SESSION['last_activity'] = time();
                header("Location: student/dashboard.php");
                exit();
            } else {
                $errors[] = "Registration failed. Please try again.";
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
    <title>Register — AI Learning Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Orbs -->
<div class="auth-orb" style="width:450px;height:450px;top:-120px;right:-100px;background:radial-gradient(circle,rgba(6,182,212,0.18),transparent 70%);animation-duration:9s;"></div>
<div class="auth-orb" style="width:300px;height:300px;bottom:-60px;left:-60px;animation-duration:7s;animation-delay:-2s;"></div>
<div class="auth-orb" style="width:180px;height:180px;top:40%;left:5%;background:radial-gradient(circle,rgba(236,72,153,0.12),transparent 70%);animation-duration:11s;animation-delay:-4s;"></div>

<div class="auth-wrap" style="padding:3rem 1rem;">
    <div class="auth-card animate-slideUp" style="max-width:480px;">
        <div class="auth-logo">
            <div class="auth-logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <h1>AI<span>Learn</span></h1>
        </div>
        <div class="auth-title">
            <h2>Create your account 🚀</h2>
            <p>Join thousands of students learning smarter</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle" style="margin-right:0.5rem;"></i>
            <?php echo implode('<br>', $errors); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="" id="regForm">
            <div class="form-group">
                <label class="form-label"><i class="fas fa-user"></i>Full Name</label>
                <div class="form-control-icon">
                    <i class="fas fa-user form-icon"></i>
                    <input type="text" name="name" class="form-control" placeholder="Your full name"
                        value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label"><i class="fas fa-envelope"></i>Email Address</label>
                <div class="form-control-icon">
                    <i class="fas fa-envelope form-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="your@email.com"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label"><i class="fas fa-phone"></i>Phone (optional)</label>
                <div class="form-control-icon">
                    <i class="fas fa-phone form-icon"></i>
                    <input type="tel" name="phone" class="form-control" placeholder="+91 9999999999"
                        value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-lock"></i>Password</label>
                    <div class="form-control-icon">
                        <i class="fas fa-lock form-icon"></i>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 characters" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-lock"></i>Confirm</label>
                    <div class="form-control-icon">
                        <i class="fas fa-check-circle form-icon"></i>
                        <input type="password" name="confirm_password" id="confirm" class="form-control" placeholder="Re-enter password" required>
                    </div>
                </div>
            </div>

            <!-- Password strength -->
            <div class="form-group" style="margin-top:-0.5rem;">
                <div class="progress" style="margin-bottom:0.4rem;"><div class="progress-bar progress-glow" id="strengthBar" style="width:0%;background:var(--grad-pink);"></div></div>
                <div id="strengthText" style="font-size:0.75rem;color:var(--text-muted);"></div>
            </div>

            <button type="submit" class="btn btn-cyan btn-full btn-lg" id="regBtn">
                <i class="fas fa-rocket"></i> Create Account
            </button>
        </form>

        <div class="auth-footer" style="margin-top:1.25rem;">
            Already have an account? <a href="login.php">Sign in here</a>
        </div>
    </div>
</div>

<script>
const pw = document.getElementById('password');
const bar = document.getElementById('strengthBar');
const txt = document.getElementById('strengthText');
pw.addEventListener('input', function() {
    const v = pw.value;
    let score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const labels = ['','Weak','Fair','Good','Strong','Very Strong'];
    const colors = ['','var(--grad-pink)','var(--grad-orange)','var(--grad-yellow)','var(--grad-green)','var(--grad-cyan)'];
    bar.style.width = (score * 20) + '%';
    bar.style.background = colors[score] || 'var(--grad-pink)';
    txt.textContent = score > 0 ? 'Password strength: ' + labels[score] : '';
});

const confirm = document.getElementById('confirm');
confirm.addEventListener('input', function() {
    confirm.style.borderColor = (confirm.value === pw.value) ? 'var(--neon-green)' : 'var(--neon-pink)';
});

document.getElementById('regForm').addEventListener('submit', function() {
    const btn = document.getElementById('regBtn');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Creating account...';
    btn.disabled = true;
});
</script>
</body>
</html>