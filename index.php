
<?php

require_once 'config/database.php';

session_start();

$pageTitle = "Home";

$isLoggedIn = isset($_SESSION['user_id']);

$username = $isLoggedIn ? $_SESSION['username'] : '';


// Pagination settings

$postsPerPage = 5;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}


// Count published posts

$sql = "SELECT COUNT(*) FROM posts WHERE status = 'published'";

$stmt = $pdo->query($sql);

$totalPosts = $stmt->fetchColumn();

$totalPages = (int) ceil($totalPosts / $postsPerPage);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}


// Calculate offset

$offset = ($page - 1) * $postsPerPage;


// Get published posts with category, likes and comments counts

$sql = "SELECT
            posts.*,
            users.username,
            categories.name AS category_name,
            (SELECT COUNT(*) FROM likes
             WHERE likes.post_id = posts.id) AS likes_count,
            (SELECT COUNT(*) FROM comments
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

    <!-- Navbar -->

    <nav class="navbar">

        <a href="index.php" class="logo">BLG<span>.</span></a>

        <div class="nav-links">

            <a href="index.php">Home</a>

            <a href="posts/index.php">Posts</a>

            <?php if ($isLoggedIn): ?>

                <span class="nav-user">
                    Hello, <?= htmlspecialchars($username) ?>
                </span>

                <a href="auth/logout.php" class="logout-btn">Logout</a>

            <?php else: ?>

                <a href="auth/login.php" class="login-btn">Login</a>

                <a href="auth/register.php" class="register-btn">Get Started</a>

            <?php endif; ?>

        </div>

    </nav>


    <!-- Welcome Section -->

    <main>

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

                        <a href="auth/logout.php" class="secondary-btn">
                            Logout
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


        <!-- Features -->

        <section class="features">

            <div class="section-heading">

                <span>WHY BLG?</span>

                <h2>A space for every voice.</h2>

                <p>Everything you need to express yourself and explore ideas.</p>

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


        <!-- Latest Blog Posts -->

        <section class="home-posts" id="latest-posts">

            <div class="home-section-heading">

                <span>EXPLORE OUR CONTENT</span>

                <h2>Latest Blog Posts</h2>

                <p>Discover stories and ideas shared by our community.</p>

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


                                <!-- Post Information -->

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


                                <!-- Post Description -->

                                <p class="home-post-excerpt">

                                    <?php

                                    $content = strip_tags($post['content']);

                                    echo htmlspecialchars(substr($content, 0, 180));

                                    if (strlen($content) > 180) {
                                        echo '...';
                                    }

                                    ?>

                                </p>


                                <!-- Likes and Comments Counts -->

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


    <!-- Footer -->

    <footer>

        <p>© <?= date('Y') ?> BLG. Made for people who love stories.</p>

    </footer>

</body>

</html>
