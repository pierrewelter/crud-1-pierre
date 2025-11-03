<?php
// db.php - Simple PDO wrapper using SQLite. Creates DB and tables if missing.
session_start();

$dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$dsn = 'sqlite:' . $dir . DIRECTORY_SEPARATOR . 'database.sqlite';
try {
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE
    )");

    // Create tasks table
    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        description TEXT NOT NULL,
        sector TEXT NOT NULL,
        priority TEXT NOT NULL CHECK(priority IN ('baixa','média','alta')),
        date_created TEXT NOT NULL,
        status TEXT NOT NULL CHECK(status IN ('a fazer','fazendo','pronto')),
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

} catch (PDOException $e) {
    echo '<h1>Erro de conexão com o banco de dados</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    exit;
}
