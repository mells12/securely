<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require 'vendor/autoload.php'; // Include PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phoneNumber = sanitizeInput($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate all fields
    $errors = [];
    if (empty($firstName)) {
        $errors[] = "First name is required.";
    }
    if (empty($lastName)) {
        $errors[] = "Last name is required.";
    }
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required.";
    }
    if (empty($phoneNumber) || !preg_match('/^\+\d{1,3}\d{9,15}$/', $phoneNumber)) {
        $errors[] = "Valid phone number with country code is required (e.g., +1234567890).";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }
    if (!validatePassword($password)) {
        $errors[] = "Password must be at least 8 characters long and include uppercase, lowercase, numbers, and special characters.";
    }

    if (empty($errors)) {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $existingUser = $stmt->fetch();

        if ($existingUser) {
            $errors[] = "Username or email already exists.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Generate a verification token
            $token = bin2hex(random_bytes(32));

            // Insert the user into the database
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, username, email, phone_number, password, verification_token, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$firstName, $lastName, $username, $email, $phoneNumber, $hashed_password, $token]);

            // Send verification email using PHPMailer
            $mail = new PHPMailer(true);

            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'localhost'; // MailHog SMTP server
                $mail->Port = 1025; // MailHog SMTP port
                $mail->SMTPAuth = false;

                // Recipients
                $mail->setFrom('noreply@securely.com', 'SECURELY');
                $mail->addAddress($email, $username);

                // Content
                $mail->isHTML(false);
                $mail->Subject = 'Verify your SECURELY account';
                $mail->Body = "Hello $username,\n\n";
                $mail->Body .= "Please click the following link to verify your account:\n";
                $mail->Body .= "http://localhost/securely/verify.php?token=$token\n\n";
                $mail->Body .= "If you didn't create this account, please ignore this email.\n\n";
                $mail->Body .= "Best regards,\nSECURELY Team";

                $mail->send();
                echo "Debug: Verification email sent.<br>"; // Debugging

                // Redirect to the registration success page
                $_SESSION['registration_success'] = true;
                header("Location: registration_success.php");
                exit();
            } catch (Exception $e) {
                $errors[] = "Failed to send verification email. Error: " . $mail->ErrorInfo;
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
    <title>Register - SECURELY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .focus-primary:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.5);
        }
        .validation-message {
            font-size: 0.875rem; /* text-sm */
            margin-top: 0.25rem; /* mt-1 */
        }
        .validation-message.valid {
            color: #10b981; /* text-green-500 */
        }
        .validation-message.invalid {
            color: #ef4444; /* text-red-500 */
        }
        body {
            background-image: url('uploads/7121.jpg'); /* Relative path to your image */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center bg-gray-100">

    <div class="glass max-w-md w-full p-8 rounded-lg shadow-2xl">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-black">SECURELY</h1>
            <p class="text-gray-600 mt-2">Create your account</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <!-- First Name -->
            <div>
                <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
                <input type="text" id="first_name" name="first_name" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <!-- Last Name -->
            <div>
                <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                <input type="text" id="last_name" name="last_name" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                <input type="text" id="username" name="username" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" id="email" name="email" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <!-- Phone Number -->
            <div>
                <label for="phone_number" class="block text-sm font-medium text-gray-700">Phone Number (with country code)</label>
                <input type="text" id="phone_number" name="phone_number" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="+1234567890">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" id="password" name="password" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <div id="password-validation" class="validation-message">
                    Password must be at least 8 characters long and include:
                    <ul class="list-disc list-inside">
                        <li id="length" class="invalid">At least 8 characters</li>
                        <li id="uppercase" class="invalid">Uppercase letters (A-Z)</li>
                        <li id="lowercase" class="invalid">Lowercase letters (a-z)</li>
                        <li id="number" class="invalid">Numbers (0-9)</li>
                        <li id="special" class="invalid">Special characters (!@#$%^&*)</li>
                    </ul>
                </div>
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required
                    class="mt-1 block w-full px-4 py-3 bg-white/20 text-black placeholder-gray-300 border border-gray-300/20 rounded-lg focus-primary focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <div id="confirm-password-validation" class="validation-message"></div>
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" id="submit-button" disabled
                    class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-300">
                    Register
                </button>
            </div>
        </form>

        <div class="mt-6 text-center space-y-2">
            <p class="text-sm text-gray-600">
                Already have an account? 
                <a href="index.php" class="font-medium text-blue-400 hover:text-blue-300 transition duration-300">
                    Login here
                </a>
            </p>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const submitButton = document.getElementById('submit-button');
        const passwordValidation = document.getElementById('password-validation');
        const confirmPasswordValidation = document.getElementById('confirm-password-validation');

        const validationCriteria = {
            length: /.{8,}/,
            uppercase: /[A-Z]/,
            lowercase: /[a-z]/,
            number: /\d/,
            special: /[!@#$%^&*]/,
        };

        // Function to validate password
        function validatePassword(password) {
            const results = {};
            for (const [key, regex] of Object.entries(validationCriteria)) {
                results[key] = regex.test(password);
            }
            return results;
        }

        // Function to update validation messages
        function updateValidationMessages(results) {
            for (const [key, isValid] of Object.entries(results)) {
                const element = document.getElementById(key);
                if (isValid) {
                    element.classList.remove('invalid');
                    element.classList.add('valid');
                } else {
                    element.classList.remove('valid');
                    element.classList.add('invalid');
                }
            }
        }

        // Function to check if all criteria are met
        function isPasswordValid(results) {
            return Object.values(results).every(Boolean);
        }

        // Function to validate confirm password
        function validateConfirmPassword(password, confirmPassword) {
            if (confirmPassword === '') {
                confirmPasswordValidation.textContent = '';
                return false;
            } else if (password === confirmPassword) {
                confirmPasswordValidation.textContent = 'Passwords match.';
                confirmPasswordValidation.classList.remove('invalid');
                confirmPasswordValidation.classList.add('valid');
                return true;
            } else {
                confirmPasswordValidation.textContent = 'Passwords do not match.';
                confirmPasswordValidation.classList.remove('valid');
                confirmPasswordValidation.classList.add('invalid');
                return false;
            }
        }

        // Event listener for password input
        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const results = validatePassword(password);
            updateValidationMessages(results);

            const isPasswordValidResult = isPasswordValid(results);
            const isConfirmPasswordValid = validateConfirmPassword(password, confirmPasswordInput.value);

            submitButton.disabled = !(isPasswordValidResult && isConfirmPasswordValid);
        });

        // Event listener for confirm password input
        confirmPasswordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            const isConfirmPasswordValid = validateConfirmPassword(password, confirmPassword);

            const results = validatePassword(password);
            const isPasswordValidResult = isPasswordValid(results);

            submitButton.disabled = !(isPasswordValidResult && isConfirmPasswordValid);
        });
    </script>
</body>
</html>