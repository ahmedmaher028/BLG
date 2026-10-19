
<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

use Faker\Factory as FakerFactory;
use NicoVerbruggen\ImageGenerator\ImageGenerator;

$faker = FakerFactory::create();
$imageGenerator = new ImageGenerator();

// Number of records to generate
$usersCount = 100;
$adminsCount = 20;
$categoriesCount = 10;
$tagsCount = 40;
$postsCount = 500;
$postTagsCount = 200;
$likesCount = 100;
$commentsCount = 500;


// Create image directories
$profileDir = __DIR__ . '/../uploads/profiles/';
$postDir = __DIR__ . '/../uploads/posts/';



// ========================================
// USERS
// ========================================

$userIds = [];

for ($i = 0; $i < $usersCount; $i++) {

    $username = $faker->unique()->userName();
    $email = $faker->unique()->safeEmail();
    $password = bin2hex(random_bytes(8));
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $filename =  bin2hex(random_bytes(16)) . '.png';

    $imageGenerator->generate(
        output: $profileDir . $filename,
        size: '300x300'
    );


    $role = $i < $adminsCount ? 'admin' : 'user';

    $stmt = $pdo->prepare("
        INSERT INTO users
        (username, email, password, role, profile_image, bio,
         email_verification_token, email_verification_expires)
        VALUES (?, ?, ?, ?, ?, ?, NULL, NULL)
    ");

    $stmt->execute([
        $username,
        $email,
        $hashedPassword,
        $role,
        $filename,
        $faker->sentence()
    ]);

    $userIds[] = $pdo->lastInsertId();
}


// ========================================
// CATEGORIES
// ========================================

$categoryIds = [];

for ($i = 0; $i < $categoriesCount; $i++) {

    $name = ucfirst($faker->unique()->words(2, true));
    $slug = bin2hex(random_bytes(16)) . '-' . strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

    $stmt = $pdo->prepare("
        INSERT INTO categories (name, slug, description)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $slug,
        $faker->sentence()
    ]);

    $categoryIds[] = $pdo->lastInsertId();
}


// ========================================
// TAGS
// ========================================

$tagIds = [];

for ($i = 0; $i < $tagsCount; $i++) {

    $name = ucfirst($faker->unique()->word());
    $slug = bin2hex(random_bytes(16)) . '-' . strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

    $stmt = $pdo->prepare("
        INSERT INTO tags (name, slug)
        VALUES (?, ?)
    ");

    $stmt->execute([
        $name,
        $slug
    ]);

    $tagIds[] = $pdo->lastInsertId();
}


// ========================================
// POSTS
// ========================================

$postIds = [];

for ($i = 0; $i < $postsCount; $i++) {

    $title = $faker->unique()->sentence(5);

    $slug = bin2hex(random_bytes(16)) . '-' . strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));

    $filename = uniqid() . '.png';

    $imageGenerator->generate(
        output: $postDir . $filename,
        size: '1200x800'
    );

    $status = $faker->randomElement([
        'published',
        'published',
        'draft',
        'archived'
    ]);

    $publishedAt = $status === 'published'
        ? date('Y-m-d H:i:s')
        : null;

    $stmt = $pdo->prepare("
        INSERT INTO posts
        (user_id, category_id, title, slug, content,
         featured_image, status, published_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $faker->randomElement($userIds),
        $faker->randomElement($categoryIds),
        $title,
        $slug,
        implode("\n\n", $faker->paragraphs(5)),
        $filename,
        $status,
        $publishedAt
    ]);

    $postIds[] = $pdo->lastInsertId();
}


// ========================================
// POST TAGS
// ========================================

for ($i = 0; $i < $postTagsCount; $i++) {

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO post_tags (post_id, tag_id)
        VALUES (?, ?)
    ");

    $stmt->execute([
        $faker->randomElement($postIds),
        $faker->randomElement($tagIds)
    ]);
}


// ========================================
// LIKES
// ========================================

for ($i = 0; $i < $likesCount; $i++) {

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO likes (user_id, post_id)
        VALUES (?, ?)
    ");

    $stmt->execute([
        $faker->randomElement($userIds),
        $faker->randomElement($postIds)
    ]);
}


// ========================================
// COMMENTS
// ========================================

$commentIds = [];

for ($i = 0; $i < $commentsCount; $i++) {

    $parentId = null;

    if (!empty($commentIds) && $faker->boolean(25)) {
        $parentId = $faker->randomElement($commentIds);
    }

    $stmt = $pdo->prepare("
        INSERT INTO comments (post_id, user_id, parent_id, content)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $faker->randomElement($postIds),
        $faker->randomElement($userIds),
        $parentId,
        $faker->paragraph()
    ]);

    $commentIds[] = $pdo->lastInsertId();
}


echo "Database seeded successfully!";
