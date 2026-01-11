<?php
// config.php
$DB_HOST = 'localhost';
$DB_NAME = 'r43721brad_dbos';
$DB_USER = 'r43721brad_dbos';
$DB_PASS = '{A{]Sw*[@iR@';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
