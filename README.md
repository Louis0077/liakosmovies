# Liakos Movies

Liakos Movies is a PHP and MySQL movie catalogue. Visitors can search the collection, filter by genre and watch trailers on YouTube. Admins can add movies manually or import information from [The Movie Database (TMDB)](https://www.themoviedb.org/).

![Liakos Movies home page with search, genre filters and movie cards](docs/home.png)

## Explore the catalogue

- Search local titles, genres and descriptions. Filter the results by genre.
- Open a movie to see its synopsis and availability. When available, the details page also shows the release year, runtime, director, TMDB score and a trailer link.
- The stars on catalogue cards use the local rating. The details page shows the separate TMDB score out of 10.

[View a sample movie details page](docs/details.png)

## Run locally with Docker Compose

Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) and Git, then run these commands.

~~~sh
git clone https://github.com/Louis0077/liakosmovies.git
cd liakosmovies
docker compose up -d --build
~~~

Open [localhost:8080](http://localhost:8080). MySQL loads eight sample movies from [schema.sql](schema.sql) when the database is first created.

Sign in with **admin@example.com** and **admin123**. The demo credentials and Compose settings are for local development only.

Use `docker compose stop` to pause the app and `docker compose start` to resume it. Back up MySQL and custom files in `uploads/` before removing or replacing containers. Custom uploads live inside the web container and can be lost when it is replaced.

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

## Upgrade a pre-TMDB database

Skip this section for a fresh installation or a database that already has the six TMDB columns. Back up your database first. For an older running Compose database, apply [001_tmdb.sql](migrations/001_tmdb.sql) **once** from the project root in PowerShell.

~~~powershell
docker compose cp migrations/001_tmdb.sql db:/tmp/001_tmdb.sql
docker compose exec db mysql -u movies -p liakosmovies -e "SOURCE /tmp/001_tmdb.sql"
~~~

Enter the configured MySQL password when prompted. The migration adds optional columns and a unique TMDB ID without replacing existing rows. It leaves existing movies unlinked until an admin selects a match.

## How it works

The app runs on PHP 8.3 with Apache, MySQL 8.4 and vanilla JavaScript. The browser calls the PHP endpoints using Fetch. PHP reads the token from the container environment and sends it to TMDB.

| Component | Responsibility |
| --- | --- |
| [js/tmdb.js](js/tmdb.js) | Waits 400 ms after typing, cancels stale requests and fills the form |
| [api/search_movies.php](api/search_movies.php) | Returns matching movies for an admin search |
| [api/movie_details.php](api/movie_details.php) | Maps movie details, credits and YouTube videos to form fields |
| [includes/tmdb.php](includes/tmdb.php) | Sends authenticated requests to TMDB |
| [includes/metadata.php](includes/metadata.php) | Validates optional fields and handles duplicate IDs |
| [helpers.php](helpers.php) | Checks admin access, validates CSRF tokens and handles posters |

## Credits

<a href="https://www.themoviedb.org/"><img src="docs/tmdb.svg" width="92" alt="TMDB"></a>

This product uses the TMDB API but is not endorsed or certified by TMDB.

Movie information and remote poster images are provided by [TMDB](https://www.themoviedb.org/). Trailer links open on YouTube. The [TMDB logo](https://commons.wikimedia.org/wiki/File:Tmdb.new.logo.svg) is used for attribution under the [TMDB branding guidelines](https://www.themoviedb.org/about/logos-attribution).
