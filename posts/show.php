
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header("Location: ../index.php");
    exit;
}

// Get the post
$stmt = $pdo->prepare("
    SELECT
        posts.*,
        users.username,
        categories.name AS category_name
    FROM posts
    JOIN users ON posts.user_id = users.id
    LEFT JOIN categories ON posts.category_id = categories.id
    WHERE posts.slug = :slug
    LIMIT 1
");

$stmt->execute(['slug' => $slug]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    http_response_code(404);
    exit("Post not found.");
}

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';
$isOwner = $isLoggedIn && (int) $_SESSION['user_id'] === (int) $post['user_id'];

$canManagePost = $isOwner;

// Only published posts are public
if (
    $post['status'] !== 'published' &&
    !$isAdmin &&
    !$isOwner
) {
    http_response_code(403);
    exit("You are not allowed to view this post.");
}

$canInteract = $post['status'] === 'published';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Like or unlike the post
    if ($action === 'like') {

        if (!$isLoggedIn) {
            header("Location: ../auth/login.php");
            exit;
        }

        if (!$canInteract) {
            exit("You cannot like this post.");
        }

        $likeStmt = $pdo->prepare("
            SELECT id
            FROM likes
            WHERE user_id = :user_id
            AND post_id = :post_id
            LIMIT 1
        ");

        $likeStmt->execute([
            'user_id' => $_SESSION['user_id'],
            'post_id' => $post['id']
        ]);

        $existingLike = $likeStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingLike) {

            $deleteLike = $pdo->prepare("
                DELETE FROM likes
                WHERE id = :id
            ");

            $deleteLike->execute([
                'id' => $existingLike['id']
            ]);

        } else {

            $insertLike = $pdo->prepare("
                INSERT INTO likes (user_id, post_id)
                VALUES (:user_id, :post_id)
            ");

            $insertLike->execute([
                'user_id' => $_SESSION['user_id'],
                'post_id' => $post['id']
            ]);
        }

        header("Location: show.php?slug=" . $slug);
        exit;
    }

    // Add a top-level comment
    if ($action === 'add_comment') {

        if (!$isLoggedIn) {
            header("Location: ../auth/login.php");
            exit;
        }

        if (!$canInteract) {
            exit("Comments are not available for this post.");
        }

        $content = trim($_POST['content'] ?? '');

        if ($content !== '') {

            $commentStmt = $pdo->prepare("
                INSERT INTO comments
                (post_id, user_id, parent_id, content, status)
                VALUES
                (:post_id, :user_id, NULL, :content, 'published')
            ");

            $commentStmt->execute([
                'post_id' => $post['id'],
                'user_id' => $_SESSION['user_id'],
                'content' => $content
            ]);
        }

        header("Location: show.php?slug=" . $slug . "#comments");
        exit;
    }

    // Reply to a comment or another reply
    if ($action === 'add_reply') {

        if (!$isLoggedIn) {
            header("Location: ../auth/login.php");
            exit;
        }

        if (!$canInteract) {
            exit("Replies are not available for this post.");
        }

        $parentId = filter_var(
            $_POST['parent_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $content = trim($_POST['content'] ?? '');

        if ($parentId && $content !== '') {

            // Make sure the parent comment belongs to this post
            // and is published.
            $parentStmt = $pdo->prepare("
                SELECT id
                FROM comments
                WHERE id = :parent_id
                AND post_id = :post_id
                AND status = 'published'
                LIMIT 1
            ");

            $parentStmt->execute([
                'parent_id' => $parentId,
                'post_id' => $post['id']
            ]);

            $parentComment = $parentStmt->fetch(PDO::FETCH_ASSOC);

            if ($parentComment) {

                $replyStmt = $pdo->prepare("
                    INSERT INTO comments
                    (post_id, user_id, parent_id, content, status)
                    VALUES
                    (:post_id, :user_id, :parent_id, :content, 'published')
                ");

                $replyStmt->execute([
                    'post_id' => $post['id'],
                    'user_id' => $_SESSION['user_id'],
                    'parent_id' => $parentId,
                    'content' => $content
                ]);
            }
        }

        header("Location: show.php?slug=" . $slug . "#comments");
        exit;
    }

    // Edit your own comment or reply
    if ($action === 'edit_comment') {

        if (!$isLoggedIn) {
            header("Location: ../auth/login.php");
            exit;
        }

        $commentId = filter_var(
            $_POST['comment_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $content = trim($_POST['content'] ?? '');

        if (!$commentId || $content === '') {
            header("Location: show.php?slug=" . $slug . "#comments");
            exit;
        }

        $updateComment = $pdo->prepare("
            UPDATE comments
            SET content = :content
            WHERE id = :comment_id
            AND post_id = :post_id
            AND user_id = :user_id
            AND status = 'published'
        ");

        $updateComment->execute([
            'content' => $content,
            'comment_id' => $commentId,
            'post_id' => $post['id'],
            'user_id' => $_SESSION['user_id']
        ]);

        header("Location: show.php?slug=" . $slug . "#comments");
        exit;
    }

    // Delete your own comment or reply
    if ($action === 'delete_comment') {

        if (!$isLoggedIn) {
            header("Location: ../auth/login.php");
            exit;
        }

        $commentId = filter_var(
            $_POST['comment_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$commentId) {
            header("Location: show.php?slug=" . $slug . "#comments");
            exit;
        }

        $deleteComment = $pdo->prepare("
            DELETE FROM comments
            WHERE id = :comment_id
            AND post_id = :post_id
            AND user_id = :user_id
        ");

        $deleteComment->execute([
            'comment_id' => $commentId,
            'post_id' => $post['id'],
            'user_id' => $_SESSION['user_id']
        ]);

        header("Location: show.php?slug=" . $slug . "#comments");
        exit;
    }
}

// Check whether the current user liked the post
$userLiked = false;

if ($isLoggedIn) {

    $likeCheck = $pdo->prepare("
        SELECT id
        FROM likes
        WHERE user_id = :user_id
        AND post_id = :post_id
        LIMIT 1
    ");

    $likeCheck->execute([
        'user_id' => $_SESSION['user_id'],
        'post_id' => $post['id']
    ]);

    $userLiked = (bool) $likeCheck->fetch(PDO::FETCH_ASSOC);
}

// Count likes
$likesStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM likes
    WHERE post_id = :post_id
");

$likesStmt->execute(['post_id' => $post['id']]);
$likesCount = $likesStmt->fetchColumn();

// Count published comments and replies
$commentsCountStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM comments
    WHERE post_id = :post_id
    AND status = 'published'
");

$commentsCountStmt->execute(['post_id' => $post['id']]);
$commentsCount = $commentsCountStmt->fetchColumn();

// Get all published comments and replies
$commentsStmt = $pdo->prepare("
    SELECT
        comments.*,
        users.username
    FROM comments
    JOIN users ON comments.user_id = users.id
    WHERE comments.post_id = :post_id
    AND comments.status = 'published'
    ORDER BY comments.created_at ASC
");

$commentsStmt->execute(['post_id' => $post['id']]);
$comments = $commentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Build the nested comment tree
$commentTree = [];
$commentsById = [];

foreach ($comments as $index => $comment) {
    $comments[$index]['replies'] = [];
    $commentsById[$comment['id']] = $index;
}

foreach ($comments as $index => $comment) {

    $parentId = $comment['parent_id'];

    if (
        $parentId !== null &&
        isset($commentsById[$parentId])
    ) {
        $parentIndex = $commentsById[$parentId];

        $comments[$parentIndex]['replies'][] = $index;

    } else {
        // Comments without a visible parent are top-level.
        $commentTree[] = $index;
    }
}

// Get tags
$tagsStmt = $pdo->prepare("
    SELECT tags.name, tags.slug
    FROM tags
    JOIN post_tags ON tags.id = post_tags.tag_id
    WHERE post_tags.post_id = :post_id
");

$tagsStmt->execute(['post_id' => $post['id']]);
$tags = $tagsStmt->fetchAll(PDO::FETCH_ASSOC);

// Check whether the user is editing a comment
$editingCommentId = filter_var(
    $_GET['edit_comment'] ?? '',
    FILTER_VALIDATE_INT
);

$editingComment = null;

if ($isLoggedIn && $editingCommentId) {

    $editStmt = $pdo->prepare("
        SELECT *
        FROM comments
        WHERE id = :comment_id
        AND post_id = :post_id
        AND user_id = :user_id
        AND status = 'published'
        LIMIT 1
    ");

    $editStmt->execute([
        'comment_id' => $editingCommentId,
        'post_id' => $post['id'],
        'user_id' => $_SESSION['user_id']
    ]);

    $editingComment = $editStmt->fetch(PDO::FETCH_ASSOC);
}

// Display a comment and all its replies
function renderComment(
    $commentIndex,
    $comments,
    $isLoggedIn,
    $editingComment,
    $slug,
    $canInteract
) {
    $comment = $comments[$commentIndex];

    $isCommentOwner = $isLoggedIn &&
        (int) $comment['user_id'] === (int) $_SESSION['user_id'];

    $isEditingThisComment = $editingComment &&
        (int) $editingComment['id'] === (int) $comment['id'];
    ?>

    <div class="comment-card">

        <div class="comment-top">

            <div class="comment-author">

                <div class="comment-avatar">
                    <?php echo strtoupper(substr($comment['username'], 0, 1)); ?>
                </div>

                <div>
                    <h3>
                        <?php echo htmlspecialchars($comment['username']); ?>
                    </h3>

                    <span class="comment-date">
                        <?php echo date('M j, Y · g:i A', strtotime($comment['created_at'])); ?>
                    </span>
                </div>

            </div>

            <?php if ($isCommentOwner): ?>

                <div class="comment-owner-actions">

                    <a
                        href="show.php?slug=<?php echo $slug; ?>&edit_comment=<?php echo (int) $comment['id']; ?>#comments"
                        class="edit-comment-btn"
                    >
                        Edit
                    </a>

                    <form method="POST" class="delete-comment-form">

                        <input type="hidden" name="action" value="delete_comment">

                        <input
                            type="hidden"
                            name="comment_id"
                            value="<?php echo (int) $comment['id']; ?>"
                        >

                        <button type="submit" class="delete-comment-btn">
                            Delete
                        </button>

                    </form>

                </div>

            <?php endif; ?>

        </div>

        <?php if ($isEditingThisComment): ?>

            <form method="POST" class="edit-comment-form">

                <input type="hidden" name="action" value="edit_comment">

                <input
                    type="hidden"
                    name="comment_id"
                    value="<?php echo (int) $comment['id']; ?>"
                >

                <label for="edit-comment-<?php echo (int) $comment['id']; ?>">
                    Edit your comment
                </label>

                <textarea
                    name="content"
                    id="edit-comment-<?php echo (int) $comment['id']; ?>"
                    rows="4"
                    required
                ><?php echo htmlspecialchars($editingComment['content']); ?></textarea>

                <div class="edit-comment-actions">

                    <button type="submit" class="save-comment-btn">
                        Save Changes
                    </button>

                    <a
                        href="show.php?slug=<?php echo $slug; ?>#comments"
                        class="cancel-edit-btn"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        <?php else: ?>

            <p class="comment-content">
                <?php echo htmlspecialchars($comment['content']); ?>
            </p>

        <?php endif; ?>

        <?php if ($canInteract): ?>

            <?php if ($isLoggedIn): ?>

                <form method="POST" class="reply-form">

                    <input type="hidden" name="action" value="add_reply">

                    <input
                        type="hidden"
                        name="parent_id"
                        value="<?php echo (int) $comment['id']; ?>"
                    >

                    <textarea
                        name="content"
                        rows="2"
                        placeholder="Write a reply..."
                        required
                    ></textarea>

                    <button type="submit" class="reply-btn">
                        Reply
                    </button>

                </form>

            <?php else: ?>

                <a href="../auth/login.php" class="reply-login-link">
                    Login to reply
                </a>

            <?php endif; ?>

        <?php endif; ?>

        <?php if (!empty($comment['replies'])): ?>

            <div class="comment-replies">

                <?php foreach ($comment['replies'] as $replyIndex): ?>

                    <?php
                    renderComment(
                        $replyIndex,
                        $comments,
                        $isLoggedIn,
                        $editingComment,
                        $slug,
                        $canInteract
                    );
                    ?>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

    <?php
}

// Shared header settings
$pageTitle = $post['title'];
$basePath = '../';
$activePage = 'posts';
$extraStyles = ['assets/css/post-show.css'];

require_once '../includes/header.php';

?>

<main class="post-page">

    <article class="post-container">

        <div class="post-header">

            <?php if (!empty($post['category_name'])): ?>
                <span class="post-category">
                    <?php echo htmlspecialchars($post['category_name']); ?>
                </span>
            <?php endif; ?>

            <h1 class="post-title">
                <?php echo htmlspecialchars($post['title']); ?>
            </h1>

            <div class="post-meta">

                <span>
                    By <?php echo htmlspecialchars($post['username']); ?>
                </span>

                <span class="meta-separator">•</span>

                <span>
                    <?php echo date('F j, Y', strtotime($post['created_at'])); ?>
                </span>

            </div>

            <?php if ($canManagePost): ?>

                <div class="post-owner-actions">

                    <a
                        href="edit.php?id=<?php echo (int) $post['id']; ?>"
                        class="edit-post-btn"
                    >
                        Edit Post
                    </a>

                    <form
                        action="delete.php?id=<?php echo (int) $post['id']; ?>"
                        method="POST"
                    >
                        <button type="submit" class="delete-post-btn">
                            Delete Post
                        </button>
                    </form>

                </div>

            <?php endif; ?>

        </div>

        <?php if (!empty($post['featured_image'])): ?>

            <div class="post-image-wrapper">

                <img
                    src="../uploads/posts/<?php echo htmlspecialchars(basename($post['featured_image'])); ?>"
                    alt="<?php echo htmlspecialchars($post['title']); ?>"
                    class="post-featured-image"
                >

            </div>

        <?php endif; ?>

        <div class="post-content">
            <?php echo htmlspecialchars($post['content']); ?>
        </div>

        <?php if (!empty($tags)): ?>

            <div class="post-tags">

                <?php foreach ($tags as $tag): ?>

                    <span class="post-tag">
                        #<?php echo htmlspecialchars($tag['name']); ?>
                    </span>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="post-engagement">

            <div class="post-stats">

                <span>
                    <?php echo (int) $likesCount; ?>
                    <?php echo (int) $likesCount === 1 ? 'Like' : 'Likes'; ?>
                </span>

                <span>
                    <?php echo (int) $commentsCount; ?>
                    <?php echo (int) $commentsCount === 1 ? 'Comment' : 'Comments'; ?>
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
                            <?php echo $userLiked ? 'Unlike' : 'Like'; ?>
                        </button>

                    </form>

                <?php else: ?>

                    <a href="../auth/login.php" class="like-btn">
                        Login to Like
                    </a>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </article>

    <section class="comments-section" id="comments">

        <div class="comments-heading">

            <h2>Comments</h2>

            <span class="comments-count">
                <?php echo (int) $commentsCount; ?>
            </span>

        </div>

        <?php if ($canInteract): ?>

            <?php if ($isLoggedIn): ?>

                <form method="POST" class="comment-form">

                    <input type="hidden" name="action" value="add_comment">

                    <label for="comment-content">
                        Share your thoughts
                    </label>

                    <textarea
                        name="content"
                        id="comment-content"
                        rows="4"
                        placeholder="Write a comment..."
                        required
                    ></textarea>

                    <button type="submit" class="submit-comment-btn">
                        Post Comment
                    </button>

                </form>

            <?php else: ?>

                <div class="login-to-comment">
                    <p>You need to log in to leave a comment.</p>
                    <a href="../auth/login.php">Login to Comment</a>
                </div>

            <?php endif; ?>

        <?php endif; ?>

        <div class="comments-list">

            <?php if (empty($commentTree)): ?>

                <div class="no-comments">
                    <h3>No comments yet</h3>
                    <p>Be the first to share your thoughts.</p>
                </div>

            <?php else: ?>

                <?php foreach ($commentTree as $commentIndex): ?>

                    <?php
                    renderComment(
                        $commentIndex,
                        $comments,
                        $isLoggedIn,
                        $editingComment,
                        $slug,
                        $canInteract
                    );
                    ?>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php require_once '../includes/footer.php'; ?>
