<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$profile_visibility = $_POST['profile_visibility'];
$activity_visibility = $_POST['activity_visibility'];

$stmt = $pdo->prepare("UPDATE users SET profile_visibility = ?, activity_visibility = ? WHERE id = ?");
$stmt->execute([$profile_visibility, $activity_visibility, $user_id]);

header("Location: profile.php");
exit();