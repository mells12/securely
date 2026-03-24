<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md text-center">
        <h1 class="text-2xl font-bold text-red-600 mb-4">403 - Access Denied</h1>
        <p class="text-gray-700">You do not have permission to access this page.</p>
        <a href="../index.php" class="mt-4 inline-block text-blue-500 hover:text-blue-700">Return to Login</a>
    </div>
</body>
</html>