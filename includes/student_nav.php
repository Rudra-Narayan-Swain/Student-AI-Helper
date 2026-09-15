<?php
$_userTheme = 'dark';
if (isset($_SESSION['user_id']) && isset($conn)) {
    $themeStmt = $conn->prepare("SELECT theme FROM user_settings WHERE user_id = ?");
    if ($themeStmt) {
        $themeStmt->bind_param("i", $_SESSION['user_id']);
        $themeStmt->execute();
        $themeResult = $themeStmt->get_result();
        if ($themeResult->num_rows > 0) {
            $_userTheme = $themeResult->fetch_assoc()['theme'];
        }
    }
}
$currentPage = basename($_SERVER['PHP_SELF']);
$navItems = [
    ['dashboard.php',     'fas fa-home',          'Dashboard'],
    ['ask_question.php',  'fas fa-plus-circle',   'Ask AI'],
    ['chat.php',          'fas fa-comments',      'Chat'],
    ['quizzes.php',       'fas fa-clipboard-check','Quizzes'],
    ['notes.php',         'fas fa-sticky-note',   'Notes'],
    ['flashcards.php',    'fas fa-layer-group',   'Flashcards'],
    ['study_planner.php', 'fas fa-calendar-alt',  'Planner'],
    ['discussions.php',   'fas fa-users',         'Forum'],
    ['bookmarks.php',     'fas fa-bookmark',      'Saved'],
    ['leaderboard.php',   'fas fa-trophy',        'Ranks'],
    ['my_analytics.php',  'fas fa-chart-line',    'Stats'],
    ['history.php',       'fas fa-history',       'History'],
];
$nameInitial = strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1));
?>
<nav class="student-nav">
    <div class="nav-inner">
        <!-- Brand -->
        <a href="dashboard.php" class="nav-brand">
            <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
            AI<span>Learn</span>
        </a>

        <!-- Desktop Links -->
        <div class="nav-links" id="nav-desktop">
            <?php foreach ($navItems as $item):
                $isActive = ($currentPage === $item[0]) ? ' active' : '';
            ?>
            <a href="<?php echo $item[0]; ?>" class="nav-link<?php echo $isActive; ?>" title="<?php echo $item[2]; ?>">
                <i class="<?php echo $item[1]; ?>"></i>
                <span><?php echo $item[2]; ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Actions -->
        <div class="nav-actions">
            <a href="search.php" class="btn btn-ghost btn-sm btn-icon" title="Search" style="font-size:0.875rem;">
                <i class="fas fa-search"></i>
            </a>
            <button onclick="toggleDarkMode()" class="btn btn-ghost btn-sm btn-icon" id="theme-btn" title="Toggle Theme">
                <i class="fas fa-moon" id="theme-icon"></i>
            </button>
            <a href="profile.php" class="nav-avatar" title="<?php echo htmlspecialchars($_SESSION['name']); ?>">
                <?php echo $nameInitial; ?>
            </a>
            <a href="../logout.php" class="btn btn-danger btn-sm" style="border-radius:100px;padding:0.4rem 1rem;">
                <i class="fas fa-sign-out-alt"></i>
                <span style="display:none;" class="d-lg-inline">Logout</span>
            </a>
            <button class="nav-toggle" id="mobile-toggle" onclick="toggleMobileNav()" aria-label="Menu">
                <i class="fas fa-bars" id="toggle-icon"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Mobile Nav Overlay -->
<div class="nav-mobile" id="mobile-nav">
    <div style="margin-bottom:1rem;">
        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;margin-bottom:1rem;background:rgba(124,58,237,0.1);border-radius:12px;border:1px solid rgba(124,58,237,0.2);">
            <div class="nav-avatar" style="width:44px;height:44px;font-size:1.1rem;"><?php echo $nameInitial; ?></div>
            <div>
                <div style="font-weight:700;color:var(--text-primary);"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                <div style="font-size:0.8rem;color:var(--text-muted);">Student</div>
            </div>
        </div>
        <?php foreach ($navItems as $item):
            $isActive = ($currentPage === $item[0]) ? ' active' : '';
        ?>
        <a href="<?php echo $item[0]; ?>" class="nav-link<?php echo $isActive; ?>">
            <i class="<?php echo $item[1]; ?>"></i>
            <?php echo $item[2]; ?>
        </a>
        <?php endforeach; ?>
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border);">
            <a href="../logout.php" class="btn btn-danger btn-full">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</div>

<script>
(function(){
    var t = localStorage.getItem('theme') || '<?php echo $_userTheme; ?>';
    if (t === 'light') document.documentElement.style.setProperty('--bg-base','#f1f5f9');
    var icon = document.getElementById('theme-icon');
    if (icon) icon.className = (t === 'dark') ? 'fas fa-moon' : 'fas fa-sun';
})();

function toggleDarkMode() {
    var icon = document.getElementById('theme-icon');
    var stored = localStorage.getItem('theme') || 'dark';
    var next = stored === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    if (icon) icon.className = next === 'dark' ? 'fas fa-moon' : 'fas fa-sun';
    fetch('update_settings.php', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'action=theme&theme='+next
    }).catch(function(){});
}

function toggleMobileNav() {
    var nav = document.getElementById('mobile-nav');
    var icon = document.getElementById('toggle-icon');
    var isOpen = nav.classList.contains('open');
    nav.classList.toggle('open');
    if (icon) icon.className = isOpen ? 'fas fa-bars' : 'fas fa-times';
    document.body.style.overflow = isOpen ? '' : 'hidden';
}

// Close mobile nav on resize
window.addEventListener('resize', function(){
    if (window.innerWidth > 768) {
        var nav = document.getElementById('mobile-nav');
        var icon = document.getElementById('toggle-icon');
        if (nav) nav.classList.remove('open');
        if (icon) icon.className = 'fas fa-bars';
        document.body.style.overflow = '';
    }
});
</script>
