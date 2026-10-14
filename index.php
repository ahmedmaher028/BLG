
<?php

require_once 'config/database.php';

session_start();

$pageTitle = "Home";

$isLoggedIn = isset($_SESSION['user_id']);

$username = $isLoggedIn ? $_SESSION['username'] : '';


// =====================================
// Pagination Settings
// =====================================

$postsPerPage = 5;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}


// =====================================
// Count Published Posts
// =====================================

$sql = "SELECT COUNT(*)
        FROM posts
        WHERE status = 'published'";

$stmt = $pdo->query($sql);

$totalPosts = $stmt->fetchColumn();

$totalPages = (int) ceil($totalPosts / $postsPerPage);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $postsPerPage;


// =====================================
// Get Latest Published Posts
// =====================================

$sql = "SELECT
            posts.*,
            users.username,
            categories.name AS category_name,

            (SELECT COUNT(*)
             FROM likes
             WHERE likes.post_id = posts.id) AS likes_count,

            (SELECT COUNT(*)
             FROM comments
             WHERE comments.post_id = posts.id
             AND comments.status = 'published') AS comments_count

        FROM posts

        JOIN users ON posts.user_id = users.id

        LEFT JOIN categories ON posts.category_id = categories.id

        WHERE posts.status = 'published'

        ORDER BY posts.published_at DESC

        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':limit', $postsPerPage, PDO::PARAM_INT);

$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// Top Users Leaderboard
// Ranked by Published Posts
// =====================================

$sql = "SELECT
            users.id,
            users.username,
            users.profile_image,
            COUNT(posts.id) AS posts_count

        FROM users

        JOIN posts
            ON users.id = posts.user_id
            AND posts.status = 'published'

        GROUP BY
            users.id,
            users.username,
            users.profile_image

        ORDER BY
            posts_count DESC,
            users.username ASC

        LIMIT 5";

$stmt = $pdo->query($sql);

$topUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// Top Posts Leaderboard
// Ranked by Likes
// =====================================

$sql = "SELECT
            posts.id,
            posts.title,
            posts.slug,
            posts.user_id,
            users.username,

            (SELECT COUNT(*)
             FROM likes
             WHERE likes.post_id = posts.id) AS likes_count

        FROM posts

        JOIN users ON posts.user_id = users.id

        WHERE posts.status = 'published'

        ORDER BY
            likes_count DESC,
            posts.published_at DESC

        LIMIT 5";

$stmt = $pdo->query($sql);

$topPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG - <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="stylesheet" href="assets/css/home.css">

</head>

