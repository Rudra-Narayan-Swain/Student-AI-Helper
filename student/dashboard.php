<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$user_id = $_SESSION['user_id'];

$total_questions_stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ?");
$total_questions_stmt->bind_param("i", $user_id);
$total_questions_stmt->execute();
$total_questions = $total_questions_stmt->get_result()->fetch_assoc()['count'];

$user_stmt = $conn->prepare("SELECT created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$member_since = date('M Y', strtotime($user_data['created_at']));

$categories   = getCategories();
$questions    = getUserQuestions($user_id);
$userPoints   = getUserPoints($user_id);
$bookmarkCount = getBookmarkCount($user_id);
$challenge    = getTodayChallenge();
$challengeAttempted = $challenge ? hasAttemptedChallenge($user_id, $challenge['id']) : false;

$pageTitle = 'Dashboard — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include '../includes/head.php'; ?>
</head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">

    <!-- Hero Welcome -->
    <div class="hero animate-slideUp">
        <div class="hero-content">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                <div>
                    <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.5rem;">
                        <div style="width:12px;height:12px;border-radius:50%;background:var(--neon-green);box-shadow:0 0 8px var(--neon-green);animation:glowPulse 2s infinite;"></div>
                        <span style="font-size:0.875rem;color:var(--text-muted);">Online & Ready</span>
                    </div>
                    <h1>Welcome back, <span><?php echo htmlspecialchars(explode(' ',$_SESSION['name'])[0]); ?></span>! 🎓</h1>
                    <p style="margin-top:0.4rem;">Ready to learn something amazing today? Let's crush it!</p>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.2rem;">Member since</div>
                    <div style="font-weight:700;color:var(--neon-purple-lt);"><?php echo $member_since; ?></div>
                    <a href="profile.php" class="btn btn-ghost btn-sm" style="margin-top:0.5rem;"><i class="fas fa-edit"></i> Edit Profile</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid-4 mb-4">
        <div class="stat-card stat-purple animate-slideUp delay-1">
            <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
            <div class="stat-value"><?php echo $total_questions; ?></div>
            <div class="stat-label">Questions Asked</div>
            <div class="stat-change"><i class="fas fa-arrow-up"></i> Keep going!</div>
        </div>
        <div class="stat-card stat-cyan animate-slideUp delay-2">
            <div class="stat-icon"><i class="fas fa-star"></i></div>
            <div class="stat-value"><?php echo number_format($userPoints['points'] ?? 0); ?></div>
            <div class="stat-label">Total Points</div>
            <div class="stat-change"><i class="fas fa-layer-group"></i> Level <?php echo $userPoints['level'] ?? 1; ?></div>
        </div>
        <div class="stat-card stat-orange animate-slideUp delay-3">
            <div class="stat-icon"><i class="fas fa-fire"></i></div>
            <div class="stat-value"><?php echo $userPoints['streak_days'] ?? 0; ?></div>
            <div class="stat-label">Day Streak</div>
            <div class="stat-change" style="color:var(--neon-orange);"><i class="fas fa-bolt"></i> Keep the streak!</div>
        </div>
        <div class="stat-card stat-pink animate-slideUp delay-4">
            <div class="stat-icon"><i class="fas fa-bookmark"></i></div>
            <div class="stat-value"><?php echo $bookmarkCount; ?></div>
            <div class="stat-label">Bookmarks</div>
            <div class="stat-change"><a href="bookmarks.php" style="color:var(--neon-pink-lt);">View saved <i class="fas fa-arrow-right"></i></a></div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:2rem;">

        <!-- Left Column -->
        <div>
            <!-- Quick Actions -->
            <div class="card mb-3">
                <div class="card-header">
                    <h3><i class="fas fa-bolt" style="color:var(--neon-yellow);margin-right:0.5rem;"></i>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-grid">
                        <?php
                        $quickActions = [
                            ['ask_question.php','fas fa-plus-circle','Ask AI','rgba(124,58,237,0.2)','var(--neon-purple-lt)'],
                            ['chat.php','fas fa-comments','Chat','rgba(6,182,212,0.2)','var(--neon-cyan-lt)'],
                            ['quizzes.php','fas fa-clipboard-check','Quiz','rgba(16,185,129,0.2)','#6ee7b7'],
                            ['notes.php','fas fa-sticky-note','Notes','rgba(245,158,11,0.2)','#fcd34d'],
                            ['flashcards.php','fas fa-layer-group','Flashcards','rgba(236,72,153,0.2)','var(--neon-pink-lt)'],
                            ['study_planner.php','fas fa-calendar-alt','Planner','rgba(249,115,22,0.2)','#fdba74'],
                            ['leaderboard.php','fas fa-trophy','Ranks','rgba(234,179,8,0.2)','#fde047'],
                            ['discussions.php','fas fa-users','Forum','rgba(99,102,241,0.2)','#a5b4fc'],
                        ];
                        foreach ($quickActions as $qa): ?>
                        <a href="<?php echo $qa[0]; ?>" class="quick-action">
                            <div class="qa-icon" style="background:<?php echo $qa[3]; ?>;color:<?php echo $qa[4]; ?>;">
                                <i class="<?php echo $qa[1]; ?>"></i>
                            </div>
                            <div class="qa-label"><?php echo $qa[2]; ?></div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Exam Categories -->
            <div class="card mb-3">
                <div class="card-header">
                    <h3><i class="fas fa-book-open" style="color:var(--neon-cyan-lt);margin-right:0.5rem;"></i>Exam Categories</h3>
                    <span class="badge badge-cyan"><?php echo count($categories); ?> Available</span>
                </div>
                <div class="card-body">
                    <?php
                    $catConfigs = [
                        ['var(--grad-purple)','fas fa-school','rgba(124,58,237,0.15)'],
                        ['var(--grad-cyan)',  'fas fa-heartbeat','rgba(6,182,212,0.15)'],
                        ['var(--grad-orange)','fas fa-atom','rgba(249,115,22,0.15)'],
                        ['var(--grad-green)', 'fas fa-building-columns','rgba(16,185,129,0.15)'],
                    ];
                    ?>
                    <div class="grid-2">
                        <?php foreach ($categories as $idx => $category):
                            $cfg = $catConfigs[$idx % count($catConfigs)];
                            $sc_stmt = $conn->prepare("SELECT COUNT(*) as count FROM subjects WHERE category_id = ?");
                            $sc_stmt->bind_param("i", $category['id']);
                            $sc_stmt->execute();
                            $sc = $sc_stmt->get_result()->fetch_assoc()['count'];
                        ?>
                        <a href="ask_question.php?category=<?php echo $category['id']; ?>" class="category-card" style="--cat-grad:<?php echo $cfg[0]; ?>;">
                            <div class="cat-icon" style="background:<?php echo $cfg[2]; ?>;border-color:<?php echo str_replace('0.15','0.3',$cfg[2]); ?>;">
                                <i class="<?php echo $cfg[1]; ?>" style="background:<?php echo $cfg[0]; ?>;-webkit-background-clip:text;-webkit-text-fill-color:transparent;"></i>
                            </div>
                            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                            <p><?php echo $sc; ?> subjects &bull; Tap to start</p>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Daily Challenge -->
            <?php if ($challenge): ?>
            <div class="challenge-card mb-3 animate-slideIn">
                <div style="position:relative;z-index:1;">
                    <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.75rem;">
                        <span style="font-size:1.4rem;">⚡</span>
                        <h3 style="font-size:1rem;color:#fcd34d;">Daily Challenge</h3>
                        <?php if ($challengeAttempted): ?>
                        <span class="badge badge-green" style="margin-left:auto;"><i class="fas fa-check"></i> Done</span>
                        <?php endif; ?>
                    </div>
                    <p style="font-size:0.875rem;color:#fde68a;margin-bottom:1rem;"><?php echo htmlspecialchars(substr($challenge['question_text'],0,80)); ?>...</p>
                    <a href="daily_challenge.php" class="btn btn-orange btn-sm">
                        <?php echo $challengeAttempted ? '<i class="fas fa-eye"></i> View Results' : '<i class="fas fa-bolt"></i> Take Challenge'; ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Questions -->
            <div class="card animate-slideIn delay-1">
                <div class="card-header">
                    <h3><i class="fas fa-clock" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Recent</h3>
                    <span class="badge badge-purple"><?php echo count($questions); ?></span>
                </div>
                <div style="max-height:400px;overflow-y:auto;">
                    <?php if (count($questions) > 0):
                        foreach (array_slice($questions, 0, 6) as $q): ?>
                    <div class="list-item">
                        <div class="list-item-icon" style="background:rgba(124,58,237,0.15);color:var(--neon-purple-lt);">
                            <i class="fas fa-question"></i>
                        </div>
                        <div class="list-item-body">
                            <div class="list-item-title truncate"><?php echo htmlspecialchars(substr($q['question_text'],0,55)); ?>...</div>
                            <div class="list-item-sub"><?php echo htmlspecialchars($q['subject_name']); ?> &bull; <?php echo date('M j',strtotime($q['created_at'])); ?></div>
                        </div>
                        <div class="list-item-action">
                            <a href="view_answer.php?id=<?php echo $q['id']; ?>" class="btn btn-ghost btn-sm btn-icon" title="View Answer">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No questions yet.<br><a href="ask_question.php" style="color:var(--neon-purple-lt);">Ask your first one!</a></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (count($questions) > 0): ?>
                <div class="card-footer">
                    <a href="history.php" class="btn btn-outline btn-sm btn-full">
                        <i class="fas fa-history"></i> View All Questions
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Level Progress -->
            <div class="card mt-3 animate-slideIn delay-2">
                <div class="card-body">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
                        <div>
                            <div style="font-weight:700;color:var(--text-primary);">Level <?php echo $userPoints['level'] ?? 1; ?></div>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?php echo number_format($userPoints['points'] ?? 0); ?> XP earned</div>
                        </div>
                        <div style="font-size:1.75rem;">🏆</div>
                    </div>
                    <?php
                    $lvl = $userPoints['level'] ?? 1;
                    $pts = $userPoints['points'] ?? 0;
                    $nextLvlPts = $lvl * 100;
                    $progress = min(100, round(($pts % 100) / $nextLvlPts * 100));
                    ?>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar progress-glow" style="width:<?php echo $progress; ?>%;"></div>
                    </div>
                    <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.4rem;"><?php echo $progress; ?>% to Level <?php echo $lvl+1; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// Animate stat numbers
document.querySelectorAll('.stat-value').forEach(function(el) {
    const target = parseInt(el.textContent.replace(/,/g,'')) || 0;
    if (target === 0) return;
    let start = 0;
    const dur = 1200;
    const step = (timestamp) => {
        if (!step.start) step.start = timestamp;
        const prog = Math.min((timestamp - step.start) / dur, 1);
        el.textContent = Math.floor(prog * target).toLocaleString();
        if (prog < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});
</script>
</body>
</html>