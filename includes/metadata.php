<?php
function movie_metadata(): array
{
    $patterns = [
        'tmdb_id' => '/^[1-9][0-9]{0,9}$/D',
        'release_year' => '/^[1-9][0-9]{3}$/D',
        'duration' => '/^[1-9][0-9]{0,4}$/D',
        'director' => '/^.{1,255}$/uD',
        'tmdb_rating' => '/^(?:[0-9](?:\.[0-9])?|10(?:\.0)?)$/D',
        'trailer_key' => '/^[A-Za-z0-9_-]{11}$/D'
    ];
    $values = [];
    foreach ($patterns as $name => $pattern) {
        $raw = $_POST[$name] ?? '';
        $value = is_string($raw) ? trim($raw) : null;
        if ($value === null || ($value !== '' && !preg_match($pattern, $value))
            || ($name === 'duration' && (int)$value > 65535)
            || ($name === 'tmdb_id' && (int)$value > 4294967295)) {
            http_response_code(400);
            exit("Invalid $name. Go back and correct the field.");
        }
        $values[] = $value === '' ? null : $value;
    }
    return $values;
}

function execute_movie_change(mysqli_stmt $stmt): bool
{
    try {
        return $stmt->execute();
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1062) {
            throw $error;
        }
        http_response_code(409);
        exit('This TMDB movie is already in your catalogue. Go back and choose another movie.');
    }
}
