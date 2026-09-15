<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId     = $_SESSION['user_id'];
$categories = getCategories();
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = sanitizeInput($_POST['title']       ?? '');
    $categoryId = intval($_POST['category_id']        ?? 0);
    $subjectId  = intval($_POST['subject_id']         ?? 0);
    $content    = sanitizeInput($_POST['content']     ?? '');

    if (empty($title))   $errors[] = 'Title is required';
    if (!$categoryId)    $errors[] = 'Category is required';
    if (!$subjectId)     $errors[] = 'Subject is required';
    if (empty($content)) $errors[] = 'Content is required';

    if (empty($errors)) {
        $id = createDiscussion($userId, $categoryId, $subjectId, $title, $content);
        header("Location: discussion_view.php?id=" . $id);
        exit();
    }
}

$pageTitle = 'New Discussion — Smart Learning';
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

    /* ─── Hero ─── */
    .disc-hero {
        background: linear-gradient(135deg, #05051a 0%, #130d2a 45%, #060e1e 100%);
        padding: 52px 24px 36px;
        text-align: center;
        border-bottom: 1px solid rgba(191,90,242,0.15);
        position: relative;
        overflow: hidden;
    }
    .disc-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% 0%, rgba(191,90,242,0.14) 0%, transparent 65%);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(191,90,242,0.1);
        border: 1px solid rgba(191,90,242,0.4);
        color: var(--neon-purple);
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
        0%,100% { box-shadow: 0 0 8px rgba(191,90,242,0.3); }
        50%      { box-shadow: 0 0 24px rgba(191,90,242,0.65); }
    }
    .hero-title {
        font-family: 'Orbitron', monospace;
        font-size: clamp(26px, 4.5vw, 46px);
        font-weight: 900;
        background: linear-gradient(90deg, var(--neon-purple), var(--neon-cyan), var(--neon-gold));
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
        position: relative;
        z-index: 1;
    }

    /* ─── Breadcrumb ─── */
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 14px 28px;
        font-size: 13px;
        color: rgba(255,255,255,0.35);
        max-width: 900px;
        margin: 0 auto;
    }
    .breadcrumb a { color: var(--neon-cyan); text-decoration: none; transition: opacity .2s; }
    .breadcrumb a:hover { opacity: .7; }
    .breadcrumb .sep { color: rgba(255,255,255,0.2); }

    /* ─── Main Container ─── */
    .main-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 0 24px 80px;
    }

    /* ─── Layout: Form + Tips sidebar ─── */
    .layout-split {
        display: grid;
        grid-template-columns: 1fr 250px;
        gap: 20px;
        align-items: start;
    }

    /* ─── Editor Card ─── */
    .editor-card {
        background: rgba(255,255,255,0.025);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        border: 1px solid var(--border-dim);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 0 60px rgba(0,0,0,0.4);
    }

    /* ─── Card Toolbar ─── */
    .card-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 22px;
        background: rgba(0,0,0,0.25);
        border-bottom: 1px solid var(--border-dim);
    }
    .toolbar-dots { display: flex; align-items: center; gap: 7px; }
    .dot {
        width: 13px; height: 13px;
        border-radius: 50%;
    }
    .dot-r { background: #ff5f57; box-shadow: 0 0 8px #ff5f57; }
    .dot-y { background: #ffbd2e; box-shadow: 0 0 8px #ffbd2e; }
    .dot-g { background: #28c840; box-shadow: 0 0 8px #28c840; }
    .toolbar-title {
        font-family: 'Orbitron', monospace;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.5px;
        color: rgba(255,255,255,0.3);
        text-transform: uppercase;
    }
    .post-counter {
        font-size: 12px;
        color: rgba(255,255,255,0.28);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .live-dot {
        width: 7px; height: 7px;
        border-radius: 50%;
        background: var(--neon-green);
        box-shadow: 0 0 6px var(--neon-green);
        animation: livePulse 1.8s ease-in-out infinite;
    }
    @keyframes livePulse { 0%,100%{opacity:1;} 50%{opacity:.35;} }

    /* ─── Progress Steps ─── */
    .progress-steps {
        display: flex;
        align-items: center;
        padding: 18px 22px 14px;
        gap: 0;
        background: rgba(0,0,0,0.1);
        border-bottom: 1px solid var(--border-dim);
    }
    .step {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        position: relative;
    }
    .step:not(:last-child)::after {
        content: '';
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
        width: calc(100% - 38px);
        left: 38px;
        height: 2px;
        background: rgba(255,255,255,0.06);
        z-index: 0;
    }
    .step.done:not(:last-child)::after { background: rgba(0,245,255,0.3); }
    .step-num {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
        border: 2px solid rgba(255,255,255,0.1);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.35);
        transition: all .3s;
    }
    .step.done  .step-num { background: rgba(0,245,255,0.15); border-color: var(--neon-cyan); color: var(--neon-cyan); }
    .step.active .step-num { background: rgba(191,90,242,0.2); border-color: var(--neon-purple); color: var(--neon-purple); box-shadow: 0 0 12px rgba(191,90,242,0.35); }
    .step-label {
        font-size: 11px;
        font-weight: 600;
        color: rgba(255,255,255,0.25);
        text-transform: uppercase;
        letter-spacing: 0.8px;
        display: none;
    }
    @media(min-width:600px){ .step-label { display: block; } }
    .step.done  .step-label { color: rgba(0,245,255,0.6); }
    .step.active .step-label { color: rgba(191,90,242,0.8); }

    /* ─── Form Body ─── */
    .form-body { padding: 26px 26px 0; }

    .field-group { margin-bottom: 22px; }
    .field-label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.8px;
        color: rgba(255,255,255,0.38);
        margin-bottom: 10px;
    }
    .field-label i { font-size: 11px; }
    .req-star { color: var(--neon-pink); margin-left: 2px; }

    /* Inputs */
    .form-input, .form-select, .form-textarea {
        width: 100%;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.09);
        border-radius: 13px;
        padding: 14px 18px;
        font-size: 14px;
        color: #fff;
        font-family: 'Inter', sans-serif;
        outline: none;
        transition: border-color .3s, box-shadow .3s, background .3s;
        caret-color: var(--neon-cyan);
    }
    .form-input::placeholder, .form-textarea::placeholder { color: rgba(255,255,255,0.2); }
    .form-input:focus, .form-select:focus, .form-textarea:focus {
        border-color: rgba(191,90,242,0.5);
        background: rgba(191,90,242,0.03);
        box-shadow: 0 0 0 3px rgba(191,90,242,0.08);
    }
    .form-textarea {
        min-height: 200px;
        resize: vertical;
        line-height: 1.8;
    }

    /* Title input special */
    .title-input {
        font-size: 18px;
        font-weight: 700;
        padding: 16px 20px;
    }
    .title-input::placeholder { font-size: 16px; font-weight: 400; }

    /* Select */
    .form-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.3)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        cursor: pointer;
    }
    .form-select option, .form-select optgroup { background: #1a1040; color: #e0e0f0; }

    /* Two-column grid for category + subject */
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media(max-width:500px){ .two-col { grid-template-columns: 1fr; } }

    /* Character counter */
    .char-counter {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 2px 0;
        font-size: 11px;
        color: rgba(255,255,255,0.28);
    }
    #char-fill {
        display: inline-block;
        height: 3px;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple));
        border-radius: 3px;
        width: 0%;
        transition: width .3s;
        vertical-align: middle;
    }

    /* Format Quick-Buttons */
    .fmt-row {
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .fmt-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.5);
        cursor: pointer;
        transition: all .15s;
        font-family: 'Inter', sans-serif;
    }
    .fmt-pill:hover { background: rgba(0,245,255,0.1); border-color: rgba(0,245,255,0.3); color: var(--neon-cyan); }

    /* Tags Input */
    .tags-input-wrap {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.09);
        border-radius: 13px;
        padding: 10px 14px;
        min-height: 48px;
        cursor: text;
        transition: border-color .3s, box-shadow .3s;
    }
    .tags-input-wrap:focus-within {
        border-color: rgba(191,90,242,0.5);
        box-shadow: 0 0 0 3px rgba(191,90,242,0.08);
    }
    .tag-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(191,90,242,0.14);
        border: 1px solid rgba(191,90,242,0.3);
        color: var(--neon-purple);
        border-radius: 8px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .tag-chip button {
        background: none;
        border: none;
        color: rgba(191,90,242,0.7);
        cursor: pointer;
        font-size: 11px;
        padding: 0;
        margin-left: 2px;
        line-height: 1;
    }
    .tag-chip button:hover { color: var(--neon-pink); }
    .tag-real-input {
        background: transparent;
        border: none;
        outline: none;
        font-size: 13px;
        color: rgba(255,255,255,0.7);
        font-family: 'Inter', sans-serif;
        min-width: 80px;
        flex: 1;
        caret-color: var(--neon-purple);
    }
    .tag-real-input::placeholder { color: rgba(255,255,255,0.2); }

    /* ─── Alert ─── */
    .alert-error {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        background: rgba(255,55,95,0.09);
        border: 1px solid rgba(255,55,95,0.3);
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 20px;
        animation: slideDown .3s ease;
    }
    @keyframes slideDown { from{opacity:0;transform:translateY(-8px);} to{opacity:1;transform:translateY(0);} }
    .alert-error i { color: var(--neon-pink); font-size: 18px; flex-shrink: 0; margin-top: 2px; }
    .alert-error ul { margin: 0; padding-left: 14px; color: var(--neon-pink); font-size: 14px; }
    .alert-error li { margin: 3px 0; }

    /* ─── Footer ─── */
    .form-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 20px 26px;
        border-top: 1px solid var(--border-dim);
        background: rgba(0,0,0,0.15);
    }
    .footer-hints {
        font-size: 12px;
        color: rgba(255,255,255,0.28);
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    kbd {
        background: rgba(255,255,255,0.07);
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 5px;
        padding: 2px 7px;
        font-size: 10px;
        font-family: monospace;
    }

    /* ─── Buttons ─── */
    .btn-post {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 13px 32px;
        border-radius: 50px;
        font-size: 15px;
        font-weight: 800;
        letter-spacing: 0.3px;
        background: linear-gradient(135deg, var(--neon-purple), #8b49f5);
        color: #fff;
        border: none;
        cursor: pointer;
        box-shadow: 0 0 22px rgba(191,90,242,0.4);
        transition: transform .2s, box-shadow .2s;
        position: relative;
        overflow: hidden;
    }
    .btn-post::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255,255,255,0.12);
        opacity: 0;
        transition: opacity .2s;
    }
    .btn-post:hover::after { opacity: 1; }
    .btn-post:hover { transform: translateY(-2px) scale(1.03); box-shadow: 0 0 36px rgba(191,90,242,0.65); }

    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 20px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        color: rgba(255,255,255,0.55);
        text-decoration: none;
        transition: all .2s;
    }
    .btn-back:hover { border-color: rgba(255,255,255,0.2); color: #fff; }

    /* ─── Side Panel ─── */
    .side-panel {
        display: flex;
        flex-direction: column;
        gap: 14px;
        position: sticky;
        top: 20px;
    }
    .side-card {
        background: rgba(255,255,255,0.025);
        border: 1px solid var(--border-dim);
        border-radius: 18px;
        overflow: hidden;
    }
    .side-head {
        padding: 13px 18px;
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
    .side-body { padding: 16px; }
    .tip-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        font-size: 13px;
        color: rgba(255,255,255,0.5);
        line-height: 1.55;
    }
    .tip-item:last-child { border-bottom: none; }
    .tip-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: rgba(191,90,242,0.15);
        color: var(--neon-purple);
        font-size: 10px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .rule-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 2px;
        font-size: 12px;
        color: rgba(255,255,255,0.45);
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }
    .rule-row:last-child { border-bottom: none; }
    .rule-row i { font-size: 11px; flex-shrink: 0; }

    /* Live preview badge */
    .preview-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        font-weight: 700;
        background: rgba(48,209,88,0.1);
        border: 1px solid rgba(48,209,88,0.25);
        color: var(--neon-green);
        border-radius: 50px;
        padding: 2px 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Responsive */
    @media(max-width:720px){
        .layout-split { grid-template-columns: 1fr; }
        .side-panel { position: static; }
    }
    </style>
