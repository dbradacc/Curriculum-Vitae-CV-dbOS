<?php
require_once __DIR__ . '/../functions.php';

$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

if (empty($_FILES['cv_file']['name'])) {
    redirect_with_message('../index.php', 'error', 'No file selected.');
}

$file = $_FILES['cv_file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if ($ext !== 'pdf') {
    redirect_with_message('../index.php', 'error', 'Only PDF files allowed.');
}

$original_name = pathinfo($file['name'], PATHINFO_BASENAME);
$filename = 'cv_' . $user['id'] . '_' . time() . '.pdf';
$dest_path = __DIR__ . '/../uploads/cv/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
    redirect_with_message('../index.php', 'error', 'Upload failed.');
}

try {
    $stmt = $pdo->prepare("UPDATE user_profiles SET cv_path = ?, cv_original_name = ? WHERE user_id = ?");
    $stmt->execute([$filename, $original_name, $user['id']]);
    redirect_with_message('../index.php', 'success', 'CV Uploaded successfully!');
} catch (PDOException $e) {
    redirect_with_message('../index.php', 'error', 'Database error.');
}
