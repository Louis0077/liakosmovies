<div class="tmdb-search">

    <label for="tmdb-search-input">
        Search TMDB
    </label>

    <?php if (isset($movie)): ?>
        <small>Choose a match to update only the extra details below. Your title, genre, description and poster will stay unchanged.</small>
    <?php endif; ?>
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
