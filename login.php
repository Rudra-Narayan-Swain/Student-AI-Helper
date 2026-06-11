<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Attempt database connection
$db_connection_error = false;
try {
    require_once 'includes/db.php';
} catch (Exception $e) {
    $db_connection_error = true;
    $db_error_message = $e->getMessage();
}

redirectIfLoggedIn();

$errors = [];

// Only process form if database connection is working
if (!$db_connection_error && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    // Validation
    if (empty($email)) {
        $errors[] = "Email is required";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    }

    // Authenticate user if no errors
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] == 'blocked') {
                $errors[] = "Your account has been blocked. Please contact administrator.";
            } elseif (verifyPassword($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Set remember me cookie if checked
                if ($remember) {
                    setcookie("user_email", $email, time() + (86400 * 30), "/"); // 30 days
                }
                
                // Redirect based on role
                if ($user['role'] == 'admin') {
                    logAction($user['id'], 'login', 'Admin login from ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
                    header("Location: admin/dashboard.php");
                } else {
                    logAction($user['id'], 'login', 'Student login from ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
                    header("Location: student/dashboard.php");
                }
                exit();
            } else {
                $errors[] = "Invalid email or password";
            }
        } else {
            $errors[] = "Invalid email or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AI Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Animate.css for animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        .login-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        .input-field:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .social-btn {
            transition: all 0.3s ease;
        }
        .social-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .error-container {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .success-check {
            animation: bounce 1s ease-in-out;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
    </style>
</head>
<body class="login-bg">
    <!-- Floating shapes -->
    <div class="floating-shape w-64 h-64 bg-white top-10 left-10"></div>
    <div class="floating-shape w-48 h-48 bg-white bottom-20 right-10"></div>
    <div class="floating-shape w-32 h-32 bg-white top-1/3 right-1/4"></div>
    
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto">
            <div class="text-center mb-8 animate__animated animate__fadeInDown">
                <div class="flex items-center justify-center mb-4">
                    <i class="fas fa-robot text-blue-500 text-4xl mr-3"></i>
                    <h1 class="text-3xl font-bold text-white">AI<span class="text-blue-200">Learn</span></h1>
                </div>
                <p class="text-blue-100 text-lg">Sign in to your account</p>
            </div>
            
            <div class="login-card animate__animated animate__fadeInUp">
                <div class="p-8">
                    <h2 class="text-2xl font-bold text-center text-gray-800 mb-8">
                        <i class="fas fa-sign-in-alt text-blue-500 mr-2"></i>Welcome Back
                    </h2>
                    
                    <?php if ($db_connection_error): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded animate__animated animate__shakeX">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                                <div>
                                    <h3 class="font-bold text-red-800">Database Connection Error</h3>
                                    <p class="text-red-700 text-sm mt-1">Please follow the setup instructions to resolve this issue.</p>
                                </div>
                            </div>
                            <div class="mt-3 text-sm text-red-700">
                                <ol class="list-decimal list-inside space-y-1">
                                    <li>Start MySQL service in XAMPP Control Panel</li>
                                    <li>Create database 'student_ai_helper' and import database.sql</li>
                                    <li>Check database credentials in includes/db.php</li>
                                </ol>
                                <p class="mt-2">
                                    <a href="SETUP_INSTRUCTIONS.txt" class="text-blue-600 hover:text-blue-800 underline">View detailed setup instructions</a>
                                </p>
                            </div>
                        </div>
                    <?php elseif (!empty($errors)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded error-container">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                                <h3 class="font-bold text-red-800">Login Failed</h3>
                            </div>
                            <ul class="mt-2 text-red-700 text-sm space-y-1">
                                <?php foreach ($errors as $error): ?>
                                    <li class="flex items-start">
                                        <i class="fas fa-dot-circle text-red-400 mt-1 mr-2 text-xs"></i>
                                        <?php echo $error; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                                <i class="fas fa-envelope mr-2 text-blue-500"></i>Email Address
                            </label>
                            <div class="relative">
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''); ?>" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 input-field pl-12 transition duration-300"
                                    placeholder="Enter your email"
                                    required
                                >
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                                <i class="fas fa-lock mr-2 text-blue-500"></i>Password
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 input-field pl-12 transition duration-300"
                                    placeholder="Enter your password"
                                    required
                                >
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <button type="button" class="text-gray-400 hover:text-gray-600" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="togglePasswordIcon"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <input 
                                    id="remember" 
                                    name="remember" 
                                    type="checkbox" 
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    <?php echo isset($_COOKIE['user_email']) ? 'checked' : ''; ?>
                                >
                                <label for="remember" class="ml-2 block text-sm text-gray-700">
                                    Remember me
                                </label>
                            </div>
                            <div class="text-sm">
                                <a href="../forgot_password.php" class="font-medium text-blue-600 hover:text-blue-500 transition duration-300">
                                    Forgot password?
                                </a>
                            </div>
                        </div>
                        
                        <button 
                            type="submit" 
                            class="w-full btn-login text-white py-3 px-4 rounded-lg font-bold hover:shadow-lg transform transition duration-300 flex items-center justify-center"
                        >
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Sign In
                        </button>
                    </form>
                    
                    <div class="mt-6">
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-300"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-2 bg-white text-gray-500">
                                    Or continue with
                                </span>
                            </div>
                        </div>
                        
                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <button class="social-btn w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fab fa-google text-red-500"></i>
                                <span class="ml-2">Google</span>
                            </button>
                            <button class="social-btn w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fab fa-microsoft text-blue-500"></i>
                                <span class="ml-2">Microsoft</span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-8 text-center">
                        <p class="text-gray-600">
                            Don't have an account? 
                            <a href="register.php" class="font-medium text-blue-600 hover:text-blue-500 transition duration-300">
                                Register here
                            </a>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="mt-8 text-center text-blue-100 text-sm animate__animated animate__fadeInUp animate__delay-1s">
                <p>© 2025 AI Learning Platform. All rights reserved.</p>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePasswordIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
        
        // Add focus effects to inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.input-field');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.parentElement.classList.add('transform', 'scale-105');
                });
                input.addEventListener('blur', function() {
                    this.parentElement.parentElement.classList.remove('transform', 'scale-105');
                });
            });
        });
        
        // Form validation feedback
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                // Add shake animation to form
                this.classList.add('animate__animated', 'animate__shakeX');
                setTimeout(() => {
                    this.classList.remove('animate__animated', 'animate__shakeX');
                }, 1000);
            }
        });
    </script>
</body>
</html>