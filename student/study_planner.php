<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$plans = getUserStudyPlans($userId);
$categories = getCategories();
$pageTitle = 'Study Planner - AI Learning Platform';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_plan'])) {
    $title = sanitizeInput($_POST['title']);
    $categoryId = intval($_POST['category_id']);
    $examDate = $_POST['exam_date'];
    if ($title && $categoryId && $examDate) {
        $planId = createStudyPlan($userId, $categoryId, $examDate, $title);
        header("Location: plan_detail.php?id=" . $planId);
        exit();
    }
}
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
            <h2 class="text-3xl font-bold text-gray-800"><i class="fas fa-calendar-alt text-orange-500 mr-2"></i>Study Planner</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <?php if (count($plans) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($plans as $plan):
                        $progress = $plan['total_tasks'] > 0 ? round(($plan['completed_tasks'] / $plan['total_tasks']) * 100) : 0;
                        $daysLeft = max(0, (int)((strtotime($plan['exam_date']) - time()) / 86400));
                    ?>
                    <a href="plan_detail.php?id=<?php echo $plan['id']; ?>" class="block bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($plan['title']); ?></h3>
                                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($plan['category_name']); ?></span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-bold <?php echo $daysLeft <= 7 ? 'text-red-500' : 'text-gray-700'; ?>"><?php echo $daysLeft; ?> days left</span>
                                <p class="text-xs text-gray-500">Exam: <?php echo date('M j, Y', strtotime($plan['exam_date'])); ?></p>
                            </div>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-green-500 h-3 rounded-full transition-all" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2"><?php echo $plan['completed_tasks']; ?>/<?php echo $plan['total_tasks']; ?> tasks completed (<?php echo $progress; ?>%)</p>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
                    <i class="fas fa-calendar-alt text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No study plans yet</h3>
                    <p class="text-gray-500">Create a plan and AI will generate a personalized schedule</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Create Plan -->
            <div>
                <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fas fa-plus-circle text-orange-500 mr-2"></i>New Study Plan</h3>
                    <form method="POST">
                        <input type="hidden" name="create_plan" value="1">
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Plan Title</label>
                            <input type="text" name="title" placeholder="e.g., NEET 2025 Preparation" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                        </div>
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                            <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                                <option value="">Select</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Exam Date</label>
                            <input type="date" name="exam_date" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                        </div>
                        <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white py-3 rounded-lg font-medium transition">
                            <i class="fas fa-magic mr-1"></i>Generate Plan with AI
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
