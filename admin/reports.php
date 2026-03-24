<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Restrict access to admins only
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Initialize filter variables
$status_filter = $_GET['status'] ?? '';

// Build the base SQL query
$sql = "
    SELECT r.id as report_id, r.reason, r.created_at as report_date, r.status,
           u1.username as reporter, u2.username as reported_user,
           m.id as message_id, m.message, m.created_at as message_date
    FROM reports r
    JOIN users u1 ON r.reporter_id = u1.id
    JOIN users u2 ON r.reported_user_id = u2.id
    JOIN messages m ON r.message_id = m.id
";

// Add filters to the SQL query
if ($status_filter === 'resolved') {
    $sql .= " WHERE r.status = 'resolved'";
} elseif ($status_filter === 'unresolved') {
    $sql .= " WHERE r.status = 'unresolved'";
}

$sql .= " ORDER BY r.created_at DESC";

// Fetch filtered reports
try {
    $stmt = $pdo->query($sql);
    $reports = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Failed to fetch reports: ' . $e->getMessage());
    $reports = [];
}

// Handle report resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_report'])) {
    $report_id = $_POST['report_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($report_id && $action) {
        try {
            // Mark the report as resolved
            $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
            $stmt->execute([$report_id]);

            // Perform the selected action
            if ($action === 'delete_message') {
                $stmt = $pdo->prepare("DELETE FROM messages WHERE id = (SELECT message_id FROM reports WHERE id = ?)");
                $stmt->execute([$report_id]);
            } elseif ($action === 'ban_user') {
                $stmt = $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = (SELECT reported_user_id FROM reports WHERE id = ?)");
                $stmt->execute([$report_id]);
            }

            header("Location: reports.php");
            exit();
        } catch (PDOException $e) {
            error_log('Failed to resolve report: ' . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include 'includes/navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto p-4 flex-grow">
        <h2 class="text-2xl font-bold mb-6">Manage Reports</h2>

        <!-- Filter Form -->
        <form method="GET" class="mb-6 bg-white p-6 rounded-lg shadow-md">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status" name="status" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All</option>
                        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="unresolved" <?php echo $status_filter === 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Apply Filters</button>
                <a href="reports.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Clear Filters</a>
            </div>
        </form>

        <!-- Reports Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-blue-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Report ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reporter</th>
            
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($reports as $report): ?>
                    <tr>
                        <td class="px-6 py-4"><?php echo $report['report_id']; ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($report['reporter']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($report['reported_user']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($report['message']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($report['reason']); ?></td>
                        <td class="px-6 py-4">
                            <?php echo $report['status'] === 'resolved' ? '<span class="text-green-600">Resolved</span>' : '<span class="text-red-600">Unresolved</span>'; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($report['status'] === 'unresolved'): ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                <select name="action" class="px-2 py-1 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                    <option value="delete_message">Delete Message</option>
                                    <option value="ban_user">Ban User</option>
                                </select>
                                <button type="submit" name="resolve_report" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Resolve</button>
                            </form>
                            <?php endif; ?>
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