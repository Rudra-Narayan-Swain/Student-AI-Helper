<?php
require_once 'includes/auth.php';
redirectIfLoggedIn();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AILearn — The Smartest Way to Study</title>
<meta name="description" content="AI-powered learning platform with personalized answers, quizzes, flashcards, and study planning for serious students.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
/* ═══════════════════════════════════════════════
   LANDING PAGE — EXTRA STYLES
═══════════════════════════════════════════════ */

/* Particle canvas */
#bgCanvas { position:fixed; inset:0; z-index:0; pointer-events:none; }

/* Global scroll snap */
html { scroll-behavior:smooth; }
body { overflow-x:hidden; }

/* ── Navbar ── */
.lp-nav {
    position:fixed; top:0; left:0; right:0; z-index:100;
    padding:0 2rem; height:68px;
    display:flex; align-items:center; justify-content:space-between;
    transition:background 0.4s, backdrop-filter 0.4s;
}
.lp-nav.scrolled {
    background:rgba(6,6,15,0.88);
    backdrop-filter:blur(20px);
    border-bottom:1px solid rgba(255,255,255,0.07);
}
.lp-brand { display:flex; align-items:center; gap:0.6rem; font-size:1.35rem; font-weight:900; color:#fff; text-decoration:none; }
.lp-brand-icon { width:38px; height:38px; background:var(--grad-purple); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; box-shadow:0 4px 16px rgba(124,58,237,0.6); }
.lp-brand span { color:var(--neon-purple-lt); }
.lp-nav-links { display:flex; align-items:center; gap:0.25rem; }
.lp-nav-link { padding:0.45rem 0.85rem; border-radius:8px; font-size:0.875rem; font-weight:500; color:rgba(255,255,255,0.7); text-decoration:none; transition:all 0.2s; }
.lp-nav-link:hover { color:#fff; background:rgba(255,255,255,0.08); }
.lp-nav-actions { display:flex; gap:0.6rem; align-items:center; }
.lp-hamburger { display:none; background:none; border:1px solid rgba(255,255,255,0.15); color:#fff; width:38px; height:38px; border-radius:8px; cursor:pointer; font-size:1rem; align-items:center; justify-content:center; }

/* ── HERO ── */
.hero-section {
    min-height:100vh; display:flex; align-items:center; justify-content:center;
    position:relative; padding:100px 2rem 4rem; text-align:center;
    z-index:1;
}
.hero-badge {
    display:inline-flex; align-items:center; gap:0.5rem;
    background:rgba(124,58,237,0.15); border:1px solid rgba(124,58,237,0.3);
    border-radius:100px; padding:0.35rem 1rem; font-size:0.8125rem; font-weight:600; color:var(--neon-purple-lt);
    margin-bottom:1.5rem;
    animation:slideUp 0.6s ease 0.2s both;
}
.hero-badge .dot { width:8px; height:8px; border-radius:50%; background:var(--neon-green); box-shadow:0 0 8px var(--neon-green); animation:pulse 2s infinite; }
.hero-h1 {
    font-size:clamp(2.5rem,7vw,5.5rem); font-weight:900; line-height:1.08;
    margin-bottom:1.5rem; letter-spacing:-0.02em;
    animation:slideUp 0.6s ease 0.35s both;
}
.hero-h1 .word-ai {
    position:relative; display:inline-block;
    background:linear-gradient(135deg,#a78bfa,#06b6d4,#ec4899);
    -webkit-background-clip:text; -webkit-text-fill-color:transparent;
    background-clip:text;
    animation:gradShift 4s ease-in-out infinite alternate;
    background-size:200%;
}
@keyframes gradShift { 0%{background-position:0%} 100%{background-position:100%} }
.hero-sub {
    font-size:clamp(1rem,2.5vw,1.25rem); color:var(--text-secondary);
    max-width:620px; margin:0 auto 2.5rem; line-height:1.65;
    animation:slideUp 0.6s ease 0.5s both;
}
.hero-cta { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; animation:slideUp 0.6s ease 0.65s both; }
.hero-cta .btn-hero-primary {
    padding:1rem 2.25rem; font-size:1.0625rem; border-radius:100px; font-weight:700;
    background:var(--grad-purple); color:#fff;
    box-shadow:0 8px 40px rgba(124,58,237,0.6); border:none; cursor:pointer; text-decoration:none;
    display:inline-flex; align-items:center; gap:0.5rem;
    transition:all 0.25s;
    position:relative; overflow:hidden;
}
.hero-cta .btn-hero-primary::before {
    content:''; position:absolute; inset:0;
    background:linear-gradient(135deg,rgba(255,255,255,0.15),transparent);
    opacity:0; transition:opacity 0.2s;
}
.hero-cta .btn-hero-primary:hover { transform:translateY(-3px); box-shadow:0 16px 50px rgba(124,58,237,0.8); color:#fff; }
.hero-cta .btn-hero-primary:hover::before { opacity:1; }
.hero-cta .btn-hero-outline {
    padding:1rem 2.25rem; font-size:1.0625rem; border-radius:100px; font-weight:700;
    background:transparent; color:#fff; border:1px solid rgba(255,255,255,0.25);
    cursor:pointer; text-decoration:none;
    display:inline-flex; align-items:center; gap:0.5rem;
    transition:all 0.25s;
    backdrop-filter:blur(8px);
}
.hero-cta .btn-hero-outline:hover { background:rgba(255,255,255,0.08); border-color:rgba(255,255,255,0.4); transform:translateY(-3px); color:#fff; }

/* Social proof strip */
.hero-proof {
    margin-top:3.5rem; display:flex; align-items:center; justify-content:center;
    gap:2rem; flex-wrap:wrap; animation:slideUp 0.6s ease 0.8s both;
}
.proof-item { display:flex; align-items:center; gap:0.5rem; font-size:0.875rem; color:var(--text-secondary); }
.proof-item strong { color:var(--text-primary); font-weight:700; }
.proof-divider { width:4px; height:4px; border-radius:50%; background:var(--text-muted); }
.avatar-stack { display:flex; }
.avatar-stack .av { width:28px; height:28px; border-radius:50%; background:var(--grad-purple); border:2px solid var(--bg-base); margin-left:-8px; display:flex; align-items:center; justify-content:center; font-size:0.65rem; font-weight:700; }
.avatar-stack .av:first-child { margin-left:0; }

/* Scroll indicator */
.scroll-indicator { position:absolute; bottom:2rem; left:50%; transform:translateX(-50%); display:flex; flex-direction:column; align-items:center; gap:0.5rem; animation:slideUp 0.6s ease 1s both; }
.scroll-indicator span { font-size:0.7rem; color:var(--text-muted); letter-spacing:0.1em; text-transform:uppercase; }
.scroll-dot { width:22px; height:36px; border:2px solid rgba(255,255,255,0.2); border-radius:100px; position:relative; }
.scroll-dot::after { content:''; position:absolute; top:4px; left:50%; transform:translateX(-50%); width:4px; height:8px; background:#fff; border-radius:2px; animation:scrollBounce 1.6s ease-in-out infinite; }
@keyframes scrollBounce { 0%,100%{transform:translateX(-50%) translateY(0);opacity:1} 50%{transform:translateX(-50%) translateY(8px);opacity:0.3} }

/* ── FLOATING CARDS (hero visual) ── */
.hero-cards-wrap { position:relative; max-width:860px; margin:3rem auto 0; height:220px; animation:slideUp 0.8s ease 0.9s both; }
.float-card {
    position:absolute; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1);
    border-radius:16px; backdrop-filter:blur(20px); padding:1rem 1.25rem;
    box-shadow:0 12px 40px rgba(0,0,0,0.4);
    animation:floatCard 4s ease-in-out infinite;
}
.float-card:nth-child(1) { left:0;   top:0;    animation-delay:0s;    width:200px; }
.float-card:nth-child(2) { right:0;  top:20px; animation-delay:-1.5s; width:210px; }
.float-card:nth-child(3) { left:50%; top:60px; transform:translateX(-50%); animation-delay:-0.7s; width:240px; }
@keyframes floatCard { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
.float-card:nth-child(3) { animation:floatCard3 4s ease-in-out infinite; }
@keyframes floatCard3 { 0%,100%{transform:translateX(-50%) translateY(0)} 50%{transform:translateX(-50%) translateY(-12px)} }
.fc-icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1rem; margin-bottom:0.5rem; }
.fc-label { font-size:0.75rem; color:var(--text-muted); margin-bottom:0.2rem; }
.fc-val { font-size:1rem; font-weight:700; color:var(--text-primary); }

/* ── SECTIONS ── */
.section { padding:100px 2rem; position:relative; z-index:1; }
.section-inner { max-width:1200px; margin:0 auto; }
.section-label { display:inline-flex; align-items:center; gap:0.5rem; background:rgba(124,58,237,0.1); border:1px solid rgba(124,58,237,0.25); border-radius:100px; padding:0.3rem 0.9rem; font-size:0.75rem; font-weight:700; color:var(--neon-purple-lt); letter-spacing:0.05em; text-transform:uppercase; margin-bottom:1.25rem; }
.section-h2 { font-size:clamp(1.75rem,4vw,3rem); font-weight:900; margin-bottom:1rem; letter-spacing:-0.01em; }
.section-h2 em { font-style:normal; color:var(--neon-purple-lt); }
.section-sub { font-size:1.0625rem; color:var(--text-secondary); max-width:560px; line-height:1.65; }

/* ── STATS BAND ── */
.stats-band {
    position:relative; z-index:1;
    background:rgba(124,58,237,0.06); border-top:1px solid rgba(124,58,237,0.15); border-bottom:1px solid rgba(124,58,237,0.15);
    padding:3.5rem 2rem;
}
.stats-band-inner { max-width:1000px; margin:0 auto; display:grid; grid-template-columns:repeat(4,1fr); gap:2rem; }
.stat-band-item { text-align:center; }
.stat-band-num { font-size:2.5rem; font-weight:900; background:var(--grad-purple); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; line-height:1; }
.stat-band-label { font-size:0.875rem; color:var(--text-muted); margin-top:0.35rem; }

/* ── FEATURES ── */
.features-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1.5rem; margin-top:4rem; }
.feat-card {
    background:var(--glass-bg); border:1px solid var(--border);
    border-radius:var(--radius-xl); padding:2rem 1.75rem;
    transition:all 0.3s; position:relative; overflow:hidden;
    cursor:default;
}
.feat-card::before {
    content:''; position:absolute; top:0; left:0; right:0; height:2px;
    background:var(--feat-grad,var(--grad-purple)); transform:scaleX(0); transform-origin:left; transition:transform 0.3s;
}
.feat-card:hover::before { transform:scaleX(1); }
.feat-card:hover { transform:translateY(-6px); border-color:rgba(124,58,237,0.3); box-shadow:0 20px 60px rgba(0,0,0,0.35); }
.feat-icon { width:56px; height:56px; border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; margin-bottom:1.25rem; background:var(--feat-bg,rgba(124,58,237,0.15)); }
.feat-card h3 { font-size:1.1rem; font-weight:800; margin-bottom:0.6rem; }
.feat-card p { font-size:0.9rem; color:var(--text-secondary); line-height:1.6; margin-bottom:1rem; }
.feat-link { font-size:0.8125rem; font-weight:700; color:var(--neon-purple-lt); display:flex; align-items:center; gap:0.35rem; text-decoration:none; transition:gap 0.2s; }
.feat-link:hover { gap:0.6rem; color:var(--neon-cyan-lt); }

/* ── HOW IT WORKS ── */
.steps-wrap { display:grid; grid-template-columns:repeat(4,1fr); gap:2rem; margin-top:4rem; position:relative; }
.steps-wrap::before {
    content:''; position:absolute; top:40px; left:10%; right:10%; height:1px;
    background:linear-gradient(90deg,transparent,var(--border),var(--border),transparent);
}
.step-item { text-align:center; position:relative; }
.step-num {
    width:80px; height:80px; border-radius:50%; margin:0 auto 1.5rem;
    background:var(--step-bg,rgba(124,58,237,0.12)); border:2px solid var(--step-border,rgba(124,58,237,0.25));
    display:flex; align-items:center; justify-content:center;
    font-size:1.5rem; position:relative; z-index:1;
    transition:all 0.3s;
}
.step-item:hover .step-num { background:var(--step-bg-h,var(--grad-purple)); transform:scale(1.1); box-shadow:0 8px 30px rgba(124,58,237,0.5); }
.step-item h3 { font-size:1rem; font-weight:800; margin-bottom:0.5rem; }
.step-item p { font-size:0.8125rem; color:var(--text-muted); line-height:1.6; }

/* ── EXAM CATEGORIES MARQUEE ── */
.marquee-wrap { overflow:hidden; margin-top:4rem; }
.marquee-track { display:flex; gap:1rem; animation:marquee 28s linear infinite; width:max-content; }
.marquee-track:hover { animation-play-state:paused; }
.exam-tag {
    background:var(--glass-bg); border:1px solid var(--border);
    border-radius:100px; padding:0.6rem 1.5rem;
    font-size:0.9rem; font-weight:700; white-space:nowrap;
    display:flex; align-items:center; gap:0.5rem;
    transition:all 0.2s; cursor:default;
}
.exam-tag:hover { border-color:var(--neon-purple); color:var(--neon-purple-lt); background:rgba(124,58,237,0.1); }
@keyframes marquee { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }

/* ── TESTIMONIALS ── */
.testi-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1.5rem; margin-top:4rem; }
.testi-card {
    background:var(--glass-bg); border:1px solid var(--border);
    border-radius:var(--radius-xl); padding:1.75rem; position:relative;
    overflow:hidden; transition:all 0.3s;
}
.testi-card:hover { transform:translateY(-4px); border-color:rgba(124,58,237,0.25); }
.testi-card::before { content:'"'; position:absolute; top:-10px; right:1.25rem; font-size:8rem; color:rgba(124,58,237,0.08); font-family:serif; line-height:1; pointer-events:none; }
.testi-stars { display:flex; gap:0.2rem; margin-bottom:1rem; }
.testi-star { color:#f59e0b; font-size:0.875rem; }
.testi-text { font-size:0.9rem; color:var(--text-secondary); line-height:1.65; margin-bottom:1.25rem; font-style:italic; }
.testi-author { display:flex; align-items:center; gap:0.75rem; }
.testi-av { width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1.1rem; flex-shrink:0; }
.testi-name { font-weight:700; font-size:0.9rem; }
.testi-role { font-size:0.75rem; color:var(--text-muted); }

/* ── CTA ── */
.cta-section {
    position:relative; z-index:1; padding:100px 2rem;
}
.cta-inner {
    max-width:900px; margin:0 auto; text-align:center;
    background:linear-gradient(135deg,rgba(124,58,237,0.15),rgba(6,182,212,0.1));
    border:1px solid rgba(124,58,237,0.25); border-radius:32px; padding:5rem 3rem;
    position:relative; overflow:hidden;
}
.cta-inner::before {
    content:''; position:absolute; top:-60px; right:-60px;
    width:240px; height:240px;
    background:radial-gradient(circle,rgba(124,58,237,0.3),transparent 70%);
    border-radius:50%;
}
.cta-inner::after {
    content:''; position:absolute; bottom:-40px; left:-40px;
    width:180px; height:180px;
    background:radial-gradient(circle,rgba(6,182,212,0.25),transparent 70%);
    border-radius:50%;
}
.cta-inner h2 { font-size:clamp(1.75rem,4vw,3rem); font-weight:900; margin-bottom:1rem; position:relative; z-index:1; }
.cta-inner p { font-size:1.0625rem; color:var(--text-secondary); max-width:500px; margin:0 auto 2.5rem; position:relative; z-index:1; }
.cta-btns { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; position:relative; z-index:1; }

/* ── FOOTER ── */
.lp-footer { background:rgba(0,0,0,0.5); border-top:1px solid var(--border); padding:4rem 2rem 2rem; position:relative; z-index:1; }
.lp-footer-grid { max-width:1200px; margin:0 auto; display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:3rem; margin-bottom:3rem; }
.lp-footer h4 { font-size:0.875rem; font-weight:700; color:var(--text-primary); margin-bottom:1rem; letter-spacing:0.05em; text-transform:uppercase; }
.lp-footer-links { list-style:none; }
.lp-footer-links li { margin-bottom:0.5rem; }
.lp-footer-links a { font-size:0.875rem; color:var(--text-muted); text-decoration:none; transition:color 0.2s; }
.lp-footer-links a:hover { color:var(--neon-purple-lt); }
.lp-footer-bottom { max-width:1200px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; padding-top:2rem; border-top:1px solid var(--border); }
.lp-footer-bottom p { font-size:0.8125rem; color:var(--text-muted); }
.social-icon { width:36px; height:36px; border-radius:50%; background:rgba(255,255,255,0.06); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:0.875rem; transition:all 0.25s; text-decoration:none; }
.social-icon:hover { background:linear-gradient(135deg,#7c3aed,#4f46e5); color:#fff; border-color:transparent; transform:translateY(-2px); }

/* ── Back to top ── */
#btt { position:fixed; bottom:2rem; right:2rem; width:44px; height:44px; border-radius:50%; background:var(--grad-purple); color:#fff; border:none; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 20px rgba(124,58,237,0.5); z-index:50; opacity:0; pointer-events:none; transition:all 0.3s; }
#btt.show { opacity:1; pointer-events:all; }
#btt:hover { transform:translateY(-4px); box-shadow:0 8px 30px rgba(124,58,237,0.7); }

/* ── Intersection reveal ── */
.reveal { opacity:0; transform:translateY(30px); transition:opacity 0.7s ease, transform 0.7s ease; }
.reveal.visible { opacity:1; transform:none; }

/* Responsive */
@media(max-width:900px){ .features-grid,.testi-grid,  .steps-wrap { grid-template-columns:1fr 1fr; } .stats-band-inner{grid-template-columns:1fr 1fr;} .lp-footer-grid{grid-template-columns:1fr 1fr;} }
@media(max-width:640px){ .features-grid,.testi-grid,.steps-wrap{grid-template-columns:1fr;} .stats-band-inner{grid-template-columns:1fr 1fr;} .lp-nav-links{display:none;} .lp-hamburger{display:inline-flex;} .hero-cards-wrap{display:none;} .lp-footer-grid{grid-template-columns:1fr;} .steps-wrap::before{display:none;} }
</style>
</head>
<body>

<!-- Particle Canvas -->
<canvas id="bgCanvas"></canvas>

<!-- ══════════════ NAVBAR ══════════════ -->
<nav class="lp-nav" id="lpNav">
    <a href="index.php" class="lp-brand">
        <div class="lp-brand-icon"><i class="fas fa-graduation-cap"></i></div>
        AI<span>Learn</span>
    </a>
    <div class="lp-nav-links">
        <a href="#features" class="lp-nav-link">Features</a>
        <a href="#how-it-works" class="lp-nav-link">How It Works</a>
        <a href="#exams" class="lp-nav-link">Exams</a>
        <a href="#testimonials" class="lp-nav-link">Reviews</a>
    </div>
    <div class="lp-nav-actions">
        <a href="login.php" class="btn btn-ghost btn-sm" style="border-radius:100px;">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm" style="border-radius:100px;padding:0.5rem 1.25rem;"><i class="fas fa-rocket"></i> Get Started Free</a>
        <button class="lp-hamburger" id="menuBtn"><i class="fas fa-bars"></i></button>
    </div>
</nav>

<!-- Mobile Menu -->
<div id="mobileMenu" style="display:none;position:fixed;top:68px;left:0;right:0;background:rgba(6,6,15,0.97);backdrop-filter:blur(20px);padding:1.5rem;z-index:99;border-bottom:1px solid var(--border);">
    <div style="display:flex;flex-direction:column;gap:0.5rem;">
        <?php foreach(['#features'=>'Features','#how-it-works'=>'How It Works','#exams'=>'Exams','#testimonials'=>'Reviews'] as $href=>$lbl): ?>
        <a href="<?php echo $href; ?>" class="nav-link" style="font-size:1rem;" onclick="document.getElementById('mobileMenu').style.display='none'"><?php echo $lbl; ?></a>
        <?php endforeach; ?>
        <div style="height:1px;background:var(--border);margin:0.5rem 0;"></div>
        <a href="login.php" class="btn btn-ghost btn-full">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-full"><i class="fas fa-rocket"></i> Get Started Free</a>
    </div>
</div>

<!-- ══════════════ HERO ══════════════ -->
<section class="hero-section" id="hero">
    <!-- Glow orbs -->
    <div style="position:absolute;top:10%;left:15%;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(124,58,237,0.12),transparent 70%);pointer-events:none;"></div>
    <div style="position:absolute;bottom:15%;right:10%;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(6,182,212,0.1),transparent 70%);pointer-events:none;"></div>

    <div style="position:relative;z-index:2;width:100%;max-width:900px;margin:0 auto;">
        <div class="hero-badge">
            <span class="dot"></span>
            🎓 Now with AI-powered study plans &amp; quizzes
        </div>

        <h1 class="hero-h1">
            Learn Smarter,<br>
            Not Harder with<br>
            <span class="word-ai">AI Tutoring</span>
        </h1>

        <p class="hero-sub">
            Get instant answers, personalized quizzes, flashcards, and a week-by-week study plan — all powered by cutting-edge AI. Designed for NEET, JEE, UPSC, SSC &amp; more.
        </p>

        <div class="hero-cta">
            <a href="register.php" class="btn-hero-primary">
                <i class="fas fa-rocket"></i> Start for Free
            </a>
            <a href="login.php" class="btn-hero-outline">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
        </div>

        <!-- Proof strip -->
        <div class="hero-proof">
            <div class="proof-item">
                <div class="avatar-stack">
                    <?php
                    $initials = ['R','P','A','S','M'];
                    $colors   = ['var(--grad-purple)','var(--grad-cyan)','var(--grad-pink)','var(--grad-green)','var(--grad-orange)'];
                    foreach ($initials as $i => $ini): ?>
                    <div class="av" style="background:<?php echo $colors[$i]; ?>"><?php echo $ini; ?></div>
                    <?php endforeach; ?>
                </div>
                <div><strong>10,000+</strong> students enrolled</div>
            </div>
            <div class="proof-divider"></div>
            <div class="proof-item"><strong>⭐ 4.9/5</strong> average rating</div>
            <div class="proof-divider"></div>
            <div class="proof-item"><i class="fas fa-check-circle" style="color:var(--neon-green);"></i> <strong>Free</strong> to get started</div>
        </div>

        <!-- Floating mini-cards -->
        <div class="hero-cards-wrap">
            <div class="float-card">
                <div class="fc-icon" style="background:rgba(16,185,129,0.15);color:#6ee7b7;"><i class="fas fa-check-circle"></i></div>
                <div class="fc-label">Today's Sessions</div>
                <div class="fc-val">3 completed ✅</div>
            </div>
            <div class="float-card" style="text-align:right;">
                <div class="fc-icon" style="background:rgba(245,158,11,0.15);color:#fcd34d;margin-left:auto;"><i class="fas fa-fire"></i></div>
                <div class="fc-label">Day Streak</div>
                <div class="fc-val">🔥 12 days</div>
            </div>
            <div class="float-card" style="text-align:center;">
                <div class="fc-icon" style="background:rgba(124,58,237,0.15);color:var(--neon-purple-lt);margin:0 auto 0.5rem;"><i class="fas fa-robot"></i></div>
                <div class="fc-label">AI Answer ready</div>
                <div class="fc-val" style="font-size:0.8rem;color:var(--text-secondary);font-weight:400;">"Explain Newton's 2nd law with examples..."</div>
            </div>
        </div>
    </div>

    <div class="scroll-indicator">
        <div class="scroll-dot"></div>
        <span>Scroll</span>
    </div>
</section>

<!-- ══════════════ STATS BAND ══════════════ -->
<div class="stats-band">
    <div class="stats-band-inner">
        <?php
        $stats = [
            ['50K+','Students Enrolled','fas fa-graduation-cap'],
            ['1M+','Questions Answered','fas fa-question-circle'],
            ['500+','Topics Covered','fas fa-book-open'],
            ['98%','Satisfaction Rate','fas fa-star'],
        ];
        foreach ($stats as $s): ?>
        <div class="stat-band-item reveal">
            <div class="stat-band-num" data-target="<?php echo $s[0]; ?>"><?php echo $s[0]; ?></div>
            <div style="font-size:0.8125rem;color:var(--text-muted);margin-top:0.35rem;"><i class="<?php echo $s[2]; ?>" style="color:var(--neon-purple-lt);margin-right:0.35rem;"></i><?php echo $s[1]; ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ══════════════ FEATURES ══════════════ -->
<section class="section" id="features">
    <div class="section-inner">
        <div style="max-width:580px;" class="reveal">
            <div class="section-label"><i class="fas fa-bolt"></i> Features</div>
            <h2 class="section-h2">Everything you need to <em>ace</em> your exams</h2>
            <p class="section-sub">From instant AI answers to gamified study tools — we have every angle covered.</p>
        </div>
        <div class="features-grid">
            <?php
            $features = [
                ['fas fa-robot','AI Instant Answers','Ask any question and get a detailed, step-by-step explanation within seconds. Powered by top AI models.','var(--grad-purple)','rgba(124,58,237,0.12)','Ask a question →'],
                ['fas fa-clipboard-check','AI Quizzes','Generate custom quizzes on any topic with adaptive difficulty. Track scores and improve over time.','var(--grad-cyan)','rgba(6,182,212,0.12)','Try a quiz →'],
                ['fas fa-layer-group','Smart Flashcards','Create and review flashcards with spaced repetition. Tap to flip, mark difficulty, study smarter.','var(--grad-pink)','rgba(236,72,153,0.12)','Make flashcards →'],
                ['fas fa-calendar-alt','Study Planner','Build exam-focused weekly plans with Pomodoro sessions, daily goals, and progress tracking.','var(--grad-orange)','rgba(249,115,22,0.12)','Plan your week →'],
                ['fas fa-trophy','Leaderboard & XP','Earn points for questions, quizzes, and streaks. Climb the ranks and compete with classmates.','var(--grad-yellow)','rgba(245,158,11,0.12)','See rankings →'],
                ['fas fa-sticky-note','Smart Notes','Rich text notes organized by subject. Auto-linked to your question history for quick reference.','var(--grad-green)','rgba(16,185,129,0.12)','Take notes →'],
            ];
            foreach ($features as $i => $f): ?>
            <div class="feat-card reveal" style="--feat-grad:<?php echo $f[3]; ?>;--feat-bg:<?php echo $f[4]; ?>;animation-delay:<?php echo $i*0.08; ?>s;">
                <div class="feat-icon"><i class="<?php echo $f[0]; ?>" style="background:<?php echo $f[3]; ?>;-webkit-background-clip:text;-webkit-text-fill-color:transparent;"></i></div>
                <h3><?php echo $f[1]; ?></h3>
                <p><?php echo $f[2]; ?></p>
                <a href="register.php" class="feat-link"><?php echo $f[5]; ?> <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════ HOW IT WORKS ══════════════ -->
<section class="section" id="how-it-works" style="background:rgba(124,58,237,0.04);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div class="section-inner">
        <div style="text-align:center;max-width:580px;margin:0 auto;" class="reveal">
            <div class="section-label" style="margin-left:auto;margin-right:auto;"><i class="fas fa-map"></i> How It Works</div>
            <h2 class="section-h2">Up and running in <em>4 steps</em></h2>
            <p class="section-sub" style="margin:0 auto;">No complicated setup. Just create an account and start learning.</p>
        </div>
        <div class="steps-wrap">
            <?php
            $steps = [
                ['fas fa-user-plus','1','Sign Up Free','Create your account in under 30 seconds. No credit card required.','rgba(124,58,237,0.12)','rgba(124,58,237,0.25)','var(--grad-purple)'],
                ['fas fa-tags','2','Choose Your Exam','Pick your category — NEET, JEE, UPSC, SSC, Banking, or School.','rgba(6,182,212,0.12)','rgba(6,182,212,0.25)','var(--grad-cyan)'],
                ['fas fa-question-circle','3','Ask AI Anything','Type your question or upload an image. AI explains with full detail.','rgba(16,185,129,0.12)','rgba(16,185,129,0.25)','var(--grad-green)'],
                ['fas fa-chart-line','4','Track & Improve','Use quizzes, flashcards, and analytics to accelerate your progress.','rgba(236,72,153,0.12)','rgba(236,72,153,0.25)','var(--grad-pink)'],
            ];
            foreach ($steps as $i => $s): ?>
            <div class="step-item reveal" style="animation-delay:<?php echo $i*0.1; ?>s;--step-bg:<?php echo $s[4]; ?>;--step-border:<?php echo $s[5]; ?>;--step-bg-h:<?php echo $s[6]; ?>">
                <div class="step-num">
                    <i class="<?php echo $s[0]; ?>" style="background:<?php echo $s[6]; ?>;-webkit-background-clip:text;-webkit-text-fill-color:transparent;font-size:1.4rem;"></i>
                    <span style="position:absolute;top:-8px;right:-4px;width:22px;height:22px;border-radius:50%;background:<?php echo $s[6]; ?>;color:#fff;font-size:0.65rem;font-weight:800;display:flex;align-items:center;justify-content:center;"><?php echo $s[1]; ?></span>
                </div>
                <h3><?php echo $s[2]; ?></h3>
                <p><?php echo $s[3]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════ EXAM MARQUEE ══════════════ -->
<section class="section" id="exams" style="padding-bottom:50px;">
    <div class="section-inner">
        <div style="text-align:center;" class="reveal">
            <div class="section-label" style="margin:0 auto 1.25rem;"><i class="fas fa-graduation-cap"></i> Exam Categories</div>
            <h2 class="section-h2">Coverage across <em>all major exams</em></h2>
        </div>
        <div class="marquee-wrap reveal">
            <?php
            $examTags = [
                ['⚕️','NEET'],['⚛️','JEE Main'],['⚛️','JEE Advanced'],['🏛️','UPSC'],['📋','SSC CGL'],
                ['🏦','IBPS PO'],['🏦','SBI Clerk'],['🚂','RRB NTPC'],['👮','CRPF'],['🏫','CBSE Class 10'],
                ['🏫','CBSE Class 12'],['📐','CAT'],['⚕️','AIIMS'],['📊','CA Foundation'],['🔬','NEET PG'],
            ];
            // Duplicate for seamless loop
            $doubled = array_merge($examTags,$examTags);
            ?>
            <div class="marquee-track">
                <?php foreach ($doubled as $et): ?>
                <div class="exam-tag"><?php echo $et[0]; ?> <?php echo $et[1]; ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════ TESTIMONIALS ══════════════ -->
<section class="section" id="testimonials" style="padding-top:60px;">
    <div class="section-inner">
        <div style="text-align:center;max-width:580px;margin:0 auto;" class="reveal">
            <div class="section-label" style="margin:0 auto 1.25rem;"><i class="fas fa-comment-dots"></i> Reviews</div>
            <h2 class="section-h2">Students who <em>believe in it</em></h2>
        </div>
        <div class="testi-grid">
            <?php
            $testimonials = [
                ['Priya Sharma','NEET 2024 Aspirant','rgba(124,58,237,0.15)','#a78bfa','P',5,"The AI explanations are mind-blowing. I used to struggle with Organic Chemistry — now I actually enjoy it. The animations and concept breakdowns helped me crack NEET!"],
                ['Rahul Patel','JEE Main Student','rgba(6,182,212,0.15)','#67e8f9','R',5,"Daily quizzes and the leaderboard keep me competitive. I jumped from air 50,000 to top 5,000 in mock tests in just 3 months. Absolutely recommend."],
                ['Anjali Gupta','UPSC Civil Services','rgba(236,72,153,0.15)','#f9a8d4','A',5,"The study planner is the killer feature. It built my entire GS3 schedule around my exam date. Cleared UPSC Prelims on my first attempt!"],
                ['Arjun Mehta','SSC CGL Qualifier','rgba(16,185,129,0.15)','#6ee7b7','A',4,"Flashcards + spaced repetition helped me memorize hundreds of facts. The gamification keeps you going when motivation dips. Really solid platform."],
                ['Sneha Reddy','IBPS PO Cleared','rgba(249,115,22,0.15)','#fdba74','S',5,"Asked questions about banking aptitude formulas and got step-by-step solutions instantly. The note-taking integration is brilliant for revision."],
                ['Karan Singh','Class 12 CBSE Board','rgba(245,158,11,0.15)','#fcd34d','K',5,"Used it for Physics and Chemistry boards. The AI breaks down NCERT concepts better than any coaching book. Scored 97% in Physics!"],
            ];
            foreach ($testimonials as $i => $t): ?>
            <div class="testi-card reveal" style="animation-delay:<?php echo $i*0.07; ?>s;">
                <div class="testi-stars">
                    <?php for($s=0;$s<5;$s++): ?>
                    <i class="fas fa-star testi-star" style="<?php echo $s>=$t[5]?'opacity:0.3;':''; ?>"></i>
                    <?php endfor; ?>
                </div>
                <p class="testi-text">"<?php echo $t[6]; ?>"</p>
                <div class="testi-author">
                    <div class="testi-av" style="background:<?php echo $t[2]; ?>;color:<?php echo $t[3]; ?>;border:1px solid <?php echo str_replace('0.15','0.3',$t[2]); ?>;"><?php echo $t[4]; ?></div>
                    <div>
                        <div class="testi-name"><?php echo $t[0]; ?></div>
                        <div class="testi-role"><?php echo $t[1]; ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════ CTA ══════════════ -->
<section class="cta-section">
    <div class="cta-inner reveal">
        <div style="font-size:3rem;margin-bottom:1rem;">🚀</div>
        <h2>Ready to level up?</h2>
        <p>Join 10,000+ students already learning smarter. It's completely free to start.</p>
        <div class="cta-btns">
            <a href="register.php" class="btn-hero-primary" style="border-radius:100px;padding:1rem 2.25rem;font-size:1.0625rem;display:inline-flex;align-items:center;gap:0.5rem;font-weight:700;background:var(--grad-purple);color:#fff;box-shadow:0 8px 40px rgba(124,58,237,0.6);text-decoration:none;transition:all 0.25s;">
                <i class="fas fa-user-plus"></i> Create Free Account
            </a>
            <a href="login.php" class="btn-hero-outline" style="border-radius:100px;padding:1rem 2.25rem;font-size:1.0625rem;display:inline-flex;align-items:center;gap:0.5rem;font-weight:700;background:transparent;color:#fff;border:1px solid rgba(255,255,255,0.25);text-decoration:none;transition:all 0.25s;backdrop-filter:blur(8px);">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
        </div>
        <p style="margin-top:1.5rem;font-size:0.8125rem;color:var(--text-muted);">No credit card · Cancel anytime · 100% free core features</p>
    </div>
</section>

<!-- ══════════════ FOOTER ══════════════ -->
<footer class="lp-footer">
    <div class="lp-footer-grid">
        <div>
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:1rem;">
                <div class="lp-brand-icon" style="width:34px;height:34px;"><i class="fas fa-graduation-cap" style="font-size:0.95rem;"></i></div>
                <span style="font-size:1.2rem;font-weight:900;color:var(--text-primary);">AI<span style="color:var(--neon-purple-lt);">Learn</span></span>
            </div>
            <p style="font-size:0.875rem;color:var(--text-muted);line-height:1.65;max-width:280px;margin-bottom:1.5rem;">Revolutionizing exam preparation with AI-powered personalized learning for every student.</p>
            <div style="display:flex;gap:0.6rem;">
                <?php foreach(['fab fa-twitter','fab fa-instagram','fab fa-linkedin-in','fab fa-youtube'] as $ic): ?>
                <a href="#" class="social-icon">
                    <i class="<?php echo $ic; ?>"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <h4>Platform</h4>
            <ul class="lp-footer-links">
                <?php foreach(['Ask AI','Quizzes','Flashcards','Notes','Study Planner','Leaderboard'] as $lnk): ?>
                <li><a href="register.php"><?php echo $lnk; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Exams</h4>
            <ul class="lp-footer-links">
                <?php foreach(['NEET','JEE Main','UPSC','SSC CGL','IBPS PO','CBSE Board'] as $ex): ?>
                <li><a href="register.php"><?php echo $ex; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Company</h4>
            <ul class="lp-footer-links">
                <?php foreach(['About Us','Blog','Privacy Policy','Terms of Service','Contact Us','Help Center'] as $co): ?>
                <li><a href="#"><?php echo $co; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="lp-footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> AILearn Platform. All rights reserved.</p>
        <p style="font-size:0.8125rem;color:var(--text-muted);">Made with ❤️ for students everywhere</p>
    </div>
</footer>

<!-- Back to top -->
<button id="btt" onclick="window.scrollTo({top:0,behavior:'smooth'})"><i class="fas fa-arrow-up"></i></button>

<script>
/* ════════════════════════════════════════════
   LANDING PAGE SCRIPTS
════════════════════════════════════════════ */

// ── Particle Canvas ──
(function(){
    const canvas = document.getElementById('bgCanvas');
    const ctx    = canvas.getContext('2d');
    let W, H, particles = [];

    function resize(){ W=canvas.width=window.innerWidth; H=canvas.height=window.innerHeight; }
    resize(); window.addEventListener('resize', resize);

    const COLORS = ['rgba(124,58,237,0.4)','rgba(6,182,212,0.35)','rgba(236,72,153,0.3)','rgba(16,185,129,0.25)'];

    function createParticle(){ return { x:Math.random()*W, y:Math.random()*H, r:Math.random()*1.8+0.3, vx:(Math.random()-0.5)*0.3, vy:(Math.random()-0.5)*0.3, col:COLORS[Math.floor(Math.random()*COLORS.length)], life:1, decay:Math.random()*0.003+0.001 }; }

    for(let i=0;i<80;i++) particles.push(createParticle());

    // Mouse parallax
    let mx=W/2, my=H/2;
    window.addEventListener('mousemove', e=>{ mx=e.clientX; my=e.clientY; });

    function draw(){
        ctx.clearRect(0,0,W,H);
        // Subtle grid dots
        ctx.fillStyle='rgba(255,255,255,0.025)';
        for(let gx=0;gx<W;gx+=60) for(let gy=0;gy<H;gy+=60) { ctx.beginPath(); ctx.arc(gx,gy,1,0,Math.PI*2); ctx.fill(); }

        // Particles & connections
        particles.forEach((p,i)=>{
            p.x+=p.vx; p.y+=p.vy;
            if(p.x<0||p.x>W) p.vx*=-1;
            if(p.y<0||p.y>H) p.vy*=-1;
            ctx.beginPath(); ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle=p.col; ctx.fill();
            // Connect nearby
            for(let j=i+1;j<particles.length;j++){
                const q=particles[j];
                const dx=p.x-q.x, dy=p.y-q.y, dist=Math.sqrt(dx*dx+dy*dy);
                if(dist<120){ ctx.strokeStyle=`rgba(124,58,237,${0.15*(1-dist/120)})`; ctx.lineWidth=0.5; ctx.beginPath(); ctx.moveTo(p.x,p.y); ctx.lineTo(q.x,q.y); ctx.stroke(); }
            }
        });
        requestAnimationFrame(draw);
    }
    draw();
})();

// ── Navbar scroll effect ──
const nav = document.getElementById('lpNav');
window.addEventListener('scroll', ()=>{
    if(window.scrollY > 50) nav.classList.add('scrolled');
    else nav.classList.remove('scrolled');
    // Back to top
    const btt = document.getElementById('btt');
    btt.classList.toggle('show', window.scrollY > 400);
});

// ── Mobile menu ──
document.getElementById('menuBtn').addEventListener('click', function(){
    const m = document.getElementById('mobileMenu');
    const open = m.style.display !== 'none';
    m.style.display = open ? 'none' : 'block';
    this.innerHTML = open ? '<i class="fas fa-bars"></i>' : '<i class="fas fa-times"></i>';
});

// ── Smooth scroll for nav links ──
document.querySelectorAll('a[href^="#"]').forEach(a=>{
    a.addEventListener('click', function(e){
        const target = document.querySelector(this.getAttribute('href'));
        if(target){ e.preventDefault(); target.scrollIntoView({behavior:'smooth', block:'start'}); }
    });
});

// ── Intersection Observer (reveal + stat counter) ──
const revealObs = new IntersectionObserver((entries)=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            entry.target.classList.add('visible');
            // Animate stats
            entry.target.querySelectorAll('[data-target]').forEach(el=>{
                const raw = el.dataset.target;
                const num = parseFloat(raw.replace(/[^0-9.]/g,''));
                const suffix = raw.replace(/[0-9.]/g,'');
                if(!el._counted){
                    el._counted = true;
                    let s=0; const dur=1500; const start=performance.now();
                    const tick=(now)=>{
                        const p=Math.min((now-start)/dur,1);
                        const ease=1-Math.pow(1-p,3);
                        el.textContent = (num<10 ? (ease*num).toFixed(1) : Math.floor(ease*num)) + suffix;
                        if(p<1) requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                }
            });
        }
    });
},{ threshold:0.15 });
document.querySelectorAll('.reveal').forEach(el=>revealObs.observe(el));

// Also observe stat band
revealObs.observe(document.querySelector('.stats-band'));

// ── Typed hero text effect ──
(function(){
    const words = ['NEET','JEE Main','UPSC','SSC','Board Exams','Banking'];
    const el = document.querySelector('.word-ai');
    if(!el) return;
    let wi=0, ci=0, deleting=false;
    const baseText = 'AI Tutoring';
    let extras = words[0];
    function type(){
        if(!deleting){ el.textContent = 'AI '+extras.slice(0,ci+1); ci++; if(ci>=extras.length){ deleting=true; setTimeout(type,1800); return; } }
        else { el.textContent = 'AI '+extras.slice(0,ci-1); ci--; if(ci<=0){ deleting=false; wi=(wi+1)%words.length; extras=words[wi]; } }
        setTimeout(type, deleting?60:100);
    }
    setTimeout(type,2500);
})();

// ── Tilt effect on feature cards ──
document.querySelectorAll('.feat-card').forEach(card=>{
    card.addEventListener('mousemove', function(e){
        const r=this.getBoundingClientRect();
        const x=(e.clientX-r.left)/r.width-0.5;
        const y=(e.clientY-r.top)/r.height-0.5;
        this.style.transform=`translateY(-6px) rotateX(${-y*8}deg) rotateY(${x*8}deg)`;
    });
    card.addEventListener('mouseleave', function(){ this.style.transform=''; });
});
</script>
</body>
</html>