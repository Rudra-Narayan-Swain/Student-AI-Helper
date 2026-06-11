<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (!isAdmin()) { header("Location: ../student/dashboard.php"); exit(); }

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    if ($action === 'close') {
        $conn->query("UPDATE discussions SET status = 'closed' WHERE id = {$id}");
    } elseif ($action === 'flag') {
        $conn->query("UPDATE discussions SET status = 'flagged' WHERE id = {$id}");
    } elseif ($action === 'activate') {
        $conn->query("UPDATE discussions SET status = 'active' WHERE id = {$id}");
    } elseif ($action === 'delete') {
        $conn->query("DELETE FROM discussions WHERE id = {$id}");
    }
    header("Location: discussions.php");
    exit();
}

$statusFilter = $_GET['status'] ?? 'all';
$where = '';
if ($statusFilter !== 'all') {
    $where = "WHERE d.status = '" . $conn->real_escape_string($statusFilter) . "'";
}

$discussionsResult = $conn->query("SELECT d.*, u.name as author_name, c.name as category_name, (SELECT COUNT(*) FROM discussion_replies WHERE discussion_id = d.id) as reply_count FROM discussions d JOIN users u ON d.user_id = u.id JOIN categories c ON d.category_id = c.id {$where} ORDER BY d.created_at DESC LIMIT 50");
$discussions = ($discussionsResult !== false) ? $discussionsResult->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Manage Discussions - Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-6"><i class="fas fa-users text-teal-500 mr-2"></i>Manage Discussions</h2>

        <!-- Filters -->
        <div class="flex gap-2 mb-6">
            <?php foreach (['all' => 'All', 'active' => 'Active', 'flagged' => 'Flagged', 'closed' => 'Closed'] as $key => $label): ?>
            <a href="discussions.php?status=<?php echo $key; ?>" class="px-4 py-2 rounded-lg text-sm <?php echo ($statusFilter === $key) ? 'bg-teal-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>"><?php echo $label; ?></a>
            <?php endforeach; ?>
        </div>

        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Replies</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($discussions as $d): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900"><?php echo htmlspecialchars(substr($d['title'], 0, 50)); ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($d['author_name']); ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($d['category_name']); ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo $d['reply_count']; ?></td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $statusCls = ['active' => 'bg-green-100 text-green-800', 'flagged' => 'bg-yellow-100 text-yellow-800', 'closed' => 'bg-red-100 text-red-800'];
                            ?>
                            <span class="px-2 py-1 rounded-full text-xs <?php echo $statusCls[$d['status']] ?? ''; ?>"><?php echo ucfirst($d['status']); ?></span>
                        </td>
                        <td class="px-4 py-3 text-sm space-x-2">
                            <?php if ($d['status'] !== 'closed'): ?>
                            <a href="?action=close&id=<?php echo $d['id']; ?>" class="text-yellow-600 hover:text-yellow-800" title="Close"><i class="fas fa-lock"></i></a>
                            <?php endif; ?>
                            <?php if ($d['status'] !== 'active'): ?>
                            <a href="?action=activate&id=<?php echo $d['id']; ?>" class="text-green-600 hover:text-green-800" title="Activate"><i class="fas fa-unlock"></i></a>
                            <?php endif; ?>
                            <?php if ($d['status'] !== 'flagged'): ?>
                            <a href="?action=flag&id=<?php echo $d['id']; ?>" class="text-orange-600 hover:text-orange-800" title="Flag"><i class="fas fa-flag"></i></a>
                            <?php endif; ?>
                            <a href="?action=delete&id=<?php echo $d['id']; ?>" onclick="return confirm('Delete this discussion and all replies?')" class="text-red-600 hover:text-red-800" title="Delete"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($discussions)): ?>
            <p class="text-center py-8 text-gray-500">No discussions found.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
