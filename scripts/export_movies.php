<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../db_connect.php';

$sql = "
    SELECT
        movie_id,
        tmdb_id,
        title,
        genre,
        genres,
        description,
        director,
        keywords,
        cast_members,
        release_year,
        duration,
        tmdb_rating,
        image
    FROM movies
    ORDER BY movie_id
";

$result = $conn->query($sql);

$movies = [];

while ($row = $result->fetch_assoc()) {

    foreach (['genres', 'keywords', 'cast_members'] as $field) {

        $row[$field] = json_decode(
            $row[$field] ?? '[]',
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    $row['movie_id'] = (int) $row['movie_id'];

    $movies[] = $row;
}

$json = json_encode(
    $movies,
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_THROW_ON_ERROR
);

$outputFile = '/export/movies.json';

if (file_put_contents($outputFile, $json) === false) {
    throw new RuntimeException('Could not export movies.');
}

echo "Successfully exported " . count($movies) . " movies.\n";

$conn->close();