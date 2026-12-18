<?php
session_start();

include 'db_connect.php';
include 'helpers.php';

require_admin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    check_csrf();
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $status = $_POST['status'];
    $description = $_POST['description'];
    $image = save_uploaded_image('image') ?: tmdb_poster_url($_POST['tmdb_poster_path'] ?? '');

    $stmt = $conn->prepare("INSERT INTO movies (title, genre, status, description, image) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $title, $genre, $status, $description, $image);
    if ($stmt->execute()) {
        $_SESSION['flash'] = 'Movie added.';
        header("Location: index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add | Liakos Movies</title>
    <style>
        :root { --main-color: #e50914; --dark-bg: #141414; --card-bg: #2f2f2f; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--dark-bg); color: white; display: flex; justify-content: center; padding: 40px; }
        .form-card { background: var(--card-bg); padding: 30px; border-radius: 15px; width: 100%; max-width: 500px; border: 1px solid #444; }
        h2 { color: var(--main-color); text-align: center; margin-bottom: 25px; text-transform: uppercase; }
        label { display: block; margin-bottom: 8px; font-size: 14px; color: #bbb; }
        input, textarea, select { width: 100%; padding: 12px; margin-bottom: 20px; border: 1px solid #444; border-radius: 8px; background: #1f1f1f; color: white; box-sizing: border-box; }
        input:focus { border-color: var(--main-color); outline: none; }
        .btn-group { display: flex; gap: 10px; }
        .btn { flex: 1; padding: 12px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; text-align: center; text-decoration: none; transition: 0.3s; }
        .btn-save { background: var(--main-color); color: white; }
        .btn-cancel { background: #444; color: white; }
        .btn:hover { opacity: 0.8; transform: translateY(-2px); }
   .tmdb-search {
    position: relative;
    margin-bottom: 20px;
}

#tmdb-search-input {
    margin-bottom: 8px;
}

#tmdb-message {
    font-size: 13px;
    color: #bbb;
    margin-bottom: 10px;
}

#tmdb-results {
    max-height: 320px;
    overflow-y: auto;
    border-radius: 10px;
}

.tmdb-result {
    display: flex;
    align-items: center;
    gap: 15px;
    width: 100%;
    padding: 10px;
    background: #1f1f1f;
    color: white;
    border: 1px solid #444;
    border-radius: 8px;
    margin-bottom: 6px;
    text-align: left;
    cursor: pointer;
    transition: 0.2s;
}

.tmdb-result:hover {
    background: #383838;
    border-color: var(--main-color);
}

.tmdb-result img {
    width: 50px;
    height: 75px;
    object-fit: cover;
    border-radius: 5px;
}

.tmdb-result strong {
    font-size: 15px;
}

.tmdb-result p {
    color: #aaa;
    font-size: 13px;
    margin: 6px 0 0;
}

.form-divider {
    border: none;
    border-top: 1px solid #555;
    margin: 20px 0;
}

#poster-preview {
    display: block;
    width: 160px;
    max-width: 100%;
    height: auto;
    border-radius: 10px;
    margin: 10px auto 20px;
}
   </style>
</head>
<body>
    <div class="form-card">
        <h2>New Movie</h2>
        <div class="tmdb-search">

    <label for="tmdb-search-input">
        Search TMDB
    </label>

    <input
        type="search"
        id="tmdb-search-input"
        placeholder="Search for a movie..."
        autocomplete="off"
    >

    <div id="tmdb-message" role="status"></div>

    <div id="tmdb-results"></div>

</div>

<hr class="form-divider">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <label>Title</label>
<input type="text" id="title" name="title" required>            
            <div style="display:flex; gap:15px;">
                <div style="flex:1;">
                    <label>Genre</label>
<input
    type="text"
    id="genre"
    name="genre"
    placeholder="e.g. Action"
>                </div>
                <div style="flex:1;">
                    <label>Status</label>
                    <select name="status">
                        <option value="Available">Available</option>
                        <option value="Coming Soon">Coming Soon</option>
                    </select>
                </div>
            </div>

            <label>Description</label>
<textarea
    id="description"
    name="description"
    rows="4"
></textarea>
<input type="hidden" name="tmdb_poster_path" id="tmdb-poster-path" value="">
<div id="poster-container" hidden>

    <label>TMDB poster (used unless you upload your own)</label>

    <img
        id="poster-preview"
        alt="Selected movie poster"
    >

</div>
            <label>Upload custom poster (optional)</label>
            <input type="file" name="image" accept="image/*">

            <div class="btn-group">
                <button type="submit" class="btn btn-save">Add</button>
                <a href="index.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
    <script src="js/tmdb.js"></script>
</body>
</html>
