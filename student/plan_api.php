<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'toggle_task') {
    $taskId = intval($_POST['task_id'] ?? 0);
    $newStatus = toggleTaskStatus($taskId, $userId);
    echo json_encode(['success' => true, 'status' => $newStatus]);
} elseif ($action === 'update_notes') {
    $taskId = intval($_POST['task_id'] ?? 0);
    $notes = sanitizeInput($_POST['notes'] ?? '');
    updateTaskNotes($taskId, $userId, $notes);
    echo json_encode(['success' => true]);
} elseif ($action === 'delete_plan') {
    $planId = intval($_POST['plan_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM study_plans WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $planId, $userId);
    $stmt->execute();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Invalid action']);
}
