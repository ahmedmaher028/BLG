
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

require_login();

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit("User not found.");
}

$error = '';
$success = '';

$profileUsername = $user['username'];
$profileEmail = $user['email'];
$profileBio = $user['bio'] ?? '';

$activeSection = 'profile';

// Display success messages after redirect.
if (isset($_GET['updated']) && $_GET['updated'] === 'profile') {
    $success = "Your profile information has been updated successfully.";
}

if (isset($_GET['updated']) && $_GET['updated'] === 'password') {
    $success = "Your password has been changed successfully.";
}

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // ----------------------------------
    // Update profile information
    // ----------------------------------

    if ($action === 'update_profile') {

        $activeSection = 'profile';

        $profileUsername = trim($_POST['username'] ?? '');
        $profileEmail = trim($_POST['email'] ?? '');
        $profileBio = trim($_POST['bio'] ?? '');

        if ($profileUsername === '' || $profileEmail === '') {

            $error = "Username and email are required.";

        } elseif (!filter_var($profileEmail, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } else {

            // Check for duplicate username or email.
            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE (username = :username OR email = :email)
                AND id != :id
            ");

            $stmt->execute([
                'username' => $profileUsername,
                'email' => $profileEmail,
                'id' => $userId
            ]);

            if ($stmt->fetch()) {
                $error = "That username or email is already in use.";
            }
        }

        $profileImage = $user['profile_image'];
        $newImagePath = null;

        // Handle profile picture upload.
        if (
            $error === '' &&
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {

                $error = "There was a problem uploading your picture.";

            } elseif ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) {

                $error = "Your picture must be smaller than 5MB.";

            } else {

                $temporaryFile = $_FILES['profile_image']['tmp_name'];

                $imageInfo = getimagesize($temporaryFile);

                $extension = '';

                if ($imageInfo) {

                    $mimeType = $imageInfo['mime'];

                    $allowedMimeTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (isset($allowedMimeTypes[$mimeType])) {
                        $extension = $allowedMimeTypes[$mimeType];
                    }
                }

                if ($extension === '') {

                    $error = "Please upload a valid JPG, PNG, or WEBP image.";

                } else {

                    $uploadDirectory = '../uploads/profiles/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
                    $destination = $uploadDirectory . $fileName;

                    if (move_uploaded_file($temporaryFile, $destination)) {

                        $newImagePath = 'uploads/profiles/' . $fileName;
                        $profileImage = $newImagePath;

                    } else {

                        $error = "Failed to save your profile picture.";
                    }
                }
            }
        }

        // Save profile information.
        if ($error === '') {

            $stmt = $pdo->prepare("
                UPDATE users
                SET username = :username,
                    email = :email,
                    bio = :bio,
                    profile_image = :profile_image
                WHERE id = :id
            ");

            $stmt->execute([
                'username' => $profileUsername,
                'email' => $profileEmail,
                'bio' => $profileBio,
                'profile_image' => $profileImage,
                'id' => $userId
            ]);

            $_SESSION['username'] = $profileUsername;

            // Remove old uploaded profile picture.
            if (
                $newImagePath !== null &&
                !empty($user['profile_image']) &&
                strpos($user['profile_image'], 'uploads/profiles/') === 0
            ) {

                $oldImage = '../' . $user['profile_image'];

                if (file_exists($oldImage)) {
                    unlink($oldImage);
                }
            }

            header("Location: index.php?updated=profile");
            exit;
        }
    }

    // ----------------------------------
    // Change password
    // ----------------------------------

    elseif ($action === 'change_password') {

        $activeSection = 'password';

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {

            $error = "Please complete all password fields.";

        } elseif (!password_verify($currentPassword, $user['password'])) {

            $error = "Your current password is incorrect.";

        } elseif (strlen($newPassword) < 8) {

            $error = "Your new password must contain at least 8 characters.";

        } elseif ($newPassword !== $confirmPassword) {

            $error = "The new passwords do not match.";

        } elseif (password_verify($newPassword, $user['password'])) {

            $error = "Your new password must be different from your current password.";

        } else {

            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                UPDATE users
                SET password = :password
                WHERE id = :id
            ");

            $stmt->execute([
                'password' => $hashedPassword,
                'id' => $userId
            ]);

            header("Location: index.php?updated=password");
            exit;
        }
    }
}

// Profile image display.
$profileImageUrl = '';

if (!empty($user['profile_image'])) {
    $profileImageUrl = '../' . $user['profile_image'];
}

$pageTitle = "Account Settings";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
</head>

<body>

