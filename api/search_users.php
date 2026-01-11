<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

// Check if term parameter exists
if (!isset($_GET['term'])) {
    echo json_encode([]);
    exit;
}

$term = trim($_GET['term']);

if (strlen($term) < 1) {
    echo json_encode([]);
    exit;
}

try {
    // Search for usernames starting with the term
    $stmt = $pdo->prepare("SELECT username FROM users WHERE username LIKE ? LIMIT 10");
    $stmt->execute([$term . '%']);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($results);
} catch (PDOException $e) {
    // Return empty array on error to avoid breaking frontend
    echo json_encode([]);
}
