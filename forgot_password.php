<?php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $user  = get_user_by_email($pdo, $email);

    if (!$user) {
        redirect_with_message('index.php?mode=forgot', 'error', 'Nu există cont cu acest email.');
    }

    $token = bin2hex(random_bytes(32));
    $stmt  = $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?');
    $stmt->execute([$token, $user['id']]);

    // TODO: trimite email real cu linkul. Deocamdată îl afișăm în flash.
    $link = sprintf('%s/reset_password.php?token=%s', dirname($_SERVER['REQUEST_URI']), $token);
    redirect_with_message('index.php?mode=forgot', 'success', 'Link reset (demo): ' . $link);
}

header('Location: index.php');
