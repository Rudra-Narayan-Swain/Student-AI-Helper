<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'submit_all') {
    $quizId = intval($_POST['quiz_id'] ?? 0);
    $quiz = getQuiz($quizId, $userId);
    if (!$quiz) { header("Location: quizzes.php"); exit(); }

    // Save all answers
    foreach ($quiz['questions'] as $q) {
        $answer = $_POST['answer_' . $q['id']] ?? null;
        if ($answer && in_array($answer, ['a','b','c','d'])) {
            submitQuizAnswer($quizId, $q['id'], $answer, $userId);
        }
    }

    // Complete quiz
    completeQuiz($quizId, $userId);
    header("Location: quiz_result.php?id=" . $quizId);
    exit();
}

if ($action === 'save_answer') {
    header('Content-Type: application/json');
    $quizId = intval($_POST['quiz_id'] ?? 0);
    $questionId = intval($_POST['question_id'] ?? 0);
    $answer = $_POST['answer'] ?? '';
    if (in_array($answer, ['a','b','c','d'])) {
        submitQuizAnswer($quizId, $questionId, $answer, $userId);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Invalid answer']);
    }
    exit();
}

header("Location: quizzes.php");
