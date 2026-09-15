<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId  = $_SESSION['user_id'];
$query   = isset($_GET['q'])    ? sanitizeInput($_GET['q'])    : '';
$type    = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'all';
$results = [];

if (!empty($query)) {
    $results = searchQuestions($userId, $query);
}

$pageTitle = 'Search — Smart Learning';

function highlightMatch($text, $query) {
    if (empty($query)) return htmlspecialchars($text);
    $escaped = preg_quote(htmlspecialchars($query), '/');
    return preg_replace(
        '/(' . $escaped . ')/i',
        '<mark style="background:rgba(0,245,255,0.25);color:#00f5ff;border-radius:3px;padding:0 2px;">$1</mark>',
        htmlspecialchars($text)
    );
}

function timeAgo($dt) {
    $d = time() - strtotime($dt);
    if ($d < 60)     return 'just now';
    if ($d < 3600)   return floor($d/60).'m ago';
    if ($d < 86400)  return floor($d/3600).'h ago';
    if ($d < 604800) return floor($d/86400).'d ago';
    return date('M j, Y', strtotime($dt));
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

    /* ─── Hero Search Banner ─── */
    .search-hero {
        background: linear-gradient(135deg, #05051c 0%, #100d28 50%, #060d1e 100%);
        padding: 60px 24px 50px;
        text-align: center;
        border-bottom: 1px solid rgba(0,245,255,0.1);
        position: relative;
        overflow: hidden;
    }
    .search-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% 0%, rgba(0,245,255,0.1) 0%, transparent 65%);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(0,245,255,0.08);
        border: 1px solid rgba(0,245,255,0.35);
        color: var(--neon-cyan);
        padding: 6px 20px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 18px;
        position: relative;
        z-index: 1;
        animation: badgePulse 3s ease-in-out infinite;
    }
    @keyframes badgePulse {
        0%,100% { box-shadow: 0 0 8px rgba(0,245,255,0.3); }
        50%      { box-shadow: 0 0 24px rgba(0,245,255,0.6); }
    }
    .hero-title {
        font-family: 'Orbitron', monospace;
        font-size: clamp(26px, 4.5vw, 48px);
        font-weight: 900;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple), var(--neon-gold));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        line-height: 1.2;
        margin-bottom: 10px;
        position: relative;
        z-index: 1;
    }
    .hero-sub {
        font-size: 14px;
        color: rgba(255,255,255,0.42);
        margin-bottom: 36px;
        position: relative;
        z-index: 1;
    }

    /* ─── Main Search Bar ─── */
    .search-box-wrap {
        max-width: 680px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
    .search-bar {
        display: flex;
        align-items: center;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(0,245,255,0.25);
        border-radius: 60px;
        overflow: hidden;
        transition: border-color .3s, box-shadow .3s;
        backdrop-filter: blur(20px);
    }
    .search-bar:focus-within {
        border-color: rgba(0,245,255,0.6);
        box-shadow: 0 0 0 4px rgba(0,245,255,0.08), 0 0 40px rgba(0,245,255,0.12);
    }
    .search-icon-wrap {
        padding: 0 18px 0 24px;
        color: var(--neon-cyan);
        font-size: 18px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
    }
    .search-main-input {
        flex: 1;
        background: transparent;
        border: none;
        outline: none;
        font-size: 18px;
        color: #fff;
        padding: 18px 0;
        font-family: 'Inter', sans-serif;
        caret-color: var(--neon-cyan);
    }
    .search-main-input::placeholder { color: rgba(255,255,255,0.25); }
    .search-clear-btn {
        display: none;
        background: transparent;
        border: none;
        color: rgba(255,255,255,0.3);
        cursor: pointer;
        padding: 0 14px;
        font-size: 16px;
        transition: color .2s;
    }
    .search-clear-btn:hover { color: var(--neon-pink); }
    .search-clear-btn.visible { display: flex; align-items: center; }
    .search-submit-btn {
        background: linear-gradient(135deg, var(--neon-cyan), #0090b8);
        border: none;
        color: #000;
        font-size: 14px;
        font-weight: 800;
        padding: 14px 28px;
        cursor: pointer;
        margin: 6px;
        border-radius: 50px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: transform .2s, box-shadow .2s;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .search-submit-btn:hover { transform: scale(1.04); box-shadow: 0 0 20px rgba(0,245,255,0.5); }

    /* Suggestions Dropdown */
    .suggestions-box {
        position: absolute;
        top: calc(100% + 8px);
        left: 0; right: 0;
        background: rgba(12,12,30,0.95);
        border: 1px solid rgba(0,245,255,0.15);
        border-radius: 18px;
        overflow: hidden;
        backdrop-filter: blur(24px);
        z-index: 100;
        box-shadow: 0 20px 60px rgba(0,0,0,0.6);
        display: none;
    }
    .suggestions-box.visible { display: block; animation: fadeDown .2s ease; }
    @keyframes fadeDown { from{opacity:0;transform:translateY(-6px);} to{opacity:1;transform:translateY(0);} }
    .sug-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 13px 20px;
        cursor: pointer;
        transition: background .15s;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        font-size: 14px;
        color: rgba(255,255,255,0.7);
    }
    .sug-item:last-child { border-bottom: none; }
    .sug-item:hover { background: rgba(0,245,255,0.06); color: #fff; }
    .sug-icon { color: var(--neon-cyan); font-size: 13px; flex-shrink: 0; }
    .sug-text { flex: 1; }
    .sug-text mark { background: rgba(0,245,255,0.2); color: var(--neon-cyan); border-radius: 2px; padding: 0 2px; }
    .sug-enter { color: rgba(255,255,255,0.2); font-size: 11px; }
    .sug-header {
        padding: 8px 20px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: rgba(255,255,255,0.25);
        background: rgba(0,0,0,0.2);
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }

    /* ─── Filter Tabs ─── */
    .filter-strip {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: center;
        margin-top: 22px;
        position: relative;
        z-index: 1;
    }
    .filter-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.03);
        color: rgba(255,255,255,0.45);
        transition: all .2s;
    }
    .filter-tab:hover { background: rgba(255,255,255,0.07); color: #fff; border-color: rgba(255,255,255,0.15); }
    .filter-tab.active { background: rgba(0,245,255,0.12); border-color: rgba(0,245,255,0.4); color: var(--neon-cyan); box-shadow: 0 0 14px rgba(0,245,255,0.12); }

    /* ─── Main Container ─── */
    .main-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 36px 24px 80px;
    }

    /* ─── Results Header ─── */
    .results-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
        padding-bottom: 16px;
        border-bottom: 1px solid var(--border-dim);
    }
    .results-count {
        font-size: 15px;
        color: rgba(255,255,255,0.5);
    }
    .results-count strong { color: var(--neon-cyan); font-size: 17px; font-weight: 800; }
    .results-query {
        color: rgba(255,255,255,0.75);
        font-weight: 600;
    }
    .sort-row { display: flex; gap: 6px; }
    .s-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.45);
        cursor: pointer;
        transition: all .2s;
    }
    .s-btn:hover { color: #fff; background: rgba(255,255,255,0.08); }
    .s-btn.active { background: rgba(191,90,242,0.12); border-color: rgba(191,90,242,0.35); color: var(--neon-purple); }

    /* ─── Result Cards ─── */
    .results-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .result-card {
        display: flex;
        gap: 0;
        background: rgba(255,255,255,0.025);
        border: 1px solid var(--border-dim);
        border-radius: 18px;
        overflow: hidden;
        text-decoration: none;
        transition: transform .25s, box-shadow .25s, border-color .25s, background .25s;
        opacity: 0;
        transform: translateY(16px);
        animation: cardIn .4s ease forwards;
    }
    .result-card:hover {
        transform: translateY(-3px);
        border-color: rgba(0,245,255,0.25);
        background: rgba(0,245,255,0.03);
        box-shadow: 0 12px 40px rgba(0,0,0,0.35), 0 0 0 1px rgba(0,245,255,0.06) inset;
    }
    @keyframes cardIn { to { opacity:1; transform:translateY(0); } }
    .result-card:nth-child(1)  { animation-delay: .04s; }
    .result-card:nth-child(2)  { animation-delay: .08s; }
    .result-card:nth-child(3)  { animation-delay: .12s; }
    .result-card:nth-child(4)  { animation-delay: .16s; }
    .result-card:nth-child(5)  { animation-delay: .20s; }
    .result-card:nth-child(6)  { animation-delay: .24s; }
    .result-card:nth-child(7)  { animation-delay: .28s; }
    .result-card:nth-child(8)  { animation-delay: .32s; }

    /* Accent left bar */
    .rc-accent {
        width: 4px;
        flex-shrink: 0;
    }
    /* Rank badge */
    .rc-rank {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px 14px;
        background: rgba(0,0,0,0.15);
        border-right: 1px solid var(--border-dim);
        flex-shrink: 0;
        min-width: 52px;
    }
    .rank-num {
        font-family: 'Orbitron', monospace;
        font-size: 15px;
        font-weight: 900;
        color: rgba(255,255,255,0.2);
    }
    .result-card:hover .rank-num { color: var(--neon-cyan); }
    /* Main body */
    .rc-body {
        flex: 1;
        padding: 18px 20px;
        min-width: 0;
    }
    .rc-badges { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
    .rc-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .rc-badge.cat  { background: rgba(0,245,255,0.1);  color: var(--neon-cyan);   border: 1px solid rgba(0,245,255,0.2); }
    .rc-badge.subj { background: rgba(191,90,242,0.1); color: var(--neon-purple); border: 1px solid rgba(191,90,242,0.2);}
    .rc-badge.ai   { background: rgba(48,209,88,0.1);  color: var(--neon-green);  border: 1px solid rgba(48,209,88,0.2); }
    .rc-text {
        font-size: 15px;
        font-weight: 600;
        color: rgba(255,255,255,0.82);
        line-height: 1.55;
        margin-bottom: 10px;
    }
    .result-card:hover .rc-text { color: #fff; }
    .rc-snippet {
        font-size: 13px;
        line-height: 1.7;
        color: rgba(255,255,255,0.42);
        margin-bottom: 10px;
    }
    .rc-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        font-size: 12px;
        color: rgba(255,255,255,0.28);
    }
    .rc-meta i { margin-right: 4px; opacity:.5; }
    /* Arrow column */
    .rc-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 18px;
        color: rgba(255,255,255,0.15);
        flex-shrink: 0;
        font-size: 14px;
        transition: color .2s, transform .2s;
    }
    .result-card:hover .rc-arrow { color: var(--neon-cyan); transform: translateX(4px); }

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
        margin-bottom: 18px;
        background: linear-gradient(135deg, rgba(0,245,255,0.4), rgba(191,90,242,0.4));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .empty-title {
        font-family: 'Orbitron', monospace;
        font-size: 20px;
        font-weight: 700;
        color: rgba(255,255,255,0.55);
        margin-bottom: 10px;
    }
    .empty-sub { font-size: 14px; color: rgba(255,255,255,0.32); margin-bottom: 28px; }
    .btn-glow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 28px;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        transition: transform .2s, box-shadow .2s;
    }
    .btn-cyan {
        background: linear-gradient(135deg, var(--neon-cyan), #0090b8);
        color: #000;
        box-shadow: 0 0 20px rgba(0,245,255,0.35);
    }
    .btn-cyan:hover { transform: translateY(-2px); box-shadow: 0 0 35px rgba(0,245,255,0.6); }

    /* ─── Welcome / Idle State ─── */
    .idle-state {
        text-align: center;
        padding: 60px 24px;
    }
    .idle-title {
        font-family: 'Orbitron', monospace;
        font-size: 18px;
        font-weight: 700;
        color: rgba(255,255,255,0.4);
        margin-bottom: 32px;
    }
    .suggestion-chips {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
        margin-bottom: 40px;
    }
    .chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--border-dim);
        background: rgba(255,255,255,0.03);
        color: rgba(255,255,255,0.5);
        cursor: pointer;
        transition: all .2s;
    }
    .chip:hover {
        background: rgba(0,245,255,0.08);
        border-color: rgba(0,245,255,0.3);
        color: var(--neon-cyan);
        transform: translateY(-2px);
    }
    .chip i { font-size: 12px; }

    /* Stats row */
    .stats-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 32px;
        flex-wrap: wrap;
        margin-top: 32px;
        padding-top: 28px;
        border-top: 1px solid var(--border-dim);
    }
    .stat-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .stat-val {
        font-family: 'Orbitron', monospace;
        font-size: 24px;
        font-weight: 900;
    }
    .stat-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255,255,255,0.35);
    }

    /* Responsive */
    @media(max-width:600px){
        .search-submit-btn span { display: none; }
        .rc-rank { display: none; }
        .rc-arrow { display: none; }
    }
    </style>
