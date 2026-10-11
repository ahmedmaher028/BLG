<?php

require_once 'config/database.php';

session_start();
 
$pageTitle = "Home";

$isLoggedIn = isset($_SESSION['user_id']);

$username = $isLoggedIn ? $_SESSION['username'] : '';

?>

 
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BLG - <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>


<body>

 
    <!-- Navbar -->

    <nav class="navbar">

        <a href='' class="logo">BLG<span>.</span></a>


        <div class="nav-links">

            <a href=''>Home</a>

            <a href=''>Posts</a>

            <?php if ($isLoggedIn): ?>

                <span class="nav-user">

                    Hello, <?= htmlspecialchars($username) ?>

                </span>

                <a href='auth/logout.php' class="logout-btn">Logout</a>

            <?php else: ?>

                <a href='auth/login.php' class="login-btn">Login</a>

                <a href='auth/register.php' class="register-btn">Get Started</a>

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

                        <a href='' class="primary-btn">

                            Explore Posts

                        </a>

                        <a href='auth/logout.php' class="secondary-btn">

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

                        <a href='' class="primary-btn">

                            Join Our Community

                        </a>


                        <a href='auth/login.php' class="secondary-btn">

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

    </main>


    <!-- Footer -->

    <footer>

        <p>© <?= date('Y') ?> BLG. Made for people who love stories.</p>

    </footer>

</body>

</html>