<?php

require_once '../config/database.php';

session_start();

 

$error = '';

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

 

            $sql = "INSERT INTO users (username, email, password)

                    VALUES (:username, :email, :password)";

 

            $stmt = $pdo->prepare($sql);

            $stmt->execute([

                'username' => $username,

                'email' => $email,

                'password' => $hashedPassword

            ]);

 

            header("Location: login.php");

            exit;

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