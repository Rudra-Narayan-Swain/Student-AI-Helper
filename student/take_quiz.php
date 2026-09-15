<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$quizId = intval($_GET['id'] ?? 0);
$quiz = getQuiz($quizId, $userId);

if (!$quiz || $quiz['status'] === 'completed') {
    header("Location: quiz_result.php?id=" . $quizId);
    exit();
}

$totalQ = count($quiz['questions']);
$timeLimit = $quiz['time_limit'] ?? ($totalQ * 60);
$pageTitle = htmlspecialchars($quiz['title']) . ' — Quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include '../includes/head.php'; ?>
<style>
/* ═══ QUIZ PAGE STYLES ═══ */
body { overflow:hidden; }

.quiz-shell { display:grid; grid-template-columns:1fr 260px; height:calc(100vh - 72px); overflow:hidden; }

/* ── Question Area ── */
.quiz-main { display:flex; flex-direction:column; overflow:hidden; position:relative; }
.quiz-top-bar {
    display:flex; align-items:center; justify-content:space-between; gap:1rem;
    padding:1rem 2rem; border-bottom:1px solid var(--border);
    background:rgba(6,6,15,0.5); backdrop-filter:blur(12px);
}
.quiz-title-wrap { display:flex; align-items:center; gap:0.75rem; }
.quiz-icon { width:42px; height:42px; border-radius:12px; background:var(--grad-purple); display:flex; align-items:center; justify-content:center; font-size:1.1rem; box-shadow:0 4px 16px rgba(124,58,237,0.5); }
.quiz-info span { font-size:0.75rem; color:var(--text-muted); }

