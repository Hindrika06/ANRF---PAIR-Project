<?php
// Set default timezone for the application
date_default_timezone_set('Asia/Kolkata');

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'anrf';
$dbUser = getenv('DB_USER') ?: 'anrfpair1';
$dbPass = getenv('DB_PASS') ?: 'Anrfpair@123';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = null;

// Primary connection attempt: Production credentials
try {
    $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, $pdoOptions);
    $activeHost = $dbHost;
    $activePort = $dbPort;
    $activeUser = $dbUser;
    $activePass = $dbPass;
} catch (PDOException $e1) {
    // Secondary attempt: Local development on port 3306 (root / no password)
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname={$dbName};charset=utf8mb4", 'root', '', $pdoOptions);
        $activeHost = '127.0.0.1';
        $activePort = '3306';
        $activeUser = 'root';
        $activePass = '';
    } catch (PDOException $e2) {
        // Tertiary attempt: Local development on port 3307 (root / no password)
        try {
            $pdo = new PDO("mysql:host=127.0.0.1;port=3307;dbname={$dbName};charset=utf8mb4", 'root', '', $pdoOptions);
            $activeHost = '127.0.0.1';
            $activePort = '3307';
            $activeUser = 'root';
            $activePass = '';
        } catch (PDOException $e3) {
            error_log("Database connection error: " . $e1->getMessage());
            die("Database connection failed. Please ensure the database is running and credentials are correct.");
        }
    }
}

// Define compatibility constants expected across modules
if (!defined('DB_HOST')) define('DB_HOST', $activeHost);
if (!defined('DB_PORT')) define('DB_PORT', $activePort);
if (!defined('DB_NAME')) define('DB_NAME', $dbName);
if (!defined('DB_USER')) define('DB_USER', $activeUser);
if (!defined('DB_PASS')) define('DB_PASS', $activePass);
