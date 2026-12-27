# Liakos Movies

A movie catalogue with content-based recommendations. Open a movie and **You May Also Like** suggests up to five other titles from the local collection. Each suggestion links to its own details page, so you can keep exploring.

![Liakos Movies home page with search, genre filters and movie cards](docs/home.png)

Visitors can search titles, genres and descriptions, filter by genre and watch trailers on YouTube. Admins can manage the catalogue manually or look up movies on [The Movie Database (TMDB)](https://www.themoviedb.org/).

[Movie details screenshot](docs/details.png) · [Recommendation engine](recommender/engine.py) · [Jupyter notebooks](recommender/notebooks) · [Tests](recommender/tests)

## Run locally

Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) and Git. Run the commands below from a terminal. The catalogue and recommendations work without a TMDB token.

~~~sh
git clone https://github.com/Louis0077/liakosmovies.git
cd liakosmovies
# Before the recommendations branch merges, uncomment the next line.
# git switch feature/movie-recommendations
docker compose up -d --build --wait
~~~

Open [the catalogue](http://localhost:8080) and select [Interstellar](http://localhost:8080/details.php?id=4) on a fresh install. Scroll down to **You May Also Like**. A new database starts with eight movies from [schema.sql](schema.sql). The number of suggestions depends on how many titles share features.

**Local demo admin** — `admin@example.com` / `admin123`. The demo credentials and Compose settings are for local development only.

Use `docker compose stop` and `docker compose start` to pause and resume the existing containers. Back up MySQL and any custom files in `uploads/` before replacing containers. Uploaded posters live inside the web container. Removing the database container can also disconnect its anonymous data volume.

## How recommendations work

~~~mermaid
flowchart LR
    Browser["Movie details"] -->|GET| PHP["PHP API"]
    PHP -->|SELECT| DB[(MySQL)]
    DB -->|Movie features| PHP
    PHP -->|POST /recommend| Python["FastAPI"]
    Python -->|IDs and scores| PHP
    PHP -->|Ranked movie cards| Browser
~~~

1. [JavaScript](js/recommendations.js) requests suggestions after the details page loads. The page stays usable if the recommendation service is unavailable.
2. [PHP](api/recommendations.php) reads the current catalogue from MySQL and sends the selected movie ID, the movie features and a limit of five to FastAPI.
3. [The Python engine](recommender/engine.py) combines genres, keywords, cast, director and synopsis. It normalizes names such as `Christopher Nolan` to `christophernolan` and falls back to the primary genre when the genre list is empty.
4. Scikit-learn computes TF-IDF vectors and compares the selected movie with the entire collection using cosine similarity. The engine excludes the selected ID and zero scores, ranks the remaining movies by descending similarity and breaks ties by movie ID.
5. PHP matches the returned IDs to titles, posters, years and TMDB ratings. The browser renders clickable cards.

The similarity score measures shared content. The stars on catalogue cards represent the local rating, while the TMDB rating uses a separate ten-point scale. Recommendations use no viewing history. The service rebuilds the vectors on every request, so catalogue edits take effect without running a notebook.

### Services and endpoints

| Service | Stack | Access |
| --- | --- | --- |
| `web` | PHP 8.3, Apache, JavaScript Fetch API | [localhost:8080](http://localhost:8080) |
| `db` | MySQL 8.4 | Internal Docker network |
| `recommender` | Python 3.13, FastAPI, Pydantic, scikit-learn | Internal Docker network, port 8000 |
| `jupyter` | Jupyter Notebook, pandas, NumPy, Matplotlib | Optional development profile, [localhost:8888](http://localhost:8888) |
| `tests` | Pytest and pytest-cov | On-demand test container |

| Endpoint | Purpose |
| --- | --- |
| [GET /api/recommendations.php?id=4](http://localhost:8080/api/recommendations.php?id=4) | Public JSON response for a local movie ID |
| `GET /api/search_movies.php?query=Inception` | Admin-only TMDB search |
| `GET /api/movie_details.php?id=27205` | Admin-only lookup by TMDB ID |
| `GET http://recommender:8000/health` | Internal service health check |
| `POST http://recommender:8000/recommend` | Internal ranking request. See the [request and response schemas](recommender/schemas.py) |

The two ID systems are independent. In the sample catalogue, Inception has local ID `1` and TMDB ID `27205`.

## Enable TMDB search

You can browse and enter movies manually without a token. To enable admin searches, get an **API Read Access Token** from [TMDB API settings](https://www.themoviedb.org/settings/api).

1. If you have no `.env` yet, copy [.env.example](.env.example) to `.env` next to `docker-compose.yml`. In PowerShell, use `Copy-Item .env.example .env`.
2. Set `TMDB_API_TOKEN=your_read_access_token` in `.env`. Paste only the token after the equals sign, without the Bearer prefix. Keep this file private.
3. For an existing installation, back up custom uploads and run `docker compose up -d --no-deps web` to apply the new environment. On a fresh checkout, use the full startup command above.

### Add a movie

1. Sign in, open **Add Movie** and type at least three characters in **Search TMDB**.
2. Select a match by title and year. Review the title, genre, description, poster and extra details. Set the availability yourself.
3. Choose **Add** to save. A custom poster upload takes priority over the remote TMDB poster URL. Remote posters require an internet connection.

### Update an existing movie

Open **Edit**, search TMDB and select a match. This fills the extra details while keeping the existing title, genre, description and poster. Review the values and choose **Save**. TMDB IDs are unique when supplied.

The app stores a snapshot of the metadata. Select the movie again in **Edit** to refresh it.

## Expand the catalogue with TMDB

The [CLI importer](scripts/import_movies.php) searches ten genres. It saves metadata, poster URLs and available trailer IDs. **The limit is the target catalogue size.** With eight movies already present, a target of 100 adds up to 92 more.

Start with a database backup. Link older movies via **Edit** first so the importer can recognize them by TMDB ID. Preview the changes with a running database and a configured token.

~~~sh
docker compose exec web php scripts/import_movies.php --enrich-existing --dry-run
docker compose exec web php scripts/import_movies.php --limit=100 --dry-run
~~~

After reviewing the previews, run the writes.

~~~sh
docker compose exec web php scripts/import_movies.php --enrich-existing
docker compose exec web php scripts/import_movies.php --limit=100
~~~

Enrichment fills missing genre, keyword and cast lists for movies with a TMDB ID. Run it again after linking more titles. The importer skips previously seen IDs and checks unlinked entries by title. Results depend on TMDB availability and catalogue overlap.

## Upgrade an existing database

Fresh installations already include both migrations. For an older installation, back up the running database and inspect the columns before applying changes.

~~~sh
docker compose exec db mysql -u movies -p liakosmovies -e "SHOW COLUMNS FROM movies"
~~~

Enter the configured MySQL password when prompted. Apply only the missing migrations, in order, once each. If a migration is partially applied, inspect its SQL before continuing.

**1.** If the six TMDB fields are absent, apply [001_tmdb.sql](migrations/001_tmdb.sql).

~~~sh
docker compose cp migrations/001_tmdb.sql db:/tmp/001_tmdb.sql
docker compose exec db mysql -u movies -p liakosmovies -e "SOURCE /tmp/001_tmdb.sql"
~~~

**2.** If `genres`, `keywords` and `cast_members` are absent, apply [002_movie_features.sql](migrations/002_movie_features.sql).

~~~sh
docker compose cp migrations/002_movie_features.sql db:/tmp/002_movie_features.sql
docker compose exec db mysql -u movies -p liakosmovies -e "SOURCE /tmp/002_movie_features.sql"
~~~

## Explore the data in Jupyter

The notebooks use a local snapshot. Run these PowerShell commands from the repository root with MySQL running. The [export script](scripts/export_movies.php) writes the current catalogue to the Git-ignored data directory.

~~~powershell
New-Item -ItemType Directory -Force recommender/notebooks/data
$data = (Resolve-Path recommender/notebooks/data).Path
docker compose run --rm --no-deps -v "${data}:/export" web php scripts/export_movies.php
docker compose up -d --build jupyter
docker compose exec jupyter jupyter server list
~~~

Open [Jupyter](http://localhost:8888) and use the token printed in the terminal. Keep it private. Run the cells in order.

| Notebook | What to explore |
| --- | --- |
| [01 · Python and ML basics](recommender/notebooks/01_python_ml_introduction.ipynb) | DataFrames, arrays, charts and vector similarity |
| [02 · Movie data analysis](recommender/notebooks/02_movie_data_analysis.ipynb) | Reads `movies.json`, cleans the features and writes `movies_processed.json` |
| [03 · Movie recommendations](recommender/notebooks/03_movie_recommendations.ipynb) | Reads the processed data, ranks similar titles and visualizes the scores |

The notebooks were developed with a 100-movie collection. A fresh export contains only the movies currently in your database. Expand the catalogue before reproducing the larger examples.

## Run the tests

The test container uses a small fixture catalogue. It runs independently of MySQL, TMDB and the running web app.

~~~sh
docker compose run --rm --build tests
docker compose run --rm tests python -m pytest -q --cov=engine --cov=main --cov=schemas --cov-report=term-missing
~~~

The [engine tests](recommender/tests/test_engine.py) check feature cleaning, ranking, limits and empty inputs. The [API tests](recommender/tests/test_api.py) exercise FastAPI through TestClient, including validation and error responses.

The last local run passed **35 tests** and covered **78 of 79 Python statements (99%)** across `engine.py`, `main.py` and `schemas.py`. This figure excludes PHP and browser code.

## Credits

<a href="https://www.themoviedb.org/"><img src="docs/tmdb.svg" width="92" alt="TMDB"></a>

This product uses the TMDB API but is not endorsed or certified by TMDB.

Movie information and remote poster images are provided by [TMDB](https://www.themoviedb.org/). Trailer links open on YouTube. The [TMDB logo](https://commons.wikimedia.org/wiki/File:Tmdb.new.logo.svg) is used for attribution under the [TMDB branding guidelines](https://www.themoviedb.org/about/logos-attribution).
