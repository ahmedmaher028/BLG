
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();

$error = '';

// Get all categories
$sql = "SELECT id, name FROM categories ORDER BY name ASC";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all tags
$sql = "SELECT id, name FROM tags ORDER BY name ASC";
$stmt = $pdo->query($sql);
$tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Default values
$title = '';
$content = '';
$categoryId = '';
$status = 'draft';
$selectedTags = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $status = $_POST['status'] ?? 'draft';

    // Get selected tags
    $selectedTags = $_POST['tags'] ?? [];

    // Ensure $selectedTags is an array to prevent security issues and unexpected behavior
    if (!is_array($selectedTags)) {
        $selectedTags = [];
    }

    $selectedTags = array_unique(
        array_map('intval', $selectedTags)
    );

    // Validate title and content
    if ($title === '' || $content === '') {
        $error = 'Title and content are required.';
    }

    // Validate title length
    $titleLength = preg_match_all('/./us', $title);

    if (!$error && ($titleLength === false || $titleLength > 255)) {
        $error = 'Title must not exceed 255 characters.';
    }

    // Validate status
    if (
        !$error &&
        !in_array($status, ['draft', 'published', 'archived'], true)
    ) {
        $error = 'Invalid post status.';
    }

    // Validate category
    if (!$error && $categoryId !== '') {

        $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT);

        if ($categoryId === false || $categoryId <= 0) {
            $error = 'Invalid category.';
        } else {
            $stmt = $pdo->prepare(
                "SELECT id FROM categories WHERE id = :id"
            );

            $stmt->execute(['id' => $categoryId]);

            if (!$stmt->fetch()) {
                $error = 'Selected category does not exist.';
            }
        }
    }

    // Validate selected tags
    if (!$error && !empty($selectedTags)) {

        foreach ($selectedTags as $tagId) {
            if ($tagId <= 0) {
                $error = 'Invalid tag selected.';
                break;
            }
        }

        if (!$error) {
            $placeholders = implode(
                ',',
                array_fill(0, count($selectedTags), '?')
            );

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM tags WHERE id IN ($placeholders)"
            );

            $stmt->execute(array_values($selectedTags));

            if ((int) $stmt->fetchColumn() !== count($selectedTags)) {
                $error = 'One or more selected tags do not exist.';
            }
        }
    }

    // Handle featured image upload
    $featuredImage = null;

    if (!$error && isset($_FILES['featured_image'])) {

        if ($_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['featured_image']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed.';
            } else {

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

                $imageExtension = strtolower(
                    pathinfo(
                        $_FILES['featured_image']['name'],
                        PATHINFO_EXTENSION
                    )
                );

                if (!in_array($imageExtension, $allowedExtensions, true)) {
                    $error = 'Only JPG, JPEG, PNG and WEBP images are allowed.';
                } elseif ($_FILES['featured_image']['size'] > 5 * 1024 * 1024) {
                    $error = 'Image size must not exceed 5MB.';
                } else {

                    $uploadDirectory = '../uploads/posts/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $featuredImage = bin2hex(random_bytes(16))
                        . '.' . $imageExtension;

                    $uploadPath = $uploadDirectory . $featuredImage;

                    if (!move_uploaded_file(
                        $_FILES['featured_image']['tmp_name'],
                        $uploadPath
                    )) {
                        $error = 'Could not save the uploaded image.';
                        $featuredImage = null;
                    }
                }
            }
        }
    }

    // Save post and selected tags
    if (!$error) {

        // Generate slug
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'post';
        }

        // Add a random value to make the slug unique
        $slug .= '-' . bin2hex(random_bytes(16));

        // Set published date
        $publishedAt = ($status === 'published')
            ? date('Y-m-d H:i:s')
            : null;

        // Insert post
        $sql = "INSERT INTO posts
                (user_id, category_id, title, slug, content,
                 featured_image, status, published_at)
                VALUES
                (:user_id, :category_id, :title, :slug, :content,
                 :featured_image, :status, :published_at)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $_SESSION['user_id'],
            'category_id' => $categoryId === '' ? null : $categoryId,
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'featured_image' => $featuredImage,
            'status' => $status,
            'published_at' => $publishedAt
        ]);

        // Get the new post ID
        $postId = $pdo->lastInsertId();

        // Insert selected tags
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

        // Redirect based on user role
        if ($_SESSION['role'] === 'admin') {
            header("Location: /BLG/admin/dashboard.php");
        } else {
            header("Location: /BLG/index.php");
        }

        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Post</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/post-create.css">
</head>

<body>

    <div class="post-create-container">

        <h1>Create New Post</h1>

        <?php if ($error): ?>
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
                    value="<?= htmlspecialchars($title) ?>"
                    required
                    maxlength="255"
                >
            </div>

            <div class="form-group">
                <label for="content">Content</label>

                <textarea
                    id="content"
                    name="content"
                    rows="10"
                    required
                ><?= htmlspecialchars($content) ?></textarea>
            </div>

            <div class="form-group">
                <label for="featured_image">Featured Image</label>

                <input
                    type="file"
                    id="featured_image"
                    name="featured_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >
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
                <label for="status">Status</label>

                <select id="status" name="status" required>

                    <option
                        value="draft"
                        <?= $status === 'draft' ? 'selected' : '' ?>
                    >
                        Draft
                    </option>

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
            </div>

            <button type="submit" class="submit-btn">
                Create Post
            </button>

        </form>

    </div>

</body>
</html>
