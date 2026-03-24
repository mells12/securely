<?php

error_reporting(E_ALL); // Enable error reporting
ini_set('display_errors', 1); // Display errors
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get the user ID from the URL
$profile_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($profile_user_id === 0) {
    header("Location: inbox.php");
    exit();
}

// Fetch the user's profile information
$stmt = $pdo->prepare("
    SELECT id, username, email, profile_picture, bio, created_at, last_login, 
           first_name, last_name, phone_number
    FROM users 
    WHERE id = ?
");
$stmt->execute([$profile_user_id]);
$profile_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile_user) {
    header("Location: inbox.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SECURELY - Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-pink-900 text-white">
    <div class="flex h-screen">
        <!-- Profile Area -->
        <div class="flex-1 flex flex-col p-4">
            <!-- Profile Header -->
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-xl font-bold">Profile</h1>
                <a href="chat.php" class="p-2 bg-red-400 rounded-lg hover:bg-red-600 transition duration-300">
                        <i class="fas fa-arrow-left"></i>
                    </a>
            </div>

            <!-- Profile Information -->
            <div class="flex flex-col items-center space-y-4">
                <!-- Profile Picture -->
                <img src="<?php echo htmlspecialchars($profile_user['profile_picture'] ?? 'uploads/profile_pictures/default.png', ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Picture" class="w-24 h-24 rounded-full">

                <!-- Username -->
                <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($profile_user['username'], ENT_QUOTES, 'UTF-8'); ?></h2>

                <!-- Email -->
                <p class="text-gray-300"><?php echo htmlspecialchars($profile_user['email'], ENT_QUOTES, 'UTF-8'); ?></p>

                <!-- Bio -->
                <?php if (!empty($profile_user['bio'])): ?>
                    <p class="text-gray-300 text-center max-w-md"><?php echo htmlspecialchars($profile_user['bio'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <!-- Member Since -->
                <p class="text-gray-300">Member since: <?php echo date('M j, Y', strtotime($profile_user['created_at'])); ?></p>

                <!-- Last Login -->
                <?php if (!empty($profile_user['last_login'])): ?>
                    <p class="text-gray-300">Last active: <?php echo date('M j, Y g:i A', strtotime($profile_user['last_login'])); ?></p>
                <?php endif; ?>

                <!-- Full Name -->
                <?php if (!empty($profile_user['first_name']) || !empty($profile_user['last_name'])): ?>
                    <p class="text-gray-300">Name: <?php echo htmlspecialchars($profile_user['first_name'] . ' ' . $profile_user['last_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <!-- Phone Number -->
                <?php if (!empty($profile_user['phone_number'])): ?>
                    <p class="text-gray-300">Phone: <?php echo htmlspecialchars($profile_user['phone_number'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Additional Features -->
            <div class="mt-8 space-y-6">
                <!-- Recent Activity (Placeholder) -->
                <div>
                    <h3 class="text-lg font-semibold">Recent Activity</h3>
                    <div class="mt-2 space-y-2">
                        <div class="p-2 bg-pink-800 rounded-lg">
                            <p>Sent a message 2 hours ago</p>
                        </div>
                        <div class="p-2 bg-pink-800 rounded-lg">
                            <p>Updated profile picture 1 day ago</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>