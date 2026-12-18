<?php
// Shared helpers: admin check, CSRF protection and safe image uploads.

function is_admin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_admin(): void
{
    if (!is_admin()) {
        header("Location: login.php");
        exit();
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(400);
        die("Invalid request.");
    }
}

function tmdb_poster_url(string $path): string
{
    if ($path === '') {
        return '';
    }
    if (!preg_match('~\A/[A-Za-z0-9_-]{1,160}\.(?:jpg|jpeg|png|webp)\z~i', $path)) {
        http_response_code(400);
        exit('Invalid TMDB poster path.');
    }
    return 'https://image.tmdb.org/t/p/w500' . $path;
}

function poster_src(string $image): string
{
    return str_starts_with($image, 'https://image.tmdb.org/t/p/w500/')
        ? $image : 'uploads/' . $image;
}

// Saves an uploaded poster and returns its new file name.
// Returns "" when no file was sent. Dies on an invalid file.
function save_uploaded_image(string $field): string
{
    if (empty($_FILES[$field]['name'])) {
        return "";
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        die("Upload failed. Maximum size is 5MB.");
    }

    // Check the real file content, not the name or the browser's claim.
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        die("Only JPG, PNG, WEBP or GIF images are allowed.");
    }

    // Random name, so a user can never choose the file name or extension.
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/uploads/" . $name)) {
        die("Could not save the image.");
    }
    return $name;
}
