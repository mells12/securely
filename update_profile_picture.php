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

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $upload_dir = 'uploads/profile_pictures/';
    $file_name = basename($_FILES['profile_picture']['name']);
    $file_path = $upload_dir . uniqid() . '_' . $file_name;

    // Validate file type and size
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = $_FILES['profile_picture']['type'];
    $file_size = $_FILES['profile_picture']['size'];

    if (!in_array($file_type, $allowed_types)) {
        $_SESSION['error'] = "Only JPEG, PNG, and GIF images are allowed.";
        header("Location: profile.php");
        exit();
    }

    if ($file_size > 5 * 1024 * 1024) { // 5MB limit
        $_SESSION['error'] = "File size must be less than 5MB.";
        header("Location: profile.php");
        exit();
    }

    // Move the uploaded file
    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
        // Update the profile picture in the database
        $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        $stmt->execute([$file_path, $user_id]);

        $_SESSION['success'] = "Profile picture updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to upload profile picture.";
    }
}

header("Location: profile.php");
exit();
?>