<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$includeChartJS = true;

// Get selected time period
$timePeriod = isset($_GET['period']) ? $_GET['period'] : 'week';

// Get questions data based on time period
$chartLabels = [];
$questionData = [];

switch($timePeriod) {
    case 'day':
        // Last 7 days
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $label = date('M j', strtotime($date));
            
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ? AND DATE(created_at) = ?");
            $stmt->bind_param("is", $userId, $date);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            $chartLabels[] = $label;
            $questionData[] = $count;
        }
        break;
        
    case 'month':
        // Last 12 months
        for ($i = 11; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-{$i} month"));
            $monthEnd = date('Y-m-t', strtotime("-{$i} month"));
            $label = date('M Y', strtotime($monthStart));
            
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ? AND created_at BETWEEN ? AND ?");
            $endDate = $monthEnd . ' 23:59:59';
            $stmt->bind_param("iss", $userId, $monthStart, $endDate);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            $chartLabels[] = $label;
            $questionData[] = $count;
        }
        break;
        
    case 'year':
        // Last 5 years
        for ($i = 4; $i >= 0; $i--) {
            $year = date('Y', strtotime("-{$i} year"));
            $label = $year;
            
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ? AND YEAR(created_at) = ?");
            $stmt->bind_param("ii", $userId, $year);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            $chartLabels[] = $label;
            $questionData[] = $count;
        }
        break;
        
    case 'week':
    default:
        // Questions per week (last 8 weeks)
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = date('Y-m-d', strtotime("-{$i} week monday"));
            $weekEnd = date('Y-m-d', strtotime("-{$i} week sunday"));
            $label = date('M j', strtotime($weekStart));
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ? AND created_at BETWEEN ? AND ?");
            $endDate = $weekEnd . ' 23:59:59';
            $stmt->bind_param("iss", $userId, $weekStart, $endDate);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            $chartLabels[] = $label;
            $questionData[] = $count;
        }
        break;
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

// Get additional stats
$points = getUserPoints($userId);
$totalQuestions = array_sum($questionData);
$totalQuizzes = count($quizScores);

// Calculate quiz averages
$avgScore = 0;
$totalScore = 0;
$completedQuizzes = count($quizScores);
if($completedQuizzes > 0) {
    foreach($quizScores as $quiz) {
        $totalScore += ($quiz['score'] / $quiz['total_questions']) * 100;
    }
    $avgScore = $totalScore / $completedQuizzes;
}

// Recent activity
$recentActivity = [];
$actStmt = $conn->prepare("SELECT q.question_text, q.created_at, s.name as subject_name FROM questions q LEFT JOIN subjects s ON q.subject_id = s.id WHERE q.user_id = ? ORDER BY q.created_at DESC LIMIT 5");
$actStmt->bind_param("i", $userId);
$actStmt->execute();
$recentActivity = $actStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Quiz completion rate
$quizCompletion = [];
$qcStmt = $conn->prepare("SELECT status, COUNT(*) as count FROM quizzes WHERE user_id = ? GROUP BY status");
$qcStmt->bind_param("i", $userId);
$qcStmt->execute();
$quizResults = $qcStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$completed = 0;
$pending = 0;
foreach($quizResults as $result) {
    if($result['status'] == 'completed') {
        $completed = $result['count'];
    } else {
        $pending = $result['count'];
    }
}
$completionRate = ($completed + $pending > 0) ? round(($completed / ($completed + $pending)) * 100, 1) : 0;

// Calculate growth percentage for questions
$prevPeriodData = [];
$currPeriodData = [];
$growthPercentage = 0;

