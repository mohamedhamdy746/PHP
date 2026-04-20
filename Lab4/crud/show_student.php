<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$id = (int)($_GET['id'] ?? 0);

requireAuth();

if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid student ID.';
    exit;
}

$conn = getDbConnection();

$stmt = $conn->prepare('SELECT * FROM students WHERE id = ?');
if ($stmt === false) {
    throw new RuntimeException('Failed to prepare statement: ' . $conn->error);
}

$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

$stmt->close();
$conn->close();

if (!$student) {
    http_response_code(404);
    echo 'Student not found.';
    exit;
}

$skills = $student['skills'] ? array_map('trim', explode(',', (string)$student['skills'])) : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Show Student</title>
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, sans-serif;
            background: linear-gradient(135deg, #eef2ff, #f8fbff);
            color: #1c2a44;
            min-height: 100vh;
            padding: 24px 14px;
        }

        .panel {
            width: min(760px, 100%);
            margin: 0 auto;
            background: #fff;
            border: 1px solid #d8e1f2;
            border-radius: 14px;
            box-shadow: 0 14px 34px rgba(24, 52, 108, 0.12);
            padding: 22px;
        }

        .row {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 8px;
            border-bottom: 1px solid #e9eef8;
            padding: 8px 0;
        }

        .row strong {
            color: #4a5a79;
        }

        .actions {
            margin-top: 16px;
            display: flex;
            gap: 10px;
        }

        a {
            color: #2f5df3;
            text-decoration: none;
            font-weight: 700;
        }

        img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #d0d9ee;
        }

        @media (max-width: 640px) {
            .row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <section class="panel">
        <h1>Student Details</h1>

        <div class="row"><strong>ID</strong><span><?= e((string)$student['id']) ?></span></div>
        <div class="row"><strong>First Name</strong><span><?= e((string)$student['first_name']) ?></span></div>
        <div class="row"><strong>Last Name</strong><span><?= e((string)$student['last_name']) ?></span></div>
        <div class="row"><strong>Department</strong><span><?= e((string)$student['department']) ?></span></div>
        <div class="row"><strong>Country</strong><span><?= e((string)$student['country']) ?></span></div>
        <div class="row"><strong>Address</strong><span><?= e((string)$student['address']) ?></span></div>
        <div class="row"><strong>Gender</strong><span><?= e((string)$student['gender']) ?></span></div>
        <div class="row"><strong>Email</strong><span><?= e((string)$student['username']) ?></span></div>
        <div class="row"><strong>Skills</strong><span><?= e(implode(', ', $skills)) ?></span></div>
        <div class="row"><strong>Image</strong><span><?php if ((string)$student['image_path'] !== ''): ?><img src="<?= e('/' . ltrim((string)$student['image_path'], '/')) ?>" alt="profile image"><?php endif; ?></span></div>
        <div class="row"><strong>Created At</strong><span><?= e((string)($student['created_at'] ?? '')) ?></span></div>

        <div class="actions">
            <a href="students.php">Back to list</a>
            <a href="edit_student.php?id=<?= e((string)$student['id']) ?>">Edit</a>
        </div>
    </section>
</body>
</html>
