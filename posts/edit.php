<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();


$error = '';
$success = '';

$postId = $_GET['id'] ?? null;

if (!$postId) {
    header("Location: /BLG/posts/index.php");
    exit;
}

// Get the post
$sql = "SELECT * FROM posts WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $postId]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

// Check that the post exists
if (!$post) {
    http_response_code(404);
    exit("Post not found.");
}

// Check ownership: admins can edit any post
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$isOwner = (int) $post['user_id'] === (int) $_SESSION['user_id'];

$returnUrl = $isAdmin ? '/BLG/admin/posts.php' : '/BLG/index.php';

if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit("You are not allowed to edit this post.");
}

// Get categories
$sql = "SELECT id, name FROM categories ORDER BY name ASC";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Keep the existing values for the form
$title = $post['title'];
$content = $post['content'];
$categoryId = $post['category_id'];
$status = $post['status'];
$featuredImage = $post['featured_image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $status = $_POST['status'] ?? '';

    // Validate title and content
    if ($title === '' || $content === '') {
        $error = "Title and content are required.";
    }

    // Validate title length
    if ($error === '') {
        preg_match_all('/./us', $title, $matches);

        if (count($matches[0]) > 255) {
            $error = "The title cannot exceed 255 characters.";
        }
    }

    // Validate status
    $allowedStatuses = ['draft', 'published', 'archived'];

    if ($error === '' && !in_array($status, $allowedStatuses, true)) {
        $error = "Please select a valid post status.";
    }

    // Validate category
    if ($error === '' && $categoryId !== '') {

        $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT);

        if ($categoryId === false) {
            $error = "Please select a valid category.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = :id");
            $stmt->execute(['id' => $categoryId]);

            if (!$stmt->fetch()) {
                $error = "The selected category does not exist.";
            }
        }
    }

    if ($categoryId === '') {
        $categoryId = null;
    }

   // Handle featured image upload

    $newFeaturedImage = $featuredImage;

    if ($error == '' && !empty($_FILES['featured_image']['name'])) {

        $imageName = $_FILES['featured_image']['name'];
        $imageSize = $_FILES['featured_image']['size'];
        $imageTmp = $_FILES['featured_image']['tmp_name'];

        $imageExtension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($imageExtension, $allowedExtensions)) {

            $error = "Only JPG, PNG, and WEBP images are allowed.";

        } elseif ($imageSize > 5 * 1024 * 1024) {

            $error = "Image size must not exceed 5 MB.";

        } else {

            $uniqueId = bin2hex(random_bytes(16));

            $newFeaturedImage = $uniqueId . '.' . $imageExtension;

            // Move the uploaded image to the uploads folder
            move_uploaded_file(
                $imageTmp,
                '../uploads/posts/' . $newFeaturedImage
            );
        }
    }

    // Update the post
    if ($error === '') {

        // Keep the original publication date if it was already published
        if ($status === 'published') {
            $publishedAt = $post['published_at'] ?? date('Y-m-d H:i:s');

            if ($publishedAt === null) {
                $publishedAt = date('Y-m-d H:i:s');
            }
        } else {
            $publishedAt = null;
        }

        $sql = "UPDATE posts
                SET title = :title,
                    content = :content,
                    category_id = :category_id,
                    status = :status,
                    featured_image = :featured_image,
                    published_at = :published_at
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'title' => $title,
            'content' => $content,
            'category_id' => $categoryId,
            'status' => $status,
            'featured_image' => $newFeaturedImage,
            'published_at' => $publishedAt,
            'id' => $postId
        ]);

        // Delete the old image after the database update succeeds
        if (
            $featuredImage !== null &&
            $newFeaturedImage !== $featuredImage
        ) {
            $oldImagePath = '../uploads/posts/' . $featuredImage;

            if (is_file($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        header("Location: $returnUrl");
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post</title>
    <link rel="stylesheet" href="../assets/css/posts.css">
</head>
<body>

<div class="post-container">

    <div class="post-header">
        <h1>Edit Post</h1>
        <a href="../admin/posts.php" class="back-btn">Back to Posts</a>
    </div>

    <?php if ($error !== ''): ?>
        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="post-form">

        <label for="title">Post Title</label>
        <input
            type="text"
            id="title"
            name="title"
            maxlength="255"
            value="<?php echo htmlspecialchars($title); ?>"
            required
        >

        <label for="content">Content</label>
        <textarea
            id="content"
            name="content"
            rows="12"
            required
        ><?php echo htmlspecialchars($content); ?></textarea>

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
            <option value="">No Category</option>

            <?php foreach ($categories as $category): ?>
                <option
                    value="<?php echo $category['id']; ?>"
                    <?php echo (string) $categoryId === (string) $category['id'] ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($category['name']); ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label for="status">Post Status</label>
        <select id="status" name="status" required>
            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>
                Draft
            </option>

            <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>
                Published
            </option>

            <option value="archived" <?php echo $status === 'archived' ? 'selected' : ''; ?>>
                Archived
            </option>
        </select>

        <label>Current Featured Image</label>

        <?php if ($featuredImage !== null): ?>
            <img
                src="../uploads/posts/<?php echo htmlspecialchars($featuredImage); ?>"
                alt="Current featured image"
                style="max-width: 200px; display: block; margin-bottom: 15px;"
            >
        <?php else: ?>
            <p>No featured image uploaded.</p>
        <?php endif; ?>

        <label for="featured_image">Replace Featured Image</label>
        <input
            type="file"
            id="featured_image"
            name="featured_image"
            accept="image/jpeg, image/png, image/webp"
        >

        <p class="image-hint">
            Leave this empty to keep the current image.
            Accepted formats: JPG, PNG, WEBP. Maximum size: 5 MB.
        </p>

        <button type="submit">Save Changes</button>

    </form>

</div>

</body>
</html>