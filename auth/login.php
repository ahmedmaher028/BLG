
<?php

session_start();

require_once '../config/database.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate fields
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Find user by email
        $sql = "SELECT * FROM users WHERE email = :email";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check password and account status
        if ($user && password_verify($password, $user['password'])
            && $user['status'] == 'active') {

            // Check email verification
            if ($user['email_verification_token'] !== null) {

                $error = "Please verify your email before logging in.";

            } else {

                // Regenerate session ID for security
                session_regenerate_id(true);

                // Store user information in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header("Location: ../index.php");
                exit;
            }

        } else {
            $error = "Invalid email or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

    <div class="auth-container">

        <h1>Welcome Back</h1>

        <p>Login to continue to your blog.</p>

        <?php if (!empty($error)): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>

                <?php if ($error == "Please verify your email before logging in."): ?>
                    <br>
                    <a href="resend-verification.php">Resend verification email</a>
                <?php endif; ?>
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

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">Login</button>

        </form>

        <p>
            Forgot your password?
            <a href="forgot-password.php" style="color: #3498db;">Reset Password</a>
        </p>

        <p>
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

    </div>

</body>
</html>
