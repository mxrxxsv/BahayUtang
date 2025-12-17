<?php

$dbHost = 'localhost';
$dbName = 'loan_app';
$dbUser = 'root'; 
$dbPass = '';     

const APP_BASE = '/BahayUtang/public';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getPDO(): PDO
{
    global $dbHost, $dbName, $dbUser, $dbPass;
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function appUrl(string $path = ''): string
{
    $suffix = '/' . ltrim($path, '/');
    return APP_BASE . ($path === '' ? '' : $suffix);
}

function initializeDatabase(): void
{
    global $dbName;
    $pdo = getPDO();

    // Create user table
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(150) NOT NULL,
        birth_date DATE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Create loan table
    $pdo->exec('CREATE TABLE IF NOT EXISTS loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        middle_name VARCHAR(100),
        last_name VARCHAR(100) NOT NULL,
        gender VARCHAR(20) NOT NULL,
        birth_date DATE NOT NULL,
        mobile_no VARCHAR(50) NOT NULL,
        email VARCHAR(150) NOT NULL,
        address VARCHAR(255) NOT NULL,
        employer VARCHAR(150) NOT NULL,
        loan_amount DECIMAL(12,2) NOT NULL,
        loan_term_months INT NOT NULL,
        interest_rate DECIMAL(5,2) NOT NULL,
        loan_purpose TEXT NOT NULL,
        date_applied DATE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Add status column to loans if missing (for deployments created before status existed)
    $hasStatus = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = "loans" AND COLUMN_NAME = "status"');
    $hasStatus->execute([':db' => $dbName]);
    if ((int)$hasStatus->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE loans ADD status VARCHAR(20) NOT NULL DEFAULT "pending" AFTER interest_rate');
    }

    // Seed default user if none exists
    $exists = $pdo->query('SELECT COUNT(*) AS cnt FROM users')->fetchColumn();
    if ((int)$exists === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password, full_name, birth_date) VALUES (:u, :p, :f, :b)');
        $stmt->execute([
            ':u' => 'admin',
            ':p' => password_hash('admin123', PASSWORD_DEFAULT),
            ':f' => 'Admin User',
            ':b' => '1990-01-01'
        ]);
    }
}

initializeDatabase();
