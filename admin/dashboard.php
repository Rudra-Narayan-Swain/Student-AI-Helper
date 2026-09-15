<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireLogin();
if (!isAdmin()) { header("Location: ../student/dashboard.php"); exit(); }

function getTableCount($conn, $table, $condition = '') {
    $sql = "SELECT COUNT(*) as c FROM " . $table;
    if ($condition) $sql .= " WHERE " . $condition;
    $res = $conn->query($sql);
    return ($res !== false) ? $res->fetch_assoc()['c'] : 0;
}

$total_users       = getTableCount($conn, 'users', "role = 'user'");
$total_questions   = getTableCount($conn, 'questions');
$total_quizzes     = getTableCount($conn, 'quizzes');
$total_discussions = getTableCount($conn, 'discussions');
$total_notes       = getTableCount($conn, 'notes');
$total_flashcards  = getTableCount($conn, 'flashcards');

$recent_q_res = $conn->query("SELECT q.id, q.question_text, u.name as user_name, q.created_at FROM questions q JOIN users u ON q.user_id = u.id ORDER BY q.created_at DESC LIMIT 8");
$recent_questions = ($recent_q_res !== false) ? $recent_q_res->fetch_all(MYSQLI_ASSOC) : [];

$recent_users_res = $conn->query("SELECT id, name, email, created_at FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5");
$recent_users = ($recent_users_res !== false) ? $recent_users_res->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Admin Dashboard — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $cssPath = '../assets/css/style.css'; include '../includes/head.php'; ?>
</head>
<body>

<?php include '../includes/admin_nav.php'; ?>

