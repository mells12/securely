<?php

error_reporting(E_ALL); // Enable error reporting
ini_set('display_errors', 1); // Display errors
require_once 'includes/config.php';
require_once 'includes/functions.php'; // Ensure this includes the timeAgo function

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch all conversations for the logged-in user
$stmt = $pdo->prepare("
    SELECT 
        IF(m.sender_id = ?, m.receiver_id, m.sender_id) as other_user_id,
        u.username,
        u.profile_picture,
        MAX(m.created_at) as last_message_time,
        SUM(m.is_flagged) as flagged_count
    FROM messages m
    JOIN users u ON (u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id))
    WHERE (m.sender_id = ? OR m.receiver_id = ?)
    GROUP BY other_user_id
    ORDER BY last_message_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users except admin and the logged-in user
$stmt = $pdo->prepare("
    SELECT id, username, profile_picture
    FROM users
    WHERE id != ? AND id != 1 -- Exclude logged-in user and admin
    ORDER BY username ASC
");
$stmt->execute([$user_id]);
$all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SECURELY - Inbox</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="text-white bg-gray-900">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-pink-800 p-4">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-xl font-bold">SECURELY</h1>
                <div class="flex items-center space-x-4">
                    <a href="profile.php" class="hover:text-blue-400 transition duration-300">
                        <i class="fas fa-user-circle text-xl"></i>
                    </a>
                    <a href="logout.php" class="hover:text-blue-400 transition duration-300">
                        <i class="fas fa-sign-out-alt text-xl"></i>
                    </a>
                </div>
            </div>
            
            <!-- Navigation Links -->
            <div class="mb-4">
                <a href="inbox.php?view=users" class="block py-2 px-4 hover:bg-gray-700 rounded-lg transition duration-300 <?php echo (isset($_GET['view']) && $_GET['view'] === 'users' ? 'bg-gray-700' : ''); ?>">
                    <i class="fas fa-users mr-2"></i>All Users
                </a>
                <a href="inbox.php" class="block py-2 px-4 hover:bg-gray-700 rounded-lg transition duration-300 <?php echo (!isset($_GET['view']) || $_GET['view'] !== 'users' ? 'bg-gray-700' : ''); ?>">
                    <i class="fas fa-inbox mr-2"></i>Inbox
                </a>
            </div>
        </div>

        <!-- Inbox Area -->
        <div class="flex-1 flex flex-col bg-pink-900">
            <!-- Inbox Header -->
            <div class="p-4 border-b border-gray-700">
                <h2 class="text-xl font-bold">
                    <?php echo (isset($_GET['view']) && $_GET['view'] === 'users' ? 'All Users' : 'Inbox'); ?>
                </h2>
            </div>

            <!-- Content Area -->
            <div class="flex-1 overflow-y-auto p-4">
                <?php if (isset($_GET['view']) && $_GET['view'] === 'users'): ?>
                    <!-- All Users List -->
                    <h3 class="text-lg font-semibold mb-4">All Users</h3>
                    <?php if (empty($all_users)): ?>
                        <div class="flex items-center justify-center text-gray-500">
                            <p>No other users found.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($all_users as $user): ?>
                            <a href="chat.php?user_id=<?php echo $user['id']; ?>" class="block">
                                <div class="user-item flex items-center space-x-4 p-4 hover:bg-gray-800 rounded-lg cursor-pointer transition duration-300">
                                    <div class="flex-shrink-0">
                                        <img src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'uploads/profile_pictures/default.png'); ?>" alt="Profile Picture" class="w-12 h-12 rounded-full">
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-medium"><?php echo htmlspecialchars($user['username']); ?></h3>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Conversations List -->
                    <h3 class="text-lg font-semibold mb-4">Conversations</h3>
                    <?php if (empty($conversations)): ?>
                        <div class="flex items-center justify-center h-full text-gray-300">
                            <p>No messages found.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conversation): ?>
                            <a href="chat.php?user_id=<?php echo $conversation['other_user_id']; ?>" class="block">
                                <div class="conversation-item flex items-center space-x-4 p-4 hover:bg-gray-800 rounded-lg cursor-pointer transition duration-300">
                                    <div class="flex-shrink-0">
                                        <img src="<?php echo htmlspecialchars($conversation['profile_picture'] ?? 'uploads/profile_pictures/default.png'); ?>" alt="Profile Picture" class="w-12 h-12 rounded-full">
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-medium"><?php echo htmlspecialchars($conversation['username']); ?></h3>
                                        <p class="text-sm text-gray-300 last-message-time" data-timestamp="<?php echo $conversation['last_message_time']; ?>">
                                            Sent <?php echo timeAgo($conversation['last_message_time']); ?>
                                        </p>
                                        <?php if ($conversation['flagged_count'] > 0): ?>
                                            <p class="text-sm text-red-500">
                                                <i class="fas fa-flag"></i> <?php echo $conversation['flagged_count']; ?> flagged message(s)
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    // Function to calculate and format the time difference
    function timeAgo(timestamp) {
        const currentTime = new Date();
        const messageTime = new Date(timestamp);
        const timeDifference = Math.floor((currentTime - messageTime) / 1000); // Difference in seconds

        if (timeDifference < 60) {
            return 'just now';
        } else if (timeDifference < 3600) {
            const minutes = Math.floor(timeDifference / 60);
            return `${minutes}m ago`;
        } else if (timeDifference < 86400) {
            const hours = Math.floor(timeDifference / 3600);
            return `${hours}h ago`;
        } else {
            const days = Math.floor(timeDifference / 86400);
            return `${days}d ago`;
        }
    }

    // Function to update all timestamps on the page
    function updateTimestamps() {
        document.querySelectorAll('.last-message-time').forEach(element => {
            const timestamp = element.getAttribute('data-timestamp');
            element.textContent = `Sent ${timeAgo(timestamp)}`;
        });
    }

    // Update timestamps every minute
    setInterval(updateTimestamps, 60000);

    // Initial update
    updateTimestamps();
    </script>
</body>
</html>