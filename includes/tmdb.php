<?php

function tmdbRequest(string $endpoint, array $params = []): array
{
    $token = getenv('TMDB_API_TOKEN');

    if (!$token) {
        throw new RuntimeException('TMDB token is missing.');
    }

    $baseUrl = 'https://api.themoviedb.org/3/';

    $params['language'] = 'en-US';

    $url = $baseUrl . $endpoint . '?' . http_build_query($params);

    $options = [
        'http' => [
            'method' => 'GET',
            'header' => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ],
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0
        ]
    ];

    $context = stream_context_create($options);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        throw new RuntimeException('TMDB connection failed.');
    }

    $status = $http_response_header[0] ?? '';

    if (!preg_match('/^HTTP\/\S+ (\d{3})\b/', $status, $matches)) {
    throw new RuntimeException('Invalid TMDB HTTP response.');
}

$statusCode = (int) $matches[1];

if ($statusCode !== 200) {
    throw new RuntimeException(
        "TMDB request failed with HTTP $statusCode.",
        $statusCode
    );
}

    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new RuntimeException('Invalid TMDB response.');
    }

    return $data;
}