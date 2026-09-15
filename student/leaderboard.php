<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$userPoints = getUserPoints($user_id);
$bookmarkCount = getBookmarkCount($user_id);

// Leaderboard data
$lbStmt = $conn->query("SELECT u.name, up.points, up.level, up.streak_days FROM user_points up JOIN users u ON up.user_id = u.id WHERE u.status = 'active' ORDER BY up.points DESC LIMIT 20");
$leaderboard = $lbStmt ? $lbStmt->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Leaderboard — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Leaderboard</div>
            <h1>🏆 <span>Leaderboard</span></h1>
        </div>
        <div class="badge badge-yellow" style="font-size:0.875rem;padding:0.4rem 1rem;">
            <i class="fas fa-users"></i> <?php echo count($leaderboard); ?> Students
        </div>
    </div>

    <!-- My rank card -->
    <?php
    $myRank = 0;
    foreach ($leaderboard as $ri => $lr) {
        if ($lr['name'] === $_SESSION['name']) { $myRank = $ri + 1; break; }
    }
    ?>
    <div class="card mb-3" style="background:rgba(124,58,237,0.1);border-color:rgba(124,58,237,0.3);">
        <div class="card-body">
            <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                <div style="font-size:2rem;">🎯</div>
                <div>
                    <div style="font-weight:700;font-size:1rem;">Your Rank</div>
                    <div style="color:var(--text-muted);font-size:0.875rem;">Keep earning points to climb!</div>
                </div>
                <div style="margin-left:auto;display:flex;gap:1.5rem;flex-wrap:wrap;">
                    <div style="text-align:center;">
                        <div style="font-size:1.5rem;font-weight:800;color:var(--neon-purple-lt);"><?php echo $myRank ?: '—'; ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);">Rank</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:1.5rem;font-weight:800;color:var(--neon-yellow);"><?php echo number_format($userPoints['points'] ?? 0); ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);">Points</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:1.5rem;font-weight:800;color:var(--neon-cyan-lt);"><?php echo $userPoints['level'] ?? 1; ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);">Level</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top 3 Podium -->
    <?php if (count($leaderboard) >= 3): ?>
    <div style="display:flex;align-items:flex-end;justify-content:center;gap:1rem;margin-bottom:2rem;">
        <!-- 2nd -->
        <div style="text-align:center;flex:1;max-width:160px;">
            <div style="font-size:2rem;margin-bottom:0.5rem;">🥈</div>
            <div style="background:rgba(148,163,184,0.15);border:1px solid rgba(148,163,184,0.3);border-radius:var(--radius-lg);padding:1rem 0.5rem;height:130px;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <div class="nav-avatar" style="background:linear-gradient(135deg,#94a3b8,#64748b);margin-bottom:0.5rem;"><?php echo strtoupper(substr($leaderboard[1]['name'],0,1)); ?></div>
                <div style="font-weight:700;font-size:0.875rem;color:var(--text-primary);"><?php echo htmlspecialchars(explode(' ',$leaderboard[1]['name'])[0]); ?></div>
                <div style="font-size:0.8rem;color:#94a3b8;font-weight:700;"><?php echo number_format($leaderboard[1]['points']); ?> pts</div>
            </div>
        </div>
        <!-- 1st -->
        <div style="text-align:center;flex:1;max-width:180px;">
            <div style="font-size:2.5rem;margin-bottom:0.5rem;">👑</div>
            <div style="background:rgba(245,158,11,0.15);border:2px solid rgba(245,158,11,0.4);border-radius:var(--radius-lg);padding:1rem 0.5rem;height:160px;display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:0 0 30px rgba(245,158,11,0.2);">
                <div class="nav-avatar" style="background:linear-gradient(135deg,#f59e0b,#d97706);width:48px;height:48px;font-size:1.25rem;margin-bottom:0.5rem;"><?php echo strtoupper(substr($leaderboard[0]['name'],0,1)); ?></div>
                <div style="font-weight:800;font-size:1rem;color:#fcd34d;"><?php echo htmlspecialchars(explode(' ',$leaderboard[0]['name'])[0]); ?></div>
                <div style="font-size:0.875rem;color:#fde68a;font-weight:700;"><?php echo number_format($leaderboard[0]['points']); ?> pts</div>
            </div>
        </div>
        <!-- 3rd -->
        <div style="text-align:center;flex:1;max-width:160px;">
            <div style="font-size:2rem;margin-bottom:0.5rem;">🥉</div>
            <div style="background:rgba(249,115,22,0.15);border:1px solid rgba(249,115,22,0.3);border-radius:var(--radius-lg);padding:1rem 0.5rem;height:115px;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <div class="nav-avatar" style="background:linear-gradient(135deg,#f97316,#ea580c);margin-bottom:0.5rem;"><?php echo strtoupper(substr($leaderboard[2]['name'],0,1)); ?></div>
                <div style="font-weight:700;font-size:0.875rem;color:var(--text-primary);"><?php echo htmlspecialchars(explode(' ',$leaderboard[2]['name'])[0]); ?></div>
                <div style="font-size:0.8rem;color:#fdba74;font-weight:700;"><?php echo number_format($leaderboard[2]['points']); ?> pts</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Full List -->
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-list-ol" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Full Rankings</h3></div>
        <?php foreach ($leaderboard as $i => $lr):
            $rank = $i + 1;
            $rankClass = $rank === 1 ? 'gold' : ($rank === 2 ? 'silver' : ($rank === 3 ? 'bronze' : ''));
            $isMe = ($lr['name'] === $_SESSION['name']);
        ?>
        <div class="leaderboard-item" style="<?php echo $isMe ? 'background:rgba(124,58,237,0.08);' : ''; ?>">
            <div class="lb-rank <?php echo $rankClass; ?>"><?php echo $rank; ?></div>
            <div class="lb-avatar" style="background:<?php echo $isMe ? 'var(--grad-pink)' : 'var(--grad-purple)'; ?>;">
                <?php echo strtoupper(substr($lr['name'],0,1)); ?>
            </div>
            <div class="lb-info">
                <div class="lb-name"><?php echo htmlspecialchars($lr['name']); ?> <?php echo $isMe ? '<span class="badge badge-purple" style="font-size:0.7rem;">You</span>' : ''; ?></div>
                <div class="lb-sub">Level <?php echo $lr['level']; ?> &bull; <i class="fas fa-fire" style="color:var(--neon-orange);"></i> <?php echo $lr['streak_days']; ?> day streak</div>
            </div>
            <div class="lb-score"><?php echo number_format($lr['points']); ?> <span style="font-size:0.75rem;color:var(--text-muted);">pts</span></div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($leaderboard)): ?>
        <div class="empty-state"><i class="fas fa-trophy"></i><p>No leaderboard data yet. Start answering questions!</p></div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
