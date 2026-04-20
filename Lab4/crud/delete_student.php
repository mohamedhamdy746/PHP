<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';

$id = (int)($_GET['id'] ?? 0);

requireAuth();

if ($id <= 0) {
    header('Location: /crud/students.php');
    exit;
}

$conn = getDbConnection();

$stmtSelect = $conn->prepare('SELECT image_path FROM students WHERE id = ?');
if ($stmtSelect === false) {
    throw new RuntimeException('Failed to prepare select statement: ' . $conn->error);
}

$stmtSelect->bind_param('i', $id);
$stmtSelect->execute();
$result = $stmtSelect->get_result();
$row = $result->fetch_assoc();
$stmtSelect->close();

$stmtDelete = $conn->prepare('DELETE FROM students WHERE id = ?');
if ($stmtDelete === false) {
    throw new RuntimeException('Failed to prepare delete statement: ' . $conn->error);
}

$stmtDelete->bind_param('i', $id);
$stmtDelete->execute();
$stmtDelete->close();
$conn->close();

if ($row && !empty($row['image_path'])) {
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim((string)$row['image_path'], '/'));
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

header('Location: /crud/students.php');
exit;
