<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();
if (!isAdmin()) { header("Location: ../student/dashboard.php"); exit(); }

$toast = '';
$toast_type = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)($_POST['user_id'] ?? 0);
    if (isset($_POST['block_user']) && $uid) {
        $conn->prepare("UPDATE users SET status='blocked' WHERE id=? AND role='user'")->execute([$uid]) ;
        $stmt = $conn->prepare("UPDATE users SET status='blocked' WHERE id=? AND role='user'");
        $stmt->bind_param("i", $uid); $stmt->execute();
        $toast = 'User blocked successfully.'; $toast_type = 'warning';
    } elseif (isset($_POST['unblock_user']) && $uid) {
        $stmt = $conn->prepare("UPDATE users SET status='active' WHERE id=? AND role='user'");
        $stmt->bind_param("i", $uid); $stmt->execute();
        $toast = 'User unblocked successfully.'; $toast_type = 'success';
    } elseif (isset($_POST['delete_user']) && $uid) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='user'");
        $stmt->bind_param("i", $uid); $stmt->execute();
        $toast = 'User deleted permanently.'; $toast_type = 'danger';
    }
}

// Fetch stats
function qcount($conn, $table, $where='') {
    $r = $conn->query("SELECT COUNT(*) c FROM $table" . ($where ? " WHERE $where" : ''));
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}
$total      = qcount($conn, 'users', "role='user'");
$active_cnt = qcount($conn, 'users', "role='user' AND status='active'");
$blocked_cnt= qcount($conn, 'users', "role='user' AND status='blocked'");
$new_today  = qcount($conn, 'users', "role='user' AND DATE(created_at)=CURDATE()");

// Fetch all users with per-user activity counts
$sql = "SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at,
        (SELECT COUNT(*) FROM questions WHERE user_id=u.id) AS q_count,
        (SELECT COUNT(*) FROM discussions WHERE user_id=u.id) AS d_count,
        (SELECT COUNT(*) FROM notes WHERE user_id=u.id) AS n_count
        FROM users u WHERE u.role='user' ORDER BY u.created_at DESC";
