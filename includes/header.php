
<?php
// Default values if a page does not define them
$pageTitle = $pageTitle ?? 'Home';
$basePath = $basePath ?? '';
$activePage = $activePage ?? '';
$extraStyles = $extraStyles ?? [];

$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG - <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">

    <?php foreach ($extraStyles as $style): ?>
        <link rel="stylesheet" href="<?= $basePath . $style ?>">
    <?php endforeach; ?>

</head>

<body>

    <nav class="navbar">

        <a href="<?= $basePath ?>index.php" class="logo">BLG<span>.</span></a>

        <div class="nav-links">

            <a href="<?= $basePath ?>index.php"
               class="<?= $activePage === 'home' ? 'active' : '' ?>">
                Home
            </a>

            <a href="<?= $basePath ?>posts/index.php"
               class="<?= $activePage === 'posts' ? 'active' : '' ?>">
                Posts
            </a>

            <?php if ($isLoggedIn): ?>

                <span class="nav-user">
                    Hello, <?= htmlspecialchars($username) ?>
                </span>

                <a href="<?= $basePath ?>profile/index.php" class="settings-btn">
                    Settings
                </a>

                <a href="<?= $basePath ?>auth/logout.php" class="logout-btn">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= $basePath ?>auth/login.php" class="login-btn">
                    Login
                </a>

                <a href="<?= $basePath ?>auth/register.php" class="register-btn">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

    </nav>
