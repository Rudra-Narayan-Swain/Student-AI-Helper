<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'theme') {
    $theme = ($_POST['theme'] === 'dark') ? 'dark' : 'light';
    updateUserSettings($userId, ['theme' => $theme, 'language' => getUserSettings($userId)['language'] ?? 'en', 'notifications_email' => getUserSettings($userId)['notifications_email'] ?? 1]);
    echo json_encode(['success' => true, 'theme' => $theme]);
} else {
    echo json_encode(['error' => 'Invalid action']);
}
