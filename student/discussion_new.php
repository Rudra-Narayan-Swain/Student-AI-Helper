<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$categories = getCategories();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $categoryId = intval($_POST['category_id'] ?? 0);
    $subjectId = intval($_POST['subject_id'] ?? 0);
    $content = sanitizeInput($_POST['content'] ?? '');

    if (empty($title)) $errors[] = 'Title is required';
    if (!$categoryId) $errors[] = 'Category is required';
    if (!$subjectId) $errors[] = 'Subject is required';
    if (empty($content)) $errors[] = 'Content is required';

    if (empty($errors)) {
        $id = createDiscussion($userId, $categoryId, $subjectId, $title, $content);
        header("Location: discussion_view.php?id=" . $id);
        exit();
    }
}

$pageTitle = 'New Discussion - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <a href="discussions.php" class="text-teal-500 hover:text-teal-700 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i>Back to Forum</a>

        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Start New Discussion</h2>

            <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                <?php foreach ($errors as $e): ?><p><?php echo $e; ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500" required>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select name="category_id" id="disc-cat" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required onchange="loadDiscSubjects(this.value)">
                            <option value="">Select</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                        <select name="subject_id" id="disc-sub" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                            <option value="">Select</option>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                    <textarea name="content" rows="8" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-2 rounded-lg transition font-medium">
                    <i class="fas fa-paper-plane mr-1"></i>Post Discussion
                </button>
            </form>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    function loadDiscSubjects(catId) {
        var sub = document.getElementById('disc-sub');
        sub.innerHTML = '<option value="">Loading...</option>';
        fetch('get_subjects.php?category_id=' + catId).then(r => r.json()).then(data => {
            sub.innerHTML = '<option value="">Select</option>';
            data.forEach(s => { sub.innerHTML += '<option value="' + s.id + '">' + s.name + '</option>'; });
        });
    }
    </script>
</body>
</html>
