<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../helpers.php';

function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_THROW_ON_ERROR
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    sendJson(['error' => 'Method not allowed.'], 405);
}

$movieId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$movieId) {
    sendJson(['error' => 'Invalid movie ID.'], 400);
}

try {

    require_once __DIR__ . '/../db_connect.php';

    $sql = "
        SELECT
            movie_id,
            title,
            genre,
            genres,
            description,
            director,
            keywords,
            cast_members,
            image,
            tmdb_rating,
            release_year
        FROM movies
        ORDER BY movie_id
    ";

    $result = $conn->query($sql);

    $movies = [];
    $movieMap = [];

    while ($row = $result->fetch_assoc()) {

        $id = (int) $row['movie_id'];

        $movieMap[$id] = $row;

        $movies[] = [
            'movie_id' => $id,
            'title' => $row['title'],
            'genre' => $row['genre'] ?? '',
            'description' => $row['description'] ?? '',
            'director' => $row['director'] ?? '',

            'genres' => json_decode(
                $row['genres'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            ),

            'keywords' => json_decode(
                $row['keywords'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            ),

            'cast_members' => json_decode(
                $row['cast_members'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            )
        ];
    }

    $conn->close();

    if (!isset($movieMap[$movieId])) {
        sendJson(['error' => 'Movie not found.'], 404);
    }

    $payload = [
        'movie_id' => $movieId,
        'top_n' => 5,
        'movies' => $movies
    ];

    $jsonPayload = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE |
        JSON_THROW_ON_ERROR
    );

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',

            'header' => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],

            'content' => $jsonPayload,
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0
        ]
    ]);

    $response = @file_get_contents(
        'http://recommender:8000/recommend',
        false,
        $context
    );

    if ($response === false) {
        sendJson([
            'error' => 'Recommendation service unavailable.'
        ], 503);
    }

    $status = $http_response_header[0] ?? '';

    if (!preg_match('/^HTTP\/\S+ 200\b/', $status)) {
        sendJson([
            'error' => 'Recommendation request failed.'
        ], 502);
    }

    $data = json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!isset($data['recommendations']) ||
        !is_array($data['recommendations'])) {

        sendJson([
            'error' => 'Invalid recommendation response.'
        ], 502);
    }

    $recommendations = [];

    foreach ($data['recommendations'] as $item) {

        $id = (int) $item['movie_id'];

        if (!isset($movieMap[$id]) || $id === $movieId) {
            continue;
        }

        $movie = $movieMap[$id];

        $recommendations[] = [
            'movie_id' => $id,
            'title' => $movie['title'],
            'genre' => $movie['genre'],
            'release_year' => $movie['release_year'],
            'tmdb_rating' => $movie['tmdb_rating'],

            'image' => !empty($movie['image'])
                ? poster_src($movie['image'])
                : null,

            'similarity' => (float) $item['similarity']
        ];
    }

    sendJson([
        'movie_id' => $movieId,
        'recommendations' => $recommendations
    ]);

} catch (Throwable $error) {

    error_log(
        'Recommendation error: ' . $error->getMessage()
    );

    sendJson([
        'error' => 'Unable to load recommendations.'
    ], 500);
}