<?php
//echo "Debug: Navbar loaded.<br>"; // Debugging
?>
<nav class="bg-pink-600 p-4 text-white shadow-md">
    <div class="container mx-auto flex justify-between items-center">
        <!-- Left Side: Admin Panel Title -->
        <h1 class="text-2xl font-bold">Admin Panel</h1>

        <!-- Right Side: Navigation Links -->
        <ul class="flex space-x-4">
            <!-- Admin Dashboard Link -->
            <li><a href="index.php" class="text-white hover:text-gray-200"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <!-- Manage Users Link -->
            <li><a href="users.php" class="text-white hover:text-gray-200"><i class="fas fa-users"></i> Manage Users</a></li>
            <!-- Manage Messages Link -->
            <li><a href="messages.php" class="text-white hover:text-gray-200"><i class="fas fa-envelope"></i> Manage Messages</a></li>
            <!-- Manage Reports Link -->
            <li><a href="reports.php" class="text-white hover:text-gray-200"><i class="fas fa-flag"></i> Manage Reports</a></li>
            <!-- Logout Link -->
            <li><a href="logout.php" class="text-white hover:text-gray-200"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</nav>