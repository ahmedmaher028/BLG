
<?php
require_once '../includes/auth.php';

require_admin();

$username = htmlspecialchars($_SESSION['username']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BLG Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

    <nav class="admin-navbar">

        <h2 class="admin-logo">BLG <span>Admin</span></h2>

        <div class="navbar-links">
            <a href="../index.php" class="home-btn">Home Page</a>

            <span class="welcome-text">
                Welcome, <strong><?= $username ?></strong>
            </span>

            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>

    </nav>

    <main class="admin-container">

        <section class="dashboard-header">
            <div>
                <p class="dashboard-label">ADMINISTRATION</p>
                <h1>Admin Dashboard</h1>
                <p class="subtitle">
                    Manage your blog, users, and content from one place.
                </p>
            </div>
        </section>

        <section class="admin-grid">

            <div class="admin-card">
                <div class="card-number">01</div>
                <h3>User Management</h3>
                <p>
                    View registered users and manage their account status.
                </p>
                <a href="users.php">Manage Users <span>→</span></a>
            </div>

            <div class="admin-card">
                <div class="card-number">02</div>
                <h3>Post Management</h3>
                <p>
                    Manage blog posts and their publishing status.
                </p>
                <a href="../posts/index.php">View Posts <span>→</span></a>
            </div>

            <div class="admin-card">
                <div class="card-number">03</div>
                <h3>Visit Website</h3>
                <p>
                    Return to your blog homepage and explore your website.
                </p>
                <a href="../index.php">Visit Homepage <span>→</span></a>
            </div>

        </section>

        <footer class="dashboard-footer">
            BLG Admin Panel &copy; <?= date('Y') ?>
        </footer>

    </main>

</body>
</html>
