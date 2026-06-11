<?php
// Get user theme preference
$_userTheme = 'light';
if (isset($_SESSION['user_id'])) {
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
?>
<style>
    :root {
        --bg-primary: #f9fafb; --bg-card: #ffffff; --text-primary: #1f2937;
        --text-secondary: #6b7280; --border-color: #e5e7eb;
    }
    [data-theme="dark"] {
        --bg-primary: #111827; --bg-card: #1f2937; --text-primary: #f9fafb;
        --text-secondary: #9ca3af; --border-color: #374151;
    }
    [data-theme="dark"] body { background-color: var(--bg-primary); color: var(--text-primary); }
    [data-theme="dark"] .bg-gray-50 { background-color: #111827 !important; }
    [data-theme="dark"] .bg-white { background-color: #1f2937 !important; color: #f9fafb !important; }
    [data-theme="dark"] .text-gray-800 { color: #f9fafb !important; }
    [data-theme="dark"] .text-gray-600 { color: #9ca3af !important; }
    [data-theme="dark"] .text-gray-500 { color: #9ca3af !important; }
    [data-theme="dark"] .text-gray-700 { color: #d1d5db !important; }
    [data-theme="dark"] .text-gray-900 { color: #f9fafb !important; }
    [data-theme="dark"] .border-gray-200 { border-color: #374151 !important; }
    [data-theme="dark"] .border-gray-300 { border-color: #4b5563 !important; }
    [data-theme="dark"] .hover\:bg-gray-50:hover { background-color: #374151 !important; }
    .student-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .nav-link { transition: all 0.2s; padding: 0.25rem 0.5rem; border-radius: 0.375rem; font-size: 0.8rem; }
    .nav-link:hover { background: rgba(255,255,255,0.15); }
    .nav-link.active { background: rgba(255,255,255,0.2); font-weight: 600; }
</style>
<script>
    (function() {
        var t = localStorage.getItem('theme') || '<?php echo $_userTheme; ?>';
        if (t === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
    })();
</script>
<nav class="student-bg text-white shadow-lg">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-3">
            <div class="flex items-center">
                <i class="fas fa-graduation-cap text-2xl mr-2"></i>
                <a href="dashboard.php" class="text-xl font-bold">AI<span class="text-blue-200">Learn</span></a>
            </div>
            <button class="md:hidden" onclick="document.getElementById('nav-menu').classList.toggle('hidden')">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div id="nav-menu" class="hidden md:flex items-center space-x-1">
                <?php
                $currentPage = basename($_SERVER['PHP_SELF']);
                $navItems = [
                    ['dashboard.php', 'fa-home', 'Home'],
                    ['ask_question.php', 'fa-plus-circle', 'Ask'],
                    ['chat.php', 'fa-comments', 'Chat'],
                    ['quizzes.php', 'fa-clipboard-check', 'Quiz'],
                    ['notes.php', 'fa-sticky-note', 'Notes'],
                    ['flashcards.php', 'fa-layer-group', 'Cards'],
                    ['study_planner.php', 'fa-calendar-alt', 'Planner'],
                    ['discussions.php', 'fa-users', 'Forum'],
                    ['bookmarks.php', 'fa-bookmark', 'Saved'],
                    ['leaderboard.php', 'fa-trophy', 'Ranks'],
                    ['my_analytics.php', 'fa-chart-line', 'Stats'],
                    ['history.php', 'fa-history', 'History'],
                ];
                foreach ($navItems as $item):
                    $isActive = ($currentPage === $item[0]) ? ' active' : '';
                ?>
                <a href="<?php echo $item[0]; ?>" class="nav-link<?php echo $isActive; ?>">
                    <i class="fas <?php echo $item[1]; ?> mr-1"></i><?php echo $item[2]; ?>
                </a>
                <?php endforeach; ?>
                <a href="search.php" class="nav-link<?php echo ($currentPage === 'search.php') ? ' active' : ''; ?>">
                    <i class="fas fa-search"></i>
                </a>
                <button onclick="toggleDarkMode()" class="nav-link" title="Toggle Dark Mode">
                    <i class="fas fa-moon" id="theme-icon"></i>
                </button>
                <a href="profile.php" class="nav-link<?php echo ($currentPage === 'profile.php') ? ' active' : ''; ?>">
                    <i class="fas fa-user-circle mr-1"></i><?php echo htmlspecialchars($_SESSION['name']); ?>
                </a>
                <a href="../logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-full text-xs transition ml-1">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>
<script>
function toggleDarkMode() {
    var html = document.documentElement;
    var current = html.getAttribute('data-theme');
    var newTheme = (current === 'dark') ? 'light' : 'dark';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    var icon = document.getElementById('theme-icon');
    if (icon) icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    // Save to server
    fetch('update_settings.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=theme&theme=' + newTheme
    }).catch(function(){});
}
document.addEventListener('DOMContentLoaded', function() {
    var t = localStorage.getItem('theme') || '<?php echo $_userTheme; ?>';
    if (t === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        var icon = document.getElementById('theme-icon');
        if (icon) icon.className = 'fas fa-sun';
    }
});
</script>
