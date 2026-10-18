<?php

require_once __DIR__ . '/../config/env.php';

// 1. Define connection parameters
$host     = env('DB_HOST');
$db       = env('DB_NAME');
$user     = env('DB_USER');
$password = env('DB_PASSWORD');

// 2. Build the Data Source Name (DSN)
$dsn = "mysql:host=$host;dbname=$db";

// 3. Configure PDO Options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on SQL errors
];

try {
    // 4. Instantiate the PDO instance
    $pdo = new PDO($dsn, $user, $password, $options);
    // echo "Connected successfully!";
    
} catch (\PDOException $e) {
    // Never echo $e->getMessage() in production as it can expose database credentials
    echo "Database connection failed: ".$e->getMessage();
}