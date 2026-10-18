<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

require_admin();

$error = '';

// Add or update tag
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {

            $error = "Tag name is required.";

        } else {

            // Generate slug
            $slug = strtolower($name);
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
            $slug = trim($slug, '-');

            // Generate 16 hexadecimal characters
            $slug .= '-' . bin2hex(random_bytes(16));

            try {

                if ($id > 0) {

                    $sql = "UPDATE tags
                            SET name = :name, slug = :slug
                            WHERE id = :id";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        'name' => $name,
                        'slug' => $slug,
                        'id' => $id
                    ]);

                } else {

                    $sql = "INSERT INTO tags (name, slug)
                            VALUES (:name, :slug)";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        'name' => $name,
                        'slug' => $slug
                    ]);
                }

                header("Location: tags.php");
                exit;

            } catch (PDOException $e) {

                $error = "Could not save tag. Make sure its slug is unique.";
            }
        }
    }

    // Delete tag
    if ($action === 'delete') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {

            $stmt = $pdo->prepare(
                "DELETE FROM tags WHERE id = :id"
            );

            $stmt->execute(['id' => $id]);

            header("Location: tags.php");
            exit;
        }
    }
}

// Get tag for editing
$editTag = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT * FROM tags WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    $editTag = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all tags
$stmt = $pdo->query(
    "SELECT * FROM tags ORDER BY created_at DESC"
);

$tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Shared admin layout
$pageTitle = 'Manage Tags';
$activePage = 'tags';
$extraStyles = ['assets/css/admin-tags.css'];

require_once '../includes/admin-header.php';

?>

<div class="tags-page">

    <div class="tags-header">

        <div>
            <h1>Tags</h1>
            <p>Manage tags used to organize blog posts.</p>
        </div>

    </div>

    <?php if ($error !== ''): ?>

        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <div class="tag-form-card">

        <h2>
            <?php echo $editTag ? 'Edit Tag' : 'Add New Tag'; ?>
        </h2>

        <form action="tags.php" method="POST">

            <input type="hidden" name="action" value="save">

            <?php if ($editTag): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int) $editTag['id']; ?>"
                >

            <?php endif; ?>

            <div class="form-group">

                <label for="name">Tag Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter tag name"
                    value="<?php echo htmlspecialchars($editTag['name'] ?? ''); ?>"
                    required
                >

            </div>

            <div class="form-actions">

                <button type="submit" class="save-tag-btn">
                    <?php echo $editTag ? 'Update Tag' : 'Add Tag'; ?>
                </button>

                <?php if ($editTag): ?>

                    <a href="tags.php" class="cancel-btn">
                        Cancel
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>

    <div class="tag-list-card">

        <h2>All Tags</h2>

        <?php if (count($tags) > 0): ?>

            <div class="tag-table-wrapper">

                <table class="tag-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($tags as $tag): ?>

                            <tr>

                                <td>
                                    <?php echo (int) $tag['id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($tag['name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($tag['slug']); ?>
                                </td>

                                <td>
                                    <?php echo date('M d, Y', strtotime($tag['created_at'])); ?>
                                </td>

                                <td>

                                    <div class="tag-actions">

                                        <a
                                            href="tags.php?edit=<?php echo (int) $tag['id']; ?>"
                                            class="edit-tag-btn"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" action="tags.php">

                                            <input type="hidden" name="action" value="delete">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo (int) $tag['id']; ?>"
                                            >

                                            <button type="submit" class="delete-tag-btn">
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

            <p class="empty-tags">
                No tags have been created yet.
            </p>

        <?php endif; ?>

    </div>

</div>

<?php require_once '../includes/admin-footer.php'; ?>