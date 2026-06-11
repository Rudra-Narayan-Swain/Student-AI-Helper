<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$bookmarks = getUserBookmarks($userId, 50);
$pageTitle = 'My Bookmarks - AI Learning Platform';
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
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-bookmark text-blue-500 mr-2"></i>My Bookmarks
                </h2>
                <p class="text-gray-600 mt-1"><?php echo count($bookmarks); ?> saved questions</p>
            </div>
            <a href="ask_question.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition">
                <i class="fas fa-plus mr-1"></i>Ask New
            </a>
        </div>

        <?php if (count($bookmarks) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($bookmarks as $bm): ?>
            <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition" id="bookmark-<?php echo $bm['id']; ?>">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex gap-2">
                        <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full"><?php echo htmlspecialchars($bm['category_name']); ?></span>
                        <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($bm['subject_name']); ?></span>
                    </div>
                    <button onclick="removeBookmark(<?php echo $bm['id']; ?>)" class="text-red-400 hover:text-red-600 transition" title="Remove bookmark">
                        <i class="fas fa-bookmark"></i>
                    </button>
                </div>
                <p class="text-gray-800 font-medium mb-3"><?php echo htmlspecialchars(substr($bm['question_text'], 0, 150)) . (strlen($bm['question_text']) > 150 ? '...' : ''); ?></p>
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($bm['bookmarked_at'])); ?></span>
                    <a href="view_answer.php?id=<?php echo $bm['id']; ?>" class="text-blue-500 hover:text-blue-700 text-sm font-medium">
                        View Answer <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-bookmark text-gray-300 text-5xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No bookmarks yet</h3>
            <p class="text-gray-500 mb-4">Bookmark answers to save them for later review</p>
            <a href="history.php" class="text-blue-500 hover:text-blue-700 font-medium">Browse your question history</a>
        </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
    function removeBookmark(questionId) {
        fetch('toggle_bookmark.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'question_id=' + questionId
        }).then(r => r.json()).then(data => {
            if (data.success && !data.bookmarked) {
                document.getElementById('bookmark-' + questionId).style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>
