<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
    exit();
}

$id = isset($input['id']) ? intval($input['id']) : 0;

if ($id === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid message ID']);
    exit();
}

// Debugging: Log the message ID and user ID
error_log("Unsend Message ID: $id, User ID: {$_SESSION['user_id']}");

$result = unsendMessage($pdo, $id, $_SESSION['user_id']);
echo json_encode($result);


?>