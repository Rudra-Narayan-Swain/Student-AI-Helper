<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'review') {
    $flashcardId = intval($_POST['flashcard_id'] ?? 0);
    $difficulty = $_POST['difficulty'] ?? 'medium';
    if (in_array($difficulty, ['easy', 'medium', 'hard'])) {
        updateFlashcardReview($flashcardId, $userId, $difficulty);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Invalid difficulty']);
    }
} elseif ($action === 'delete') {
    $flashcardId = intval($_POST['flashcard_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM flashcards WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $flashcardId, $userId);
    $stmt->execute();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Invalid action']);
}
