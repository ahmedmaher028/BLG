-- Create database

CREATE DATABASE blg;

-- Select database

USE blg;
 
-- 1. USERS TABLE

CREATE TABLE users (

    id INT AUTO_INCREMENT PRIMARY KEY,

    username VARCHAR(50) NOT NULL UNIQUE,

    email VARCHAR(100) NOT NULL UNIQUE,

    password VARCHAR(255) NOT NULL,

    role ENUM('user', 'admin') DEFAULT 'user',

    profile_image VARCHAR(255) DEFAULT NULL,

    bio TEXT DEFAULT NULL,

    status ENUM('active', 'suspended') DEFAULT 'active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
    ON UPDATE CURRENT_TIMESTAMP

);


-- 2. CATEGORIES TABLE

CREATE TABLE categories (

    id INT AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL UNIQUE,

    slug VARCHAR(120) NOT NULL UNIQUE,

    description TEXT DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);


-- 3. POSTS TABLE

CREATE TABLE posts (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    category_id INT DEFAULT NULL,

    title VARCHAR(255) NOT NULL,

    slug VARCHAR(280) NOT NULL UNIQUE,

    content LONGTEXT NOT NULL,

    featured_image VARCHAR(255) DEFAULT NULL,

    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',

    published_at DATETIME DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
    ON UPDATE CURRENT_TIMESTAMP,


    FOREIGN KEY (user_id) REFERENCES users(id),

    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL

);

-- 4. POST IMAGES TABLE

CREATE TABLE post_images (

    id INT AUTO_INCREMENT PRIMARY KEY,

    post_id INT NOT NULL,

    image_path VARCHAR(255) NOT NULL,

    display_order INT UNSIGNED DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

 
    FOREIGN KEY (post_id) REFERENCES posts(id) 
    ON DELETE CASCADE

);

-- 5. TAGS TABLE

CREATE TABLE tags (

    id INT AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(50) NOT NULL UNIQUE,

    slug VARCHAR(60) NOT NULL UNIQUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);


-- 6. POST TAGS TABLE

CREATE TABLE post_tags (

    post_id INT NOT NULL,

    tag_id INT NOT NULL,

    PRIMARY KEY (post_id, tag_id),

    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,

    FOREIGN KEY (tag_id) REFERENCES tags(id)
    ON DELETE CASCADE

);

 

-- 7. LIKES TABLE

CREATE TABLE likes (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    post_id INT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,


    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,

    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE

);

 

 

-- 8. COMMENTS TABLE

CREATE TABLE comments (

    id INT AUTO_INCREMENT PRIMARY KEY,

    post_id INT NOT NULL,

    user_id INT NOT NULL,

    parent_id INT DEFAULT NULL,

    content TEXT NOT NULL,

    status ENUM('published', 'archived') DEFAULT 'published',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

 

    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,

    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,

    FOREIGN KEY (parent_id) REFERENCES comments(id)
    ON DELETE CASCADE

);

ALTER TABLE users
ADD email_verification_token VARCHAR(255) DEFAULT NULL,
ADD email_verification_expires DATETIME DEFAULT NULL,
ADD password_reset_token VARCHAR(255) DEFAULT NULL,
ADD password_reset_expires DATETIME DEFAULT NULL;