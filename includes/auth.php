
<?php

// Start session if it hasn't already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// var_dump($_SESSION); // Debugging line to check session contents

// Check if user is logged in
function require_login() {

    if (!isset($_SESSION['user_id'])) {
        header("Location: /BLG/auth/login.php");
        exit;
    }
}

// Check if user is an admin
function require_admin() {

    require_login();
    if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
        http_response_code(403);
        exit("Access denied. Admins only.");
    }
}

?>
