<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Fetch full user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name  = sanitizeInput($_POST['name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');

        if (empty($name)) {
            $message = 'Name cannot be empty.';
            $messageType = 'error';
        } else {
            $upd = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $upd->bind_param("ssi", $name, $phone, $user_id);
            $upd->execute();
            $_SESSION['name'] = $name;
            $user['name']  = $name;
            $user['phone'] = $phone;
            $message = 'Profile updated successfully!';
            $messageType = 'success';
        }
    } elseif ($action === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!verifyPassword($current, $user['password'])) {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        } elseif (strlen($newPass) < 6) {
            $message = 'New password must be at least 6 characters.';
            $messageType = 'error';
        } elseif ($newPass !== $confirm) {
            $message = 'New passwords do not match.';
            $messageType = 'error';
        } else {
            $hash = hashPassword($newPass);
            $upd  = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->bind_param("si", $hash, $user_id);
            $upd->execute();
            $message = 'Password changed successfully!';
            $messageType = 'success';
        }
    }
}

// Stats
$totalQ = $conn->prepare("SELECT COUNT(*) as c FROM questions WHERE user_id = ?");
$totalQ->bind_param("i", $user_id);
$totalQ->execute();
$totalQuestions = $totalQ->get_result()->fetch_assoc()['c'];

$catQ = $conn->prepare("SELECT COUNT(DISTINCT category_id) as c FROM questions WHERE user_id = ?");
$catQ->bind_param("i", $user_id);
$catQ->execute();
$categoriesUsed = $catQ->get_result()->fetch_assoc()['c'];

// Gamification data
$userPoints = getUserPoints($user_id);
$points = $userPoints['points'] ?? 0;
$level = $userPoints['level'] ?? 1;
$streak = $userPoints['streak_days'] ?? 0;
$badges = !empty($userPoints['badges']) ? json_decode($userPoints['badges'], true) : [];

