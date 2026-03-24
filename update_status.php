<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("UPDATE user_sessions SET last_activity = NOW() WHERE user_id = ?");
$stmt->execute([$user_id]);

echo json_encode(['status' => 'success']);
?>