switch($timePeriod) {
    case 'day':
        // Compare last 3 days vs previous 3 days
        $currPeriodData = array_slice($questionData, -3);
        $prevPeriodData = array_slice($questionData, -6, 3);
        break;
    case 'week':
        // Compare last 4 weeks vs previous 4 weeks
        $currPeriodData = array_slice($questionData, -4);
        $prevPeriodData = array_slice($questionData, -8, 4);
        break;
    case 'month':
        // Compare last 6 months vs previous 6 months
        $currPeriodData = array_slice($questionData, -6);
        $prevPeriodData = array_slice($questionData, -12, 6);
        break;
    case 'year':
        // Compare last 2 years vs previous 2 years
        $currPeriodData = array_slice($questionData, -2);
        $prevPeriodData = array_slice($questionData, -4, 2);
        break;
}

$currAvg = count($currPeriodData) > 0 ? array_sum($currPeriodData) / count($currPeriodData) : 0;
$prevAvg = count($prevPeriodData) > 0 ? array_sum($prevPeriodData) / count($prevPeriodData) : 0;

if($prevAvg != 0) {
    $growthPercentage = round((($currAvg - $prevAvg) / $prevAvg) * 100, 1);
} else if($currAvg > 0 && $prevAvg == 0) {
    $growthPercentage = 100;
}

