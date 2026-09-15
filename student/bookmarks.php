<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$bookmarks = getUserBookmarks($user_id, 50);
$total = getBookmarkCount($user_id);
$pageTitle = 'Bookmarks — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Bookmarks</div>
            <h1>Saved <span>Bookmarks</span></h1>
        </div>
        <span class="badge badge-pink" style="font-size:0.9rem;padding:0.5rem 1rem;">
            <i class="fas fa-bookmark"></i> <?php echo $total; ?> Saved
        </span>
    </div>

    <?php if (!empty($bookmarks)): ?>
    <div style="display:flex;flex-direction:column;gap:0.75rem;">
        <?php foreach ($bookmarks as $i => $bm): ?>
        <div class="card animate-slideUp" style="animation-delay:<?php echo ($i % 10) * 0.04; ?>s;">
            <div class="card-body" style="padding:1.25rem 1.5rem;">
                <div style="display:flex;align-items:flex-start;gap:1rem;">
                    <div style="width:42px;height:42px;border-radius:12px;background:rgba(236,72,153,0.15);border:1px solid rgba(236,72,153,0.25);display:flex;align-items:center;justify-content:center;color:var(--neon-pink-lt);flex-shrink:0;">
                        <i class="fas fa-bookmark"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.9375rem;font-weight:600;color:var(--text-primary);margin-bottom:0.4rem;">
                            <?php echo htmlspecialchars($bm['question_text']); ?>
                        </div>
                        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                            <span class="badge badge-purple"><?php echo htmlspecialchars($bm['category_name']); ?></span>
                            <span class="badge badge-cyan"><?php echo htmlspecialchars($bm['subject_name']); ?></span>
                            <span style="font-size:0.75rem;color:var(--text-muted);"><i class="fas fa-heart"></i> Saved <?php echo date('M j', strtotime($bm['bookmarked_at'])); ?></span>
                        </div>
                    </div>
                    <div style="display:flex;gap:0.5rem;flex-shrink:0;">
                        <a href="view_answer.php?id=<?php echo $bm['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i> View</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="empty-state" style="padding:4rem 2rem;">
            <i class="fas fa-bookmark" style="color:var(--neon-pink-lt);opacity:0.4;"></i>
            <p style="font-size:1rem;margin-bottom:1.5rem;">No bookmarks yet.<br>Save questions by clicking the bookmark icon when viewing answers.</p>
            <a href="history.php" class="btn btn-primary btn-lg"><i class="fas fa-history"></i> Browse Your Questions</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
