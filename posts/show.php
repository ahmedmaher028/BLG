
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';


// Get post slug

$slug = $_GET['slug'] ?? '';

if ($slug === '') {
    http_response_code(404);
    exit("Post not found.");
}


// Get post information

$sql = "SELECT posts.*, users.username,
               categories.name AS category_name
        FROM posts
        JOIN users ON posts.user_id = users.id
        LEFT JOIN categories ON posts.category_id = categories.id
        WHERE posts.slug = :slug";

$stmt = $pdo->prepare($sql);
$stmt->execute(['slug' => $slug]);

$post = $stmt->fetch(PDO::FETCH_ASSOC);


// Check if post exists

if (!$post) {
    http_response_code(404);
    exit("Post not found.");
}


// Check viewing permissions

$isLoggedIn = isset($_SESSION['user_id']);

$isAdmin = $isLoggedIn &&
           isset($_SESSION['role']) &&
           $_SESSION['role'] === 'admin';

$isOwner = $isLoggedIn &&
           (int) $post['user_id'] === (int) $_SESSION['user_id'];


// Only published posts are visible to public visitors

if ($post['status'] !== 'published' && !$isAdmin && !$isOwner) {
    http_response_code(403);
    exit("You are not allowed to view this post.");
}


// Interaction is available only on published posts

$canInteract = $post['status'] === 'published';

$message = '';


// Handle Like and Comment submissions

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isLoggedIn) {

        header("Location: ../auth/login.php");
        exit;

    }

    if (!$canInteract) {

        $message = "You cannot interact with an unpublished post.";

    } else {

        $action = $_POST['action'] ?? '';


        // Like or Unlike Post

        if ($action === 'like') {

            $sql = "SELECT id FROM likes
                    WHERE user_id = :user_id
                    AND post_id = :post_id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'post_id' => $post['id']
            ]);

            $existingLike = $stmt->fetch(PDO::FETCH_ASSOC);


            if ($existingLike) {

                // Remove existing like

                $sql = "DELETE FROM likes
                        WHERE id = :id";

                $stmt = $pdo->prepare($sql);

                $stmt->execute(['id' => $existingLike['id']]);

            } else {

                // Add new like

                $sql = "INSERT INTO likes (user_id, post_id)
                        VALUES (:user_id, :post_id)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'user_id' => $_SESSION['user_id'],
                    'post_id' => $post['id']
                ]);

            }


            header("Location: show.php?slug=" . $slug );
            exit;

        }


        // Submit Comment

        elseif ($action === 'comment') {

            $comment = trim($_POST['comment'] ?? '');

            if ($comment === '') {

                $message = "Please write a comment before submitting.";

            } elseif (strlen($comment) > 65535) {

                $message = "Your comment is too long.";

            } else {

                $sql = "INSERT INTO comments
                        (post_id, user_id, parent_id, content, status)
                        VALUES
                        (:post_id, :user_id, NULL, :content, 'published')";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'post_id' => $post['id'],
                    'user_id' => $_SESSION['user_id'],
                    'content' => $comment
                ]);

                header("Location: show.php?slug=" . $slug . "#comments");
                exit;

            }

        }

    }

}


// Get total likes

$sql = "SELECT COUNT(*) FROM likes WHERE post_id = :post_id";

$stmt = $pdo->prepare($sql);

$stmt->execute(['post_id' => $post['id']]);

$likesCount = $stmt->fetchColumn();


// Check whether current user liked this post

$userLiked = false;

if ($isLoggedIn) {

    $sql = "SELECT id FROM likes
            WHERE user_id = :user_id
            AND post_id = :post_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'post_id' => $post['id']
    ]);

    $userLiked = $stmt->fetch() !== false;

}


// Get total published comments

$sql = "SELECT COUNT(*) FROM comments
        WHERE post_id = :post_id
        AND status = 'published'";

$stmt = $pdo->prepare($sql);

$stmt->execute(['post_id' => $post['id']]);

$commentsCount = $stmt->fetchColumn();


// Get published comments

$sql = "SELECT comments.*, users.username
        FROM comments
        JOIN users ON comments.user_id = users.id
        WHERE comments.post_id = :post_id
        AND comments.status = 'published'
        ORDER BY comments.created_at DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute(['post_id' => $post['id']]);

$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($post['title']); ?> | BLG</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/post-show.css">

</head>

<body>

<!-- Navbar -->


