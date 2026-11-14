<?php
session_start();
include 'db_connect.php';
include 'helpers.php';

require_admin();

// Deleting changes data, so it only happens through a POST form with a CSRF token.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}
check_csrf();

$id = intval($_POST['id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['flash'] = 'Movie deleted.';
    header("Location: index.php");
    exit();
}
echo "Could not delete the movie.";
