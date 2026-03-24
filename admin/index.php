<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/config.php'; // Include the database connection

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Check if the user is an admin
if (!isAdmin()) {
    header("Location: ../chat.php");
    exit();
}

// Fetch statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $total_users = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) as total_messages FROM messages");
    $total_messages = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) as total_reports FROM reports");
    $total_reports = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Failed to fetch statistics: ' . $e->getMessage());
    die("An error occurred while fetching statistics. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Include Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto p-4 flex-grow">
        <h2 class="text-2xl font-bold mb-6">Dashboard</h2>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h3 class="text-xl font-bold">Total Users</h3>
                <p class="text-3xl"><?php echo $total_users ?? 'N/A'; ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h3 class="text-xl font-bold">Total Messages</h3>
                <p class="text-3xl"><?php echo $total_messages ?? 'N/A'; ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h3 class="text-xl font-bold">Total Reports</h3>
                <p class="text-3xl"><?php echo $total_reports ?? 'N/A'; ?></p>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <a href="users.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <h3 class="text-xl font-bold">Manage Users</h3>
                <p class="text-gray-600">View, ban, or promote users</p>
            </a>
            <a href="messages.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <h3 class="text-xl font-bold">Manage Messages</h3>
                <p class="text-gray-600">View or delete messages</p>
            </a>
            <a href="reports.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <h3 class="text-xl font-bold">Manage Reports</h3>
                <p class="text-gray-600">View or resolve reports</p>
            </a>
        </div>
    </div>

    <!-- Include Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>