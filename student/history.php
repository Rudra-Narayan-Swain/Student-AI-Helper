<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
$user_id = $_SESSION['user_id'];
$questions = getUserQuestions($user_id);

// Filter & search
$search = sanitizeInput($_GET['search'] ?? '');
$filterCat = intval($_GET['category'] ?? 0);
$categories = getCategories();

if ($search || $filterCat) {
    $questions = array_filter($questions, function($q) use ($search, $filterCat) {
        $matchSearch = !$search || stripos($q['question_text'], $search) !== false;
        $matchCat = !$filterCat || $q['category_id'] == $filterCat;
        return $matchSearch && $matchCat;
    });
}
$pageTitle = 'Question History — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> History</div>
            <h1>Question <span>History</span></h1>
        </div>
        <a href="ask_question.php" class="btn btn-primary"><i class="fas fa-plus-circle"></i> New Question</a>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body" style="padding:1rem 1.5rem;">
            <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
                <div class="form-control-icon" style="flex:1;min-width:200px;">
                    <i class="fas fa-search form-icon"></i>
                    <input type="text" name="search" class="form-control" placeholder="Search questions..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <select name="category" class="form-control" style="width:auto;min-width:160px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $filterCat == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <?php if ($search || $filterCat): ?>
                <a href="history.php" class="btn btn-ghost"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Summary Bar -->
    <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem;">
        <span class="badge badge-purple"><i class="fas fa-list"></i> <?php echo count($questions); ?> questions</span>
        <?php if ($search): ?><span class="badge badge-cyan">Search: "<?php echo htmlspecialchars($search); ?>"</span><?php endif; ?>
    </div>

    <!-- Questions List -->
    <?php if (count($questions) > 0): ?>
    <div style="display:flex;flex-direction:column;gap:0.75rem;">
        <?php foreach ($questions as $i => $q): ?>
        <div class="card animate-slideUp" style="animation-delay:<?php echo ($i % 10) * 0.04; ?>s;">
            <div class="card-body" style="padding:1.25rem 1.5rem;">
                <div style="display:flex;align-items:flex-start;gap:1rem;">
                    <div style="width:42px;height:42px;border-radius:12px;background:rgba(124,58,237,0.15);border:1px solid rgba(124,58,237,0.25);display:flex;align-items:center;justify-content:center;color:var(--neon-purple-lt);flex-shrink:0;font-size:1rem;">
                        <i class="fas fa-question"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.9375rem;font-weight:600;color:var(--text-primary);margin-bottom:0.4rem;line-height:1.4;">
                            <?php echo htmlspecialchars($q['question_text']); ?>
                        </div>
                        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                            <span class="badge badge-purple"><?php echo htmlspecialchars($q['category_name']); ?></span>
                            <span class="badge badge-cyan"><?php echo htmlspecialchars($q['subject_name']); ?></span>
                            <span style="font-size:0.75rem;color:var(--text-muted);"><i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($q['created_at'])); ?></span>
                            <?php if (!empty($q['ai_response'])): ?>
                            <span class="badge badge-green"><i class="fas fa-robot"></i> Answered</span>
                            <?php else: ?>
                            <span class="badge badge-yellow"><i class="fas fa-clock"></i> Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:0.5rem;flex-shrink:0;">
                        <a href="view_answer.php?id=<?php echo $q['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i> View</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="empty-state" style="padding:4rem 2rem;">
            <i class="fas fa-inbox" style="color:var(--neon-purple-lt);opacity:0.5;"></i>
            <p style="font-size:1rem;margin-bottom:1.5rem;">No questions found <?php echo ($search || $filterCat) ? 'matching your filters' : 'yet'; ?>.</p>
            <a href="ask_question.php" class="btn btn-primary btn-lg"><i class="fas fa-plus-circle"></i> Ask Your First Question</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>