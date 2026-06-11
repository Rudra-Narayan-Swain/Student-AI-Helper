<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$includeChartJS = true;

// Questions per week (last 8 weeks)
$weeklyData = [];
for ($i = 7; $i >= 0; $i--) {
    $weekStart = date('Y-m-d', strtotime("-{$i} week monday"));
    $weekEnd = date('Y-m-d', strtotime("-{$i} week sunday"));
    $label = date('M j', strtotime($weekStart));
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ? AND created_at BETWEEN ? AND ?");
    $endDate = $weekEnd . ' 23:59:59';
    $stmt->bind_param("iss", $userId, $weekStart, $endDate);
    $stmt->execute();
    $weeklyData[] = ['label' => $label, 'count' => $stmt->get_result()->fetch_assoc()['count']];
}

// Quiz scores
$quizScores = [];
$qStmt = $conn->prepare("SELECT title, score, total_questions, completed_at FROM quizzes WHERE user_id = ? AND status = 'completed' ORDER BY completed_at DESC LIMIT 10");
$qStmt->bind_param("i", $userId);
$qStmt->execute();
$quizScores = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Subject distribution
$subjectDist = [];
$sStmt = $conn->prepare("SELECT s.name, COUNT(*) as count FROM questions q JOIN subjects s ON q.subject_id = s.id WHERE q.user_id = ? GROUP BY s.id ORDER BY count DESC LIMIT 8");
$sStmt->bind_param("i", $userId);
$sStmt->execute();
$subjectDist = $sStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$points = getUserPoints($userId);
$totalQuestions = array_sum(array_column($weeklyData, 'count'));
$totalQuizzes = count($quizScores);

$pageTitle = 'My Analytics - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-8"><i class="fas fa-chart-line text-blue-500 mr-2"></i>My Analytics</h2>

        <!-- Stats Row -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-xl p-4 text-center">
                <p class="text-3xl font-bold"><?php echo $totalQuestions; ?></p>
                <p class="text-blue-100 text-sm">Questions</p>
            </div>
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-xl p-4 text-center">
                <p class="text-3xl font-bold"><?php echo $totalQuizzes; ?></p>
                <p class="text-green-100 text-sm">Quizzes</p>
            </div>
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-xl p-4 text-center">
                <p class="text-3xl font-bold"><?php echo $points['points'] ?? 0; ?></p>
                <p class="text-purple-100 text-sm">Points</p>
            </div>
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-xl p-4 text-center">
                <p class="text-3xl font-bold"><?php echo $points['streak_days'] ?? 0; ?></p>
                <p class="text-orange-100 text-sm">Day Streak</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Questions per Week -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4">Questions Per Week</h3>
                <canvas id="weeklyChart"></canvas>
            </div>

            <!-- Subject Distribution -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4">Subject Distribution</h3>
                <canvas id="subjectChart"></canvas>
            </div>

            <!-- Quiz Scores -->
            <div class="bg-white rounded-2xl shadow-lg p-6 lg:col-span-2">
                <h3 class="font-bold text-gray-800 mb-4">Quiz Scores</h3>
                <?php if (count($quizScores) > 0): ?>
                <canvas id="quizChart"></canvas>
                <?php else: ?>
                <p class="text-gray-500 text-center py-8">No quiz data yet. Take a quiz to see your scores!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    // Weekly Chart
    new Chart(document.getElementById('weeklyChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($weeklyData, 'label')); ?>,
            datasets: [{
                label: 'Questions',
                data: <?php echo json_encode(array_column($weeklyData, 'count')); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.3, fill: true
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // Subject Chart
    var subjectColors = ['#667eea','#764ba2','#f093fb','#f5576c','#4facfe','#00f2fe','#43e97b','#fa709a'];
    new Chart(document.getElementById('subjectChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($subjectDist, 'name')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($subjectDist, 'count')); ?>,
                backgroundColor: subjectColors.slice(0, <?php echo count($subjectDist); ?>)
            }]
        },
        options: { responsive: true }
    });

    <?php if (count($quizScores) > 0): ?>
    // Quiz Chart
    new Chart(document.getElementById('quizChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_map(function($q) { return substr($q['title'], 0, 20); }, array_reverse($quizScores))); ?>,
            datasets: [{
                label: 'Score %',
                data: <?php echo json_encode(array_map(function($q) { return round($q['score']/$q['total_questions']*100); }, array_reverse($quizScores))); ?>,
                backgroundColor: <?php echo json_encode(array_map(function($q) { $p = $q['score']/$q['total_questions']*100; return $p >= 70 ? '#10b981' : ($p >= 40 ? '#f59e0b' : '#ef4444'); }, array_reverse($quizScores))); ?>
            }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } }
    });
    <?php endif; ?>
    </script>
</body>
</html>
