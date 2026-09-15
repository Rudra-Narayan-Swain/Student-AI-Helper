<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$notes = getUserNotes($user_id);
$pageTitle = 'Notes — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Notes</div>
            <h1>My <span>Notes</span></h1>
        </div>
        <a href="note_editor.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Note</a>
    </div>

    <?php if (!empty($notes)): ?>
    <div class="grid-auto">
        <?php
        $noteColors = [
            ['rgba(124,58,237,0.15)','rgba(124,58,237,0.3)','var(--neon-purple-lt)'],
            ['rgba(6,182,212,0.15)','rgba(6,182,212,0.3)','var(--neon-cyan-lt)'],
            ['rgba(16,185,129,0.15)','rgba(16,185,129,0.3)','#6ee7b7'],
            ['rgba(245,158,11,0.15)','rgba(245,158,11,0.3)','#fcd34d'],
            ['rgba(236,72,153,0.15)','rgba(236,72,153,0.3)','var(--neon-pink-lt)'],
        ];
        foreach ($notes as $i => $note):
            $c = $noteColors[$i % count($noteColors)];
            $preview = strip_tags($note['content']);
            $preview = mb_substr($preview, 0, 120) . (mb_strlen($preview) > 120 ? '...' : '');
        ?>
        <div class="card animate-slideUp" style="animation-delay:<?php echo ($i % 8) * 0.05; ?>s;border-color:<?php echo $c[1]; ?>;background:<?php echo $c[0]; ?>;">
            <div class="card-body">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.75rem;">
                    <i class="fas fa-sticky-note" style="font-size:1.25rem;color:<?php echo $c[2]; ?>;"></i>
                    <span style="font-size:0.75rem;color:var(--text-muted);"><?php echo date('M j', strtotime($note['updated_at'])); ?></span>
                </div>
                <h3 style="font-size:1rem;font-weight:700;margin-bottom:0.5rem;color:var(--text-primary);"><?php echo htmlspecialchars($note['title']); ?></h3>
                <?php if ($note['subject_name']): ?>
                <span class="badge" style="background:<?php echo $c[0]; ?>;color:<?php echo $c[2]; ?>;border-color:<?php echo $c[1]; ?>;margin-bottom:0.5rem;"><?php echo htmlspecialchars($note['subject_name']); ?></span>
                <?php endif; ?>
                <p style="font-size:0.8125rem;color:var(--text-muted);line-height:1.5;margin-bottom:1rem;"><?php echo htmlspecialchars($preview ?: 'Empty note...'); ?></p>
                <div style="display:flex;gap:0.5rem;">
                    <a href="note_view.php?id=<?php echo $note['id']; ?>" class="btn btn-ghost btn-sm"><i class="fas fa-eye"></i> View</a>
                    <a href="note_editor.php?id=<?php echo $note['id']; ?>" class="btn btn-ghost btn-sm"><i class="fas fa-edit"></i> Edit</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="empty-state" style="padding:4rem 2rem;">
            <i class="fas fa-sticky-note" style="color:var(--neon-yellow);opacity:0.4;"></i>
            <p style="font-size:1rem;margin-bottom:1.5rem;">No notes yet. Start by creating your first study note!</p>
            <a href="note_editor.php" class="btn btn-primary btn-lg"><i class="fas fa-plus"></i> Create Note</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
