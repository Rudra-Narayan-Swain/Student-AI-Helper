<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$discussionId = intval($_GET['id'] ?? 0);
$discussion = getDiscussion($discussionId);
if (!$discussion) { header("Location: discussions.php"); exit(); }

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_content'])) {
    $content = sanitizeInput($_POST['reply_content']);
    if (!empty($content)) {
        createReply($discussionId, $userId, $content);
        header("Location: discussion_view.php?id=" . $discussionId);
        exit();
    }
}

$replies = getDiscussionReplies($discussionId);
$pageTitle = htmlspecialchars($discussion['title']) . ' - Forum';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <a href="discussions.php" class="text-teal-500 hover:text-teal-700 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i>Back to Forum</a>

        <!-- Discussion -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
            <div class="flex gap-2 mb-3">
                <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full"><?php echo htmlspecialchars($discussion['category_name']); ?></span>
                <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($discussion['subject_name']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-3"><?php echo htmlspecialchars($discussion['title']); ?></h1>
            <div class="prose max-w-none text-gray-700 mb-4"><?php echo nl2br(htmlspecialchars($discussion['content'])); ?></div>
            <div class="flex items-center text-sm text-gray-500">
                <i class="fas fa-user-circle mr-1"></i><?php echo htmlspecialchars($discussion['author_name']); ?>
                <span class="mx-2">|</span>
                <?php echo date('M j, Y g:i A', strtotime($discussion['created_at'])); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-eye mr-1"></i><?php echo $discussion['views']; ?> views
            </div>
        </div>

        <!-- Replies -->
        <h3 class="text-xl font-bold text-gray-800 mb-4"><?php echo count($replies); ?> Replies</h3>

        <?php foreach ($replies as $reply): ?>
        <div class="bg-white rounded-xl shadow-md p-5 mb-3">
            <div class="flex justify-between items-start">
                <div class="flex-1">
                    <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($reply['content'])); ?></p>
                    <div class="flex items-center text-sm text-gray-500 mt-3">
                        <i class="fas fa-user-circle mr-1"></i><?php echo htmlspecialchars($reply['author_name']); ?>
                        <span class="mx-2">|</span>
                        <?php echo date('M j, g:i A', strtotime($reply['created_at'])); ?>
                    </div>
                </div>
                <div class="flex items-center gap-2 ml-4">
                    <button onclick="voteReply(<?php echo $reply['id']; ?>, 'up', this)" class="text-gray-400 hover:text-green-500 transition"><i class="fas fa-arrow-up"></i></button>
                    <span class="font-bold text-gray-700 vote-count"><?php echo $reply['votes']; ?></span>
                    <button onclick="voteReply(<?php echo $reply['id']; ?>, 'down', this)" class="text-gray-400 hover:text-red-500 transition"><i class="fas fa-arrow-down"></i></button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Reply Form -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
            <h3 class="text-lg font-bold text-gray-800 mb-3">Post a Reply</h3>
            <form method="POST">
                <textarea name="reply_content" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 mb-3" placeholder="Write your reply..." required></textarea>
                <button type="submit" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-2 rounded-lg transition">
                    <i class="fas fa-reply mr-1"></i>Post Reply
                </button>
            </form>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    function voteReply(replyId, direction, btn) {
        fetch('discussion_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=vote&reply_id=' + replyId + '&direction=' + direction
        }).then(r => r.json()).then(data => {
            if (data.success) {
                var countEl = btn.parentElement.querySelector('.vote-count');
                countEl.textContent = parseInt(countEl.textContent) + (direction === 'up' ? 1 : -1);
            }
        });
    }
    </script>
</body>
</html>
