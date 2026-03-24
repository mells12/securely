<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Restrict access to admins only
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Build the SQL query to fetch only flagged messages
$sql = "
    SELECT m.id, m.message, m.created_at, m.is_flagged,
           u1.username as sender, u2.username as receiver
    FROM messages m
    JOIN users u1 ON m.sender_id = u1.id
    JOIN users u2 ON m.receiver_id = u2.id
    WHERE m.is_flagged = 1
    ORDER BY m.created_at DESC
";

// Fetch flagged messages
try {
    $stmt = $pdo->query($sql);
    $messages = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Failed to fetch flagged messages: ' . $e->getMessage());
    $messages = [];
}

// Handle message deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'] ?? '';
    if ($message_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
            $stmt->execute([$message_id]);
            header("Location: messages.php");
            exit();
        } catch (PDOException $e) {
            error_log('Failed to delete message: ' . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Flagged Messages - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include 'includes/navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto p-4 flex-grow">
        <h2 class="text-2xl font-bold mb-6">Manage Flagged Messages</h2>

        <!-- Messages Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-blue-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Receiver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Timestamp</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($messages as $message): ?>
                    <tr>
                        <td class="px-6 py-4"><?php echo $message['id']; ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['sender']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['receiver']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['message']); ?></td>
                        <td class="px-6 py-4"><?php echo $message['created_at']; ?></td>
                        <td class="px-6 py-4">
                            <form method="POST" class="inline">
                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                <button type="submit" name="delete_message" class="text-red-600 hover:text-red-800">Delete</button>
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