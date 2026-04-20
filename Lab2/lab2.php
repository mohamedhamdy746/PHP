<?php
declare(strict_types=1);

require_once __DIR__ . '/student_storage.php';

function e(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$studentsFile = 'students.txt';
$students = loadStudents($studentsFile);
$errors = [];
$statusMessage = '';
$statusClass = '';
$selectedId = trim((string)($_GET['show'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = trim((string)($_POST['action'] ?? 'add'));

	if ($action === 'delete') {
		$deleteId = trim((string)($_POST['delete_id'] ?? ''));
		if ($deleteId === '') {
			$errors[] = 'Missing student identifier for delete action.';
		} else {
			$before = count($students);
			$students = array_values(array_filter(
				$students,
				static function (array $student) use ($deleteId): bool {
					return (string)($student['id'] ?? '') !== $deleteId;
				}
			));

			if (count($students) === $before) {
				$errors[] = 'Student record not found.';
			} elseif (!saveStudents($studentsFile, $students)) {
				$errors[] = 'Failed to update students file after delete.';
			} else {
				$statusMessage = 'Record deleted successfully.';
				$statusClass = 'ok';
				if ($selectedId === $deleteId) {
					$selectedId = '';
				}
			}
		}
	} else {
		$firstName = trim((string)($_POST['first_name'] ?? ''));
		$lastName = trim((string)($_POST['last_name'] ?? ''));
		$department = trim((string)($_POST['department'] ?? ''));
		$country = trim((string)($_POST['country'] ?? ''));
		$address = trim((string)($_POST['address'] ?? ''));
		$gender = trim((string)($_POST['gender'] ?? ''));
		$username = trim((string)($_POST['username'] ?? ''));
		$password = (string)($_POST['password'] ?? '');
		$skills = $_POST['skills'] ?? [];
		$captcha = trim((string)($_POST['captcha'] ?? ''));
		$captchaExpected = trim((string)($_POST['captcha_expected'] ?? ''));

		if ($firstName === '' || $lastName === '' || $department === '' || $country === '' || $address === '' || $gender === '' || $username === '' || $password === '') {
			$errors[] = 'All required fields must be filled.';
		}

		if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
			$errors[] = 'Username must be a valid email address.';
		}

		if (strlen($password) < 8) {
			$errors[] = 'Password must be at least 8 characters.';
		}

		if (strcasecmp($captcha, $captchaExpected) !== 0) {
			$errors[] = 'Captcha value is incorrect.';
		}

		if (!is_array($skills)) {
			$skills = [];
		}

		$uploadedFileName = '';
		if (!isset($_FILES['profile_image']) || (int)$_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
			$errors[] = 'Profile image upload failed.';
		} else {
			$allowedTypes = [
				'image/jpeg' => 'jpg',
				'image/png' => 'png',
				'image/gif' => 'gif',
				'image/webp' => 'webp',
			];

			$tmpPath = (string)$_FILES['profile_image']['tmp_name'];
			$mime = (string)mime_content_type($tmpPath);

			if (!array_key_exists($mime, $allowedTypes)) {
				$errors[] = 'Profile image must be JPG, PNG, GIF, or WEBP.';
			} else {
				$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
				if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
					$errors[] = 'Could not create uploads directory.';
				} else {
					$baseName = pathinfo((string)$_FILES['profile_image']['name'], PATHINFO_FILENAME);
					$safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$baseName);
					$uploadedFileName = $safeBaseName . '_' . date('Ymd_His') . '.' . $allowedTypes[$mime];
					$targetPath = $uploadDir . DIRECTORY_SEPARATOR . $uploadedFileName;

					if (!move_uploaded_file($tmpPath, $targetPath)) {
						$errors[] = 'Could not save uploaded image.';
					}
				}
			}
		}

		if (count($errors) === 0) {
			$newStudent = [
				'id' => uniqid('std_', true),
				'first_name' => $firstName,
				'last_name' => $lastName,
				'department' => $department,
				'country' => $country,
				'address' => $address,
				'gender' => $gender,
				'username' => $username,
				'masked_password' => str_repeat('*', strlen($password)),
				'skills' => array_map('strval', $skills),
				'image_path' => 'uploads/' . $uploadedFileName,
				'created_at' => date('Y-m-d H:i:s'),
			];

			if (appendStudent($studentsFile, $newStudent)) {
				$students[] = $newStudent;
				$statusMessage = 'Student saved to students.txt successfully.';
				$statusClass = 'ok';
				$selectedId = (string)$newStudent['id'];
			} else {
				$errors[] = 'Failed to write student data into students.txt.';
			}
		}
	}

	if (count($errors) > 0) {
		$statusMessage = 'Operation failed. Please review the errors below.';
		$statusClass = 'bad';
	}
}

