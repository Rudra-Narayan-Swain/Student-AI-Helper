<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$quizId = intval($_GET['id'] ?? 0);
$quiz = getQuiz($quizId, $userId);

if (!$quiz || $quiz['status'] === 'completed') {
    header("Location: quiz_result.php?id=" . $quizId);
    exit();
}

$pageTitle = htmlspecialchars($quiz['title']) . ' - Quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .option-btn { transition: all 0.2s; }
        .option-btn:hover { transform: translateX(5px); }
        .option-btn.selected { background: #dbeafe; border-color: #3b82f6; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-6 max-w-3xl">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-lg p-4 mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($quiz['title']); ?></h2>
                <p class="text-sm text-gray-500"><?php echo $quiz['total_questions']; ?> questions</p>
            </div>
            <div class="text-right">
                <div id="timer" class="text-2xl font-bold text-red-500"></div>
                <p class="text-xs text-gray-500">Time Remaining</p>
            </div>
        </div>

        <!-- Progress -->
        <div class="w-full bg-gray-200 rounded-full h-2 mb-6">
            <div id="quiz-progress" class="bg-green-500 h-2 rounded-full transition-all" style="width: 0%"></div>
        </div>

        <!-- Questions -->
        <form id="quiz-form" method="POST" action="quiz_api.php">
            <input type="hidden" name="action" value="submit_all">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">

            <?php foreach ($quiz['questions'] as $idx => $q): ?>
            <div class="question-slide bg-white rounded-2xl shadow-lg p-6 mb-4 <?php echo $idx > 0 ? 'hidden' : ''; ?>" data-index="<?php echo $idx; ?>">
                <p class="text-sm text-gray-500 mb-2">Question <?php echo $idx + 1; ?> of <?php echo count($quiz['questions']); ?></p>
                <h3 class="text-lg font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($q['question_text']); ?></h3>
                <div class="space-y-3">
                    <?php foreach (['a','b','c','d'] as $opt): ?>
                    <label class="option-btn block p-4 border-2 border-gray-200 rounded-xl cursor-pointer">
                        <input type="radio" name="answer_<?php echo $q['id']; ?>" value="<?php echo $opt; ?>" class="mr-3" onchange="markAnswered(<?php echo $idx; ?>)">
                        <span class="font-medium text-gray-700"><?php echo strtoupper($opt); ?>.</span>
                        <?php echo htmlspecialchars($q['option_' . $opt]); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="mt-6 flex justify-between">
                    <?php if ($idx > 0): ?>
                    <button type="button" onclick="showQuestion(<?php echo $idx - 1; ?>)" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg transition">Previous</button>
                    <?php else: ?><div></div><?php endif; ?>
                    <?php if ($idx < count($quiz['questions']) - 1): ?>
                    <button type="button" onclick="showQuestion(<?php echo $idx + 1; ?>)" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">Next</button>
                    <?php else: ?>
                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-lg transition font-bold">
                        <i class="fas fa-check mr-1"></i>Submit Quiz
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </form>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    var totalQuestions = <?php echo count($quiz['questions']); ?>;
    var timeLimit = <?php echo $quiz['time_limit']; ?>;
    var answered = new Set();

    function showQuestion(idx) {
        document.querySelectorAll('.question-slide').forEach(s => s.classList.add('hidden'));
        document.querySelector('[data-index="' + idx + '"]').classList.remove('hidden');
    }

    function markAnswered(idx) {
        answered.add(idx);
        var pct = (answered.size / totalQuestions * 100);
        document.getElementById('quiz-progress').style.width = pct + '%';
        // Highlight selected option
        var slide = document.querySelector('[data-index="' + idx + '"]');
        slide.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
        var checked = slide.querySelector('input:checked');
        if (checked) checked.closest('.option-btn').classList.add('selected');
    }

    // Timer
    var remaining = timeLimit;
    function updateTimer() {
        var mins = Math.floor(remaining / 60);
        var secs = remaining % 60;
        document.getElementById('timer').textContent = mins + ':' + (secs < 10 ? '0' : '') + secs;
        if (remaining <= 0) {
            document.getElementById('quiz-form').submit();
            return;
        }
        if (remaining <= 60) document.getElementById('timer').classList.add('animate-pulse');
        remaining--;
        setTimeout(updateTimer, 1000);
    }
    updateTimer();
    </script>
</body>
</html>
