<?php
/**
 * Database Configuration
 * MySQL Connection using PDO
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'ambu_db');
define('DB_USER', 'root');
define('DB_PASS', 'Jasprit@123'); // Your MySQL password

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
