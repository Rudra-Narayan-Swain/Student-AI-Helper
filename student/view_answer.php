<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$question_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$question = null;
$error_message = '';

if ($question_id > 0) {
    if (isset($_GET['retry']) && $_GET['retry'] == '1') {
        $stmt = $conn->prepare("SELECT q.*, u.id as owner_id FROM questions q JOIN users u ON q.user_id = u.id WHERE q.id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $retryQ = $stmt->get_result()->fetch_assoc();
        if ($retryQ && $retryQ['owner_id'] == $_SESSION['user_id']) {
            $aiSettings = getAISettings();
            if ($aiSettings) {
                try {
                    $aiResponse = callAI($retryQ['question_text'], $aiSettings);
                    $animationData = generateAnimationData($aiResponse);
                    $upd = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
                    $aiResponseJson = json_encode($aiResponse);
                    $animationDataJson = json_encode($animationData);
                    $upd->bind_param("ssi", $aiResponseJson, $animationDataJson, $question_id);
                    $upd->execute();
                } catch (Exception $e) { }
            }
        }
        header("Location: view_answer.php?id=" . $question_id);
        exit();
    }

    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name, u.name as user_name
                           FROM questions q
                           JOIN categories c ON q.category_id = c.id
                           JOIN subjects s ON q.subject_id = s.id
                           JOIN users u ON q.user_id = u.id
                           WHERE q.id = ?");
    if ($stmt === false) {
        $error_message = "Database error: " . $conn->error;
    } else {
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $question = $result->fetch_assoc();
        } else {
            $error_message = "Question not found.";
        }
    }
}

if (!$question && empty($error_message)) {
    $error_message = "Question not found.";
}

if ($question && empty($question['ai_response'])) {
    $aiSettings = getAISettings();
    if ($aiSettings) {
        try {
            $aiResponse = callAI($question['question_text'], $aiSettings);
            $animationData = generateAnimationData($aiResponse);
            $aiResponseJson = json_encode($aiResponse);
            $animationDataJson = json_encode($animationData);
            $upd = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
            $upd->bind_param("ssi", $aiResponseJson, $animationDataJson, $question_id);
            $upd->execute();
            $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name, u.name as user_name FROM questions q JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id JOIN users u ON q.user_id = u.id WHERE q.id = ?");
            $stmt->bind_param("i", $question_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 1) $question = $result->fetch_assoc();
        } catch (Exception $e) {
            error_log("Auto AI processing failed: " . $e->getMessage());
        }
    }
}

