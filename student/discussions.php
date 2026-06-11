<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$catFilter = intval($_GET['category'] ?? 0) ?: null;
$page = max(1, intval($_GET['page'] ?? 1));
$discussions = getDiscussions($catFilter, $page);
$totalCount = getDiscussionCount($catFilter);
$totalPages = ceil($totalCount / 10);
$categories = getCategories();
$pageTitle = 'Discussion Forum - AI Learning Platform';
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
                <h2 class="text-3xl font-bold text-gray-800"><i class="fas fa-users text-teal-500 mr-2"></i>Discussion Forum</h2>
                <p class="text-gray-600 mt-1"><?php echo $totalCount; ?> discussions</p>
            </div>
            <a href="discussion_new.php" class="bg-teal-500 hover:bg-teal-600 text-white px-4 py-2 rounded-lg transition">
                <i class="fas fa-plus mr-1"></i>New Discussion
            </a>
        </div>

        <!-- Category Filter -->
        <div class="flex gap-2 mb-6 flex-wrap">
            <a href="discussions.php" class="px-3 py-1 rounded-full text-sm transition <?php echo !$catFilter ? 'bg-teal-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">All</a>
            <?php foreach ($categories as $cat): ?>
            <a href="discussions.php?category=<?php echo $cat['id']; ?>" class="px-3 py-1 rounded-full text-sm transition <?php echo ($catFilter == $cat['id']) ? 'bg-teal-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>"><?php echo htmlspecialchars($cat['name']); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (count($discussions) > 0): ?>
        <div class="space-y-3">
            <?php foreach ($discussions as $d): ?>
            <a href="discussion_view.php?id=<?php echo $d['id']; ?>" class="block bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition">
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <h3 class="font-bold text-gray-800 text-lg hover:text-teal-600 transition"><?php echo htmlspecialchars($d['title']); ?></h3>
                        <div class="flex gap-2 mt-1">
                            <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full"><?php echo htmlspecialchars($d['category_name']); ?></span>
                            <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($d['subject_name']); ?></span>
                        </div>
                        <p class="text-sm text-gray-500 mt-2">by <?php echo htmlspecialchars($d['author_name']); ?> | <?php echo date('M j, Y', strtotime($d['created_at'])); ?></p>
                    </div>
                    <div class="text-right ml-4">
                        <div class="flex gap-4 text-sm text-gray-500">
                            <span><i class="fas fa-comment mr-1"></i><?php echo $d['reply_count']; ?></span>
                            <span><i class="fas fa-eye mr-1"></i><?php echo $d['views']; ?></span>
                        </div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="flex justify-center gap-2 mt-8">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="discussions.php?page=<?php echo $i; ?><?php echo $catFilter ? "&category={$catFilter}" : ''; ?>" class="px-3 py-1 rounded-lg text-sm <?php echo ($i == $page) ? 'bg-teal-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-users text-gray-300 text-5xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No discussions yet</h3>
            <p class="text-gray-500 mb-4">Be the first to start a discussion!</p>
            <a href="discussion_new.php" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-2 rounded-lg transition">Start Discussion</a>
        </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
