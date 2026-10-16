
<?php

require_once '../config/database.php';
require_once '../includes/mailer.php';

session_start();

$error = '';
$success = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {

        $error = "All fields are required.";

    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {

        $error = "Invalid username.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {

        $error = "Invalid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";

    } else {

        $sql = "SELECT id FROM users
                WHERE username = :username OR email = :email";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'username' => $username,
            'email' => $email
        ]);

        if ($stmt->fetch()) {

            $error = "Username or email already exists.";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Generate verification token
            $verificationToken = bin2hex(random_bytes(32));

            // Hash token before storing it
            $hashedToken = hash('sha256', $verificationToken);

            // Token expires after 24 hours
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            // Insert user with verification token
            $sql = "INSERT INTO users
                    (username, email, password,
                     email_verification_token, email_verification_expires)
                    VALUES
                    (:username, :email, :password, :token, :expires)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $hashedPassword,
                'token' => $hashedToken,
                'expires' => $expiresAt
            ]);

            // Create verification link
            $config = require '../config/mail.php';

            $verificationLink = $config['base_url']
                . '/auth/verify-email.php?token='
                . urlencode($verificationToken);

            // Email content
            $emailBody = "
                <h2>Welcome to BLG!</h2>

                <p>Hello " . htmlspecialchars($username) . ",</p>

                <p>Thank you for creating an account.</p>

                <p>Please click the link below to verify your email:</p>

                <p>
                    <a href='" . htmlspecialchars($verificationLink) . "'>
                        Verify My Email
                    </a>
                </p>

                <p>This link expires in 24 hours.</p>

                <p>If you did not create this account, ignore this email.</p>
            ";

            // Send verification email
            $sent = send_email(
                $email,
                $username,
                'Verify Your BLG Account',
                $emailBody
            );

            if ($sent) {

                $success = "Registration successful! Please check your email to verify your account.";

                $username = '';
                $email = '';

            } else {

                $success = "Your account was created, but the verification email could not be sent. Please try again later.";

                $username = '';
                $email = '';
            }
        }
    }
}

?>

<!-- HTML STARTS HERE -->

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Create Account</h1>
        <p>Join our blog community.</p>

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

            <label>Username</label>

            <input
                type="text"
                name="username"
                value="<?= htmlspecialchars($username) ?>"
                required
            >

            <label>Email</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($email) ?>"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                minlength="8"
                required
            >

            <button type="submit">Register</button>

        </form>

        <p>Already have an account?

            <a href='login.php'>Login</a>

        </p>

    </div>

</body>
</html>
