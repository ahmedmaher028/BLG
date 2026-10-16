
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

    } elseif (strlen($email) > 100) {

        $error = "Email address is too long.";

    } else {

        // Find user by email
        $sql = "SELECT id, username, email, email_verification_token
                FROM users
                WHERE email = :email";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {

            $error = "No account was found with this email address.";

        } elseif ($user['email_verification_token'] === null) {

            $error = "This email address has already been verified. You can log in.";

        } else {

            // Generate a new verification token
            $verificationToken = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $verificationToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            // Update verification token and expiration
            $sql = "UPDATE users
                    SET email_verification_token = :token,
                        email_verification_expires = :expires
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'token' => $hashedToken,
                'expires' => $expiresAt,
                'id' => $user['id']
            ]);

            // Create verification link
            $config = require '../config/mail.php';

            $verificationLink = $config['base_url']
                . '/auth/verify-email.php?token='
                . urlencode($verificationToken);

            // Email content
            $emailBody = "
                <h2>Hello " . htmlspecialchars($user['username']) . "!</h2>
                <p>Here is your new email verification link.</p>
                <p>
                    <a href='" . htmlspecialchars($verificationLink) . "'>
                        Verify My Email
                    </a>
                </p>
                <p>This link will expire in 24 hours.</p>
            ";

            // Send verification email
            if (send_email(
                $user['email'],
                $user['username'],
                'New Email Verification Link - BLG',
                $emailBody
            )) {

                $success = "A new verification email has been sent. Please check your inbox.";

            } else {

                $error = "We couldn't send the verification email. Please try again later.";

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

    <title>Resend Verification Email</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Resend Verification Email</h1>

        <p>Enter your email address to request a new verification link.</p>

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

            <button type="submit">Resend Verification Email</button>

        </form>

        <p>
            <a href="login.php">Back to Login</a>
        </p>

    </div>

</body>
</html>
