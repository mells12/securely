<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Restrict access to admins only
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Fetch flagged messages
$sql = "
    SELECT fm.id as flagged_id, fm.timestamp,
           m.id as message_id, m.message, m.created_at as message_date,
           u1.username as sender, u2.username as receiver
    FROM flagged_messages fm
    JOIN messages m ON fm.message_id = m.id
    JOIN users u1 ON m.sender_id = u1.id
    JOIN users u2 ON m.recipient_id = u2.id
    ORDER BY fm.timestamp DESC
";
$stmt = $pdo->query($sql);
$flagged_messages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flagged Messages - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include 'includes/navbar.php'; ?>

    <div class="container mx-auto p-4">
        <h2 class="text-2xl font-bold mb-6">Flagged Messages</h2>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-blue-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Flagged ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Receiver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($flagged_messages as $message): ?>
                    <tr>
                        <td class="px-6 py-4"><?php echo $message['flagged_id']; ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['sender']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['receiver']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($message['message']); ?></td>
                        <td class="px-6 py-4"><?php echo $message['timestamp']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>