<?php
// api/update_profile.php
require_once __DIR__ . '/../functions.php';

$user = require_login($pdo);
$profile = get_or_create_profile($pdo, $user['id']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$about    = trim($_POST['about_me'] ?? '');
$projects = trim($_POST['projects'] ?? '');
$contact_email  = trim($_POST['contact_email'] ?? '');
$contact_phone  = trim($_POST['contact_phone'] ?? '');
$contact_extra  = trim($_POST['contact_extra'] ?? '');
$instagram = trim($_POST['instagram_url'] ?? '');
$github    = trim($_POST['github_url'] ?? '');
$linkedin  = trim($_POST['linkedin_url'] ?? '');

$cv_path = $profile['cv_path'] ?? null;

// upload CV PDF dacă este prezent
if (!empty($_FILES['cv_pdf']['name'])) {
    $file = $_FILES['cv_pdf'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_ext = ['pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext, true)) {
            redirect_with_message('../index.php', 'error', 'Fișier CV invalid (doar PDF).');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            redirect_with_message('../index.php', 'error', 'CV prea mare (max 5MB).');
        }

        $filename  = 'cv_user_' . $user['id'] . '_' . time() . '.' . $ext;
        $dest_path = __DIR__ . '/../uploads/cv/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
            redirect_with_message('../index.php', 'error', 'Nu am putut salva CV-ul.');
        }

        $cv_path = $filename;
    }
}

$stmt = $pdo->prepare('UPDATE user_profiles
    SET about_me = ?, projects = ?, contact_email = ?, contact_phone = ?, contact_extra = ?,
        instagram_url = ?, github_url = ?, linkedin_url = ?, cv_path = ?, updated_at = NOW()
    WHERE user_id = ?');
$stmt->execute([
    $about,
    $projects,
    $contact_email,
    $contact_phone,
    $contact_extra,
    $instagram,
    $github,
    $linkedin,
    $cv_path,
    $user['id']
]);

redirect_with_message('../index.php', 'success', 'Profil actualizat.');
