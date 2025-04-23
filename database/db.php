<?php
$dsn = 'sqlite:' . __DIR__ . '/database.db';
try {
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (PDOException $e) {
    die('Connection failed: ' . $e->getMessage());
}
?>