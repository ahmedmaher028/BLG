
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

require_admin();

$message = '';
$error = '';

// Handle account status changes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $userId = $_POST['user_id'] ?? '';
    $status = $_POST['status'] ?? '';

    if (!filter_var($userId, FILTER_VALIDATE_INT) || $userId < 1) {
        $error = "Invalid user.";

    } elseif (!in_array($status, ['active', 'suspended'], true)) {
        $error = "Invalid account status.";

    } elseif ($userId == $_SESSION['user_id']) {
        $error = "You cannot change your own account status.";

    } else {

        $sql = "UPDATE users
                SET status = :status
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'status' => $status,
            'id' => $userId
        ]);

        $message = "User account updated successfully.";
    }
}

// Get all users
$sql = "SELECT id, username, email, role, status, created_at
        FROM users
        ORDER BY created_at DESC";

$stmt = $pdo->query($sql);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <nav class="admin-navbar">
        <h2>BLG Admin</h2>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="admin-container">

        <h1>Manage Users</h1>
        <p class="subtitle">View and manage registered accounts.</p>

        <?php if ($message): ?>
            <p class="success">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($users as $user): ?>

                        <tr>
                            <td><?= $user['id'] ?></td>

                            <td>
                                <?= htmlspecialchars($user['username']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['email']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['role']) ?>
                            </td>

                            <td>
                                <span class="status <?= $user['status'] ?>">
                                    <?= htmlspecialchars($user['status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($user['id'] != $_SESSION['user_id']): ?>

                                    <form method="POST" action="">

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= $user['id'] ?>"
                                        >

                                        <?php if ($user['status'] === 'active'): ?>

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="suspended"
                                            >

                                            <button type="submit" class="suspend-btn">
                                                Suspend
                                            </button>

                                        <?php else: ?>

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="active"
                                            >

                                            <button type="submit" class="activate-btn">
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                <?php else: ?>

                                    <span>Current Admin</span>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </main>

</body>
</html>
