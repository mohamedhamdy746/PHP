<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/crud.php';

$id = (int)($_GET['id'] ?? 0);

AuthManager::requireAuth();

if ($id <= 0) {
    header('Location: /crud/students.php');
    exit;
}

CrudManager::deleteStudent($id, dirname(__DIR__));

header('Location: /crud/students.php');
exit;
