<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$query = isset($_GET['q']) ? sanitizeInput($_GET['q']) : '';
$results = [];
if (!empty($query)) {
    $results = searchQuestions($userId, $query);
}
$pageTitle = 'Search - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-6"><i class="fas fa-search text-blue-500 mr-2"></i>Search</h2>

        <form method="GET" class="mb-8">
            <div class="flex gap-3">
                <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Search your questions and answers..." class="flex-1 px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent text-lg" autofocus>
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-xl transition"><i class="fas fa-search mr-1"></i>Search</button>
            </div>
        </form>

        <?php if (!empty($query)): ?>
        <p class="text-gray-600 mb-6"><?php echo count($results); ?> result(s) for "<strong><?php echo htmlspecialchars($query); ?></strong>"</p>

        <?php if (count($results) > 0): ?>
        <div class="space-y-4">
            <?php foreach ($results as $r): ?>
            <a href="view_answer.php?id=<?php echo $r['id']; ?>" class="block bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition">
                <div class="flex gap-2 mb-2">
                    <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full"><?php echo htmlspecialchars($r['category_name']); ?></span>
                    <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($r['subject_name']); ?></span>
                </div>
                <p class="text-gray-800 font-medium"><?php echo htmlspecialchars(substr($r['question_text'], 0, 200)); ?></p>
                <p class="text-gray-500 text-sm mt-2"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-12 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-search text-gray-300 text-4xl mb-3"></i>
            <p class="text-gray-500">No results found. Try different keywords.</p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
