<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'database/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Get the redirect URL from the form submission
    $redirect_url = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : 'index.php';

    $stmt = $pdo->prepare('SELECT * FROM User WHERE username = :username');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['passwordHash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['profileImage'] = $user['profileImage'] ?: 'images/default_user.jpg';
        $_SESSION['userStatus'] = $user['userStatus'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['isAdmin'] = $user['isAdmin'];

        // Redirect to the page the user was on before login
        header("Location: $redirect_url");
        exit;
    } else {
        echo 'Invalid username or password';
    }
}
