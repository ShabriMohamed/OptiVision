<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'OptiVision');
define('DB_USER', 'root');
define('DB_PASS', '');

// Flask API URL
define('FLASK_API_URL', 'http://127.0.0.1:5000/predict');

// Start session
session_start();

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>