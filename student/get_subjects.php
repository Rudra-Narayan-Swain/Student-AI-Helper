<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

header('Content-Type: application/json');

if (!isset($_GET['category_id'])) {
    echo json_encode(['error' => 'Category ID is required']);
    exit();
}

$category_id = (int)$_GET['category_id'];
$subjects = getSubjectsByCategory($category_id);

echo json_encode($subjects);
?>