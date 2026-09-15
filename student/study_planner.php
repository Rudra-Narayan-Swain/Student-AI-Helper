<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$user_id = $_SESSION['user_id'];

// Auto-create tables
$conn->query("CREATE TABLE IF NOT EXISTS study_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    exam_date DATE NOT NULL,
    daily_hours INT DEFAULT 2,
    status ENUM('active','completed','paused') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id)
)");
$conn->query("CREATE TABLE IF NOT EXISTS study_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    scheduled_date DATE NOT NULL,
    start_time TIME DEFAULT '09:00:00',
    duration_minutes INT DEFAULT 60,
    status ENUM('pending','completed','skipped') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_plan (plan_id),
    INDEX idx_user_date (user_id, scheduled_date)
)");

// Fetch plans
$plans_res = $conn->prepare("SELECT sp.*, c.name as category_name,
    (SELECT COUNT(*) FROM study_sessions WHERE plan_id=sp.id) as total_sessions,
    (SELECT COUNT(*) FROM study_sessions WHERE plan_id=sp.id AND status='completed') as done_sessions
    FROM study_plans sp LEFT JOIN categories c ON sp.category_id=c.id
    WHERE sp.user_id=? ORDER BY sp.exam_date ASC");
$plans_res->bind_param("i", $user_id);
$plans_res->execute();
$plans = $plans_res->get_result()->fetch_all(MYSQLI_ASSOC);

// Today's sessions
$today = date('Y-m-d');
$tod_res = $conn->prepare("SELECT ss.*, sp.title as plan_title FROM study_sessions ss JOIN study_plans sp ON ss.plan_id=sp.id WHERE ss.user_id=? AND ss.scheduled_date=? ORDER BY ss.start_time");
$tod_res->bind_param("is",$user_id,$today);
$tod_res->execute();
$today_sessions = $tod_res->get_result()->fetch_all(MYSQLI_ASSOC);

// Week sessions (Mon–Sun)
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end   = date('Y-m-d', strtotime('sunday this week'));
$wk_res = $conn->prepare("SELECT ss.*, sp.title as plan_title, sp.id as plan_id FROM study_sessions ss JOIN study_plans sp ON ss.plan_id=sp.id WHERE ss.user_id=? AND ss.scheduled_date BETWEEN ? AND ? ORDER BY ss.scheduled_date, ss.start_time");
$wk_res->bind_param("iss",$user_id,$week_start,$week_end);
$wk_res->execute();
$week_sessions_raw = $wk_res->get_result()->fetch_all(MYSQLI_ASSOC);

// Organise by date
$week_sessions = [];
for ($d=0; $d<7; $d++) {
    $dk = date('Y-m-d', strtotime($week_start." +$d days"));
    $week_sessions[$dk] = [];
}
foreach ($week_sessions_raw as $s) $week_sessions[$s['scheduled_date']][] = $s;

// Stats
$total_done  = array_sum(array_column($plans,'done_sessions'));
$total_sess  = array_sum(array_column($plans,'total_sessions'));
$total_hours = round(array_sum(array_column($week_sessions_raw,'duration_minutes')) / 60, 1);
$categories  = getCategories();

$pageTitle = 'Study Planner — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include '../includes/head.php'; ?>
<style>
/* ─── Planner Extra Styles ─── */
.week-grid { display: grid; grid-template-columns: repeat(7,1fr); gap: 0.5rem; }
.day-col { background: var(--glass-bg); border: 1px solid var(--border); border-radius: var(--radius-md); overflow: hidden; min-height: 200px; }
.day-col.today { border-color: var(--neon-purple); box-shadow: 0 0 16px rgba(124,58,237,0.25); }
.day-head { padding: 0.5rem 0.6rem; border-bottom: 1px solid var(--border); text-align: center; font-size: 0.75rem; font-weight: 700; }
.day-col.today .day-head { background: rgba(124,58,237,0.15); color: var(--neon-purple-lt); }
.session-pill {
    margin: 0.35rem 0.4rem; padding: 0.4rem 0.6rem;
    border-radius: 8px; font-size: 0.72rem; font-weight: 600;
    cursor: pointer; position: relative; overflow: hidden;
    transition: transform 0.2s, opacity 0.2s;
    border-left: 3px solid var(--neon-purple);
    background: rgba(124,58,237,0.1);
    color: var(--neon-purple-lt);
}
.session-pill.done   { background: rgba(16,185,129,0.1); border-color: var(--neon-green); color: #6ee7b7; text-decoration: line-through; opacity: 0.7; }
.session-pill.skipped{ background: rgba(100,116,139,0.1); border-color: #475569; color: var(--text-muted); text-decoration: line-through; opacity: 0.5; }
.session-pill:hover  { transform: translateY(-2px); }
.session-pill .pill-time { font-size: 0.65rem; opacity: 0.75; }

/* Plans list */
.plan-row {
    display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem;
    border-radius: var(--radius-md); border: 1px solid var(--border);
    background: var(--glass-bg); transition: all 0.2s;
    cursor: pointer; margin-bottom: 0.6rem;
}
.plan-row:hover { border-color: var(--border-accent); background: rgba(124,58,237,0.06); }
.plan-row.selected { border-color: var(--neon-purple); background: rgba(124,58,237,0.12); box-shadow: 0 0 20px rgba(124,58,237,0.15); }
.plan-dot { width:14px; height:14px; border-radius:50%; flex-shrink:0; }

/* Pomodoro Timer */
.timer-ring { position: relative; display: inline-block; }
.timer-ring svg { transform: rotate(-90deg); }
.timer-ring .ring-bg { stroke: rgba(255,255,255,0.08); }
.timer-ring .ring-prog { stroke: url(#timerGrad); stroke-linecap: round; transition: stroke-dashoffset 1s linear; }
.timer-text { position: absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.timer-digits { font-size: 2.5rem; font-weight: 900; font-variant-numeric: tabular-nums; color: var(--text-primary); line-height:1; }
.timer-label  { font-size: 0.7rem; font-weight: 700; color: var(--text-muted); letter-spacing:0.1em; text-transform:uppercase; margin-top:0.25rem; }

/* Confetti */
@keyframes confettiFall { 0%{transform:translateY(-100px) rotate(0)} 100%{transform:translateY(120vh) rotate(720deg)} }
.confetti-piece { position:fixed; width:10px; height:10px; border-radius:2px; pointer-events:none; z-index:9999; animation: confettiFall 1.8s linear forwards; }

/* Drag n drop session */
.droppable { border: 2px dashed transparent; transition: border 0.2s; }
.droppable.drag-over { border-color: var(--neon-purple); background: rgba(124,58,237,0.07); }

/* Today row */
.today-session {
    display:flex; align-items:center; gap:0.75rem; padding:0.85rem 1rem;
    border: 1px solid var(--border); border-radius: var(--radius-md);
    margin-bottom: 0.5rem; transition: all 0.2s; position:relative; overflow:hidden;
}
.today-session::before { content:''; position:absolute; left:0; top:0; bottom:0; width:3px; background: var(--ts-color, var(--grad-purple)); }
.today-session.done { opacity:0.55; }
.today-session .ts-check { width:28px; height:28px; border-radius:50%; border:2px solid var(--border); display:flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0; transition:all 0.2s; }
.today-session.done .ts-check { background:var(--neon-green); border-color:var(--neon-green); color:#fff; }

/* Responsive week grid */
@media(max-width:900px){
    .week-grid { grid-template-columns: repeat(7,minmax(90px,1fr)); overflow-x:auto; }
}
@media(max-width:600px){
    .week-grid { grid-template-columns: repeat(7,100px); overflow-x:auto; display:flex; }
    .day-col { flex: 0 0 100px; }
}
</style>
</head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Study Planner</div>
            <h1>📅 Study <span>Planner</span></h1>
        </div>
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
            <button class="btn btn-ghost btn-sm" id="weekNavPrev" title="Previous Week"><i class="fas fa-chevron-left"></i></button>
            <button class="btn btn-ghost btn-sm" id="weekNavToday">Today</button>
            <button class="btn btn-ghost btn-sm" id="weekNavNext" title="Next Week"><i class="fas fa-chevron-right"></i></button>
            <button class="btn btn-primary" id="openCreatePlan"><i class="fas fa-plus"></i> New Plan</button>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="grid-4 mb-4">
        <div class="stat-card stat-purple animate-slideUp delay-1">
            <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
            <div class="stat-value"><?php echo count($plans); ?></div>
            <div class="stat-label">Active Plans</div>
        </div>
        <div class="stat-card stat-green animate-slideUp delay-2">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?php echo $total_done; ?></div>
            <div class="stat-label">Sessions Completed</div>
        </div>
        <div class="stat-card stat-cyan animate-slideUp delay-3">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-value"><?php echo $total_hours; ?></div>
            <div class="stat-label">Hours This Week</div>
        </div>
        <div class="stat-card stat-orange animate-slideUp delay-4">
            <div class="stat-icon"><i class="fas fa-fire"></i></div>
            <div class="stat-value"><?php echo count($today_sessions); ?></div>
            <div class="stat-label">Sessions Today</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 310px;gap:2rem;">

        <!-- ═══ LEFT — Calendar + Plans ═══ -->
        <div>

            <!-- Weekly Calendar -->
            <div class="card mb-3 animate-slideUp">
                <div class="card-header">
                    <div>
                        <h3><i class="fas fa-calendar-week" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Week of <span id="weekLabel"><?php echo date('M j', strtotime($week_start)); ?></span></h3>
                        <div style="font-size:0.8rem;color:var(--text-muted);" id="weekRange"><?php echo date('M j', strtotime($week_start)); ?> – <?php echo date('M j, Y', strtotime($week_end)); ?></div>
                    </div>
                    <button class="btn btn-primary btn-sm" id="openAddSession"><i class="fas fa-plus"></i> Add Session</button>
                </div>
                <div class="card-body" style="overflow-x:auto;padding:1rem;">
                    <div class="week-grid" id="weekGrid">
                        <?php
                        $days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
                        for ($d=0; $d<7; $d++):
                            $dk   = date('Y-m-d', strtotime($week_start." +$d days"));
                            $num  = date('j', strtotime($dk));
                            $isToday = ($dk === $today);
                        ?>
                        <div class="day-col droppable <?php echo $isToday ? 'today' : ''; ?>" data-date="<?php echo $dk; ?>">
                            <div class="day-head">
                                <div style="color:<?php echo $isToday?'var(--neon-purple-lt)':'var(--text-muted)'; ?>;"><?php echo $days[$d]; ?></div>
                                <div style="font-size:1rem;color:var(--text-primary);font-weight:800;"><?php echo $num; ?></div>
                            </div>
                            <?php foreach ($week_sessions[$dk] as $s):
                                $doneClass = $s['status']==='completed' ? 'done' : ($s['status']==='skipped'?'skipped':'');
                                $hm = substr($s['start_time'],0,5);
                            ?>
                            <div class="session-pill <?php echo $doneClass; ?>"
                                 data-id="<?php echo $s['id']; ?>"
                                 data-status="<?php echo $s['status']; ?>"
                                 onclick="pillClick(<?php echo $s['id']; ?>,'<?php echo $s['status']; ?>','<?php echo addslashes($s['subject']); ?>')">
                                <div class="pill-time"><?php echo $hm; ?></div>
                                <?php echo htmlspecialchars($s['subject']); ?>
                            </div>
                            <?php endforeach; ?>
                            <div style="padding:0.4rem;text-align:center;">
                                <button class="btn btn-ghost btn-sm" style="width:100%;font-size:0.7rem;opacity:0.5;padding:0.25rem;" onclick="quickAddSession('<?php echo $dk; ?>')">+ add</button>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- Study Plans List -->
            <div class="card animate-slideUp delay-1">
                <div class="card-header">
                    <h3><i class="fas fa-list-alt" style="color:var(--neon-cyan-lt);margin-right:0.5rem;"></i>My Plans</h3>
                    <span class="badge badge-purple"><?php echo count($plans); ?></span>
                </div>
                <div class="card-body" id="plansList">
                    <?php if (empty($plans)): ?>
                    <div class="empty-state" id="emptyPlans">
                        <i class="fas fa-calendar-alt" style="color:var(--neon-orange);opacity:0.4;"></i>
                        <p>No plans yet. Create one to get started!</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($plans as $pl):
                        $pct = $pl['total_sessions']>0 ? round(($pl['done_sessions']/$pl['total_sessions'])*100) : 0;
                        $daysLeft = max(0, (int)((strtotime($pl['exam_date'])-time())/86400));
                        $urgency  = $daysLeft <= 7 ? 'var(--neon-pink)' : ($daysLeft<=14?'var(--neon-yellow)':'#6ee7b7');
                        $statusColors = ['active'=>'var(--neon-green)','paused'=>'var(--neon-yellow)','completed'=>'var(--text-muted)'];
                        $sc = $statusColors[$pl['status']];
                    ?>
                    <div class="plan-row" data-plan-id="<?php echo $pl['id']; ?>" onclick="selectPlan(this,<?php echo $pl['id']; ?>)">
                        <div class="plan-dot" style="background:<?php echo $sc; ?>;box-shadow:0 0 8px <?php echo $sc; ?>;"></div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:0.9375rem;color:var(--text-primary);"><?php echo htmlspecialchars($pl['title']); ?></div>
                            <div style="font-size:0.8rem;color:var(--text-muted);">
                                <?php echo $pl['category_name'] ? htmlspecialchars($pl['category_name']).' &bull; ' : ''; ?>
                                Exam: <?php echo date('M j, Y',strtotime($pl['exam_date'])); ?>
                            </div>
                            <div class="progress" style="height:5px;margin-top:0.4rem;">
                                <div class="progress-bar" style="width:<?php echo $pct; ?>%;"></div>
                            </div>
                            <div style="font-size:0.7rem;color:var(--text-muted);margin-top:0.2rem;"><?php echo $pl['done_sessions']; ?>/<?php echo $pl['total_sessions']; ?> sessions &bull; <?php echo $pct; ?>% done</div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="font-size:1rem;font-weight:800;color:<?php echo $urgency; ?>"><?php echo $daysLeft; ?>d</div>
                            <div style="font-size:0.7rem;color:var(--text-muted);">left</div>
                            <button class="btn btn-ghost btn-sm" style="margin-top:0.4rem;padding:0.25rem 0.5rem;" onclick="event.stopPropagation();deletePlan(<?php echo $pl['id']; ?>,'<?php echo addslashes($pl['title']); ?>')"><i class="fas fa-trash" style="color:var(--neon-pink);"></i></button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ RIGHT PANEL ═══ -->
        <div>
            <!-- Today's Sessions -->
            <div class="card mb-3 animate-slideIn">
                <div class="card-header">
                    <h3><i class="fas fa-sun" style="color:var(--neon-yellow);margin-right:0.5rem;"></i>Today</h3>
                    <span class="badge badge-orange" style="background:rgba(245,158,11,0.2);color:#fcd34d;"><?php echo date('M j'); ?></span>
                </div>
                <div id="todayList" style="padding:0.5rem;">
                    <?php if (empty($today_sessions)): ?>
                    <div class="empty-state" style="padding:2rem 1rem;font-size:0.875rem;">
                        <i class="fas fa-coffee" style="color:var(--neon-yellow);opacity:0.4;font-size:2rem;"></i>
                        <p>No sessions today. Add one!</p>
                    </div>
                    <?php else: ?>
                    <?php
                    $tsColors = ['var(--grad-purple)','var(--grad-cyan)','var(--grad-green)','var(--grad-orange)','var(--grad-pink)'];
                    foreach ($today_sessions as $ti => $ts):
                        $tsColor = $tsColors[$ti % count($tsColors)];
                        $hm = substr($ts['start_time'],0,5);
                        $dur = $ts['duration_minutes'] < 60 ? $ts['duration_minutes'].'m' : floor($ts['duration_minutes']/60).'h '.($ts['duration_minutes']%60?($ts['duration_minutes']%60).'m':'');
                    ?>
                    <div class="today-session <?php echo $ts['status']==='completed'?'done':''; ?>" style="--ts-color:<?php echo $tsColor; ?>;" data-sid="<?php echo $ts['id']; ?>">
                        <div class="ts-check" onclick="toggleToday(<?php echo $ts['id']; ?>,this)" title="Mark done">
                            <?php if ($ts['status']==='completed'): ?><i class="fas fa-check" style="font-size:0.75rem;"></i><?php endif; ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:0.875rem;color:var(--text-primary);"><?php echo htmlspecialchars($ts['subject']); ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo $hm; ?> &bull; <?php echo $dur; ?> &bull; <?php echo htmlspecialchars($ts['plan_title']); ?></div>
                        </div>
                        <button class="btn btn-ghost btn-sm btn-icon" style="font-size:0.7rem;" onclick="startPomodoro('<?php echo addslashes($ts['subject']); ?>',<?php echo $ts['duration_minutes']; ?>)" title="Start timer">
                            <i class="fas fa-play" style="color:var(--neon-green);"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pomodoro Timer -->
            <div class="card mb-3 animate-slideIn delay-1">
                <div class="card-header">
                    <h3><i class="fas fa-stopwatch" style="color:var(--neon-pink-lt);margin-right:0.5rem;"></i>Focus Timer</h3>
                    <span class="badge badge-pink" id="timerMode">25 min</span>
                </div>
                <div class="card-body text-center">
                    <div id="timerSubject" style="font-size:0.875rem;color:var(--text-muted);margin-bottom:1rem;min-height:1.2rem;">Click ▶ on a session to load</div>
                    <div class="timer-ring" style="margin:0 auto 1rem;">
                        <svg width="160" height="160" viewBox="0 0 160 160">
                            <defs>
                                <linearGradient id="timerGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color:#7c3aed"/>
                                    <stop offset="100%" style="stop-color:#06b6d4"/>
                                </linearGradient>
                            </defs>
                            <circle class="ring-bg" cx="80" cy="80" r="68" fill="none" stroke-width="8"/>
                            <circle class="ring-prog" id="timerRing" cx="80" cy="80" r="68" fill="none" stroke-width="8"
                                stroke-dasharray="427" stroke-dashoffset="0"/>
                        </svg>
                        <div class="timer-text">
                            <div class="timer-digits" id="timerDisplay">25:00</div>
                            <div class="timer-label" id="timerPhase">Focus</div>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:center;gap:0.75rem;margin-bottom:1rem;">
                        <button class="btn btn-primary" id="timerStartBtn" onclick="timerControl('start')"><i class="fas fa-play"></i> Start</button>
                        <button class="btn btn-ghost" onclick="timerControl('pause')"><i class="fas fa-pause"></i></button>
                        <button class="btn btn-ghost" onclick="timerControl('reset')"><i class="fas fa-redo"></i></button>
                    </div>
                    <div style="display:flex;gap:0.5rem;justify-content:center;flex-wrap:wrap;">
                        <?php foreach ([['25','Focus'],['5','Short Break'],['15','Long Break'],['45','Deep Work'],['60','Full Hour']] as $pt): ?>
                        <button class="btn btn-ghost btn-sm" onclick="setTimerPreset(<?php echo $pt[0]; ?>,'<?php echo $pt[1]; ?>')" style="font-size:0.75rem;"><?php echo $pt[0]; ?>m</button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Upcoming Exams -->
            <div class="card animate-slideIn delay-2">
                <div class="card-header">
                    <h3><i class="fas fa-graduation-cap" style="color:var(--neon-cyan-lt);margin-right:0.5rem;"></i>Upcoming Exams</h3>
                </div>
                <div style="padding:0.75rem;">
                    <?php
                    $upcoming = array_filter($plans, fn($p) => strtotime($p['exam_date']) >= time());
                    usort($upcoming, fn($a,$b) => strtotime($a['exam_date']) - strtotime($b['exam_date']));
                    foreach (array_slice($upcoming,0,4) as $up):
                        $dl = max(0,(int)((strtotime($up['exam_date'])-time())/86400));
                        $col = $dl<=7?'var(--neon-pink)':($dl<=14?'var(--neon-yellow)':'#6ee7b7');
                    ?>
                    <div style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 0.5rem;border-bottom:1px solid var(--border);">
                        <div style="width:44px;height:44px;border-radius:10px;background:rgba(124,58,237,0.12);display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;">
                            <div style="font-size:0.65rem;color:var(--text-muted);line-height:1;"><?php echo date('M',strtotime($up['exam_date'])); ?></div>
                            <div style="font-size:1.1rem;font-weight:800;color:var(--text-primary);line-height:1;"><?php echo date('j',strtotime($up['exam_date'])); ?></div>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:0.875rem;font-weight:700;color:var(--text-primary);"><?php echo htmlspecialchars($up['title']); ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo $up['category_name'] ?? 'General'; ?></div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:1rem;font-weight:800;color:<?php echo $col; ?>;"><?php echo $dl; ?>d</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($upcoming)): ?>
                    <div class="empty-state" style="padding:1.5rem;">
                        <i class="fas fa-check-circle" style="color:var(--neon-green);opacity:0.4;font-size:1.5rem;"></i>
                        <p style="font-size:0.875rem;">No upcoming exams</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div><!-- grid end -->
</div><!-- container end -->

<!-- ══════════════════ MODALS ══════════════════ -->

<!-- Create Plan Modal -->
<div class="modal-overlay" id="planModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-magic" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Create Study Plan</h3>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="closeMod('planModal')"><i class="fas fa-times"></i></button>
        </div>
        <form id="planForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-bookmark"></i>Plan Title *</label>
                    <div class="form-control-icon">
                        <i class="fas fa-bookmark form-icon"></i>
                        <input type="text" name="title" class="form-control" placeholder='e.g. "NEET 2025 Preparation"' required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-align-left"></i>Description (optional)</label>
                    <textarea name="description" class="form-control" placeholder="Goals, topics to cover..." style="min-height:70px;"></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-tags"></i>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-sun"></i>Daily Goal (hrs)</label>
                        <select name="daily_hours" class="form-control">
                            <?php for($h=1;$h<=10;$h++): ?><option value="<?php echo $h; ?>" <?php echo $h==2?'selected':''; ?>><?php echo $h; ?> hr<?php echo $h>1?'s':''; ?></option><?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-calendar"></i>Exam / Target Date *</label>
                    <input type="date" name="exam_date" class="form-control" min="<?php echo date('Y-m-d',strtotime('+1 day')); ?>" required>
                </div>
                <div id="planError" class="alert-error" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeMod('planModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="planSubmitBtn"><i class="fas fa-magic"></i> Create Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Session Modal -->
<div class="modal-overlay" id="sessionModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--neon-cyan-lt);margin-right:0.5rem;"></i>Add Study Session</h3>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="closeMod('sessionModal')"><i class="fas fa-times"></i></button>
        </div>
        <form id="sessionForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-list-alt"></i>Plan *</label>
                    <select name="plan_id" class="form-control" required id="sessionPlanSelect">
                        <option value="">Select plan...</option>
                        <?php foreach ($plans as $pl): ?>
                        <option value="<?php echo $pl['id']; ?>"><?php echo htmlspecialchars($pl['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-book-open"></i>Subject / Topic *</label>
                    <div class="form-control-icon">
                        <i class="fas fa-book-open form-icon"></i>
                        <input type="text" name="subject" class="form-control" placeholder='e.g. "Organic Chemistry – Reaction Mechanisms"' required>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-calendar-day"></i>Date *</label>
                        <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required id="sessionDate">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-clock"></i>Start Time</label>
                        <input type="time" name="start_time" class="form-control" value="09:00">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-hourglass-half"></i>Duration</label>
                    <select name="duration" class="form-control">
                        <option value="30">30 minutes</option>
                        <option value="45">45 minutes</option>
                        <option value="60" selected>1 hour</option>
                        <option value="90">1.5 hours</option>
                        <option value="120">2 hours</option>
                        <option value="180">3 hours</option>
                    </select>
                </div>
                <div id="sessionError" class="alert-error" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeMod('sessionModal')">Cancel</button>
                <button type="submit" class="btn btn-cyan" id="sessSubmitBtn"><i class="fas fa-plus"></i> Add Session</button>
            </div>
        </form>
    </div>
</div>

<!-- Pill Action Modal -->
<div class="modal-overlay" id="pillModal">
    <div class="modal" style="max-width:380px;">
        <div class="modal-header">
            <h3 id="pillSubject" style="font-size:1rem;"></h3>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="closeMod('pillModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="color:var(--text-muted);font-size:0.875rem;margin-bottom:1rem;">What would you like to do with this session?</p>
            <div style="display:flex;flex-direction:column;gap:0.5rem;">
                <button class="btn btn-green btn-full" onclick="pillAction('completed')"><i class="fas fa-check"></i> Mark as Completed</button>
                <button class="btn btn-ghost btn-full" onclick="pillAction('skipped')"><i class="fas fa-times-circle"></i> Mark as Skipped</button>
                <button class="btn btn-ghost btn-full" onclick="pillAction('pending')"><i class="fas fa-undo"></i> Reset to Pending</button>
                <div style="height:1px;background:var(--border);margin:0.25rem 0;"></div>
                <button class="btn btn-danger btn-full" onclick="pillDelete()"><i class="fas fa-trash"></i> Delete Session</button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
/* ════════════════════════════════════════════════
   STUDY PLANNER JS
   ════════════════════════════════════════════════ */

// ── State ──
let currentWeekStart = '<?php echo $week_start; ?>';
let activePlanId     = null;
let currentPillId    = null;
let currentPillStatus = null;
let timerInterval    = null;
let timerTotal       = 25 * 60;
let timerRemaining   = 25 * 60;
let timerRunning     = false;
let timerPhaseName   = 'Focus';
const CIRCUMFERENCE  = 2 * Math.PI * 68; // ≈ 427

// ── Helpers ──
function api(data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k,v]) => fd.append(k,v));
    return fetch('planner_api.php', {method:'POST', body:fd}).then(r=>r.json());
}
function openMod(id)  { document.getElementById(id).classList.add('open'); }
function closeMod(id) { document.getElementById(id).classList.remove('open'); }

// ── Plan Management ──
document.getElementById('openCreatePlan').onclick = () => openMod('planModal');

document.getElementById('planForm').addEventListener('submit', async function(e){
    e.preventDefault();
    const btn = document.getElementById('planSubmitBtn');
    const err = document.getElementById('planError');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Creating...';
    btn.disabled = true;
    err.style.display = 'none';
    const fd = new FormData(this);
    const data = Object.fromEntries(fd.entries());
    data.action = 'create_plan';
    const res = await api(data);
    if (res.success) {
        confetti();
        setTimeout(() => { window.location.reload(); }, 600);
    } else {
        err.textContent = res.msg || 'Error creating plan';
        err.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-magic"></i> Create Plan';
        btn.disabled = false;
    }
});

async function deletePlan(id, title) {
    if (!confirm(`Delete plan "${title}" and all its sessions?`)) return;
    await api({action:'delete_plan', plan_id:id});
    document.querySelector(`.plan-row[data-plan-id="${id}"]`)?.remove();
    toast('Plan deleted', 'var(--neon-pink)');
}

function selectPlan(el, id) {
    document.querySelectorAll('.plan-row').forEach(r => r.classList.remove('selected'));
    el.classList.add('selected');
    activePlanId = id;
    document.getElementById('sessionPlanSelect').value = id;
}

// ── Session Management ──
document.getElementById('openAddSession').onclick = () => openMod('sessionModal');

function quickAddSession(date) {
    document.getElementById('sessionDate').value = date;
    openMod('sessionModal');
}

document.getElementById('sessionForm').addEventListener('submit', async function(e){
    e.preventDefault();
    const btn = document.getElementById('sessSubmitBtn');
    const err = document.getElementById('sessionError');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Adding...';
    btn.disabled = true;
    err.style.display = 'none';
    const fd = new FormData(this);
    const data = Object.fromEntries(fd.entries());
    data.action = 'add_session';
    const res = await api(data);
    if (res.success) {
        toast('Session added!', 'var(--neon-green)');
        closeMod('sessionModal');
        // Refresh week calendar for that date
        loadWeek(currentWeekStart);
        // Reload today if needed
        if (data.date === '<?php echo $today; ?>') location.reload();
    } else {
        err.textContent = res.msg || 'Error adding session';
        err.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-plus"></i> Add Session';
        btn.disabled = false;
    }
});

// ── Pill Click (session action) ──
function pillClick(id, status, subject) {
    currentPillId = id;
    currentPillStatus = status;
    document.getElementById('pillSubject').textContent = subject;
    openMod('pillModal');
}

async function pillAction(newStatus) {
    await api({action:'toggle_session', session_id:currentPillId, status:newStatus});
    closeMod('pillModal');
    const pill = document.querySelector(`.session-pill[data-id="${currentPillId}"]`);
    if (pill) {
        pill.className = 'session-pill' + (newStatus==='completed'?' done':(newStatus==='skipped'?' skipped':''));
        pill.dataset.status = newStatus;
    }
    toast(newStatus === 'completed' ? '✅ Session completed!' : newStatus==='skipped'?'⏭ Skipped':'↩ Reset', newStatus==='completed'?'var(--neon-green)':'var(--neon-yellow)');
    if (newStatus === 'completed') confetti();
}

async function pillDelete() {
    if (!confirm('Delete this session?')) return;
    await api({action:'delete_session', session_id:currentPillId});
    closeMod('pillModal');
    document.querySelector(`.session-pill[data-id="${currentPillId}"]`)?.remove();
    toast('Session deleted', 'var(--neon-pink)');
}

// ── Today toggle ──
async function toggleToday(id, el) {
    const row = el.closest('.today-session');
    const isCompleted = row.classList.contains('done');
    const newStatus = isCompleted ? 'pending' : 'completed';
    await api({action:'toggle_session', session_id:id, status:newStatus});
    row.classList.toggle('done');
    el.innerHTML = newStatus==='completed' ? '<i class="fas fa-check" style="font-size:.75rem;"></i>' : '';
    if (newStatus === 'completed') confetti();
    toast(newStatus==='completed' ? '✅ Done!' : '↩ Marked pending', newStatus==='completed'?'var(--neon-green)':'var(--neon-yellow)');
}

// ── Week Navigation ──
document.getElementById('weekNavPrev').onclick   = () => navigateWeek(-7);
document.getElementById('weekNavNext').onclick   = () => navigateWeek(7);
document.getElementById('weekNavToday').onclick  = () => loadWeek('<?php echo $week_start; ?>');

function navigateWeek(days) {
    const d = new Date(currentWeekStart);
    d.setDate(d.getDate() + days);
    const nw = d.toISOString().split('T')[0];
    loadWeek(nw);
}

async function loadWeek(weekStart) {
    currentWeekStart = weekStart;
    const grid = document.getElementById('weekGrid');
    grid.style.opacity = '0.4';
    const res = await fetch(`planner_api.php?action=get_week_sessions&week_start=${weekStart}`);
    const data = await res.json();
    if (!data.success) return;

    // Update labels
    const ws = new Date(weekStart + 'T00:00:00');
    const we = new Date(weekStart + 'T00:00:00'); we.setDate(we.getDate() + 6);
    const fmtOpts = {month:'short',day:'numeric'};
    document.getElementById('weekLabel').textContent = ws.toLocaleDateString('en-US',fmtOpts);
    document.getElementById('weekRange').textContent = ws.toLocaleDateString('en-US',fmtOpts) + ' – ' + we.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});

    // Rebuild grid
    const days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    const today = '<?php echo $today; ?>';
    const byDate = {};
    data.sessions.forEach(s => { (byDate[s.scheduled_date] = byDate[s.scheduled_date]||[]).push(s); });

    grid.innerHTML = '';
    for (let d=0; d<7; d++) {
        const dk = addDays(weekStart, d);
        const num = new Date(dk+'T00:00:00').getDate();
        const isTd = (dk === today);
        const col = document.createElement('div');
        col.className = 'day-col droppable' + (isTd?' today':'');
        col.dataset.date = dk;
        col.innerHTML = `<div class="day-head"><div style="color:${isTd?'var(--neon-purple-lt)':'var(--text-muted)'}">${days[d]}</div><div style="font-size:1rem;color:var(--text-primary);font-weight:800;">${num}</div></div>`;
        (byDate[dk]||[]).forEach(s => {
            const hm = s.start_time.slice(0,5);
            const dc = s.status==='completed'?' done':(s.status==='skipped'?' skipped':'');
            const pill = document.createElement('div');
            pill.className = `session-pill${dc}`;
            pill.dataset.id = s.id;
            pill.dataset.status = s.status;
            pill.innerHTML = `<div class="pill-time">${hm}</div>${escHtml(s.subject)}`;
            pill.onclick = () => pillClick(s.id, s.status, s.subject);
            col.appendChild(pill);
        });
        const addBtn = document.createElement('div');
        addBtn.style = 'padding:.4rem;text-align:center;';
        addBtn.innerHTML = `<button class="btn btn-ghost btn-sm" style="width:100%;font-size:.7rem;opacity:.5;padding:.25rem;" onclick="quickAddSession('${dk}')">+ add</button>`;
        col.appendChild(addBtn);
        grid.appendChild(col);
    }
    grid.style.opacity = '1';
}

function addDays(dateStr, days) {
    const d = new Date(dateStr + 'T00:00:00');
    d.setDate(d.getDate() + days);
    return d.toISOString().split('T')[0];
}
function escHtml(s) { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

// ── Pomodoro Timer ──
function timerControl(cmd) {
    if (cmd === 'start') {
        timerRunning = true;
        document.getElementById('timerStartBtn').innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Running';
        document.getElementById('timerStartBtn').disabled = true;
        clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            timerRemaining--;
            updateTimerDisplay();
            if (timerRemaining <= 0) {
                clearInterval(timerInterval);
                timerRunning = false;
                document.getElementById('timerStartBtn').innerHTML = '<i class="fas fa-play"></i> Start';
                document.getElementById('timerStartBtn').disabled = false;
                timerDone();
            }
        }, 1000);
    } else if (cmd === 'pause') {
        clearInterval(timerInterval);
        timerRunning = false;
        document.getElementById('timerStartBtn').innerHTML = '<i class="fas fa-play"></i> Resume';
        document.getElementById('timerStartBtn').disabled = false;
    } else if (cmd === 'reset') {
        clearInterval(timerInterval);
        timerRunning = false;
        timerRemaining = timerTotal;
        updateTimerDisplay();
        document.getElementById('timerStartBtn').innerHTML = '<i class="fas fa-play"></i> Start';
        document.getElementById('timerStartBtn').disabled = false;
    }
}

function setTimerPreset(mins, label) {
    timerControl('reset');
    timerTotal = mins * 60;
    timerRemaining = timerTotal;
    timerPhaseName = label;
    document.getElementById('timerMode').textContent = mins + ' min';
    document.getElementById('timerPhase').textContent = label;
    updateTimerDisplay();
}

function startPomodoro(subject, durationMins) {
    document.getElementById('timerSubject').textContent = '📚 ' + subject;
    setTimerPreset(Math.min(durationMins, 60), 'Focus');
    document.querySelector('.card:has(#timerDisplay)') ? null : null;
    toast('Timer loaded! Press Start.', 'var(--neon-cyan)');
    const timerCard = document.getElementById('timerDisplay').closest('.card');
    if (timerCard) timerCard.scrollIntoView({behavior:'smooth', block:'nearest'});
}

function updateTimerDisplay() {
    const m = String(Math.floor(timerRemaining / 60)).padStart(2,'0');
    const s = String(timerRemaining % 60).padStart(2,'0');
    document.getElementById('timerDisplay').textContent = `${m}:${s}`;
    const prog = timerRemaining / timerTotal;
    const offset = CIRCUMFERENCE * prog;
    document.getElementById('timerRing').style.strokeDashoffset = CIRCUMFERENCE - offset;
}

function timerDone() {
    toast('⏰ Time up! ' + timerPhaseName + ' session complete!', 'var(--neon-green)');
    confetti();
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('Study Timer Done!', {body: timerPhaseName + ' session finished!'});
    }
}

// ── Confetti ──
function confetti() {
    const colors = ['#7c3aed','#06b6d4','#ec4899','#10b981','#f59e0b','#f97316'];
    for (let i=0; i<30; i++) {
        const p = document.createElement('div');
        p.className = 'confetti-piece';
        p.style.cssText = `left:${Math.random()*100}vw;top:-20px;background:${colors[Math.floor(Math.random()*colors.length)]};animation-delay:${Math.random()*0.8}s;animation-duration:${1.5+Math.random()*0.8}s;transform:rotate(${Math.random()*360}deg);width:${6+Math.random()*10}px;height:${6+Math.random()*10}px;border-radius:${Math.random()>0.5?'50%':'2px'}`;
        document.body.appendChild(p);
        setTimeout(() => p.remove(), 2500);
    }
}

// ── Toast ──
function toast(msg, color='var(--neon-purple)') {
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:2rem;right:2rem;background:var(--bg-elevated);border:1px solid ${color};border-radius:12px;padding:.75rem 1.25rem;color:var(--text-primary);font-size:.875rem;font-weight:600;z-index:9999;box-shadow:0 8px 32px rgba(0,0,0,.5);animation:slideUp .3s ease;display:flex;align-items:center;gap:.5rem;`;
    t.innerHTML = `<span style="width:8px;height:8px;border-radius:50%;background:${color};flex-shrink:0;"></span>${msg}`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transition='opacity .3s'; setTimeout(()=>t.remove(),300); }, 3000);
}

// ── Init ──
updateTimerDisplay();

// Ask for notification permission
if ('Notification' in window && Notification.permission === 'default') {
    setTimeout(() => Notification.requestPermission(), 3000);
}

// Animate stats on load
document.querySelectorAll('.stat-value').forEach(el => {
    const t = parseInt(el.textContent) || 0;
    if (!t) return;
    let s=0; const dur=1000;
    const step = ts => { if(!step.t)step.t=ts; const p=Math.min((ts-step.t)/dur,1); el.textContent=(Number.isInteger(t)?Math.floor(p*t):+(p*t).toFixed(1)); if(p<1)requestAnimationFrame(step); };
    requestAnimationFrame(step);
});
</script>
</body>
</html>
