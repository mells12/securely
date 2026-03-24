<?php
require_once 'includes/config.php';

// Set response headers
header('Content-Type: application/json');

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

// Handle the POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get raw POST data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // Validate input
    if (empty($data['message_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Message ID is required']);
        exit();
    }

    $message_id = intval($data['message_id']);
    $reporter_id = $_SESSION['user_id'];
    $reason = isset($data['reason']) ? trim($data['reason']) : 'Inappropriate content'; // Default reason

    // Log the received message_id for debugging
    error_log("Received message_id: " . $message_id);

    // Check if the message exists
    try {
        $stmt = $pdo->prepare("SELECT id, sender_id, receiver_id FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$message) {
            error_log("Message not found: " . $message_id);
            echo json_encode(['status' => 'error', 'message' => 'Message not found']);
            exit();
        }

        // Determine the reported user (either sender or receiver)
        $reported_user_id = ($message['sender_id'] == $reporter_id) ? $message['receiver_id'] : $message['sender_id'];
    } catch (PDOException $e) {
        error_log('Failed to check message: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to check message']);
        exit();
    }

    // Check if the user has already reported this message
    try {
        $stmt = $pdo->prepare("SELECT id FROM reports WHERE message_id = ? AND reporter_id = ?");
        $stmt->execute([$message_id, $reporter_id]);
        $existing_report = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_report) {
            echo json_encode(['status' => 'error', 'message' => 'You have already reported this message']);
            exit();
        }
    } catch (PDOException $e) {
        error_log('Failed to check existing report: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to check existing report']);
        exit();
    }

    // Insert the report into the reports table
    try {
        $stmt = $pdo->prepare("
            INSERT INTO reports (message_id, reporter_id, reported_user_id, reason, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$message_id, $reporter_id, $reported_user_id, $reason]);

        echo json_encode(['status' => 'success', 'message' => 'Message reported successfully']);
    } catch (PDOException $e) {
        error_log('Failed to insert report: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to report message']);
        exit();
    }
} else {
    // Handle invalid request method
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>