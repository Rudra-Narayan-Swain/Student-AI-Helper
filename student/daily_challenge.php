<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$challenge = getTodayChallenge();
$attempted = false;
$attempt = null;

if ($challenge) {
    $attempted = hasAttemptedChallenge($userId, $challenge['id']);
    if ($attempted) {
        $attempt = getChallengeAttempt($userId, $challenge['id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $challenge && !$attempted) {
    $answer = $_POST['answer'] ?? '';
    if (in_array($answer, ['a','b','c','d'])) {
        $result = submitChallengeAttempt($userId, $challenge['id'], $answer);
        header("Location: daily_challenge.php");
        exit();
    }
}

$pageTitle = 'Daily Challenge - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <h2 class="text-3xl font-bold text-gray-800 mb-2"><i class="fas fa-bolt text-yellow-500 mr-2"></i>Daily Challenge</h2>
        <p class="text-gray-600 mb-8"><?php echo date('l, F j, Y'); ?></p>

        <?php if ($challenge): ?>
        <div class="bg-white rounded-2xl shadow-lg p-8">
            <div class="flex gap-2 mb-4">
                <span class="px-3 py-1 bg-blue-100 text-blue-700 text-sm rounded-full"><?php echo htmlspecialchars($challenge['category_name']); ?></span>
                <span class="px-3 py-1 bg-purple-100 text-purple-700 text-sm rounded-full"><?php echo htmlspecialchars($challenge['subject_name']); ?></span>
            </div>

            <h3 class="text-xl font-bold text-gray-800 mb-6"><?php echo htmlspecialchars($challenge['question_text']); ?></h3>

            <?php if (!$attempted): ?>
            <form method="POST">
                <div class="space-y-3 mb-6">
                    <?php foreach (['a','b','c','d'] as $opt): ?>
                    <label class="block p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition">
                        <input type="radio" name="answer" value="<?php echo $opt; ?>" class="mr-3" required>
                        <span class="font-medium"><?php echo strtoupper($opt); ?>.</span>
                        <?php echo htmlspecialchars($challenge['option_' . $opt]); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white py-3 rounded-xl font-bold text-lg transition">
                    <i class="fas fa-check mr-1"></i>Submit Answer
                </button>
            </form>
            <?php else: ?>
            <!-- Result -->
            <div class="mb-6">
                <?php foreach (['a','b','c','d'] as $opt):
                    $isCorrect = ($challenge['correct_option'] === $opt);
                    $isUserAnswer = ($attempt['user_answer'] === $opt);
                    $cls = 'border-gray-200 text-gray-600';
                    if ($isCorrect) $cls = 'bg-green-50 border-green-400 text-green-800';
                    elseif ($isUserAnswer && !$attempt['is_correct']) $cls = 'bg-red-50 border-red-400 text-red-800';
                ?>
                <div class="p-4 mb-2 border-2 rounded-xl <?php echo $cls; ?>">
                    <span class="font-medium"><?php echo strtoupper($opt); ?>.</span>
                    <?php echo htmlspecialchars($challenge['option_' . $opt]); ?>
                    <?php if ($isCorrect): ?><i class="fas fa-check-circle ml-2 text-green-500"></i><?php endif; ?>
                    <?php if ($isUserAnswer && !$attempt['is_correct']): ?><span class="text-sm ml-2">(Your answer)</span><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="p-4 rounded-xl <?php echo $attempt['is_correct'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?> mb-4">
                <p class="font-bold text-lg <?php echo $attempt['is_correct'] ? 'text-green-700' : 'text-red-700'; ?>">
                    <i class="fas <?php echo $attempt['is_correct'] ? 'fa-trophy' : 'fa-times-circle'; ?> mr-1"></i>
                    <?php echo $attempt['is_correct'] ? 'Correct! +25 points' : 'Incorrect. +15 points for trying'; ?>
                </p>
            </div>

            <?php if ($challenge['explanation']): ?>
            <div class="p-4 bg-blue-50 rounded-xl border border-blue-200">
                <p class="font-bold text-blue-800 mb-1"><i class="fas fa-lightbulb mr-1"></i>Explanation</p>
                <p class="text-blue-700"><?php echo htmlspecialchars($challenge['explanation']); ?></p>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-calendar-day text-gray-300 text-5xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No challenge today</h3>
            <p class="text-gray-500">Check back tomorrow for a new challenge!</p>
        </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
