<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$subjectFilter = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : null;
$notes = getUserNotes($userId, $subjectFilter);
$categories = getCategories();
$pageTitle = 'My Notes - AI Learning Platform';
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
                <h2 class="text-3xl font-bold text-gray-800"><i class="fas fa-sticky-note text-yellow-500 mr-2"></i>My Notes</h2>
                <p class="text-gray-600 mt-1"><?php echo count($notes); ?> notes</p>
            </div>
            <a href="note_editor.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition">
                <i class="fas fa-plus mr-1"></i>New Note
            </a>
        </div>

        <?php if (count($notes) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($notes as $note): ?>
            <a href="note_view.php?id=<?php echo $note['id']; ?>" class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition group">
                <div class="flex justify-between items-start mb-3">
                    <h3 class="text-lg font-bold text-gray-800 group-hover:text-blue-600 transition"><?php echo htmlspecialchars($note['title']); ?></h3>
                    <?php if ($note['subject_name']): ?>
                    <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full"><?php echo htmlspecialchars($note['subject_name']); ?></span>
                    <?php endif; ?>
                </div>
                <p class="text-gray-600 text-sm mb-4 line-clamp-3"><?php echo htmlspecialchars(substr(strip_tags($note['content']), 0, 150)); ?></p>
                <p class="text-xs text-gray-400">Updated <?php echo date('M j, Y', strtotime($note['updated_at'])); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-sticky-note text-gray-300 text-5xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No notes yet</h3>
            <p class="text-gray-500 mb-4">Start creating notes to organize your studies</p>
            <a href="note_editor.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">Create First Note</a>
        </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
