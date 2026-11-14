-- Database schema and demo data for Liakos Movies.
-- Import it with phpMyAdmin, or run: mysql -u root -p liakosmovies < schema.sql

CREATE TABLE IF NOT EXISTS roles (
    role_id   INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS movies (
    movie_id    INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(255) NOT NULL,
    genre       VARCHAR(100),
    status      VARCHAR(50),
    description TEXT,
    image       VARCHAR(255),
    rating      TINYINT
);

-- Demo admin account for local development only.
-- Email: admin@example.com  Password: admin123
-- Never use this account on a public server.
INSERT INTO roles (role_name) VALUES ('admin');
INSERT INTO users (username, email, password_hash) VALUES
    ('admin', 'admin@example.com', '$2y$10$uUPo2d4sA7SSxXoo5g0IzeS1FTcjBraUZN6vtem3pdAiLZbXp1t4S');
INSERT INTO user_roles (user_id, role_id) VALUES (1, 1);

INSERT INTO movies (title, genre, status, description, image, rating) VALUES
    ('Inception', 'Sci-Fi', 'Available', 'A thief who steals secrets through dreams is given one last job: planting an idea instead of stealing one.', 'inception.png', 5),
    ('The Godfather', 'Drama', 'Available', 'The ageing head of a crime family hands control of his empire to his reluctant son.', 'the-godfather.png', 5),
    ('Spirited Away', 'Animation', 'Available', 'A young girl wanders into a world of spirits and must work in a bathhouse to save her parents.', 'spirited-away.png', 4),
    ('Interstellar', 'Sci-Fi', 'Coming Soon', 'A team of explorers travels through a wormhole to find a new home for humanity.', 'interstellar.png', 0);