$canBookmark = ($question && $question['user_id'] == $_SESSION['user_id']);
$pageTitle = 'AI Answer — Smart Learning';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
    :root {
        --neon-cyan:   #00f5ff;
        --neon-purple: #bf5af2;
        --neon-green:  #30d158;
        --neon-gold:   #ffd60a;
        --neon-pink:   #ff375f;
        --bg-dark:     #0a0a1a;
        --bg-card:     rgba(255,255,255,0.04);
        --border-glow: rgba(0,245,255,0.25);
    }

    * { box-sizing: border-box; }

    body {
        margin: 0;
        font-family: 'Inter', sans-serif;
        background: var(--bg-dark);
        color: #e0e0f0;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* ─── Particle canvas ─── */
    #particle-canvas {
        position: fixed;
        inset: 0;
        z-index: 0;
        pointer-events: none;
    }

    /* ─── Main layout wrapper ─── */
    .page-wrapper {
        position: relative;
        z-index: 1;
    }

    /* ─── Hero banner ─── */
    .hero-banner {
        background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
        padding: 60px 20px 40px;
        text-align: center;
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid var(--border-glow);
    }
    .hero-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% 0%, rgba(0,245,255,0.12) 0%, transparent 70%);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(0,245,255,0.1);
        border: 1px solid var(--neon-cyan);
        color: var(--neon-cyan);
        padding: 6px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 1px;
        margin-bottom: 18px;
        animation: heroGlow 3s ease-in-out infinite;
    }
    @keyframes heroGlow {
        0%,100% { box-shadow: 0 0 10px rgba(0,245,255,0.3); }
        50%      { box-shadow: 0 0 25px rgba(0,245,255,0.6); }
    }
    .hero-title {
        font-family: 'Orbitron', monospace;
        font-size: clamp(28px, 5vw, 52px);
        font-weight: 900;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple), var(--neon-gold));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin: 0 0 12px;
        line-height: 1.2;
    }
    .hero-sub {
        color: rgba(255,255,255,0.55);
        font-size: 15px;
        max-width: 500px;
        margin: 0 auto 30px;
    }

    /* AI Processing Progress */
    .ai-progress-bar {
        max-width: 420px;
        margin: 0 auto;
    }
    .ai-progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        color: rgba(255,255,255,0.5);
        margin-bottom: 8px;
    }
    .ai-progress-track {
        height: 5px;
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
        overflow: hidden;
    }
    .ai-progress-fill {
        height: 100%;
        width: 100%;
        border-radius: 10px;
        background: linear-gradient(90deg, var(--neon-cyan), var(--neon-purple));
        box-shadow: 0 0 10px var(--neon-cyan);
        animation: progressShimmer 2s ease-in-out infinite;
    }
    @keyframes progressShimmer {
        0%   { opacity: 0.7; }
        50%  { opacity: 1; }
        100% { opacity: 0.7; }
    }

    /* ─── Breadcrumb ─── */
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 14px 24px;
        font-size: 13px;
        color: rgba(255,255,255,0.4);
    }
    .breadcrumb a {
        color: var(--neon-cyan);
        text-decoration: none;
        transition: opacity .2s;
    }
    .breadcrumb a:hover { opacity: .7; }
    .breadcrumb span { color: rgba(255,255,255,0.25); }

    /* ─── Container ─── */
    .main-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 24px 60px;
    }

    /* ─── Glass Card ─── */
    .glass-card {
        background: var(--bg-card);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 20px;
        overflow: hidden;
        transition: transform .3s ease, box-shadow .3s ease;
    }
    .glass-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 60px rgba(0,0,0,0.4);
    }

    /* ─── Question Card ─── */
    .question-card {
        background: linear-gradient(135deg, rgba(0,245,255,0.06), rgba(191,90,242,0.06));
        border: 1px solid var(--border-glow);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
        opacity: 0;
        transform: translateY(30px);
        transition: opacity .6s ease, transform .6s ease;
    }
    .question-card.revealed {
        opacity: 1;
        transform: translateY(0);
    }
    .question-card::before {
        content: '';
        position: absolute;
        top: -2px; left: -2px; right: -2px; bottom: -2px;
        background: linear-gradient(135deg, var(--neon-cyan), var(--neon-purple));
        border-radius: 21px;
        z-index: -1;
        opacity: 0.15;
    }
    .q-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
    }
    .q-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 14px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .q-badge.cat  { background: rgba(0,245,255,0.12);  color: var(--neon-cyan);   border: 1px solid rgba(0,245,255,0.3);   }
    .q-badge.subj { background: rgba(191,90,242,0.12); color: var(--neon-purple); border: 1px solid rgba(191,90,242,0.3); }
    .q-badge.user { background: rgba(48,209,88,0.1);   color: var(--neon-green);  border: 1px solid rgba(48,209,88,0.3);  }
    .q-badge.date { background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.5); border: 1px solid rgba(255,255,255,0.1); }
    .q-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--neon-cyan);
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .q-title::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, var(--neon-cyan), transparent);
    }
    .q-text {
        font-size: 17px;
        line-height: 1.8;
        color: rgba(255,255,255,0.88);
        background: rgba(0,0,0,0.2);
        border-left: 3px solid var(--neon-cyan);
        padding: 16px 20px;
        border-radius: 0 12px 12px 0;
    }

    /* ═══ TRUE FULL-WIDTH HORIZONTAL ANSWER ROW ═══ */
    .answer-grid {
        display: flex;
        flex-direction: row;
        align-items: stretch;
        gap: 0;
        margin-bottom: 28px;
        border-radius: 20px;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.07);
        background: rgba(255,255,255,0.02);
    }

    /* ─── Each Answer Column ─── */
    .ans-section {
        flex: 1 1 0;
        padding: 28px 22px;
        position: relative;
        overflow: hidden;
        opacity: 0;
        transform: translateY(24px);
        transition: opacity .55s ease, transform .55s ease;
        border-right: 1px solid rgba(255,255,255,0.06);
    }
    .ans-section:last-child { border-right: none; }
    .ans-section.revealed   { opacity: 1; transform: translateY(0); }
    .ans-section::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
    }
    /* Hover highlight */
    .ans-section:hover { background: rgba(255,255,255,0.03); }

    /* Entrance stagger delays */
    #sec-exp   { transition-delay: 0.0s; }
    #sec-ex    { transition-delay: 0.12s; }
    #sec-con   { transition-delay: 0.24s; }
    #sec-steps { transition-delay: 0.36s; }

    /* ─── Unique Section Icon Animations ─── */

    /* Explanation: pulsing cyan glow */
    .ans-explanation .ans-icon {
        animation: explainPulse 2s ease-in-out infinite;
    }
    @keyframes explainPulse {
        0%,100% { box-shadow: 0 0 0 0 rgba(0,245,255,0.55); transform: scale(1); }
        50%      { box-shadow: 0 0 0 14px rgba(0,245,255,0); transform: scale(1.12); }
    }

    /* Examples: flask bounce + shake */
    .ans-examples .ans-icon {
        animation: exampleBounce 1.8s cubic-bezier(.36,.07,.19,.97) infinite;
        transform-origin: center bottom;
    }
    @keyframes exampleBounce {
        0%,100% { transform: translateY(0) rotate(0deg); }
        20%      { transform: translateY(-10px) rotate(-6deg); }
        40%      { transform: translateY(0) rotate(4deg); }
        60%      { transform: translateY(-5px) rotate(-3deg); }
        80%      { transform: translateY(0) rotate(2deg); }
    }

    /* Concepts: orbit spin + dashed ring */
    .ans-concepts .ans-icon {
        position: relative;
        animation: conceptSpin 3.5s linear infinite;
    }
    @keyframes conceptSpin {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }
    .ans-concepts .ans-icon::after {
        content: '';
        position: absolute;
        inset: -7px;
        border-radius: 50%;
        border: 2px dashed var(--neon-gold);
        animation: orbitRing 3.5s linear infinite reverse;
    }
    @keyframes orbitRing {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }

    /* Steps: expanding ripple */
    .ans-steps .ans-icon {
        animation: stepsRipple 2.2s ease-in-out infinite;
    }
    @keyframes stepsRipple {
        0%,100% { box-shadow: 0 0 0 0 rgba(48,209,88,0.65); }
        40%      { box-shadow: 0 0 0 10px rgba(48,209,88,0.12); }
        80%      { box-shadow: 0 0 0 20px rgba(48,209,88,0); }
    }

    /* Explanation */
    .ans-explanation {
        background: linear-gradient(135deg, rgba(0,245,255,0.07), rgba(0,100,120,0.06));
        border: 1px solid rgba(0,245,255,0.18);
    }
    .ans-explanation::before { background: linear-gradient(90deg, var(--neon-cyan), transparent); }

    /* Steps */
    .ans-steps {
        background: linear-gradient(135deg, rgba(48,209,88,0.07), rgba(0,100,50,0.06));
        border: 1px solid rgba(48,209,88,0.18);
    }
    .ans-steps::before { background: linear-gradient(90deg, var(--neon-green), transparent); }

    /* Examples */
    .ans-examples {
        background: linear-gradient(135deg, rgba(191,90,242,0.07), rgba(100,0,140,0.06));
        border: 1px solid rgba(191,90,242,0.18);
    }
    .ans-examples::before { background: linear-gradient(90deg, var(--neon-purple), transparent); }

    /* Concepts */
    .ans-concepts {
        background: linear-gradient(135deg, rgba(255,214,10,0.07), rgba(140,100,0,0.06));
        border: 1px solid rgba(255,214,10,0.18);
    }
    .ans-concepts::before { background: linear-gradient(90deg, var(--neon-gold), transparent); }

    .ans-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .ans-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .ans-explanation .ans-icon { background: rgba(0,245,255,0.15); color: var(--neon-cyan); }
    .ans-steps     .ans-icon { background: rgba(48,209,88,0.15);  color: var(--neon-green); }
    .ans-examples  .ans-icon { background: rgba(191,90,242,0.15); color: var(--neon-purple); }
    .ans-concepts  .ans-icon { background: rgba(255,214,10,0.15); color: var(--neon-gold); }

    .ans-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        opacity: 0.6;
    }
    .ans-title {
        font-size: 17px;
        font-weight: 700;
        margin: 0;
    }
    .ans-explanation .ans-title { color: var(--neon-cyan); }
    .ans-steps      .ans-title { color: var(--neon-green); }
    .ans-examples   .ans-title { color: var(--neon-purple); }
    .ans-concepts   .ans-title { color: var(--neon-gold); }

    .ans-body {
        font-size: 15px;
        line-height: 1.8;
        color: rgba(255,255,255,0.78);
    }
    .ans-body p { margin: 0; }

    /* Steps list */
    .steps-list {
        list-style: none;
        padding: 0;
        margin: 0;
        counter-reset: step-counter;
    }
    .steps-list li {
        counter-increment: step-counter;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        font-size: 14px;
        line-height: 1.7;
        color: rgba(255,255,255,0.78);
        opacity: 0;
        transform: translateX(-20px);
        transition: opacity .4s ease, transform .4s ease;
    }
    .steps-list li.revealed {
        opacity: 1;
        transform: translateX(0);
    }
    .steps-list li:last-child { border-bottom: none; }
    .step-num {
        min-width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--neon-green);
        color: #000;
        font-size: 13px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 0 12px rgba(48,209,88,0.5);
    }

    /* ─── Animation Canvas Section ─── */
    .anim-section {
        margin-bottom: 28px;
        opacity: 0;
        transform: translateY(40px);
        transition: opacity .6s ease, transform .6s ease;
    }
    .anim-section.revealed { opacity: 1; transform: translateY(0); }

    .anim-section-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
    }
    .anim-section-header .line {
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, var(--neon-purple), transparent);
    }
    .anim-section-title {
        font-family: 'Orbitron', monospace;
        font-size: 16px;
        font-weight: 700;
        color: var(--neon-purple);
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    .anim-stage {
        width: 100%;
        height: 360px;
        border-radius: 18px;
        background: linear-gradient(135deg, #0d0d2b 0%, #1a0d3a 50%, #0d1a2b 100%);
        border: 1px solid rgba(191,90,242,0.25);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .anim-stage canvas { position: absolute; inset: 0; }

    /* CSS Animation Elements */
    .anim-scene {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 30px;
        flex-wrap: wrap;
        width: 100%;
        height: 100%;
        padding: 20px;
        position: relative;
        z-index: 1;
    }

    .orb {
        border-radius: 50%;
        animation: orbFloat 3s ease-in-out infinite;
        box-shadow: 0 0 30px currentColor;
        flex-shrink: 0;
    }
    @keyframes orbFloat {
        0%,100% { transform: translateY(0) scale(1); }
        50%      { transform: translateY(-25px) scale(1.08); }
    }

    .pulse-ring-wrap { position: relative; display: inline-flex; align-items: center; justify-content: center; }
    .pulse-ring-el {
        position: absolute;
        border-radius: 50%;
        border: 2px solid;
        animation: pulseExpand 2.5s ease-out infinite;
        opacity: 0;
    }
    .pulse-ring-el:nth-child(2) { animation-delay: 0.8s; }
    .pulse-ring-el:nth-child(3) { animation-delay: 1.6s; }
    @keyframes pulseExpand {
        0%   { transform: scale(0.5); opacity: 0.7; }
        100% { transform: scale(2.5); opacity: 0; }
    }

    .rect-anim {
        border-radius: 10px;
        animation: rectSlide 3s ease-in-out infinite;
        box-shadow: 0 0 20px currentColor;
    }
    @keyframes rectSlide {
        0%,100% { transform: translateX(-20px) rotate(-3deg); }
        50%      { transform: translateX(20px) rotate(3deg); }
    }

    .triangle-anim {
        width: 0; height: 0;
        animation: triFloat 3.5s ease-in-out infinite;
        filter: drop-shadow(0 0 8px rgba(255,214,10,0.6));
    }
    @keyframes triFloat {
        0%,100% { transform: translateY(0) rotate(0deg); }
        33%      { transform: translateY(-20px) rotate(5deg); }
        66%      { transform: translateY(-10px) rotate(-5deg); }
    }

    .math-chip {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(0,245,255,0.3);
        border-radius: 10px;
        padding: 12px 20px;
        font-size: 20px;
        font-weight: 700;
        color: var(--neon-cyan);
        text-shadow: 0 0 20px var(--neon-cyan);
        animation: mathPulse 2.5s ease-in-out infinite;
    }
    @keyframes mathPulse {
        0%,100% { transform: scale(1);    box-shadow: 0 0 10px rgba(0,245,255,0.2); }
        50%      { transform: scale(1.05); box-shadow: 0 0 30px rgba(0,245,255,0.5); }
    }

    .dna-wrap { position: relative; width: 60px; height: 160px; }
    .dna-dot {
        position: absolute;
        width: 12px; height: 12px;
        border-radius: 50%;
        left: 50%;
        transform: translateX(-50%);
    }

    .molecule-wrap { position: relative; width: 130px; height: 130px; }
    .mol-center {
        position: absolute;
        width: 34px; height: 34px;
        border-radius: 50%;
        top: 50%; left: 50%;
        transform: translate(-50%,-50%);
        animation: molPulse 1.5s ease-in-out infinite;
    }
    @keyframes molPulse {
        0%,100% { transform: translate(-50%,-50%) scale(1); }
        50%      { transform: translate(-50%,-50%) scale(1.15); }
    }
    .mol-electron {
        position: absolute;
        width: 16px; height: 16px;
        border-radius: 50%;
        top: 50%; left: 50%;
    }

    .wave-wrap { width: 200px; height: 80px; position: relative; overflow: hidden; border-radius: 8px; }
    .wave-el {
        position: absolute;
        width: 200%; height: 100%;
        border-radius: 40%;
        animation: waveMov 2s linear infinite;
        opacity: 0.7;
    }
    .wave-el:nth-child(2) { animation-delay: -1s; opacity: 0.4; }
    @keyframes waveMov {
        0%   { transform: translateX(-50%) translateY(5px); }
        100% { transform: translateX(0%) translateY(-5px); }
    }

    /* Default bouncing orbs */
    .default-orbs { display: flex; gap: 24px; align-items: flex-end; }
    .d-orb {
        border-radius: 50%;
        animation: dOrbBounce 1.6s ease-in-out infinite;
    }
    .d-orb:nth-child(1) { animation-delay: 0s; }
    .d-orb:nth-child(2) { animation-delay: 0.2s; }
    .d-orb:nth-child(3) { animation-delay: 0.4s; }
    .d-orb:nth-child(4) { animation-delay: 0.6s; }
    .d-orb:nth-child(5) { animation-delay: 0.8s; }
    @keyframes dOrbBounce {
        0%,100% { transform: translateY(0); }
        50%      { transform: translateY(-40px); }
    }

    /* ─── Action Buttons ─── */
    .action-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 14px;
        padding: 28px 0 0;
        border-top: 1px solid rgba(255,255,255,0.07);
        margin-top: 28px;
    }
    .btn-glow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 13px 28px;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
        position: relative;
        overflow: hidden;
    }
    .btn-glow::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255,255,255,0.1);
        opacity: 0;
        transition: opacity .2s;
    }
    .btn-glow:hover::after { opacity: 1; }
    .btn-glow:hover { transform: translateY(-3px) scale(1.03); }

    .btn-cyan    { background: var(--neon-cyan);   color: #000; box-shadow: 0 0 20px rgba(0,245,255,0.4); }
    .btn-cyan:hover    { box-shadow: 0 0 35px rgba(0,245,255,0.7); }
    .btn-green   { background: var(--neon-green);  color: #000; box-shadow: 0 0 20px rgba(48,209,88,0.4); }
    .btn-green:hover   { box-shadow: 0 0 35px rgba(48,209,88,0.7); }
    .btn-purple  { background: var(--neon-purple); color: #fff; box-shadow: 0 0 20px rgba(191,90,242,0.4); }
    .btn-purple:hover  { box-shadow: 0 0 35px rgba(191,90,242,0.7); }
    .btn-gold    { background: var(--neon-gold);   color: #000; box-shadow: 0 0 20px rgba(255,214,10,0.4); }
    .btn-gold:hover    { box-shadow: 0 0 35px rgba(255,214,10,0.7); }
    .btn-outline { background: transparent; color: rgba(255,255,255,0.7); border: 1px solid rgba(255,255,255,0.2); }
    .btn-outline:hover { border-color: var(--neon-cyan); color: var(--neon-cyan); }
    .btn-bookmarked { background: var(--neon-gold); color: #000; box-shadow: 0 0 20px rgba(255,214,10,0.4); }

    /* ─── Error / Info Banners ─── */
    .banner-wr {
        border-radius: 16px;
        padding: 24px 28px;
        display: flex;
        gap: 16px;
        align-items: flex-start;
        margin-bottom: 28px;
    }
    .banner-error  { background: rgba(255,55,95,0.1);  border: 1px solid rgba(255,55,95,0.3);  }
    .banner-warn   { background: rgba(255,214,10,0.08); border: 1px solid rgba(255,214,10,0.3); }
    .banner-icon   { font-size: 22px; flex-shrink: 0; margin-top: 2px; }
    .banner-error .banner-icon  { color: var(--neon-pink); }
    .banner-warn  .banner-icon  { color: var(--neon-gold); }
    .banner-title  { font-size: 16px; font-weight: 700; margin-bottom: 6px; }
    .banner-error .banner-title { color: var(--neon-pink); }
    .banner-warn  .banner-title { color: var(--neon-gold); }
    .banner-text   { font-size: 14px; color: rgba(255,255,255,0.65); line-height: 1.6; }

    /* ─── Related Questions ─── */
    .related-section {
        margin-top: 40px;
        opacity: 0;
        transform: translateY(40px);
        transition: opacity .6s ease, transform .6s ease;
    }
    .related-section.revealed { opacity: 1; transform: translateY(0); }
    .section-head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }
    .section-head-title {
        font-family: 'Orbitron', monospace;
        font-size: 15px;
        font-weight: 700;
        color: rgba(255,255,255,0.8);
        text-transform: uppercase;
        letter-spacing: 2px;
    }
    .section-head::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, rgba(255,255,255,0.1), transparent);
    }
    .related-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 14px;
    }
    .related-card {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 14px;
        padding: 18px;
        cursor: pointer;
        transition: border-color .25s, background .25s, transform .2s;
    }
    .related-card:hover {
        border-color: var(--neon-cyan);
        background: rgba(0,245,255,0.05);
        transform: translateY(-3px);
    }
    .related-card h4 { font-size: 14px; font-weight: 600; color: rgba(255,255,255,0.85); margin: 0 0 10px; line-height: 1.5; }
    .related-badge { font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px; display: inline-block; }

    /* Responsive */
    @media(max-width: 860px) {
        .answer-grid {
            flex-direction: column;
            border-radius: 16px;
        }
        .ans-section {
            border-right: none;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .ans-section:last-child { border-bottom: none; }
        .hero-title  { font-size: 26px; }
    }
    </style>
</head>
<body>
    <canvas id="particle-canvas"></canvas>

    <div class="page-wrapper">
        <?php include '../includes/student_nav.php'; ?>

        <!-- Hero Banner -->
        <div class="hero-banner">
            <div class="hero-badge"><i class="fas fa-robot"></i> AI-POWERED RESPONSE</div>
            <h1 class="hero-title">Smart Answer<br>Engine</h1>
            <p class="hero-sub">Your question has been analyzed and answered with multi-layer AI explanation</p>
            <div class="ai-progress-bar">
                <div class="ai-progress-label">
                    <span>Understanding</span><span>Processing</span><span>Explaining</span>
                </div>
                <div class="ai-progress-track">
                    <div class="ai-progress-fill"></div>
                </div>
            </div>
        </div>

        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <span>/</span>
            <a href="history.php">Questions</a>
            <span>/</span>
            <span style="color:var(--neon-cyan)">Answer #<?php echo $question_id; ?></span>
        </div>

        <div class="main-container">

            <?php if (!empty($error_message)): ?>
            <div class="banner-wr banner-error">
                <div class="banner-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <div class="banner-title">Error</div>
                    <div class="banner-text"><?php echo htmlspecialchars($error_message); ?></div>
                    <div style="margin-top:14px;">
                        <a href="dashboard.php" class="btn-glow btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                    </div>
                </div>
            </div>

            <?php else: ?>

            <!-- ══ QUESTION CARD ══ -->
            <div class="question-card" id="qcard">
                <div class="q-meta">
                    <span class="q-badge cat"><i class="fas fa-tags"></i> <?php echo htmlspecialchars($question['category_name']); ?></span>
                    <span class="q-badge subj"><i class="fas fa-book"></i> <?php echo htmlspecialchars($question['subject_name']); ?></span>
                    <span class="q-badge user"><i class="fas fa-user-astronaut"></i> <?php echo htmlspecialchars($question['user_name']); ?></span>
                    <span class="q-badge date"><i class="fas fa-clock"></i> <?php echo date('M j, Y · g:i A', strtotime($question['created_at'])); ?></span>
                </div>
                <div class="q-title"><i class="fas fa-question-circle"></i> Your Question</div>
                <div class="q-text"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></div>
            </div>

            <?php if (!empty($question['ai_response'])): 
                $aiResponse = json_decode($question['ai_response'], true);
                $isError = isset($aiResponse['explanation']) && (
                    strpos($aiResponse['explanation'], 'Error calling AI API') !== false ||
                    strpos($aiResponse['explanation'], 'AI settings not configured') !== false
                );
            ?>

                <?php if ($isError): ?>
                <div class="banner-wr banner-error">
                    <div class="banner-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="banner-title">AI Processing Error</div>
                        <div class="banner-text"><?php echo nl2br(htmlspecialchars($aiResponse['explanation'])); ?></div>
                        <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                            <a href="view_answer.php?id=<?php echo $question['id']; ?>&retry=1" class="btn-glow btn-cyan"><i class="fas fa-redo"></i> Retry</a>
                            <a href="dashboard.php" class="btn-glow btn-outline"><i class="fas fa-arrow-left"></i> Dashboard</a>
                        </div>
                    </div>
                </div>

                <?php else: ?>

                <!-- ══ ANSWER SECTIONS GRID ══ -->
                <div class="answer-grid">

                    <!-- AI Explanation -->
                    <?php if (!empty($aiResponse['explanation'])): ?>
                    <div class="ans-section ans-explanation" id="sec-exp">
                        <div class="ans-header">
                            <div class="ans-icon"><i class="fas fa-lightbulb"></i></div>
                            <div>
                                <div class="ans-label">Core Answer</div>
                                <div class="ans-title">AI Explanation</div>
                            </div>
                        </div>
                        <div class="ans-body"><p><?php echo nl2br(htmlspecialchars($aiResponse['explanation'])); ?></p></div>
                    </div>
                    <?php endif; ?>

                    <!-- Examples -->
                    <?php if (!empty($aiResponse['examples'])): ?>
                    <div class="ans-section ans-examples" id="sec-ex">
                        <div class="ans-header">
                            <div class="ans-icon"><i class="fas fa-flask"></i></div>
                            <div>
                                <div class="ans-label">Real World</div>
                                <div class="ans-title">Examples & Applications</div>
                            </div>
                        </div>
                        <div class="ans-body"><p><?php echo nl2br(htmlspecialchars($aiResponse['examples'])); ?></p></div>
                    </div>
                    <?php endif; ?>

                    <!-- Concepts -->
                    <?php if (!empty($aiResponse['concepts'])): ?>
                    <div class="ans-section ans-concepts" id="sec-con">
                        <div class="ans-header">
                            <div class="ans-icon"><i class="fas fa-project-diagram"></i></div>
                            <div>
                                <div class="ans-label">Theory</div>
                                <div class="ans-title">Related Concepts</div>
                            </div>
                        </div>
                        <div class="ans-body"><p><?php echo nl2br(htmlspecialchars($aiResponse['concepts'])); ?></p></div>
                    </div>
                    <?php endif; ?>

                    <!-- Steps (horizontal card in same row) -->
                    <?php if (!empty($aiResponse['steps'])): ?>
                    <div class="ans-section ans-steps" id="sec-steps" style="min-width:320px;max-width:420px;transition-delay:0.45s;">
                        <div class="ans-header">
                            <div class="ans-icon"><i class="fas fa-list-ol"></i></div>
                            <div>
                                <div class="ans-label">Walkthrough</div>
                                <div class="ans-title">Step-by-Step</div>
                            </div>
                        </div>
                        <ol class="steps-list" id="steps-list">
                            <?php foreach ($aiResponse['steps'] as $idx => $step): ?>
                            <li>
                                <span class="step-num"><?php echo $idx + 1; ?></span>
                                <span><?php echo htmlspecialchars($step); ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                    <?php endif; ?>

                </div><!-- /answer-grid -->

                <?php endif; ?><!-- /isError -->

            <?php else: ?>
            <!-- No AI Response -->
            <div class="banner-wr banner-warn">
                <div class="banner-icon"><i class="fas fa-exclamation-circle"></i></div>
                <div>
                    <div class="banner-title">AI Response Not Available</div>
                    <div class="banner-text">The AI could not process this question. Click below to retry.</div>
                    <div style="margin-top:14px;">
                        <a href="view_answer.php?id=<?php echo $question['id']; ?>&retry=1" class="btn-glow btn-gold"><i class="fas fa-redo"></i> Retry AI Processing</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ══ ANIMATED VISUAL SECTION ══ -->
            <div class="anim-section" id="anim-section">
                <div class="anim-section-header">
                    <div class="anim-section-title"><i class="fas fa-film" style="margin-right:8px;color:var(--neon-purple)"></i>Animated Visual</div>
                    <div class="line"></div>
                </div>
                <div class="anim-stage" id="anim-stage">
                    <canvas id="anim-canvas"></canvas>
                    <?php
                    $elements = [];
                    $animationType = 'default';
                    if (!empty($question['animation_data'])) {
                        $animationData = json_decode($question['animation_data'], true);
                        $isAnimErr  = isset($animationData['type']) && $animationData['type'] === 'error';
                        $isAnimInfo = isset($animationData['type']) && $animationData['type'] === 'info';
                        $animationType = isset($animationData['type']) ? $animationData['type'] : 'css';
                        if (!empty($animationData['data'])) {
                            $parsed = json_decode($animationData['data'], true);
                            $elements = isset($parsed['elements']) ? $parsed['elements'] : [];
                        }
                    } else {
                        $isAnimErr = false; $isAnimInfo = false;
                    }
                    ?>
                    <div class="anim-scene" id="anim-scene-css">
                    <?php if (!empty($elements)): ?>
                        <?php foreach ($elements as $el):
                            $t     = isset($el['type'])  ? $el['type']  : 'circle';
                            $c     = isset($el['color']) ? $el['color'] : '#00f5ff';
                            $sz    = isset($el['size'])  ? (int)$el['size'] : 60;
                            $cnt   = isset($el['content']) ? $el['content'] : '';
                        ?>
                            <?php if (in_array($t, ['equation','formula'])): ?>
                                <div class="math-chip"><?php echo htmlspecialchars($cnt); ?></div>
                            <?php elseif ($t === 'circle'): ?>
                                <div class="pulse-ring-wrap">
                                    <div class="pulse-ring-el" style="width:<?php echo $sz; ?>px;height:<?php echo $sz; ?>px;border-color:<?php echo $c; ?>;"></div>
                                    <div class="pulse-ring-el" style="width:<?php echo $sz; ?>px;height:<?php echo $sz; ?>px;border-color:<?php echo $c; ?>;"></div>
                                    <div class="pulse-ring-el" style="width:<?php echo $sz; ?>px;height:<?php echo $sz; ?>px;border-color:<?php echo $c; ?>;"></div>
                                    <div class="orb" style="width:<?php echo $sz; ?>px;height:<?php echo $sz; ?>px;background:<?php echo $c; ?>;color:<?php echo $c; ?>;"></div>
                                </div>
                            <?php elseif ($t === 'rectangle'): ?>
                                <div class="rect-anim" style="width:<?php echo isset($el['width'])?$el['width']:100; ?>px;height:<?php echo isset($el['height'])?$el['height']:55; ?>px;background:<?php echo $c; ?>;color:<?php echo $c; ?>;"></div>
                            <?php elseif ($t === 'triangle'): ?>
                                <div class="triangle-anim" style="border-left:<?php echo $sz/2; ?>px solid transparent;border-right:<?php echo $sz/2; ?>px solid transparent;border-bottom:<?php echo $sz; ?>px solid <?php echo $c; ?>;"></div>
                            <?php elseif ($t === 'wave'): ?>
                                <div class="wave-wrap">
                                    <div class="wave-el" style="background:<?php echo $c; ?>;"></div>
                                    <div class="wave-el" style="background:<?php echo $c; ?>;"></div>
                                </div>
                            <?php elseif ($t === 'molecule'): ?>
                                <?php $atoms = isset($el['atoms']) ? (int)$el['atoms'] : 3; ?>
                                <div class="molecule-wrap">
                                    <div class="mol-center" style="background:<?php echo $c; ?>;box-shadow:0 0 20px <?php echo $c; ?>;"></div>
                                    <?php for($ai=0; $ai<$atoms; $ai++):
                                        $ang = ($ai / $atoms) * 360;
                                        $ex  = 50 + 42 * cos(deg2rad($ang));
                                        $ey  = 50 + 42 * sin(deg2rad($ang));
                                    ?>
                                    <div class="mol-electron" style="background:<?php echo $c; ?>;margin-left:-8px;margin-top:-8px;transform:translate(<?php echo $ex; ?>%,<?php echo $ey; ?>%) rotate(<?php echo $ang; ?>deg) translateX(<?php echo 65/$atoms; ?>px);box-shadow:0 0 12px <?php echo $c; ?>;animation:molPulse <?php echo 1.8+$ai*0.3; ?>s ease-in-out infinite;animation-delay:<?php echo $ai*0.4; ?>s;"></div>
                                    <?php endfor; ?>
                                </div>
                            <?php elseif ($t === 'dna'): ?>
                                <div class="dna-wrap">
                                    <?php for($di=0;$di<8;$di++):
                                        $ty = $di * 20;
                                        $lx = 10 + 25 * sin(deg2rad($di*45));
                                        $rx = 30 - 25 * sin(deg2rad($di*45));
                                    ?>
                                    <div class="dna-dot" style="background:<?php echo $c; ?>;top:<?php echo $ty; ?>px;left:<?php echo $lx; ?>px;animation:dOrbBounce <?php echo 1.4+$di*0.1; ?>s ease-in-out <?php echo $di*0.12; ?>s infinite;"></div>
                                    <div class="dna-dot" style="background:var(--neon-purple);top:<?php echo $ty; ?>px;left:<?php echo $rx; ?>px;animation:dOrbBounce <?php echo 1.4+$di*0.1; ?>s ease-in-out <?php echo $di*0.12+0.7; ?>s infinite;"></div>
                                    <?php endfor; ?>
                                </div>
                            <?php else: ?>
                                <div class="orb" style="width:<?php echo $sz; ?>px;height:<?php echo $sz; ?>px;background:<?php echo $c; ?>;color:<?php echo $c; ?>;"></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Default animated orbs -->
                        <div class="default-orbs">
                            <div class="d-orb" style="width:55px;height:55px;background:var(--neon-cyan);box-shadow:0 0 25px var(--neon-cyan);"></div>
                            <div class="d-orb" style="width:70px;height:70px;background:var(--neon-purple);box-shadow:0 0 25px var(--neon-purple);"></div>
                            <div class="d-orb" style="width:88px;height:88px;background:var(--neon-green);box-shadow:0 0 30px var(--neon-green);"></div>
                            <div class="d-orb" style="width:70px;height:70px;background:var(--neon-gold);box-shadow:0 0 25px var(--neon-gold);"></div>
                            <div class="d-orb" style="width:55px;height:55px;background:var(--neon-pink);box-shadow:0 0 25px var(--neon-pink);"></div>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
                <p style="text-align:center;font-size:13px;color:rgba(255,255,255,0.35);margin-top:12px;">
                    <i class="fas fa-info-circle" style="margin-right:5px;color:var(--neon-purple);"></i>
                    This animation visually represents the core concept behind your question.
                </p>
            </div>

            <!-- ══ ACTION BAR ══ -->
            <?php if ($question): ?>
            <div class="action-bar" id="action-bar">
                <?php if ($canBookmark): 
                    $isBookmarked = isBookmarked($_SESSION['user_id'], $question['id']); ?>
                <button id="bookmark-btn" onclick="toggleBookmark(<?php echo $question['id']; ?>)"
                    class="btn-glow <?php echo $isBookmarked ? 'btn-bookmarked' : 'btn-outline'; ?>">
                    <i class="fas fa-bookmark"></i>
                    <span id="bm-text"><?php echo $isBookmarked ? 'Bookmarked' : 'Bookmark'; ?></span>
                </button>
                <?php endif; ?>

                <a href="export_pdf.php?id=<?php echo $question['id']; ?>" target="_blank" class="btn-glow btn-green">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
                <a href="view_answer.php?id=<?php echo $question['id']; ?>&retry=1" class="btn-glow btn-purple">
                    <i class="fas fa-sync-alt"></i> Regenerate
                </a>
                <a href="ask_question.php" class="btn-glow btn-cyan">
                    <i class="fas fa-plus-circle"></i> Ask Another
                </a>
                <a href="history.php" class="btn-glow btn-outline">
                    <i class="fas fa-history"></i> My Questions
                </a>
            </div>
            <?php endif; ?>

            <!-- ══ RELATED QUESTIONS ══ -->
            <div class="related-section" id="related-section">
                <div class="section-head">
                    <i class="fas fa-compass" style="color:var(--neon-cyan);font-size:16px;"></i>
                    <span class="section-head-title">Related Questions</span>
                </div>
                <div class="related-grid">
                    <div class="related-card"><h4>How does photosynthesis work?</h4><span class="related-badge" style="background:rgba(48,209,88,0.15);color:var(--neon-green);">Biology</span></div>
                    <div class="related-card"><h4>What is Newton's third law of motion?</h4><span class="related-badge" style="background:rgba(0,245,255,0.12);color:var(--neon-cyan);">Physics</span></div>
                    <div class="related-card"><h4>Solve a quadratic equation step by step</h4><span class="related-badge" style="background:rgba(255,214,10,0.12);color:var(--neon-gold);">Mathematics</span></div>
                    <div class="related-card"><h4>What causes thunder and lightning?</h4><span class="related-badge" style="background:rgba(191,90,242,0.12);color:var(--neon-purple);">Science</span></div>
                </div>
            </div>

            <?php endif; // end !error ?>
        </div><!-- /main-container -->
        <?php include '../includes/footer.php'; ?>
    </div><!-- /page-wrapper -->

    <script>
    /* ──────────────── PARTICLE CANVAS ──────────────── */
    (function(){
        const canvas = document.getElementById('particle-canvas');
        const ctx    = canvas.getContext('2d');
        let W, H, particles = [];

        function resize() {
            W = canvas.width  = window.innerWidth;
            H = canvas.height = window.innerHeight;
        }
        window.addEventListener('resize', resize);
        resize();

        const COLORS = ['#00f5ff','#bf5af2','#30d158','#ffd60a','#ff375f'];

        for (let i = 0; i < 90; i++) {
            particles.push({
                x: Math.random() * window.innerWidth,
                y: Math.random() * window.innerHeight,
                r: Math.random() * 2.2 + 0.4,
                dx: (Math.random() - 0.5) * 0.4,
                dy: (Math.random() - 0.5) * 0.4,
                color: COLORS[Math.floor(Math.random() * COLORS.length)],
                alpha: Math.random() * 0.5 + 0.1
            });
        }

        function draw() {
            ctx.clearRect(0, 0, W, H);
            particles.forEach(p => {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = p.color;
                ctx.globalAlpha = p.alpha;
                ctx.fill();
                p.x += p.dx; p.y += p.dy;
                if (p.x < 0) p.x = W;
                if (p.x > W) p.x = 0;
                if (p.y < 0) p.y = H;
                if (p.y > H) p.y = 0;
            });
            // Connection lines
            ctx.globalAlpha = 1;
            particles.forEach((a, i) => {
                particles.slice(i + 1).forEach(b => {
                    const d = Math.hypot(a.x - b.x, a.y - b.y);
                    if (d < 110) {
                        ctx.beginPath();
                        ctx.moveTo(a.x, a.y);
                        ctx.lineTo(b.x, b.y);
                        ctx.strokeStyle = a.color;
                        ctx.globalAlpha = (1 - d / 110) * 0.12;
                        ctx.lineWidth = 0.6;
                        ctx.stroke();
                    }
                });
            });
            ctx.globalAlpha = 1;
            requestAnimationFrame(draw);
        }
        draw();
    })();

    /* ──────────────── SCROLL REVEAL ──────────────── */
    document.addEventListener('DOMContentLoaded', function() {
        // Reveal question card
        setTimeout(() => document.getElementById('qcard')?.classList.add('revealed'), 100);

        // Reveal answer sections horizontally with stagger
        const sections = document.querySelectorAll('.ans-section');
        sections.forEach((el, i) => {
            setTimeout(() => el.classList.add('revealed'), 200 + i * 150);
        });

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.anim-section, .related-section').forEach(el => {
            observer.observe(el);
        });

        // Stagger step list items once steps card is in view
        const stepItems = document.querySelectorAll('.steps-list li');
        const stepsSec = document.getElementById('sec-steps');
        if (stepsSec && stepItems.length) {
            const stepObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        stepItems.forEach((li, i) => {
                            setTimeout(() => li.classList.add('revealed'), i * 100);
                        });
                        stepObserver.disconnect();
                    }
                });
            }, { threshold: 0.1 });
            stepObserver.observe(stepsSec);
        } else {
            // fallback: reveal immediately if already in grid
            stepItems.forEach((li, i) => {
                setTimeout(() => li.classList.add('revealed'), 600 + i * 120);
            });
        }
    });

    /* ──────────────── BOOKMARK ──────────────── */
    function toggleBookmark(qId) {
        fetch('toggle_bookmark.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'question_id=' + qId
        }).then(r => r.json()).then(data => {
            const btn = document.getElementById('bookmark-btn');
            const txt = document.getElementById('bm-text');
            if (data.bookmarked) {
                btn.classList.remove('btn-outline');
                btn.classList.add('btn-bookmarked');
                txt.textContent = 'Bookmarked';
            } else {
                btn.classList.remove('btn-bookmarked');
                btn.classList.add('btn-outline');
                txt.textContent = 'Bookmark';
            }
        });
    }
    </script>
</body>
</html>