<div class="container main-content">
    <!-- Hero -->
    <div class="hero mb-4 animate-slideUp" style="background:linear-gradient(135deg,#1a0a2e,#0a1628);">
        <div class="hero-content">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                <div>
                    <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.5rem;">
                        <span style="padding:0.3rem 0.75rem;background:rgba(220,38,38,0.2);border:1px solid rgba(220,38,38,0.35);border-radius:100px;font-size:0.75rem;font-weight:700;color:#fca5a5;">
                            <i class="fas fa-shield-alt"></i> ADMIN
                        </span>
                    </div>
                    <h1 style="font-size:1.75rem;">Welcome, <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>! 🛡️</h1>
                    <p>Platform overview &mdash; <?php echo date('D, M j Y g:i A'); ?></p>
                </div>
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                    <a href="ai_settings.php" class="btn btn-primary"><i class="fas fa-robot"></i> AI Settings</a>
                    <a href="manage_users.php" class="btn btn-cyan"><i class="fas fa-users"></i> Manage Users</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid-4 mb-4">
        <div class="stat-card stat-purple animate-slideUp delay-1">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">Students</div>
            <div class="stat-change"><a href="manage_users.php" style="color:var(--neon-purple-lt);">Manage →</a></div>
        </div>
        <div class="stat-card stat-cyan animate-slideUp delay-2">
            <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
            <div class="stat-value"><?php echo $total_questions; ?></div>
            <div class="stat-label">Questions</div>
            <div class="stat-change"><a href="questions.php" style="color:var(--neon-cyan-lt);">View all →</a></div>
        </div>
        <div class="stat-card stat-green animate-slideUp delay-3">
            <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
            <div class="stat-value"><?php echo $total_quizzes; ?></div>
            <div class="stat-label">Quizzes Taken</div>
            <div class="stat-change"><i class="fas fa-chart-line"></i> Total</div>
        </div>
        <div class="stat-card stat-pink animate-slideUp delay-4">
            <div class="stat-icon"><i class="fas fa-comments"></i></div>
            <div class="stat-value"><?php echo $total_discussions; ?></div>
            <div class="stat-label">Discussions</div>
            <div class="stat-change"><a href="discussions.php" style="color:var(--neon-pink-lt);">Moderate →</a></div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:2rem;">
        <!-- Admin Menu Grid -->
        <div>
            <div class="card mb-3">
                <div class="card-header">
                    <h3><i class="fas fa-th-large" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Management Menu</h3>
                </div>
                <div class="card-body">
                    <?php
                    $menuItems = [
                        ['manage_users.php','fas fa-users','User Management','Manage registered students, block/unblock accounts','var(--grad-purple)','rgba(124,58,237,0.15)'],
                        ['ai_settings.php','fas fa-robot','AI Settings','Configure API keys and model selection','var(--grad-cyan)','rgba(6,182,212,0.15)'],
                        ['questions.php','fas fa-question-circle','Questions','Browse all student questions','var(--grad-green)','rgba(16,185,129,0.15)'],
                        ['categories.php','fas fa-tags','Categories','Manage exam categories and subjects','var(--grad-yellow)','rgba(245,158,11,0.15)'],
                        ['daily_challenges.php','fas fa-bolt','Daily Challenges','Create and manage daily questions','var(--grad-orange)','rgba(249,115,22,0.15)'],
                        ['discussions.php','fas fa-comments','Forum Moderation','Review and moderate student discussions','var(--grad-pink)','rgba(236,72,153,0.15)'],
                        ['analytics.php','fas fa-chart-bar','Analytics','Platform usage charts and insights','var(--grad-purple)','rgba(124,58,237,0.15)'],
                        ['test_ai.php','fas fa-vial','Test AI','Test AI connection with sample prompts','var(--grad-cyan)','rgba(6,182,212,0.15)'],
                        ['animation_settings.php','fas fa-film','Animation','Manage animation settings','var(--grad-pink)','rgba(236,72,153,0.15)'],
                        ['system_logs.php','fas fa-clipboard-list','System Logs','View audit trail and events','var(--grad-green)','rgba(16,185,129,0.15)'],
                    ];
                    ?>
                    <div class="grid-auto" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr));">
                        <?php foreach ($menuItems as $i => $m): ?>
                        <a href="<?php echo $m[0]; ?>" class="category-card animate-slideUp" style="--cat-grad:<?php echo $m[4]; ?>;animation-delay:<?php echo $i*0.04; ?>s;">
                            <div class="cat-icon" style="background:<?php echo $m[5]; ?>;border-color:<?php echo str_replace('0.15','0.3',$m[5]); ?>;">
                                <i class="<?php echo $m[1]; ?>" style="background:<?php echo $m[4]; ?>;-webkit-background-clip:text;-webkit-text-fill-color:transparent;"></i>
                            </div>
                            <h3 style="font-size:0.9375rem;"><?php echo $m[2]; ?></h3>
                            <p style="font-size:0.8rem;"><?php echo $m[3]; ?></p>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Activity -->
        <div>
            <!-- Recent Questions -->
            <div class="card mb-3 animate-slideIn">
                <div class="card-header">
                    <h3><i class="fas fa-clock" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Recent Questions</h3>
                    <span class="badge badge-purple"><?php echo count($recent_questions); ?></span>
                </div>
                <div style="max-height:380px;overflow-y:auto;">
                    <?php foreach ($recent_questions as $q): ?>
                    <div class="list-item">
                        <div class="list-item-icon" style="background:rgba(124,58,237,0.15);color:var(--neon-purple-lt);font-size:0.875rem;">
                            <i class="fas fa-question"></i>
                        </div>
                        <div class="list-item-body">
                            <div class="list-item-title truncate"><?php echo htmlspecialchars(substr($q['question_text'],0,50)); ?>...</div>
                            <div class="list-item-sub">by <?php echo htmlspecialchars($q['user_name']); ?> &bull; <?php echo date('M j', strtotime($q['created_at'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($recent_questions)): ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i><p>No questions yet</p></div>
                    <?php endif; ?>
                </div>
                <div class="card-footer"><a href="questions.php" class="btn btn-outline btn-sm btn-full"><i class="fas fa-eye"></i> View All</a></div>
            </div>

            <!-- New Users -->
            <?php if (!empty($recent_users)): ?>
            <div class="card animate-slideIn delay-1">
                <div class="card-header">
                    <h3><i class="fas fa-user-plus" style="color:var(--neon-green);margin-right:0.5rem;"></i>New Students</h3>
                </div>
                <?php foreach ($recent_users as $u): ?>
                <div class="list-item">
                    <div style="width:36px;height:36px;border-radius:50%;background:var(--grad-purple);display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
                        <?php echo strtoupper(substr($u['name'],0,1)); ?>
                    </div>
                    <div class="list-item-body">
                        <div class="list-item-title"><?php echo htmlspecialchars($u['name']); ?></div>
                        <div class="list-item-sub"><?php echo date('M j', strtotime($u['created_at'])); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="card-footer"><a href="manage_users.php" class="btn btn-outline btn-sm btn-full"><i class="fas fa-users"></i> Manage All</a></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
document.querySelectorAll('.stat-value').forEach(function(el) {
    const t = parseInt(el.textContent) || 0;
    if (!t) return;
    let s = 0; const dur = 1000;
    const step = ts => {
        if (!step.t) step.t = ts;
        const p = Math.min((ts - step.t) / dur, 1);
        el.textContent = Math.floor(p * t);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});
</script>
</body>
</html>