$pageTitle = 'My Analytics - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .main-content {
            padding: 2rem;
            backdrop-filter: blur(10px);
            background: rgba(10, 10, 10, 0.3);
            border-radius: 20px;
            margin: 1rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
            color: white;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(45deg, #ffffff, #f0f0f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .time-period-selector {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin: 2rem 0;
            flex-wrap: wrap;
        }
        
        .period-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .period-btn:hover {
            background: rgba(102, 126, 234, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .period-btn.active {
            background: linear-gradient(45deg, #667eea, #764ba2);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(30, 30, 30, 0.8);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(102, 126, 234, 0.5);
        }
        
        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1rem;
            color: #a0aec0;
            margin-bottom: 1rem;
        }
        
        .stat-growth {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .growth-up {
            background: linear-gradient(45deg, #10b981, #059669);
            color: white;
        }
        
        .growth-down {
            background: linear-gradient(45deg, #ef4444, #dc2626);
            color: white;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(600px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: rgba(30, 30, 30, 0.8);
            border-radius: 20px;
            padding: 2rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .chart-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(102, 126, 234, 0.3);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .chart-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
        }
        
        .chart-subtitle {
            font-size: 0.9rem;
            color: #a0aec0;
        }
        
        .chart-container {
            height: 350px;
            position: relative;
        }
        
        .activity-card {
            background: rgba(30, 30, 30, 0.8);
            border-radius: 20px;
            padding: 2rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 2rem;
        }
        
        .activity-header {
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .activity-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .activity-table th {
            background: rgba(50, 50, 50, 0.8);
            padding: 1rem;
            text-align: left;
            color: #ffffff;
            font-weight: 600;
            border-bottom: 2px solid rgba(102, 126, 234, 0.3);
        }
        
        .activity-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #e2e8f0;
        }
        
        .activity-table tr:hover {
            background: rgba(102, 126, 234, 0.1);
        }
        
        .subject-tag {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #a0aec0;
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .footer {
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            padding: 2rem;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2rem;
            }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4); }
            70% { box-shadow: 0 0 0 20px rgba(102, 126, 234, 0); }
            100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
        }
        
        .bounce {
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-20px);}
            60% {transform: translateY(-10px);}
        }
        
        .glow {
            animation: glow 2s ease-in-out infinite alternate;
        }
        
        @keyframes glow {
            from {box-shadow: 0 0 20px rgba(102, 126, 234, 0.5);}
            to {box-shadow: 0 0 30px rgba(102, 126, 234, 0.8);}
        }
        
        /* Animated background elements */
        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        .bg-circle {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
            animation: float 15s infinite linear;
        }
        
        .circle-1 {
            width: 300px;
            height: 300px;
            top: 10%;
            left: 10%;
            animation-duration: 20s;
        }
        
        .circle-2 {
            width: 200px;
            height: 200px;
            top: 60%;
            left: 80%;
            animation-duration: 25s;
        }
        
        .circle-3 {
            width: 150px;
            height: 150px;
            top: 30%;
            left: 70%;
            animation-duration: 18s;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(20px, 20px) rotate(90deg); }
            50% { transform: translate(0, 40px) rotate(180deg); }
            75% { transform: translate(-20px, 20px) rotate(270deg); }
            100% { transform: translate(0, 0) rotate(360deg); }
        }
        
        /* Dynamic text effects */
        .dynamic-text {
            animation: textGlow 3s ease-in-out infinite alternate;
        }
        
        @keyframes textGlow {
            from { text-shadow: 0 0 5px rgba(102, 126, 234, 0.5); }
            to { text-shadow: 0 0 20px rgba(102, 126, 234, 0.8); }
        }
    </style>
</head>
<body>
    <!-- Animated background elements -->
    <div class="animated-bg">
        <div class="bg-circle circle-1"></div>
        <div class="bg-circle circle-2"></div>
        <div class="bg-circle circle-3"></div>
    </div>

    <?php include '../includes/student_nav.php'; ?>

    <div class="container">
        <div class="main-content">
            <div class="header">
                <h1 class="dynamic-text"><i class="fas fa-chart-pie bounce"></i> Learning Analytics Dashboard</h1>
                <p>Track your academic progress and achievements in real-time</p>
            </div>

            <div class="time-period-selector">
                <button class="period-btn <?php echo $timePeriod === 'day' ? 'active' : ''; ?>" onclick="changeTimePeriod('day')">
                    <i class="fas fa-calendar-day"></i> Daily
                </button>
                <button class="period-btn <?php echo $timePeriod === 'week' ? 'active' : ''; ?>" onclick="changeTimePeriod('week')">
                    <i class="fas fa-calendar-week"></i> Weekly
                </button>
                <button class="period-btn <?php echo $timePeriod === 'month' ? 'active' : ''; ?>" onclick="changeTimePeriod('month')">
                    <i class="fas fa-calendar-alt"></i> Monthly
                </button>
                <button class="period-btn <?php echo $timePeriod === 'year' ? 'active' : ''; ?>" onclick="changeTimePeriod('year')">
                    <i class="fas fa-calendar"></i> Yearly
                </button>
            </div>

            <div class="stats-grid">
                <div class="stat-card pulse">
                    <div class="stat-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalQuestions; ?></div>
                    <div class="stat-label">Questions Asked</div>
                    <div class="stat-growth <?php echo $growthPercentage >= 0 ? 'growth-up' : 'growth-down'; ?>">
                        <i class="fas fa-arrow-<?php echo $growthPercentage >= 0 ? 'up' : 'down'; ?>"></i>
                        <?php echo abs($growthPercentage); ?>%
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalQuizzes; ?></div>
                    <div class="stat-label">Quizzes Taken</div>
                    <div class="stat-growth growth-up">
                        <i class="fas fa-trophy"></i> Active
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-value"><?php echo $points['points'] ?? 0; ?></div>
                    <div class="stat-label">Total Points</div>
                    <div class="stat-growth growth-up">
                        <i class="fas fa-star"></i> Level <?php echo $points['level'] ?? 1; ?>
                    </div>
                </div>

                <div class="stat-card glow">
                    <div class="stat-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="stat-value"><?php echo $points['streak_days'] ?? 0; ?></div>
                    <div class="stat-label">Day Streak</div>
                    <div class="stat-growth growth-up">
                        <i class="fas fa-fire"></i> Hot!
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">Questions Per <?php 
                                switch($timePeriod) {
                                    case 'day': echo 'Day'; break;
                                    case 'week': echo 'Week'; break;
                                    case 'month': echo 'Month'; break;
                                    case 'year': echo 'Year'; break;
                                    default: echo 'Week';
                                }
                            ?></div>
                            <div class="chart-subtitle"><?php echo ucfirst($timePeriod); ?> View</div>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="questionsChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">Subject Distribution</div>
                            <div class="chart-subtitle">Your study focus areas</div>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="subjectsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <div>
                        <div class="chart-title">Quiz Performance</div>
                        <div class="chart-subtitle">Your recent quiz results</div>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="quizChart"></canvas>
                </div>
            </div>

            <div class="activity-card">
                <div class="activity-header">
                    <i class="fas fa-history"></i> Recent Activity
                </div>
                <?php if (!empty($recentActivity)): ?>
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Subject</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentActivity as $activity): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(substr($activity['question_text'], 0, 60)) . (strlen($activity['question_text']) > 60 ? '...' : ''); ?></td>
                            <td><span class="subject-tag"><?php echo htmlspecialchars($activity['subject_name'] ?? 'N/A'); ?></span></td>
                            <td><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-comment-slash"></i>
                    </div>
                    <h3>No Recent Activity</h3>
                    <p>Start asking questions to see your learning journey here!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer">
            <p>Your Learning Analytics Dashboard • Updated in Real-Time</p>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
    function changeTimePeriod(period) {
        window.location.href = '?period=' + period;
    }

    // Initialize charts with enhanced animations
    document.addEventListener('DOMContentLoaded', function() {
        // Questions Chart
        const questionsCtx = document.getElementById('questionsChart').getContext('2d');
        new Chart(questionsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Questions Asked',
                    data: <?php echo json_encode($questionData); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.2)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    borderWidth: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 2000,
                    easing: 'easeOutQuart',
                    animateRotate: true,
                    animateScale: true
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(30, 30, 30, 0.9)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        borderColor: '#667eea',
                        borderWidth: 1,
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + ' questions';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: '#a0aec0',
                            font: {
                                size: 12
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#a0aec0',
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Subjects Chart
        const subjectsCtx = document.getElementById('subjectsChart').getContext('2d');
        var subjectColors = [
            '#667eea', '#764ba2', '#f093fb', '#f5576c', 
            '#4facfe', '#00f2fe', '#43e97b', '#fa709a'
        ];
        new Chart(subjectsCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($subjectDist, 'name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($subjectDist, 'count')); ?>,
                    backgroundColor: subjectColors.slice(0, <?php echo count($subjectDist); ?>),
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2500
                },
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                size: 12
                            },
                            color: '#a0aec0'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} questions (${percentage}%)`;
                            }
                        },
                        backgroundColor: 'rgba(30, 30, 30, 0.9)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff'
                    }
                }
            }
        });

        // Quiz Chart
        <?php if (count($quizScores) > 0): ?>
        const quizCtx = document.getElementById('quizChart').getContext('2d');
        new Chart(quizCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($q) { return substr($q['title'], 0, 15); }, array_reverse($quizScores))); ?>,
                datasets: [{
                    label: 'Score %',
                    data: <?php echo json_encode(array_map(function($q) { return round($q['score']/$q['total_questions']*100); }, array_reverse($quizScores))); ?>,
                    backgroundColor: <?php echo json_encode(array_map(function($q) { $p = $q['score']/$q['total_questions']*100; return $p >= 70 ? '#10b981' : ($p >= 40 ? '#f59e0b' : '#ef4444'); }, array_reverse($quizScores))); ?>,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 2000,
                    easing: 'easeOutQuart',
                    animateRotate: true,
                    animateScale: true
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            },
                            color: '#a0aec0'
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#a0aec0'
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + '%';
                            }
                        },
                        backgroundColor: 'rgba(30, 30, 30, 0.9)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff'
                    }
                }
            }
        });
        <?php endif; ?>
        
        // Add dynamic background effect
        const circles = document.querySelectorAll('.bg-circle');
        circles.forEach((circle, index) => {
            circle.style.animationDelay = `${index * 2}s`;
        });
    });
    </script>
</body>
</html>