<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$theme = json_decode(file_get_contents('php://input'), true)['theme'];

$stmt = $pdo->prepare("UPDATE users SET theme = ? WHERE id = ?");
$stmt->execute([$theme, $user_id]);

echo json_encode(['status' => 'success']);