
<?php

require_once '../config/database.php';

$error = '';
$success = '';

$token = $_GET['token'] ?? '';

$user = null;

// Validate reset token
if (empty($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {

    $error = "Invalid password reset link.";

} else {

    $hashedToken = hash('sha256', $token);

    // Find user with this reset token
    $sql = "SELECT id, password_reset_expires
            FROM users
            WHERE password_reset_token = :token";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['token' => $hashedToken]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        $error = "Invalid or already used password reset link.";

    } elseif (strtotime($user['password_reset_expires']) <= time()) {

        $error = "This password reset link has expired. Please request a new one.";

    }
}

// Process new password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate passwords
    if (empty($password) || empty($confirmPassword)) {

        $error = "Please fill in all fields.";

    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        // Hash new password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Update password and clear reset token
        $sql = "UPDATE users
                SET password = :password,
                    password_reset_token = NULL,
                    password_reset_expires = NULL
                WHERE id = :id
                AND password_reset_token = :token";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'password' => $hashedPassword,
            'id' => $user['id'],
            'token' => $hashedToken
        ]);

        if ($stmt->rowCount() === 1) {

            $success = "Your password has been reset successfully. You can now log in.";

        } else {

            $error = "This password reset link is no longer valid. Please request a new one.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Reset Password</h1>

        <p>Enter your new password below.</p>

        <?php if (!empty($error)): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($success)): ?>

            <p class="success">
                <?= htmlspecialchars($success) ?>
            </p>

            <p>
                <a href="login.php">Go to Login</a>
            </p>

        <?php elseif (empty($error)): ?>

            <form method="POST" action="">

                <label>New Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your new password"
                    minlength="8"
                    required
                >

                <label>Confirm New Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Confirm your new password"
                    minlength="8"
                    required
                >

                <button type="submit">Reset Password</button>

            </form>

        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p>
                <a href="forgot-password.php">Request a new reset link</a>
            </p>
        <?php endif; ?>

    </div>

</body>
</html>
