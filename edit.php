<?php
session_start();

include 'db_connect.php';
include 'helpers.php';
require_once __DIR__ . '/includes/metadata.php';

require_admin();

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();
if (!$movie) {
    die("Movie not found.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    check_csrf();
    [$tmdbId, $year, $duration, $director, $score, $trailer] = movie_metadata();
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $status = $_POST['status'];
    $description = $_POST['description'];

    // Keep the old poster unless a new one was uploaded.
    $image = save_uploaded_image('image') ?: $movie['image'];

    $stmt = $conn->prepare("UPDATE movies SET title = ?, genre = ?, status = ?, description = ?, image = ?,
        tmdb_id = ?, release_year = ?, duration = ?, director = ?, tmdb_rating = ?, trailer_key = ?
        WHERE movie_id = ?");
    $stmt->bind_param("sssssiiisdsi", $title, $genre, $status, $description, $image,
        $tmdbId, $year, $duration, $director, $score, $trailer, $id);
    if (execute_movie_change($stmt)) {
        $_SESSION['flash'] = 'Movie updated.';
        header("Location: index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit | Liakos Movies</title>
    <link rel="stylesheet" href="tmdb.css">
    <style>
        :root { --main-color: #e50914; --dark-bg: #141414; --card-bg: #2f2f2f; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--dark-bg); color: white; display: flex; justify-content: center; padding: 40px; }
        .form-card { background: var(--card-bg); padding: 30px; border-radius: 15px; width: 100%; max-width: 500px; border: 1px solid #444; }
        h2 { color: #ffc107; text-align: center; margin-bottom: 25px; text-transform: uppercase; }
        label { display: block; margin-bottom: 8px; font-size: 14px; color: #bbb; }
        input, textarea, select { width: 100%; padding: 12px; margin-bottom: 20px; border: 1px solid #444; border-radius: 8px; background: #1f1f1f; color: white; box-sizing: border-box; }
        .current-img { width: 60px; height: 80px; object-fit: cover; border-radius: 5px; margin-bottom: 10px; border: 1px solid var(--main-color); }
        .btn-group { display: flex; gap: 10px; }
        .btn { flex: 1; padding: 12px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; text-align: center; text-decoration: none; transition: 0.3s; }
        .btn-save { background: #ffc107; color: black; }
        .btn-cancel { background: #444; color: white; }
        .btn:hover { opacity: 0.8; transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="form-card">
        <h2>Edit</h2>
        <?php include __DIR__ . '/includes/movie_search.php'; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo intval($movie['movie_id']); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            
            <label>Title</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($movie['title']); ?>" required>
            
            <div style="display:flex; gap:15px;">
                <div style="flex:1;">
                    <label>Genre</label>
                    <input type="text" name="genre" value="<?php echo htmlspecialchars($movie['genre'] ?? ''); ?>">
                </div>
                <div style="flex:1;">
                    <label>Status</label>
                    <select name="status">
                        <option value="Available" <?php if($movie['status'] == 'Available') echo 'selected'; ?>>Available</option>
                        <option value="Coming Soon" <?php if($movie['status'] == 'Coming Soon') echo 'selected'; ?>>Coming Soon</option>
                    </select>
                </div>
            </div>

            <label>Description</label>
            <textarea name="description" rows="4"><?php echo htmlspecialchars($movie['description']); ?></textarea>

            <label>Change Poster</label>
            <?php if($movie['image']): ?>
                <img src="<?php echo htmlspecialchars(poster_src($movie['image'])); ?>" class="current-img">
            <?php endif; ?>
            <input type="file" name="image" accept="image/*">

            <?php include __DIR__ . '/includes/movie_fields.php'; ?>
            <div class="btn-group">
                <button type="submit" class="btn btn-save">Save</button>
                <a href="index.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
    <script src="js/tmdb.js"></script>
</body>
</html>
