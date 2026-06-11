<?php
/**
 * Study Planner AJAX API
 * Handles all planner actions: create plan, add session, toggle task, delete, etc.
 */
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

// Auto-create tables if they don't exist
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

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'create_plan':
        $title       = trim($_POST['title'] ?? '');
        $desc        = trim($_POST['description'] ?? '');
        $cat_id      = intval($_POST['category_id'] ?? 0) ?: null;
        $exam_date   = $_POST['exam_date'] ?? '';
        $daily_hours = max(1, min(12, intval($_POST['daily_hours'] ?? 2)));
        if (!$title || !$exam_date) { echo json_encode(['success'=>false,'msg'=>'Title and exam date required']); exit; }
        $stmt = $conn->prepare("INSERT INTO study_plans (user_id,category_id,title,description,exam_date,daily_hours) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("iisssi", $user_id, $cat_id, $title, $desc, $exam_date, $daily_hours);
        $stmt->execute();
        echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
        break;

    case 'delete_plan':
        $plan_id = intval($_POST['plan_id'] ?? 0);
        $conn->prepare("DELETE FROM study_sessions WHERE plan_id=? AND user_id=?")->execute() || true;
        $d = $conn->prepare("DELETE FROM study_sessions WHERE plan_id=? AND user_id=?");
        $d->bind_param("ii",$plan_id,$user_id);
        $d->execute();
        $d2 = $conn->prepare("DELETE FROM study_plans WHERE id=? AND user_id=?");
        $d2->bind_param("ii",$plan_id,$user_id);
        $d2->execute();
        echo json_encode(['success'=>true]);
        break;

    case 'add_session':
        $plan_id  = intval($_POST['plan_id'] ?? 0);
        $subject  = trim($_POST['subject'] ?? '');
        $date     = $_POST['date'] ?? date('Y-m-d');
        $time     = $_POST['start_time'] ?? '09:00';
        $duration = max(15, min(300, intval($_POST['duration'] ?? 60)));
        if (!$plan_id || !$subject) { echo json_encode(['success'=>false,'msg'=>'Missing fields']); exit; }
        $stmt = $conn->prepare("INSERT INTO study_sessions (plan_id,user_id,subject,scheduled_date,start_time,duration_minutes) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("iisssi",$plan_id,$user_id,$subject,$date,$time,$duration);
        $stmt->execute();
        echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
        break;

    case 'toggle_session':
        $sess_id = intval($_POST['session_id'] ?? 0);
        $status  = $_POST['status'] ?? 'completed';
        if (!in_array($status,['pending','completed','skipped'])) $status = 'completed';
        $stmt = $conn->prepare("UPDATE study_sessions SET status=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sii",$status,$sess_id,$user_id);
        $stmt->execute();
        echo json_encode(['success'=>true]);
        break;

    case 'delete_session':
        $sess_id = intval($_POST['session_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM study_sessions WHERE id=? AND user_id=?");
        $stmt->bind_param("ii",$sess_id,$user_id);
        $stmt->execute();
        echo json_encode(['success'=>true]);
        break;

    case 'update_plan_status':
        $plan_id = intval($_POST['plan_id'] ?? 0);
        $status  = $_POST['status'] ?? 'active';
        if (!in_array($status,['active','completed','paused'])) $status = 'active';
        $stmt = $conn->prepare("UPDATE study_plans SET status=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sii",$status,$plan_id,$user_id);
        $stmt->execute();
        echo json_encode(['success'=>true]);
        break;

    case 'get_week_sessions':
        $week_start = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
        $week_end   = date('Y-m-d', strtotime($week_start . ' +6 days'));
        $stmt = $conn->prepare("SELECT ss.*, sp.title as plan_title, sp.id as plan_id FROM study_sessions ss JOIN study_plans sp ON ss.plan_id=sp.id WHERE ss.user_id=? AND ss.scheduled_date BETWEEN ? AND ? ORDER BY ss.scheduled_date, ss.start_time");
        $stmt->bind_param("iss",$user_id,$week_start,$week_end);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success'=>true,'sessions'=>$rows,'week_start'=>$week_start,'week_end'=>$week_end]);
        break;

    case 'get_today_sessions':
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT ss.*, sp.title as plan_title FROM study_sessions ss JOIN study_plans sp ON ss.plan_id=sp.id WHERE ss.user_id=? AND ss.scheduled_date=? ORDER BY ss.start_time");
        $stmt->bind_param("is",$user_id,$today);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success'=>true,'sessions'=>$rows]);
        break;

    default:
        echo json_encode(['success'=>false,'msg'=>'Unknown action']);
}
exit;
