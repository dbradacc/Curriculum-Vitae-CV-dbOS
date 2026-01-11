<?php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_or_user = trim($_POST['email_or_username'] ?? '');
    $password      = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? OR username = ?');
    $stmt->execute([$email_or_user, $email_or_user]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        redirect_with_message('index.php', 'error', 'Date de autentificare invalide.');
    }

    $_SESSION['user_id'] = $user['id'];
    redirect_with_message('index.php', 'success', 'Bine ai venit în dbOS!');
}

header('Location: index.php');
