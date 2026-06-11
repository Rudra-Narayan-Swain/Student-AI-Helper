<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$quizzes = getUserQuizzes($userId);
$categories = getCategories();
$pageTitle = 'Quizzes - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-3xl font-bold text-gray-800"><i class="fas fa-clipboard-check text-green-500 mr-2"></i>Quizzes</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Quiz List -->
            <div class="lg:col-span-2">
                <?php if (count($quizzes) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($quizzes as $quiz): ?>
                    <div class="bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                                <div class="flex gap-2 mt-1">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full"><?php echo htmlspecialchars($quiz['category_name']); ?></span>
                                    <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($quiz['subject_name']); ?></span>
                                </div>
                            </div>
                            <div class="text-right">
                                <?php if ($quiz['status'] === 'completed'): ?>
                                <span class="text-2xl font-bold <?php echo ($quiz['score']/$quiz['total_questions']*100 >= 70) ? 'text-green-500' : 'text-red-500'; ?>">
                                    <?php echo $quiz['score']; ?>/<?php echo $quiz['total_questions']; ?>
                                </span>
                                <p class="text-xs text-gray-500"><?php echo round($quiz['score']/$quiz['total_questions']*100); ?>%</p>
                                <?php else: ?>
                                <span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-sm rounded-full">In Progress</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-3 flex justify-between items-center">
                            <span class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($quiz['created_at'])); ?> | <?php echo $quiz['total_questions']; ?> questions</span>
                            <?php if ($quiz['status'] === 'completed'): ?>
                            <a href="quiz_result.php?id=<?php echo $quiz['id']; ?>" class="text-blue-500 hover:text-blue-700 text-sm">View Results <i class="fas fa-arrow-right"></i></a>
                            <?php else: ?>
                            <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="text-green-500 hover:text-green-700 text-sm">Continue <i class="fas fa-arrow-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
                    <i class="fas fa-clipboard-check text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No quizzes yet</h3>
                    <p class="text-gray-500">Start a new quiz to test your knowledge!</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- New Quiz Form -->
            <div>
                <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fas fa-plus-circle text-green-500 mr-2"></i>New Quiz</h3>
                    <form method="POST" action="start_quiz.php">
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                            <select name="category_id" id="quiz-cat" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required onchange="loadQuizSubjects(this.value)">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                            <select name="subject_id" id="quiz-sub" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                                <option value="">Select Subject</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Questions</label>
                            <select name="num_questions" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="5">5 questions</option>
                                <option value="10" selected>10 questions</option>
                                <option value="15">15 questions</option>
                                <option value="20">20 questions</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Time Limit</label>
                            <select name="time_limit" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="300">5 minutes</option>
                                <option value="600" selected>10 minutes</option>
                                <option value="900">15 minutes</option>
                                <option value="1200">20 minutes</option>
                                <option value="1800">30 minutes</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white py-3 rounded-lg font-medium transition">
                            <i class="fas fa-play mr-1"></i>Start Quiz
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    function loadQuizSubjects(catId) {
        var subSelect = document.getElementById('quiz-sub');
        subSelect.innerHTML = '<option value="">Loading...</option>';
        fetch('get_subjects.php?category_id=' + catId)
            .then(r => r.json())
            .then(data => {
                subSelect.innerHTML = '<option value="">Select Subject</option>';
                data.forEach(s => {
                    subSelect.innerHTML += '<option value="' + s.id + '">' + s.name + '</option>';
                });
            });
    }
    </script>
</body>
</html>
