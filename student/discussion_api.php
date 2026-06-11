<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'vote') {
    $replyId = intval($_POST['reply_id'] ?? 0);
    $direction = $_POST['direction'] ?? 'up';
    if (in_array($direction, ['up', 'down'])) {
        voteReply($replyId, $direction);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Invalid direction']);
    }
} elseif ($action === 'delete_reply') {
    $replyId = intval($_POST['reply_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM discussion_replies WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $replyId, $userId);
    $stmt->execute();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Invalid action']);
}
