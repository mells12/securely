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

$user_id = $_SESSION['user_id'];

// Fetch the user's profile information
$stmt = $pdo->prepare("
    SELECT 
        id, username, email, profile_picture, bio, first_name, last_name, phone_number,
        theme, profile_visibility, activity_visibility
    FROM users
    WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: index.php");
    exit();
}

// Fetch activity logs
$stmt = $pdo->prepare("SELECT activity, created_at FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate profile completion percentage
$profile_fields = ['username', 'email', 'bio', 'first_name', 'last_name', 'phone_number', 'profile_picture'];
$completed_fields = 0;
foreach ($profile_fields as $field) {
    if (!empty($user[$field])) {
        $completed_fields++;
    }
}
$profile_completion = round(($completed_fields / count($profile_fields)) * 100);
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
<body class="text-white bg-pink-900">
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
                <a href="inbox.php?view=users" class="block py-2 px-4 hover:bg-gray-700 rounded-lg transition duration-300">
                    <i class="fas fa-users mr-2"></i>All Users
                </a>
                <a href="inbox.php" class="block py-2 px-4 bg-gray-700 rounded-lg transition duration-300">
                    <i class="fas fa-inbox mr-2"></i>Inbox
                </a>
            </div>
        </div>

        <!-- Profile Area -->
        <div class="flex-1 flex flex-col p-4">
            <!-- Profile Header -->
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-xl font-bold">Profile</h1>
                <button id="theme-toggle" class="p-2 bg-RED-500 rounded-lg hover:bg-pink-300">
                    <i class="fas fa-moon"></i> Toggle Theme
                </button>
            </div>

            <!-- Profile Picture Upload -->
            <!-- Profile Picture Upload -->
<div class="mb-6">
    <form action="update_profile_picture.php" method="POST" enctype="multipart/form-data">
        <div class="flex items-center space-x-4">
            <img id="profile-preview" src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'uploads/profile_pictures/default.png', ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Picture" class="w-24 h-24 rounded-full">
            <input type="file" name="profile_picture" id="profile-picture-input" class="hidden" accept="image/*">
            <label for="profile-picture-input" class="p-2 bg-RED-500 rounded-lg hover:bg-pink- cursor-pointer">
                <i class="fas fa-camera"></i> Change Photo
            </label>
        </div>
        <button type="submit" class="mt-2 p-2 bg-green-500 rounded-lg hover:bg-green-600">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </form>
</div>

<!-- Edit Profile Information -->
<div class="mb-6">
    <h3 class="text-lg font-semibold mb-4">Edit Profile Information</h3>
    <form action="update_profile.php" method="POST">
        <div class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium">Username</label>
                <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="p-2 bg-gray-800 rounded-lg w-full">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="p-2 bg-gray-800 rounded-lg w-full">
            </div>
            <div>
                <label for="bio" class="block text-sm font-medium">Bio</label>
                <textarea name="bio" id="bio" class="p-2 bg-gray-800 rounded-lg w-full"><?php echo htmlspecialchars($user['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
        </div>
        <button type="submit" class="mt-4 p-2 bg-green-500 rounded-lg hover:bg-green-600">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </form>
</div>

            <!-- Privacy Settings -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold">Privacy Settings</h3>
                <form action="update_privacy.php" method="POST">
                    <div class="space-y-4">
                        <div>
                            <label for="profile_visibility" class="block text-sm font-medium">Profile Visibility</label>
                            <select name="profile_visibility" id="profile_visibility" class="p-2 bg-gray-800 rounded-lg w-full">
                                <option value="public" <?php echo $user['profile_visibility'] === 'public' ? 'selected' : ''; ?>>Public</option>
                                <option value="friends" <?php echo $user['profile_visibility'] === 'friends' ? 'selected' : ''; ?>>Friends Only</option>
                                <option value="private" <?php echo $user['profile_visibility'] === 'private' ? 'selected' : ''; ?>>Private</option>
                            </select>
                        </div>
                        <div>
                            <label for="activity_visibility" class="block text-sm font-medium">Activity Visibility</label>
                            <select name="activity_visibility" id="activity_visibility" class="p-2 bg-gray-800 rounded-lg w-full">
                                <option value="public" <?php echo $user['activity_visibility'] === 'public' ? 'selected' : ''; ?>>Public</option>
                                <option value="friends" <?php echo $user['activity_visibility'] === 'friends' ? 'selected' : ''; ?>>Friends Only</option>
                                <option value="private" <?php echo $user['activity_visibility'] === 'private' ? 'selected' : ''; ?>>Private</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="mt-4 p-2 bg-green-500 rounded-lg hover:bg-green-600">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </form>
            </div>

            <!-- Activity Log -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold">Recent Activity</h3>
                <div class="mt-2 space-y-2">
                    <?php foreach ($activities as $activity): ?>
                        <div class="p-2 bg-gray-800 rounded-lg">
                            <p><?php echo htmlspecialchars($activity['activity']); ?></p>
                            <small class="text-gray-400"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Profile Completion Progress Bar -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold">Profile Completion</h3>
                <div class="mt-2 bg-gray-800 rounded-lg h-2">
                    <div class="bg-blue-500 h-2 rounded-lg" style="width: <?php echo $profile_completion; ?>%;"></div>
                </div>
                <p class="mt-2 text-sm text-gray-300"><?php echo $profile_completion; ?>% complete</p>
            </div>

            <!-- Change Password Feature -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold">Change Password</h3>
                <form action="change_password.php" method="POST">
                    <div class="space-y-4">
                        <div>
                            <label for="current_password" class="block text-sm font-medium">Current Password</label>
                            <input type="password" name="current_password" id="current_password" class="p-2 bg-gray-800 rounded-lg w-full">
                        </div>
                        <div>
                            <label for="new_password" class="block text-sm font-medium">New Password</label>
                            <input type="password" name="new_password" id="new_password" class="p-2 bg-gray-800 rounded-lg w-full">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="p-2 bg-gray-800 rounded-lg w-full">
                        </div>
                    </div>
                    <button type="submit" class="mt-4 p-2 bg-green-500 rounded-lg hover:bg-green-600">
                        <i class="fas fa-save"></i> Change Password
                    </button>
                </form>
            </div>

            <!-- Delete Account Option -->
            <div class="mb-6">
                <button id="delete-account" class="p-2 bg-red-500 rounded-lg hover:bg-red-600">
                    <i class="fas fa-trash"></i> Delete Account
                </button>
            </div>
        </div>
    </div>

    <script>
        // Preview the selected image
        document.getElementById('profile-picture-input').addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profile-preview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Theme Toggle
        const themeToggle = document.getElementById('theme-toggle');
        const body = document.body;

        // Apply saved theme on page load
        const savedTheme = localStorage.getItem('theme') || '<?php echo $user['theme']; ?>';
        body.classList.toggle('light-mode', savedTheme === 'light');

        // Toggle theme and save preference
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            const theme = body.classList.contains('light-mode') ? 'light' : 'dark';
            localStorage.setItem('theme', theme);

            // Save theme preference to the database
            fetch('update_theme.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ theme: theme })
            });
        });

        // Delete Account Confirmation
        document.getElementById('delete-account').addEventListener('click', () => {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                window.location.href = 'delete_account.php';
            }
        });
    </script>

    <style>
        .light-mode {
            background-color: #ffffff;
            color: #000000;
        }
    </style>
</body>
</html>