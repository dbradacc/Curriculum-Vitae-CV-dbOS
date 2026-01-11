<?php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = $_GET['token'] ?? '';
    $user  = $token ? get_user_by_reset_token($pdo, $token) : null;
    if (!$user) {
        echo 'Token invalid sau expirat.';
        exit;
    }
    ?>
    <form method="POST">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <label>Parolă nouă:
        <input type="password" name="password">
      </label>
      <button type="submit">Resetează</button>
    </form>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token    = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $user     = $token ? get_user_by_reset_token($pdo, $token) : null;

    if (!$user) {
        echo 'Token invalid sau expirat.';
        exit;
    }

    if (strlen($password) < 6) {
        echo 'Parola prea scurtă.';
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
    $stmt->execute([$hash, $user['id']]);

    redirect_with_message('index.php', 'success', 'Parola a fost resetată. Te poți autentifica.');
}
