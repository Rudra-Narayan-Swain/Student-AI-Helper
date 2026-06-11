<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

// Helper function to get count with fallback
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

// Helper function to get query results with fallback
function getQueryResults($conn, $sql) {
    $result = $conn->query($sql);
    if ($result === false) {
        return [];
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch analytics data
$total_users = getTableCount($conn, 'users', "role = 'user'");
$total_questions = getTableCount($conn, 'questions');
$total_categories = getTableCount($conn, 'categories');
$total_subjects = getTableCount($conn, 'subjects');
$total_quizzes = getTableCount($conn, 'quizzes');
$total_discussions = getTableCount($conn, 'discussions');
$total_notes = getTableCount($conn, 'notes');
$total_flashcards = getTableCount($conn, 'flashcards');

// Questions per day (last 14 days)
$questionsPerDay = getQueryResults($conn, "SELECT DATE(created_at) as day, COUNT(*) as cnt FROM questions WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY DATE(created_at) ORDER BY day");

// Users registered per day (last 14 days)
$usersPerDay = getQueryResults($conn, "SELECT DATE(created_at) as day, COUNT(*) as cnt FROM users WHERE role='user' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY DATE(created_at) ORDER BY day");

// Questions per category
$questionsPerCategory = getQueryResults($conn, "SELECT c.name, COUNT(q.id) as cnt FROM categories c LEFT JOIN questions q ON q.category_id = c.id GROUP BY c.id, c.name ORDER BY cnt DESC");

// Top active users
$topUsers = getQueryResults($conn, "SELECT u.name, COUNT(q.id) as question_count, COALESCE(up.points, 0) as points FROM users u LEFT JOIN questions q ON q.user_id = u.id LEFT JOIN user_points up ON up.user_id = u.id WHERE u.role = 'user' GROUP BY u.id, u.name ORDER BY question_count DESC LIMIT 10");

// Recent questions
$recent_questions = getQueryResults($conn, "SELECT q.question_text, u.name as user_name, q.created_at FROM questions q JOIN users u ON q.user_id = u.id ORDER BY q.created_at DESC LIMIT 5");

// Quiz completion rate
$completedQuizzes = getTableCount($conn, 'quizzes', "status = 'completed'");
$quizCompletionRate = $total_quizzes > 0 ? round(($completedQuizzes / $total_quizzes) * 100) : 0;

$pageTitle = 'Analytics - Admin';
$includeChartJS = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-2"><i class="fas fa-chart-bar text-indigo-500 mr-2"></i>Analytics Dashboard</h2>
        <p class="text-gray-600 mb-8">Platform usage statistics and insights.</p>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-users text-blue-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_users; ?></p>
                <p class="text-xs text-gray-500">Users</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-question-circle text-green-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_questions; ?></p>
                <p class="text-xs text-gray-500">Questions</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-clipboard-check text-purple-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_quizzes; ?></p>
                <p class="text-xs text-gray-500">Quizzes</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-comments text-yellow-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_discussions; ?></p>
                <p class="text-xs text-gray-500">Discussions</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-tags text-indigo-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_categories; ?></p>
                <p class="text-xs text-gray-500">Categories</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-pink-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-book text-pink-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_subjects; ?></p>
                <p class="text-xs text-gray-500">Subjects</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-sticky-note text-orange-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_notes; ?></p>
                <p class="text-xs text-gray-500">Notes</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 text-center">
                <div class="w-10 h-10 bg-teal-100 rounded-full flex items-center justify-center mx-auto mb-2"><i class="fas fa-layer-group text-teal-500"></i></div>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_flashcards; ?></p>
                <p class="text-xs text-gray-500">Flashcards</p>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Questions per day line chart -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-chart-line text-blue-500 mr-2"></i>Questions (Last 14 Days)</h3>
                <canvas id="questionsChart" height="200"></canvas>
            </div>
            <!-- Users per day bar chart -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-chart-bar text-green-500 mr-2"></i>New Users (Last 14 Days)</h3>
                <canvas id="usersChart" height="200"></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Questions by category doughnut -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-chart-pie text-purple-500 mr-2"></i>Questions by Category</h3>
                <canvas id="categoryChart" height="200"></canvas>
            </div>
            <!-- Quiz completion + rate -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-percentage text-orange-500 mr-2"></i>Quiz Completion</h3>
                <div class="flex items-center justify-center mb-4">
                    <div class="text-center">
                        <p class="text-5xl font-bold text-indigo-600"><?php echo $quizCompletionRate; ?>%</p>
                        <p class="text-gray-500 mt-1">Completion Rate</p>
                        <p class="text-sm text-gray-400 mt-2"><?php echo $completedQuizzes; ?> of <?php echo $total_quizzes; ?> quizzes completed</p>
                    </div>
                </div>
                <canvas id="quizChart" height="120"></canvas>
            </div>
        </div>

        <!-- Top Users Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-8">
            <div class="p-6 border-b border-gray-200">
                <h3 class="font-bold text-gray-800"><i class="fas fa-trophy text-yellow-500 mr-2"></i>Top Active Users</h3>
            </div>
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Questions</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Points</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($topUsers as $i => $u): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 text-sm font-medium text-gray-800"><?php echo $i + 1; ?></td>
                        <td class="px-6 py-3 text-sm text-gray-700"><?php echo htmlspecialchars($u['name']); ?></td>
                        <td class="px-6 py-3 text-sm text-gray-600"><?php echo $u['question_count']; ?></td>
                        <td class="px-6 py-3 text-sm text-indigo-600 font-medium"><?php echo $u['points']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($topUsers)): ?>
                    <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No users yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Questions -->
        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-clock text-gray-500 mr-2"></i>Recent Questions</h3>
            <?php if (count($recent_questions) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($recent_questions as $q): ?>
                        <div class="border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                            <p class="text-sm text-gray-800"><?php echo htmlspecialchars(substr($q['question_text'], 0, 100)); ?></p>
                            <div class="flex justify-between mt-1 text-xs text-gray-500">
                                <span>By: <?php echo htmlspecialchars($q['user_name']); ?></span>
                                <span><?php echo date('M j, Y g:i A', strtotime($q['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500">No questions found.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
    // Questions per day line chart
    const qLabels = <?php echo json_encode(array_map(function($r) { return date('M j', strtotime($r['day'])); }, $questionsPerDay)); ?>;
    const qData = <?php echo json_encode(array_map(function($r) { return (int)$r['cnt']; }, $questionsPerDay)); ?>;
    new Chart(document.getElementById('questionsChart'), {
        type: 'line',
        data: {
            labels: qLabels,
            datasets: [{
                label: 'Questions',
                data: qData,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102,126,234,0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#667eea'
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });

    // Users per day bar chart
    const uLabels = <?php echo json_encode(array_map(function($r) { return date('M j', strtotime($r['day'])); }, $usersPerDay)); ?>;
    const uData = <?php echo json_encode(array_map(function($r) { return (int)$r['cnt']; }, $usersPerDay)); ?>;
    new Chart(document.getElementById('usersChart'), {
        type: 'bar',
        data: {
            labels: uLabels,
            datasets: [{
                label: 'New Users',
                data: uData,
                backgroundColor: 'rgba(16,185,129,0.6)',
                borderColor: '#10b981',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });

    // Category doughnut chart
    const catLabels = <?php echo json_encode(array_column($questionsPerCategory, 'name')); ?>;
    const catData = <?php echo json_encode(array_map('intval', array_column($questionsPerCategory, 'cnt'))); ?>;
    const catColors = ['#667eea','#764ba2','#f59e0b','#10b981','#ef4444','#6366f1','#ec4899','#14b8a6'];
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{
                data: catData,
                backgroundColor: catColors.slice(0, catLabels.length)
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Quiz completion bar
    new Chart(document.getElementById('quizChart'), {
        type: 'bar',
        data: {
            labels: ['Completed', 'In Progress'],
            datasets: [{
                data: [<?php echo $completedQuizzes; ?>, <?php echo $total_quizzes - $completedQuizzes; ?>],
                backgroundColor: ['rgba(102,126,234,0.7)', 'rgba(229,231,235,0.7)'],
                borderRadius: 6
            }]
        },
        options: { responsive: true, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
    </script>
</body>
</html>