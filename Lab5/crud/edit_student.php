<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/crud.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

AuthManager::requireAuth();

if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid student ID.';
    exit;
}

$errors = [];
$student = CrudManager::findStudent($id);

if (!$student) {
    http_response_code(404);
    echo 'Student not found.';
    exit;
}

$old = [
    'first_name' => (string)$student['first_name'],
    'last_name' => (string)$student['last_name'],
    'department' => (string)$student['department'],
    'country' => (string)$student['country'],
    'address' => (string)$student['address'],
    'gender' => (string)$student['gender'],
    'username' => (string)$student['username'],
    'password' => (string)$student['password'],
];
$oldSkills = $student['skills'] ? array_map('trim', explode(',', (string)$student['skills'])) : [];
$currentImagePath = (string)($student['image_path'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['first_name'] = trim((string)($_POST['first_name'] ?? ''));
    $old['last_name'] = trim((string)($_POST['last_name'] ?? ''));
    $old['department'] = trim((string)($_POST['department'] ?? ''));
    $old['country'] = trim((string)($_POST['country'] ?? ''));
    $old['address'] = trim((string)($_POST['address'] ?? ''));
    $old['gender'] = trim((string)($_POST['gender'] ?? ''));
    $old['username'] = trim((string)($_POST['username'] ?? ''));
    $old['password'] = trim((string)($_POST['password'] ?? ''));
    $oldSkills = $_POST['skills'] ?? [];

    if (!is_array($oldSkills)) {
        $oldSkills = [];
    }

    $result = CrudManager::updateStudent(
        $id,
        [
            'first_name' => $old['first_name'],
            'last_name' => $old['last_name'],
            'department' => $old['department'],
            'country' => $old['country'],
            'address' => $old['address'],
            'gender' => $old['gender'],
            'username' => $old['username'],
            'password' => $old['password'],
            'skills' => $oldSkills,
        ],
        $_FILES['profile_image'] ?? [],
        $currentImagePath,
        dirname(__DIR__)
    );

    $errors = $result['errors'];
    $currentImagePath = $result['image_path'];

    if (count($errors) === 0) {
        header('Location: students.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student</title>
    <style>
        :root {
            --line: #d8e1f2;
            --text: #1c2a44;
            --bad: #a32134;
            --input-bg: #f4f7fc;
            --primary: #3463ff;
            --primary-dark: #2048d9;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, sans-serif;
            color: var(--text);
            background: linear-gradient(135deg, #eef2ff, #f8fbff);
            padding: 24px 14px;
        }

        .panel {
            width: min(860px, 100%);
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 14px 34px rgba(24, 52, 108, 0.12);
            padding: 22px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-size: 0.82rem;
            color: #4f5f7a;
            margin-bottom: 7px;
            font-weight: 700;
        }

        input,
        select,
        textarea {
            width: 100%;
            border: 1px solid var(--line);
            background: var(--input-bg);
            border-radius: 9px;
            padding: 11px 12px;
            color: var(--text);
            font: inherit;
        }

        .choice-row {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            border: 1px solid var(--line);
            background: var(--input-bg);
            border-radius: 9px;
            padding: 11px 12px;
        }

        .choice-row label {
            margin: 0;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .error-list {
            margin: 0 0 18px;
            padding-left: 20px;
            color: var(--bad);
            font-weight: 700;
        }

        .actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 16px;
        }

        .btn {
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 10px 16px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-submit {
            background: var(--primary);
            color: #fff;
        }

        .btn-submit:hover {
            background: var(--primary-dark);
        }

        .btn-back {
            background: #e9eefc;
            color: #2d3f67;
        }

        .preview {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #d0d9ee;
            display: block;
        }

        @media (max-width: 740px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <section class="panel">
        <h1>Edit Student</h1>

        <?php if (count($errors) > 0): ?>
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= AuthManager::e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="edit_student.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= AuthManager::e((string)$id) ?>">

            <div class="grid">
                <div>
                    <label for="first_name">First Name</label>
                    <input id="first_name" name="first_name" type="text" value="<?= AuthManager::e($old['first_name']) ?>">
                </div>

                <div>
                    <label for="last_name">Last Name</label>
                    <input id="last_name" name="last_name" type="text" value="<?= AuthManager::e($old['last_name']) ?>">
                </div>

                <div>
                    <label for="department">Department</label>
                    <input id="department" name="department" type="text" value="<?= AuthManager::e($old['department']) ?>">
                </div>

                <div>
                    <label for="country">Country</label>
                    <select id="country" name="country">
                        <option value="">Select a country</option>
                        <option value="Egypt" <?= $old['country'] === 'Egypt' ? 'selected' : '' ?>>Egypt</option>
                        <option value="10th Of Ramadan" <?= $old['country'] === '10th Of Ramadan' ? 'selected' : '' ?>>10th Of Ramadan</option>
                        <option value="Belbies" <?= $old['country'] === 'Belbies' ? 'selected' : '' ?>>Belbies</option>
                        <option value="Qatar" <?= $old['country'] === 'Qatar' ? 'selected' : '' ?>>Qatar</option>
                        <option value="Afghanstan" <?= $old['country'] === 'Afghanstan' ? 'selected' : '' ?>>Afghanstan</option>
                    </select>
                </div>

                <div class="full">
                    <label for="address">Address</label>
                    <textarea id="address" name="address"><?= AuthManager::e($old['address']) ?></textarea>
                </div>

                <div class="full">
                    <label>Gender</label>
                    <div class="choice-row">
                        <label><input type="radio" name="gender" value="Male" <?= $old['gender'] === 'Male' ? 'checked' : '' ?>>Male</label>
                        <label><input type="radio" name="gender" value="Female" <?= $old['gender'] === 'Female' ? 'checked' : '' ?>>Female</label>
                    </div>
                </div>

                <div>
                    <label for="username">Username (Email)</label>
                    <input id="username" name="username" type="text" value="<?= AuthManager::e($old['username']) ?>">
                </div>

                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="text" value="<?= AuthManager::e($old['password']) ?>">
                </div>

                <div class="full">
                    <label>Professional Skills</label>
                    <div class="choice-row">
                        <label><input type="checkbox" name="skills[]" value="HTML" <?= in_array('HTML', $oldSkills, true) ? 'checked' : '' ?>>HTML</label>
                        <label><input type="checkbox" name="skills[]" value="CSS" <?= in_array('CSS', $oldSkills, true) ? 'checked' : '' ?>>CSS</label>
                        <label><input type="checkbox" name="skills[]" value="JavaScript" <?= in_array('JavaScript', $oldSkills, true) ? 'checked' : '' ?>>JavaScript</label>
                        <label><input type="checkbox" name="skills[]" value="PHP" <?= in_array('PHP', $oldSkills, true) ? 'checked' : '' ?>>PHP</label>
                        <label><input type="checkbox" name="skills[]" value="MySQL" <?= in_array('MySQL', $oldSkills, true) ? 'checked' : '' ?>>MySQL</label>
                        <label><input type="checkbox" name="skills[]" value="Python" <?= in_array('Python', $oldSkills, true) ? 'checked' : '' ?>>Python</label>
                    </div>
                </div>

                <div class="full">
                    <label for="profile_image">Profile Image (optional)</label>
                    <input id="profile_image" name="profile_image" type="file" accept="image/*">
                    <?php if ($currentImagePath !== ''): ?>
                        <p>Current image:</p>
                        <img class="preview" src="<?= AuthManager::e('/' . ltrim($currentImagePath, '/')) ?>" alt="current profile image">
                    <?php endif; ?>
                </div>
            </div>

            <div class="actions">
                <a class="btn btn-back" href="students.php">Cancel</a>
                <button type="submit" class="btn btn-submit">Update</button>
            </div>
        </form>
    </section>
</body>
</html>
