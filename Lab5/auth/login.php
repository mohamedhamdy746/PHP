<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';

AuthManager::startSession();

if (AuthManager::isLoggedIn()) {
    header('Location: /crud/students.php');
    exit;
}

$error = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldEmail = trim((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($oldEmail === '' || $password === '') {
        $error = 'Email and password are required.';
    } elseif (!filter_var($oldEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            if (AuthManager::attemptLogin($oldEmail, $password)) {
                header('Location: /crud/students.php');
                exit;
            }

            $error = 'Invalid email or password.';
        } catch (Throwable $e) {
            $error = 'Login failed: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        :root {
            --line: #d8e1f2;
            --text: #1c2a44;
            --bad: #a32134;
            --input-bg: #f4f7fc;
            --primary: #3463ff;
            --primary-dark: #2048d9;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, sans-serif;
            color: var(--text);
            background: linear-gradient(135deg, #eef2ff, #f8fbff);
            display: grid;
            place-items: center;
            padding: 18px;
        }

        .card {
            width: min(420px, 100%);
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 14px 34px rgba(24, 52, 108, 0.12);
            padding: 22px;
        }

        h1 { margin: 0 0 8px; }
        p { margin: 0 0 16px; color: #5c6d8f; }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        input {
            width: 100%;
            border: 1px solid var(--line);
            background: var(--input-bg);
            border-radius: 9px;
            padding: 11px 12px;
            margin-bottom: 12px;
            font: inherit;
        }

        .error {
            color: var(--bad);
            font-weight: 700;
            margin-bottom: 12px;
        }

        .btn {
            width: 100%;
            border: 0;
            border-radius: 10px;
            padding: 10px 16px;
            background: var(--primary);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .btn:hover { background: var(--primary-dark); }

        .links {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 0.9rem;
        }

        a {
            color: #2f5df3;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <section class="card">
        <h1>Login</h1>
        <p>Enter your email and password to view users data.</p>

        <?php if ($error !== ''): ?>
            <div class="error"><?= AuthManager::e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/auth/login.php">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= AuthManager::e($oldEmail) ?>" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>

            <button class="btn" type="submit">Login</button>
        </form>

        <div class="links">
            <a href="/lab5.php">Register new user</a>
            <a href="/crud/students.php">Go to users list</a>
        </div>
    </section>
</body>
</html>
