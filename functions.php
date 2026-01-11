<?php
// functions.php
require_once __DIR__ . '/config.php';

function current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id']))
        return null;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function get_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function get_user_by_reset_token(PDO $pdo, string $token): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()');
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function get_or_create_profile(PDO $pdo, int $user_id): array
{
    $stmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch();
    if ($profile) {
        return $profile;
    }

    $stmt = $pdo->prepare('INSERT INTO user_profiles (user_id, contact_email) VALUES (?, "")');
    $stmt->execute([$user_id]);

    $stmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function avatar_url(array $user): string
{
    if (!empty($user['avatar_path'])) {
        return 'uploads/avatars/' . htmlspecialchars($user['avatar_path'], ENT_QUOTES, 'UTF-8');
    }
    return 'assets/img/default-avatar.png';
}

function cv_url(?array $profile): ?string
{
    // Priority 1: Root cv.pdf
    if (file_exists(__DIR__ . '/cv.pdf')) {
        return 'cv.pdf';
    }

    // Priority 2: Uploaded via profile
    if (!$profile)
        return null;
    if (!empty($profile['cv_path'])) {
        return 'uploads/cv/' . htmlspecialchars($profile['cv_path'], ENT_QUOTES, 'UTF-8');
    }
    return null;
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    return $user;
}

function redirect_with_message(string $location, string $type, string $msg): void
{
    $_SESSION['flash'][$type] = $msg;
    header("Location: {$location}");
    exit;
}

function flash(string $type): ?string
{
    if (!empty($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}
