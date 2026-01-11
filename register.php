<?php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if ($password !== $confirm) {
        redirect_with_message('index.php?mode=register', 'error', 'Parolele nu coincid.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect_with_message('index.php?mode=register', 'error', 'Email invalid.');
    }

    if (strlen($password) < 6) {
        redirect_with_message('index.php?mode=register', 'error', 'Parola trebuie să aibă minim 6 caractere.');
    }

    // Email & username unice
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        redirect_with_message('index.php?mode=register', 'error', 'Există deja un cont cu acest email sau username.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (email, username, password_hash) VALUES (?,?,?)');
    $stmt->execute([$email, $username, $hash]);

    redirect_with_message('index.php', 'success', 'Cont creat. Te poți autentifica.');
}

header('Location: index.php');
