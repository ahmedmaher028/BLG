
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

    <title>Manage Users - BLG Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-users.css">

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


    <!-- Main Content -->
    <main class="users-container">

        <div class="users-header">

            <div>
                <span class="page-label">ADMINISTRATION</span>

                <h1>Manage Users</h1>

                <p>View and manage registered accounts.</p>
            </div>

            <div class="users-count">

                <span>Total Users</span>

                <strong><?= count($users) ?></strong>

            </div>

        </div>


        <!-- Messages -->
        <?php if ($message): ?>

            <p class="success-message">
                <?= htmlspecialchars($message) ?>
            </p>

        <?php endif; ?>


        <?php if ($error): ?>

            <p class="error-message">
                <?= htmlspecialchars($error) ?>
            </p>

        <?php endif; ?>


        <!-- Users Table -->
        <div class="users-table-container">

            <table class="users-table">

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

                    <?php if (count($users) > 0): ?>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <td class="user-id">
                                    <?= $user['id'] ?>
                                </td>

                                <td class="username-cell">
                                    <?= htmlspecialchars($user['username']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['email']) ?>
                                </td>

                                <td>

                                    <span class="role-badge role-<?= htmlspecialchars($user['role']) ?>">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="status-badge status-<?= htmlspecialchars($user['status']) ?>">
                                        <?= htmlspecialchars(ucfirst($user['status'])) ?>
                                    </span>

                                </td>

                                <td class="action-cell">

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

                                        <span class="current-admin">
                                            Current Admin
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-users">
                                No users found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="users-footer">
            User account management
        </p>

    </main>

</body>

</html>
