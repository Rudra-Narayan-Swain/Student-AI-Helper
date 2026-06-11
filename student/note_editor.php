<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$noteId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$note = null;
$errors = [];
$success = '';

if ($noteId > 0) {
    $note = getNote($noteId, $userId);
    if (!$note) { header("Location: notes.php"); exit(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';
    $subjectId = intval($_POST['subject_id'] ?? 0) ?: null;

    if (empty($title)) $errors[] = 'Title is required';
    if (empty($content)) $errors[] = 'Content is required';

    if (empty($errors)) {
        if ($noteId > 0) {
            updateNote($noteId, $userId, $title, $content);
            $success = 'Note updated successfully!';
            $note = getNote($noteId, $userId);
        } else {
            $noteId = createNote($userId, $subjectId, $title, $content);
            header("Location: note_view.php?id={$noteId}");
            exit();
        }
    }
}

$categories = getCategories();
$pageTitle = ($noteId > 0 ? 'Edit Note' : 'New Note') . ' - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <h2 class="text-3xl font-bold text-gray-800 mb-6"><?php echo $noteId > 0 ? 'Edit Note' : 'Create New Note'; ?></h2>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <?php foreach ($errors as $e): ?><p><?php echo $e; ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" class="bg-white rounded-2xl shadow-lg p-6">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($note['title'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Subject (optional)</label>
                <select name="subject_id" id="subject_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">-- No subject --</option>
                    <?php foreach ($categories as $cat): ?>
                    <optgroup label="<?php echo htmlspecialchars($cat['name']); ?>">
                        <?php foreach (getSubjectsByCategory($cat['id']) as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>" <?php echo (isset($note['subject_id']) && $note['subject_id'] == $sub['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sub['name']); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                <textarea name="content" rows="15" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-mono" required><?php echo htmlspecialchars($note['content'] ?? ''); ?></textarea>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">
                    <i class="fas fa-save mr-1"></i><?php echo $noteId > 0 ? 'Update Note' : 'Save Note'; ?>
                </button>
                <a href="notes.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg transition">Cancel</a>
            </div>
        </form>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
