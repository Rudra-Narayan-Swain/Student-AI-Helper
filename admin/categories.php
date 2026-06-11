<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

// Fetch all categories and subjects from the database
$stmt = $conn->prepare("SELECT c.id, c.name as category_name, c.status as category_status, s.id as subject_id, s.name as subject_name, s.status as subject_status FROM categories c LEFT JOIN subjects s ON c.id = s.category_id ORDER BY c.name, s.name");
$stmt->execute();
$result = $stmt->get_result();
$category_data = ($result !== false) ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Organize data by category
$categories = [];
foreach ($category_data as $row) {
    $cat_id = $row['id'];
    if (!isset($categories[$cat_id])) {
        $categories[$cat_id] = [
            'id' => $row['id'],
            'name' => $row['category_name'],
            'status' => $row['category_status'],
            'subjects' => []
        ];
    }
    
    if ($row['subject_id']) {
        $categories[$cat_id]['subjects'][] = [
            'id' => $row['subject_id'],
            'name' => $row['subject_name'],
            'status' => $row['subject_status']
        ];
    }
}
?>

<?php $pageTitle = 'Categories Management - AI Learning Platform'; ?>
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
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Categories Management</h2>
            <p class="text-gray-600">Manage exam categories and subjects.</p>
        </div>

        <!-- Categories List -->
        <div class="space-y-6">
            <?php foreach ($categories as $category): ?>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($category['name']); ?></h3>
                        <span class="px-2 py-1 text-xs rounded <?php echo $category['status'] == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo $category['status'] == 1 ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                    
                    <div class="mt-4">
                        <h4 class="font-medium text-gray-700 mb-2">Subjects:</h4>
                        <?php if (count($category['subjects']) > 0): ?>
                            <ul class="list-disc pl-5 space-y-1">
                                <?php foreach ($category['subjects'] as $subject): ?>
                                    <li class="flex justify-between">
                                        <span><?php echo htmlspecialchars($subject['name']); ?></span>
                                        <span class="px-2 py-1 text-xs rounded <?php echo $subject['status'] == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $subject['status'] == 1 ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-gray-500 text-sm">No subjects in this category.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-6">
            <a href="dashboard.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>