</head>
<body>
<canvas id="particle-canvas"></canvas>
<div class="page-wrapper">
    <?php include '../includes/student_nav.php'; ?>

    <!-- ─── Hero ─── -->
    <div class="disc-hero">
        <div class="hero-badge"><i class="fas fa-comments"></i> START A DISCUSSION</div>
        <h1 class="hero-title">New Discussion</h1>
        <p class="hero-sub">Share your question, idea or knowledge with the community</p>
    </div>

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <span class="sep">/</span>
        <a href="discussions.php">Forum</a>
        <span class="sep">/</span>
        <span style="color:var(--neon-purple)">New Discussion</span>
    </div>

    <!-- ─── Main ─── -->
    <div class="main-container">
        <div class="layout-split">

            <!-- ── Left: Form ── -->
            <div>
                <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <ul><?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>

                <form method="POST" id="disc-form">
                    <div class="editor-card">

                        <!-- Toolbar -->
                        <div class="card-toolbar">
                            <div style="display:flex;align-items:center;gap:14px;">
                                <div class="toolbar-dots">
                                    <div class="dot dot-r"></div>
                                    <div class="dot dot-y"></div>
                                    <div class="dot dot-g"></div>
                                </div>
                                <span class="toolbar-title">Discussion Editor</span>
                            </div>
                            <div class="post-counter">
                                <div class="live-dot"></div> Live
                            </div>
                        </div>

                        <!-- Progress Steps -->
                        <div class="progress-steps" id="progress-steps">
                            <div class="step active" id="step-1">
                                <div class="step-num">1</div>
                                <span class="step-label">Title</span>
                            </div>
                            <div class="step" id="step-2">
                                <div class="step-num">2</div>
                                <span class="step-label">Category</span>
                            </div>
                            <div class="step" id="step-3">
                                <div class="step-num">3</div>
                                <span class="step-label">Content</span>
                            </div>
                            <div class="step" id="step-4">
                                <div class="step-num"><i class="fas fa-check" style="font-size:10px;"></i></div>
                                <span class="step-label">Post!</span>
                            </div>
                        </div>

                        <!-- Form Fields -->
                        <div class="form-body">

                            <!-- Title -->
                            <div class="field-group">
                                <div class="field-label">
                                    <i class="fas fa-heading" style="color:var(--neon-cyan)"></i>
                                    Discussion Title <span class="req-star">*</span>
                                </div>
                                <input
                                    type="text"
                                    name="title"
                                    id="disc-title"
                                    class="form-input title-input"
                                    placeholder="Ask a clear, specific question…"
                                    value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                                    required
                                    autocomplete="off"
                                    maxlength="150"
                                >
                                <div class="char-counter">
                                    <span id="title-chars">0 / 150 characters</span>
                                    <span style="width:120px;background:rgba(255,255,255,0.06);height:3px;border-radius:3px;display:inline-block;overflow:hidden;">
                                        <span id="title-fill" style="display:block;height:100%;background:linear-gradient(90deg,var(--neon-cyan),var(--neon-purple));width:0%;border-radius:3px;transition:width .3s;"></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Category + Subject -->
                            <div class="field-group">
                                <div class="two-col">
                                    <div>
                                        <div class="field-label">
                                            <i class="fas fa-layer-group" style="color:var(--neon-purple)"></i>
                                            Category <span class="req-star">*</span>
                                        </div>
                                        <select name="category_id" id="disc-cat" class="form-select" required onchange="loadSubjects(this.value)">
                                            <option value="">— Select Category —</option>
                                            <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"
                                                <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <div class="field-label">
                                            <i class="fas fa-book" style="color:var(--neon-green)"></i>
                                            Subject <span class="req-star">*</span>
                                        </div>
                                        <select name="subject_id" id="disc-sub" class="form-select" required>
                                            <option value="">— Select Subject —</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Tags -->
                            <div class="field-group">
                                <div class="field-label">
                                    <i class="fas fa-tags" style="color:var(--neon-gold)"></i>
                                    Tags <span style="opacity:.5;font-weight:400;font-size:10px;">(optional)</span>
                                </div>
                                <div class="tags-input-wrap" id="tags-wrap" onclick="document.getElementById('tag-input').focus()">
                                    <div id="tag-chips"></div>
                                    <input type="text" id="tag-input" class="tag-real-input" placeholder="Add tags, press Enter…" maxlength="20">
                                </div>
                                <input type="hidden" name="tags" id="tags-hidden">
                            </div>

                            <!-- Content -->
                            <div class="field-group">
                                <div class="field-label" style="justify-content:space-between;">
                                    <span>
                                        <i class="fas fa-align-left" style="color:var(--neon-pink)"></i>
                                        Content <span class="req-star">*</span>
                                    </span>
                                    <span class="preview-tag"><i class="fas fa-circle" style="font-size:7px;"></i> Writing</span>
                                </div>

                                <!-- Format Quick Buttons -->
                                <div class="fmt-row">
                                    <button type="button" class="fmt-pill" onclick="wrapSel('**','**')"><b>B</b></button>
                                    <button type="button" class="fmt-pill" onclick="wrapSel('*','*')"><i>I</i></button>
                                    <button type="button" class="fmt-pill" onclick="insertLine('## ')"><i class="fas fa-heading"></i></button>
                                    <button type="button" class="fmt-pill" onclick="insertLine('- ')"><i class="fas fa-list-ul"></i></button>
                                    <button type="button" class="fmt-pill" onclick="insertLine('1. ')"><i class="fas fa-list-ol"></i></button>
                                    <button type="button" class="fmt-pill" onclick="wrapSel('`','`')"><i class="fas fa-code"></i></button>
                                    <button type="button" class="fmt-pill" onclick="insertLine('> ')"><i class="fas fa-quote-right"></i></button>
                                </div>

                                <textarea
                                    name="content"
                                    id="disc-content"
                                    class="form-textarea"
                                    placeholder="Describe your question in detail. Include what you've tried, what you expect, and what actually happens…"
                                    required
                                ><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                                <div class="char-counter">
                                    <span id="content-words">0 words · 0 chars</span>
                                    <span id="content-read" style="font-size:11px;">~0 min read</span>
                                </div>
                            </div>

                        </div><!-- /form-body -->

                        <!-- Footer -->
                        <div class="form-footer">
                            <div class="footer-hints">
                                <span><kbd>Ctrl</kbd>+<kbd>Enter</kbd> to post</span>
                                <span style="color:rgba(255,255,255,0.15)">·</span>
                                <span>Be respectful &amp; clear</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <a href="discussions.php" class="btn-back">
                                    <i class="fas fa-arrow-left"></i> Cancel
                                </a>
                                <button type="submit" class="btn-post" id="post-btn">
                                    <i class="fas fa-paper-plane"></i> Post Discussion
                                </button>
                            </div>
                        </div>

                    </div><!-- /editor-card -->
                </form>
            </div>

            <!-- ── Right: Side Panel ── -->
            <div class="side-panel">

                <!-- How to write well -->
                <div class="side-card">
                    <div class="side-head"><i class="fas fa-star" style="color:var(--neon-gold)"></i> Writing Tips</div>
                    <div class="side-body">
                        <div class="tip-item"><div class="tip-num">1</div>Write a clear, specific title that describes your question</div>
                        <div class="tip-item"><div class="tip-num">2</div>Choose the correct category &amp; subject</div>
                        <div class="tip-item"><div class="tip-num">3</div>Explain what you tried and what went wrong</div>
                        <div class="tip-item"><div class="tip-num">4</div>Add relevant tags to help others find your post</div>
                        <div class="tip-item"><div class="tip-num">5</div>Keep it respectful — we learn better together!</div>
                    </div>
                </div>

                <!-- Community Rules -->
                <div class="side-card">
                    <div class="side-head"><i class="fas fa-shield-alt" style="color:var(--neon-cyan)"></i> Community Rules</div>
                    <div class="side-body">
                        <div class="rule-row"><i class="fas fa-check" style="color:var(--neon-green)"></i> Be respectful and kind</div>
                        <div class="rule-row"><i class="fas fa-check" style="color:var(--neon-green)"></i> Search before posting</div>
                        <div class="rule-row"><i class="fas fa-check" style="color:var(--neon-green)"></i> Use proper formatting</div>
                        <div class="rule-row"><i class="fas fa-times" style="color:var(--neon-pink)"></i> No spam or off-topic</div>
                        <div class="rule-row"><i class="fas fa-times" style="color:var(--neon-pink)"></i> No plagiarism</div>
                    </div>
                </div>

                <!-- Progress card -->
                <div style="background:linear-gradient(135deg,rgba(191,90,242,0.08),rgba(0,245,255,0.06));border:1px solid rgba(191,90,242,0.15);border-radius:18px;padding:18px;text-align:center;">
                    <div style="font-size:36px;margin-bottom:10px;">💬</div>
                    <div id="progress-msg" style="font-size:13px;font-weight:600;color:rgba(255,255,255,0.65);line-height:1.6;">
                        Fill in the form to post your discussion to the community
                    </div>
                    <div style="margin-top:14px;background:rgba(255,255,255,0.06);border-radius:6px;overflow:hidden;height:5px;">
                        <div id="form-progress" style="height:100%;background:linear-gradient(90deg,var(--neon-purple),var(--neon-cyan));width:0%;transition:width .4s ease;border-radius:6px;"></div>
                    </div>
                    <div id="progress-label" style="font-size:11px;color:rgba(255,255,255,0.3);margin-top:6px;">0% complete</div>
                </div>

            </div>

        </div>
    </div><!-- /main-container -->

    <?php include '../includes/footer.php'; ?>
