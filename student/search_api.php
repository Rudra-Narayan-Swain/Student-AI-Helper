<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$query = sanitizeInput($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$results = searchQuestions($userId, $query, 10);
$output = [];
foreach ($results as $r) {
    $output[] = [
        'id' => $r['id'],
        'question' => substr($r['question_text'], 0, 100),
        'category' => $r['category_name'],
        'subject' => $r['subject_name'],
        'date' => date('M j, Y', strtotime($r['created_at']))
    ];
}
echo json_encode($output);
