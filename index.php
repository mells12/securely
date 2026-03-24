<?php
error_reporting(E_ALL); // Enable error reporting
ini_set('display_errors', 1); // Display errors

//echo "Debug: Root index.php loaded.<br>"; // Debugging

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    //echo "Debug: User is already logged in. User ID: " . $_SESSION['user_id'] . "<br>"; // Debugging
    if ($_SESSION['is_admin'] == 1) {
        //echo "Debug: User is an admin. Redirecting to admin/index.php.<br>"; // Debugging
        header("Location: admin/index.php");
    } else {
        //echo "Debug: User is not an admin. Redirecting to chat.php.<br>"; // Debugging
        header("Location: chat.php");
    }
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //echo "Debug: Form submitted.<br>"; // Debugging
    // Validate CSRF token
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $login_type = $_POST['login_type'] ?? 'user'; // Default to 'user'

    if (empty($username) || empty($password)) {
        $error = "All fields are required";
    } else {
        // Check if the user is rate-limited
        if (isRateLimited($pdo, $username)) {
            $error = "Too many login attempts. Please try again later.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                if ($user['is_banned']) {
                    $error = "Your account has been banned. Please contact support.";
                } elseif (password_verify($password, $user['password'])) {
                    // Validate the selected role
                    if (($login_type === 'admin' && $user['is_admin'] == 1) || ($login_type === 'user' && $user['is_admin'] == 0)) {
                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);

                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['is_admin'] = $user['is_admin'];

                        //echo "Debug: Login successful. User ID: " . $_SESSION['user_id'] . ", Admin: " . $_SESSION['is_admin'] . "<br>"; // Debugging

                        // Log login
                        logAction($pdo, $user['id'], 'user_login');

                        // Redirect based on login type and admin status
                        if ($login_type === 'admin' && $user['is_admin'] == 1) {
                            //echo "Debug: Redirecting to admin/index.php.<br>"; // Debugging
                            header("Location: admin/index.php");
                        } else {
                           // echo "Debug: Redirecting to chat.php.<br>"; // Debugging
                            header("Location: chat.php");
                        }
                        exit();
                    } else {
                        // Role validation failed
                        $error = "Invalid role selection. Please select the correct role.";
                    }
                } else {
                    // Log failed login attempt
                    logFailedLogin($pdo, $username);
                    $error = "Invalid username or password";
                }
            } else {
                // Log failed login attempt
                logFailedLogin($pdo, $username);
                $error = "Invalid username or password";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        body {
            background-image: url('uploads/a.jpg'); /* Relative path to your image */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="glass max-w-md w-full p-8 rounded-lg shadow-2xl">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-black">SECURELY</h1>
            <p class="text-black-200 mt-2">Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div>
                <label for="username" class="block text-sm font-medium text-black-200">Username</label>
                <input type="text" id="username" name="username" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-black-200">Password</label>
                <input type="password" id="password" name="password" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <div>
                <label for="login_type" class="block text-sm font-medium text-black-200">Login as:</label>
                <select id="login_type" name="login_type" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div>
                <button type="submit"
                    class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-300">
                    Sign in
                </button>
            </div>
        </form>

        <div class="mt-6 text-center space-y-2">
            <p class="text-sm text-black-200">
                Don't have an account? 
                <a href="register.php" class="font-medium text-blue-400 hover:text-blue-300 transition duration-300">
                    Register here
                </a>
            </p>
            <p class="text-sm text-black-200">
                Forgot your password? 
                <a href="forgot_password.php" class="font-medium text-blue-400 hover:text-blue-300 transition duration-300">
                    Reset it here
                </a>
            </p>
        </div>
    </div>
  
</body>
</html>