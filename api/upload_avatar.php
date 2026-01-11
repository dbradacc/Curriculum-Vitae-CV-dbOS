<?php
// api/upload_avatar.php
require_once __DIR__ . '/../functions.php';

$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

if (empty($_FILES['avatar']['name'])) {
    redirect_with_message('../index.php', 'error', 'Niciun fișier selectat.');
}

$file = $_FILES['avatar'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    redirect_with_message('../index.php', 'error', 'Eroare la upload.');
}

$allowed_ext = ['png', 'jpg', 'jpeg'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_ext, true)) {
    redirect_with_message('../index.php', 'error', 'Avatar invalid (doar PNG/JPG).');
}

if ($file['size'] > 2 * 1024 * 1024) {
    redirect_with_message('../index.php', 'error', 'Avatar prea mare (max 2MB).');
}

$filename  = 'avatar_user_' . $user['id'] . '_' . time() . '.' . $ext;
$dest_path = __DIR__ . '/../uploads/avatars/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
    redirect_with_message('../index.php', 'error', 'Nu am putut salva avatarul.');
}

// actualizăm user
$stmt = $pdo->prepare('UPDATE users SET avatar_path = ?, updated_at = NOW() WHERE id = ?');
$stmt->execute([$filename, $user['id']]);

redirect_with_message('../index.php', 'success', 'Avatar actualizat.');
