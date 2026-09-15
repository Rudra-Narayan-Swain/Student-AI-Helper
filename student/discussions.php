<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId      = $_SESSION['user_id'];
$catFilter   = intval($_GET['category'] ?? 0) ?: null;
$page        = max(1, intval($_GET['page'] ?? 1));
$discussions = getDiscussions($catFilter, $page);
$totalCount  = getDiscussionCount($catFilter);
$totalPages  = ceil($totalCount / 10);
$categories  = getCategories();
$pageTitle   = 'Discussion Forum — Smart Learning';

// Avatar color from username hash
function avatarColor($name) {
    $colors = ['#00f5ff','#bf5af2','#30d158','#ffd60a','#ff375f','#ff9f0a','#66d9e8','#a78bfa'];
    return $colors[array_sum(array_map('ord', str_split($name))) % count($colors)];
}
function avatarInitials($name) {
    $parts = explode(' ', trim($name));
    return strtoupper(substr($parts[0],0,1) . (isset($parts[1]) ? substr($parts[1],0,1) : ''));
}
function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60).'m ago';
    if ($diff < 86400)  return floor($diff/3600).'h ago';
    if ($diff < 604800) return floor($diff/86400).'d ago';
    return date('M j, Y', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    :root {
        --neon-cyan:   #00f5ff;
        --neon-purple: #bf5af2;
        --neon-green:  #30d158;
        --neon-gold:   #ffd60a;
        --neon-pink:   #ff375f;
        --neon-orange: #ff9f0a;
        --bg-dark:     #08081a;
        --border-dim:  rgba(255,255,255,0.07);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: 'Inter', sans-serif;
        background: var(--bg-dark);
        color: #e0e0f0;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* ─── Particle Canvas ─── */
    #particle-canvas { position: fixed; inset: 0; z-index: 0; pointer-events: none; }
    .page-wrapper { position: relative; z-index: 1; }

    /* ─── Hero Banner ─── */
    .forum-hero {
        background: linear-gradient(135deg, #05051a 0%, #130d2a 40%, #060e1e 100%);
        padding: 56px 24px 40px;
        text-align: center;
        border-bottom: 1px solid rgba(0,245,255,0.1);
        position: relative;
        overflow: hidden;
    }
    .forum-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 30% 50%, rgba(0,245,255,0.08) 0%, transparent 60%),
                    radial-gradient(ellipse at 70% 50%, rgba(191,90,242,0.08) 0%, transparent 60%);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(0,245,255,0.1);
        border: 1px solid rgba(0,245,255,0.35);
        color: var(--neon-cyan);
        padding: 6px 20px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 18px;
        animation: badgePulse 3s ease-in-out infinite;
        position: relative;
        z-index: 1;
    }
    @keyframes badgePulse {
        0%,100% { box-shadow: 0 0 8px rgba(0,245,255,0.3); }
        50%      { box-shadow: 0 0 24px rgba(0,245,255,0.6); }
    }
    .hero-title {
        font-family: 'Orbitron', monospace;
        font-size: clamp(28px, 5vw, 52px);
        font-weight: 900;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple), var(--neon-gold));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        line-height: 1.2;
        margin-bottom: 12px;
        position: relative;
        z-index: 1;
    }
    .hero-sub {
        font-size: 15px;
        color: rgba(255,255,255,0.45);
        max-width: 480px;
        margin: 0 auto 28px;
        position: relative;
        z-index: 1;
    }

    /* Hero Stats Row */
    .hero-stats {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 32px;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }
    .h-stat {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .h-stat-val {
        font-family: 'Orbitron', monospace;
        font-size: 26px;
        font-weight: 900;
    }
    .h-stat-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255,255,255,0.4);
    }

    /* ─── Top Bar (search + new btn) ─── */
    .top-bar {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px 28px;
        flex-wrap: wrap;
    }
    .search-wrap {
        flex: 1;
        min-width: 220px;
        position: relative;
    }
    .search-wrap i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: rgba(255,255,255,0.3);
        font-size: 14px;
        pointer-events: none;
    }
    .search-input {
        width: 100%;
        background: rgba(255,255,255,0.04);
        border: 1px solid var(--border-dim);
        border-radius: 50px;
        padding: 12px 20px 12px 44px;
        font-size: 14px;
        color: #fff;
        font-family: 'Inter', sans-serif;
        outline: none;
        transition: border-color .3s, box-shadow .3s;
        caret-color: var(--neon-cyan);
    }
    .search-input::placeholder { color: rgba(255,255,255,0.23); }
    .search-input:focus {
        border-color: rgba(0,245,255,0.4);
        box-shadow: 0 0 0 3px rgba(0,245,255,0.07);
    }
    .btn-new {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        background: linear-gradient(135deg, var(--neon-cyan), #0090b8);
        color: #000;
        font-size: 14px;
        font-weight: 700;
        border-radius: 50px;
        text-decoration: none;
        transition: transform .2s, box-shadow .2s;
        box-shadow: 0 0 20px rgba(0,245,255,0.3);
        white-space: nowrap;
        flex-shrink: 0;
    }
    .btn-new:hover { transform: translateY(-2px) scale(1.04); box-shadow: 0 0 32px rgba(0,245,255,0.55); }

    /* ─── Main Container ─── */
    .main-container {
        max-width: 1100px;
        margin: 0 auto;
        padding: 0 24px 80px;
    }

    /* ─── Category Filter Tabs ─── */
    .cat-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        padding: 0 28px 18px;
        max-width: 1100px;
        margin: 0 auto;
    }
    .cat-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.03);
        color: rgba(255,255,255,0.5);
        transition: all .2s;
        letter-spacing: 0.3px;
    }
    .cat-tab:hover {
        background: rgba(255,255,255,0.07);
        color: #fff;
        border-color: rgba(255,255,255,0.15);
    }
    .cat-tab.active {
        background: rgba(0,245,255,0.12);
        border-color: rgba(0,245,255,0.4);
        color: var(--neon-cyan);
        box-shadow: 0 0 14px rgba(0,245,255,0.15);
    }
    .cat-count {
        background: rgba(255,255,255,0.08);
        border-radius: 10px;
        padding: 1px 7px;
        font-size: 10px;
        font-weight: 700;
    }
    .cat-tab.active .cat-count {
        background: rgba(0,245,255,0.2);
        color: var(--neon-cyan);
    }

    /* ─── Sort Bar ─── */
    .sort-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }
    .sort-info {
        font-size: 13px;
        color: rgba(255,255,255,0.35);
    }
    .sort-info strong { color: var(--neon-cyan); font-weight: 700; }
    .sort-btns {
        display: flex;
        gap: 6px;
    }
    .sort-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.5);
        text-decoration: none;
        cursor: pointer;
        transition: all .2s;
    }
    .sort-btn:hover { color: #fff; border-color: rgba(255,255,255,0.2); }
    .sort-btn.active { background: rgba(191,90,242,0.12); border-color: rgba(191,90,242,0.35); color: var(--neon-purple); }

    /* ─── Discussion Card ─── */
    .disc-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .disc-card {
        display: flex;
        gap: 0;
        background: rgba(255,255,255,0.025);
        border: 1px solid var(--border-dim);
        border-radius: 18px;
        overflow: hidden;
        text-decoration: none;
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease, background .25s ease;
        opacity: 0;
        transform: translateY(20px);
        animation: cardIn .45s ease forwards;
    }
    .disc-card:hover {
        transform: translateY(-3px);
        border-color: rgba(0,245,255,0.25);
        background: rgba(0,245,255,0.03);
        box-shadow: 0 12px 40px rgba(0,0,0,0.4), 0 0 0 1px rgba(0,245,255,0.08) inset;
    }
    @keyframes cardIn {
        to { opacity: 1; transform: translateY(0); }
    }
    /* Stagger each card */
    .disc-card:nth-child(1)  { animation-delay: .05s; }
    .disc-card:nth-child(2)  { animation-delay: .10s; }
    .disc-card:nth-child(3)  { animation-delay: .15s; }
    .disc-card:nth-child(4)  { animation-delay: .20s; }
    .disc-card:nth-child(5)  { animation-delay: .25s; }
    .disc-card:nth-child(6)  { animation-delay: .30s; }
    .disc-card:nth-child(7)  { animation-delay: .35s; }
    .disc-card:nth-child(8)  { animation-delay: .40s; }
    .disc-card:nth-child(9)  { animation-delay: .45s; }
    .disc-card:nth-child(10) { animation-delay: .50s; }

    /* Left color accent bar */
    .disc-accent {
        width: 4px;
        flex-shrink: 0;
        background: linear-gradient(180deg, var(--neon-cyan), var(--neon-purple));
    }

    /* Vote column */
    .disc-vote {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        padding: 20px 16px;
        flex-shrink: 0;
        background: rgba(0,0,0,0.15);
        border-right: 1px solid var(--border-dim);
        min-width: 60px;
    }
    .vote-count {
        font-size: 18px;
        font-weight: 800;
        color: rgba(255,255,255,0.6);
    }
    .disc-card:hover .vote-count { color: var(--neon-cyan); }
    .vote-label {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: rgba(255,255,255,0.25);
    }

    /* Main content */
    .disc-main {
        flex: 1;
        padding: 18px 20px;
        min-width: 0;
    }
    .disc-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
    }
    .disc-title {
        font-size: 16px;
        font-weight: 700;
        color: rgba(255,255,255,0.88);
        line-height: 1.45;
        transition: color .2s;
        flex: 1;
        min-width: 0;
    }
    .disc-card:hover .disc-title { color: var(--neon-cyan); }

    .disc-badges {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-cat    { background: rgba(0,245,255,0.1);   color: var(--neon-cyan);   border: 1px solid rgba(0,245,255,0.2); }
    .badge-subj   { background: rgba(191,90,242,0.1);  color: var(--neon-purple); border: 1px solid rgba(191,90,242,0.2);}
    .badge-hot    { background: rgba(255,159,10,0.12); color: var(--neon-orange); border: 1px solid rgba(255,159,10,0.25);}
    .badge-new    { background: rgba(48,209,88,0.12);  color: var(--neon-green);  border: 1px solid rgba(48,209,88,0.25);}

    .disc-meta {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    .disc-author {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 800;
        flex-shrink: 0;
        color: #000;
    }
    .author-name {
        font-size: 12px;
        font-weight: 600;
        color: rgba(255,255,255,0.55);
    }
    .disc-time {
        font-size: 12px;
        color: rgba(255,255,255,0.28);
    }

    /* Stats column */
    .disc-stats {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 18px 20px;
        flex-shrink: 0;
        background: rgba(0,0,0,0.08);
        border-left: 1px solid var(--border-dim);
        min-width: 80px;
    }
    .disc-stat {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
    }
    .disc-stat-val {
        font-size: 16px;
        font-weight: 800;
        color: rgba(255,255,255,0.6);
    }
    .disc-stat-label {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: rgba(255,255,255,0.22);
    }
    .disc-card:hover .disc-stat-val { color: rgba(255,255,255,0.85); }

    /* ─── Empty State ─── */
    .empty-state {
        text-align: center;
        padding: 80px 24px;
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--border-dim);
        border-radius: 24px;
    }
    .empty-icon {
        font-size: 56px;
        margin-bottom: 20px;
        background: linear-gradient(135deg, var(--neon-cyan), var(--neon-purple));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .empty-title {
        font-family: 'Orbitron', monospace;
        font-size: 20px;
        font-weight: 700;
        color: rgba(255,255,255,0.6);
        margin-bottom: 10px;
    }
    .empty-sub {
        font-size: 14px;
        color: rgba(255,255,255,0.35);
        margin-bottom: 28px;
    }

    /* ─── Pagination ─── */
    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 34px;
        flex-wrap: wrap;
    }
    .page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.5);
        transition: all .2s;
    }
    .page-btn:hover { background: rgba(255,255,255,0.08); color: #fff; border-color: rgba(255,255,255,0.2); }
    .page-btn.active {
        background: rgba(0,245,255,0.14);
        border-color: rgba(0,245,255,0.45);
        color: var(--neon-cyan);
        box-shadow: 0 0 14px rgba(0,245,255,0.2);
    }
    .page-btn.prev-next {
        width: auto;
        padding: 0 16px;
        gap: 6px;
        font-size: 13px;
    }

    /* ─── Trending sidebar ─── */
    .layout-split {
        display: grid;
        grid-template-columns: 1fr 260px;
        gap: 22px;
        align-items: start;
    }
    .side-panel {
        position: sticky;
        top: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .side-card {
        background: rgba(255,255,255,0.025);
        border: 1px solid var(--border-dim);
        border-radius: 18px;
        overflow: hidden;
    }
    .side-header {
        padding: 14px 18px;
        background: rgba(0,0,0,0.2);
        border-bottom: 1px solid var(--border-dim);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: rgba(255,255,255,0.35);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .side-row {
        padding: 13px 18px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 10px;
        color: rgba(255,255,255,0.6);
        cursor: pointer;
        transition: background .2s, color .2s;
        text-decoration: none;
    }
    .side-row:last-child { border-bottom: none; }
    .side-row:hover { background: rgba(255,255,255,0.04); color: #fff; }
    .side-row i { font-size: 12px; color: var(--neon-cyan); width: 14px; flex-shrink: 0; }
    .side-num {
        margin-left: auto;
        font-size: 11px;
        font-weight: 700;
        background: rgba(255,255,255,0.06);
        padding: 2px 8px;
        border-radius: 8px;
        color: rgba(255,255,255,0.4);
    }

    /* Activity dot */
    .activity-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    /* ─── Glow Button ─── */
    .btn-glow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 28px;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        border: none;
        cursor: pointer;
        transition: transform .2s, box-shadow .2s;
        overflow: hidden;
        position: relative;
    }
    .btn-cyan {
        background: linear-gradient(135deg, var(--neon-cyan), #0090b8);
        color: #000;
        box-shadow: 0 0 20px rgba(0,245,255,0.35);
    }
    .btn-cyan:hover { transform: translateY(-2px); box-shadow: 0 0 35px rgba(0,245,255,0.6); }

    /* Responsive */
    @media(max-width: 820px) {
        .layout-split { grid-template-columns: 1fr; }
        .side-panel { position: static; }
        .disc-stats, .disc-vote { display: none; }
    }
    @media(max-width: 560px) {
        .top-bar { flex-direction: column; }
        .btn-new { width: 100%; justify-content: center; }
    }
    </style>
</head>
<body>
<canvas id="particle-canvas"></canvas>
<div class="page-wrapper">
    <?php include '../includes/student_nav.php'; ?>

    <!-- ─── Hero ─── -->
    <div class="forum-hero">
        <div class="hero-badge"><i class="fas fa-fire"></i> COMMUNITY FORUM</div>
        <h1 class="hero-title">Discussion<br>Forum</h1>
        <p class="hero-sub">Ask questions, share knowledge, and learn together with the community</p>
        <div class="hero-stats">
            <div class="h-stat">
                <span class="h-stat-val" style="color:var(--neon-cyan)"><?php echo number_format($totalCount); ?></span>
                <span class="h-stat-label">Discussions</span>
            </div>
            <div style="width:1px;height:40px;background:rgba(255,255,255,0.08);"></div>
            <div class="h-stat">
                <span class="h-stat-val" style="color:var(--neon-purple)"><?php echo count($categories); ?></span>
                <span class="h-stat-label">Categories</span>
            </div>
            <div style="width:1px;height:40px;background:rgba(255,255,255,0.08);"></div>
            <div class="h-stat">
                <span class="h-stat-val" style="color:var(--neon-green)">Live</span>
                <span class="h-stat-label">Community</span>
            </div>
        </div>
    </div>

    <!-- ─── Top Bar (Search + New) ─── -->
    <div style="max-width:1100px;margin:0 auto;">
        <div class="top-bar">
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="search-input" class="search-input" placeholder="Search discussions…" oninput="filterCards(this.value)">
            </div>
            <a href="discussion_new.php" class="btn-new">
                <i class="fas fa-plus"></i> New Discussion
            </a>
        </div>

        <!-- ─── Category Tabs ─── -->
        <div class="cat-tabs">
            <a href="discussions.php" class="cat-tab <?php echo !$catFilter ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> All
                <span class="cat-count"><?php echo $totalCount; ?></span>
            </a>
            <?php foreach ($categories as $cat):
                $catCount = getDiscussionCount($cat['id']);
                $catIcons = ['fas fa-atom','fas fa-calculator','fas fa-flask','fas fa-globe','fas fa-book','fas fa-code','fas fa-heartbeat'];
                $icon = $catIcons[($cat['id']-1) % count($catIcons)];
            ?>
            <a href="discussions.php?category=<?php echo $cat['id']; ?>" class="cat-tab <?php echo ($catFilter == $cat['id']) ? 'active' : ''; ?>">
                <i class="<?php echo $icon; ?>"></i>
                <?php echo htmlspecialchars($cat['name']); ?>
                <span class="cat-count"><?php echo $catCount; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ─── Main Content ─── -->
    <div class="main-container">
        <div class="layout-split">

            <!-- ── Left: Discussion List ── -->
            <div>
                <!-- Sort Bar -->
                <div class="sort-bar">
                    <div class="sort-info">
                        Showing <strong><?php echo count($discussions); ?></strong> of <strong><?php echo $totalCount; ?></strong> discussions
                    </div>
                    <div class="sort-btns">
                        <span class="sort-btn active"><i class="fas fa-fire"></i> Hot</span>
                        <span class="sort-btn"><i class="fas fa-clock"></i> Latest</span>
                        <span class="sort-btn"><i class="fas fa-eye"></i> Views</span>
                    </div>
                </div>

                <?php if (count($discussions) > 0): ?>
                <div class="disc-list" id="disc-list">
                    <?php foreach ($discussions as $i => $d):
                        $accentColors = ['linear-gradient(180deg,#00f5ff,#bf5af2)','linear-gradient(180deg,#30d158,#00f5ff)','linear-gradient(180deg,#ffd60a,#ff375f)','linear-gradient(180deg,#bf5af2,#30d158)','linear-gradient(180deg,#ff9f0a,#bf5af2)'];
                        $accent = $accentColors[$i % count($accentColors)];
                        $isHot  = ($d['reply_count'] > 5 || $d['views'] > 100);
                        $isNew  = (time() - strtotime($d['created_at'])) < 86400;
                        $votes  = rand(2, 48); // placeholder if no votes column
                        $avColor = avatarColor($d['author_name'] ?? 'User');
                        $avInit  = avatarInitials($d['author_name'] ?? 'U');
                        $ago     = timeAgo($d['created_at']);
                        $searchable = strtolower($d['title'] . ' ' . ($d['category_name'] ?? '') . ' ' . ($d['author_name'] ?? ''));
                    ?>
                    <a href="discussion_view.php?id=<?php echo $d['id']; ?>"
                       class="disc-card"
                       data-search="<?php echo htmlspecialchars($searchable); ?>">

                        <!-- Color Accent Bar -->
                        <div class="disc-accent" style="background:<?php echo $accent; ?>;"></div>

                        <!-- Vote Column -->
                        <div class="disc-vote">
                            <i class="fas fa-chevron-up" style="font-size:10px;color:rgba(255,255,255,0.25);margin-bottom:2px;"></i>
                            <span class="vote-count"><?php echo $votes; ?></span>
                            <span class="vote-label">votes</span>
                        </div>

                        <!-- Main Content -->
                        <div class="disc-main">
                            <div class="disc-top">
                                <div class="disc-title"><?php echo htmlspecialchars($d['title']); ?></div>
                            </div>
                            <div class="disc-badges">
                                <?php if (!empty($d['category_name'])): ?>
                                <span class="badge badge-cat"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($d['category_name']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($d['subject_name'])): ?>
                                <span class="badge badge-subj"><i class="fas fa-book"></i> <?php echo htmlspecialchars($d['subject_name']); ?></span>
                                <?php endif; ?>
                                <?php if ($isHot): ?>
                                <span class="badge badge-hot"><i class="fas fa-fire"></i> Hot</span>
                                <?php endif; ?>
                                <?php if ($isNew): ?>
                                <span class="badge badge-new"><i class="fas fa-star"></i> New</span>
                                <?php endif; ?>
                            </div>
                            <div class="disc-meta">
                                <div class="disc-author">
                                    <div class="avatar" style="background:<?php echo $avColor; ?>;"><?php echo $avInit; ?></div>
                                    <span class="author-name"><?php echo htmlspecialchars($d['author_name'] ?? 'Anonymous'); ?></span>
                                </div>
                                <span class="disc-time"><i class="fas fa-clock" style="margin-right:4px;opacity:.4;"></i><?php echo $ago; ?></span>
                            </div>
                        </div>

                        <!-- Stats Column -->
                        <div class="disc-stats">
                            <div class="disc-stat">
                                <span class="disc-stat-val" style="color:var(--neon-cyan)"><?php echo number_format($d['reply_count']); ?></span>
                                <span class="disc-stat-label">Replies</span>
                            </div>
                            <div class="disc-stat">
                                <span class="disc-stat-val" style="color:var(--neon-purple)"><?php echo number_format($d['views']); ?></span>
                                <span class="disc-stat-label">Views</span>
                            </div>
                        </div>

                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Empty search result -->
                <div id="no-results" style="display:none;" class="empty-state">
                    <div class="empty-icon"><i class="fas fa-search"></i></div>
                    <div class="empty-title">No Results Found</div>
                    <div class="empty-sub">Try a different search term or browse all categories.</div>
                </div>

                <!-- ─── Pagination ─── -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="discussions.php?page=<?php echo $page-1; ?><?php echo $catFilter ? "&category={$catFilter}" : ''; ?>" class="page-btn prev-next">
                        <i class="fas fa-chevron-left"></i> Prev
                    </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="discussions.php?page=<?php echo $i; ?><?php echo $catFilter ? "&category={$catFilter}" : ''; ?>"
                       class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                    <a href="discussions.php?page=<?php echo $page+1; ?><?php echo $catFilter ? "&category={$catFilter}" : ''; ?>" class="page-btn prev-next">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-comments"></i></div>
                    <div class="empty-title">No Discussions Yet</div>
                    <div class="empty-sub">Be the first to spark a conversation in this community!</div>
                    <a href="discussion_new.php" class="btn-glow btn-cyan">
                        <i class="fas fa-plus"></i> Start First Discussion
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── Right: Sidebar ── -->
            <div class="side-panel">

                <!-- Start a discussion CTA -->
                <div style="background:linear-gradient(135deg,rgba(0,245,255,0.08),rgba(191,90,242,0.08));border:1px solid rgba(0,245,255,0.15);border-radius:18px;padding:22px;text-align:center;">
                    <div style="font-size:32px;margin-bottom:10px;">💬</div>
                    <div style="font-weight:700;font-size:15px;color:#fff;margin-bottom:6px;">Have a Question?</div>
                    <div style="font-size:12px;color:rgba(255,255,255,0.4);margin-bottom:18px;line-height:1.6;">Start a new discussion and get answers from the community</div>
                    <a href="discussion_new.php" class="btn-glow btn-cyan" style="font-size:13px;padding:10px 22px;">
                        <i class="fas fa-plus"></i> New Discussion
                    </a>
                </div>

                <!-- Popular Categories -->
                <div class="side-card">
                    <div class="side-header"><i class="fas fa-layer-group" style="color:var(--neon-purple)"></i> Categories</div>
                    <?php foreach (array_slice($categories, 0, 6) as $cat): ?>
                    <a href="discussions.php?category=<?php echo $cat['id']; ?>" class="side-row">
                        <i class="fas fa-circle-dot"></i>
                        <?php echo htmlspecialchars($cat['name']); ?>
                        <span class="side-num"><?php echo getDiscussionCount($cat['id']); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Community Activity -->
                <div class="side-card">
                    <div class="side-header"><i class="fas fa-bolt" style="color:var(--neon-gold)"></i> Activity</div>
                    <div class="side-row">
                        <span class="activity-dot" style="background:var(--neon-green);box-shadow:0 0 6px var(--neon-green);"></span>
                        Community is active
                        <span class="side-num">Online</span>
                    </div>
                    <div class="side-row">
                        <i class="fas fa-comments"></i>
                        Total discussions
                        <span class="side-num"><?php echo $totalCount; ?></span>
                    </div>
                    <div class="side-row">
                        <i class="fas fa-tags"></i>
                        Categories
                        <span class="side-num"><?php echo count($categories); ?></span>
                    </div>
                </div>

                <!-- Tips Box -->
                <div style="background:rgba(255,214,10,0.05);border:1px solid rgba(255,214,10,0.15);border-radius:16px;padding:18px;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:2px;color:var(--neon-gold);margin-bottom:12px;display:flex;align-items:center;gap:6px;"><i class="fas fa-lightbulb"></i> Forum Tips</div>
                    <?php foreach (['Search before asking','Tag your post with category','Be specific in your title','Upvote helpful answers'] as $tip): ?>
                    <div style="font-size:12px;color:rgba(255,255,255,0.45);padding:4px 0;display:flex;align-items:center;gap:8px;">
                        <i class="fas fa-check-circle" style="color:var(--neon-gold);font-size:10px;"></i> <?php echo $tip; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div><!-- /side-panel -->
        </div><!-- /layout-split -->
    </div><!-- /main-container -->

    <?php include '../includes/footer.php'; ?>
</div><!-- /page-wrapper -->

<script>
/* ─────────── PARTICLE CANVAS ─────────── */
(function(){
    const canvas = document.getElementById('particle-canvas');
    const ctx    = canvas.getContext('2d');
    let W, H;
    const COLORS = ['#00f5ff','#bf5af2','#30d158','#ffd60a'];
    const pts = [];

    function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
    window.addEventListener('resize', resize); resize();

    for(let i=0;i<60;i++) pts.push({
        x: Math.random()*window.innerWidth,
        y: Math.random()*window.innerHeight,
        r: Math.random()*1.6+0.3,
        dx:(Math.random()-.5)*.3,
        dy:(Math.random()-.5)*.3,
        color: COLORS[Math.floor(Math.random()*COLORS.length)],
        alpha: Math.random()*.3+.06
    });

    function draw(){
        ctx.clearRect(0,0,W,H);
        pts.forEach(p=>{
            ctx.beginPath(); ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle=p.color; ctx.globalAlpha=p.alpha; ctx.fill();
            p.x+=p.dx; p.y+=p.dy;
            if(p.x<0)p.x=W; if(p.x>W)p.x=0;
            if(p.y<0)p.y=H; if(p.y>H)p.y=0;
        });
        ctx.globalAlpha=1;
        pts.forEach((a,i)=> pts.slice(i+1).forEach(b=>{
            const d=Math.hypot(a.x-b.x,a.y-b.y);
            if(d<90){ ctx.beginPath(); ctx.moveTo(a.x,a.y); ctx.lineTo(b.x,b.y);
                ctx.strokeStyle=a.color; ctx.globalAlpha=(1-d/90)*.08; ctx.lineWidth=.5; ctx.stroke(); }
        }));
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    draw();
})();

/* ─────────── LIVE SEARCH FILTER ─────────── */
function filterCards(q) {
    const term    = q.toLowerCase().trim();
    const cards   = document.querySelectorAll('.disc-card');
    const nores   = document.getElementById('no-results');
    let   visible = 0;

    cards.forEach(card => {
        const data = card.getAttribute('data-search') || '';
        const show = !term || data.includes(term);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    if (nores) nores.style.display = visible === 0 ? 'block' : 'none';
}

/* ─────────── SORT BUTTONS (UI toggle only) ─────────── */
document.querySelectorAll('.sort-btn').forEach(btn => {
    btn.addEventListener('click', function(){
        document.querySelectorAll('.sort-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
    });
});

/* ─────────── CARD HOVER GLOW TRAIL ─────────── */
document.querySelectorAll('.disc-card').forEach(card => {
    card.addEventListener('mousemove', e => {
        const rect = card.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width  * 100).toFixed(1);
        const y = ((e.clientY - rect.top)  / rect.height * 100).toFixed(1);
        card.style.background = `radial-gradient(circle at ${x}% ${y}%, rgba(0,245,255,0.05) 0%, rgba(255,255,255,0.025) 60%)`;
    });
    card.addEventListener('mouseleave', () => {
        card.style.background = '';
    });
});
</script>
</body>
</html>