</head>
<body>
<canvas id="particle-canvas"></canvas>
<div class="page-wrapper">
    <?php include '../includes/student_nav.php'; ?>

    <!-- ─── Hero Search ─── -->
    <div class="search-hero">
        <div class="hero-badge"><i class="fas fa-search"></i> AI-POWERED SEARCH</div>
        <h1 class="hero-title">Search Your<br>Knowledge Base</h1>
        <p class="hero-sub">Find your past questions, answers, and study material instantly</p>

        <!-- Search Form -->
        <div class="search-box-wrap">
            <form method="GET" id="search-form" autocomplete="off">
                <div class="search-bar">
                    <div class="search-icon-wrap">
                        <i class="fas fa-search" id="search-icon"></i>
                    </div>
                    <input
                        type="text"
                        name="q"
                        id="main-search-input"
                        class="search-main-input"
                        placeholder="Search your questions and answers…"
                        value="<?php echo htmlspecialchars($query); ?>"
                        autofocus
                        oninput="handleSearchInput(this.value)"
                    >
                    <button type="button" class="search-clear-btn <?php echo !empty($query) ? 'visible' : ''; ?>" id="clear-btn" onclick="clearSearch()">
                        <i class="fas fa-times"></i>
                    </button>
                    <button type="submit" class="search-submit-btn">
                        <i class="fas fa-search"></i>
                        <span>Search</span>
                    </button>
                </div>

                <!-- Suggestions Dropdown -->
                <div class="suggestions-box" id="suggestions-box">
                    <div class="sug-header"><i class="fas fa-history"></i> &nbsp;Recent Searches</div>
                    <div id="sug-list"></div>
                </div>
            </form>

            <!-- Filter Tabs -->
            <div class="filter-strip">
                <a href="search.php?q=<?php echo urlencode($query); ?>&type=all"
                   class="filter-tab <?php echo $type === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-th-large"></i> All Results
                </a>
                <a href="search.php?q=<?php echo urlencode($query); ?>&type=answered"
                   class="filter-tab <?php echo $type === 'answered' ? 'active' : ''; ?>">
                    <i class="fas fa-robot"></i> AI Answered
                </a>
                <a href="search.php?q=<?php echo urlencode($query); ?>&type=bookmarked"
                   class="filter-tab <?php echo $type === 'bookmarked' ? 'active' : ''; ?>">
                    <i class="fas fa-bookmark"></i> Bookmarked
                </a>
            </div>
        </div>
    </div>

    <!-- ─── Main Content ─── -->
    <div class="main-container">

        <?php if (!empty($query)): ?>

            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    <strong><?php echo count($results); ?></strong>
                    result<?php echo count($results) !== 1 ? 's' : ''; ?> for
                    <span class="results-query">"<?php echo htmlspecialchars($query); ?>"</span>
                </div>
                <div class="sort-row">
                    <button class="s-btn active"><i class="fas fa-star"></i> Relevance</button>
                    <button class="s-btn"><i class="fas fa-clock"></i> Newest</button>
                    <button class="s-btn"><i class="fas fa-robot"></i> AI Only</button>
                </div>
            </div>

            <?php if (count($results) > 0): ?>
            <div class="results-list">
                <?php
                $accentGrads = [
                    'linear-gradient(180deg,#00f5ff,#bf5af2)',
                    'linear-gradient(180deg,#30d158,#00f5ff)',
                    'linear-gradient(180deg,#ffd60a,#ff375f)',
                    'linear-gradient(180deg,#bf5af2,#30d158)',
                    'linear-gradient(180deg,#ff9f0a,#bf5af2)',
                ];
                foreach ($results as $idx => $r):
                    $accent  = $accentGrads[$idx % count($accentGrads)];
                    $snippet = substr($r['question_text'], 0, 160) . (strlen($r['question_text']) > 160 ? '…' : '');
                    $hasAI   = !empty($r['ai_response']);
                    $ago     = timeAgo($r['created_at']);
                ?>
                <a href="view_answer.php?id=<?php echo $r['id']; ?>" class="result-card"
                   onmousemove="trailGlow(this, event)"
                   onmouseleave="this.style.background=''">

                    <!-- Accent Bar -->
                    <div class="rc-accent" style="background:<?php echo $accent; ?>;"></div>

                    <!-- Rank -->
                    <div class="rc-rank">
                        <span class="rank-num">#<?php echo $idx+1; ?></span>
                    </div>

                    <!-- Body -->
                    <div class="rc-body">
                        <div class="rc-badges">
                            <?php if (!empty($r['category_name'])): ?>
                            <span class="rc-badge cat"><i class="fas fa-tag"></i><?php echo htmlspecialchars($r['category_name']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($r['subject_name'])): ?>
                            <span class="rc-badge subj"><i class="fas fa-book"></i><?php echo htmlspecialchars($r['subject_name']); ?></span>
                            <?php endif; ?>
                            <?php if ($hasAI): ?>
                            <span class="rc-badge ai"><i class="fas fa-robot"></i> AI Answered</span>
                            <?php endif; ?>
                        </div>
                        <div class="rc-text"><?php echo highlightMatch(substr($r['question_text'], 0, 120), $query); ?></div>
                        <?php if (strlen($r['question_text']) > 5): ?>
                        <div class="rc-snippet"><?php echo highlightMatch($snippet, $query); ?></div>
                        <?php endif; ?>
                        <div class="rc-meta">
                            <span><i class="fas fa-clock"></i><?php echo $ago; ?></span>
                            <?php if ($hasAI): ?>
                            <span><i class="fas fa-check-circle" style="color:var(--neon-green);"></i>AI response ready</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Arrow -->
                    <div class="rc-arrow"><i class="fas fa-chevron-right"></i></div>

                </a>
                <?php endforeach; ?>
            </div>

            <?php else: ?>
            <!-- No Results -->
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-search"></i></div>
                <div class="empty-title">No Results Found</div>
                <div class="empty-sub">No questions match "<strong style="color:rgba(255,255,255,0.65);"><?php echo htmlspecialchars($query); ?></strong>". Try different keywords or ask a new question.</div>
                <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                    <a href="ask_question.php" class="btn-glow btn-cyan"><i class="fas fa-plus"></i> Ask New Question</a>
                    <a href="search.php" class="btn-glow" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);color:rgba(255,255,255,0.6);"><i class="fas fa-undo"></i> Clear Search</a>
                </div>
            </div>
            <?php endif; ?>

        <?php else: ?>
        <!-- ─── Idle / Welcome State ─── -->
        <div class="idle-state">
            <div class="idle-title">✨ Search Suggestions</div>
            <div class="suggestion-chips">
                <?php
                $defaultSuggestions = [
                    ['Newton\'s laws', 'fa-atom'],
                    ['Photosynthesis', 'fa-leaf'],
                    ['Quadratic formula', 'fa-calculator'],
                    ['World War II', 'fa-globe'],
                    ['Python basics', 'fa-code'],
                    ['DNA structure', 'fa-dna'],
                    ['Electric circuits', 'fa-bolt'],
                    ['French Revolution', 'fa-flag'],
                ];
                foreach ($defaultSuggestions as [$s, $icon]):
                ?>
                <a href="search.php?q=<?php echo urlencode($s); ?>" class="chip">
                    <i class="fas <?php echo $icon; ?>"></i>
                    <?php echo $s; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="stats-row">
                <div class="stat-item">
                    <span class="stat-val" style="color:var(--neon-cyan)">AI</span>
                    <span class="stat-label">Powered</span>
                </div>
                <div style="width:1px;height:40px;background:rgba(255,255,255,0.06);"></div>
                <div class="stat-item">
                    <span class="stat-val" style="color:var(--neon-purple)">Fast</span>
                    <span class="stat-label">Real-time</span>
                </div>
                <div style="width:1px;height:40px;background:rgba(255,255,255,0.06);"></div>
                <div class="stat-item">
                    <span class="stat-val" style="color:var(--neon-green)">Smart</span>
                    <span class="stat-label">Highlighted</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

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
    const pts    = [];
    function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
    window.addEventListener('resize', resize); resize();
    for(let i=0;i<65;i++) pts.push({ x:Math.random()*window.innerWidth, y:Math.random()*window.innerHeight, r:Math.random()*1.6+.3, dx:(Math.random()-.5)*.32, dy:(Math.random()-.5)*.32, color:COLORS[Math.floor(Math.random()*COLORS.length)], alpha:Math.random()*.28+.06 });
    function draw(){
        ctx.clearRect(0,0,W,H);
        pts.forEach(p=>{ ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);ctx.fillStyle=p.color;ctx.globalAlpha=p.alpha;ctx.fill();p.x+=p.dx;p.y+=p.dy;if(p.x<0)p.x=W;if(p.x>W)p.x=0;if(p.y<0)p.y=H;if(p.y>H)p.y=0; });
        ctx.globalAlpha=1;
        pts.forEach((a,i)=>pts.slice(i+1).forEach(b=>{ const d=Math.hypot(a.x-b.x,a.y-b.y); if(d<90){ctx.beginPath();ctx.moveTo(a.x,a.y);ctx.lineTo(b.x,b.y);ctx.strokeStyle=a.color;ctx.globalAlpha=(1-d/90)*.08;ctx.lineWidth=.5;ctx.stroke();} }));
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    draw();
})();