/* Timer ring */
.timer-mini { display:flex; align-items:center; gap:0.6rem; }
.timer-ring-wrap { position:relative; width:48px; height:48px; }
.timer-ring-wrap svg { transform:rotate(-90deg); }
.timer-ring-bg { stroke:rgba(255,255,255,0.08); }
.timer-ring-fg { stroke:url(#tGrad); stroke-linecap:round; transition:stroke-dashoffset 1s linear; }
.timer-digits { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:0.75rem; font-weight:800; font-variant-numeric:tabular-nums; }
.timer-digits.urgent { color:#ef4444; animation:pulse 1s infinite; }

/* Progress */
.quiz-progress-wrap { padding:0 2rem; margin-top:0.75rem; }
.quiz-progress { height:5px; border-radius:100px; background:rgba(255,255,255,0.06); overflow:hidden; }
.quiz-progress-bar { height:100%; border-radius:100px; background:var(--grad-purple); transition:width 0.5s ease; }
.quiz-progress-text { display:flex; justify-content:space-between; margin-top:0.35rem; font-size:0.7rem; color:var(--text-muted); }

/* Question slide */
.question-area { flex:1; display:flex; align-items:center; justify-content:center; padding:2rem; overflow-y:auto; }
.q-card {
    max-width:680px; width:100%;
    animation:qSlideIn 0.35s ease;
}
@keyframes qSlideIn { from{opacity:0;transform:translateX(30px)} to{opacity:1;transform:none} }
.q-card.slide-out { animation:qSlideOut 0.25s ease forwards; }
@keyframes qSlideOut { to{opacity:0;transform:translateX(-30px)} }

.q-number { font-size:0.75rem; font-weight:700; color:var(--neon-purple-lt); letter-spacing:0.05em; text-transform:uppercase; margin-bottom:0.75rem; }
.q-text { font-size:1.25rem; font-weight:700; line-height:1.5; margin-bottom:2rem; color:var(--text-primary); }
.q-text code { background:rgba(124,58,237,0.15); padding:0.15rem 0.4rem; border-radius:4px; font-size:0.95em; }

/* Options */
.options-grid { display:flex; flex-direction:column; gap:0.65rem; }
.opt-btn {
    display:flex; align-items:center; gap:0.85rem;
    padding:1rem 1.25rem; border-radius:14px;
    background:var(--glass-bg); border:1.5px solid var(--border);
    cursor:pointer; transition:all 0.25s; position:relative; overflow:hidden;
}
.opt-btn::before {
    content:''; position:absolute; inset:0;
    background:linear-gradient(135deg,rgba(124,58,237,0.12),rgba(6,182,212,0.08));
    opacity:0; transition:opacity 0.2s;
}
.opt-btn:hover { border-color:rgba(124,58,237,0.4); transform:translateX(4px); }
.opt-btn:hover::before { opacity:1; }
.opt-btn.selected { border-color:var(--neon-purple); background:rgba(124,58,237,0.12); box-shadow:0 0 20px rgba(124,58,237,0.2); }
.opt-btn.selected::before { opacity:1; }
.opt-btn.selected .opt-letter { background:var(--grad-purple); color:#fff; border-color:transparent; box-shadow:0 4px 12px rgba(124,58,237,0.5); }

.opt-letter {
    width:36px; height:36px; border-radius:10px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
    font-weight:800; font-size:0.875rem;
    border:1.5px solid var(--border); color:var(--text-muted);
    transition:all 0.2s;
}
.opt-text { font-size:0.9375rem; color:var(--text-primary); font-weight:500; flex:1; line-height:1.45; }
.opt-check { width:22px; height:22px; border-radius:50%; border:1.5px solid var(--border); flex-shrink:0; display:flex; align-items:center; justify-content:center; transition:all 0.2s; }
.opt-btn.selected .opt-check { background:var(--neon-green); border-color:var(--neon-green); color:#fff; }
.opt-btn.selected .opt-check::after { content:'✓'; font-size:0.7rem; font-weight:800; }

/* Navigation */
.quiz-nav { display:flex; align-items:center; justify-content:space-between; padding:1rem 2rem; border-top:1px solid var(--border); background:rgba(6,6,15,0.4); }

/* ── Right Panel ── */
.quiz-panel {
    background:rgba(6,6,15,0.6); border-left:1px solid var(--border);
    display:flex; flex-direction:column; overflow:hidden;
}
.panel-header { padding:1.25rem 1rem; border-bottom:1px solid var(--border); }

/* Question map */
.q-map { display:grid; grid-template-columns:repeat(5,1fr); gap:0.4rem; padding:1rem; }
.q-dot {
    aspect-ratio:1; border-radius:8px; display:flex; align-items:center; justify-content:center;
    font-size:0.7rem; font-weight:700; cursor:pointer;
    background:rgba(255,255,255,0.04); border:1px solid var(--border);
    color:var(--text-muted); transition:all 0.2s;
}
.q-dot:hover { border-color:rgba(124,58,237,0.4); }
.q-dot.current { border-color:var(--neon-purple); color:var(--neon-purple-lt); background:rgba(124,58,237,0.15); box-shadow:0 0 12px rgba(124,58,237,0.3); }
.q-dot.answered { background:rgba(16,185,129,0.15); border-color:rgba(16,185,129,0.3); color:#6ee7b7; }
.q-dot.answered.current { border-color:var(--neon-purple); box-shadow:0 0 12px rgba(124,58,237,0.3); }

/* Panel stats */
.panel-stats { padding:1rem; display:flex; flex-direction:column; gap:0.5rem; }
.panel-stat-row { display:flex; align-items:center; justify-content:space-between; font-size:0.8125rem; }
.panel-stat-row .label { color:var(--text-muted); }
.panel-stat-row .val { font-weight:700; color:var(--text-primary); }

/* Submit section */
.submit-section { margin-top:auto; padding:1rem; border-top:1px solid var(--border); }

/* Confetti */
@keyframes confettiFall { 0%{transform:translateY(-100px) rotate(0)} 100%{transform:translateY(120vh) rotate(720deg)} }
.confetti-piece { position:fixed; width:10px; height:10px; border-radius:2px; pointer-events:none; z-index:9999; animation:confettiFall 1.8s linear forwards; }

/* Responsive */
@media(max-width:768px){
    .quiz-shell { grid-template-columns:1fr; }
    .quiz-panel { display:none; position:fixed; inset:0; z-index:200; width:100%; }
    .quiz-panel.open { display:flex; }
    .q-text { font-size:1.1rem; }
    .question-area { padding:1.5rem 1rem; }
}
</style>
</head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="quiz-shell">
    <!-- ═══ MAIN QUIZ AREA ═══ -->
    <div class="quiz-main">
        <!-- Top Bar -->
        <div class="quiz-top-bar">
            <div class="quiz-title-wrap">
                <div class="quiz-icon"><i class="fas fa-brain"></i></div>
                <div>
                    <div style="font-weight:700;font-size:0.9375rem;"><?php echo htmlspecialchars($quiz['title']); ?></div>
                    <div class="quiz-info"><span><?php echo $totalQ; ?> Questions</span> <span style="margin:0 0.4rem;">·</span> <span id="categoryLabel"><?php echo htmlspecialchars($quiz['category_name'] ?? 'General'); ?></span></div>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:1rem;">
                <button class="btn btn-ghost btn-sm btn-icon" id="panelToggle" style="display:none;" title="Question Map"><i class="fas fa-th"></i></button>
                <div class="timer-mini">
                    <div class="timer-ring-wrap">
                        <svg width="48" height="48" viewBox="0 0 48 48">
                            <defs><linearGradient id="tGrad" x1="0%" y1="0%" x2="100%"><stop offset="0%" style="stop-color:#7c3aed"/><stop offset="100%" style="stop-color:#06b6d4"/></linearGradient></defs>
                            <circle class="timer-ring-bg" cx="24" cy="24" r="20" fill="none" stroke-width="3"/>
                            <circle class="timer-ring-fg" id="timerRing" cx="24" cy="24" r="20" fill="none" stroke-width="3" stroke-dasharray="125.6" stroke-dashoffset="0"/>
                        </svg>
                        <div class="timer-digits" id="timerDigits">--:--</div>
                    </div>
                    <div style="text-align:left;">
                        <div style="font-size:0.7rem;color:var(--text-muted);">Time Left</div>
                        <div style="font-size:0.9rem;font-weight:800;" id="timerText">--:--</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress -->
        <div class="quiz-progress-wrap">
            <div class="quiz-progress"><div class="quiz-progress-bar" id="progressBar" style="width:0%"></div></div>
            <div class="quiz-progress-text">
                <span>Question <strong id="currentNum">1</strong> of <strong><?php echo $totalQ; ?></strong></span>
                <span><strong id="answeredCount">0</strong> answered</span>
            </div>
        </div>

        <!-- Question Slide Area -->
        <div class="question-area" id="questionArea">
            <!-- Rendered by JS -->
        </div>

        <!-- Bottom Nav -->
        <div class="quiz-nav">
            <button class="btn btn-ghost" id="prevBtn" disabled><i class="fas fa-arrow-left"></i> Previous</button>
            <div style="display:flex;gap:0.5rem;">
                <button class="btn btn-ghost btn-sm" id="skipBtn" style="font-size:0.8rem;"><i class="fas fa-forward"></i> Skip</button>
            </div>
            <button class="btn btn-primary" id="nextBtn">Next <i class="fas fa-arrow-right"></i></button>
        </div>
    </div>

    <!-- ═══ RIGHT PANEL ═══ -->
    <div class="quiz-panel" id="quizPanel">
        <div class="panel-header">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <div style="font-weight:700;font-size:0.9375rem;"><i class="fas fa-th" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Question Map</div>
                <button class="btn btn-ghost btn-sm btn-icon" id="panelClose" style="display:none;"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div class="q-map" id="qMap">
            <?php for ($i = 0; $i < $totalQ; $i++): ?>
            <div class="q-dot <?php echo $i===0?'current':''; ?>" data-idx="<?php echo $i; ?>" onclick="goToQuestion(<?php echo $i; ?>)">
                <?php echo $i + 1; ?>
            </div>
            <?php endfor; ?>
        </div>

        <div class="panel-stats" id="panelStats">
            <div style="font-size:0.7rem;font-weight:700;color:var(--text-muted);letter-spacing:0.05em;text-transform:uppercase;margin-bottom:0.25rem;">Progress</div>
            <div class="panel-stat-row"><span class="label"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#6ee7b7;margin-right:0.4rem;"></span>Answered</span><span class="val" id="panelAnswered">0</span></div>
            <div class="panel-stat-row"><span class="label"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--text-muted);margin-right:0.4rem;"></span>Remaining</span><span class="val" id="panelRemaining"><?php echo $totalQ; ?></span></div>
            <div class="panel-stat-row"><span class="label"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--neon-purple-lt);margin-right:0.4rem;"></span>Total</span><span class="val"><?php echo $totalQ; ?></span></div>
        </div>

        <div class="submit-section">
            <div style="padding:0.75rem;background:rgba(124,58,237,0.08);border:1px solid rgba(124,58,237,0.2);border-radius:12px;margin-bottom:0.75rem;text-align:center;">
                <div style="font-size:0.7rem;color:var(--text-muted);margin-bottom:0.15rem;">Completion</div>
                <div style="font-size:1.5rem;font-weight:900;color:var(--neon-purple-lt);" id="completionPct">0%</div>
            </div>
            <button class="btn btn-green btn-full" id="submitQuizBtn" style="border-radius:12px;padding:0.85rem;">
                <i class="fas fa-check-circle"></i> Submit Quiz
            </button>
        </div>
    </div>
</div>

<!-- Hidden form for final submit -->
<form id="quizSubmitForm" method="POST" action="quiz_api.php" style="display:none;">
    <input type="hidden" name="action" value="submit_all">
    <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
    <div id="hiddenAnswers"></div>
</form>

<script>
/* ═══ QUIZ ENGINE ═══ */
const questions = <?php echo json_encode(array_map(function($q){
    return [
        'id' => $q['id'],
        'text' => $q['question_text'],
        'options' => [
            ['key'=>'a','text'=>$q['option_a']],
            ['key'=>'b','text'=>$q['option_b']],
            ['key'=>'c','text'=>$q['option_c']],
            ['key'=>'d','text'=>$q['option_d']],
        ]
    ];
}, $quiz['questions'])); ?>;

const totalQ = questions.length;
const CIRC = 2 * Math.PI * 20; // ~125.6
let currentIdx = 0;
let answers = {}; // { questionId: 'a'|'b'|'c'|'d' }
let timeLeft = <?php echo $timeLimit; ?>;
const totalTime = timeLeft;

// ── Render Question ──
function renderQuestion(idx, direction) {
    const q = questions[idx];
    const area = document.getElementById('questionArea');
    const existing = area.querySelector('.q-card');

    // Slide out old
    if (existing) {
        existing.classList.add('slide-out');
        setTimeout(() => existing.remove(), 250);
    }

    const card = document.createElement('div');
    card.className = 'q-card';
    card.style.animationDelay = existing ? '0.2s' : '0s';

    const selected = answers[q.id] || null;
    const letters = ['A','B','C','D'];

    card.innerHTML = `
        <div class="q-number">Question ${idx + 1} of ${totalQ}</div>
        <div class="q-text">${escHtml(q.text)}</div>
        <div class="options-grid">
            ${q.options.map((opt, oi) => `
                <div class="opt-btn ${selected === opt.key ? 'selected' : ''}" data-key="${opt.key}" onclick="selectOption('${q.id}','${opt.key}',this)">
                    <div class="opt-letter">${letters[oi]}</div>
                    <div class="opt-text">${escHtml(opt.text)}</div>
                    <div class="opt-check"></div>
                </div>
            `).join('')}
        </div>
    `;

    setTimeout(() => area.appendChild(card), existing ? 200 : 0);
    updateUI();
}

function selectOption(qId, key, el) {
    answers[qId] = key;
    // Visual
    el.closest('.options-grid').querySelectorAll('.opt-btn').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
    updateUI();
    // Auto-advance after short delay
    setTimeout(() => {
        if (currentIdx < totalQ - 1) goToQuestion(currentIdx + 1);
    }, 400);
}

// ── Navigation ──
function goToQuestion(idx) {
    if (idx < 0 || idx >= totalQ) return;
    currentIdx = idx;
    renderQuestion(idx);
}

document.getElementById('prevBtn').onclick = () => goToQuestion(currentIdx - 1);
document.getElementById('nextBtn').onclick = () => {
    if (currentIdx < totalQ - 1) goToQuestion(currentIdx + 1);
};
document.getElementById('skipBtn').onclick = () => {
    if (currentIdx < totalQ - 1) goToQuestion(currentIdx + 1);
};

// Keyboard shortcuts
document.addEventListener('keydown', e => {
    if (e.key === 'ArrowLeft') goToQuestion(currentIdx - 1);
    if (e.key === 'ArrowRight' && currentIdx < totalQ - 1) goToQuestion(currentIdx + 1);
    if (['a','b','c','d','A','B','C','D','1','2','3','4'].includes(e.key)) {
        const map = {a:'a',b:'b',c:'c',d:'d','1':'a','2':'b','3':'c','4':'d'};
        const key = map[e.key.toLowerCase()];
        if (key) {
            const btn = document.querySelector(`.opt-btn[data-key="${key}"]`);
            if (btn) btn.click();
        }
    }
});

// ── Update UI State ──
function updateUI() {
    const answeredCount = Object.keys(answers).length;
    const pct = Math.round((answeredCount / totalQ) * 100);

    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('currentNum').textContent = currentIdx + 1;
    document.getElementById('answeredCount').textContent = answeredCount;
    document.getElementById('panelAnswered').textContent = answeredCount;
    document.getElementById('panelRemaining').textContent = totalQ - answeredCount;
    document.getElementById('completionPct').textContent = pct + '%';

    document.getElementById('prevBtn').disabled = currentIdx === 0;

    const nextBtn = document.getElementById('nextBtn');
    if (currentIdx >= totalQ - 1) {
        nextBtn.innerHTML = '<i class="fas fa-check"></i> Finish';
        nextBtn.onclick = () => submitQuiz();
    } else {
        nextBtn.innerHTML = 'Next <i class="fas fa-arrow-right"></i>';
        nextBtn.onclick = () => goToQuestion(currentIdx + 1);
    }

    // Question map dots
    document.querySelectorAll('.q-dot').forEach((dot, i) => {
        dot.classList.remove('current','answered');
        if (i === currentIdx) dot.classList.add('current');
        if (answers[questions[i].id]) dot.classList.add('answered');
    });
}

// ── Timer ──
const timerRing = document.getElementById('timerRing');
const timerDigits = document.getElementById('timerDigits');
const timerText = document.getElementById('timerText');

function tickTimer() {
    if (timeLeft <= 0) { submitQuiz(true); return; }
    timeLeft--;

    const mins = String(Math.floor(timeLeft / 60)).padStart(2, '0');
    const secs = String(timeLeft % 60).padStart(2, '0');
    const display = `${mins}:${secs}`;
    timerDigits.textContent = display;
    timerText.textContent = display;

    // Ring progress
    const frac = timeLeft / totalTime;
    timerRing.style.strokeDashoffset = CIRC * (1 - frac);

    // Urgent state
    if (timeLeft <= 60) {
        timerDigits.classList.add('urgent');
        timerText.style.color = '#ef4444';
    }
    if (timeLeft <= 10) {
        document.querySelector('.quiz-top-bar').style.borderBottom = '1px solid rgba(239,68,68,0.5)';
    }

    setTimeout(tickTimer, 1000);
}
tickTimer();

// ── Submit Quiz ──
document.getElementById('submitQuizBtn').onclick = () => submitQuiz();

function submitQuiz(autoSubmit) {
    const answeredCount = Object.keys(answers).length;
    if (!autoSubmit && answeredCount < totalQ) {
        if (!confirm(`You've answered ${answeredCount} of ${totalQ} questions. Submit anyway?`)) return;
    }

    // Build hidden form
    const container = document.getElementById('hiddenAnswers');
    container.innerHTML = '';
    questions.forEach(q => {
        if (answers[q.id]) {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = `answer_${q.id}`;
            inp.value = answers[q.id];
            container.appendChild(inp);
        }
    });

    // Confetti if all answered
    if (answeredCount === totalQ) confetti();

    setTimeout(() => {
        document.getElementById('quizSubmitForm').submit();
    }, answeredCount === totalQ ? 600 : 100);
}

// ── Confetti ──
function confetti() {
    const colors = ['#7c3aed','#06b6d4','#ec4899','#10b981','#f59e0b','#f97316'];
    for (let i = 0; i < 40; i++) {
        const p = document.createElement('div');
        p.className = 'confetti-piece';
        p.style.cssText = `left:${Math.random()*100}vw;top:-20px;background:${colors[Math.floor(Math.random()*colors.length)]};animation-delay:${Math.random()*0.6}s;animation-duration:${1.3+Math.random()*0.7}s;width:${6+Math.random()*10}px;height:${6+Math.random()*10}px;border-radius:${Math.random()>0.5?'50%':'2px'}`;
        document.body.appendChild(p);
        setTimeout(() => p.remove(), 2200);
    }
}

// ── Helpers ──
function escHtml(s) { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

// ── Mobile panel toggle ──
if (window.innerWidth <= 768) {
    document.getElementById('panelToggle').style.display = 'inline-flex';
    document.getElementById('panelClose').style.display = 'inline-flex';
    document.getElementById('panelToggle').onclick = () => document.getElementById('quizPanel').classList.toggle('open');
    document.getElementById('panelClose').onclick = () => document.getElementById('quizPanel').classList.remove('open');
}

// ── Init ──
renderQuestion(0);
</script>
</body>
</html>
