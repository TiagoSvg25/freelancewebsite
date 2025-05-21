<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'database/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $userStatus = $_POST['userStatus'];

    // Check password match
    if ($password !== $confirm_password) {
        $_SESSION['auth_error'] = 'Passwords do not match.';
        $_SESSION['show_auth'] = 'register';
        header('Location: homepage.php');
        exit;
    }

    // Check if user exists
    $stmt = $pdo->prepare('SELECT * FROM User WHERE username = :username OR email = :email');
    $stmt->execute(['username' => $username, 'email' => $email]);
    if ($stmt->fetch()) {
        $_SESSION['auth_error'] = 'Username or email already exists.';
        $_SESSION['show_auth'] = 'register';
        header('Location: homepage.php');
        exit;
    }

    // Insert user
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO User (name, username, email, passwordHash, userStatus) VALUES (:name, :username, :email, :passwordHash, :userStatus)');
    $stmt->execute([
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'passwordHash' => $passwordHash,
        'userStatus' => $userStatus
    ]);

    $_SESSION['user_id'] = $pdo->lastInsertId();
    $_SESSION['username'] = $username;
    $_SESSION['isAdmin'] = 0;

    header('Location: homepage.php');
    exit;
}
?>