/* ─────────── SEARCH INPUT HANDLER ─────────── */
const inputEl   = document.getElementById('main-search-input');
const clearBtn  = document.getElementById('clear-btn');
const sugsBox   = document.getElementById('suggestions-box');
const sugList   = document.getElementById('sug-list');
const searchIcon= document.getElementById('search-icon');

// Load recent searches from localStorage
function getRecents() {
    try { return JSON.parse(localStorage.getItem('search_recents') || '[]'); } catch(e){ return []; }
}
function saveRecent(q){
    if(!q.trim()) return;
    let r = getRecents().filter(x=>x!==q);
    r.unshift(q);
    r = r.slice(0,6);
    try { localStorage.setItem('search_recents', JSON.stringify(r)); } catch(e){}
}

function handleSearchInput(val){
    clearBtn.classList.toggle('visible', val.length > 0);

    if(val.length === 0){
        showRecents();
    } else {
        sugsBox.classList.remove('visible');
    }
}

function showRecents(){
    const recents = getRecents();
    if(!recents.length){ sugsBox.classList.remove('visible'); return; }
    sugList.innerHTML = recents.map(r =>
        `<div class="sug-item" onclick="setSearch('${r.replace(/'/g,"\\'")}')">
            <i class="fas fa-history sug-icon"></i>
            <span class="sug-text">${r}</span>
            <span class="sug-enter"><i class="fas fa-level-down-alt fa-rotate-90"></i></span>
        </div>`
    ).join('');
    sugsBox.classList.add('visible');
}

