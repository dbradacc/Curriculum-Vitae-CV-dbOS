<?php
require_once __DIR__ . '/config.php';

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_profiles LIKE 'cv_original_name'");
    if ($stmt->fetch()) {
        echo "Column `cv_original_name` already exists.";
    } else {
        $pdo->exec("ALTER TABLE user_profiles ADD COLUMN cv_original_name VARCHAR(255) DEFAULT 'My CV.pdf'");
        echo "Column `cv_original_name` added successfully.";
    }
    echo "<br><a href='index.php'>Back to Home</a>";
} catch (PDOException $e) {
    die("Error updating database: " . $e->getMessage());
}
