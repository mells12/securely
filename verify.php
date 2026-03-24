    <?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$message = '';
$status = '';

if (isset($_GET['token'])) {
    $token = sanitizeInput($_GET['token']);
    
    try {
        // Find user with this token
        $stmt = $pdo->prepare("SELECT id, created_at FROM users WHERE verification_token = ? AND is_verified = 0");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Check if the token is expired (e.g., 24 hours)
            $token_age = time() - strtotime($user['created_at']);
            if ($token_age > 86400) { // 24 hours in seconds
                $status = 'error';
                $message = "Verification token has expired. Please request a new one.";
            } else {
                // Update user as verified
                $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
                if ($stmt->execute([$user['id']])) {
                    $status = 'success';
                    $message = "Email verified successfully! You can now login to your account.";
                } else {
                    $status = 'error';
                    $message = "Verification failed. Please try again.";
                }
            }
        } else {
            $status = 'error';
            $message = "Invalid verification token or account already verified.";
        }
    } catch (PDOException $e) {
        $status = 'error';
        $message = "Database error: " . $e->getMessage();
    }
} else {
    $status = 'error';
    $message = "No verification token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">SECURELY</h1>
                <p class="text-gray-600">Email Verification</p>
            </div>

            <div class="<?php echo $status === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($message); ?>
            </div>

            <?php if ($status === 'success'): ?>
                <div class="text-center mt-6">
                    <a href="login.php" 
                       class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Go to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>