inputEl.addEventListener('focus', ()=>{ if(!inputEl.value) showRecents(); });

document.addEventListener('click', e=>{
    if(!e.target.closest('.search-box-wrap')) sugsBox.classList.remove('visible');
});

function setSearch(q){
    inputEl.value = q;
    clearBtn.classList.add('visible');
    sugsBox.classList.remove('visible');
    document.getElementById('search-form').submit();
}

function clearSearch(){
    inputEl.value = '';
    clearBtn.classList.remove('visible');
    sugsBox.classList.remove('visible');
    inputEl.focus();
}

// Save search on submit
document.getElementById('search-form').addEventListener('submit', ()=>{
    saveRecent(inputEl.value.trim());
    searchIcon.className = 'fas fa-spinner fa-spin';
});

/* ─────────── SORT BUTTONS ─────────── */
document.querySelectorAll('.s-btn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        document.querySelectorAll('.s-btn').forEach(b=>b.classList.remove('active'));
        btn.classList.add('active');
    });
});

/* ─────────── CARD HOVER TRAIL GLOW ─────────── */
function trailGlow(card, e){
    const rect = card.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width  * 100).toFixed(1);
    const y = ((e.clientY - rect.top)  / rect.height * 100).toFixed(1);
    card.style.background = `radial-gradient(circle at ${x}% ${y}%, rgba(0,245,255,0.06) 0%, rgba(255,255,255,0.025) 55%)`;
}

/* Save on page load if query present */
<?php if (!empty($query)): ?>
saveRecent('<?php echo addslashes(htmlspecialchars($query)); ?>');
<?php endif; ?>
</script>
</body>
</html>
