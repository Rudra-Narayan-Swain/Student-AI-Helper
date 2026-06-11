<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$noteId = intval($_POST['note_id'] ?? 0);

if ($action === 'delete' && $noteId > 0) {
    deleteNote($noteId, $userId);
    echo json_encode(['success' => true]);
} elseif ($action === 'summarize' && $noteId > 0) {
    $summary = summarizeNote($noteId, $userId);
    echo json_encode(['summary' => $summary]);
} else {
    echo json_encode(['error' => 'Invalid action']);
}
