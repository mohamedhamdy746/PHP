<?php
declare(strict_types=1);

class AuthManager
{
    public static function db(): mysqli
    {
        $connection = new mysqli('mysql', 'app_user', 'app_pass', 'app_db', 3306);
        if ($connection->connect_error) {
            throw new RuntimeException('Connection failed: ' . $connection->connect_error);
        }

        return $connection;
    }

    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();
        return isset($_SESSION['user_id']);
    }

    public static function requireAuth(string $redirectPath = '/auth/login.php'): void
    {
        if (!self::isLoggedIn()) {
            header('Location: ' . $redirectPath);
            exit;
        }
    }

    public static function currentUserDisplayName(): string
    {
        self::startSession();
        $name = (string)($_SESSION['user_name'] ?? '');

        if ($name !== '') {
            return $name;
        }

        return (string)($_SESSION['user_email'] ?? 'User');
    }

    public static function attemptLogin(string $email, string $password): bool
    {
        $connection = self::db();
        $stmt = $connection->prepare('SELECT id, first_name, last_name, username, password FROM students WHERE username = ? LIMIT 1');

        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare login statement: ' . $connection->error);
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();
        $connection->close();

        if (!$user || (string)$user['password'] !== $password) {
            return false;
        }

        self::startSession();
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_email'] = (string)$user['username'];
        $_SESSION['user_name'] = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);

        return true;
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }

        session_destroy();
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