</div><!-- /page-wrapper -->

<script>
/* ─────────── PARTICLE CANVAS ─────────── */
(function(){
    const canvas = document.getElementById('particle-canvas');
    const ctx = canvas.getContext('2d');
    let W, H;
    const COLORS = ['#00f5ff','#bf5af2','#30d158','#ffd60a'];
    const pts = [];
    function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
    window.addEventListener('resize', resize); resize();
    for(let i=0;i<65;i++) pts.push({ x:Math.random()*window.innerWidth, y:Math.random()*window.innerHeight, r:Math.random()*1.6+.3, dx:(Math.random()-.5)*.32, dy:(Math.random()-.5)*.32, color:COLORS[Math.floor(Math.random()*COLORS.length)], alpha:Math.random()*.28+.06 });
    function draw(){
        ctx.clearRect(0,0,W,H);
        pts.forEach(p=>{ ctx.beginPath(); ctx.arc(p.x,p.y,p.r,0,Math.PI*2); ctx.fillStyle=p.color; ctx.globalAlpha=p.alpha; ctx.fill(); p.x+=p.dx; p.y+=p.dy; if(p.x<0)p.x=W; if(p.x>W)p.x=0; if(p.y<0)p.y=H; if(p.y>H)p.y=0; });
        ctx.globalAlpha=1;
        pts.forEach((a,i)=>pts.slice(i+1).forEach(b=>{ const d=Math.hypot(a.x-b.x,a.y-b.y); if(d<90){ ctx.beginPath();ctx.moveTo(a.x,a.y);ctx.lineTo(b.x,b.y);ctx.strokeStyle=a.color;ctx.globalAlpha=(1-d/90)*.08;ctx.lineWidth=.5;ctx.stroke(); } }));
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    draw();
})();

/* ─────────── TITLE CHAR COUNT ─────────── */
const titleInput    = document.getElementById('disc-title');
const titleChars    = document.getElementById('title-chars');
const titleFill     = document.getElementById('title-fill');
const contentArea   = document.getElementById('disc-content');
const contentWords  = document.getElementById('content-words');
const contentRead   = document.getElementById('content-read');

titleInput.addEventListener('input', ()=>{
    const len = titleInput.value.length;
    titleChars.textContent = len + ' / 150 characters';
    titleFill.style.width  = (len/150*100) + '%';
    updateProgress();
});

contentArea.addEventListener('input', ()=>{
    const t     = contentArea.value.trim();
    const words = t ? t.split(/\s+/).length : 0;
    const chars = contentArea.value.length;
    const read  = Math.max(1, Math.ceil(words/200));
    contentWords.textContent = `${words.toLocaleString()} words · ${chars.toLocaleString()} chars`;
    contentRead.textContent  = `~${read} min read`;
    updateProgress();
});

/* ─────────── PROGRESS INDICATOR ─────────── */
function updateProgress(){
    const hasTitle   = titleInput.value.trim().length > 0;
    const hasCat     = document.getElementById('disc-cat').value !== '';
    const hasSub     = document.getElementById('disc-sub').value !== '';
    const hasContent = contentArea.value.trim().length > 10;

    const steps  = [hasTitle, hasCat, hasSub, hasContent];
    const done   = steps.filter(Boolean).length;
    const pct    = Math.round((done / steps.length) * 100);

    document.getElementById('form-progress').style.width  = pct + '%';
    document.getElementById('progress-label').textContent = pct + '% complete';

    const msgs = ['Fill in the title to get started','Now choose a category & subject','Great! Now write your content','Looking good! Ready to post 🚀'];
    const idx  = Math.min(done, msgs.length-1);
    document.getElementById('progress-msg').textContent = msgs[idx];

    // Step indicators
    const stepEls = [document.getElementById('step-1'),document.getElementById('step-2'),document.getElementById('step-3'),document.getElementById('step-4')];
    stepEls.forEach((el,i)=>{
        el.classList.remove('done','active');
        if(i < done)       el.classList.add('done');
        else if(i === done) el.classList.add('active');
    });
}

document.getElementById('disc-cat').addEventListener('change', updateProgress);
document.getElementById('disc-sub').addEventListener('change', updateProgress);

/* ─────────── SUBJECTS AJAX ─────────── */
function loadSubjects(catId) {
    const sub = document.getElementById('disc-sub');
    sub.innerHTML = '<option value="">Loading…</option>';
    fetch('get_subjects.php?category_id=' + catId)
        .then(r => r.json())
        .then(data => {
            sub.innerHTML = '<option value="">— Select Subject —</option>';
            data.forEach(s => {
                sub.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            });
            updateProgress();
        })
        .catch(()=>{ sub.innerHTML='<option value="">Error loading</option>'; });
}

<?php if (!empty($_POST['category_id'])): ?>
loadSubjects(<?php echo intval($_POST['category_id']); ?>);
<?php endif; ?>

/* ─────────── TAGS ─────────── */
const tagInput  = document.getElementById('tag-input');
const tagChips  = document.getElementById('tag-chips');
const tagsHidden= document.getElementById('tags-hidden');
let tags = [];

tagInput.addEventListener('keydown', e => {
    if ((e.key === 'Enter' || e.key === ',') && tagInput.value.trim()) {
        e.preventDefault();
        const tag = tagInput.value.trim().replace(/,/g,'').toLowerCase();
        if (tag && !tags.includes(tag) && tags.length < 5) {
            tags.push(tag);
            renderTags();
        }
        tagInput.value = '';
    }
    if (e.key === 'Backspace' && !tagInput.value && tags.length) {
        tags.pop();
        renderTags();
    }
});

function renderTags(){
    tagChips.innerHTML = '';
    tags.forEach((t,i) => {
        const chip = document.createElement('div');
        chip.className = 'tag-chip';
        chip.innerHTML = `${t}<button type="button" onclick="removeTag(${i})"><i class='fas fa-times'></i></button>`;
        tagChips.appendChild(chip);
    });
    tagsHidden.value = tags.join(',');
}
function removeTag(i){ tags.splice(i,1); renderTags(); }

/* ─────────── FORMAT HELPERS ─────────── */
function wrapSel(before, after){
    const s   = contentArea.selectionStart;
    const e   = contentArea.selectionEnd;
    const sel = contentArea.value.substring(s,e) || 'text';
    contentArea.value = contentArea.value.substring(0,s) + before + sel + after + contentArea.value.substring(e);
    contentArea.focus();
    contentArea.setSelectionRange(s+before.length, s+before.length+sel.length);
}
function insertLine(prefix){
    const s = contentArea.selectionStart;
    const ls = contentArea.value.lastIndexOf('\n', s-1)+1;
    contentArea.value = contentArea.value.substring(0,ls) + prefix + contentArea.value.substring(ls);
    contentArea.focus();
}

/* ─────────── Ctrl+Enter ─────────── */
document.addEventListener('keydown', e => {
    if ((e.ctrlKey||e.metaKey) && e.key==='Enter') {
        e.preventDefault();
        document.getElementById('post-btn').click();
    }
});

/* ─────────── Submit animation ─────────── */
document.getElementById('disc-form').addEventListener('submit', ()=>{
    const btn = document.getElementById('post-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting…';
    btn.style.opacity = '0.85';
    btn.disabled = true;
});

// Initial state
updateProgress();
</script>
</body>
</html>
