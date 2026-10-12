
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

require_admin();

$username = htmlspecialchars($_SESSION['username']);

// Get dashboard statistics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();

$publishedPosts = $pdo->query("
    SELECT COUNT(*) FROM posts WHERE status = 'published'
")->fetchColumn();

$draftPosts = $pdo->query("
    SELECT COUNT(*) FROM posts WHERE status = 'draft'
")->fetchColumn();

$archivedPosts = $pdo->query("
    SELECT COUNT(*) FROM posts WHERE status = 'archived'
")->fetchColumn();

$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

$totalTags = $pdo->query("SELECT COUNT(*) FROM tags")->fetchColumn();

$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes")->fetchColumn();

$totalComments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();

$publishedComments = $pdo->query("
    SELECT COUNT(*) FROM comments WHERE status = 'published'
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>
<body>

    <!-- Admin Navbar -->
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

        <!-- Dashboard Header -->
        <section class="dashboard-header">

            <div>
                <p class="dashboard-label">ADMINISTRATION / OVERVIEW</p>

                <h1>Dashboard Overview</h1>

                <p class="subtitle">
                    Welcome back, <?= $username ?>.
                    Here's what's happening with your blog.
                </p>
            </div>

            <div class="dashboard-date">
                <?= date('F d, Y') ?>
            </div>

        </section>


        <!-- Statistics -->
        <section class="statistics-section">

            <div class="section-heading">
                <div>
                    <h2>Blog Statistics</h2>
                    <p>Your blog activity at a glance.</p>
                </div>
            </div>

            <div class="statistics-grid">

                <div class="stat-card stat-blue">
                    <div class="stat-icon">US</div>
                    <p>Total Users</p>
                    <h3><?= number_format($totalUsers) ?></h3>
                    <span>Registered accounts</span>
                </div>

                <div class="stat-card stat-purple">
                    <div class="stat-icon">PO</div>
                    <p>Total Posts</p>
                    <h3><?= number_format($totalPosts) ?></h3>
                    <span>All blog posts</span>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-icon">PU</div>
                    <p>Published Posts</p>
                    <h3><?= number_format($publishedPosts) ?></h3>
                    <span>Visible to readers</span>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-icon">DR</div>
                    <p>Draft Posts</p>
                    <h3><?= number_format($draftPosts) ?></h3>
                    <span>Waiting for publication</span>
                </div>

                <div class="stat-card stat-red">
                    <div class="stat-icon">AR</div>
                    <p>Archived Posts</p>
                    <h3><?= number_format($archivedPosts) ?></h3>
                    <span>Archived content</span>
                </div>

                <div class="stat-card stat-cyan">
                    <div class="stat-icon">CA</div>
                    <p>Categories</p>
                    <h3><?= number_format($totalCategories) ?></h3>
                    <span>Content categories</span>
                </div>

                <div class="stat-card stat-pink">
                    <div class="stat-icon">TG</div>
                    <p>Tags</p>
                    <h3><?= number_format($totalTags) ?></h3>
                    <span>Content tags</span>
                </div>

                <div class="stat-card stat-yellow">
                    <div class="stat-icon">LK</div>
                    <p>Total Likes</p>
                    <h3><?= number_format($totalLikes) ?></h3>
                    <span>Post likes</span>
                </div>

                <div class="stat-card stat-indigo">
                    <div class="stat-icon">CM</div>
                    <p>Total Comments</p>
                    <h3><?= number_format($totalComments) ?></h3>
                    <span><?= number_format($publishedComments) ?> published</span>
                </div>

            </div>

        </section>


        <!-- Management -->
        <section class="management-section">

            <div class="section-heading">
                <div>
                    <h2>Management Center</h2>
                    <p>Choose an area to manage your blog.</p>
                </div>
            </div>

            <div class="admin-grid">

                <div class="admin-card">
                    <span class="card-number">01</span>
                    <h3>User Management</h3>
                    <p>View registered users and manage their account status.</p>
                    <a href="users.php">Manage Users <span>→</span></a>
                </div>

                <div class="admin-card">
                    <span class="card-number">02</span>
                    <h3>Post Management</h3>
                    <p>Review posts and manage their publishing status.</p>
                    <a href="posts.php">Manage Posts <span>→</span></a>
                </div>

                <div class="admin-card">
                    <span class="card-number">03</span>
                    <h3>Categories</h3>
                    <p>Create, edit, and organize your blog categories.</p>
                    <a href="categories.php">Manage Categories <span>→</span></a>
                </div>

                <div class="admin-card">
                    <span class="card-number">04</span>
                    <h3>Tags</h3>
                    <p>Manage tags used to organize and discover posts.</p>
                    <a href="tags.php">Manage Tags <span>→</span></a>
                </div>

                <div class="admin-card">
                    <span class="card-number">05</span>
                    <h3>Comments</h3>
                    <p>Review comments and moderate published content.</p>
                    <a href="comments.php">Manage Comments <span>→</span></a>
                </div>

                <div class="admin-card">
                    <span class="card-number">06</span>
                    <h3>Visit Website</h3>
                    <p>See your blog as your visitors experience it.</p>
                    <a href="../index.php">Visit Homepage <span>→</span></a>
                </div>

            </div>

        </section>

        <footer class="dashboard-footer">
            BLG Admin Panel &copy; <?= date('Y') ?>
            <span>Built to manage your blog.</span>
        </footer>

    </main>

</body>
</html>