<nav class="navbar">

    <a href="../index.php" class="logo">BLG</a>

    <div class="nav-links">

        <a href="../index.php">Home</a>
        <a href="../posts/index.php">Posts</a>
        <a href="index.php" class="active">My Profile</a>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="../admin/dashboard.php">Dashboard</a>
        <?php endif; ?>

        <a href="../auth/logout.php" class="logout-btn">Logout</a>

    </div>

</nav>

<main class="settings-container">

    <!-- Page Heading -->

    <div class="settings-heading">
        <div>
            <span class="settings-eyebrow">ACCOUNT</span>
            <h1>Account Settings</h1>
            <p>Manage your personal information and account security.</p>
        </div>
    </div>

    <!-- Profile Summary -->

    <section class="profile-summary">

        <div class="summary-avatar">

            <?php if ($profileImageUrl !== ''): ?>

                <img
                    src="<?= htmlspecialchars($profileImageUrl) ?>"
                    alt="Profile picture"
                    class="summary-image"
                >

            <?php else: ?>

                <div class="summary-placeholder">
                    <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                </div>

            <?php endif; ?>

        </div>

        <div class="summary-info">
            <h2><?= htmlspecialchars($user['username']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <span class="account-label">
                <?= htmlspecialchars(ucfirst($user['role'])) ?> Account
            </span>
        </div>

    </section>

    <!-- Feedback Messages -->

    <?php if ($success !== ''): ?>

        <div class="alert alert-success">
            <span class="alert-icon">✓</span>
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="alert alert-error">
            <span class="alert-icon">!</span>
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- Profile Information Card -->

    <section class="settings-card">

        <div class="card-heading">
            <div class="card-icon profile-icon">
                <icon-placeholder></icon-placeholder>
            </div>

            <div>
                <h2>Personal Information</h2>
                <p>Update your public profile details.</p>
            </div>
        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
            class="settings-form"
        >

            <input type="hidden" name="action" value="update_profile">

            <!-- Picture -->

            <div class="picture-upload">

                <div class="picture-preview">

                    <?php if ($profileImageUrl !== ''): ?>

                        <img
                            src="<?= htmlspecialchars($profileImageUrl) ?>"
                            alt="Profile picture"
                        >

                    <?php else: ?>

                        <span>
                            <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                        </span>

                    <?php endif; ?>

                </div>

                <div class="picture-details">

                    <label for="profile_image">Profile Picture</label>

                    <p>Choose a new picture for your account.</p>

                    <input
                        type="file"
                        name="profile_image"
                        id="profile_image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>JPG, PNG, or WEBP. Maximum 5MB.</small>

                </div>

            </div>

            <div class="form-divider"></div>

            <!-- Username and Email -->

            <div class="form-grid">

                <div class="form-group">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="<?= htmlspecialchars($profileUsername) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?= htmlspecialchars($profileEmail) ?>"
                        required
                    >

                </div>

            </div>

            <!-- Bio -->

            <div class="form-group">

                <label for="bio">About Me</label>

                <textarea
                    name="bio"
                    id="bio"
                    rows="5"
                    placeholder="Write something about yourself..."
                ><?= htmlspecialchars($profileBio) ?></textarea>

                <small class="field-hint">
                    Tell other readers a little about yourself.
                </small>

            </div>

            <div class="form-footer">

                <span class="form-note">
                    Your changes will be saved to your account.
                </span>

                <button type="submit" class="primary-btn">
                    Save Profile Changes
                </button>

            </div>

        </form>

    </section>

    <!-- Password Card -->

    <section class="settings-card password-card">

        <div class="card-heading">

            <div class="card-icon security-icon">
                <icon-placeholder></icon-placeholder>
            </div>

            <div>
                <h2>Account Security</h2>
                <p>Change your password to keep your account secure.</p>
            </div>

        </div>

        <form method="POST" class="settings-form">

            <input type="hidden" name="action" value="change_password">

            <div class="password-notice">
                You must enter your current password before setting a new one.
            </div>

            <div class="form-group">

                <label for="current_password">Current Password</label>

                <input
                    type="password"
                    name="current_password"
                    id="current_password"
                    placeholder="Enter your current password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label for="new_password">New Password</label>

                    <input
                        type="password"
                        name="new_password"
                        id="new_password"
                        placeholder="At least 8 characters"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">Confirm New Password</label>

                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        placeholder="Repeat your new password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>

            <div class="form-footer">

                <span class="form-note">
                    Your password is stored securely as a hash.
                </span>

                <button type="submit" class="secondary-btn">
                    Update Password
                </button>

            </div>

        </form>

    </section>

    <div class="settings-bottom">
        <a href="../index.php">← Back to Home Page</a>
    </div>

</main>

</body>
</html>
