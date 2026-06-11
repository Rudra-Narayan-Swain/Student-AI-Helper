<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: quizzes.php");
    exit();
}

$userId = $_SESSION['user_id'];
$categoryId = intval($_POST['category_id'] ?? 0);
$subjectId = intval($_POST['subject_id'] ?? 0);
$numQuestions = intval($_POST['num_questions'] ?? 10);
$timeLimit = intval($_POST['time_limit'] ?? 600);

if (!$categoryId || !$subjectId) {
    header("Location: quizzes.php");
    exit();
}

// Get subject name for title
$subStmt = $conn->prepare("SELECT s.name as sname, c.name as cname FROM subjects s JOIN categories c ON s.category_id = c.id WHERE s.id = ?");
$subStmt->bind_param("i", $subjectId);
$subStmt->execute();
$subData = $subStmt->get_result()->fetch_assoc();
$title = $subData['cname'] . ' - ' . $subData['sname'] . ' Quiz';

$pageTitle = 'Generating Quiz...';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-16 text-center">
        <div class="bg-white rounded-2xl shadow-lg p-12 max-w-md mx-auto">
            <div class="loading-spinner mx-auto mb-6" style="border:4px solid #e5e7eb; border-top:4px solid #667eea; width:50px; height:50px; border-radius:50%; animation:spin 1s linear infinite;"></div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Generating Your Quiz...</h2>
            <p class="text-gray-600">AI is creating <?php echo $numQuestions; ?> questions for you</p>
            <p class="text-gray-500 text-sm mt-2"><?php echo htmlspecialchars($title); ?></p>
        </div>
    </div>
    <style>@keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}</style>

<?php
// Generate quiz (this takes time due to AI call)
ob_flush();
flush();

$quizId = generateQuiz($userId, $categoryId, $subjectId, $title, $numQuestions, $timeLimit);
?>
    <script>window.location.href = 'take_quiz.php?id=<?php echo $quizId; ?>';</script>
</body>
</html>
