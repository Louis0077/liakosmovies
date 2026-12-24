const recommendationsSection =
    document.getElementById("recommendations");

const recommendationsGrid =
    document.getElementById("recommendations-grid");

const recommendationsStatus =
    document.getElementById("recommendations-status");

const movieId = recommendationsSection.dataset.movieId;

async function loadRecommendations() {

    try {

        recommendationsStatus.textContent =
            "Finding similar movies...";

        const response = await fetch(
            "api/recommendations.php?id=" +
            encodeURIComponent(movieId)
        );

        if (!response.ok) {
            throw new Error(
                `HTTP error: ${response.status}`
            );
        }

        const data = await response.json();

        if (!Array.isArray(data.recommendations)) {
            throw new Error("Invalid API response.");
        }

        if (data.recommendations.length === 0) {

            recommendationsStatus.textContent =
                "No similar movies found.";

            return;
        }

        displayRecommendations(data.recommendations);

        recommendationsStatus.hidden = true;

    } catch (error) {

        console.error(
            "Recommendation error:",
            error
        );

        recommendationsStatus.textContent =
            "Recommendations are temporarily unavailable.";

    }
}

function createRecommendationCard(movie) {

    const card = document.createElement("a");

    card.className = "recommendation-card";

    card.href =
        "details.php?id=" +
        encodeURIComponent(movie.movie_id);

    const posterContainer = document.createElement("div");

    posterContainer.className = "recommendation-poster";

    const poster = document.createElement("img");

    poster.alt = movie.title;

    poster.loading = "lazy";

    if (movie.image) {

        poster.src = movie.image;

        poster.addEventListener("error", function () {

            poster.remove();

            posterContainer.textContent =
                "No poster available";

        });

        posterContainer.appendChild(poster);

    } else {

        posterContainer.textContent =
            "No poster available";
    }

    const information = document.createElement("div");

    information.className = "recommendation-info";

    const title = document.createElement("h3");

    title.textContent = movie.title;

    const metadata = document.createElement("div");

    metadata.className = "recommendation-meta";

    const year = document.createElement("span");

    year.textContent = movie.release_year || "N/A";

    const rating = document.createElement("span");

    rating.className = "recommendation-rating";

    rating.textContent = movie.tmdb_rating !== null
        ? `★ ${Number(movie.tmdb_rating).toFixed(1)}`
        : "N/A";

    metadata.appendChild(year);

    metadata.appendChild(rating);

    information.appendChild(title);

    information.appendChild(metadata);

    card.appendChild(posterContainer);

    card.appendChild(information);

    return card;
}

function displayRecommendations(movies) {

    recommendationsGrid.replaceChildren();

    const fragment = document.createDocumentFragment();

    movies.forEach(movie => {

        const card = createRecommendationCard(movie);

        fragment.appendChild(card);

    });

    recommendationsGrid.appendChild(fragment);
}

loadRecommendations();