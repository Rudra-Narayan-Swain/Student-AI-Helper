<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Pagination
$perPage = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Filters
$filterCategory = intval($_GET['category'] ?? 0);
$filterSubject  = intval($_GET['subject'] ?? 0);

// Build query
$where = "WHERE q.user_id = ?";
$params = [$user_id];
$types  = "i";

if ($filterCategory > 0) {
    $where .= " AND q.category_id = ?";
    $params[] = $filterCategory;
    $types .= "i";
}
if ($filterSubject > 0) {
    $where .= " AND q.subject_id = ?";
    $params[] = $filterSubject;
    $types .= "i";
}

// Count total
$countSql = "SELECT COUNT(*) as c FROM questions q $where";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['c'];
$totalPages = ceil($totalRecords / $perPage);

// Fetch questions
$sql = "SELECT q.*, c.name as category_name, s.name as subject_name
        FROM questions q
        JOIN categories c ON q.category_id = c.id
        JOIN subjects s ON q.subject_id = s.id
        $where
        ORDER BY q.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$types .= "ii";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = getCategories();
$pageTitle = 'Question History - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .question-row { transition: all 0.2s ease; }
        .question-row:hover { background: #f8fafc; transform: translateX(4px); }
        .badge { display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-blue   { background: #dbeafe; color: #1d4ed8; }
        .badge-purple { background: #ede9fe; color: #6d28d9; }
        .badge-green  { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 animate__animated animate__fadeInDown">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-history text-purple-500 mr-2"></i>Question History</h2>
                    <p class="text-gray-500 mt-1">You have asked <strong><?php echo $totalRecords; ?></strong> question<?php echo $totalRecords !== 1 ? 's' : ''; ?> total.</p>
                </div>
                <a href="ask_question.php" class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-purple-500 to-blue-600 text-white rounded-xl font-medium hover:shadow-lg transition">
                    <i class="fas fa-plus mr-2"></i>Ask New Question
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 animate__animated animate__fadeIn">
            <form method="GET" action="" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-48">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Filter by Category</label>
                    <select name="category" id="filterCategory" onchange="this.form.submit()"
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-xl text-gray-700 focus:border-purple-400 focus:outline-none">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $filterCategory == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <a href="history.php" class="inline-flex items-center px-4 py-2.5 border-2 border-gray-200 rounded-xl text-gray-600 hover:bg-gray-50 transition">
                        <i class="fas fa-times mr-2"></i>Clear Filters
                    </a>
                </div>
            </form>
        </div>

        <!-- Questions Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden animate__animated animate__fadeInUp">
            <?php if (count($questions) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Question</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Subject</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($questions as $i => $q): ?>
                                <tr class="question-row">
                                    <td class="px-6 py-4 text-sm text-gray-400"><?php echo $offset + $i + 1; ?></td>
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-medium text-gray-800 max-w-xs">
                                            <?php echo htmlspecialchars(substr($q['question_text'], 0, 80)) . (strlen($q['question_text']) > 80 ? '...' : ''); ?>
                                        </p>
                                        <?php if ($q['ai_response']): ?>
                                            <span class="badge badge-green mt-1"><i class="fas fa-check mr-1"></i>Answered</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:#fef3c7;color:#92400e;"><i class="fas fa-clock mr-1"></i>Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4"><span class="badge badge-blue"><?php echo htmlspecialchars($q['category_name']); ?></span></td>
                                    <td class="px-6 py-4"><span class="badge badge-purple"><?php echo htmlspecialchars($q['subject_name']); ?></span></td>
                                    <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">
                                        <i class="fas fa-calendar mr-1"></i><?php echo date('M j, Y', strtotime($q['created_at'])); ?>
                                        <br><span class="text-xs text-gray-400"><?php echo date('g:i A', strtotime($q['created_at'])); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="view_answer.php?id=<?php echo $q['id']; ?>"
                                           class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-sm hover:bg-blue-100 transition">
                                            <i class="fas fa-eye mr-1"></i>View
                                        </a>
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
                            Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $perPage, $totalRecords); ?> of <?php echo $totalRecords; ?>
                        </p>
                        <div class="flex gap-2">
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a href="?page=<?php echo $p; ?>&category=<?php echo $filterCategory; ?>"
                                   class="px-3 py-1.5 rounded-lg text-sm font-medium transition <?php echo $p === $page ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>">
                                    <?php echo $p; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-16">
                    <i class="fas fa-inbox text-gray-200 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-500 mb-2">No questions found</h3>
                    <p class="text-gray-400 mb-6">
                        <?php echo ($filterCategory > 0) ? 'No questions match your filter.' : "You haven't asked any questions yet."; ?>
                    </p>
                    <a href="ask_question.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-purple-500 to-blue-600 text-white rounded-xl font-medium hover:shadow-lg transition">
                        <i class="fas fa-plus mr-2"></i>Ask Your First Question
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>