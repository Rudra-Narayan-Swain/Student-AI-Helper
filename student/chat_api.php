<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'create_session') {
    $title = sanitizeInput($_POST['title'] ?? 'New Chat');
    $categoryId = intval($_POST['category_id'] ?? 0) ?: null;
    $subjectId = intval($_POST['subject_id'] ?? 0) ?: null;
    $sessionId = createChatSession($userId, $categoryId, $subjectId, $title);
    header("Location: chat.php?session=" . $sessionId);
    exit();
}

if ($action === 'send_message') {
    header('Content-Type: application/json');
    $sessionId = intval($_POST['session_id'] ?? 0);
    $content = $_POST['content'] ?? '';

    if ($sessionId && $content) {
        $response = sendChatMessage($sessionId, $userId, $content);
        echo json_encode(['response' => $response]);
    } else {
        echo json_encode(['error' => 'Missing data']);
    }
    exit();
}

if ($action === 'get_messages') {
    header('Content-Type: application/json');
    $sessionId = intval($_POST['session_id'] ?? 0);
    echo json_encode(getChatMessages($sessionId, $userId));
    exit();
}

header("Location: chat.php");
