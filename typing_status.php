<?php
session_start();
require_once 'includes/config.php';

header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$recipient_id = isset($_GET['recipient_id']) ? intval($_GET['recipient_id']) : 0;
$is_typing = isset($_GET['is_typing']) ? boolval($_GET['is_typing']) : false;

if ($recipient_id === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid recipient ID']);
    exit();
}

// Store typing status in the session or database
$_SESSION['typing_status'][$recipient_id] = $is_typing;

echo json_encode(['status' => 'success', 'is_typing' => $is_typing]);
?>