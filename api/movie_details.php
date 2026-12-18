<?php

session_start();

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../includes/tmdb.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_admin()) {
    http_response_code(403);

    echo json_encode([
        'error' => 'Access denied.'
    ]);

    exit;
}

session_write_close();

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$id) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Invalid movie ID.'
    ]);

    exit;
}

try {
    $movie = tmdbRequest("movie/$id", [
        'append_to_response' => 'credits,videos'
    ]);

    $director = null;

    foreach ($movie['credits']['crew'] ?? [] as $member) {

        if ($member['job'] === 'Director') {
            $director = $member['name'];
            break;
        }
    }

    $trailer = null;

    foreach ($movie['videos']['results'] ?? [] as $video) {

        if (
            $video['site'] === 'YouTube' &&
            $video['type'] === 'Trailer'
        ) {
            $trailer = $video['key'];
            break;
        }
    }

    $result = [
        'tmdb_id' => $movie['id'],
        'title' => $movie['title'],
        'description' => $movie['overview'] ?? '',
        'genre' => $movie['genres'][0]['name'] ?? '',
        'release_year' => substr(
            $movie['release_date'] ?? '', 0, 4
        ),
        'duration' => ($movie['runtime'] ?? 0) ?: null,
        'director' => $director,
        'tmdb_rating' => round(
            $movie['vote_average'] ?? 0, 1
        ),
        'poster_path' => $movie['poster_path'] ?? null,
        'trailer_key' => $trailer
    ];

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (RuntimeException $e) {

    http_response_code(502);

    echo json_encode([
        'error' => 'Unable to retrieve movie details.'
    ]);
}