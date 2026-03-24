<?php

// User authentication functions
function registerUser($pdo, $username, $email, $password) {
    // Input validation
    if (!validateUsername($username)) {
        return ['error' => 'Username must be 3-20 characters and contain only letters, numbers, and underscores.'];
    }
    if (!validateEmail($email)) {
        return ['error' => 'Invalid email address.'];
    }
    if (!validatePassword($password)) {
        return ['error' => 'Password must be at least 8 characters long and include uppercase, lowercase, numbers, and special characters.'];
    }

    try {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            return ['error' => 'Username already exists'];
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            return ['error' => 'Email already exists'];
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$username, $email, $hashed_password]);

        // Log registration
        logAction($pdo, $pdo->lastInsertId(), 'user_registered');

        return [
            'success' => true,
            'user_id' => $pdo->lastInsertId()
        ];
    } catch (PDOException $e) {
        error_log('Registration failed: ' . $e->getMessage());
        return ['error' => 'Registration failed. Please try again.'];
    }
}

function loginUser($pdo, $username, $password) {
    try {
        // Check if the user is rate-limited
        if (isRateLimited($pdo, $username)) {
            return ['error' => 'Too many login attempts. Please try again later.'];
        }

        $stmt = $pdo->prepare("
            SELECT id, username, password, is_admin, is_banned 
            FROM users 
            WHERE username = ?
        ");
        $stmt->execute([$username]);

        if ($user = $stmt->fetch()) {
            if ($user['is_banned']) {
                return ['error' => 'Your account has been banned'];
            }

            if (password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = $user['is_admin'];

                // Update last activity
                updateLastActivity($pdo, $user['id']);

                // Log successful login
                logAction($pdo, $user['id'], 'login_success');

                return ['success' => true];
            }
        }

        // Log failed login attempt
        logFailedLogin($pdo, $username);
        logAction($pdo, null, 'login_failed', "Username: $username");

        return ['error' => 'Invalid username or password'];
    } catch (PDOException $e) {
        error_log('Login failed: ' . $e->getMessage());
        return ['error' => 'Login failed. Please try again.'];
    }
}

function isAdmin() {
    // Check if the user is logged in and is an admin
    if (isset($_SESSION['user_id']) && isset($_SESSION['is_admin'])) {
        return $_SESSION['is_admin'] == 1; // Return true if the user is an admin
    }
    return false; // Return false if the user is not logged in or not an admin
}

function logFailedLogin($pdo, $username) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (username, attempt_time)
            VALUES (?, NOW())
        ");
        $stmt->execute([$username]);
    } catch (PDOException $e) {
        error_log('Failed to log failed login attempt: ' . $e->getMessage());
    }
}

function logAction($pdo, $user_id, $action, $details = null) {
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];

        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $action, $details, $ip_address, $user_agent]);
    } catch (PDOException $e) {
        error_log('Failed to log action: ' . $e->getMessage());
    }
}

function updateLastActivity($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_sessions (user_id, last_activity)
            VALUES (?, NOW())
            ON DUPLICATE KEY UPDATE last_activity = NOW()
        ");
        $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        error_log('Failed to update last activity: ' . $e->getMessage());
    }
}

// Message handling functions
function sendMessage($pdo, $sender_id, $receiver_id, $message) {
    // Validate message length
    if (strlen($message) > 1000) {
        return ['error' => 'Message is too long. Maximum 1000 characters allowed.'];
    }

    try {
        // Check for blocked words
        if (containsBlockedWords($pdo, $message)) {
            logAction($pdo, $sender_id, 'message_blocked', 'Message contained blocked words');
            return ['error' => 'Message contains inappropriate content'];
        }

        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, message)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$sender_id, $receiver_id, $message]);

        // Log message sent
        logAction($pdo, $sender_id, 'message_sent', "Receiver ID: $receiver_id");

        return ['success' => true, 'message_id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        error_log('Failed to send message: ' . $e->getMessage());
        return ['error' => 'Failed to send message. Please try again.'];
    }
}

function containsBlockedWords($pdo, $message) {
    try {
        // Fetch blocked words from the database
        $stmt = $pdo->query("SELECT word FROM blocked_words");
        $blocked_words = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Convert the message to lowercase for case-insensitive comparison
        $message_lower = strtolower($message);

        // Check if the message contains any blocked words
        foreach ($blocked_words as $word) {
            if (stripos($message_lower, strtolower($word)) !== false) {
                return true; // Message contains a blocked word
            }
        }

        return false; // Message is clean
    } catch (PDOException $e) {
        error_log('Error checking blocked words: ' . $e->getMessage());
        return false;
    }
}

function unsendMessage($pdo, $id, $user_id) {
    try {
        // Check if the message exists and belongs to the user
        $stmt = $pdo->prepare("SELECT id FROM messages WHERE id = ? AND sender_id = ?");
        $stmt->execute([$id, $user_id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$message) {
            return ['status' => 'error', 'message' => 'Message not found or you do not have permission to unsend it.'];
        }

        // Mark the message as deleted (soft delete)
        $stmt = $pdo->prepare("UPDATE messages SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$id]);

        return ['status' => 'success', 'message' => 'Message unsent successfully.'];
    } catch (PDOException $e) {
        error_log('Failed to unsend message: ' . $e->getMessage());
        return ['status' => 'error', 'message' => 'Failed to unsend message.'];
    }
}
// Function to send password reset email
function sendPasswordResetEmail($user_email, $user_id) {
    global $pdo;

    // Generate a random token
    $token = bin2hex(random_bytes(16)); // 32-character token
    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expiration time

    // Store the token in the database
    $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $token, $expires_at]);

    // Create the reset link
    $reset_link = SITE_URL . "/reset_password.php?token=" . urlencode($token);

    // Send the email using MailHog
    $subject = "Reset your password";
    $message = "Click here to reset your password: " . $reset_link;

    // Use the mail function to send the email
    mail($user_email, $subject, $message);

    return true;
}

function containsBannedWords($message, $banned_words) {
    $message = strtolower($message); // Case-insensitive comparison

    // Check for exact matches of banned words or phrases
    foreach ($banned_words as $word => $value) {
        if (strpos($message, $word) !== false) {
            return true; // Banned word or phrase found
        }
    }

    return false; // No banned words found
}

function timeAgo($timestamp) {
    $currentTime = new DateTime();
    $messageTime = new DateTime($timestamp);
    $interval = $currentTime->diff($messageTime);

    if ($interval->y > 0) {
        return $interval->y . 'y ago';
    } elseif ($interval->m > 0) {
        return $interval->m . 'm ago';
    } elseif ($interval->d > 0) {
        return $interval->d . 'd ago';
    } elseif ($interval->h > 0) {
        return $interval->h . 'h ago';
    } elseif ($interval->i > 0) {
        return $interval->i . 'm ago';
    } else {
        return 'just now';
    }
}

// Utility functions
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateUsername($username) {
    return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username);
}

function validatePassword($password) {
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password);
}

function isRateLimited($pdo, $username) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM login_attempts 
            WHERE username = ? AND attempt_time > NOW() - INTERVAL 1 HOUR
        ");
        $stmt->execute([$username]);
        $attempts = $stmt->fetchColumn();

        return $attempts >= 5; // Allow 5 attempts per hour
    } catch (PDOException $e) {
        error_log('Error checking rate limit: ' . $e->getMessage());
        return false;
    }
}

function generateRandomToken($length = 32) {
    return bin2hex(random_bytes($length));
}
?>