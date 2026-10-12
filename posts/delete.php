
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

$returnUrl = $isAdmin ? '../admin/posts.php' : 'index.php';

// Get post ID
$postId = $_GET['id'] ?? null;

if (!$postId || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: $returnUrl");
    exit;
}

// Find the post
$sql = "SELECT * FROM posts WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $postId]);

$post = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$post) {
    exit("Post not found.");
}

// Check ownership
$isOwner = (int) $post['user_id'] === (int) $_SESSION['user_id'];


if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit("You are not allowed to delete this post.");
}

// Delete related records
$stmt = $pdo->prepare("DELETE FROM post_images WHERE post_id = :id");
$stmt->execute(['id' => $postId]);

$stmt = $pdo->prepare("DELETE FROM post_tags WHERE post_id = :id");
$stmt->execute(['id' => $postId]);

$stmt = $pdo->prepare("DELETE FROM likes WHERE post_id = :id");
$stmt->execute(['id' => $postId]);

$stmt = $pdo->prepare("DELETE FROM comments WHERE post_id = :id");
$stmt->execute(['id' => $postId]);

// Delete the post
$stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
$stmt->execute(['id' => $postId]);



// Delete featured image file
if (!empty($post['featured_image'])) {

    $imagePath = '../uploads/posts/' . $post['featured_image'];

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// Return to the posts page
header("Location: $returnUrl");
exit;

?>
