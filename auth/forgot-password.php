
<?php

require_once '../config/database.php';
require_once '../includes/mailer.php';

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = trim($_POST['email'] ?? '');

    // Validate email
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Find user by email
        $sql = "SELECT id, username, email
                FROM users
                WHERE email = :email";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {

            // Generate password reset token
            $resetToken = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $resetToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            // Save reset token and expiration
            $sql = "UPDATE users
                    SET password_reset_token = :token,
                        password_reset_expires = :expires
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'token' => $hashedToken,
                'expires' => $expiresAt,
                'id' => $user['id']
            ]);

            // Create password reset link
            $config = require '../config/mail.php';

            $resetLink = $config['base_url']
                . '/auth/reset-password.php?token='
                . urlencode($resetToken);

            // Email content
            $emailBody = "
                <h2>Hello " . htmlspecialchars($user['username']) . "!</h2>
                <p>We received a request to reset your password.</p>
                <p>
                    <a href='" . htmlspecialchars($resetLink) . "'>
                        Reset My Password
                    </a>
                </p>
                <p>This link will expire in one hour.</p>
                <p>If you did not request a password reset, you can ignore this email.</p>
            ";

            // Send password reset email
            if (send_email(
                $user['email'],
                $user['username'],
                'Reset Your BLG Password',
                $emailBody
            )) {
                $success = "If an account exists with this email, a password reset link has been sent.";
            } else {
                error_log('Could not send password reset email for user ID: ' . $user['id']);
                $error = "We couldn't send the reset email. Please try again later.";
            }

        } else {
            // Use the same message to avoid revealing registered emails
            $success = "If an account exists with this email, a password reset link has been sent.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Forgot Password?</h1>

        <p>Enter your email address to receive a password reset link.</p>

        <?php if (!empty($error)): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <p class="success">
                <?= htmlspecialchars($success) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                value="<?= htmlspecialchars($email) ?>"
                required
            >

            <button type="submit">Send Reset Link</button>

        </form>

        <p>
            <a href="login.php">Back to Login</a>
        </p>

    </div>

</body>
</html>
