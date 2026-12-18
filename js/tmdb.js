//Εντοπισμός HTML στοιχείων
const searchInput = document.getElementById("tmdb-search-input");
const resultsContainer = document.getElementById("tmdb-results");
const message = document.getElementById("tmdb-message");

const titleInput = document.getElementById("title");
const genreInput = document.getElementById("genre");
const descriptionInput = document.getElementById("description");

const posterContainer = document.getElementById("poster-container");
const posterPreview = document.getElementById("poster-preview");

//Δημιουργία συνάρτησης Fetch
async function fetchJSON(url, signal) {

    const response = await fetch(url, {
        signal: signal
    });

    const data = await response.json();

    if (!response.ok) {
        throw new Error(
            data.error || "Something went wrong."
        );
    }

    return data;
}

//Δημιουργία Live Search
let searchTimer;
let requestController;

searchInput.addEventListener("input", function () {

    const query = searchInput.value.trim();

    clearTimeout(searchTimer);

    requestController?.abort();

    resultsContainer.replaceChildren();
    message.textContent = "";

    if (query.length < 3) {
        return;
    }

    searchTimer = setTimeout(() => {
        searchMovies(query);
    }, 400);

});

//Δημιουργία συνάρτησης αναζήτησης
async function searchMovies(query) {

    const controller = new AbortController();
    requestController = controller;

    message.textContent = "Searching...";

    try {

        const url =
            "api/search_movies.php?query=" +
            encodeURIComponent(query);

        const movies = await fetchJSON(
            url,
            controller.signal
        );

        if (controller.signal.aborted) {
            return;
        }

        message.textContent = "";

        if (movies.length === 0) {
            message.textContent = "No movies found.";
            return;
        }

        displayMovies(movies);

    } catch (error) {

        if (error.name === "AbortError") {
            return;
        }

        message.textContent = error.message;

    }
}

//Εμφάνιση αποτελεσμάτων στην HTML
function displayMovies(movies) {

    resultsContainer.replaceChildren();

    movies.forEach(movie => {

        const card = document.createElement("button");

        card.type = "button";
        card.className = "tmdb-result";

        if (movie.poster_path) {

            const poster = document.createElement("img");

            poster.src =
                "https://image.tmdb.org/t/p/w92" +
                movie.poster_path;

            poster.alt = movie.title;

            card.appendChild(poster);
        }

        const info = document.createElement("div");

        const title = document.createElement("strong");

        title.textContent = movie.title;

        const details = document.createElement("p");

        details.textContent =
            `${movie.year || "N/A"} • ⭐ ` +
            Number(movie.rating).toFixed(1);

        info.appendChild(title);
        info.appendChild(details);

        card.appendChild(info);

        card.addEventListener("click", () => {
            selectMovie(movie.id);
        });

        resultsContainer.appendChild(card);

    });
}

//Επιλογή ταινίας και αυτόματη συμπλήρωση
async function selectMovie(id) {

    requestController?.abort();

    const controller = new AbortController();
    requestController = controller;

    message.textContent = "Loading movie details...";

    try {

        const url =
            "api/movie_details.php?id=" +
            encodeURIComponent(id);

        const movie = await fetchJSON(
            url,
            controller.signal
        );

        if (controller.signal.aborted) {
            return;
        }

        for (const field of document.querySelectorAll(".movie-meta input")) {
            field.value = movie[field.name] ?? "";
        }

        // Edit keeps the user's existing title, genre, description and poster.
        if (posterContainer) {
            titleInput.value = movie.title || "";

            genreInput.value = movie.genre || "";

            descriptionInput.value =
                movie.description || "";

            document.getElementById("tmdb-poster-path").value = movie.poster_path || "";
            if (movie.poster_path) {

                posterPreview.src =
                    "https://image.tmdb.org/t/p/w500" +
                    movie.poster_path;

                posterPreview.alt = movie.title;

                posterContainer.hidden = false;

            } else {

                posterPreview.removeAttribute("src");
                posterContainer.hidden = true;

            }

        }

        searchInput.value = movie.title;

        resultsContainer.replaceChildren();

        message.textContent =
            "Movie details loaded successfully.";

    } catch (error) {

        if (error.name === "AbortError") {
            return;
        }

        message.textContent = error.message;

    }
}
