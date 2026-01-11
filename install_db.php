<?php
require_once __DIR__ . '/config.php';

$sqlFile = __DIR__ . '/setup_db.sql';

if (!file_exists($sqlFile)) {
    die("Error: setup_db.sql not found.");
}

$sql = file_get_contents($sqlFile);

try {
    $pdo->exec($sql);
    echo "<h1>Database Setup Successful!</h1>";
    echo "<p>Tables `users` and `points` have been created (if they didn't exist).</p>";
    echo "<p><a href='index.php'>Go to Home</a></p>";
} catch (PDOException $e) {
    echo "<h1>Setup Failed</h1>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
