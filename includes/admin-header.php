
<?php

$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$extraStyles = $extraStyles ?? [];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG. Admin - <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="../assets/css/header_footer.css">

    <?php foreach ($extraStyles as $style): ?>
        <link rel="stylesheet" href="../<?= htmlspecialchars($style) ?>">
    <?php endforeach; ?>

</head>

<body>

    <nav class="admin-navbar">

        <a href="dashboard.php" class="admin-logo">
            BLG<span>.</span> Admin
        </a>

        <div class="navbar-links">

            <a href="dashboard.php"
               class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                Dashboard
            </a>

            <a href="users.php"
               class="<?= $activePage === 'users' ? 'active' : '' ?>">
                Users
            </a>

            <a href="posts.php"
               class="<?= $activePage === 'posts' ? 'active' : '' ?>">
                Posts
            </a>

            <a href="categories.php"
               class="<?= $activePage === 'categories' ? 'active' : '' ?>">
                Categories
            </a>

            <a href="tags.php"
               class="<?= $activePage === 'tags' ? 'active' : '' ?>">
                Tags
            </a>

            <a href="comments.php"
               class="<?= $activePage === 'comments' ? 'active' : '' ?>">
                Comments
            </a>

            <div class="admin-nav-actions">

                <a href="../index.php" class="home-btn">
                    Home Page
                </a>

                <a href="../auth/logout.php" class="logout-btn">
                    Logout
                </a>

            </div>

        </div>

    </nav>
