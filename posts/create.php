
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();

$error = '';

// Get categories
$sql = "SELECT id, name FROM categories ORDER BY name ASC";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Default form values
$title = '';
$content = '';
$categoryId = '';
$status = 'draft';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $status = $_POST['status'] ?? 'draft';

    // Validate title and content
    if ($title === '' || $content === '') {
        $error = "Please enter both a title and content.";
    } else {

        $titleLength = preg_match_all('/./us', $title, $matches);

        if ($titleLength === false || $titleLength > 255) {
            $error = "The title must not exceed 255 characters.";
        }
    }

    // Validate status
    if (
        $error === '' &&
        !in_array($status, ['draft', 'published', 'archived'], true)
    ) {
        $error = "Invalid post status.";
    }

    // Validate category
    if ($error === '' && $categoryId !== '') {

        $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT);

        if ($categoryId === false || $categoryId < 1) {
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

    // Handle featured image upload
    
    $featuredImage = null;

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

            $featuredImage = $uniqueId . '.' . $imageExtension;
            // Take care of file permissions to prevent silent failures when moving the uploaded file
            move_uploaded_file(
                $imageTmp,
                '../uploads/posts/' . $featuredImage
            );
        }
    }

    // Save post if validation succeeds
    if ($error === '') {

        // Generate a URL-friendly slug
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'post';
        }

        // Ensure slug is unique
        do {

            $uniqueSuffix = bin2hex(random_bytes(16));
            $finalSlug = $slug . '-' . $uniqueSuffix;

            $stmt = $pdo->prepare(
                "SELECT id FROM posts WHERE slug = :slug"
            );

            $stmt->execute(['slug' => $finalSlug]);

        } while ($stmt->fetch());

        // Set publication date
        $publishedAt = null;

        if ($status === 'published') {
            $publishedAt = date('Y-m-d H:i:s');
        }

        try {

            $sql = "INSERT INTO posts
                    (
                        user_id,
                        category_id,
                        title,
                        slug,
                        content,
                        featured_image,
                        status,
                        published_at
                    )
                    VALUES
                    (
                        :user_id,
                        :category_id,
                        :title,
                        :slug,
                        :content,
                        :featured_image,
                        :status,
                        :published_at
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'category_id' => $categoryId === '' ? null : $categoryId,
                'title' => $title,
                'slug' => $finalSlug,
                'content' => $content,
                'featured_image' => $featuredImage,
                'status' => $status,
                'published_at' => $publishedAt
            ]);

            header("Location: /BLG/index.php");
            exit;

        } catch (PDOException $e) {

            $error = "Could not create the post. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Post</title>

    <link rel="stylesheet" href="../assets/css/posts.css">

</head>

<body>

    <main class="post-container">

        <div class="post-header">

            <div>
                <h1>Create a New Post</h1>
                <p>Write and publish your blog content.</p>
            </div>

            <a href="index.php" class="back-btn">
                Back to Posts
            </a>

        </div>

        <?php if ($error !== ''): ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form
            method="POST"
            class="post-form"
            enctype="multipart/form-data"
        >

            <label for="title">Post Title</label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="255"
                value="<?= htmlspecialchars($title) ?>"
                required
            >

            <label for="content">Post Content</label>

            <textarea
                id="content"
                name="content"
                rows="12"
                required
            ><?= htmlspecialchars($content) ?></textarea>

            <label for="featured_image">Featured Image</label>

            <input
                type="file"
                id="featured_image"
                name="featured_image"
                accept="image/jpeg, image/png, image/webp"
            >

            <p class="image-hint">
                Accepted formats: JPG, PNG, WEBP. Maximum size: 5 MB.
            </p>

            <label for="category_id">Category</label>

            <select name="category_id" id="category_id">

                <option value="">No Category</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= $category['id'] ?>"
                        <?= ($categoryId == $category['id']) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="status">Post Status</label>

            <select name="status" id="status">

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

            <button type="submit">
                Create Post
            </button>

        </form>

    </main>

</body>

</html>
