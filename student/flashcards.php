<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get flashcards
$stmt = $conn->prepare("SELECT f.*, s.name as subject_name FROM flashcards f LEFT JOIN subjects s ON f.subject_id = s.id WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$flashcards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Flashcards — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Flashcards</div>
            <h1>Flash<span>cards</span></h1>
        </div>
        <div style="display:flex;gap:0.75rem;">
            <?php if (!empty($flashcards)): ?>
            <a href="flashcard_study.php" class="btn btn-cyan"><i class="fas fa-graduation-cap"></i> Study Mode</a>
            <?php endif; ?>
            <button class="btn btn-primary" onclick="document.getElementById('createModal').classList.add('open')"><i class="fas fa-plus"></i> New Card</button>
        </div>
    </div>

    <!-- Stats row -->
    <div class="grid-3 mb-3">
        <div class="stat-card stat-purple"><div class="stat-icon"><i class="fas fa-layer-group"></i></div><div class="stat-value"><?php echo count($flashcards); ?></div><div class="stat-label">Total Cards</div></div>
        <?php
        $dueCnt = 0; $today = date('Y-m-d');
        foreach ($flashcards as $fc) { if (!$fc['next_review'] || $fc['next_review'] <= $today) $dueCnt++; }
        ?>
        <div class="stat-card stat-orange"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-value"><?php echo $dueCnt; ?></div><div class="stat-label">Due Today</div></div>
        <div class="stat-card stat-green"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?php echo count($flashcards) - $dueCnt; ?></div><div class="stat-label">Reviewed</div></div>
    </div>

    <?php if (!empty($flashcards)): ?>
    <div class="grid-auto">
        <?php foreach ($flashcards as $i => $fc):
            $diffBadge = ['easy'=>'badge-green','medium'=>'badge-yellow','hard'=>'badge-pink'][$fc['difficulty']] ?? 'badge-purple';
        ?>
        <div class="card animate-slideUp" style="animation-delay:<?php echo ($i % 8)*0.04; ?>s;cursor:pointer;" onclick="flipCard(this)">
            <div class="card-body" style="min-height:160px;display:flex;flex-direction:column;">
                <div style="display:flex;justify-content:space-between;margin-bottom:0.75rem;">
                    <span class="badge <?php echo $diffBadge; ?>"><?php echo ucfirst($fc['difficulty']); ?></span>
                    <?php if ($fc['subject_name']): ?><span style="font-size:0.75rem;color:var(--text-muted);"><?php echo htmlspecialchars($fc['subject_name']); ?></span><?php endif; ?>
                </div>
                <div class="flashcard-front" style="flex:1;">
                    <div style="font-size:0.7rem;color:var(--neon-purple-lt);font-weight:600;letter-spacing:0.05em;margin-bottom:0.4rem;">QUESTION ▼ TAP TO FLIP</div>
                    <p style="font-size:0.9rem;color:var(--text-primary);font-weight:600;"><?php echo htmlspecialchars($fc['front_text']); ?></p>
                </div>
                <div class="flashcard-back" style="display:none;flex:1;">
                    <div style="font-size:0.7rem;color:var(--neon-green);font-weight:600;letter-spacing:0.05em;margin-bottom:0.4rem;">ANSWER ✓</div>
                    <p style="font-size:0.875rem;color:#6ee7b7;"><?php echo htmlspecialchars($fc['back_text']); ?></p>
                </div>
                <div style="margin-top:auto;padding-top:0.75rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:0.75rem;color:var(--text-muted);"><i class="fas fa-redo"></i> <?php echo $fc['review_count']; ?>x reviewed</span>
                    <span style="font-size:0.75rem;color:var(--text-muted);"><i class="fas fa-calendar"></i> <?php echo $fc['next_review'] ? date('M j',(int)strtotime($fc['next_review'])) : 'Now'; ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="empty-state" style="padding:4rem 2rem;">
            <i class="fas fa-layer-group" style="color:var(--neon-cyan-lt);opacity:0.4;"></i>
            <p style="font-size:1rem;margin-bottom:1.5rem;">No flashcards yet. Create your first study card!</p>
            <button class="btn btn-primary btn-lg" onclick="document.getElementById('createModal').classList.add('open')"><i class="fas fa-plus"></i> Create Flashcard</button>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create Modal -->
<div class="modal-overlay" id="createModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>New Flashcard</h3>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="document.getElementById('createModal').classList.remove('open')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="flashcard_api.php">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-question-circle"></i>Front (Question)</label>
                    <textarea name="front_text" class="form-control" placeholder="Question or concept..." required style="min-height:80px;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-check-circle"></i>Back (Answer)</label>
                    <textarea name="back_text" class="form-control" placeholder="Answer or explanation..." required style="min-height:80px;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-signal"></i>Difficulty</label>
                    <select name="difficulty" class="form-control">
                        <option value="easy">Easy 🟢</option>
                        <option value="medium" selected>Medium 🟡</option>
                        <option value="hard">Hard 🔴</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('createModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Card</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function flipCard(card) {
    const front = card.querySelector('.flashcard-front');
    const back  = card.querySelector('.flashcard-back');
    const isFlipped = back.style.display !== 'none';
    if (isFlipped) {
        back.style.display = 'none'; front.style.display = 'block';
        card.style.background = 'var(--glass-bg)';
    } else {
        front.style.display = 'none'; back.style.display = 'block';
        card.style.background = 'rgba(16,185,129,0.1)';
        card.style.borderColor = 'rgba(16,185,129,0.3)';
    }
}
</script>
</body>
</html>