<body>

    <!-- =====================================
         Navbar
    ====================================== -->

    <nav class="navbar">

        <a href="index.php" class="logo">BLG<span>.</span></a>

        <div class="nav-links">

            <a href="index.php">Home</a>

            <a href="posts/index.php">Posts</a>

            <?php if ($isLoggedIn): ?>

                <span class="nav-user">
                    Hello, <?= htmlspecialchars($username) ?>
                </span>

                <a href="profile/index.php" class="settings-btn">
                    Settings
                </a>

                <a href="auth/logout.php" class="logout-btn">
                    Logout
                </a>

            <?php else: ?>

                <a href="auth/login.php" class="login-btn">
                    Login
                </a>

                <a href="auth/register.php" class="register-btn">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

    </nav>


    <main>

        <!-- =====================================
             Welcome Section
        ====================================== -->

        <section class="hero">

            <div class="hero-content">

                <?php if ($isLoggedIn): ?>

                    <span class="welcome-label">WELCOME BACK</span>

                    <h1>
                        Hello,
                        <?= htmlspecialchars($username) ?>!
                        <br>
                        Welcome to <span>BLG.</span>
                    </h1>

                    <p>
                        We're happy to have you here.
                        Discover interesting stories, share your ideas,
                        and let your creativity flow.
                    </p>

                    <div class="hero-buttons">

                        <a href="#latest-posts" class="primary-btn">
                            Explore Posts
                        </a>

                        <a href="profile/index.php" class="secondary-btn">
                            Edit Profile
                        </a>

                    </div>

                <?php else: ?>

                    <span class="welcome-label">A PLACE FOR YOUR IDEAS</span>

                    <h1>
                        Every Story
                        <br>
                        Deserves to Be <span>Shared.</span>
                    </h1>

                    <p>
                        Discover inspiring stories, share your thoughts,
                        and connect with a community of creative minds.
                        Your next great story starts here.
                    </p>

                    <div class="hero-buttons">

                        <a href="auth/register.php" class="primary-btn">
                            Join Our Community
                        </a>

                        <a href="auth/login.php" class="secondary-btn">
                            Login
                        </a>

                    </div>

                <?php endif; ?>

            </div>


            <div class="hero-decoration">

                <div class="decoration-card">

                    <span class="decoration-icon">✦</span>

                    <h2>Write. Share. Inspire.</h2>

                    <p>Your ideas can make a difference.</p>

                </div>

            </div>

        </section>


        <!-- =====================================
             Features
        ====================================== -->

        <section class="features">

            <div class="section-heading">

                <span>WHY BLG?</span>

                <h2>A space for every voice.</h2>

                <p>
                    Everything you need to express yourself and explore ideas.
                </p>

            </div>


            <div class="feature-grid">

                <div class="feature-card">

                    <div class="feature-icon">✍</div>

                    <h3>Share Your Stories</h3>

                    <p>
                        Turn your thoughts and experiences into
                        meaningful blog posts.
                    </p>

                </div>


                <div class="feature-card">

                    <div class="feature-icon">♡</div>

                    <h3>Discover Ideas</h3>

                    <p>
                        Explore interesting topics and discover
                        new perspectives.
                    </p>

                </div>


                <div class="feature-card">

                    <div class="feature-icon">✧</div>

                    <h3>Build Your Voice</h3>

                    <p>
                        Express yourself, develop your writing,
                        and inspire others.
                    </p>

                </div>

            </div>

        </section>


        <!-- =====================================
             Leaderboards
        ====================================== -->

        <section class="leaderboards-section">

            <div class="home-section-heading">

                <span>BLG COMMUNITY RANKINGS</span>

                <h2>Leaderboards</h2>

                <p>
                    Discover our most active writers and most appreciated posts.
                </p>

            </div>


            <div class="leaderboards-grid">


                <!-- Top Users -->

                <div class="leaderboard-card">

                    <div class="leaderboard-heading">

                        <div>
                            <span class="leaderboard-label">COMMUNITY</span>

                            <h3>Top Writers</h3>
                        </div>

                        <span class="leaderboard-icon">01</span>

                    </div>


                    <div class="leaderboard-table-wrapper">

                        <table class="leaderboard-table">

                            <thead>

                                <tr>
                                    <th>Rank</th>
                                    <th>Writer</th>
                                    <th>Posts</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (count($topUsers) > 0): ?>

                                    <?php foreach ($topUsers as $index => $user): ?>

                                        <tr>

                                            <td>
                                                <span class="rank-number <?= $index < 3 ? 'top-rank' : '' ?>">
                                                    <?= $index + 1 ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="leaderboard-user">

                                                    <?php if (!empty($user['profile_image'])): ?>

                                                        <img
                                                            src="<?= htmlspecialchars($user['profile_image']) ?>"
                                                            alt="<?= htmlspecialchars($user['username']) ?>"
                                                            class="leaderboard-avatar"
                                                        >

                                                    <?php else: ?>

                                                        <div class="leaderboard-avatar leaderboard-avatar-placeholder">
                                                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                                        </div>

                                                    <?php endif; ?>

                                                    <span>
                                                        <?= htmlspecialchars($user['username']) ?>
                                                    </span>

                                                </div>

                                            </td>

                                            <td class="leaderboard-score">
                                                <?= (int) $user['posts_count'] ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3" class="leaderboard-empty">
                                            No writers have published posts yet.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="leaderboard-footer">
                        Ranked by published posts
                    </div>

                </div>


                <!-- Top Posts -->

                <div class="leaderboard-card">

                    <div class="leaderboard-heading">

                        <div>
                            <span class="leaderboard-label">MOST APPRECIATED</span>

                            <h3>Top Posts</h3>
                        </div>

                        <span class="leaderboard-icon">02</span>

                    </div>


                    <div class="leaderboard-table-wrapper">

                        <table class="leaderboard-table">

                            <thead>

                                <tr>
                                    <th>Rank</th>
                                    <th>Post</th>
                                    <th>Likes</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (count($topPosts) > 0): ?>

                                    <?php foreach ($topPosts as $index => $post): ?>

                                        <tr>

                                            <td>
                                                <span class="rank-number <?= $index < 3 ? 'top-rank' : '' ?>">
                                                    <?= $index + 1 ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="leaderboard-post">

                                                    <a href="posts/show.php?slug=<?= urlencode($post['slug']) ?>">
                                                        <?= htmlspecialchars($post['title']) ?>
                                                    </a>

                                                    <span>
                                                        by <?= htmlspecialchars($post['username']) ?>
                                                    </span>

                                                </div>

                                            </td>

                                            <td class="leaderboard-score">
                                                <?= (int) $post['likes_count'] ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3" class="leaderboard-empty">
                                            No published posts yet.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="leaderboard-footer">
                        Ranked by total likes
                    </div>

                </div>

            </div>

        </section>


        <!-- =====================================
             Latest Blog Posts
        ====================================== -->

        <section class="home-posts" id="latest-posts">

            <div class="home-section-heading">

                <span>EXPLORE OUR CONTENT</span>

                <h2>Latest Blog Posts</h2>

                <p>
                    Discover stories and ideas shared by our community.
                </p>

            </div>


            <?php if (count($posts) > 0): ?>

                <div class="home-post-list">

                    <?php foreach ($posts as $post): ?>

                        <article class="home-post-card">

                            <?php if (!empty($post['featured_image'])): ?>

                                <img
                                    src="uploads/posts/<?= htmlspecialchars($post['featured_image']) ?>"
                                    alt="<?= htmlspecialchars($post['title']) ?>"
                                    class="home-post-image"
                                >

                            <?php else: ?>

                                <div class="home-no-image">
                                    No Featured Image
                                </div>

                            <?php endif; ?>


                            <div class="home-post-content">

                                <h3>
                                    <?= htmlspecialchars($post['title']) ?>
                                </h3>


                                <!-- Author and Date -->

                                <div class="home-post-information">

                                    <span>
                                        By <?= htmlspecialchars($post['username']) ?>
                                    </span>

                                    <span>
                                        <?= date(
                                            'M d, Y',
                                            strtotime($post['published_at'] ?? $post['created_at'])
                                        ) ?>
                                    </span>

                                </div>


                                <!-- Category -->

                                <div class="home-post-category">

                                    Category:

                                    <span>
                                        <?= htmlspecialchars($post['category_name'] ?? 'Uncategorized') ?>
                                    </span>

                                </div>


                                <!-- Description -->

                                <p class="home-post-excerpt">

                                    <?php

                                    $content = strip_tags($post['content']);

                                    echo htmlspecialchars(substr($content, 0, 180));

                                    if (strlen($content) > 180) {
                                        echo '...';
                                    }

                                    ?>

                                </p>


                                <!-- Likes and Comments -->

                                <div class="home-post-stats">

                                    <span>
                                        Likes: <?= (int) $post['likes_count'] ?>
                                    </span>

                                    <span>
                                        Comments: <?= (int) $post['comments_count'] ?>
                                    </span>

                                </div>


                                <!-- Read More -->

                                <a
                                    href="posts/show.php?slug=<?= urlencode($post['slug']) ?>"
                                    class="home-read-more"
                                >
                                    Read More
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <!-- Pagination -->

                <?php if ($totalPages > 1): ?>

                    <div class="pagination">

                        <?php if ($page > 1): ?>

                            <a href="?page=<?= $page - 1 ?>#latest-posts">
                                Previous
                            </a>

                        <?php endif; ?>


                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                            <a
                                href="?page=<?= $i ?>#latest-posts"
                                class="<?= $page === $i ? 'active' : '' ?>"
                            >
                                <?= $i ?>
                            </a>

                        <?php endfor; ?>


                        <?php if ($page < $totalPages): ?>

                            <a href="?page=<?= $page + 1 ?>#latest-posts">
                                Next
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>


            <?php else: ?>

                <div class="home-empty-posts">

                    <h3>No Published Posts Yet</h3>

                    <p>Check back later for new articles.</p>

                </div>

            <?php endif; ?>

        </section>

    </main>


    <!-- =====================================
         Footer
    ====================================== -->

    <footer>

        <p>
            © <?= date('Y') ?> BLG. Made for people who love stories.
        </p>

    </footer>

</body>

</html>
