
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_admin();

// Search posts
$search = trim($_GET['search'] ?? '');

// Get posts
$sql = "SELECT posts.*, users.username, categories.name AS category_name
        FROM posts
        JOIN users ON posts.user_id = users.id
        LEFT JOIN categories ON posts.category_id = categories.id";

if ($search !== '') {
    $sql .= " WHERE posts.title LIKE :search
              OR users.username LIKE :search
              OR categories.name LIKE :search";
}

$sql .= " ORDER BY posts.created_at DESC";

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute([
        'search' => "%$search%"
    ]);
} else {
    $stmt->execute();
}

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Shared admin layout settings
$pageTitle = 'Manage Posts';
$activePage = 'posts';
$extraStyles = ['assets/css/admin-posts.css'];

require_once '../includes/admin-header.php';

?>

<!-- Main Content -->
<main class="posts-container">

    <div class="posts-header">

        <div>
            <span class="page-label">CONTENT MANAGEMENT</span>

            <h1>Manage Posts</h1>

            <p>View and manage all blog posts.</p>
        </div>

        <div class="posts-count">

            <span>
                <?= $search !== '' ? 'Matching Posts' : 'Total Posts' ?>
            </span>

            <strong><?= count($posts) ?></strong>

        </div>

    </div>


    <!-- Search Posts -->
    <form method="GET" action="" class="posts-search">

        <input
            type="text"
            name="search"
            placeholder="Search by title, author, or category..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit">Search</button>

        <?php if ($search !== ''): ?>
            <a href="posts.php">Clear</a>
        <?php endif; ?>

    </form>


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

            <h2><?= $search !== '' ? 'No Matching Posts' : 'No Posts Found' ?></h2>

            <p>
                <?= $search !== ''
                    ? 'No posts match your search. Try another keyword.'
                    : 'There are no blog posts in the system yet.' ?>
            </p>

        </div>

    <?php endif; ?>


    <p class="posts-footer">
        <?= $search !== ''
            ? 'Search results: ' . count($posts) . ' matching posts.'
            : 'Blog content management' ?>
    </p>

</main>

<?php require_once '../includes/admin-footer.php'; ?>
