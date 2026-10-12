
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

require_admin();

$message = '';
$error = '';

// Create or update category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {

            $error = "Category name is required.";

        } else {

            // Generate slug from category name
            $slug = strtolower($name);
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
            $slug = trim($slug, '-');

            // Generate 16 hexadecimal characters
            $slug .= '-' . bin2hex(random_bytes(16));

            try {

                if ($id > 0) {

                    $sql = "UPDATE categories
                            SET name = :name,
                                slug = :slug,
                                description = :description
                            WHERE id = :id";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        'name' => $name,
                        'slug' => $slug,
                        'description' => $description,
                        'id' => $id
                    ]);

                    $message = "Category updated successfully.";

                } else {

                    $sql = "INSERT INTO categories
                            (name, slug, description)
                            VALUES (:name, :slug, :description)";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        'name' => $name,
                        'slug' => $slug,
                        'description' => $description
                    ]);

                    $message = "Category added successfully.";
                }

                header("Location: /BLG/admin/categories.php");
                exit;

            } catch (PDOException $e) {

                $error = "Could not save category. Check that its slug is unique.";
            }
        }
    }

    // Delete category
    if ($action === 'delete') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {

            $stmt = $pdo->prepare(
                "DELETE FROM categories WHERE id = :id"
            );

            $stmt->execute(['id' => $id]);

            header("Location: /BLG/admin/categories.php");
            exit;
        }
    }
}

// Get category for editing
$editCategory = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT * FROM categories WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all categories
$stmt = $pdo->query(
    "SELECT * FROM categories ORDER BY created_at DESC"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Categories</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-categories.css">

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
<div class="categories-page">

    <div class="categories-header">

        <div>
            <h1>Categories</h1>
            <p>Manage your blog categories.</p>
        </div>

    </div>

    <?php if ($message !== ''): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="category-form-card">

        <h2>
            <?php echo $editCategory ? 'Edit Category' : 'Add New Category'; ?>
        </h2>

        <form action="categories.php" method="POST">

            <input type="hidden" name="action" value="save">

            <?php if ($editCategory): ?>
                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int) $editCategory['id']; ?>"
                >
            <?php endif; ?>

            <div class="form-group">

                <label for="name">Category Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter category name"
                    value="<?php echo htmlspecialchars($editCategory['name'] ?? ''); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Enter category description"
                ><?php echo htmlspecialchars($editCategory['description'] ?? ''); ?></textarea>

            </div>

            <div class="form-actions">

                <button type="submit" class="save-category-btn">
                    <?php echo $editCategory ? 'Update Category' : 'Add Category'; ?>
                </button>

                <?php if ($editCategory): ?>
                    <a href="categories.php" class="cancel-btn">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </div>

    <div class="category-list-card">

        <h2>All Categories</h2>

        <?php if (count($categories) > 0): ?>

            <div class="category-table-wrapper">

                <table class="category-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($categories as $category): ?>

                            <tr>

                                <td>
                                    <?php echo (int) $category['id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($category['slug']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($category['description'] ?? ''); ?>
                                </td>

                                <td>

                                    <div class="category-actions">

                                        <a
                                            href="categories.php?edit=<?php echo (int) $category['id']; ?>"
                                            class="edit-category-btn"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" action="categories.php">

                                            <input type="hidden" name="action" value="delete">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo (int) $category['id']; ?>"
                                            >

                                            <button type="submit" class="delete-category-btn">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="empty-categories">
                No categories have been created yet.
            </p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
