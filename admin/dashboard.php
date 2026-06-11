<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

// Fetch dashboard statistics (with fallback to 0 if table doesn't exist)
function getTableCount($conn, $table, $condition = '') {
    $sql = "SELECT COUNT(*) as c FROM " . $table;
    if (!empty($condition)) {
        $sql .= " WHERE " . $condition;
    }
    $result = $conn->query($sql);
    if ($result === false) {
        return 0;
    }
    return $result->fetch_assoc()['c'];
}

$total_users = getTableCount($conn, 'users', "role = 'user'");
$total_questions = getTableCount($conn, 'questions');
$total_categories = getTableCount($conn, 'categories');
$total_quizzes = getTableCount($conn, 'quizzes');
$total_discussions = getTableCount($conn, 'discussions');
$total_challenges = getTableCount($conn, 'daily_challenges');

$recent_questions_result = $conn->query("SELECT q.id, q.question_text, u.name as user_name, q.created_at FROM questions q JOIN users u ON q.user_id = u.id ORDER BY q.created_at DESC LIMIT 5");
$recent_questions = ($recent_questions_result !== false) ? $recent_questions_result->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Admin Dashboard - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .stats-card {
            transition: all 0.3s ease;
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .menu-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .menu-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .menu-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        .menu-card:hover::before {
            transform: scaleX(1);
        }
        .recent-activity-item {
            transition: all 0.2s ease;
        }
        .recent-activity-item:hover {
            background-color: #f8fafc;
            transform: translateX(5px);
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <!-- Breadcrumb -->
    <div class="container mx-auto px-4 py-4">
        <nav class="text-sm text-gray-600">
            <ol class="list-none p-0 inline-flex">
                <li class="flex items-center">
                    <a href="#" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-home mr-1"></i>Home
                    </a>
                    <span class="mx-2">/</span>
                </li>
                <li class="flex items-center">
                    <span class="text-gray-500">Dashboard</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-6">
        <!-- Welcome Section -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 animate__animated animate__fadeInDown">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                    <p class="text-gray-600">Here's what's happening with your platform today.</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Last login</p>
                    <p class="text-lg font-semibold"><?php echo date('M j, Y g:i A'); ?></p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stats-card bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm">Total Users</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_users; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-users text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stats-card bg-gradient-to-br from-green-500 to-green-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm">Questions</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_questions; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-question-circle text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stats-card bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm">Quizzes Taken</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_quizzes; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-purple-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-clipboard-check text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stats-card bg-gradient-to-br from-yellow-500 to-orange-500 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-yellow-100 text-sm">Discussions</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_discussions; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-comments text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Admin Menu -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 animate__animated animate__fadeInLeft">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-2xl font-bold text-gray-800">Admin Management</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-users text-blue-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">User Management</h4>
                            <p class="text-gray-600 mb-4 text-sm">Manage registered users and their permissions.</p>
                            <a href="manage_users.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium">
                                Manage Users <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-robot text-purple-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">AI Settings</h4>
                            <p class="text-gray-600 mb-4 text-sm">Configure AI model settings and API keys.</p>
                            <a href="ai_settings.php" class="inline-flex items-center text-purple-600 hover:text-purple-800 font-medium">
                                AI Settings <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-vial text-indigo-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Test AI Connection</h4>
                            <p class="text-gray-600 mb-4 text-sm">Test the AI connection with sample prompts.</p>
                            <a href="test_ai.php" class="inline-flex items-center text-indigo-600 hover:text-indigo-800 font-medium">
                                Test AI <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-pink-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-film text-pink-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Animation Settings</h4>
                            <p class="text-gray-600 mb-4 text-sm">Manage animation tools and templates.</p>
                            <a href="animation_settings.php" class="inline-flex items-center text-pink-600 hover:text-pink-800 font-medium">
                                Animation Settings <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-question-circle text-green-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Questions</h4>
                            <p class="text-gray-600 mb-4 text-sm">View all questions asked by users.</p>
                            <a href="questions.php" class="inline-flex items-center text-green-600 hover:text-green-800 font-medium">
                                View Questions <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-tags text-yellow-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Categories</h4>
                            <p class="text-gray-600 mb-4 text-sm">Manage exam categories and subjects.</p>
                            <a href="categories.php" class="inline-flex items-center text-yellow-600 hover:text-yellow-800 font-medium">
                                Manage Categories <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-bolt text-orange-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Daily Challenges</h4>
                            <p class="text-gray-600 mb-4 text-sm">Create and manage daily challenge questions.</p>
                            <a href="daily_challenges.php" class="inline-flex items-center text-orange-600 hover:text-orange-800 font-medium">
                                Manage Challenges <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-teal-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-comments text-teal-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Discussions</h4>
                            <p class="text-gray-600 mb-4 text-sm">Moderate forum discussions and replies.</p>
                            <a href="discussions.php" class="inline-flex items-center text-teal-600 hover:text-teal-800 font-medium">
                                Moderate Forum <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-chart-bar text-indigo-500 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">Analytics</h4>
                            <p class="text-gray-600 mb-4 text-sm">View platform usage statistics and charts.</p>
                            <a href="analytics.php" class="inline-flex items-center text-indigo-600 hover:text-indigo-800 font-medium">
                                View Analytics <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>

                        <div class="menu-card bg-white p-6 rounded-xl shadow-md relative group">
                            <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center mb-4">
                                <i class="fas fa-clipboard-list text-gray-600 text-xl"></i>
                            </div>
                            <h4 class="text-xl font-bold text-gray-800 mb-2">System Logs</h4>
                            <p class="text-gray-600 mb-4 text-sm">View all system events and audit trail.</p>
                            <a href="system_logs.php" class="inline-flex items-center text-gray-600 hover:text-gray-800 font-medium">
                                View Logs <i class="fas fa-arrow-right ml-2 text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="animate__animated animate__fadeInRight">
                <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-2xl font-bold text-gray-800">Recent Activity</h3>
                        <span class="text-sm text-gray-500"><?php echo count($recent_questions); ?> new</span>
                    </div>

                    <div class="space-y-4">
                        <?php if (count($recent_questions) > 0): ?>
                            <?php foreach ($recent_questions as $question): ?>
                                <div class="recent-activity-item p-4 rounded-lg border border-gray-200 hover:border-blue-300">
                                    <div class="flex items-start">
                                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-question text-blue-500 text-sm"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">
                                                <?php echo htmlspecialchars(substr($question['question_text'], 0, 60)) . (strlen($question['question_text']) > 60 ? '...' : ''); ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                by <?php echo htmlspecialchars($question['user_name']); ?> &bull;
                                                <?php echo date('M j', strtotime($question['created_at'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-inbox text-gray-300 text-3xl mb-3"></i>
                                <p class="text-gray-500">No recent activity</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-200">
                        <a href="questions.php" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                            <i class="fas fa-eye mr-2"></i>View All Questions
                        </a>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="manage_users.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-blue-50 rounded-lg transition duration-200">
                            <i class="fas fa-user-plus text-blue-500 mr-3"></i>
                            <span>Manage Users</span>
                        </a>
                        <a href="daily_challenges.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-orange-50 rounded-lg transition duration-200">
                            <i class="fas fa-bolt text-orange-500 mr-3"></i>
                            <span>Daily Challenges</span>
                        </a>
                        <a href="discussions.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-teal-50 rounded-lg transition duration-200">
                            <i class="fas fa-comments text-teal-500 mr-3"></i>
                            <span>Moderate Discussions</span>
                        </a>
                        <a href="ai_settings.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-purple-50 rounded-lg transition duration-200">
                            <i class="fas fa-cog text-purple-500 mr-3"></i>
                            <span>AI Settings</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.menu-card, .stats-card').forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>