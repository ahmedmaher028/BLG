
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_admin();

// Handle comment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $commentId = filter_var(
        $_POST['comment_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($commentId) {

        if ($action === 'archive') {

            $stmt = $pdo->prepare("
                UPDATE comments
                SET status = 'archived'
                WHERE id = :id
            ");

            $stmt->execute(['id' => $commentId]);

        } elseif ($action === 'restore') {

            $stmt = $pdo->prepare("
                UPDATE comments
                SET status = 'published'
                WHERE id = :id
            ");

            $stmt->execute(['id' => $commentId]);

        } elseif ($action === 'delete') {

            $stmt = $pdo->prepare("
                DELETE FROM comments
                WHERE id = :id
            ");

            $stmt->execute(['id' => $commentId]);
        }
    }

    header("Location: comments.php");
    exit;
}

// Search
$search = trim($_GET['search'] ?? '');

// Filter
$status = $_GET['status'] ?? '';

if (!in_array($status, ['', 'published', 'archived'], true)) {
    $status = '';
}

// Build query
$sql = "
    SELECT
        comments.*,
        users.username,
        posts.title AS post_title,
        posts.slug AS post_slug
    FROM comments
    JOIN users ON comments.user_id = users.id
    JOIN posts ON comments.post_id = posts.id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            comments.content LIKE :search_content
            OR users.username LIKE :search_username
            OR posts.title LIKE :search_title
        )
    ";

    $searchValue = '%' . $search . '%';

    $params['search_content'] = $searchValue;
    $params['search_username'] = $searchValue;
    $params['search_title'] = $searchValue;
}

if ($status !== '') {

    $sql .= " AND comments.status = :status";

    $params['status'] = $status;
}

$sql .= " ORDER BY comments.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get comment statistics
$totalComments = $pdo->query("
    SELECT COUNT(*) FROM comments
")->fetchColumn();

$publishedComments = $pdo->query("
    SELECT COUNT(*) FROM comments
    WHERE status = 'published'
")->fetchColumn();

$archivedComments = $pdo->query("
    SELECT COUNT(*) FROM comments
    WHERE status = 'archived'
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Comments - BLG Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-comments.css">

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


    <main class="comments-container">

        <!-- Page Header -->
        <div class="comments-header">

            <div>

                <span class="page-label">CONTENT MANAGEMENT</span>

                <h1>Manage Comments</h1>

                <p>Review, moderate, and manage blog comments.</p>

            </div>

            <div class="comments-count">

                <span>Total Comments</span>

                <strong><?= (int) $totalComments ?></strong>

            </div>

        </div>


        <!-- Statistics -->
        <div class="comment-statistics">

            <div class="stat-card">

                <span>All Comments</span>

                <strong><?= (int) $totalComments ?></strong>

            </div>

            <div class="stat-card published-stat">

                <span>Published</span>

                <strong><?= (int) $publishedComments ?></strong>

            </div>

            <div class="stat-card archived-stat">

                <span>Archived</span>

                <strong><?= (int) $archivedComments ?></strong>

            </div>

        </div>


        <!-- Search and Filter -->
        <form method="GET" class="comments-filters">

            <input
                type="text"
                name="search"
                placeholder="Search comments, users, or posts..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="status">

                <option value="">All Statuses</option>

                <option
                    value="published"
                    <?= $status === 'published' ? 'selected' : '' ?>
                >
                    Published
                </option>

                <option
                    value="archived"
                    <?= $status === 'archived' ? 'selected' : '' ?>
                >
                    Archived
                </option>

            </select>

            <button type="submit" class="filter-btn">
                Apply Filters
            </button>

            <a href="comments.php" class="reset-btn">
                Reset
            </a>

        </form>


        <!-- Comments List -->
        <?php if (!empty($comments)): ?>

            <div class="comments-list">

                <?php foreach ($comments as $comment): ?>

                    <div class="admin-comment-card">

                        <div class="admin-comment-top">

                            <div class="comment-author">

                                <div class="comment-avatar">

                                    <?= strtoupper(substr($comment['username'], 0, 1)) ?>

                                </div>

                                <div>

                                    <h3>
                                        <?= htmlspecialchars($comment['username']) ?>
                                    </h3>

                                    <span class="comment-date">
                                        <?= htmlspecialchars($comment['created_at']) ?>
                                    </span>

                                </div>

                            </div>


                            <span class="comment-status status-<?= htmlspecialchars($comment['status']) ?>">

                                <?= htmlspecialchars(ucfirst($comment['status'])) ?>

                            </span>

                        </div>


                        <div class="admin-comment-content">

                            <?= nl2br(htmlspecialchars($comment['content'])) ?>

                        </div>


                        <div class="comment-post">

                            <span>Commented on:</span>

                            <a href="../posts/show.php?slug=<?= urlencode($comment['post_slug']) ?>">

                                <?= htmlspecialchars($comment['post_title']) ?>

                            </a>

                        </div>


                        <div class="admin-comment-actions">

                            <?php if ($comment['status'] === 'published'): ?>

                                <form method="POST">

                                    <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">

                                    <input type="hidden" name="action" value="archive">

                                    <button type="submit" class="archive-btn">
                                        Archive
                                    </button>

                                </form>

                            <?php else: ?>

                                <form method="POST">

                                    <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">

                                    <input type="hidden" name="action" value="restore">

                                    <button type="submit" class="restore-btn">
                                        Restore
                                    </button>

                                </form>

                            <?php endif; ?>


                            <form method="POST">

                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">

                                <input type="hidden" name="action" value="delete">

                                <button type="submit" class="delete-comment-btn">
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-comments">

                <h2>No Comments Found</h2>

                <p>There are no comments matching your search.</p>

            </div>

        <?php endif; ?>


        <p class="comments-footer">
            Blog comment management
        </p>

    </main>

</body>

</html>
