<div align="center">
  <h1>BLG</h1>

  <p><strong>A community blog platform built with native PHP and MySQL.</strong></p>

  <p>
    <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white">
    <img alt="MySQL" src="https://img.shields.io/badge/Database-MySQL-4479A1?logo=mysql&logoColor=white">
    <img alt="No JavaScript build step" src="https://img.shields.io/badge/Build%20Step-None-22C55E">
  </p>
</div>

---

BLG is a complete blog platform built with plain PHP, PDO, server-rendered HTML,
and CSS. It includes a public blog, user accounts and profiles, post publishing,
likes, threaded comments, and a role-protected admin panel — with no framework
and no JavaScript build step.

## Preview

| Public home | Explore posts |
|:---:|:---:|
| ![BLG home page](assets/images/preview-home.png) | ![BLG explore posts page](assets/images/preview-posts.png) |

| Admin dashboard | Manage users |
|:---:|:---:|
| ![BLG admin dashboard](assets/images/preview-admin-dashboard.png) | ![BLG manage users page](assets/images/preview-admin-users.png) |

## Features

- **Public site** — personalized home page, top writers and top posts
  leaderboards, searchable post archive with category/tag filters and sorting,
  post detail pages, and pagination.
- **Accounts** — registration, email verification, login/logout, password
  reset, roles, and account suspension.
- **Profiles** — edit username, email, bio, avatar, and password.
- **Publishing** — create, edit, and delete posts with featured images,
  categories, tags, stable slugs, and `draft` / `published` / `archived`
  statuses.
- **Engagement** — like/unlike posts, threaded comments and replies, and
  author/post leaderboards.
- **Admin panel** — dashboard statistics, user search and suspension, post
  management, category and tag CRUD, and comment moderation.

## Roles

| Role | Capabilities |
| --- | --- |
| **Visitor** | Browse published posts and comments, register, verify email, log in |
| **User** | Create posts, like and comment, manage their own profile |
| **Owner** | Edit or delete their own posts and comments |
| **Admin** | Access the admin panel and manage users, posts, categories, tags, and comments |

## Tech Stack

- **PHP 8.1+** with PDO, sessions, and native features
- **MySQL 5.7+** or **MariaDB 10.4+**
- **Plain HTML5 and CSS3** with responsive media queries
- **PHPMailer 7** for SMTP email
- **Composer** dependencies: PHPMailer, FakerPHP, and image generator
- **Apache/XAMPP** or PHP's built-in server

No framework, JavaScript bundle, or template engine.

## Quick Start

### Requirements

- PHP 8.1+ with `pdo_mysql`, `openssl`, `gd`, `fileinfo`, `ctype`, `filter`, and `hash`
- MySQL 5.7+ or MariaDB 10.4+
- Composer 2
- An SMTP account for verification and password-reset emails
- Write permission on `uploads/` and its subdirectories

### Installation

1. Clone or copy the project into your web server root (for example `htdocs/BLG`).
2. Install dependencies:

   ```bash
   composer install
   ```

3. Create the environment file and edit it:

   ```bash
   cp .env.example .env
   ```

4. Import the database schema:

   ```bash
   mysql -u root -p < database/schema.sql
   ```

   The script creates the `blg` database. To use another name, update
   `database/schema.sql` and `DB_NAME` in `.env`.

5. Prepare upload directories:

   ```bash
   mkdir -p uploads/posts uploads/profiles
   chmod -R 775 uploads
   ```

6. Optional: seed demo data:

   ```bash
   php database/seed.php
   ```

   This generates 100 users (20 admins), 10 categories, 40 tags, 500 posts,
   likes, comments, and images. Seeded passwords are random, so register and
   promote your own account for admin access.

7. Run the app:

   - **XAMPP:** start Apache and MySQL, then open `http://localhost/BLG`.
   - **PHP built-in server:** from the parent directory run
     `php -S localhost:8000`, then open `http://localhost:8000/BLG`.

### Create an Admin

After registering and verifying your account, run:

```sql
UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
```

Log out and back in, then visit `http://localhost/BLG/admin/dashboard.php`.

## Configuration

All settings are read from `.env`:

| Variable | Purpose |
| --- | --- |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | MySQL connection |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP connection |
| `MAIL_FROM_EMAIL`, `MAIL_FROM_NAME` | Sender identity |
| `APP_URL` | Base URL used in email links |

`.env` is git-ignored; only `.env.example` is committed. PHPMailer uses
STARTTLS on port 587.

## Database

![BLG Entity-Relationship Diagram](erd.png)

The schema defines eight tables: `users`, `categories`, `posts`, `post_images`,
`tags`, `post_tags`, `likes`, and `comments`. Full definitions are in
`database/schema.sql`.

Key relationships:

- Users author posts, likes, and comments.
- Categories optionally group posts; deleting a category sets `category_id` to `NULL`.
- Posts and tags share a many-to-many relationship through `post_tags`.
- Posts have likes and comments; comments support nested replies via `parent_id`.
- Deleting a post cascades to its images, tags, likes, and comments.
- Deleting a parent comment cascades to its replies.

## Security

- Passwords hashed with `password_hash()`.
- Verification and reset tokens stored as SHA-256 hashes with expiry and single use.
- Session ID regenerated on login; logout destroys the session.
- Prepared statements, allowlisted filters, and `htmlspecialchars()` output escaping.
- Ownership and admin checks on post and comment actions.
- Image uploads validated by type and size (≤ 5 MB) with randomized filenames.
- `.env`, `vendor/`, and uploaded files excluded from version control.

## Project Structure

```text
BLG/
├── admin/          # Dashboard, users, posts, categories, tags, comments
├── assets/         # CSS styles and README preview images
├── auth/           # Register, login, verification, password reset
├── config/         # Environment, database, and mail configuration
├── database/       # Schema SQL and demo seeder
├── includes/       # Shared layouts, auth helpers, and mailer
├── posts/          # Explore, show, create, edit, and delete posts
├── profile/        # Profile and password settings
├── uploads/        # Git-ignored runtime uploads
├── erd.png         # Entity-relationship diagram
├── index.php       # Public home page
└── README.md
```

## Status

Under active development.
