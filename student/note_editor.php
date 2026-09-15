<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId   = $_SESSION['user_id'];
$noteId   = isset($_GET['id']) ? intval($_GET['id']) : 0;
$note     = null;
$errors   = [];
$success  = '';

if ($noteId > 0) {
    $note = getNote($noteId, $userId);
    if (!$note) { header("Location: notes.php"); exit(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = sanitizeInput($_POST['title']      ?? '');
    $content   = $_POST['content']                  ?? '';
    $subjectId = intval($_POST['subject_id']        ?? 0) ?: null;

    if (empty($title))   $errors[] = 'Title is required';
    if (empty($content)) $errors[] = 'Content is required';

    if (empty($errors)) {
        if ($noteId > 0) {
            updateNote($noteId, $userId, $title, $content);
            $success = 'Note updated successfully!';
            $note    = getNote($noteId, $userId);
        } else {
            $noteId = createNote($userId, $subjectId, $title, $content);
            header("Location: note_view.php?id={$noteId}");
            exit();
        }
    }
}

$categories = getCategories();
$isEdit     = $noteId > 0;
$pageTitle  = ($isEdit ? 'Edit Note' : 'New Note') . ' — Smart Learning';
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
        --bg-card:     rgba(255,255,255,0.04);
        --border-dim:  rgba(255,255,255,0.08);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Inter', sans-serif;
        background: var(--bg-dark);
        color: #e0e0f0;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* ─── Particle Background ─── */
    #particle-canvas {
        position: fixed;
        inset: 0;
        z-index: 0;
        pointer-events: none;
    }

    .page-wrapper { position: relative; z-index: 1; }

    /* ─── Hero Header ─── */
    .editor-hero {
        background: linear-gradient(135deg, #0d0b28 0%, #1a1040 50%, #0b1e2e 100%);
        padding: 52px 24px 36px;
        text-align: center;
        border-bottom: 1px solid rgba(0,245,255,0.12);
        position: relative;
        overflow: hidden;
    }
    .editor-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% -10%, rgba(191,90,242,0.18) 0%, transparent 65%);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(191,90,242,0.12);
        border: 1px solid rgba(191,90,242,0.4);
        color: var(--neon-purple);
        padding: 6px 18px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-bottom: 16px;
        animation: badgePulse 3s ease-in-out infinite;
    }
    @keyframes badgePulse {
        0%,100% { box-shadow: 0 0 8px rgba(191,90,242,0.3); }
        50%      { box-shadow: 0 0 22px rgba(191,90,242,0.6); }
    }
    .hero-title {
        font-family: 'Orbitron', monospace;
        font-size: clamp(26px, 4vw, 46px);
        font-weight: 900;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple), var(--neon-gold));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        line-height: 1.2;
        margin-bottom: 10px;
    }
    .hero-sub {
        font-size: 14px;
        color: rgba(255,255,255,0.45);
        max-width: 400px;
        margin: 0 auto;
    }

    /* ─── Breadcrumb ─── */
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 14px 28px;
        font-size: 13px;
        color: rgba(255,255,255,0.35);
    }
    .breadcrumb a { color: var(--neon-cyan); text-decoration: none; transition: opacity .2s; }
    .breadcrumb a:hover { opacity: .7; }
    .breadcrumb .sep { color: rgba(255,255,255,0.2); }

    /* ─── Main Container ─── */
    .main-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 0 24px 80px;
    }

    /* ─── Alerts ─── */
    .alert {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 16px 20px;
        border-radius: 14px;
        margin-bottom: 22px;
        font-size: 14px;
        animation: slideDown .35s ease;
    }
    @keyframes slideDown {
        from { opacity:0; transform:translateY(-10px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .alert-error {
        background: rgba(255,55,95,0.1);
        border: 1px solid rgba(255,55,95,0.35);
        color: var(--neon-pink);
    }
    .alert-success {
        background: rgba(48,209,88,0.1);
        border: 1px solid rgba(48,209,88,0.35);
        color: var(--neon-green);
    }
    .alert-icon { font-size: 20px; flex-shrink: 0; margin-top: 1px; }
    .alert ul { margin: 0; padding-left: 16px; }
    .alert li { margin: 2px 0; }

    /* ─── Editor Card ─── */
    .editor-card {
        background: rgba(255,255,255,0.03);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        border: 1px solid var(--border-dim);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 0 60px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.04) inset;
    }

    /* ─── Top Toolbar ─── */
    .editor-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 16px 24px;
        background: rgba(0,0,0,0.2);
        border-bottom: 1px solid var(--border-dim);
    }
    .toolbar-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .toolbar-dot {
        width: 13px; height: 13px;
        border-radius: 50%;
    }
    .dot-red    { background: #ff5f57; box-shadow: 0 0 8px #ff5f57; }
    .dot-yellow { background: #ffbd2e; box-shadow: 0 0 8px #ffbd2e; }
    .dot-green  { background: #28c840; box-shadow: 0 0 8px #28c840; }
    .toolbar-title {
        font-size: 13px;
        font-weight: 600;
        color: rgba(255,255,255,0.4);
        margin-left: 10px;
        font-family: 'Orbitron', monospace;
        letter-spacing: 1px;
    }
    .toolbar-right {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .tool-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid rgba(255,255,255,0.1);
        background: rgba(255,255,255,0.05);
        color: rgba(255,255,255,0.65);
        cursor: pointer;
        transition: all .2s;
        text-decoration: none;
    }
    .tool-btn:hover {
        background: rgba(255,255,255,0.1);
        color: #fff;
        border-color: rgba(255,255,255,0.2);
    }
    .tool-btn.active-tool {
        background: rgba(0,245,255,0.12);
        border-color: rgba(0,245,255,0.35);
        color: var(--neon-cyan);
    }

    /* ─── Format Buttons Bar ─── */
    .format-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        padding: 12px 24px;
        background: rgba(0,0,0,0.12);
        border-bottom: 1px solid var(--border-dim);
    }
    .fmt-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        border: 1px solid rgba(255,255,255,0.07);
        background: transparent;
        color: rgba(255,255,255,0.55);
        cursor: pointer;
        transition: all .15s;
        position: relative;
    }
    .fmt-btn:hover {
        background: rgba(255,255,255,0.08);
        color: #fff;
        border-color: rgba(255,255,255,0.2);
    }
    .fmt-btn.cyan:hover  { background: rgba(0,245,255,0.12);  color: var(--neon-cyan);   border-color: rgba(0,245,255,0.3); }
    .fmt-btn.purple:hover{ background: rgba(191,90,242,0.12); color: var(--neon-purple); border-color: rgba(191,90,242,0.3);}
    .fmt-btn.green:hover { background: rgba(48,209,88,0.12);  color: var(--neon-green);  border-color: rgba(48,209,88,0.3); }
    .fmt-btn.gold:hover  { background: rgba(255,214,10,0.12); color: var(--neon-gold);   border-color: rgba(255,214,10,0.3);}
    .fmt-sep {
        width: 1px;
        height: 22px;
        background: rgba(255,255,255,0.08);
        margin: 0 4px;
        flex-shrink: 0;
    }

    /* ─── Form Body ─── */
    .editor-body {
        padding: 30px 30px 24px;
    }

    .field-group {
        margin-bottom: 22px;
    }
    .field-label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.8px;
        color: rgba(255,255,255,0.4);
        margin-bottom: 10px;
    }
    .field-label i { font-size: 12px; }
    .field-label.cyan-label   i { color: var(--neon-cyan); }
    .field-label.purple-label i { color: var(--neon-purple); }
    .field-label.green-label  i { color: var(--neon-green); }

    /* Title Input */
    .title-input-wrap { position: relative; }
    .title-input-wrap .title-line {
        position: absolute;
        bottom: 0; left: 0;
        height: 2px;
        width: 0;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple));
        transition: width .4s ease;
        border-radius: 2px;
    }
    .note-title-input {
        width: 100%;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px;
        padding: 16px 20px;
        font-size: 22px;
        font-weight: 700;
        color: #fff;
        font-family: 'Inter', sans-serif;
        outline: none;
        transition: border-color .3s, box-shadow .3s, background .3s;
        caret-color: var(--neon-cyan);
    }
    .note-title-input::placeholder { color: rgba(255,255,255,0.2); font-weight: 400; font-size: 20px; }
    .note-title-input:focus {
        border-color: rgba(0,245,255,0.4);
        background: rgba(0,245,255,0.03);
        box-shadow: 0 0 0 3px rgba(0,245,255,0.08), 0 0 30px rgba(0,245,255,0.06);
    }

    /* Subject Select */
    .note-select {
        width: 100%;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        padding: 13px 18px;
        font-size: 14px;
        color: rgba(255,255,255,0.7);
        font-family: 'Inter', sans-serif;
        outline: none;
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.35)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        transition: border-color .3s, box-shadow .3s;
    }
    .note-select:focus {
        border-color: rgba(191,90,242,0.4);
        box-shadow: 0 0 0 3px rgba(191,90,242,0.08);
        color: #fff;
    }
    .note-select option, .note-select optgroup {
        background: #1a1040;
        color: #e0e0f0;
    }

    /* Content Textarea */
    .content-wrap { position: relative; }
    .note-content-area {
        width: 100%;
        min-height: 380px;
        background: rgba(0,0,0,0.2);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 16px;
        padding: 20px 22px;
        font-size: 15px;
        line-height: 1.9;
        color: rgba(255,255,255,0.82);
        font-family: 'Inter', sans-serif;
        resize: vertical;
        outline: none;
        transition: border-color .3s, box-shadow .3s, background .3s;
        caret-color: var(--neon-cyan);
    }
    .note-content-area::placeholder { color: rgba(255,255,255,0.18); }
    .note-content-area:focus {
        border-color: rgba(0,245,255,0.3);
        background: rgba(0,245,255,0.02);
        box-shadow: 0 0 0 3px rgba(0,245,255,0.07), 0 0 40px rgba(0,245,255,0.04);
    }

    /* Word Count Bar */
    .word-count-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 4px 0;
        font-size: 12px;
        color: rgba(255,255,255,0.3);
    }
    .wc-stat {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .wc-stat span { color: var(--neon-cyan); font-weight: 700; font-size: 13px; }
    .wc-progress {
        width: 120px;
        height: 3px;
        background: rgba(255,255,255,0.06);
        border-radius: 4px;
        overflow: hidden;
    }
    .wc-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple));
        border-radius: 4px;
        transition: width .3s ease;
        width: 0%;
    }

    /* Color Tag Chips */
    .tag-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .color-chip {
        width: 26px; height: 26px;
        border-radius: 50%;
        cursor: pointer;
        border: 3px solid transparent;
        transition: transform .2s, border-color .2s;
        position: relative;
    }
    .color-chip:hover { transform: scale(1.2); }
    .color-chip.selected { border-color: #fff; transform: scale(1.15); }
    .color-chip::after {
        content: '✓';
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        color: rgba(0,0,0,0.8);
        opacity: 0;
        transition: opacity .2s;
    }
    .color-chip.selected::after { opacity: 1; }
    #note-color { display: none; }
    .tag-label { font-size: 12px; color: rgba(255,255,255,0.35); margin-right: 4px; }

    /* ─── Bottom Action Bar ─── */
    .editor-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        padding: 22px 30px;
        background: rgba(0,0,0,0.15);
        border-top: 1px solid var(--border-dim);
    }
    .footer-left {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .footer-hint {
        font-size: 12px;
        color: rgba(255,255,255,0.28);
    }
    .footer-right {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    /* Buttons */
    .btn-glow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 28px;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.3px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: transform .2s, box-shadow .2s;
        position: relative;
        overflow: hidden;
    }
    .btn-glow::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255,255,255,0.12);
        opacity: 0;
        transition: opacity .2s;
    }
    .btn-glow:hover::after { opacity: 1; }
    .btn-glow:hover { transform: translateY(-2px) scale(1.03); }

    .btn-save {
        background: linear-gradient(135deg, var(--neon-cyan), #0090b8);
        color: #000;
        box-shadow: 0 0 20px rgba(0,245,255,0.35);
    }
    .btn-save:hover { box-shadow: 0 0 35px rgba(0,245,255,0.6); }

    .btn-cancel {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.12);
        color: rgba(255,255,255,0.65);
    }
    .btn-cancel:hover { border-color: var(--neon-pink); color: var(--neon-pink); }

    .btn-preview {
        background: rgba(191,90,242,0.12);
        border: 1px solid rgba(191,90,242,0.3);
        color: var(--neon-purple);
    }
    .btn-preview:hover { background: rgba(191,90,242,0.2); box-shadow: 0 0 20px rgba(191,90,242,0.3); }

    /* Keyboard shortcut badge */
    kbd {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 5px;
        padding: 2px 7px;
        font-size: 11px;
        color: rgba(255,255,255,0.4);
        font-family: monospace;
    }

    /* ─── Stats Panel (right side) ─── */
    .layout-split {
        display: grid;
        grid-template-columns: 1fr 260px;
        gap: 22px;
        align-items: start;
    }

    .stats-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--border-dim);
        border-radius: 20px;
        overflow: hidden;
        position: sticky;
        top: 20px;
    }
    .stats-header {
        padding: 16px 20px;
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
    .stats-header i { color: var(--neon-gold); }
    .stat-row {
        padding: 14px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .stat-row:last-child { border-bottom: none; }
    .stat-name {
        font-size: 12px;
        color: rgba(255,255,255,0.4);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .stat-name i { font-size: 11px; }
    .stat-val {
        font-size: 16px;
        font-weight: 800;
        color: #fff;
    }
    .stat-val.cyan   { color: var(--neon-cyan); text-shadow: 0 0 10px rgba(0,245,255,0.4); }
    .stat-val.purple { color: var(--neon-purple); text-shadow: 0 0 10px rgba(191,90,242,0.4); }
    .stat-val.green  { color: var(--neon-green);  text-shadow: 0 0 10px rgba(48,209,88,0.4); }
    .stat-val.gold   { color: var(--neon-gold);   text-shadow: 0 0 10px rgba(255,214,10,0.4); }

    .tips-box {
        padding: 16px 20px;
        background: rgba(191,90,242,0.05);
        border-top: 1px solid rgba(191,90,242,0.1);
    }
    .tips-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: var(--neon-purple);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .tip-item {
        font-size: 12px;
        color: rgba(255,255,255,0.45);
        padding: 4px 0;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.5;
    }
    .tip-item::before { content: '→'; color: var(--neon-purple); flex-shrink: 0; font-size: 11px; margin-top: 2px; }

    /* ─── Auto-save Indicator ─── */
    .autosave-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        background: var(--neon-green);
        box-shadow: 0 0 8px var(--neon-green);
        animation: autosavePulse 2s ease-in-out infinite;
        display: inline-block;
        margin-right: 4px;
    }
    @keyframes autosavePulse {
        0%,100% { opacity: 1; }
        50%      { opacity: 0.4; }
    }

    /* ─── Responsive ─── */
    @media (max-width: 780px) {
        .layout-split { grid-template-columns: 1fr; }
        .stats-panel  { position: static; }
        .editor-footer { flex-direction: column; align-items: stretch; }
        .footer-right { flex-direction: column; }
        .btn-glow { justify-content: center; }
        .format-bar { gap: 2px; }
    }
    </style>
</head>
<body>
<canvas id="particle-canvas"></canvas>

<div class="page-wrapper">
    <?php include '../includes/student_nav.php'; ?>

    <!-- ─── Hero ─── -->
    <div class="editor-hero">
        <div class="hero-badge">
            <i class="fas <?php echo $isEdit ? 'fa-edit' : 'fa-pen-nib'; ?>"></i>
            <?php echo $isEdit ? 'EDITING NOTE' : 'NEW NOTE'; ?>
        </div>
        <h1 class="hero-title"><?php echo $isEdit ? 'Edit Your Note' : 'Create New Note'; ?></h1>
        <p class="hero-sub">
            <?php echo $isEdit ? 'Make changes and save your updated knowledge.' : 'Capture your knowledge, ideas and study notes.'; ?>
        </p>
    </div>

    <!-- ─── Breadcrumb ─── -->
    <div class="breadcrumb">
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <span class="sep">/</span>
        <a href="notes.php">My Notes</a>
        <span class="sep">/</span>
        <span style="color:var(--neon-purple)"><?php echo $isEdit ? 'Edit #'.$noteId : 'New Note'; ?></span>
    </div>

    <!-- ─── Main ─── -->
    <div class="main-container">

        <!-- Alerts -->
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
            <ul><?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success">
            <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
            <div><?php echo htmlspecialchars($success); ?></div>
        </div>
        <?php endif; ?>

        <!-- ─── Split: Editor + Stats Panel ─── -->
        <div class="layout-split">

            <!-- ── Editor Card ── -->
            <div>
                <form method="POST" id="note-form">
                    <div class="editor-card">

                        <!-- Top Toolbar -->
                        <div class="editor-toolbar">
                            <div class="toolbar-left">
                                <div class="toolbar-dot dot-red"></div>
                                <div class="toolbar-dot dot-yellow"></div>
                                <div class="toolbar-dot dot-green"></div>
                                <span class="toolbar-title">
                                    <i class="fas fa-file-alt" style="font-size:10px;margin-right:4px;"></i>
                                    NOTE EDITOR
                                </span>
                            </div>
                            <div class="toolbar-right">
                                <span class="footer-hint"><span class="autosave-dot"></span>Auto-draft</span>
                                <a href="notes.php" class="tool-btn"><i class="fas fa-times"></i> Close</a>
                            </div>
                        </div>

                        <!-- Format Bar -->
                        <div class="format-bar">
                            <button type="button" class="fmt-btn cyan" onclick="wrapText('**','**')" title="Bold"><b>B</b></button>
                            <button type="button" class="fmt-btn cyan" onclick="wrapText('*','*')" title="Italic"><i>I</i></button>
                            <button type="button" class="fmt-btn cyan" onclick="wrapText('__','__')" title="Underline"><u>U</u></button>
                            <button type="button" class="fmt-btn cyan" onclick="wrapText('~~','~~')" title="Strikethrough"><s>S</s></button>
                            <div class="fmt-sep"></div>
                            <button type="button" class="fmt-btn purple" onclick="insertLine('## ')" title="Heading 2"><i class="fas fa-heading"></i></button>
                            <button type="button" class="fmt-btn purple" onclick="insertLine('> ')" title="Quote"><i class="fas fa-quote-right"></i></button>
                            <button type="button" class="fmt-btn purple" onclick="insertLine('- ')" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                            <button type="button" class="fmt-btn purple" onclick="insertLine('1. ')" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                            <div class="fmt-sep"></div>
                            <button type="button" class="fmt-btn green" onclick="wrapText('`','`')" title="Inline Code"><i class="fas fa-code"></i></button>
                            <button type="button" class="fmt-btn green" onclick="insertLine('```\n','```')" title="Code Block"><i class="fas fa-terminal"></i></button>
                            <button type="button" class="fmt-btn green" onclick="insertLine('---')" title="Horizontal Rule"><i class="fas fa-minus"></i></button>
                            <div class="fmt-sep"></div>
                            <button type="button" class="fmt-btn gold" onclick="clearContent()" title="Clear All"><i class="fas fa-trash-alt"></i></button>
                            <button type="button" class="fmt-btn gold" onclick="copyContent()" title="Copy All"><i class="fas fa-copy"></i></button>
                        </div>

                        <!-- Body -->
                        <div class="editor-body">

                            <!-- Title -->
                            <div class="field-group">
                                <div class="field-label cyan-label">
                                    <i class="fas fa-signature"></i> Note Title
                                </div>
                                <div class="title-input-wrap">
                                    <input
                                        type="text"
                                        name="title"
                                        id="note-title"
                                        class="note-title-input"
                                        placeholder="Give your note a powerful title…"
                                        value="<?php echo htmlspecialchars($note['title'] ?? ''); ?>"
                                        required
                                        autocomplete="off"
                                    >
                                </div>
                            </div>

                            <!-- Subject -->
                            <div class="field-group">
                                <div class="field-label purple-label">
                                    <i class="fas fa-book-open"></i> Subject <span style="opacity:.5;font-weight:400;letter-spacing:0;">(optional)</span>
                                </div>
                                <select name="subject_id" id="subject_id" class="note-select">
                                    <option value="">— No subject —</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <optgroup label="<?php echo htmlspecialchars($cat['name']); ?>">
                                        <?php foreach (getSubjectsByCategory($cat['id']) as $sub): ?>
                                        <option value="<?php echo $sub['id']; ?>"
                                            <?php echo (isset($note['subject_id']) && $note['subject_id'] == $sub['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($sub['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Content -->
                            <div class="field-group">
                                <div class="field-label green-label">
                                    <i class="fas fa-align-left"></i> Content
                                </div>
                                <div class="content-wrap">
                                    <textarea
                                        name="content"
                                        id="note-content"
                                        class="note-content-area"
                                        placeholder="Start writing your notes here… use the toolbar above for formatting ✨"
                                        required
                                    ><?php echo htmlspecialchars($note['content'] ?? ''); ?></textarea>
                                </div>
                                <div class="word-count-bar">
                                    <div class="wc-stat">
                                        <i class="fas fa-font"></i>
                                        <span id="word-count">0</span> words &nbsp;·&nbsp; <span id="char-count">0</span> chars
                                    </div>
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <div class="wc-progress"><div class="wc-fill" id="wc-fill"></div></div>
                                        <span id="reading-time" style="font-size:11px;">~0 min read</span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /editor-body -->

                        <!-- Footer Actions -->
                        <div class="editor-footer">
                            <div class="footer-left">
                                <span class="footer-hint">
                                    <kbd>Ctrl</kbd>+<kbd>S</kbd> to save
                                </span>
                            </div>
                            <div class="footer-right">
                                <a href="notes.php" class="btn-glow btn-cancel">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <button type="submit" class="btn-glow btn-save" id="save-btn">
                                    <i class="fas fa-<?php echo $isEdit ? 'sync-alt' : 'save'; ?>"></i>
                                    <?php echo $isEdit ? 'Update Note' : 'Save Note'; ?>
                                </button>
                            </div>
                        </div>

                    </div><!-- /editor-card -->
                </form>
            </div>

            <!-- ── Stats Panel ── -->
            <div class="stats-panel">
                <div class="stats-header">
                    <i class="fas fa-chart-bar"></i> Note Stats
                </div>
                <div class="stat-row">
                    <span class="stat-name"><i class="fas fa-font" style="color:var(--neon-cyan)"></i> Words</span>
                    <span class="stat-val cyan" id="stat-words">0</span>
                </div>
                <div class="stat-row">
                    <span class="stat-name"><i class="fas fa-text-width" style="color:var(--neon-purple)"></i> Characters</span>
                    <span class="stat-val purple" id="stat-chars">0</span>
                </div>
                <div class="stat-row">
                    <span class="stat-name"><i class="fas fa-paragraph" style="color:var(--neon-green)"></i> Paragraphs</span>
                    <span class="stat-val green" id="stat-paras">0</span>
                </div>
                <div class="stat-row">
                    <span class="stat-name"><i class="fas fa-book-reader" style="color:var(--neon-gold)"></i> Read Time</span>
                    <span class="stat-val gold" id="stat-read">~0 min</span>
                </div>
                <div class="stat-row">
                    <span class="stat-name"><i class="fas fa-list" style="color:var(--neon-pink)"></i> Lines</span>
                    <span class="stat-val" style="color:var(--neon-pink)" id="stat-lines">0</span>
                </div>

                <div class="tips-box">
                    <div class="tips-title"><i class="fas fa-lightbulb"></i> Quick Tips</div>
                    <div class="tip-item">Use <kbd>Ctrl+S</kbd> to save quickly</div>
                    <div class="tip-item">Format with toolbar buttons above</div>
                    <div class="tip-item">Add a subject to organize notes</div>
                    <div class="tip-item">Your draft is auto-saved locally</div>
                </div>
            </div>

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
    const particles = [];

    function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
    window.addEventListener('resize', resize);
    resize();

    for(let i=0;i<70;i++){
        particles.push({
            x: Math.random()*window.innerWidth,
            y: Math.random()*window.innerHeight,
            r: Math.random()*1.8+0.3,
            dx:(Math.random()-.5)*.35,
            dy:(Math.random()-.5)*.35,
            color: COLORS[Math.floor(Math.random()*COLORS.length)],
            alpha: Math.random()*.35+.08
        });
    }

    function draw(){
        ctx.clearRect(0,0,W,H);
        particles.forEach(p=>{
            ctx.beginPath();
            ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle=p.color;
            ctx.globalAlpha=p.alpha;
            ctx.fill();
            p.x+=p.dx; p.y+=p.dy;
            if(p.x<0)p.x=W; if(p.x>W)p.x=0;
            if(p.y<0)p.y=H; if(p.y>H)p.y=0;
        });
        ctx.globalAlpha=1;
        particles.forEach((a,i)=>{
            particles.slice(i+1).forEach(b=>{
                const d=Math.hypot(a.x-b.x, a.y-b.y);
                if(d<100){
                    ctx.beginPath(); ctx.moveTo(a.x,a.y); ctx.lineTo(b.x,b.y);
                    ctx.strokeStyle=a.color;
                    ctx.globalAlpha=(1-d/100)*0.09;
                    ctx.lineWidth=0.5;
                    ctx.stroke();
                }
            });
        });
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    draw();
})();

/* ─────────── LIVE STATS ─────────── */
const textarea = document.getElementById('note-content');

function updateStats(){
    const text = textarea.value;
    const words = text.trim() ? text.trim().split(/\s+/).length : 0;
    const chars = text.length;
    const paras = text.trim() ? text.trim().split(/\n\s*\n/).length : 0;
    const lines = text ? text.split('\n').length : 0;
    const readMin = Math.max(1, Math.ceil(words / 200));

    // Bottom bar
    document.getElementById('word-count').textContent = words.toLocaleString();
    document.getElementById('char-count').textContent = chars.toLocaleString();
    document.getElementById('reading-time').textContent = '~' + readMin + ' min read';

    // Progress bar (max 2000 words = 100%)
    const pct = Math.min(100, (words / 2000) * 100);
    document.getElementById('wc-fill').style.width = pct + '%';

    // Side panel
    document.getElementById('stat-words').textContent = words.toLocaleString();
    document.getElementById('stat-chars').textContent = chars.toLocaleString();
    document.getElementById('stat-paras').textContent = paras;
    document.getElementById('stat-lines').textContent = lines;
    document.getElementById('stat-read').textContent  = '~' + readMin + ' min';

    // Auto-draft to localStorage
    try {
        localStorage.setItem('note_draft_<?php echo $noteId ?: "new"; ?>', JSON.stringify({
            title:   document.getElementById('note-title').value,
            content: text,
            saved:   new Date().toISOString()
        }));
    } catch(e){}
}

textarea.addEventListener('input', updateStats);
document.getElementById('note-title').addEventListener('input', ()=>{
    try {
        localStorage.setItem('note_draft_title', document.getElementById('note-title').value);
    } catch(e){}
});

// Init on load
updateStats();
// Restore draft if empty
<?php if (!$isEdit): ?>
try {
    const draft = JSON.parse(localStorage.getItem('note_draft_new') || 'null');
    if(draft && !textarea.value.trim()){
        if(draft.content){ textarea.value = draft.content; }
        if(draft.title && !document.getElementById('note-title').value){
            document.getElementById('note-title').value = draft.title;
        }
        updateStats();
    }
} catch(e){}
<?php endif; ?>

/* ─────────── FORMAT HELPERS ─────────── */
function wrapText(before, after){
    const el  = textarea;
    const s   = el.selectionStart;
    const e   = el.selectionEnd;
    const sel = el.value.substring(s, e) || 'text';
    el.value  = el.value.substring(0, s) + before + sel + after + el.value.substring(e);
    el.focus();
    el.setSelectionRange(s + before.length, s + before.length + sel.length);
    updateStats();
}

function insertLine(prefix, suffix){
    const el = textarea;
    const s  = el.selectionStart;
    // Find line start
    const lineStart = el.value.lastIndexOf('\n', s - 1) + 1;
    if(suffix){
        el.value = el.value.substring(0, s) + '\n' + prefix + '\n' + suffix + '\n' + el.value.substring(s);
    } else {
        el.value = el.value.substring(0, lineStart) + prefix + el.value.substring(lineStart);
    }
    el.focus();
    updateStats();
}

function clearContent(){
    if(confirm('Clear all note content?')){
        textarea.value = '';
        updateStats();
        textarea.focus();
    }
}

async function copyContent(){
    try {
        await navigator.clipboard.writeText(textarea.value);
        const btn = event.currentTarget;
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i>';
        btn.style.color = 'var(--neon-green)';
        setTimeout(()=>{ btn.innerHTML=orig; btn.style.color=''; }, 1500);
    } catch(e){ alert('Copy failed'); }
}

/* ─────────── Ctrl+S ─────────── */
document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        document.getElementById('save-btn').click();
    }
});

/* ─────────── Save button animation ─────────── */
document.getElementById('note-form').addEventListener('submit', function(){
    const btn = document.getElementById('save-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
    btn.style.opacity = '0.8';
});
</script>
</body>
</html>
