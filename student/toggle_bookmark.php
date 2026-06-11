<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$questionId = intval($_POST['question_id'] ?? 0);

if ($questionId > 0) {
    $result = toggleBookmark($userId, $questionId);
    echo json_encode(['success' => true, 'bookmarked' => $result['bookmarked']]);
} else {
    echo json_encode(['error' => 'Invalid question ID']);
}
