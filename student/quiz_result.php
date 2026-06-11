<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$quizId = intval($_GET['id'] ?? 0);
$quiz = getQuizResults($quizId, $userId);
if (!$quiz || $quiz['status'] !== 'completed') { header("Location: quizzes.php"); exit(); }

$percentage = round(($quiz['score'] / $quiz['total_questions']) * 100);
$pageTitle = 'Quiz Results - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <!-- Score Card -->
        <div class="bg-white rounded-2xl shadow-lg p-8 text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($quiz['title']); ?></h2>
            <div class="my-6">
                <div class="inline-flex items-center justify-center w-32 h-32 rounded-full <?php echo $percentage >= 70 ? 'bg-green-100' : ($percentage >= 40 ? 'bg-yellow-100' : 'bg-red-100'); ?>">
                    <span class="text-4xl font-bold <?php echo $percentage >= 70 ? 'text-green-600' : ($percentage >= 40 ? 'text-yellow-600' : 'text-red-600'); ?>"><?php echo $percentage; ?>%</span>
                </div>
            </div>
            <p class="text-xl text-gray-700">You scored <strong><?php echo $quiz['score']; ?></strong> out of <strong><?php echo $quiz['total_questions']; ?></strong></p>
            <p class="text-gray-500 mt-1"><?php echo $percentage >= 70 ? 'Great job!' : ($percentage >= 40 ? 'Keep practicing!' : 'Don\'t give up, try again!'); ?></p>
            <div class="mt-6 flex justify-center gap-3">
                <a href="quizzes.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">Back to Quizzes</a>
            </div>
        </div>

        <!-- Questions Review -->
        <h3 class="text-xl font-bold text-gray-800 mb-4">Question Review</h3>
        <div class="space-y-4">
            <?php foreach ($quiz['questions'] as $idx => $q):
                $isCorrect = ($q['user_answer'] === $q['correct_option']);
            ?>
            <div class="bg-white rounded-xl shadow-md p-5 border-l-4 <?php echo $isCorrect ? 'border-green-500' : 'border-red-500'; ?>">
                <div class="flex justify-between items-start mb-2">
                    <span class="text-sm font-medium text-gray-500">Q<?php echo $idx + 1; ?></span>
                    <?php if ($isCorrect): ?>
                    <span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded-full"><i class="fas fa-check mr-1"></i>Correct</span>
                    <?php else: ?>
                    <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full"><i class="fas fa-times mr-1"></i>Incorrect</span>
                    <?php endif; ?>
                </div>
                <p class="font-medium text-gray-800 mb-3"><?php echo htmlspecialchars($q['question_text']); ?></p>

                <?php foreach (['a','b','c','d'] as $opt):
                    $isUserAnswer = ($q['user_answer'] === $opt);
                    $isCorrectOpt = ($q['correct_option'] === $opt);
                    $cls = '';
                    if ($isCorrectOpt) $cls = 'bg-green-50 border-green-300 text-green-800';
                    elseif ($isUserAnswer && !$isCorrect) $cls = 'bg-red-50 border-red-300 text-red-800';
                    else $cls = 'border-gray-200 text-gray-600';
                ?>
                <div class="p-2 mb-1 border rounded-lg text-sm <?php echo $cls; ?>">
                    <strong><?php echo strtoupper($opt); ?>.</strong> <?php echo htmlspecialchars($q['option_' . $opt]); ?>
                    <?php if ($isCorrectOpt): ?><i class="fas fa-check ml-1"></i><?php endif; ?>
                    <?php if ($isUserAnswer && !$isCorrect): ?><i class="fas fa-times ml-1"></i> (Your answer)<?php endif; ?>
                </div>
                <?php endforeach; ?>

                <?php if ($q['explanation']): ?>
                <div class="mt-3 p-3 bg-blue-50 rounded-lg text-sm text-blue-800">
                    <i class="fas fa-lightbulb mr-1"></i><strong>Explanation:</strong> <?php echo htmlspecialchars($q['explanation']); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
