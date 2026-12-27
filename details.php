<?php
session_start();
include 'db_connect.php';
include 'helpers.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();
if (!$movie) {
    die("Movie not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Details: <?php echo htmlspecialchars($movie['title']); ?></title>
    <style>
        /* Same dark theme as the other pages */
        :root { --main-color: #e50914; --dark-bg: #141414; --card-bg: #2f2f2f; }
        body { font-family: 'Segoe UI', sans-serif; line-height: 1.6; background: var(--dark-bg); color: white; margin: 0; padding: 40px 16px; }
        .movie-card { background: var(--card-bg); max-width: 500px; margin: auto; border-radius: 15px; overflow: hidden; border: 1px solid #444; }
        .poster-container img { max-width: 100%; max-height: 400px; display: block; margin: 25px auto 0; border-radius: 8px; }
        .no-poster { text-align: center; padding: 50px; background: #1f1f1f; color: #888; }
        .content { padding: 30px; }
        h1 { margin-top: 0; border-bottom: 3px solid var(--main-color); display: inline-block; padding-bottom: 5px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .label { font-weight: bold; color: #999; text-transform: uppercase; font-size: 0.85em; display: block; }
        .description-box { margin-top: 30px; padding: 20px; background: #1f1f1f; border-left: 5px solid var(--main-color); border-radius: 0 8px 8px 0; color: #ddd; }
        .actions { margin-top: 30px; padding-top: 20px; border-top: 1px solid #444; display: flex; gap: 10px; }
        .btn { flex: 1; text-align: center; text-decoration: none; padding: 12px 20px; border-radius: 8px; font-weight: bold; color: white; }
        .btn-back { background: #444; }
        .btn-edit { background: #ffc107; color: black; }
        .trailer { display:block; background:#c80813; margin-top:20px; }
        .trailer:hover { background:#a30710; }
        .info-grid { overflow-wrap:anywhere; }
    </style>
    <link rel="stylesheet" href="recommendations.css">
</head>
<body>

    <div class="movie-card">
        <div class="poster-container">
            <?php if (!empty($movie['image'])): ?>
                <img src="<?php echo htmlspecialchars(poster_src($movie['image'])); ?>" alt="Poster">
            <?php else: ?>
                <div class="no-poster">No poster</div>
            <?php endif; ?>
        </div>

        <div class="content">
            <h1><?php echo htmlspecialchars($movie['title']); ?></h1>
            
            <div class="info-grid">
                <div class="info-item">
                    <span class="label">Genre</span>
                    <?php echo htmlspecialchars($movie['genre']); ?>
                </div>
                <div class="info-item">
                    <span class="label">Status</span>
                    <strong><?php echo htmlspecialchars($movie['status']); ?></strong>
                </div>
                <?php foreach ([
                    'release_year' => ['Year', ''], 'duration' => ['Runtime', ' min'],
                    'director' => ['Director', ''], 'tmdb_rating' => ['TMDB rating', ' / 10']
                ] as $key => [$label, $unit]): ?>
                    <?php if (isset($movie[$key])): ?>
                        <div class="info-item">
                            <span class="label"><?= $label ?></span>
                            <?= htmlspecialchars((string)$movie[$key]) . $unit ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="description-box">
                <span class="label">Description</span>
                <?php echo nl2br(htmlspecialchars($movie['description'])); ?>
            </div>

            <?php if (preg_match('/^[A-Za-z0-9_-]{11}$/D', $movie['trailer_key'] ?? '')): ?>
                <a class="btn trailer" target="_blank" rel="noopener noreferrer"
                   href="https://www.youtube.com/watch?v=<?= rawurlencode($movie['trailer_key']) ?>">Watch trailer on YouTube ↗</a>
            <?php endif; ?>

            <div class="actions">
                <a href="index.php" class="btn btn-back">← Back</a>
                <?php if (is_admin()): ?>
                    <a href="edit.php?id=<?php echo intval($movie['movie_id']); ?>" class="btn btn-edit">Edit</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section
    class="recommendations-section"
    id="recommendations"
    data-movie-id="<?= (int) $movie['movie_id'] ?>"
    aria-labelledby="recommendations-title"
>

    <div class="recommendations-header">

        <h2 id="recommendations-title">
            You May Also Like
        </h2>

    </div>

    <div
        id="recommendations-status"
        class="recommendations-status"
        role="status"
    >
        Finding similar movies...
    </div>

    <div
        id="recommendations-grid"
        class="recommendations-grid"
    ></div>

</section>

<script src="js/recommendations.js"></script>

</body>
</html>
<?php $conn->close(); ?>
