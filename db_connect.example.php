<?php
// Copy this file to db_connect.php and fill in your own database details.
// db_connect.php is in .gitignore, so your real password never reaches GitHub.
// The getenv() values are used by docker-compose for local development.
$servername = getenv('DB_HOST') ?: "your_host";
$username   = getenv('DB_USER') ?: "your_username";
$password   = getenv('DB_PASS') ?: "your_password";
$dbname     = getenv('DB_NAME') ?: "your_database";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
