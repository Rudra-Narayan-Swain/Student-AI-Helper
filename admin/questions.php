<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();
if (!isAdmin()) { header("Location: ../student/dashboard.php"); exit(); }

$toast = '';
$toast_type = 'success';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_question'])) {
    $qid = (int)($_POST['question_id'] ?? 0);
    if ($qid) {
        $stmt = $conn->prepare("DELETE FROM questions WHERE id=?");
        $stmt->bind_param("i", $qid);
        $stmt->execute();
        $toast = 'Question deleted successfully.';
        $toast_type = 'danger';
    }
}

// Stats
function qcount($conn, $where = '') {
    $r = $conn->query("SELECT COUNT(*) c FROM questions" . ($where ? " WHERE $where" : ''));
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}
$total_q    = qcount($conn);
$today_q    = qcount($conn, "DATE(created_at)=CURDATE()");
$week_q     = qcount($conn, "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$answered_q = qcount($conn, "ai_response IS NOT NULL AND ai_response != ''");

// Fetch categories for filter
$cat_res = $conn->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_res ? $cat_res->fetch_all(MYSQLI_ASSOC) : [];

// Fetch all questions with join — handle possibly missing subjects table
$sql = "SELECT q.id, q.question_text, q.created_at,
        u.name AS user_name, u.email AS user_email,
        c.name AS category_name,
        COALESCE(s.name, 'General') AS subject_name,
        IF(q.ai_response IS NOT NULL AND q.ai_response != '', 1, 0) AS answer_count
        FROM questions q
        JOIN users u ON q.user_id = u.id
        JOIN categories c ON q.category_id = c.id
        LEFT JOIN subjects s ON q.subject_id = s.id
        ORDER BY q.created_at DESC";
$res = $conn->query($sql);
$questions = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Questions — Admin Panel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $cssPath = '../assets/css/style.css'; include '../includes/head.php'; ?>
<style>
/* ── Stats ── */
.qs-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.75rem; }
@media(max-width:768px){ .qs-stats{grid-template-columns:repeat(2,1fr);} }
.qs-stat {
    background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08);
    border-radius:1rem; padding:1.25rem 1.5rem; transition:transform .2s,box-shadow .2s;
}
.qs-stat:hover { transform:translateY(-3px); box-shadow:0 8px 24px rgba(0,0,0,.3); }
.qs-stat-icon { font-size:1.4rem; margin-bottom:.3rem; }
.qs-stat-val  { font-size:1.9rem; font-weight:800; line-height:1.1; }
.qs-stat-lbl  { font-size:.78rem; color:var(--text-muted); font-weight:500; margin-top:.1rem; }
.qs-stat.purple .qs-stat-val { background:var(--grad-purple);-webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.qs-stat.cyan   .qs-stat-val { background:var(--grad-cyan);  -webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.qs-stat.green  .qs-stat-val { background:var(--grad-green); -webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.qs-stat.pink   .qs-stat-val { background:var(--grad-pink);  -webkit-background-clip:text;-webkit-text-fill-color:transparent; }

/* ── Toolbar ── */
.qs-toolbar { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1.25rem; }
.qs-search-wrap { position:relative; flex:1; min-width:220px; }
.qs-search-wrap i { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); color:var(--text-muted); pointer-events:none; }
#qSearch {
    width:100%; padding:.6rem 1rem .6rem 2.5rem;
    background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);
    border-radius:.75rem; color:#fff; font-size:.9rem; outline:none; transition:border-color .2s;
}
#qSearch:focus { border-color:rgba(124,58,237,.6); }
.qs-select {
    padding:.6rem 1rem; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);
    border-radius:.75rem; color:#e2e8f0; font-size:.85rem; outline:none; cursor:pointer;
    appearance:none; -webkit-appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23888' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 1rem center; padding-right:2.5rem;
    min-width:160px;
}
.qs-select:focus { border-color:rgba(124,58,237,.6); }
.qs-select option { background:#12082a; }

/* answered tabs */
.qs-tabs { display:flex; gap:.5rem; }
.qs-tab {
    padding:.45rem 1.1rem; border-radius:100px; font-size:.82rem; font-weight:600;
    cursor:pointer; border:1px solid rgba(255,255,255,.1);
    background:rgba(255,255,255,.04); color:var(--text-muted); transition:all .2s;
}
.qs-tab:hover  { background:rgba(124,58,237,.15); color:#c4b5fd; border-color:rgba(124,58,237,.35); }
.qs-tab.active { background:rgba(124,58,237,.25); color:#c4b5fd; border-color:rgba(124,58,237,.5); }

/* ── Table ── */
.qs-table-wrap { overflow-x:auto; border-radius:1rem; border:1px solid rgba(255,255,255,.07); }
.qs-table { width:100%; border-collapse:collapse; }
.qs-table thead th {
    padding:.85rem 1rem; text-align:left; font-size:.72rem; font-weight:700;
    text-transform:uppercase; letter-spacing:.07em; color:var(--text-muted);
    background:rgba(255,255,255,.03); border-bottom:1px solid rgba(255,255,255,.07);
    white-space:nowrap;
}
.qs-table tbody tr { border-bottom:1px solid rgba(255,255,255,.04); transition:background .15s; }
.qs-table tbody tr:last-child { border-bottom:none; }
.qs-table tbody tr:hover { background:rgba(255,255,255,.025); }
.qs-table td { padding:.85rem 1rem; font-size:.875rem; vertical-align:middle; }

.q-text-preview {
    max-width:320px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;
    color:#e2e8f0; font-weight:500; cursor:pointer;
    transition:color .15s;
}
.q-text-preview:hover { color:#c4b5fd; }
.q-text-expanded { white-space:normal; word-break:break-word; }

.user-chip {
    display:inline-flex; align-items:center; gap:.4rem;
    background:rgba(124,58,237,.12); border:1px solid rgba(124,58,237,.2);
    border-radius:100px; padding:.2rem .65rem; font-size:.78rem; color:#c4b5fd; white-space:nowrap;
}
.user-chip-av {
    width:22px; height:22px; border-radius:50%;
    background:var(--grad-purple); display:flex; align-items:center; justify-content:center;
    font-size:.65rem; font-weight:800; color:#fff; flex-shrink:0;
}
.cat-badge {
    display:inline-block; padding:.2rem .65rem; border-radius:.4rem; font-size:.72rem; font-weight:600;
    background:rgba(6,182,212,.12); border:1px solid rgba(6,182,212,.25); color:#67e8f9;
}
.subj-badge {
    display:inline-block; padding:.2rem .65rem; border-radius:.4rem; font-size:.72rem; font-weight:600;
    background:rgba(16,185,129,.1); border:1px solid rgba(16,185,129,.2); color:#6ee7b7;
}
.ans-badge {
    display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem;
    border-radius:100px; font-size:.75rem; font-weight:700;
    background:rgba(245,158,11,.12); border:1px solid rgba(245,158,11,.25); color:#fcd34d;
}
.ans-badge.none {
    background:rgba(255,255,255,.05); border-color:rgba(255,255,255,.1); color:var(--text-muted);
}

/* act btn */
.act-btn {
    padding:.3rem .7rem; border-radius:.5rem; font-size:.75rem; font-weight:600;
    border:1px solid transparent; cursor:pointer; transition:all .18s;
    display:inline-flex; align-items:center; gap:.3rem;
}
.act-btn.view   { background:rgba(124,58,237,.1); border-color:rgba(124,58,237,.25); color:#c4b5fd; }
.act-btn.view:hover   { background:rgba(124,58,237,.25); transform:translateY(-1px); }
.act-btn.delete { background:rgba(239,68,68,.08); border-color:rgba(239,68,68,.2);   color:#f87171; }
.act-btn.delete:hover { background:rgba(239,68,68,.2);  transform:translateY(-1px); }

/* expand chevron */
.expand-btn { cursor:pointer; color:var(--text-muted); transition:color .15s,transform .2s; display:inline-block; }
.expand-btn:hover { color:#c4b5fd; }
.expand-btn.open { transform:rotate(180deg); color:#c4b5fd; }

/* ── Detail Drawer ── */
.q-drawer {
    display:none; background:rgba(255,255,255,.03);
    border-top:1px solid rgba(255,255,255,.05);
}
.q-drawer.open { display:table-row; }
.q-drawer td { padding:1rem 1.25rem 1.25rem; }
.q-drawer-inner {
    background:rgba(124,58,237,.06); border:1px solid rgba(124,58,237,.15);
    border-radius:.875rem; padding:1rem 1.25rem; font-size:.875rem; line-height:1.7; color:#e2e8f0;
}

/* ── Empty ── */
.qs-empty { text-align:center; padding:4rem 2rem; color:var(--text-muted); }
.qs-empty i { font-size:3rem; display:block; margin-bottom:1rem; opacity:.3; }

/* ── Confirm Modal ── */
.um-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.65); z-index:9990; backdrop-filter:blur(4px); align-items:center; justify-content:center; }
.um-overlay.show { display:flex !important; }
.um-modal {
    background:#12082a; border:1px solid rgba(239,68,68,.3);
    border-radius:1.25rem; padding:2rem; max-width:400px; width:90%;
    box-shadow:0 0 60px rgba(239,68,68,.2); animation:modalIn .3s ease;
}
@keyframes modalIn { from{transform:scale(.85);opacity:0}to{transform:scale(1);opacity:1} }
.um-modal h3 { font-size:1.15rem; margin-bottom:.5rem; color:#f87171; }
.um-modal p  { color:var(--text-muted); margin-bottom:1.5rem; font-size:.875rem; }
.um-modal-btns { display:flex; gap:.75rem; }

/* ── Toast ── */
#qs-toast {
    position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999;
    padding:.85rem 1.5rem; border-radius:.875rem; font-weight:600; font-size:.875rem;
    display:flex; align-items:center; gap:.65rem;
    backdrop-filter:blur(12px); box-shadow:0 8px 32px rgba(0,0,0,.4);
    transform:translateY(100px); opacity:0; transition:all .4s cubic-bezier(.34,1.56,.64,1);
    pointer-events:none;
}
#qs-toast.show { transform:translateY(0); opacity:1; }
#qs-toast.danger { background:rgba(239,68,68,.2); border:1px solid rgba(239,68,68,.4); color:#fca5a5; }
</style>
</head>
<body>

<?php include '../includes/admin_nav.php'; ?>

<div class="container main-content">

    <!-- HERO -->
    <div style="background:linear-gradient(135deg,#1a0a2e,#0d1b3e,#0a1628);border-radius:1.25rem;padding:2rem 2.25rem;margin-bottom:1.75rem;border:1px solid rgba(6,182,212,.2);box-shadow:0 0 40px rgba(6,182,212,.08);" class="animate-slideUp">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
            <div>
                <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem;">
                    <span style="padding:.25rem .75rem;background:rgba(6,182,212,.15);border:1px solid rgba(6,182,212,.35);border-radius:100px;font-size:.72rem;font-weight:700;color:#67e8f9;"><i class="fas fa-question-circle"></i> QUESTIONS DATABASE</span>
                    <span style="padding:.25rem .75rem;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);border-radius:100px;font-size:.72rem;font-weight:700;color:#6ee7b7;"><i class="fas fa-circle" style="font-size:.45rem;"></i> Live</span>
                </div>
                <h1 style="font-size:1.75rem;margin-bottom:.3rem;">Browse <span style="background:var(--grad-cyan);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Student Questions</span> 🧠</h1>
                <p style="color:var(--text-muted);font-size:.9rem;">View, search and moderate all questions submitted by students</p>
            </div>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <a href="categories.php" class="btn btn-cyan btn-sm"><i class="fas fa-tags"></i> Categories</a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="qs-stats">
        <div class="qs-stat purple animate-slideUp delay-1">
            <div class="qs-stat-icon">📚</div>
            <div class="qs-stat-val" data-target="<?php echo $total_q; ?>"><?php echo $total_q; ?></div>
            <div class="qs-stat-lbl">Total Questions</div>
        </div>
        <div class="qs-stat green animate-slideUp delay-2">
            <div class="qs-stat-icon">✅</div>
            <div class="qs-stat-val" data-target="<?php echo $answered_q; ?>"><?php echo $answered_q; ?></div>
            <div class="qs-stat-lbl">Answered</div>
        </div>
        <div class="qs-stat cyan animate-slideUp delay-3">
            <div class="qs-stat-icon">📅</div>
            <div class="qs-stat-val" data-target="<?php echo $week_q; ?>"><?php echo $week_q; ?></div>
            <div class="qs-stat-lbl">This Week</div>
        </div>
        <div class="qs-stat pink animate-slideUp delay-4">
            <div class="qs-stat-icon">🔥</div>
            <div class="qs-stat-val" data-target="<?php echo $today_q; ?>"><?php echo $today_q; ?></div>
            <div class="qs-stat-lbl">Today</div>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="card animate-slideUp" style="padding:1.5rem;">

        <!-- Toolbar -->
        <div class="qs-toolbar">
            <div class="qs-search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="qSearch" placeholder="Search questions, users…" autocomplete="off">
            </div>
            <select id="catFilter" class="qs-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo strtolower(htmlspecialchars($cat['name'])); ?>">
                    <?php echo htmlspecialchars($cat['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <div class="qs-tabs">
                <button class="qs-tab active" data-answered="all">All</button>
                <button class="qs-tab" data-answered="yes">Answered</button>
                <button class="qs-tab" data-answered="no">Unanswered</button>
            </div>
        </div>

        <!-- Table -->
        <div class="qs-table-wrap">
            <table class="qs-table" id="questionsTable">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Question</th>
                        <th>Student</th>
                        <th>Category</th>
                        <th>Subject</th>
                        <th>Answers</th>
                        <th>Posted</th>
                        <th>Actions</th>
                        <th style="width:36px;"></th>
                    </tr>
                </thead>
                <tbody id="questionsBody">
                <?php if (count($questions) > 0):
                    $colors = ['var(--grad-purple)','var(--grad-cyan)','var(--grad-green)','var(--grad-pink)','var(--grad-orange)','var(--grad-yellow)'];
                    foreach ($questions as $i => $q):
                        $color = $colors[$i % count($colors)];
                        $initial = strtoupper(substr($q['user_name'], 0, 1));
                        $ans = (int)$q['answer_count'];
                ?>
                    <!-- Main row -->
                    <tr class="q-row animate-slideUp"
                        style="animation-delay:<?php echo $i*0.035; ?>s;"
                        data-q="<?php echo strtolower(htmlspecialchars($q['question_text'])); ?>"
                        data-user="<?php echo strtolower(htmlspecialchars($q['user_name'])); ?>"
                        data-cat="<?php echo strtolower(htmlspecialchars($q['category_name'])); ?>"
                        data-answered="<?php echo $ans > 0 ? 'yes' : 'no'; ?>"
                        data-drawer="drawer-<?php echo $q['id']; ?>">
                        <td style="color:var(--text-muted);font-size:.8rem;"><?php echo $i+1; ?></td>
                        <td>
                            <div class="q-text-preview" title="Click to expand"
                                 onclick="toggleDrawer('drawer-<?php echo $q['id']; ?>', this)">
                                <?php echo htmlspecialchars(substr($q['question_text'], 0, 90)) . (strlen($q['question_text']) > 90 ? '…' : ''); ?>
                            </div>
                        </td>
                        <td>
                            <div class="user-chip">
                                <div class="user-chip-av" style="background:<?php echo $color; ?>;"><?php echo $initial; ?></div>
                                <?php echo htmlspecialchars($q['user_name']); ?>
                            </div>
                        </td>
                        <td><span class="cat-badge"><?php echo htmlspecialchars($q['category_name']); ?></span></td>
                        <td><span class="subj-badge"><?php echo htmlspecialchars($q['subject_name']); ?></span></td>
                        <td>
                            <span class="ans-badge <?php echo $ans === 0 ? 'none' : ''; ?>">
                                <i class="fas fa-<?php echo $ans > 0 ? 'comment-dots' : 'comment'; ?>"></i>
                                <?php echo $ans; ?>
                            </span>
                        </td>
                        <td style="color:var(--text-muted);font-size:.8rem;white-space:nowrap;">
                            <div><?php echo date('M j, Y', strtotime($q['created_at'])); ?></div>
                            <div style="font-size:.7rem;opacity:.6;"><?php echo date('g:i A', strtotime($q['created_at'])); ?></div>
                        </td>
                        <td>
                            <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                                <a href="../student/view_answer.php?id=<?php echo $q['id']; ?>" target="_blank" class="act-btn view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button class="act-btn delete" onclick="confirmDelete(<?php echo $q['id']; ?>,'<?php echo htmlspecialchars(addslashes(substr($q['question_text'],0,50))); ?>')">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </div>
                        </td>
                        <td>
                            <span class="expand-btn" id="chevron-<?php echo $q['id']; ?>"
                                  onclick="toggleDrawer('drawer-<?php echo $q['id']; ?>', null, this)">
                                <i class="fas fa-chevron-down"></i>
                            </span>
                        </td>
                    </tr>
                    <!-- Drawer row (full question text) -->
                    <tr class="q-drawer" id="drawer-<?php echo $q['id']; ?>"
                        data-cat="<?php echo strtolower(htmlspecialchars($q['category_name'])); ?>"
                        data-answered="<?php echo $ans > 0 ? 'yes' : 'no'; ?>">
                        <td colspan="9">
                            <div class="q-drawer-inner">
                                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;font-size:.78rem;color:var(--text-muted);">
                                    <i class="fas fa-quote-left" style="color:rgba(124,58,237,.5);"></i>
                                    Full Question &nbsp;·&nbsp;
                                    <span class="cat-badge" style="font-size:.7rem;"><?php echo htmlspecialchars($q['category_name']); ?></span>
                                    <span class="subj-badge" style="font-size:.7rem;"><?php echo htmlspecialchars($q['subject_name']); ?></span>
                                    <span style="margin-left:auto;opacity:.6;"><?php echo date('M j, Y g:i A', strtotime($q['created_at'])); ?></span>
                                </div>
                                <?php echo nl2br(htmlspecialchars($q['question_text'])); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9">
                        <div class="qs-empty">
                            <i class="fas fa-inbox"></i>
                            <p style="font-size:1.1rem;font-weight:600;color:#e2e8f0;">No questions yet</p>
                            <p>When students submit questions, they'll appear here.</p>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Row count -->
        <div style="margin-top:.85rem;font-size:.8rem;color:var(--text-muted);display:flex;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
            <span>Showing <span id="rowCount"><?php echo count($questions); ?></span> of <?php echo $total_q; ?> questions</span>
            <span style="color:rgba(255,255,255,.25);">Click a question row to expand full text</span>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="um-overlay" id="delOverlay">
    <div class="um-modal">
        <h3><i class="fas fa-exclamation-triangle"></i> Delete Question?</h3>
        <p id="delModalBody">This will permanently remove the question and all its answers.</p>
        <div class="um-modal-btns">
            <form method="POST" style="flex:1;">
                <input type="hidden" name="question_id" id="delQid">
                <button type="submit" name="delete_question" class="btn btn-danger btn-full"><i class="fas fa-trash-alt"></i> Delete</button>
            </form>
            <button class="btn btn-ghost" onclick="closeDelModal()" style="flex:1;">Cancel</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="qs-toast" class="<?php echo $toast_type; ?>">
    <i class="fas fa-trash-alt"></i>
    <span><?php echo htmlspecialchars($toast); ?></span>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// ── Counters ──
document.querySelectorAll('.qs-stat-val[data-target]').forEach(el => {
    const target = parseInt(el.dataset.target) || 0;
    if (!target) return;
    const dur = 900;
    const step = ts => {
        if (!step.t) step.t = ts;
        const p = Math.min((ts - step.t) / dur, 1);
        el.textContent = Math.floor(p * target);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});

// ── Toast ──
<?php if ($toast): ?>
const toastEl = document.getElementById('qs-toast');
setTimeout(() => toastEl.classList.add('show'), 200);
setTimeout(() => toastEl.classList.remove('show'), 3800);
<?php endif; ?>

// ── Expand Drawer ──
function toggleDrawer(drawerId, textEl, chevronEl) {
    const drawer  = document.getElementById(drawerId);
    const qid     = drawerId.split('-')[1];
    const chevron = chevronEl || document.getElementById('chevron-' + qid);
    const isOpen  = drawer.classList.toggle('open');
    if (chevron) chevron.classList.toggle('open', isOpen);
}

// ── Live Filter ──
const searchEl  = document.getElementById('qSearch');
const catFilter = document.getElementById('catFilter');
let answeredFilter = 'all';

function applyFilters() {
    const q   = searchEl.value.toLowerCase().trim();
    const cat = catFilter.value.toLowerCase();
    let visible = 0;

    document.querySelectorAll('.q-row').forEach(tr => {
        const text     = tr.dataset.q || '';
        const user     = tr.dataset.user || '';
        const rowCat   = tr.dataset.cat || '';
        const answered = tr.dataset.answered || '';
        const matchS   = !q   || text.includes(q) || user.includes(q);
        const matchC   = !cat || rowCat.includes(cat);
        const matchA   = answeredFilter === 'all' || answered === answeredFilter;
        const show     = matchS && matchC && matchA;
        tr.style.display = show ? '' : 'none';

        // also hide/show associated drawer
        const drawerId = tr.dataset.drawer;
        if (drawerId) {
            const d = document.getElementById(drawerId);
            if (d) d.style.display = show ? '' : 'none';
        }
        if (show) visible++;
    });
    document.getElementById('rowCount').textContent = visible;

    // no-results row
    let noRow = document.getElementById('noResults');
    const hasData = document.querySelectorAll('.q-row').length > 0;
    if (visible === 0 && hasData) {
        if (!noRow) {
            noRow = document.createElement('tr');
            noRow.id = 'noResults';
            noRow.innerHTML = `<td colspan="9"><div class="qs-empty"><i class="fas fa-search"></i><p>No questions match your filters.</p></div></td>`;
            document.getElementById('questionsBody').appendChild(noRow);
        }
        noRow.style.display = '';
    } else if (noRow) { noRow.style.display = 'none'; }
}
searchEl.addEventListener('input', applyFilters);
catFilter.addEventListener('change', applyFilters);

document.querySelectorAll('.qs-tab').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.qs-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        answeredFilter = btn.dataset.answered;
        applyFilters();
    });
});

// ── Delete Modal ──
function confirmDelete(qid, text) {
    document.getElementById('delQid').value = qid;
    document.getElementById('delModalBody').innerHTML =
        `Permanently delete: <strong>"${text}…"</strong>? This cannot be undone.`;
    document.getElementById('delOverlay').classList.add('show');
}
function closeDelModal() { document.getElementById('delOverlay').classList.remove('show'); }
document.getElementById('delOverlay').addEventListener('click', function(e){ if(e.target===this) closeDelModal(); });
document.addEventListener('keydown', e => { if(e.key==='Escape') closeDelModal(); });
</script>
</body>
</html>