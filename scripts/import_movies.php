<?php

declare(strict_types=1);
//Αρχικοποίηση

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/tmdb.php';
require_once __DIR__ . '/../helpers.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$options = getopt('', [
    'limit:',
    'dry-run',
    'enrich-existing'
]);

$limit = filter_var(
    $options['limit'] ?? 100,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 500
        ]
    ]
);

if ($limit === false) {
    exit("Invalid limit. Use a number between 1 and 500.\n");
}

$dryRun = isset($options['dry-run']);
$enrichExisting = isset($options['enrich-existing']);

echo "====================================\n";
echo "       LIAKOS MOVIES IMPORT\n";
echo "====================================\n";

echo "Target catalogue size: $limit\n";

if ($dryRun) {
    echo "DRY RUN - No changes will be saved.\n";
}

//Επικοινωνία με το TMDB και διαχείριση αποτυχιών
function requestWithRetry(
    string $endpoint,
    array $params = []
): array {

    for ($attempt = 1; $attempt <= 3; $attempt++) {

        try {

            usleep(300000);

            return tmdbRequest($endpoint, $params);

        } catch (RuntimeException $error) {

            $code = $error->getCode();

            if (!in_array($code, [0, 429, 500, 502, 503, 504], true)) {
                throw $error;
            }

            if ($attempt === 3) {
                throw $error;
            }

            $delay = $code === 429
                ? 10 * $attempt
                : 2 * $attempt;

            echo "Request failed. Retrying in $delay seconds...\n";

            sleep($delay);
        }
    }

    throw new RuntimeException('Maximum retries reached.');
}

//Ανάκτηση όλων των πληροφοριών μιας ταινίας
function getMovieFeatures(int $tmdbId): array
{
    $movie = requestWithRetry("movie/$tmdbId", [
        'append_to_response' => 'credits,keywords,videos'
    ]);

    $genres = array_column(
        $movie['genres'] ?? [],
        'name'
    );

    $keywords = array_column(
        $movie['keywords']['keywords'] ?? [],
        'name'
    );

    $cast = array_column(
        array_slice($movie['credits']['cast'] ?? [], 0, 5),
        'name'
    );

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
            $video['type'] === 'Trailer' &&
            preg_match('/^[A-Za-z0-9_-]{11}$/D', $video['key'])
        ) {
            $trailer = $video['key'];
            break;
        }
    }

    $year = substr($movie['release_date'] ?? '', 0, 4);

    return [
        'tmdb_id' => $movie['id'],
        'title' => $movie['title'],
        'genre' => $genres[0] ?? 'Other',
        'description' => $movie['overview'] ?? '',
        'image' => tmdb_poster_url($movie['poster_path'] ?? ''),
        'release_year' => $year !== '' ? (int) $year : null,
        'duration' => ($movie['runtime'] ?? 0) ?: null,
        'director' => $director,
        'tmdb_rating' => round($movie['vote_average'] ?? 0, 1),
        'trailer_key' => $trailer,

        'genres' => json_encode(
            $genres,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),

        'keywords' => json_encode(
            $keywords,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),

        'cast_members' => json_encode(
            $cast,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        )
    ];
}

//Έλεγχος διπλότυπων ταινιών
function movieExists(
    mysqli $conn,
    int $tmdbId,
    string $title
): bool {

    $stmt = $conn->prepare("
        SELECT movie_id
        FROM movies
        WHERE tmdb_id = ?
           OR (
               tmdb_id IS NULL
               AND LOWER(TRIM(title)) = LOWER(TRIM(?))
           )
        LIMIT 1
    ");

    $stmt->bind_param("is", $tmdbId, $title);

    $stmt->execute();

    return $stmt->get_result()->num_rows > 0;
}

//Αποθήκευση ταινιών στη MySQL
function insertMovie(mysqli $conn, array $movie): void
{
    $sql = "
        INSERT INTO movies (
            title,
            genre,
            status,
            description,
            image,
            tmdb_id,
            release_year,
            duration,
            director,
            tmdb_rating,
            trailer_key,
            genres,
            keywords,
            cast_members
        )
        VALUES (
            ?, ?, 'Available', ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?
        )
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $movie['title'],
        $movie['genre'],
        $movie['description'],
        $movie['image'],
        $movie['tmdb_id'],
        $movie['release_year'],
        $movie['duration'],
        $movie['director'],
        $movie['tmdb_rating'],
        $movie['trailer_key'],
        $movie['genres'],
        $movie['keywords'],
        $movie['cast_members']
    ]);
}

