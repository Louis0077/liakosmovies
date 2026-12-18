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

$query = $_GET['query'] ?? '';

if (!is_string($query) || trim($query) === '') {
    http_response_code(400);

    echo json_encode([
        'error' => 'Search query is required.'
    ]);

    exit;
}

$query = trim($query);

try {
    $data = tmdbRequest('search/movie', [
        'query' => $query,
        'include_adult' => 'false',
        'page' => 1
    ]);

    $movies = [];

    foreach ($data['results'] ?? [] as $movie) {

        $movies[] = [
            'id' => $movie['id'],
            'title' => $movie['title'],
            'year' => substr($movie['release_date'] ?? '', 0, 4),
            'poster_path' => $movie['poster_path'] ?? null,
            'rating' => $movie['vote_average'] ?? 0
        ];
    }

    echo json_encode($movies, JSON_UNESCAPED_UNICODE);

} catch (RuntimeException $e) {

    http_response_code(502);

    echo json_encode([
        'error' => 'Unable to retrieve movies from TMDB.'
    ]);
}