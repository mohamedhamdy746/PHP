<?php
declare(strict_types=1);

function e(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function getDbConnection(): mysqli
{
	$conn = new mysqli('mysql', 'app_user', 'app_pass', 'app_db', 3306);
	if ($conn->connect_error) {
		throw new RuntimeException('Connection failed: ' . $conn->connect_error);
	}

	return $conn;
}

$errors = [];
$old = [
	'first_name' => '',
	'last_name' => '',
	'department' => 'Open Source',
	'country' => '',
	'address' => '',
	'gender' => '',
	'username' => '',
];
$oldSkills = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
  // loading data from the form
	$old['first_name'] = trim((string)($_POST['first_name'] ?? ''));
	$old['last_name'] = trim((string)($_POST['last_name'] ?? ''));
	$old['department'] = trim((string)($_POST['department'] ?? 'Open Source'));
	$old['country'] = trim((string)($_POST['country'] ?? ''));
	$old['address'] = trim((string)($_POST['address'] ?? ''));
	$old['gender'] = trim((string)($_POST['gender'] ?? ''));
	$old['username'] = trim((string)($_POST['username'] ?? ''));
	$password = (string)($_POST['password'] ?? '');
	$oldSkills = $_POST['skills'] ?? [];

  // validation
	if (!is_array($oldSkills)) {
		$oldSkills = [];
	}

	if ($old['first_name'] === '') {
		$errors[] = 'First name is required.';
	} elseif (strlen($old['first_name']) <= 3) {
		$errors[] = 'First name must be more than 3 characters.';
	}

	if ($old['last_name'] === '') {
		$errors[] = 'Last name is required.';
	} elseif (strlen($old['last_name']) <= 3) {
		$errors[] = 'Last name must be more than 3 characters.';
	}

	if ($old['department'] === '') {
		$errors[] = 'Department is required.';
	}

	if ($old['country'] === '') {
		$errors[] = 'Country is required.';
	}

	if ($old['address'] === '') {
		$errors[] = 'Address is required.';
	}

	if ($old['gender'] === '') {
		$errors[] = 'Gender is required.';
	}

	if ($old['username'] === '') {
		$errors[] = 'Email is required.';
	} else {
		$emailRegex = '/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i';
		if (!preg_match($emailRegex, $old['username'])) {
			$errors[] = 'Email is invalid (regex validation failed).';
		}

		if (!filter_var($old['username'], FILTER_VALIDATE_EMAIL)) {
			$errors[] = 'Email is invalid (filter_var validation failed).';
		}
	}

	if ($password === '') {
		$errors[] = 'Password is required.';
	} else {
		if (strlen($password) !== 8) {
			$errors[] = 'Password must be exactly 8 characters.';
		}

		if (preg_match('/[A-Z]/', $password) === 1) {
			$errors[] = 'Password must not contain capital letters.';
		}

		if (preg_match('/[^a-zA-Z0-9_]/', $password) === 1) {
			$errors[] = 'Password must not contain special characters except underscore (_).';
		}

		if (preg_match('/^[a-z0-9_]{8}$/', $password) !== 1) {
			$errors[] = 'Password must match this pattern: exactly 8 chars of lowercase letters, numbers, or underscore.';
		}
	}


  // image upload handling
	$uploadedRelativePath = '';
	if (!isset($_FILES['profile_image'])) {
		$errors[] = 'Profile picture is required.';
	} else {
		$uploadError = (int)($_FILES['profile_image']['error'] ?? UPLOAD_ERR_NO_FILE);
		if ($uploadError === UPLOAD_ERR_NO_FILE) {
			$errors[] = 'Profile picture is required.';
		} elseif ($uploadError !== UPLOAD_ERR_OK) {
			$errors[] = 'Profile picture upload failed.';
		} else {
			$tmpPath = (string)$_FILES['profile_image']['tmp_name'];
			if (!is_uploaded_file($tmpPath)) {
				$errors[] = 'Uploaded file is not valid.';
			} elseif (@getimagesize($tmpPath) === false) {
				$errors[] = 'Profile picture must be a valid image file.';
			} else {
				$allowedMimes = [
					'image/jpeg' => 'jpg',
					'image/png' => 'png',
					'image/gif' => 'gif',
					'image/webp' => 'webp',
				];

				$mime = (string)mime_content_type($tmpPath);
				if (!isset($allowedMimes[$mime])) {
					$errors[] = 'Profile picture type must be JPG, PNG, GIF, or WEBP.';
				} else {
					$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
					if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
						$errors[] = 'Could not create uploads directory.';
					} else {
						$baseName = pathinfo((string)($_FILES['profile_image']['name'] ?? ''), PATHINFO_FILENAME);
						$safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$baseName);
						$fileName = $safeBase . '_' . date('Ymd_His') . '.' . $allowedMimes[$mime];
						$targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

						if (!move_uploaded_file($tmpPath, $targetPath)) {
							$errors[] = 'Failed to save profile picture.';
						} else {
							$uploadedRelativePath = 'uploads/' . $fileName;
						}
					}
				}
			}
		}
	}

  // save data to db 
	if (count($errors) === 0) {
		try {
			$conn = getDbConnection();

			$student = [
				'first_name' => $old['first_name'],
				'last_name' => $old['last_name'],
				'department' => $old['department'],
				'country' => $old['country'],
				'address' => $old['address'],
				'gender' => $old['gender'],
				'username' => $old['username'],
				'password' => $password,
				'skills' => array_map('strval', $oldSkills),
				'image_path' => $uploadedRelativePath,
			];

			$skills = implode(', ', $student['skills']);

			$stmt = $conn->prepare(
				"INSERT INTO students
				(first_name, last_name, department, country, address, gender, username, password, skills, image_path)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
			);

			if ($stmt === false) {
				throw new RuntimeException('Failed to prepare insert statement: ' . $conn->error);
			}

			$stmt->bind_param(
				'ssssssssss',
				$student['first_name'],
				$student['last_name'],
				$student['department'],
				$student['country'],
				$student['address'],
				$student['gender'],
				$student['username'],
				$student['password'],
				$skills,
				$student['image_path']
			);

			if (!$stmt->execute()) {
				throw new RuntimeException('Failed to insert student: ' . $stmt->error);
			}

			$stmt->close();
			$conn->close();

			header('Location: /crud/students.php');
			exit;
		} catch (Throwable $e) {
			$errors[] = 'Database error: ' . $e->getMessage();
		}
	}
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Lab 4 Registration</title>
	<style>
		:root {
			--bg-a: #eef3ff;
			--bg-b: #f8fbff;
			--card: #ffffff;
			--text: #16233b;
			--muted: #6f7d95;
			--line: #d8e1f2;
			--input-bg: #f4f7fc;
			--primary: #3463ff;
			--primary-dark: #2048d9;
			--bad: #a32134;
		}

		* {
			box-sizing: border-box;
		}

		body {
			margin: 0;
			min-height: 100vh;
			font-family: "Manrope", sans-serif;
			color: var(--text);
			background: linear-gradient(135deg, var(--bg-a), var(--bg-b));
			padding: 32px 16px;
		}

		.wrapper {
			width: min(980px, 100%);
			margin: 0 auto;
		}

		.form-card {
			background: var(--card);
			border: 1px solid rgba(24, 51, 116, 0.09);
			border-radius: 16px;
			box-shadow: 0 18px 44px rgba(30, 60, 128, 0.12);
			padding: clamp(18px, 2.8vw, 30px);
		}

		h1 {
			margin: 0 0 8px;
		}

		.subtitle {
			margin: 0 0 18px;
			color: var(--muted);
		}

		.error-list {
			margin: 0 0 18px;
			padding-left: 20px;
			color: var(--bad);
			font-weight: 700;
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

		.actions {
			display: flex;
			justify-content: flex-end;
			gap: 10px;
			margin-top: 22px;
		}

		.btn {
			border: 1px solid transparent;
			border-radius: 10px;
			padding: 10px 16px;
			font: inherit;
			font-weight: 700;
			cursor: pointer;
		}

		.btn-submit {
			background: var(--primary);
			color: #ffffff;
			min-width: 130px;
		}

		.btn-submit:hover {
			background: var(--primary-dark);
		}

		@media (max-width: 740px) {
			.grid {
				grid-template-columns: 1fr;
			}
		}
	</style>
</head>
<body>
	<main class="wrapper">
		<section class="form-card">
			<h1>Lab 4 </h1>
			<p class="subtitle">Fill in the form and submit to save in MySQL students table.</p>

			<?php if (count($errors) > 0): ?>
				<ul class="error-list">
					<?php foreach ($errors as $error): ?>
						<li><?= e($error) ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<form action="lab4.php" method="post" enctype="multipart/form-data">
				<div class="grid">
					<div>
						<label for="first_name">First Name</label>
						<input id="first_name" name="first_name" type="text" value="<?= e($old['first_name']) ?>">
					</div>
					<div>
						<label for="last_name">Last Name</label>
						<input id="last_name" name="last_name" type="text" value="<?= e($old['last_name']) ?>">
					</div>

					<div>
						<label for="department">Department</label>
						<input id="department" name="department" type="text" value="<?= e($old['department']) ?>">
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
						<textarea id="address" name="address"><?= e($old['address']) ?></textarea>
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
						<input id="username" name="username" type="text" value="<?= e($old['username']) ?>">
					</div>

					<div>
						<label for="password">Password</label>
						<input id="password" name="password" type="password" placeholder="exactly 8 chars">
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
						<label for="profile_image">Profile Image</label>
						<input id="profile_image" name="profile_image" type="file" accept="image/*">
					</div>
				</div>

				<div class="actions">
					<button type="submit" class="btn btn-submit">Submit</button>
				</div>
			</form>
		</section>
	</main>
</body>
</html>