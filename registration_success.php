<?php
session_start();

// Check if the user was redirected from a successful registration
if (!isset($_SESSION['registration_success'])) {
    header("Location: index.php");
    exit();
}

// Clear the session variable
unset($_SESSION['registration_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="glass max-w-md w-full p-8 rounded-lg shadow-2xl">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-black">Registration Successful!</h1>
            <p class="text-black-200 mt-2">Please verify your email to complete the registration process.</p>
        </div>

        <div class="text-center">
            <p class="text-sm text-black-200">
                Click the link below to verify your email:
            </p>
            <a href="http://localhost:8025/" target="_blank" class="mt-4 inline-block text-blue-500 hover:text-blue-700">
                Verify Email
            </a>
        </div>

        <div class="mt-6 text-center space-y-2">
            <p class="text-sm text-black-200">
                Already verified? 
                <a href="index.php" class="font-medium text-blue-400 hover:text-blue-300 transition duration-300">
                    Login here
                </a>
            </p>
        </div>
    </div>
</body>
</html>