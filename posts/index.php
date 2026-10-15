<?php

require_once '../config/database.php';

session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : '';

$pageTitle = "Explore Posts";

// =====================================
// Get Search and Filter Values
// =====================================

$search = trim($_GET['search'] ?? '');

$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$tagId = filter_input(INPUT_GET, 'tag', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    $categoryId = '';
}

if (!$tagId || $tagId < 1) {
    $tagId = '';
}

$sort = $_GET['sort'] ?? 'newest';

$allowedSorts = ['newest', 'oldest', 'popular'];

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// =====================================
// Pagination
// =====================================

$postsPerPage = 5;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// =====================================
// Get Categories
// =====================================

$sql = "SELECT id, name
        FROM categories
        ORDER BY name ASC";

$stmt = $pdo->query($sql);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// Get Tags
// =====================================

$sql = "SELECT id, name
        FROM tags
        ORDER BY name ASC";

$stmt = $pdo->query($sql);

$tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// Build Search Conditions
// =====================================

$where = ["posts.status = 'published'"];

$params = [];

if ($search !== '') {
    $where[] = "(posts.title LIKE :search_title
                 OR posts.content LIKE :search_content)";

    $params['search_title'] = "%$search%";
    $params['search_content'] = "%$search%";
}

if ($categoryId !== '') {
    $where[] = "posts.category_id = :category_id";
    $params['category_id'] = $categoryId;
}

if ($tagId !== '') {
    $where[] = "EXISTS (
        SELECT 1
        FROM post_tags
        WHERE post_tags.post_id = posts.id
        AND post_tags.tag_id = :tag_id
    )";

    $params['tag_id'] = $tagId;
}

$whereSQL = implode(' AND ', $where);

// =====================================
// Count Matching Posts
// =====================================

$sql = "SELECT COUNT(*)
        FROM posts
        WHERE $whereSQL";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$totalPosts = (int) $stmt->fetchColumn();

$totalPages = (int) ceil($totalPosts / $postsPerPage);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $postsPerPage;

// =====================================
// Sorting
// =====================================

$orderBy = "COALESCE(posts.published_at, posts.created_at) DESC";

if ($sort === 'oldest') {
    $orderBy = "COALESCE(posts.published_at, posts.created_at) ASC";
} elseif ($sort === 'popular') {
    $orderBy = "likes_count DESC,
                COALESCE(posts.published_at, posts.created_at) DESC";
}

// =====================================
// Get Posts
// =====================================

$sql = "SELECT
            posts.id,
            posts.title,
            posts.slug,
            posts.content,
            posts.featured_image,
            posts.published_at,
            posts.created_at,

            users.username,

            categories.name AS category_name,

            (SELECT COUNT(*)
             FROM likes
             WHERE likes.post_id = posts.id) AS likes_count,

            (SELECT COUNT(*)
             FROM comments
             WHERE comments.post_id = posts.id
             AND comments.status = 'published') AS comments_count,

            (SELECT GROUP_CONCAT(tags.name SEPARATOR ', ')
             FROM post_tags
             JOIN tags ON post_tags.tag_id = tags.id
             WHERE post_tags.post_id = posts.id) AS tags_list

        FROM posts

        JOIN users ON posts.user_id = users.id

        LEFT JOIN categories
            ON posts.category_id = categories.id

        WHERE $whereSQL

        ORDER BY $orderBy

        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind search and filter values
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $postsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// Preserve Filters in Pagination
// =====================================

$queryParams = [];

if ($search !== '') {
    $queryParams['search'] = $search;
}

if ($categoryId !== '') {
    $queryParams['category'] = $categoryId;
}

if ($tagId !== '') {
    $queryParams['tag'] = $tagId;
}

if ($sort !== 'newest') {
    $queryParams['sort'] = $sort;
}

