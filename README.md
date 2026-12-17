# Liakos Movies

A movie catalogue web app built with PHP and MySQL. Visitors can browse, search and filter movies. An admin can sign in to add, edit and delete them, including poster uploads.

![Home page](docs/home.png)

## Features

- Browse all movies as cards with poster, genre, status and rating
- Search by title, genre or description, and filter by genre
- Details page for each movie
- Admin sign-in with role-based access (only admins see the edit and delete controls)
- Add and edit movies with a poster upload
- Delete with a confirmation dialog

## Tech stack

- PHP 8.3 (no framework) with `mysqli`
- MySQL 8
- HTML and CSS, a little vanilla JavaScript for the delete dialog
- Docker Compose for local setup

## Run it locally

You only need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
git clone https://github.com/Louis0077/liakosmovies.git
cd liakosmovies
docker compose up --build
```

Open http://localhost:8080. The database is created from `schema.sql` with eight sample movies.

Demo admin account (local only): `admin@example.com` / `admin123`

To stop it, press `Ctrl+C`, then run `docker compose down`. Add `-v` to also delete the database.

### Without Docker (XAMPP or similar)

1. Import `schema.sql` into MySQL.
2. Copy `db_connect.example.php` to `db_connect.php` and fill in your database details.
3. Copy the images from `seed/posters/` into `uploads/`.
4. Serve the folder with Apache and PHP 8.

## Security

| Risk | How it is handled |
| --- | --- |
| SQL injection | Every query with user input uses prepared statements (`helpers.php`, `login.php`, `index.php`) |
| Password storage | Passwords are stored with `password_hash()` and checked with `password_verify()` |
| Session fixation | The session ID is regenerated after sign-in |
| CSRF | Every form that changes data sends a random token, checked with `hash_equals()` |
| Destructive GET links | Delete only works through a POST form, never a link |
| Malicious uploads | The real file type is checked with `finfo` (JPG, PNG, WEBP, GIF only), files are capped at 5MB and renamed to a random name, and `uploads/.htaccess` stops PHP from running in that folder |
| XSS | All database values are escaped with `htmlspecialchars()` before output |
| Secrets in Git | `db_connect.php` is ignored; only the example file is committed |

## Project structure

```
index.php              Movie list, search and genre filter
details.php            Single movie page
login.php, logout.php  Admin sign-in and sign-out
insert.php, edit.php   Add and edit forms (admin only)
delete.php             Delete handler (admin only, POST)
helpers.php            Admin check, CSRF tokens, safe image upload
schema.sql             Tables and sample data
seed/posters/          Sample posters used by the sample data
```

## Screenshots

| Home | Details |
| --- | --- |
| ![Home](docs/home.png) | ![Details](docs/details.png) |

## What I learned

- Why string-built SQL is dangerous, and how prepared statements fix it
- Storing passwords safely with hashing
- Protecting forms with CSRF tokens and validating uploaded files by content
- Running a PHP and MySQL app reproducibly with Docker