$selectedStudent = null;
if ($selectedId !== '') {
	foreach ($students as $student) {
		if ((string)($student['id'] ?? '') === $selectedId) {
			$selectedStudent = $student;
			break;
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Students Records</title>
	<style>
		:root {
			--ok: #0a7a47;
			--bad: #9f2434;
			--line: #d8e1f2;
			--text: #1c2a44;
			--muted: #586887;
		}

		body {
			margin: 0;
			font-family: "Segoe UI", Tahoma, sans-serif;
			color: var(--text);
			background: linear-gradient(135deg, #eef2ff, #f8fbff);
			min-height: 100vh;
			padding: 24px 14px;
		}

		.panel {
			width: min(1100px, 100%);
			margin: 0 auto;
			background: #ffffff;
			border: 1px solid var(--line);
			border-radius: 14px;
			box-shadow: 0 14px 34px rgba(24, 52, 108, 0.12);
			padding: 22px;
		}

		h1 {
			margin: 0 0 8px;
		}

		.status {
			margin: 0 0 14px;
			font-size: 1.02rem;
			font-weight: 700;
		}

		.ok {
			color: var(--ok);
		}

		.bad {
			color: var(--bad);
		}

		.error-list {
			margin: 0 0 18px;
			padding-left: 18px;
			color: var(--bad);
		}

		table {
			width: 100%;
			border-collapse: collapse;
			overflow: hidden;
			border-radius: 10px;
			margin-bottom: 18px;
		}

		th,
		td {
			text-align: left;
			border: 1px solid var(--line);
			padding: 9px 11px;
			vertical-align: top;
			font-size: 0.92rem;
		}

		th {
			background: #f5f8ff;
			font-weight: 700;
		}

		.empty-row {
			color: var(--muted);
			text-align: center;
		}

		.action-wrap {
			display: flex;
			gap: 8px;
			flex-wrap: wrap;
		}

		.btn,
		a.btn {
			display: inline-block;
			border: 1px solid #c9d5f0;
			background: #edf2ff;
			color: #20325b;
			padding: 5px 10px;
			border-radius: 7px;
			font-size: 0.84rem;
			font-weight: 700;
			text-decoration: none;
			cursor: pointer;
		}

		.btn-danger {
			background: #fff0f2;
			border-color: #efc0c7;
			color: #8f1f2e;
		}

		.actions {
			margin-top: 8px;
			display: flex;
			gap: 10px;
			flex-wrap: wrap;
		}

		a {
			color: #2f5df3;
			text-decoration: none;
			font-weight: 700;
		}
	</style>
</head>
<body>
	<section class="panel">
		<h1>Students Data Table</h1>

		<?php if ($statusMessage !== ''): ?>
			<p class="status <?= e($statusClass) ?>"><?= e($statusMessage) ?></p>
		<?php endif; ?>

		<?php if (count($errors) > 0): ?>
			<ul class="error-list">
				<?php foreach ($errors as $error): ?>
					<li><?= e($error) ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<table>
			<thead>
				<tr>
					<th>#</th>
					<th>First Name</th>
					<th>Last Name</th>
					<th>Department</th>
					<th>Country</th>
					<th>Email</th>
					<th>Skills</th>
					<th>Image</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($students) === 0): ?>
					<tr>
						<td colspan="9" class="empty-row">No records found in students.txt</td>
					</tr>
				<?php else: ?>
					<?php foreach ($students as $index => $student): ?>
						<tr>
							<td><?= e((string)($index + 1)) ?></td>
							<td><?= e((string)($student['first_name'] ?? '')) ?></td>
							<td><?= e((string)($student['last_name'] ?? '')) ?></td>
							<td><?= e((string)($student['department'] ?? '')) ?></td>
							<td><?= e((string)($student['country'] ?? '')) ?></td>
							<td><?= e((string)($student['username'] ?? '')) ?></td>
							<td><?= e(implode(', ', array_map('strval', (array)($student['skills'] ?? [])))) ?></td>
							<td><?= e((string)($student['image_path'] ?? '')) ?></td>
							<td>
								<div class="action-wrap">
									<a class="btn" href="lab2.php?show=<?= urlencode((string)($student['id'] ?? '')) ?>">Show</a>
									<form method="post" style="margin:0;">
										<input type="hidden" name="action" value="delete">
										<input type="hidden" name="delete_id" value="<?= e((string)($student['id'] ?? '')) ?>">
										<button type="submit" class="btn btn-danger" onclick="return confirm('Delete this record?');">Delete</button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if (is_array($selectedStudent)): ?>
			<h2>Selected Student Details</h2>
			<table>
				<tr><th>First Name</th><td><?= e((string)($selectedStudent['first_name'] ?? '')) ?></td></tr>
				<tr><th>Last Name</th><td><?= e((string)($selectedStudent['last_name'] ?? '')) ?></td></tr>
				<tr><th>Department</th><td><?= e((string)($selectedStudent['department'] ?? '')) ?></td></tr>
				<tr><th>Country</th><td><?= e((string)($selectedStudent['country'] ?? '')) ?></td></tr>
				<tr><th>Address</th><td><?= nl2br(e((string)($selectedStudent['address'] ?? ''))) ?></td></tr>
				<tr><th>Gender</th><td><?= e((string)($selectedStudent['gender'] ?? '')) ?></td></tr>
				<tr><th>Email</th><td><?= e((string)($selectedStudent['username'] ?? '')) ?></td></tr>
				<tr><th>Password</th><td><?= e((string)($selectedStudent['masked_password'] ?? '')) ?></td></tr>
				<tr><th>Skills</th><td><?= e(implode(', ', array_map('strval', (array)($selectedStudent['skills'] ?? [])))) ?></td></tr>
				<tr><th>Image Path</th><td><?= e((string)($selectedStudent['image_path'] ?? '')) ?></td></tr>
				<tr><th>Created At</th><td><?= e((string)($selectedStudent['created_at'] ?? '')) ?></td></tr>
			</table>
		<?php endif; ?>

		<div class="actions">
			<a href="index.html">Back to form</a>
			<a href="lab2.php">Refresh table</a>
		</div>
	</section>
</body>
</html>