//Εμπλουτισμός των υπαρχουσών ταινιών
function enrichExistingMovies(
    mysqli $conn,
    bool $dryRun
): void {

    $result = $conn->query("
        SELECT movie_id, title, tmdb_id
        FROM movies
        WHERE tmdb_id IS NOT NULL
          AND (
              genres IS NULL
              OR keywords IS NULL
              OR cast_members IS NULL
          )
    ");

    $stmt = $conn->prepare("
        UPDATE movies
        SET genres = COALESCE(genres, ?),
            keywords = COALESCE(keywords, ?),
            cast_members = COALESCE(cast_members, ?)
        WHERE movie_id = ?
    ");

    while ($row = $result->fetch_assoc()) {

        echo "Enriching: {$row['title']}\n";

        $movie = getMovieFeatures((int) $row['tmdb_id']);

        if (!$dryRun) {

            $stmt->execute([
                $movie['genres'],
                $movie['keywords'],
                $movie['cast_members'],
                $row['movie_id']
            ]);
        }
    }
}

if ($enrichExisting) {

    enrichExistingMovies($conn, $dryRun);

    echo "Enrichment completed.\n";

    exit;
}

//Αυτόματη αναζήτηση και εισαγωγή 100 ταινιών
$genreIds = [
    28 => 'Action',
    878 => 'Science Fiction',
    18 => 'Drama',
    35 => 'Comedy',
    27 => 'Horror',
    53 => 'Thriller',
    16 => 'Animation',
    12 => 'Adventure',
    80 => 'Crime',
    10749 => 'Romance'
];

$result = $conn->query("
    SELECT COUNT(*) AS total FROM movies
");

$currentTotal = (int) $result->fetch_assoc()['total'];

$remaining = max(0, $limit - $currentTotal);

$imported = 0;
$skipped = 0;
$seen = [];

echo "Existing movies: $currentTotal\n";
echo "Movies needed: $remaining\n";

if ($remaining === 0) {
    exit("Target already reached.\n");
}

for ($page = 1; $page <= 10; $page++) {

    $batches = [];

    foreach ($genreIds as $genreId => $genreName) {

        echo "Discovering $genreName movies...\n";

        $data = requestWithRetry('discover/movie', [
            'with_genres' => $genreId,
            'sort_by' => 'popularity.desc',
            'vote_count.gte' => 500,
            'include_adult' => 'false',
            'page' => $page
        ]);

        $batches[$genreId] = $data['results'] ?? [];
    }

    for ($position = 0; $position < 20; $position++) {

        foreach ($batches as $genreId => $movies) {

            if ($imported >= $remaining) {
                break 3;
            }

            if (!isset($movies[$position])) {
                continue;
            }

            $candidate = $movies[$position];

            $tmdbId = (int) $candidate['id'];
            $title = $candidate['title'];

            if (isset($seen[$tmdbId])) {
                $skipped++;
                continue;
            }

            $seen[$tmdbId] = true;

            if (movieExists($conn, $tmdbId, $title)) {
                $skipped++;
                continue;
            }

            try {

                $movie = getMovieFeatures($tmdbId);

                if (
                    empty($movie['description']) ||
                    empty($movie['image'])
                ) {
                    $skipped++;
                    continue;
                }

                if (!$dryRun) {
                    insertMovie($conn, $movie);
                }

                $imported++;

                $action = $dryRun ? 'Preview' : 'Imported';

                echo "[$imported/$remaining] ";
                echo "$action: {$movie['title']} ";
                echo "({$movie['release_year']})\n";

            } catch (RuntimeException $error) {

                if ($error->getCode() === 404) {
                    $skipped++;
                    continue;
                }

                throw $error;
            }
        }
    }
}

echo "\n====================================\n";
echo "         IMPORT SUMMARY\n";
echo "====================================\n";

echo "Initial movies: $currentTotal\n";
echo "Skipped candidates: $skipped\n";

if ($dryRun) {

    echo "Movies ready for import: $imported\n";
    echo "Database unchanged.\n";

} else {

    echo "Movies imported: $imported\n";

    $result = $conn->query("
        SELECT COUNT(*) AS total FROM movies
    ");

    $finalTotal = $result->fetch_assoc()['total'];

    echo "Final catalogue size: $finalTotal\n";
}

if ($imported < $remaining) {
    echo "Warning: Target not reached.\n";
}