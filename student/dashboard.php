<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Fetch user statistics
$user_id = $_SESSION['user_id'];
$total_questions_stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ?");
$total_questions_stmt->bind_param("i", $user_id);
$total_questions_stmt->execute();
$total_questions_result = $total_questions_stmt->get_result();
$total_questions = $total_questions_result->fetch_assoc()['count'];

// Fetch member since date
$user_stmt = $conn->prepare("SELECT created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$member_since = date('M Y', strtotime($user_data['created_at']));

$categories = getCategories();
$questions = getUserQuestions($_SESSION['user_id']);
$userPoints = getUserPoints($user_id);
$bookmarkCount = getBookmarkCount($user_id);
$challenge = getTodayChallenge();
$challengeAttempted = $challenge ? hasAttemptedChallenge($user_id, $challenge['id']) : false;
?>

<?php $pageTitle = 'Student Dashboard - AI Learning Platform'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .category-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }
        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .stats-card {
            transition: all 0.3s ease;
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .question-item {
            transition: all 0.2s ease;
        }
        .question-item:hover {
            background-color: #f8fafc;
            transform: translateX(5px);
        }
        .pulse {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            background-color: #e2e8f0;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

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
                    <p class="text-gray-600">Ready to learn something new today? Let's get started!</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Member since</p>
                    <p class="text-lg font-semibold"><?php echo $member_since; ?></p>
                    <a href="profile.php" class="text-sm text-blue-500 hover:text-blue-700"><i class="fas fa-edit mr-1"></i>Edit Profile</a>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="stats-card bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm">Questions Asked</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_questions; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-question-circle text-2xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-blue-100 text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>Keep going!</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="stats-card bg-gradient-to-br from-green-500 to-green-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm">Points / Level</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $userPoints['points'] ?? 0; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-trophy text-2xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-green-100 text-sm">
                            <i class="fas fa-star mr-1"></i>
                            <span>Level <?php echo $userPoints['level'] ?? 1; ?> | <i class="fas fa-fire"></i> <?php echo $userPoints['streak_days'] ?? 0; ?> day streak</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stats-card bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full -mt-16 -mr-16"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm">Bookmarks</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $bookmarkCount; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-purple-400 bg-opacity-30 rounded-full flex items-center justify-center">
                            <i class="fas fa-bookmark text-2xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-purple-100 text-sm">
                            <a href="bookmarks.php" class="text-purple-100 hover:text-white"><i class="fas fa-eye mr-1"></i>View saved</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Category Selection -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 animate__animated animate__fadeInLeft">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-2xl font-bold text-gray-800">Exam Categories</h3>
                        <span class="text-sm text-gray-500"><?php echo count($categories); ?> available</span>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($categories as $category): ?>
                            <div class="category-card p-6 rounded-xl shadow-md relative group">
                                <div class="flex items-center justify-between mb-4">
                                    <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($category['name']); ?></h4>
                                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-arrow-right text-blue-500"></i>
                                    </div>
                                </div>
                                <p class="text-gray-600 mb-4 text-sm">
                                    <?php 
                                    // Get subject count for this category
                                    $subject_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM subjects WHERE category_id = ?");
                                    $subject_count_stmt->bind_param("i", $category['id']);
                                    $subject_count_stmt->execute();
                                    $subject_count = $subject_count_stmt->get_result()->fetch_assoc()['count'];
                                    echo $subject_count . " subjects available";
                                    ?>
                                </p>
                                <a href="ask_question.php?category=<?php echo $category['id']; ?>" class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium">
                                    Start Learning
                                    <i class="fas fa-arrow-right ml-2 text-sm"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="animate__animated animate__fadeInRight">
                <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-2xl font-bold text-gray-800">Recent Questions</h3>
                        <span class="text-sm text-gray-500"><?php echo count($questions); ?> asked</span>
                    </div>
                    
                    <div class="space-y-4">
                        <?php if (count($questions) > 0): ?>
                            <?php foreach (array_slice($questions, 0, 5) as $question): ?>
                                <div class="question-item p-4 rounded-lg border border-gray-200 hover:border-blue-300">
                                    <div class="flex items-start">
                                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-question text-blue-500 text-sm"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">
                                                <?php echo htmlspecialchars(substr($question['question_text'], 0, 60)) . (strlen($question['question_text']) > 60 ? '...' : ''); ?>
                                            </p>
                                            <div class="flex items-center text-xs text-gray-500 mt-1">
                                                <span><?php echo htmlspecialchars($question['category_name']); ?></span>
                                                <span class="mx-2">•</span>
                                                <span><?php echo htmlspecialchars($question['subject_name']); ?></span>
                                                <span class="mx-2">•</span>
                                                <span><?php echo date('M j', strtotime($question['created_at'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <a href="view_answer.php?id=<?php echo $question['id']; ?>" class="text-xs inline-flex items-center px-3 py-1 bg-blue-50 text-blue-600 rounded-full hover:bg-blue-100 transition duration-200">
                                            <i class="fas fa-eye mr-1"></i>
                                            View Answer
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-inbox text-gray-300 text-3xl mb-3"></i>
                                <p class="text-gray-500">No questions asked yet</p>
                                <a href="ask_question.php" class="mt-4 inline-block text-blue-600 hover:text-blue-800 font-medium">
                                    Ask your first question
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($questions) > 0): ?>
                        <div class="mt-6 pt-4 border-t border-gray-200">
                            <a href="history.php" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                <i class="fas fa-history mr-2"></i>
                                View All Questions
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Daily Challenge -->
                <?php if ($challenge): ?>
                <div class="bg-gradient-to-br from-yellow-400 to-orange-500 rounded-2xl shadow-lg p-6 mt-8 text-white">
                    <h3 class="text-xl font-bold mb-2"><i class="fas fa-bolt mr-2"></i>Daily Challenge</h3>
                    <?php if ($challengeAttempted): ?>
                    <p class="text-yellow-100 text-sm mb-3">You've completed today's challenge!</p>
                    <a href="daily_challenge.php" class="inline-block bg-white text-orange-600 px-4 py-2 rounded-lg font-medium text-sm hover:bg-orange-50 transition">View Results</a>
                    <?php else: ?>
                    <p class="text-yellow-100 text-sm mb-3"><?php echo htmlspecialchars(substr($challenge['question_text'], 0, 60)); ?>...</p>
                    <a href="daily_challenge.php" class="inline-block bg-white text-orange-600 px-4 py-2 rounded-lg font-medium text-sm hover:bg-orange-50 transition">Take Challenge</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="ask_question.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-blue-50 rounded-lg transition duration-200">
                            <i class="fas fa-plus-circle text-blue-500 mr-3"></i>
                            <span>Ask New Question</span>
                        </a>
                        <a href="chat.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-indigo-50 rounded-lg transition duration-200">
                            <i class="fas fa-comments text-indigo-500 mr-3"></i>
                            <span>AI Chat</span>
                        </a>
                        <a href="quizzes.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-green-50 rounded-lg transition duration-200">
                            <i class="fas fa-clipboard-check text-green-500 mr-3"></i>
                            <span>Take a Quiz</span>
                        </a>
                        <a href="flashcards.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-purple-50 rounded-lg transition duration-200">
                            <i class="fas fa-layer-group text-purple-500 mr-3"></i>
                            <span>Study Flashcards</span>
                        </a>
                        <a href="study_planner.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-orange-50 rounded-lg transition duration-200">
                            <i class="fas fa-calendar-alt text-orange-500 mr-3"></i>
                            <span>Study Planner</span>
                        </a>
                        <a href="leaderboard.php" class="w-full flex items-center px-4 py-3 text-left text-gray-700 hover:bg-yellow-50 rounded-lg transition duration-200">
                            <i class="fas fa-trophy text-yellow-500 mr-3"></i>
                            <span>Leaderboard</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Add animation to cards on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    }
                });
            }, {
                threshold: 0.1
            });
            
            document.querySelectorAll('.category-card, .stats-card').forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>