$pageTitle = 'My Profile - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .tab-btn { transition: all 0.3s ease; border-bottom: 3px solid transparent; }
        .tab-btn.active { border-bottom-color: #667eea; color: #667eea; font-weight: 700; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .input-field { border: 2px solid #e2e8f0; transition: border-color 0.3s; }
        .input-field:focus { border-color: #667eea; outline: none; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); transition: all 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(102,126,234,0.4); }
        .avatar-ring { background: linear-gradient(135deg, #667eea, #764ba2); padding: 3px; border-radius: 50%; }
        .badge-item { transition: all 0.3s; }
        .badge-item:hover { transform: scale(1.1); }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Profile Header -->
        <div class="bg-white rounded-2xl shadow-lg p-8 mb-8 animate__animated animate__fadeInDown">
            <div class="flex flex-col md:flex-row items-center gap-6">
                <div class="avatar-ring">
                    <div class="w-24 h-24 bg-gradient-to-br from-blue-400 to-purple-600 rounded-full flex items-center justify-center">
                        <span class="text-white text-4xl font-bold"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                    </div>
                </div>
                <div class="text-center md:text-left flex-1">
                    <h2 class="text-3xl font-bold text-gray-800"><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="text-gray-500 mt-1"><i class="fas fa-envelope mr-2"></i><?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="text-gray-500 mt-1"><i class="fas fa-calendar mr-2"></i>Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                </div>
                <!-- Stats -->
                <div class="flex gap-6">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-blue-600"><?php echo $totalQuestions; ?></div>
                        <div class="text-sm text-gray-500">Questions</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-purple-600"><?php echo $categoriesUsed; ?></div>
                        <div class="text-sm text-gray-500">Categories</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gamification Card -->
        <div class="bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 rounded-2xl shadow-lg p-6 mb-8 text-white animate__animated animate__fadeInUp">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                <div>
                    <div class="text-3xl font-bold"><?php echo $points; ?></div>
                    <div class="text-indigo-100 text-sm"><i class="fas fa-star mr-1"></i>Points</div>
                </div>
                <div>
                    <div class="text-3xl font-bold"><?php echo $level; ?></div>
                    <div class="text-indigo-100 text-sm"><i class="fas fa-trophy mr-1"></i>Level</div>
                </div>
                <div>
                    <div class="text-3xl font-bold"><?php echo $streak; ?></div>
                    <div class="text-indigo-100 text-sm"><i class="fas fa-fire mr-1"></i>Day Streak</div>
                </div>
                <div>
                    <div class="text-3xl font-bold"><?php echo is_array($badges) ? count($badges) : 0; ?></div>
                    <div class="text-indigo-100 text-sm"><i class="fas fa-medal mr-1"></i>Badges</div>
                </div>
            </div>
            <?php if (!empty($badges) && is_array($badges)): ?>
            <div class="mt-4 pt-4 border-t border-white border-opacity-20">
                <p class="text-sm text-indigo-100 mb-2">Your Badges:</p>
                <div class="flex flex-wrap gap-2">
                    <?php
                    $badgeIcons = [
                        'first_question' => ['icon' => 'fa-question-circle', 'label' => 'First Question'],
                        'quiz_master' => ['icon' => 'fa-clipboard-check', 'label' => 'Quiz Master'],
                        'streak_7' => ['icon' => 'fa-fire', 'label' => '7 Day Streak'],
                        'streak_30' => ['icon' => 'fa-fire-alt', 'label' => '30 Day Streak'],
                        'note_taker' => ['icon' => 'fa-sticky-note', 'label' => 'Note Taker'],
                        'helper' => ['icon' => 'fa-hands-helping', 'label' => 'Community Helper'],
                        'level_5' => ['icon' => 'fa-crown', 'label' => 'Level 5'],
                        'level_10' => ['icon' => 'fa-gem', 'label' => 'Level 10'],
                    ];
                    foreach ($badges as $badge):
                        $info = $badgeIcons[$badge] ?? ['icon' => 'fa-medal', 'label' => ucfirst(str_replace('_', ' ', $badge))];
                    ?>
                    <span class="badge-item inline-flex items-center px-3 py-1 bg-white bg-opacity-20 rounded-full text-sm">
                        <i class="fas <?php echo $info['icon']; ?> mr-1"></i><?php echo $info['label']; ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'; ?> animate__animated animate__fadeIn">
                <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden animate__animated animate__fadeInUp">
            <div class="flex border-b border-gray-200">
                <button class="tab-btn active px-6 py-4 text-gray-600 hover:text-purple-600" onclick="showTab('profile')">
                    <i class="fas fa-user mr-2"></i>Edit Profile
                </button>
                <button class="tab-btn px-6 py-4 text-gray-600 hover:text-purple-600" onclick="showTab('password')">
                    <i class="fas fa-lock mr-2"></i>Change Password
                </button>
            </div>

            <!-- Edit Profile Tab -->
            <div id="tab-profile" class="tab-content active p-8">
                <h3 class="text-xl font-bold text-gray-800 mb-6">Personal Information</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="name" required
                                   class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                                   value="<?php echo htmlspecialchars($user['name']); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                            <input type="email" class="w-full px-4 py-3 rounded-xl text-gray-400 bg-gray-50 border-2 border-gray-200 cursor-not-allowed"
                                   value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <p class="text-xs text-gray-400 mt-1">Email cannot be changed</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" name="phone"
                                   class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                                   placeholder="Enter phone number"
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Account Status</label>
                            <div class="px-4 py-3 rounded-xl bg-green-50 border-2 border-green-200 text-green-700 font-medium">
                                <i class="fas fa-check-circle mr-2"></i>Active
                            </div>
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="btn-primary text-white font-bold py-3 px-8 rounded-xl">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Change Password Tab -->
            <div id="tab-password" class="tab-content p-8">
                <h3 class="text-xl font-bold text-gray-800 mb-6">Change Password</h3>
                <form method="POST" action="" class="max-w-md">
                    <input type="hidden" name="action" value="change_password">
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current Password</label>
                            <input type="password" name="current_password" required
                                   class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                                   placeholder="Enter current password">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                            <input type="password" name="new_password" required minlength="6"
                                   class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                                   placeholder="Minimum 6 characters">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password" required
                                   class="input-field w-full px-4 py-3 rounded-xl text-gray-700"
                                   placeholder="Repeat new password">
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="btn-primary text-white font-bold py-3 px-8 rounded-xl">
                            <i class="fas fa-key mr-2"></i>Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function showTab(name) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('tab-' + name).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>