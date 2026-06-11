<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

// Fetch all questions from the database
$stmt = $conn->prepare("SELECT q.id, q.question_text, q.created_at, u.name as user_name, c.name as category_name, s.name as subject_name FROM questions q JOIN users u ON q.user_id = u.id JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id ORDER BY q.created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
$questions = ($result !== false) ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<?php $pageTitle = 'Questions Management - AI Learning Platform'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto py-8">
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Questions Management</h2>
            <p class="text-gray-600">View and manage all questions submitted by users.</p>
        </div>

        <!-- Questions Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Question</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (count($questions) > 0): ?>
                        <?php foreach ($questions as $question): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($question['id']); ?></td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?php echo htmlspecialchars(substr($question['question_text'], 0, 100)) . (strlen($question['question_text']) > 100 ? '...' : ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($question['user_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($question['category_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($question['subject_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('M j, Y', strtotime($question['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No questions found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-6">
            <a href="dashboard.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>