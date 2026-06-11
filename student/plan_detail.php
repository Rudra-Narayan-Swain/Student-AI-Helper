<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$planId = intval($_GET['id'] ?? 0);
$plan = getStudyPlan($planId, $userId);
if (!$plan) { header("Location: study_planner.php"); exit(); }

$totalTasks = count($plan['tasks']);
$completedTasks = 0;
foreach ($plan['tasks'] as $t) { if ($t['status'] === 'completed') $completedTasks++; }
$progress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

// Group tasks by date
$tasksByDate = [];
foreach ($plan['tasks'] as $t) {
    $tasksByDate[$t['scheduled_date']][] = $t;
}

$pageTitle = htmlspecialchars($plan['title']) . ' - Study Plan';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <a href="study_planner.php" class="text-blue-500 hover:text-blue-700 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i>Back to Plans</a>

        <!-- Plan Header -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($plan['title']); ?></h2>
            <p class="text-gray-500 mt-1"><?php echo htmlspecialchars($plan['category_name']); ?> | Exam: <?php echo date('M j, Y', strtotime($plan['exam_date'])); ?></p>
            <div class="mt-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600"><?php echo $completedTasks; ?>/<?php echo $totalTasks; ?> tasks</span>
                    <span class="font-bold"><?php echo $progress; ?>%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div class="bg-green-500 h-3 rounded-full transition-all" style="width: <?php echo $progress; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Tasks by Date -->
        <?php foreach ($tasksByDate as $date => $tasks):
            $isToday = ($date === date('Y-m-d'));
            $isPast = (strtotime($date) < strtotime(date('Y-m-d')));
        ?>
        <div class="mb-6">
            <h3 class="text-lg font-bold mb-3 <?php echo $isToday ? 'text-blue-600' : ($isPast ? 'text-gray-400' : 'text-gray-700'); ?>">
                <?php echo date('D, M j', strtotime($date)); ?>
                <?php if ($isToday): ?><span class="ml-2 px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full">Today</span><?php endif; ?>
            </h3>
            <div class="space-y-2">
                <?php foreach ($tasks as $task): ?>
                <div class="bg-white rounded-lg shadow-sm p-4 flex items-center gap-3 <?php echo $task['status'] === 'completed' ? 'opacity-60' : ''; ?>">
                    <button onclick="toggleTask(<?php echo $task['id']; ?>, this)" class="w-6 h-6 rounded-full border-2 flex items-center justify-center flex-shrink-0 transition <?php echo $task['status'] === 'completed' ? 'bg-green-500 border-green-500 text-white' : 'border-gray-300 hover:border-green-400'; ?>">
                        <?php if ($task['status'] === 'completed'): ?><i class="fas fa-check text-xs"></i><?php endif; ?>
                    </button>
                    <div class="flex-1">
                        <p class="font-medium text-gray-800 <?php echo $task['status'] === 'completed' ? 'line-through' : ''; ?>"><?php echo htmlspecialchars($task['topic']); ?></p>
                        <span class="text-xs text-purple-600"><?php echo htmlspecialchars($task['subject_name']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    function toggleTask(taskId, btn) {
        fetch('plan_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=toggle_task&task_id=' + taskId
        }).then(r => r.json()).then(data => {
            if (data.status === 'completed') {
                btn.classList.add('bg-green-500', 'border-green-500', 'text-white');
                btn.classList.remove('border-gray-300');
                btn.innerHTML = '<i class="fas fa-check text-xs"></i>';
                btn.closest('.flex').classList.add('opacity-60');
                btn.closest('.flex').querySelector('p').classList.add('line-through');
            } else {
                btn.classList.remove('bg-green-500', 'border-green-500', 'text-white');
                btn.classList.add('border-gray-300');
                btn.innerHTML = '';
                btn.closest('.flex').classList.remove('opacity-60');
                btn.closest('.flex').querySelector('p').classList.remove('line-through');
            }
        });
    }
    </script>
</body>
</html>
