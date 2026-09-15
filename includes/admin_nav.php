<?php
// Unified Admin Navigation Bar
$currentPage = basename($_SERVER['PHP_SELF']);
$adminLinks = [
    ['dashboard.php',        'fas fa-home',           'Dashboard'],
    ['manage_users.php',     'fas fa-users',          'Users'],
    ['questions.php',        'fas fa-question-circle', 'Questions'],
    ['categories.php',       'fas fa-tags',           'Categories'],
    ['daily_challenges.php', 'fas fa-bolt',           'Challenges'],
    ['discussions.php',      'fas fa-comments',       'Forum'],
    ['analytics.php',        'fas fa-chart-bar',      'Analytics'],
    ['ai_settings.php',      'fas fa-robot',          'AI Settings'],
    ['test_ai.php',          'fas fa-vial',           'Test AI'],
    ['system_logs.php',      'fas fa-clipboard-list', 'Logs'],
];
$adminName = $_SESSION['name'] ?? 'Admin';
$adminInitial = strtoupper(substr($adminName, 0, 1));
?>
<nav class="student-nav" style="border-bottom-color: rgba(124, 58, 237, 0.35);">
    <div class="nav-inner">
        <!-- Brand -->
        <a href="dashboard.php" class="nav-brand">
            <div class="brand-icon" style="background: linear-gradient(135deg, #dc2626, #7c3aed);"><i class="fas fa-shield-alt"></i></div>
            Admin<span>Panel</span>
        </a>

        <!-- Desktop Navigation Links -->
        <div class="nav-links" id="admin-nav-desktop">
            <?php foreach ($adminLinks as $item):
                $isActive = ($currentPage === $item[0]) ? ' active' : '';
            ?>
            <a href="<?php echo $item[0]; ?>" class="nav-link<?php echo $isActive; ?>" title="<?php echo $item[2]; ?>">
                <i class="<?php echo $item[1]; ?>"></i>
                <span><?php echo $item[2]; ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Action Items -->
        <div class="nav-actions">
            <a href="../student/dashboard.php" class="btn btn-ghost btn-sm" title="Switch to Student View" style="border-color: rgba(124,58,237,0.3);">
                <i class="fas fa-eye"></i> <span style="display:none;" class="d-lg-inline">Student View</span>
            </a>
            <div class="nav-avatar" style="background: linear-gradient(135deg, #dc2626, #7c3aed);" title="<?php echo htmlspecialchars($adminName); ?>">
                <?php echo $adminInitial; ?>
            </div>
            <a href="../logout.php" class="btn btn-danger btn-sm" style="border-radius: 100px; padding: 0.35rem 0.85rem;" title="Sign Out">
                <i class="fas fa-sign-out-alt"></i>
            </a>
            <button class="nav-toggle" id="admin-mobile-toggle" onclick="toggleAdminNav()" aria-label="Menu" style="background:none;border:none;color:#e2e8f0;font-size:1.2rem;cursor:pointer;">
                <i class="fas fa-bars" id="admin-toggle-icon"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Mobile Navigation Drawer -->
<div class="nav-mobile" id="admin-mobile-nav" style="display:none;position:fixed;top:64px;left:0;right:0;bottom:0;background:rgba(10,14,26,0.98);backdrop-filter:blur(16px);padding:1.5rem;overflow-y:auto;z-index:9998;border-top:1px solid rgba(124,58,237,0.2);">
    <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; background: rgba(124, 58, 237, 0.12); border-radius: 12px; border: 1px solid rgba(124, 58, 237, 0.25); display: flex; align-items: center; gap: 0.75rem;">
        <div class="nav-avatar" style="background: linear-gradient(135deg, #dc2626, #7c3aed); width: 40px; height: 40px;"><?php echo $adminInitial; ?></div>
        <div>
            <div style="font-weight: 700; color: #f1f5f9;"><?php echo htmlspecialchars($adminName); ?></div>
            <div style="font-size: 0.75rem; color: #94a3b8;"><i class="fas fa-shield-alt text-purple-400"></i> Administrator</div>
        </div>
    </div>
    <div style="display: flex; flex-direction: column; gap: 0.4rem;">
        <?php foreach ($adminLinks as $item):
            $isActive = ($currentPage === $item[0]) ? ' active' : '';
        ?>
        <a href="<?php echo $item[0]; ?>" class="nav-link<?php echo $isActive; ?>" style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-radius:10px;font-size:0.95rem;color:#cbd5e1;text-decoration:none;">
            <i class="<?php echo $item[1]; ?>" style="width:20px;color:#a855f7;"></i>
            <span><?php echo $item[2]; ?></span>
        </a>
        <?php endforeach; ?>
        <hr style="border:0;border-top:1px solid rgba(255,255,255,0.08);margin:0.75rem 0;">
        <a href="../student/dashboard.php" class="nav-link" style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-radius:10px;color:#38bdf8;text-decoration:none;">
            <i class="fas fa-eye" style="width:20px;"></i>
            <span>Student Dashboard</span>
        </a>
        <a href="../logout.php" class="nav-link" style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-radius:10px;color:#f87171;text-decoration:none;">
            <i class="fas fa-sign-out-alt" style="width:20px;"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<script>
function toggleAdminNav() {
    var nav = document.getElementById('admin-mobile-nav');
    var icon = document.getElementById('admin-toggle-icon');
    if (!nav) return;
    if (nav.style.display === 'none' || nav.style.display === '') {
        nav.style.display = 'block';
        if (icon) { icon.classList.remove('fa-bars'); icon.classList.add('fa-times'); }
    } else {
        nav.style.display = 'none';
        if (icon) { icon.classList.remove('fa-times'); icon.classList.add('fa-bars'); }
    }
}
</script>
