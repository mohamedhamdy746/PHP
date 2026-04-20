<?php
declare(strict_types=1);

function getDbConnection(): mysqli
{
    $conn = new mysqli('mysql', 'app_user', 'app_pass', 'app_db', 3306);
    if ($conn->connect_error) {
        throw new RuntimeException('Connection failed: ' . $conn->connect_error);
    }

    return $conn;
}

function startSessionIfNotStarted(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function isLoggedIn(): bool
{
    startSessionIfNotStarted();
    return isset($_SESSION['user_id']);
}

function requireAuth(): void
{
    startSessionIfNotStarted();

    if (!isset($_SESSION['user_id'])) {
        header('Location: /auth/login.php');
        exit;
    }
}

function currentUserDisplayName(): string
{
    startSessionIfNotStarted();

    $name = (string)($_SESSION['user_name'] ?? '');
    if ($name !== '') {
        return $name;
    }

    return (string)($_SESSION['user_email'] ?? 'User');
}
