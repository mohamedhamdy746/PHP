<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';

AuthManager::logout();

header('Location: /auth/login.php');
exit;
