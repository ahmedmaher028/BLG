
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();

$error = '';

$postId = $_GET['id'] ?? null;

if (!$postId || !filter_var($postId, FILTER_VALIDATE_INT) || $postId <= 0) {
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

// Get all tags
$sql = "SELECT id, name FROM tags ORDER BY name ASC";
$stmt = $pdo->query($sql);
$tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get tags already assigned to this post
$sql = "SELECT tag_id FROM post_tags WHERE post_id = :post_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['post_id' => $postId]);

$selectedTags = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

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

    // Get selected tags
    $selectedTags = $_POST['tags'] ?? [];

    if (!is_array($selectedTags)) {
        $selectedTags = [];
    }

    $selectedTags = array_unique(
        array_map('intval', $selectedTags)
    );

    // Validate title and content
    if ($title === '' || $content === '') {
        $error = "Title and content are required.";
    }

    // Validate title length
    if ($error === '') {
        $titleLength = preg_match_all('/./us', $title);

        if ($titleLength === false || $titleLength > 255) {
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

        if ($categoryId === false || $categoryId <= 0) {
            $error = "Please select a valid category.";
        } else {
            $stmt = $pdo->prepare(
                "SELECT id FROM categories WHERE id = :id"
            );

            $stmt->execute(['id' => $categoryId]);

            if (!$stmt->fetch()) {
                $error = "The selected category does not exist.";
            }
        }
    }

    if ($categoryId === '') {
        $categoryId = null;
    }

    // Validate selected tags
    if ($error === '' && !empty($selectedTags)) {

        foreach ($selectedTags as $tagId) {
            if ($tagId <= 0) {
                $error = "Invalid tag selected.";
                break;
            }
        }

        if ($error === '') {

            $placeholders = implode(
                ',',
                array_fill(0, count($selectedTags), '?')
            );

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM tags WHERE id IN ($placeholders)"
            );

            $stmt->execute(array_values($selectedTags));

            if ((int) $stmt->fetchColumn() !== count($selectedTags)) {
                $error = "One or more selected tags do not exist.";
            }
        }
    }

    // Handle featured image upload
    $newFeaturedImage = $featuredImage;

    if ($error === '' && isset($_FILES['featured_image'])) {

        if ($_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['featured_image']['error'] !== UPLOAD_ERR_OK) {
                $error = "Image upload failed.";
            } else {

                $imageName = $_FILES['featured_image']['name'];
                $imageSize = $_FILES['featured_image']['size'];
                $imageTmp = $_FILES['featured_image']['tmp_name'];

                $imageExtension = strtolower(
                    pathinfo($imageName, PATHINFO_EXTENSION)
                );

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($imageExtension, $allowedExtensions, true)) {

                    $error = "Only JPG, JPEG, PNG, and WEBP images are allowed.";

                } elseif ($imageSize > 5 * 1024 * 1024) {

                    $error = "Image size must not exceed 5 MB.";

                } else {

                    $uploadDirectory = '../uploads/posts/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $uniqueId = bin2hex(random_bytes(16));

                    $newFeaturedImage = $uniqueId . '.' . $imageExtension;

                    // Move the uploaded image
                    if (!move_uploaded_file(
                        $imageTmp,
                        $uploadDirectory . $newFeaturedImage
                    )) {
                        $error = "Could not save the uploaded image.";
                        $newFeaturedImage = $featuredImage;
                    }
                }
            }
        }
    }

    // Update the post
    if ($error === '') {

        // Keep the original publication date if it was already published
        if ($status === 'published') {

            $publishedAt = $post['published_at'];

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

        // Remove the old tag relationships
        $sql = "DELETE FROM post_tags WHERE post_id = :post_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['post_id' => $postId]);

        // Insert the newly selected tags
        if (!empty($selectedTags)) {

            $sql = "INSERT INTO post_tags (post_id, tag_id)
                    VALUES (:post_id, :tag_id)";

            $stmt = $pdo->prepare($sql);

            foreach ($selectedTags as $tagId) {
                $stmt->execute([
                    'post_id' => $postId,
                    'tag_id' => $tagId
                ]);
            }
        }

        // Delete the old image after the database update succeeds
        if (
            $featuredImage !== null &&
            $newFeaturedImage !== $featuredImage
        ) {
            $oldImagePath = '../uploads/posts/' . basename($featuredImage);

            if (is_file($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        // Redirect after successful update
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

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/post-edit.css">
</head>

<body>

<div class="post-edit-container">

    <div class="post-header">
        <h1>Edit Post</h1>

        <a href="<?= $returnUrl ?>" class="back-btn">
            Back to Posts
        </a>
    </div>

    <?php if ($error !== ''): ?>
        <p class="error-message">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="post-form">

        <div class="form-group">
            <label for="title">Post Title</label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="255"
                value="<?= htmlspecialchars($title) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="content">Content</label>

            <textarea
                id="content"
                name="content"
                rows="12"
                required
            ><?= htmlspecialchars($content) ?></textarea>
        </div>

        <div class="form-group">
            <label for="category_id">Category</label>

            <select id="category_id" name="category_id">

                <option value="">No Category</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= $category['id'] ?>"
                        <?= (string)$categoryId === (string)$category['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="form-group">
            <label>Select Tags</label>

            <?php if (!empty($tags)): ?>

                <p class="tags-hint">
                    Choose one or more tags for your post.
                </p>

                <div class="tag-checkboxes">

                    <?php foreach ($tags as $tag): ?>

                        <label class="tag-option">

                            <input
                                type="checkbox"
                                name="tags[]"
                                value="<?= $tag['id'] ?>"
                                <?= in_array(
                                    (int)$tag['id'],
                                    $selectedTags,
                                    true
                                ) ? 'checked' : '' ?>
                            >

                            <span>
                                <?= htmlspecialchars($tag['name']) ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="empty-tags">
                    No tags available. Create tags from the admin dashboard first.
                </p>

            <?php endif; ?>

        </div>

        <div class="form-group">
            <label for="status">Post Status</label>

            <select id="status" name="status" required>

                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>
                    Draft
                </option>

                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>
                    Published
                </option>

                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>
                    Archived
                </option>

            </select>
        </div>

        <div class="form-group">
            <label>Current Featured Image</label>

            <?php if ($featuredImage !== null): ?>

                <img
                    src="../uploads/posts/<?= htmlspecialchars($featuredImage) ?>"
                    alt="Current featured image"
                    class="current-image"
                >

            <?php else: ?>

                <p class="no-image">
                    No featured image uploaded.
                </p>

            <?php endif; ?>

        </div>

        <div class="form-group">
            <label for="featured_image">Replace Featured Image</label>

            <input
                type="file"
                id="featured_image"
                name="featured_image"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <p class="image-hint">
                Leave this empty to keep the current image.
                Accepted formats: JPG, PNG, WEBP. Maximum size: 5 MB.
            </p>
        </div>

        <button type="submit" class="submit-btn">
            Save Changes
        </button>

    </form>

</div>

</body>
</html>
