<?php
session_start();
include 'db_connect.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Prepared statement: user input never becomes part of the SQL text.
    $stmt = $conn->prepare(
        "SELECT u.user_id, u.username, u.password_hash, r.role_name
         FROM users u
         JOIN user_roles ur ON u.user_id = ur.user_id
         JOIN roles r ON ur.role_id = r.role_id
         WHERE u.email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    // Passwords are stored as hashes made with password_hash().
    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = strtolower($row['role_name']);

        header("Location: index.php");
        exit();
    }
    $error = "Wrong email or password.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Liakos Movies</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #141414; color: white; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #2f2f2f; padding: 30px; border-radius: 15px; border: 1px solid #444; width: 300px; }
        h2 { color: #e50914; text-align: center; text-transform: uppercase; }
        .err { color: #ff6b6b; font-size: 14px; margin-bottom: 10px; }
        input { width: 100%; padding: 12px; margin: 10px 0; box-sizing: border-box; border: 1px solid #444; border-radius: 8px; background: #1f1f1f; color: white; }
        button { width: 100%; padding: 12px; background: #e50914; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        a { color: #aaa; display: block; text-align: center; margin-top: 15px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Sign in</h2>
        <?php if ($error): ?> <div class="err"><?php echo htmlspecialchars($error); ?></div> <?php endif; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Sign in</button>
        </form>
        <a href="index.php">&larr; Back to movies</a>
    </div>
</body>
</html>
