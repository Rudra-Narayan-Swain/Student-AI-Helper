<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
$user_id   = $_SESSION['user_id'];
$challenge = getTodayChallenge();
$attempted = $challenge ? hasAttemptedChallenge($user_id, $challenge['id']) : false;
$result    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $challenge && !$attempted) {
    $userAnswer = $_POST['answer'] ?? '';
    if (in_array($userAnswer, ['a','b','c','d'])) {
        submitDailyChallenge($user_id, $challenge['id'], $userAnswer);
        $result = ($userAnswer === $challenge['correct_option']);
        $attempted = true;
        awardPoints($user_id, $result ? POINTS_DAILY_CHALLENGE_CORRECT : POINTS_DAILY_CHALLENGE, 'daily_challenge');
    }
}

$pageTitle = 'Daily Challenge — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content" style="max-width:760px;margin:0 auto;">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Daily Challenge</div>
            <h1>⚡ Daily <span>Challenge</span></h1>
        </div>
        <div class="badge badge-yellow" style="font-size:0.875rem;padding:0.5rem 1rem;">
            <i class="fas fa-calendar"></i> <?php echo date('D, M j'); ?>
        </div>
    </div>

    <?php if (!$challenge): ?>
    <div class="card">
        <div class="empty-state" style="padding:4rem 2rem;">
            <i class="fas fa-bolt" style="color:var(--neon-yellow);opacity:0.4;"></i>
            <p style="font-size:1rem;">No challenge available today. Check back tomorrow!</p>
        </div>
    </div>
    <?php else: ?>

    <?php if ($result !== null): ?>
    <div class="card mb-3" style="background:<?php echo $result ? 'rgba(16,185,129,0.12)' : 'rgba(236,72,153,0.12)'; ?>;border-color:<?php echo $result ? 'rgba(16,185,129,0.4)' : 'rgba(236,72,153,0.4)'; ?>;">
        <div class="card-body text-center" style="padding:2rem;">
            <div style="font-size:4rem;margin-bottom:0.75rem;"><?php echo $result ? '🎉' : '😔'; ?></div>
            <h2 style="color:<?php echo $result ? '#6ee7b7' : 'var(--neon-pink-lt)'; ?>;"><?php echo $result ? 'Correct! Well done!' : 'Not quite right'; ?></h2>
            <p style="color:var(--text-muted);margin-top:0.5rem;"><?php echo $result ? '+'.POINTS_DAILY_CHALLENGE_CORRECT.' XP earned!' : 'Better luck tomorrow. You still earned +'.POINTS_DAILY_CHALLENGE.' XP for trying!'; ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($attempted && !isset($result)): ?>
    <div class="alert-info mb-3"><i class="fas fa-info-circle"></i> You already completed today's challenge! Come back tomorrow for a new one.</div>
    <?php endif; ?>

    <!-- Challenge Card -->
    <div class="card mb-3 card-glow animate-slideUp" style="background:linear-gradient(135deg,rgba(245,158,11,0.08),rgba(249,115,22,0.08));border-color:rgba(245,158,11,0.3);">
        <div class="card-header" style="border-color:rgba(245,158,11,0.2);">
            <div style="display:flex;align-items:center;gap:0.75rem;">
                <div style="width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,#f59e0b,#f97316);display:flex;align-items:center;justify-content:center;font-size:1.25rem;">⚡</div>
                <div>
                    <div style="font-weight:700;color:#fcd34d;">Today's Question</div>
                    <div style="font-size:0.8rem;color:var(--text-muted);"><?php echo htmlspecialchars($challenge['category_name'] ?? ''); ?> &bull; <?php echo htmlspecialchars($challenge['subject_name'] ?? ''); ?></div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <p style="font-size:1rem;font-weight:600;color:var(--text-primary);line-height:1.55;margin-bottom:1.5rem;"><?php echo htmlspecialchars($challenge['question_text']); ?></p>

            <form method="POST" id="challengeForm">
                <?php
                $opts = ['a'=>$challenge['option_a'],'b'=>$challenge['option_b'],'c'=>$challenge['option_c'],'d'=>$challenge['option_d']];
                $letters = ['a'=>'A','b'=>'B','c'=>'C','d'=>'D'];
                foreach ($opts as $key => $val):
                    $isCorrect = ($key === $challenge['correct_option']);
                    $style = '';
                    if ($attempted) {
                        if ($isCorrect) $style = 'border-color:var(--neon-green);background:rgba(16,185,129,0.12);';
                    }
                ?>
                <label class="quiz-option" style="<?php echo $style; ?><?php echo ($attempted ? 'cursor:default;' : ''); ?>" onclick="<?php echo $attempted ? 'return false;' : ''; ?>">
                    <div class="option-letter" style="<?php echo ($attempted && $isCorrect) ? 'background:var(--neon-green);color:#fff;border-color:var(--neon-green);' : ''; ?>">
                        <?php echo $letters[$key]; ?>
                    </div>
                    <span style="font-size:0.9rem;"><?php echo htmlspecialchars($val); ?></span>
                    <?php if ($attempted && $isCorrect): ?><i class="fas fa-check" style="margin-left:auto;color:var(--neon-green);"></i><?php endif; ?>
                    <?php if (!$attempted): ?><input type="radio" name="answer" value="<?php echo $key; ?>" required style="display:none;" onchange="document.getElementById('submitBtn').disabled=false;"><?php endif; ?>
                </label>
                <?php endforeach; ?>

                <?php if (!$attempted): ?>
                <button type="submit" id="submitBtn" class="btn btn-orange btn-full btn-lg" style="margin-top:1rem;" disabled>
                    <i class="fas fa-bolt"></i> Submit Answer
                </button>
                <?php endif; ?>
            </form>

            <?php if ($attempted && !empty($challenge['explanation'])): ?>
            <div class="alert-info" style="margin-top:1rem;">
                <strong><i class="fas fa-lightbulb"></i> Explanation:</strong><br>
                <?php echo htmlspecialchars($challenge['explanation']); ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="text-align:center;margin-top:1.5rem;">
        <a href="dashboard.php" class="btn btn-ghost"><i class="fas fa-home"></i> Back to Dashboard</a>
        <a href="leaderboard.php" class="btn btn-outline" style="margin-left:0.5rem;"><i class="fas fa-trophy"></i> View Rankings</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// Allow clicking on option card to auto-select radio
document.querySelectorAll('.quiz-option').forEach(function(opt) {
    opt.addEventListener('click', function() {
        const radio = this.querySelector('input[type="radio"]');
        if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
        document.querySelectorAll('.quiz-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
    });
});
document.getElementById('challengeForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    if (btn) { btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Submitting...'; btn.disabled = true; }
});
</script>
</body>
</html>
