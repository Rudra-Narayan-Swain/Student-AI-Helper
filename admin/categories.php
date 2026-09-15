<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

$message = '';
$error = '';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, status) VALUES (?, 1)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $message = "Category added successfully!";
            } else {
                $error = "Failed to add category.";
            }
        }
    } elseif ($_POST['action'] === 'add_subject') {
        $name = trim($_POST['name'] ?? '');
        $cat_id = (int)($_POST['category_id'] ?? 0);
        if (!empty($name) && $cat_id > 0) {
            $stmt = $conn->prepare("INSERT INTO subjects (name, category_id, status) VALUES (?, ?, 1)");
            $stmt->bind_param("si", $name, $cat_id);
            if ($stmt->execute()) {
                $message = "Subject added successfully!";
            } else {
                $error = "Failed to add subject.";
            }
        }
    }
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

$pageTitle = 'Categories & Subjects — Admin Panel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $cssPath = '../assets/css/style.css'; include '../includes/head.php'; ?>
    <style>
        .form-input {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.12);
            color: #f1f5f9;
            border-radius: 8px;
            padding: 0.6rem 0.85rem;
            font-size: 0.9rem;
            outline: none;
        }
        .form-input:focus {
            border-color: var(--neon-purple);
            background: rgba(255,255,255,0.08);
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container main-content">
        <!-- Hero -->
        <div style="background: linear-gradient(135deg, #1a0a2e, #0d1b3e, #0a1628); border-radius: 1.25rem; padding: 2rem 2.25rem; margin-bottom: 1.75rem; border: 1px solid rgba(245,158,11,0.2); box-shadow: 0 0 40px rgba(245,158,11,0.08);" class="animate-slideUp">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem;">
                        <span style="padding: 0.25rem 0.75rem; background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.35); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #fcd34d;">
                            <i class="fas fa-tags"></i> CURRICULUM TAXONOMY
                        </span>
                        <span style="padding: 0.25rem 0.75rem; background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.25); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #6ee7b7;">
                            <?php echo count($categories); ?> Categories
                        </span>
                    </div>
                    <h1 style="font-size: 1.75rem; margin-bottom: 0.3rem;">Categories & <span style="background: var(--grad-yellow); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Subjects</span> 🏷️</h1>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">Organize learning tracks, exams, and topics for students</p>
                </div>
                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="questions.php" class="btn btn-ghost btn-sm"><i class="fas fa-question-circle"></i> Questions</a>
                    <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
                </div>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div style="background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); border-radius: 12px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; color: #6ee7b7;" class="animate-slideUp">
                <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); border-radius: 12px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; color: #fca5a5;" class="animate-slideUp">
                <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Quick Add Category Form -->
        <div class="card mb-3 animate-slideUp">
            <div class="card-header">
                <h3><i class="fas fa-plus-circle" style="color: var(--neon-purple-lt); margin-right: 0.5rem;"></i>Create New Category</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <input type="hidden" name="action" value="add_category">
                    <input type="text" name="name" placeholder="Category Name (e.g., Computer Science, Mathematics)" class="form-input" style="flex: 1; min-width: 260px;" required>
                    <button type="submit" class="btn btn-primary btn-sm" style="padding: 0.6rem 1.25rem;">
                        <i class="fas fa-plus mr-1"></i> Add Category
                    </button>
                </form>
            </div>
        </div>

        <!-- Categories Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1.25rem;">
            <?php foreach ($categories as $category): ?>
                <div class="card animate-slideUp" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h3 style="font-size: 1.1rem;"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <span class="badge <?php echo $category['status'] == 1 ? 'badge-green' : 'badge-pink'; ?>">
                                <?php echo $category['status'] == 1 ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h4 style="font-size: 0.8rem; text-transform: uppercase; color: #94a3b8; margin-bottom: 0.75rem;">Subjects (<?php echo count($category['subjects']); ?>)</h4>
                            <?php if (count($category['subjects']) > 0): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.4rem; margin-bottom: 1rem;">
                                    <?php foreach ($category['subjects'] as $subject): ?>
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.45rem 0.75rem; background: rgba(255,255,255,0.03); border-radius: 8px; border: 1px solid rgba(255,255,255,0.06);">
                                            <span style="font-size: 0.875rem; color: #e2e8f0;"><?php echo htmlspecialchars($subject['name']); ?></span>
                                            <span style="font-size: 0.7rem; padding: 0.15rem 0.5rem; border-radius: 100px; background: rgba(16,185,129,0.12); color: #6ee7b7; border: 1px solid rgba(16,185,129,0.25);">Active</span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem; font-style: italic;">No subjects added yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Add Subject to this Category -->
                    <div style="padding: 1rem 1.25rem; background: rgba(255,255,255,0.02); border-top: 1px solid rgba(255,255,255,0.06); border-radius: 0 0 16px 16px;">
                        <form method="POST" action="" style="display: flex; gap: 0.5rem;">
                            <input type="hidden" name="action" value="add_subject">
                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                            <input type="text" name="name" placeholder="Add subject..." class="form-input" style="flex: 1; padding: 0.4rem 0.65rem; font-size: 0.8rem;" required>
                            <button type="submit" class="btn btn-ghost btn-sm" style="padding: 0.4rem 0.75rem; font-size: 0.8rem; border-color: rgba(255,255,255,0.15);">
                                <i class="fas fa-plus"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>