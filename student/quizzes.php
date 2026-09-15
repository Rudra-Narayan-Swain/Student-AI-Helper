<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$categories = getCategories();
$quizzes = getUserQuizzes($user_id);

$pageTitle = 'Quizzes — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Quizzes</div>
            <h1>AI <span>Quizzes</span></h1>
        </div>
    </div>

    <!-- Generate Quiz Card -->
    <div class="card mb-4 card-glow animate-slideUp" style="background:linear-gradient(135deg,rgba(124,58,237,0.12),rgba(6,182,212,0.08));border-color:rgba(124,58,237,0.3);">
        <div class="card-body">
            <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
                <div style="font-size:2.5rem;">🧠</div>
                <div>
                    <h2 style="font-size:1.25rem;">Generate a New Quiz</h2>
                    <p style="font-size:0.875rem;">AI creates personalized quizzes based on your chosen subject!</p>
                </div>
            </div>
            <form method="POST" action="start_quiz.php" id="quizForm">
                <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:1rem;align-items:end;flex-wrap:wrap;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label"><i class="fas fa-tags"></i>Category</label>
                        <select name="category_id" id="quiz-category" class="form-control" required>
                            <option value="">Select category...</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label"><i class="fas fa-book"></i>Subject</label>
                        <select name="subject_id" id="quiz-subject" class="form-control" required>
                            <option value="">Select subject...</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" id="genBtn"><i class="fas fa-rocket"></i> Generate</button>
                </div>
                <div style="display:flex;gap:1rem;margin-top:1rem;flex-wrap:wrap;">
                    <label class="form-label" style="margin-bottom:0;align-self:center;">Questions:</label>
                    <?php foreach ([5,10,15,20] as $n): ?>
                    <label style="display:flex;align-items:center;gap:0.35rem;cursor:pointer;">
                        <input type="radio" name="num_questions" value="<?php echo $n; ?>" <?php echo $n===10?'checked':''; ?> style="accent-color:var(--neon-purple);">
                        <span style="font-size:0.875rem;color:var(--text-secondary);"><?php echo $n; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Past Quizzes -->
    <div class="card animate-slideUp delay-1">
        <div class="card-header">
            <h3><i class="fas fa-history" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Your Quizzes</h3>
            <span class="badge badge-purple"><?php echo count($quizzes); ?></span>
        </div>
        <?php if (!empty($quizzes)): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr>
                    <th>Quiz Title</th><th>Category / Subject</th><th>Questions</th><th>Score</th><th>Status</th><th>Date</th><th>Action</th>
                </tr></thead>
                <tbody>
                <?php foreach ($quizzes as $quiz):
                    $pct = $quiz['total_questions'] > 0 ? round(($quiz['score'] / $quiz['total_questions']) * 100) : 0;
                    $statusBadge = $quiz['status'] === 'completed' ? '<span class="badge badge-green"><i class="fas fa-check"></i> Done</span>' : '<span class="badge badge-yellow"><i class="fas fa-clock"></i> Pending</span>';
                    $scoreColor = $pct >= 70 ? 'var(--neon-green)' : ($pct >= 40 ? 'var(--neon-yellow)' : 'var(--neon-pink)');
                ?>
                <tr>
                    <td style="font-weight:600;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($quiz['title']); ?></td>
                    <td><span class="badge badge-purple"><?php echo htmlspecialchars($quiz['category_name']); ?></span><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($quiz['subject_name']); ?></small></td>
                    <td><?php echo $quiz['total_questions']; ?></td>
                    <td>
                        <?php if ($quiz['status'] === 'completed'): ?>
                        <span style="font-weight:800;color:<?php echo $scoreColor; ?>"><?php echo $quiz['score']; ?>/<?php echo $quiz['total_questions']; ?></span>
                        <span style="font-size:0.75rem;color:var(--text-muted);"> (<?php echo $pct; ?>%)</span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?php echo $statusBadge; ?></td>
                    <td style="font-size:0.8125rem;color:var(--text-muted);"><?php echo date('M j, Y', strtotime($quiz['created_at'])); ?></td>
                    <td>
                        <?php if ($quiz['status'] === 'completed'): ?>
                        <a href="quiz_result.php?id=<?php echo $quiz['id']; ?>" class="btn btn-ghost btn-sm"><i class="fas fa-chart-bar"></i> Results</a>
                        <?php else: ?>
                        <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-play"></i> Start</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-check" style="color:var(--neon-purple-lt);"></i>
            <p>No quizzes yet. Generate your first quiz above!</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
document.getElementById('quiz-category').addEventListener('change', function() {
    const catId = this.value;
    const subjSel = document.getElementById('quiz-subject');
    subjSel.innerHTML = '<option value="">Loading...</option>';
    if (!catId) { subjSel.innerHTML = '<option value="">Select subject...</option>'; return; }
    fetch('get_subjects.php?category_id=' + catId)
        .then(r => r.json())
        .then(data => {
            subjSel.innerHTML = '<option value="">Select subject...</option>';
            data.forEach(s => {
                const o = document.createElement('option');
                o.value = s.id; o.textContent = s.name;
                subjSel.appendChild(o);
            });
        }).catch(() => { subjSel.innerHTML = '<option value="">Error loading</option>'; });
});
document.getElementById('quizForm').addEventListener('submit', function() {
    const btn = document.getElementById('genBtn');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Generating...';
    btn.disabled = true;
});
</script>
</body>
</html>
