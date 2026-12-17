<?php
/**
 * Database connection configuration (MySQLi).
 */

define('DB_HOST', 'sql211.infinityfree.com');
define('DB_USER', 'if0_43719998');
define('DB_PASS', 'W2ttWSPzgs');
define('DB_NAME', 'if0_43719998_product_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('Database connection failed: ' . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}

$conn->set_charset('utf8mb4');
