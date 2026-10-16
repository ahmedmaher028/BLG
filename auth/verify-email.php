
<?php

require_once '../config/database.php';

$error = '';
$success = '';

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {

    $error = "Invalid verification link.";

} elseif (!preg_match('/^[a-f0-9]{64}$/', $token)) {

    $error = "Invalid verification link.";

} else {

    // Hash the received token
    $hashedToken = hash('sha256', $token);

    // Find the user with this verification token
    $sql = "SELECT id, email_verification_expires
            FROM users
            WHERE email_verification_token = :token";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'token' => $hashedToken
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        $error = "Invalid or already used verification link.";

    } elseif (strtotime($user['email_verification_expires']) < time()) {

        $error = "This verification link has expired. Please request a new one.";

    } else {

        // Verify the user's email
        $sql = "UPDATE users
                SET email_verification_token = NULL,
                    email_verification_expires = NULL
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'id' => $user['id']
        ]);

        $success = "Your email has been verified successfully! You can now log in.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Email Verification</h1>

        <?php if (!empty($error)): ?>

            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>

            <p>
                <a href="resend-verification.php">Resend verification email</a>
            </p>

        <?php endif; ?>

        <?php if (!empty($success)): ?>

            <p class="success">
                <?= htmlspecialchars($success) ?>
            </p>

            <p>
                <a href="login.php">Login</a>
            </p>

        <?php endif; ?>

    </div>

</body>
</html>