$res = $conn->query($sql);
$users = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Manage Users — Admin Panel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $cssPath = '../assets/css/style.css'; include '../includes/head.php'; ?>
<style>
/* ===== Page-scoped overrides ===== */
.um-hero {
    background: linear-gradient(135deg,#1a0a2e 0%,#0d1b3e 60%,#0a1628 100%);
    border-radius: 1.25rem;
    padding: 2rem 2.25rem;
    margin-bottom: 1.75rem;
    border: 1px solid rgba(124,58,237,.25);
    box-shadow: 0 0 40px rgba(124,58,237,.12);
}
.um-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.75rem; }
@media(max-width:768px){ .um-stats{grid-template-columns:repeat(2,1fr);} }
.um-stat {
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 1rem;
    padding: 1.25rem 1.5rem;
    display:flex; flex-direction:column; gap:.35rem;
    transition: transform .2s, box-shadow .2s;
}
.um-stat:hover { transform:translateY(-3px); box-shadow:0 8px 24px rgba(0,0,0,.3); }
.um-stat-icon { font-size:1.5rem; margin-bottom:.25rem; }
.um-stat-val  { font-size:2rem; font-weight:800; line-height:1; }
.um-stat-lbl  { font-size:.8rem; color:var(--text-muted); font-weight:500; }
.um-stat.purple .um-stat-val { background:var(--grad-purple);-webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.um-stat.cyan   .um-stat-val { background:var(--grad-cyan);  -webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.um-stat.green  .um-stat-val { background:var(--grad-green); -webkit-background-clip:text;-webkit-text-fill-color:transparent; }
.um-stat.pink   .um-stat-val { background:var(--grad-pink);  -webkit-background-clip:text;-webkit-text-fill-color:transparent; }

/* toolbar */
.um-toolbar { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1.25rem; }
.um-search-wrap { position:relative; flex:1; min-width:220px; }
.um-search-wrap i { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); color:var(--text-muted); pointer-events:none; }
#userSearch {
    width:100%; padding:.6rem 1rem .6rem 2.5rem;
    background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);
    border-radius:.75rem; color:#fff; font-size:.9rem; outline:none; transition:border-color .2s;
}
#userSearch:focus { border-color:rgba(124,58,237,.6); }
.um-tabs { display:flex; gap:.5rem; flex-wrap:wrap; }
.um-tab {
    padding:.45rem 1.1rem; border-radius:100px; font-size:.82rem; font-weight:600;
    cursor:pointer; border:1px solid rgba(255,255,255,.1);
    background:rgba(255,255,255,.04); color:var(--text-muted);
    transition:all .2s;
}
.um-tab:hover  { background:rgba(124,58,237,.15); color:#c4b5fd; border-color:rgba(124,58,237,.35); }
.um-tab.active { background:rgba(124,58,237,.25); color:#c4b5fd; border-color:rgba(124,58,237,.5); }

/* table */
.um-table-wrap { overflow-x:auto; border-radius:1rem; border:1px solid rgba(255,255,255,.07); }
.um-table { width:100%; border-collapse:collapse; }
.um-table thead th {
    padding:.85rem 1rem; text-align:left; font-size:.75rem; font-weight:700;
    text-transform:uppercase; letter-spacing:.06em; color:var(--text-muted);
    background:rgba(255,255,255,.03); border-bottom:1px solid rgba(255,255,255,.07);
    white-space:nowrap;
}
.um-table tbody tr {
    border-bottom:1px solid rgba(255,255,255,.04);
    transition:background .18s;
}
.um-table tbody tr:last-child { border-bottom:none; }
.um-table tbody tr:hover { background:rgba(255,255,255,.03); }
.um-table td { padding:.85rem 1rem; font-size:.875rem; vertical-align:middle; }

.user-avatar {
    width:38px; height:38px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-weight:800; font-size:.95rem; flex-shrink:0;
    background:var(--grad-purple); color:#fff;
    box-shadow:0 0 0 2px rgba(124,58,237,.35);
}
.user-name { font-weight:600; color:#e2e8f0; }
.user-email { font-size:.78rem; color:var(--text-muted); }

.badge-active  { padding:.25rem .7rem; border-radius:100px; font-size:.72rem; font-weight:700; background:rgba(16,185,129,.18); color:#6ee7b7; border:1px solid rgba(16,185,129,.3); }
.badge-blocked { padding:.25rem .7rem; border-radius:100px; font-size:.72rem; font-weight:700; background:rgba(239,68,68,.15); color:#fca5a5; border:1px solid rgba(239,68,68,.3); }

.mini-stat { display:flex; align-items:center; gap:.3rem; font-size:.78rem; color:var(--text-muted); }
.mini-stat i { font-size:.7rem; }

/* action buttons */
.act-btn {
    padding:.32rem .75rem; border-radius:.5rem; font-size:.78rem; font-weight:600;
    border:1px solid transparent; cursor:pointer; transition:all .18s; display:inline-flex; align-items:center; gap:.3rem;
}
.act-btn.block   { background:rgba(239,68,68,.1);  border-color:rgba(239,68,68,.25);  color:#fca5a5; }
.act-btn.block:hover   { background:rgba(239,68,68,.25); transform:translateY(-1px); }
.act-btn.unblock { background:rgba(16,185,129,.1); border-color:rgba(16,185,129,.25); color:#6ee7b7; }
.act-btn.unblock:hover { background:rgba(16,185,129,.25); transform:translateY(-1px); }
.act-btn.delete  { background:rgba(239,68,68,.08); border-color:rgba(239,68,68,.2);   color:#f87171; }
.act-btn.delete:hover  { background:rgba(239,68,68,.2);  transform:translateY(-1px); }

/* empty state */
.um-empty { text-align:center; padding:4rem 2rem; color:var(--text-muted); }
.um-empty i { font-size:3rem; display:block; margin-bottom:1rem; opacity:.35; }

/* toast */
#um-toast {
    position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999;
    padding:.85rem 1.5rem; border-radius:.875rem; font-weight:600; font-size:.9rem;
    display:flex; align-items:center; gap:.65rem;
    backdrop-filter:blur(12px); box-shadow:0 8px 32px rgba(0,0,0,.4);
    transform:translateY(100px); opacity:0; transition:all .4s cubic-bezier(.34,1.56,.64,1);
    pointer-events:none;
}
#um-toast.show { transform:translateY(0); opacity:1; }
#um-toast.success { background:rgba(16,185,129,.22); border:1px solid rgba(16,185,129,.4); color:#6ee7b7; }
#um-toast.warning { background:rgba(245,158,11,.2);  border:1px solid rgba(245,158,11,.4); color:#fcd34d; }
#um-toast.danger  { background:rgba(239,68,68,.2);   border:1px solid rgba(239,68,68,.4);  color:#fca5a5; }

/* confirm modal */
.um-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.65); z-index:9990; backdrop-filter:blur(4px); align-items:center; justify-content:center; }
.um-overlay.show { display:flex; }
.um-modal {
    background:#12082a; border:1px solid rgba(239,68,68,.3);
    border-radius:1.25rem; padding:2rem; max-width:400px; width:90%;
    box-shadow:0 0 60px rgba(239,68,68,.2); animation:modalIn .3s ease;
}
@keyframes modalIn { from{transform:scale(.85);opacity:0} to{transform:scale(1);opacity:1} }
.um-modal h3 { font-size:1.2rem; margin-bottom:.5rem; color:#f87171; }
.um-modal p  { color:var(--text-muted); margin-bottom:1.5rem; font-size:.9rem; }
.um-modal-btns { display:flex; gap:.75rem; }
</style>
</head>
<body>

<?php include '../includes/admin_nav.php'; ?>

<div class="container main-content">

    <!-- HERO -->
    <div class="um-hero animate-slideUp">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
            <div>
                <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem;">
                    <span style="padding:.25rem .75rem;background:rgba(124,58,237,.2);border:1px solid rgba(124,58,237,.4);border-radius:100px;font-size:.72rem;font-weight:700;color:#c4b5fd;"><i class="fas fa-users"></i> USER MANAGEMENT</span>
                    <span style="padding:.25rem .75rem;background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.3);border-radius:100px;font-size:.72rem;font-weight:700;color:#6ee7b7;"><i class="fas fa-circle" style="font-size:.5rem;"></i> Live</span>
                </div>
                <h1 style="font-size:1.75rem;margin-bottom:.3rem;">Manage <span style="background:var(--grad-purple);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Students</span> 🎓</h1>
                <p style="color:var(--text-muted);font-size:.9rem;">View, block, unblock & delete registered student accounts</p>
            </div>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <a href="analytics.php" class="btn btn-cyan btn-sm"><i class="fas fa-chart-bar"></i> Analytics</a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="um-stats">
        <div class="um-stat purple animate-slideUp delay-1">
            <div class="um-stat-icon" style="color:#c4b5fd;">👥</div>
            <div class="um-stat-val" data-target="<?php echo $total; ?>"><?php echo $total; ?></div>
            <div class="um-stat-lbl">Total Students</div>
        </div>
        <div class="um-stat green animate-slideUp delay-2">
            <div class="um-stat-icon" style="color:#6ee7b7;">✅</div>
            <div class="um-stat-val" data-target="<?php echo $active_cnt; ?>"><?php echo $active_cnt; ?></div>
            <div class="um-stat-lbl">Active Accounts</div>
        </div>
        <div class="um-stat pink animate-slideUp delay-3">
            <div class="um-stat-icon" style="color:#fca5a5;">🚫</div>
            <div class="um-stat-val" data-target="<?php echo $blocked_cnt; ?>"><?php echo $blocked_cnt; ?></div>
            <div class="um-stat-lbl">Blocked Accounts</div>
        </div>
        <div class="um-stat cyan animate-slideUp delay-4">
            <div class="um-stat-icon" style="color:#67e8f9;">🆕</div>
            <div class="um-stat-val" data-target="<?php echo $new_today; ?>"><?php echo $new_today; ?></div>
            <div class="um-stat-lbl">Joined Today</div>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="card animate-slideUp" style="padding:1.5rem;">

        <!-- Toolbar -->
        <div class="um-toolbar">
            <div class="um-search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="userSearch" placeholder="Search by name, email or phone…" autocomplete="off">
            </div>
            <div class="um-tabs">
                <button class="um-tab active" data-filter="all">All <span class="badge badge-purple" style="margin-left:.35rem;"><?php echo $total; ?></span></button>
                <button class="um-tab" data-filter="active">Active <span class="badge badge-green" style="margin-left:.35rem;"><?php echo $active_cnt; ?></span></button>
                <button class="um-tab" data-filter="blocked">Blocked <span class="badge badge-red" style="margin-left:.35rem;"><?php echo $blocked_cnt; ?></span></button>
            </div>
        </div>

        <!-- Table -->
        <div class="um-table-wrap">
            <table class="um-table" id="usersTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Phone</th>
                        <th>Activity</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="usersBody">
                <?php if (count($users) > 0): ?>
                    <?php
                    $colors = ['var(--grad-purple)','var(--grad-cyan)','var(--grad-green)','var(--grad-pink)','var(--grad-orange)','var(--grad-yellow)'];
                    foreach ($users as $i => $u):
                        $color = $colors[$i % count($colors)];
                        $initials = strtoupper(substr($u['name'],0,1));
                    ?>
                    <tr data-status="<?php echo htmlspecialchars($u['status']); ?>"
                        data-name="<?php echo strtolower(htmlspecialchars($u['name'])); ?>"
                        data-email="<?php echo strtolower(htmlspecialchars($u['email'])); ?>"
                        data-phone="<?php echo strtolower(htmlspecialchars($u['phone'] ?? '')); ?>"
                        class="animate-slideUp" style="animation-delay:<?php echo $i*0.04; ?>s;">
                        <td style="color:var(--text-muted);font-size:.8rem;"><?php echo $i+1; ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <div class="user-avatar" style="background:<?php echo $color; ?>;"><?php echo $initials; ?></div>
                                <div>
                                    <div class="user-name"><?php echo htmlspecialchars($u['name']); ?></div>
                                    <div class="user-email"><?php echo htmlspecialchars($u['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td style="color:var(--text-muted);"><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:.25rem;">
                                <div class="mini-stat"><i class="fas fa-question-circle" style="color:#c4b5fd;"></i> <?php echo (int)$u['q_count']; ?> Q&amp;A</div>
                                <div class="mini-stat"><i class="fas fa-comments" style="color:#67e8f9;"></i> <?php echo (int)$u['d_count']; ?> Posts</div>
                                <div class="mini-stat"><i class="fas fa-sticky-note" style="color:#6ee7b7;"></i> <?php echo (int)$u['n_count']; ?> Notes</div>
                            </div>
                        </td>
                        <td>
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="badge-active"><i class="fas fa-circle" style="font-size:.5rem;"></i> Active</span>
                            <?php else: ?>
                                <span class="badge-blocked"><i class="fas fa-ban" style="font-size:.65rem;"></i> Blocked</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:var(--text-muted);font-size:.8rem;white-space:nowrap;">
                            <div><?php echo date('M j, Y', strtotime($u['created_at'])); ?></div>
                            <div style="font-size:.72rem;opacity:.6;"><?php echo date('g:i A', strtotime($u['created_at'])); ?></div>
                        </td>
                        <td>
                            <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                                <?php if ($u['status'] === 'active'): ?>
                                    <button class="act-btn block" onclick="confirmAction('block',<?php echo $u['id']; ?>,'<?php echo htmlspecialchars(addslashes($u['name'])); ?>')">
                                        <i class="fas fa-ban"></i> Block
                                    </button>
                                <?php else: ?>
                                    <button class="act-btn unblock" onclick="confirmAction('unblock',<?php echo $u['id']; ?>,'<?php echo htmlspecialchars(addslashes($u['name'])); ?>')">
                                        <i class="fas fa-check-circle"></i> Unblock
                                    </button>
                                <?php endif; ?>
                                <button class="act-btn delete" onclick="confirmAction('delete',<?php echo $u['id']; ?>,'<?php echo htmlspecialchars(addslashes($u['name'])); ?>')">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr id="noUsers"><td colspan="7">
                        <div class="um-empty">
                            <i class="fas fa-user-slash"></i>
                            <p style="font-size:1.1rem;font-weight:600;color:#e2e8f0;">No students found</p>
                            <p>When students register, they'll appear here.</p>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Result count -->
        <div style="margin-top:.85rem;font-size:.8rem;color:var(--text-muted);text-align:right;">
            Showing <span id="rowCount"><?php echo count($users); ?></span> of <?php echo $total; ?> students
        </div>
    </div>
</div>

<!-- Confirm Modal -->
<div class="um-overlay" id="confirmOverlay">
    <div class="um-modal">
        <h3 id="modalTitle">Confirm Action</h3>
        <p id="modalBody">Are you sure?</p>
        <div class="um-modal-btns">
            <form method="POST" id="actionForm" style="flex:1;">
                <input type="hidden" name="user_id" id="actionUserId">
                <input type="hidden" name="" id="actionField">
                <button type="submit" class="btn btn-danger btn-full" id="confirmBtn">Confirm</button>
            </form>
            <button class="btn btn-ghost" onclick="closeModal()" style="flex:1;">Cancel</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="um-toast" class="<?php echo $toast_type; ?>">
    <i class="fas <?php echo $toast_type==='danger' ? 'fa-exclamation-circle' : ($toast_type==='warning' ? 'fa-ban' : 'fa-check-circle'); ?>"></i>
    <span id="toastMsg"><?php echo htmlspecialchars($toast); ?></span>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// ── Animate stat counters ──
document.querySelectorAll('.um-stat-val[data-target]').forEach(el => {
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
const toastEl = document.getElementById('um-toast');
<?php if ($toast): ?>
setTimeout(() => toastEl.classList.add('show'), 200);
setTimeout(() => toastEl.classList.remove('show'), 3800);
<?php endif; ?>

// ── Live Search ──
const searchInput = document.getElementById('userSearch');
let activeFilter  = 'all';

function filterRows() {
    const q = searchInput.value.toLowerCase().trim();
    let visible = 0;
    document.querySelectorAll('#usersBody tr[data-status]').forEach(tr => {
        const name  = tr.dataset.name  || '';
        const email = tr.dataset.email || '';
        const phone = tr.dataset.phone || '';
        const status= tr.dataset.status|| '';
        const matchSearch = !q || name.includes(q) || email.includes(q) || phone.includes(q);
        const matchFilter = activeFilter === 'all' || status === activeFilter;
        const show = matchSearch && matchFilter;
        tr.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('rowCount').textContent = visible;

    // empty state
    let noRow = document.getElementById('noResults');
    if (visible === 0 && document.querySelectorAll('#usersBody tr[data-status]').length > 0) {
        if (!noRow) {
            noRow = document.createElement('tr');
            noRow.id = 'noResults';
            noRow.innerHTML = `<td colspan="7"><div class="um-empty"><i class="fas fa-search"></i><p>No students match your search.</p></div></td>`;
            document.getElementById('usersBody').appendChild(noRow);
        }
        noRow.style.display = '';
    } else if (noRow) {
        noRow.style.display = 'none';
    }
}
searchInput.addEventListener('input', filterRows);

// ── Filter Tabs ──
document.querySelectorAll('.um-tab').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.um-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeFilter = btn.dataset.filter;
        filterRows();
    });
});

// ── Confirm Modal ──
function confirmAction(action, uid, name) {
    const overlay  = document.getElementById('confirmOverlay');
    const title    = document.getElementById('modalTitle');
    const body     = document.getElementById('modalBody');
    const uidInput = document.getElementById('actionUserId');
    const fieldInput = document.getElementById('actionField');
    const confirmBtn = document.getElementById('confirmBtn');

    const cfg = {
        block:   { title:'Block User?',   text:`Block <strong>${name}</strong>? They won't be able to log in.`,   field:'block_user',   cls:'btn-danger' },
        unblock: { title:'Unblock User?', text:`Restore access for <strong>${name}</strong>?`,                     field:'unblock_user', cls:'btn-success' },
        delete:  { title:'Delete User?',  text:`Permanently delete <strong>${name}</strong> and all their data?`,  field:'delete_user',  cls:'btn-danger' },
    };
    const c = cfg[action];
    title.textContent   = c.title;
    body.innerHTML      = c.text;
    confirmBtn.className= 'btn ' + c.cls + ' btn-full';
    uidInput.value      = uid;

    // swap hidden field name
    fieldInput.name     = c.field;

    overlay.classList.add('show');
}
function closeModal() {
    document.getElementById('confirmOverlay').classList.remove('show');
}
document.getElementById('confirmOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>