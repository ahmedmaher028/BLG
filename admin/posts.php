
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_admin();

// Get all posts
$sql = "SELECT posts.*, users.username, categories.name AS category_name
        FROM posts
        JOIN users ON posts.user_id = users.id
        LEFT JOIN categories ON posts.category_id = categories.id
        ORDER BY posts.created_at DESC";

$stmt = $pdo->query($sql);

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Posts - BLG Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-posts.css">

</head>

<body>

    <!-- Admin Navbar -->
    <nav class="admin-navbar">

        <h2 class="admin-logo">BLG Admin</h2>

        <div class="navbar-links">

            <a href="dashboard.php">Dashboard</a>

            <a href="../index.php" class="home-btn">Home Page</a>

            <a href="../auth/logout.php" class="logout-btn">Logout</a>

        </div>

    </nav>


    <!-- Main Content -->
    <main class="posts-container">

        <div class="posts-header">

            <div>

                <span class="page-label">CONTENT MANAGEMENT</span>

                <h1>Manage Posts</h1>

                <p>View and manage all blog posts.</p>

            </div>

            <div class="posts-count">

                <span>Total Posts</span>

                <strong><?= count($posts) ?></strong>

            </div>

        </div>


        <!-- Posts List -->
        <?php if (count($posts) > 0): ?>

            <div class="posts-list">

                <?php foreach ($posts as $post): ?>

                    <div class="post-card">

                        <?php if (!empty($post['featured_image'])): ?>

                            <img
                                src="../uploads/posts/<?= htmlspecialchars($post['featured_image']) ?>"
                                alt="<?= htmlspecialchars($post['title']) ?>"
                                class="post-image"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                No Featured Image
                            </div>

                        <?php endif; ?>


                        <div class="post-card-content">

                            <div class="post-card-top">

                                <span class="post-status status-<?= htmlspecialchars($post['status']) ?>">
                                    <?= htmlspecialchars(ucfirst($post['status'])) ?>
                                </span>

                                <span class="post-date">
                                    <?= htmlspecialchars($post['created_at']) ?>
                                </span>

                            </div>


                            <h2>
                                <?= htmlspecialchars($post['title']) ?>
                            </h2>


                            <div class="post-information">

                                <p>
                                    <strong>Author:</strong>
                                    <?= htmlspecialchars($post['username']) ?>
                                </p>

                                <p>
                                    <strong>Category:</strong>
                                    <?= htmlspecialchars($post['category_name'] ?? 'No Category') ?>
                                </p>

                            </div>


                            <div class="post-actions">

                                <a
                                    href="../posts/show.php?slug=<?= urlencode($post['slug']) ?>"
                                    class="view-btn"
                                >
                                    View
                                </a>

                                <a
                                    href="../posts/edit.php?id=<?= $post['id'] ?>"
                                    class="edit-btn"
                                >
                                    Edit
                                </a>

                                <form action="../posts/delete.php?id=<?= $post['id'] ?>" method="POST">

                                    <input
                                        type="hidden"
                                        name="post_id"
                                        value="<?= $post['id'] ?>"
                                    >

                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-posts">

                <h2>No Posts Found</h2>

                <p>There are no blog posts in the system yet.</p>

            </div>

        <?php endif; ?>


        <p class="posts-footer">
            Blog content management
        </p>

    </main>

</body>

</html>
