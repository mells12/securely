<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle account deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete the user's account
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);

    // Log the user out
    session_destroy();
    header("Location: index.php");
    exit();
}

header("Location: profile.php");
exit();
?>