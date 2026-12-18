<fieldset class="movie-meta">
    <legend>Movie details (optional)</legend>
    <div class="movie-meta-grid">
        <?php foreach ([
            'tmdb_id' => ['TMDB ID', 'type="number" min="1" max="4294967295"'],
            'release_year' => ['Release year', 'type="number" min="1000" max="9999"'],
            'duration' => ['Runtime (min)', 'type="number" min="1" max="65535"'],
            'tmdb_rating' => ['TMDB rating / 10', 'type="number" min="0" max="10" step="0.1"'],
            'director' => ['Director', 'type="text" maxlength="255"'],
            'trailer_key' => ['YouTube video ID', 'type="text" pattern="[A-Za-z0-9_\-]{11}" maxlength="11"']
        ] as $field => [$label, $attrs]): ?>
            <label><?= $label ?>
                <input name="<?= $field ?>" <?= $attrs ?>
                       value="<?= htmlspecialchars((string)($movie[$field] ?? ''), ENT_QUOTES) ?>">
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>
