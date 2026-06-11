<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$noteId = intval($_GET['id'] ?? 0);
$note = getNote($noteId, $userId);
if (!$note) { header("Location: notes.php"); exit(); }

$pageTitle = htmlspecialchars($note['title']) . ' - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <div class="mb-6 flex items-center justify-between">
            <a href="notes.php" class="text-blue-500 hover:text-blue-700"><i class="fas fa-arrow-left mr-1"></i>Back to Notes</a>
            <div class="flex gap-2">
                <button onclick="summarizeNote()" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg text-sm transition">
                    <i class="fas fa-magic mr-1"></i>AI Summarize
                </button>
                <a href="note_editor.php?id=<?php echo $note['id']; ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm transition">
                    <i class="fas fa-edit mr-1"></i>Edit
                </a>
                <button onclick="deleteNote()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm transition">
                    <i class="fas fa-trash mr-1"></i>Delete
                </button>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-8">
            <div class="flex justify-between items-start mb-4">
                <h1 class="text-3xl font-bold text-gray-800"><?php echo htmlspecialchars($note['title']); ?></h1>
                <?php if ($note['subject_name']): ?>
                <span class="px-3 py-1 bg-purple-100 text-purple-700 text-sm rounded-full"><?php echo htmlspecialchars($note['subject_name']); ?></span>
                <?php endif; ?>
            </div>
            <p class="text-gray-500 text-sm mb-6">Last updated: <?php echo date('M j, Y g:i A', strtotime($note['updated_at'])); ?></p>

            <div id="summary-box" class="hidden bg-purple-50 border border-purple-200 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-purple-700 mb-2"><i class="fas fa-magic mr-1"></i>AI Summary</h3>
                <div id="summary-content" class="text-gray-700"></div>
            </div>

            <div class="prose max-w-none text-gray-700 whitespace-pre-wrap"><?php echo nl2br(htmlspecialchars($note['content'])); ?></div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    function summarizeNote() {
        document.getElementById('summary-box').classList.remove('hidden');
        document.getElementById('summary-content').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating summary...';
        fetch('note_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=summarize&note_id=<?php echo $note['id']; ?>'
        }).then(r => r.json()).then(data => {
            document.getElementById('summary-content').textContent = data.summary || data.error || 'Could not generate summary.';
        });
    }
    function deleteNote() {
        if (!confirm('Are you sure you want to delete this note?')) return;
        fetch('note_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=delete&note_id=<?php echo $note['id']; ?>'
        }).then(r => r.json()).then(data => {
            if (data.success) window.location.href = 'notes.php';
        });
    }
    </script>
</body>
</html>
