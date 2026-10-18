<?php
require_once __DIR__ . '/../config/env.php';

return [
    'host' => env('MAIL_HOST'),
    'port' => env('MAIL_PORT'),
    'username' => env('MAIL_USERNAME'),
    'password' => env('MAIL_PASSWORD'),
    'from_email' => env('MAIL_FROM_EMAIL'),
    'from_name' => env('MAIL_FROM_NAME'),
    
    'base_url' => env('APP_URL')
];