function paginationUrl($page, $queryParams) {
    $queryParams['page'] = $page;

    return '?' . http_build_query($queryParams);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG - <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/posts-index.css">

</head>

<body>

    <!-- =====================================
         Navbar
    ====================================== -->

    <nav class="navbar">

        <a href="../index.php" class="logo">BLG<span>.</span></a>

        <div class="nav-links">

            <a href="../index.php">Home</a>

            <a href="index.php" class="active">Posts</a>

            <?php if ($isLoggedIn): ?>

                <span class="nav-user">
                    Hello, <?= htmlspecialchars($username) ?>
                </span>

                <a href="../profile/index.php" class="settings-btn">
                    Settings
                </a>

                <a href="../auth/logout.php" class="logout-btn">
                    Logout
                </a>

            <?php else: ?>

                <a href="../auth/login.php" class="login-btn">
                    Login
                </a>

                <a href="../auth/register.php" class="register-btn">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

    </nav>


    <main class="posts-page">

        <!-- =====================================
             Page Heading
        ====================================== -->

        <section class="posts-hero">

            <span>DISCOVER BLG</span>

            <h1>Explore Posts</h1>

            <p>
                Discover stories, explore topics, and find something interesting to read.
            </p>

        </section>


        <!-- =====================================
             Search and Filters
        ====================================== -->

        <section class="posts-filters">

            <form action="index.php" method="GET">

                <div class="search-field">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search by title or content..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                </div>


                <div class="filter-options">

                    <select name="category">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>


                    <select name="tag">

                        <option value="">All Tags</option>

                        <?php foreach ($tags as $tag): ?>

                            <option
                                value="<?= (int) $tag['id'] ?>"
                                <?= (string) $tagId === (string) $tag['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($tag['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>


                    <select name="sort">

                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>
                            Newest First
                        </option>

                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>
                            Oldest First
                        </option>

                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>
                            Most Liked
                        </option>

                    </select>


                    <button type="submit" class="filter-button">
                        Apply Filters
                    </button>


                    <a href="index.php" class="clear-button">
                        Clear Filters
                    </a>

                </div>

            </form>

        </section>


        <!-- =====================================
             Search Results Information
        ====================================== -->

        <div class="posts-results">

            <h2>Available Posts</h2>

            <p>
                <?= $totalPosts ?> post(s) found
            </p>

        </div>


        <!-- =====================================
             Posts List
        ====================================== -->

        <?php if (count($posts) > 0): ?>

            <div class="posts-list">

                <?php foreach ($posts as $post): ?>

                    <article class="post-card">

                        <?php if (!empty($post['featured_image'])): ?>

                            <img
                                src="../uploads/posts/<?= htmlspecialchars($post['featured_image']) ?>"
                                alt="<?= htmlspecialchars($post['title']) ?>"
                                class="post-card-image"
                            >

                        <?php else: ?>

                            <div class="post-card-no-image">
                                No Featured Image
                            </div>

                        <?php endif; ?>


                        <div class="post-card-content">

                            <div class="post-card-category">

                                <?= htmlspecialchars($post['category_name'] ?? 'Uncategorized') ?>

                            </div>


                            <h3>
                                <a href="show.php?slug=<?= urlencode($post['slug']) ?>">
                                    <?= htmlspecialchars($post['title']) ?>
                                </a>
                            </h3>


                            <div class="post-card-information">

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


                            <p class="post-card-excerpt">

                                <?php

                                $content = strip_tags($post['content']);

                                echo htmlspecialchars(substr($content, 0, 200));

                                if (strlen($content) > 200) {
                                    echo '...';
                                }

                                ?>

                            </p>


                            <?php if (!empty($post['tags_list'])): ?>

                                <div class="post-card-tags">

                                    <?php foreach (explode(',', $post['tags_list']) as $tagName): ?>

                                        <span>
                                            <?= htmlspecialchars(trim($tagName)) ?>
                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>


                            <div class="post-card-footer">

                                <div class="post-card-stats">

                                    <span>
                                        Likes: <?= (int) $post['likes_count'] ?>
                                    </span>

                                    <span>
                                        Comments: <?= (int) $post['comments_count'] ?>
                                    </span>

                                </div>


                                <a
                                    href="show.php?slug=<?= urlencode($post['slug']) ?>"
                                    class="read-post-button"
                                >
                                    Read More
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>


            <!-- =====================================
                 Pagination
            ====================================== -->

            <?php if ($totalPages > 1): ?>

                <div class="posts-pagination">

                    <?php if ($page > 1): ?>

                        <a href="<?= htmlspecialchars(paginationUrl($page - 1, $queryParams)) ?>">
                            Previous
                        </a>

                    <?php endif; ?>


                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <a
                            href="<?= htmlspecialchars(paginationUrl($i, $queryParams)) ?>"
                            class="<?= $page === $i ? 'active' : '' ?>"
                        >
                            <?= $i ?>
                        </a>

                    <?php endfor; ?>


                    <?php if ($page < $totalPages): ?>

                        <a href="<?= htmlspecialchars(paginationUrl($page + 1, $queryParams)) ?>">
                            Next
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


        <?php else: ?>

            <div class="no-posts-found">

                <h3>No Posts Found</h3>

                <p>
                    We couldn't find any posts matching your search or filters.
                </p>

                <a href="index.php">
                    View All Posts
                </a>

            </div>

        <?php endif; ?>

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