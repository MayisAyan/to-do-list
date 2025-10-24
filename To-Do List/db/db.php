<?php
$host = "localhost";
$user = "root";
$password = "123456789";
$database = "myDB";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$database;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

function createTable(PDO $pdo, string $sql, string $tableName)
{
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        echo "Error creating `$tableName` table: " . $e->getMessage() . "<br>";
    }
}

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
", "users");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS user_meta (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        meta_key VARCHAR(100) NOT NULL,
        meta_value TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE(user_id, meta_key)
    )
", "user_meta");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS api_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )
", "api_tokens");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )
", "projects");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS project_meta (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        meta_key VARCHAR(100) NOT NULL,
        meta_value TEXT,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        UNIQUE(project_id, meta_key)
    )
", "project_meta");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
    )
", "tasks");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS task_meta (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        meta_key VARCHAR(100) NOT NULL,
        meta_value TEXT,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        UNIQUE(task_id, meta_key)
    )
", "task_meta");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )
", "comments");

createTable($pdo, "
    CREATE TABLE IF NOT EXISTS comment_meta (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comment_id INT NOT NULL,
        meta_key VARCHAR(100) NOT NULL,
        meta_value TEXT,
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
        UNIQUE(comment_id, meta_key)
    )
", "comment_meta");
