<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

// Pagination
$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Filters
$filterAction = $_GET['action_filter'] ?? '';
$filterDate   = $_GET['date'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = "";

if (!empty($filterAction)) {
    $where .= " AND l.action = ?";
    $params[] = $filterAction;
    $types .= "s";
}
if (!empty($filterDate)) {
    $where .= " AND DATE(l.created_at) = ?";
    $params[] = $filterDate;
    $types .= "s";
}

// Count
$countSql = "SELECT COUNT(*) as c FROM system_logs l $where";
$countStmt = $conn->prepare($countSql);
if ($types) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalRecords = ($countResult !== false) ? $countResult->fetch_assoc()['c'] : 0;
$totalPages = ceil($totalRecords / $perPage);

// Fetch logs
$sql = "SELECT l.*, u.name as user_name, u.email as user_email
        FROM system_logs l
        LEFT JOIN users u ON l.user_id = u.id
        $where
        ORDER BY l.created_at DESC
        LIMIT ? OFFSET ?";
$allParams = $params;
$allParams[] = $perPage;
$allParams[] = $offset;
$allTypes = $types . "ii";
$stmt = $conn->prepare($sql);
if ($allTypes) $stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$logsResult = $stmt->get_result();
$logs = ($logsResult !== false) ? $logsResult->fetch_all(MYSQLI_ASSOC) : [];

// Get distinct actions for filter
$actionsResult = $conn->query("SELECT DISTINCT action FROM system_logs ORDER BY action");
$actions = ($actionsResult !== false) ? $actionsResult->fetch_all(MYSQLI_ASSOC) : [];

$actionColors = [
    'login'             => 'bg-green-100 text-green-800',
    'logout'            => 'bg-gray-100 text-gray-700',
    'question_asked'    => 'bg-blue-100 text-blue-800',
    'profile_updated'   => 'bg-yellow-100 text-yellow-800',
    'password_changed'  => 'bg-orange-100 text-orange-800',
    'user_blocked'      => 'bg-red-100 text-red-800',
    'user_unblocked'    => 'bg-purple-100 text-purple-800',
];
$actionIcons = [
    'login'             => 'fa-sign-in-alt',
    'logout'            => 'fa-sign-out-alt',
    'question_asked'    => 'fa-question-circle',
    'profile_updated'   => 'fa-user-edit',
    'password_changed'  => 'fa-key',
    'user_blocked'      => 'fa-ban',
    'user_unblocked'    => 'fa-check-circle',
];
?>
<?php $pageTitle = 'System Logs - Admin Panel'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .log-row { transition: all 0.2s ease; }
        .log-row:hover { background: #f8fafc; }
        .badge { display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 0.72rem; font-weight: 600; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 animate__animated animate__fadeInDown">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-clipboard-list text-indigo-500 mr-2"></i>System Logs</h2>
                    <p class="text-gray-500 mt-1">Total <strong><?php echo $totalRecords; ?></strong> log entries recorded.</p>
                </div>
                <div class="flex gap-3">
                    <div class="text-center px-4 py-2 bg-blue-50 rounded-xl">
                        <div class="text-2xl font-bold text-blue-600"><?php echo $totalRecords; ?></div>
                        <div class="text-xs text-gray-500">Total Events</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 animate__animated animate__fadeIn">
            <form method="GET" action="" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-48">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Filter by Action</label>
                    <select name="action_filter" onchange="this.form.submit()"
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-xl text-gray-700 focus:border-indigo-400 focus:outline-none">
                        <option value="">All Actions</option>
                        <?php foreach ($actions as $a): ?>
                            <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $filterAction === $a['action'] ? 'selected' : ''; ?>>
                                <?php echo ucwords(str_replace('_', ' ', $a['action'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-48">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Filter by Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>"
                           onchange="this.form.submit()"
                           class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-xl text-gray-700 focus:border-indigo-400 focus:outline-none">
                </div>
                <div>
                    <a href="system_logs.php" class="inline-flex items-center px-4 py-2.5 border-2 border-gray-200 rounded-xl text-gray-600 hover:bg-gray-50 transition">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Logs Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden animate__animated animate__fadeInUp">
            <?php if (count($logs) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Time</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">User</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Details</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($logs as $log): ?>
                                <?php
                                $actionKey = $log['action'];
                                $colorClass = $actionColors[$actionKey] ?? 'bg-gray-100 text-gray-700';
                                $iconClass  = $actionIcons[$actionKey] ?? 'fa-circle';
                                ?>
                                <tr class="log-row">
                                    <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">
                                        <div><?php echo date('M j, Y', strtotime($log['created_at'])); ?></div>
                                        <div class="text-xs text-gray-400"><?php echo date('g:i:s A', strtotime($log['created_at'])); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($log['user_name']): ?>
                                            <div class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($log['user_name']); ?></div>
                                            <div class="text-xs text-gray-400"><?php echo htmlspecialchars($log['user_email']); ?></div>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="badge <?php echo $colorClass; ?>">
                                            <i class="fas <?php echo $iconClass; ?> mr-1"></i>
                                            <?php echo ucwords(str_replace('_', ' ', $log['action'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-xs">
                                        <?php echo htmlspecialchars($log['details'] ?? '—'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-400 font-mono">
                                        <?php echo htmlspecialchars($log['ip_address'] ?? '—'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                        <p class="text-sm text-gray-500">
                            Showing <?php echo $offset + 1; ?>–<?php echo min($offset + $perPage, $totalRecords); ?> of <?php echo $totalRecords; ?>
                        </p>
                        <div class="flex gap-2">
                            <?php for ($p = 1; $p <= min($totalPages, 10); $p++): ?>
                                <a href="?page=<?php echo $p; ?>&action_filter=<?php echo urlencode($filterAction); ?>&date=<?php echo urlencode($filterDate); ?>"
                                   class="px-3 py-1.5 rounded-lg text-sm font-medium transition <?php echo $p === $page ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>">
                                    <?php echo $p; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-16">
                    <i class="fas fa-clipboard text-gray-200 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-500 mb-2">No logs found</h3>
                    <p class="text-gray-400">System events will appear here as users interact with the platform.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