<main class="single-post-container">

    <!-- Back Button -->

    <a href="../index.php" class="back-btn">
        &larr; Back to Home
    </a>


    <!-- Post -->

    <article class="single-post">

        <?php if (!empty($post['featured_image'])): ?>

            <div class="single-post-image-wrapper">

                <img
                    src="../uploads/posts/<?php echo htmlspecialchars($post['featured_image']); ?>"
                    alt="<?php echo htmlspecialchars($post['title']); ?>"
                    class="single-post-image"
                >

            </div>

        <?php endif; ?>


        <div class="single-post-content">

            <!-- Category -->

            <div class="single-post-category">

                <?php echo htmlspecialchars($post['category_name'] ?? 'Uncategorized'); ?>

            </div>


            <!-- Title -->

            <h1>
                <?php echo htmlspecialchars($post['title']); ?>
            </h1>


            <!-- Post Information -->

            <div class="single-post-information">

                <span>
                    By <?php echo htmlspecialchars($post['username']); ?>
                </span>

                <span>
                    <?php
                    echo date(
                        'M d, Y',
                        strtotime($post['published_at'] ?? $post['created_at'])
                    );
                    ?>
                </span>

            </div>


            <?php if ($post['status'] !== 'published'): ?>

                <p class="post-status">
                    Status: <?php echo htmlspecialchars(ucfirst($post['status'])); ?>
                </p>

            <?php endif; ?>


            <!-- Full Post Content -->

            <div class="single-post-text">

                <?php echo nl2br(htmlspecialchars($post['content'])); ?>

            </div>


            <!-- Post Like Information -->

            <div class="post-engagement">

                <div class="engagement-counts">

                    <span>
                        <?php echo (int) $likesCount; ?>
                        <?php echo $likesCount == 1 ? 'Like' : 'Likes'; ?>
                    </span>

                    <span>
                        <?php echo (int) $commentsCount; ?>
                        <?php echo $commentsCount == 1 ? 'Comment' : 'Comments'; ?>
                    </span>

                </div>


                <?php if ($canInteract): ?>

                    <?php if ($isLoggedIn): ?>

                        <form method="POST" class="like-form">

                            <input type="hidden" name="action" value="like">

                            <button
                                type="submit"
                                class="like-btn <?php echo $userLiked ? 'liked' : ''; ?>"
                            >

                                <?php echo $userLiked ? 'Unlike Post' : 'Like Post'; ?>

                            </button>

                        </form>

                    <?php else: ?>

                        <a href="../auth/login.php" class="like-btn">
                            Login to Like
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </div>

    </article>


    <!-- Comments Section -->

    <section class="comments-section" id="comments">

        <div class="comments-heading">

            <span class="comments-label">COMMUNITY</span>

            <h2>Comments</h2>

            <p>
                Join the conversation and share your thoughts.
            </p>

        </div>


        <!-- Error Message -->

        <?php if ($message !== ''): ?>

            <div class="comment-message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <!-- Add Comment Form -->

        <?php if ($canInteract): ?>

            <?php if ($isLoggedIn): ?>

                <div class="comment-form-container">

                    <h3>Leave a Comment</h3>

                    <form method="POST" class="comment-form">

                        <input type="hidden" name="action" value="comment">

                        <textarea
                            name="comment"
                            placeholder="Write your thoughts here..."
                            rows="5"
                            required
                        ></textarea>

                        <div class="comment-form-footer">

                            <p>Be respectful and keep the conversation friendly.</p>

                            <button type="submit" class="comment-submit-btn">
                                Post Comment
                            </button>

                        </div>

                    </form>

                </div>

            <?php else: ?>

                <div class="login-comment-message">

                    <p>
                        You need to log in to join the conversation.
                    </p>

                    <a href="../auth/login.php">
                        Login to Comment
                    </a>

                </div>

            <?php endif; ?>

        <?php endif; ?>


        <!-- Display Comments -->

        <div class="comments-list">

            <?php if (count($comments) > 0): ?>

                <?php foreach ($comments as $comment): ?>

                    <article class="comment-card">

                        <div class="comment-avatar">

                            <?php
                            echo strtoupper(
                                substr($comment['username'], 0, 1)
                            );
                            ?>

                        </div>


                        <div class="comment-content">

                            <div class="comment-header">

                                <h4>
                                    <?php echo htmlspecialchars($comment['username']); ?>
                                </h4>

                                <span>
                                    <?php
                                    echo date(
                                        'M d, Y',
                                        strtotime($comment['created_at'])
                                    );
                                    ?>
                                </span>

                            </div>


                            <p>
                                <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                            </p>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="no-comments">

                    <h3>No Comments Yet</h3>

                    <p>Be the first to share your thoughts!</p>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>


<!-- Footer -->

<footer class="site-footer">

    <div class="footer-content">

        <p>
            &copy; <?php echo date('Y'); ?>
            BLG Blog System. All rights reserved.
        </p>

    </div>

</footer>


</body>
</html>
