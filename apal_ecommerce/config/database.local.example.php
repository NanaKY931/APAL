<?php
declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'database.local.example.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// Copy this file to database.local.php (gitignored) on your deployment server
// and fill in the target MySQL credentials.
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'APAL_database');
define('DB_USER', 'your_mysql_username');
define('DB_PASS', 'your_mysql_password');
