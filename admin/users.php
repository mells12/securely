<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Restrict access to admins only
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Fetch all users
try {
    $stmt = $pdo->query("SELECT * FROM users");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Failed to fetch users: ' . $e->getMessage());
    $users = [];
}

// Handle actions (ban/unban, promote/demote)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($user_id && $action) {
        try {
            switch ($action) {
                case 'ban':
                    $stmt = $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = ?");
                    $stmt->execute([$user_id]);
                    break;
                case 'unban':
                    $stmt = $pdo->prepare("UPDATE users SET is_banned = 0 WHERE id = ?");
                    $stmt->execute([$user_id]);
                    break;
                case 'promote':
                    $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
                    $stmt->execute([$user_id]);
                    break;
                case 'demote':
                    $stmt = $pdo->prepare("UPDATE users SET is_admin = 0 WHERE id = ?");
                    $stmt->execute([$user_id]);
                    break;
            }
            header("Location: users.php");
            exit();
        } catch (PDOException $e) {
            error_log('Failed to update user: ' . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include 'includes/navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto p-4 flex-grow">
        <h2 class="text-2xl font-bold mb-6">Manage Users</h2>

        <!-- Users Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-blue-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Username</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="px-6 py-4"><?php echo $user['id']; ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($user['username']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="px-6 py-4">
                            <?php echo $user['is_banned'] ? '<span class="text-red-600">Banned</span>' : '<span class="text-green-600">Active</span>'; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php echo $user['is_admin'] ? 'Admin' : 'User'; ?>
                        </td>
                        <td class="px-6 py-4">
                            <form method="POST" class="inline">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <?php if ($user['is_banned']): ?>
                                    <button type="submit" name="action" value="unban" class="text-green-600 hover:text-green-800">Unban</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="ban" class="text-red-600 hover:text-red-800">Ban</button>
                                <?php endif; ?>
                                <?php if ($user['is_admin']): ?>
                                    <button type="submit" name="action" value="demote" class="text-blue-600 hover:text-blue-800">Demote</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="promote" class="text-blue-600 hover:text-blue-800">Promote</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>