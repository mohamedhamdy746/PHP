<?php
declare(strict_types=1);

function e(string $value): string
{
		return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>No Data Submitted</title>
			<style>
				body {
					margin: 0;
					min-height: 100vh;
					display: grid;
					place-items: center;
					font-family: "Segoe UI", sans-serif;
					background: linear-gradient(135deg, #eff4ff, #f9fbff);
					color: #1d2b46;
				}
				.box {
					width: min(560px, 92vw);
					background: #fff;
					border: 1px solid #d7e1f2;
					border-radius: 14px;
					padding: 22px;
					box-shadow: 0 16px 36px rgba(20, 45, 96, 0.12);
				}
				a {
					color: #2f5df3;
					text-decoration: none;
					font-weight: 700;
				}
			</style>
		</head>
		<body>
			<div class="box">
				<h2>No form data submitted.</h2>
				<p>Please open the form and submit user information first.</p>
				<a href="index.html">Go to Add User form</a>
			</div>
		</body>
		</html>
		<?php
		exit;
}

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

$errors = [];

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

$maskedPassword = str_repeat('*', strlen($password));
$skillText = count($skills) > 0 ? implode(', ', array_map('strval', $skills)) : 'No skills selected';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Submission Result</title>
	<style>
		:root {
			--ok: #0a7a47;
			--bad: #9f2434;
			--line: #d8e1f2;
			--text: #1c2a44;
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
			width: min(880px, 100%);
			margin: 0 auto;
			background: #ffffff;
			border: 1px solid var(--line);
			border-radius: 14px;
			box-shadow: 0 14px 34px rgba(24, 52, 108, 0.12);
			padding: 22px;
		}

		.status {
			margin: 0 0 14px;
			font-size: 1.25rem;
			font-weight: 800;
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
		}

		th,
		td {
			text-align: left;
			border: 1px solid var(--line);
			padding: 10px 12px;
			vertical-align: top;
		}

		th {
			width: 220px;
			background: #f5f8ff;
			font-weight: 700;
		}

		.actions {
			margin-top: 16px;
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
		<?php if (count($errors) > 0): ?>
			<h1 class="status bad">Submission failed</h1>
			<ul class="error-list">
				<?php foreach ($errors as $error): ?>
					<li><?= e($error) ?></li>
				<?php endforeach; ?>
			</ul>
		<?php else: ?>
			<h1 class="status ok">User added successfully</h1>
		<?php endif; ?>

		<table>
			<tr><th>First Name</th><td><?= e($firstName) ?></td></tr>
			<tr><th>Last Name</th><td><?= e($lastName) ?></td></tr>
			<tr><th>Department</th><td><?= e($department) ?></td></tr>
			<tr><th>Country</th><td><?= e($country) ?></td></tr>
			<tr><th>Residential Address</th><td><?= nl2br(e($address)) ?></td></tr>
			<tr><th>Gender</th><td><?= e($gender) ?></td></tr>
			<tr><th>Username (Email)</th><td><?= e($username) ?></td></tr>
			<tr><th>Password</th><td><?= e($maskedPassword) ?></td></tr>
			<tr><th>Professional Skills</th><td><?= e($skillText) ?></td></tr>
			<tr><th>Captcha (typed)</th><td><?= e($captcha) ?></td></tr>
			<tr><th>Saved Profile Image</th><td><?= $uploadedFileName !== '' ? e('uploads/' . $uploadedFileName) : 'N/A' ?></td></tr>
		</table>

		<div class="actions">
			<a href="index.html">Back to form</a>
		</div>
	</section>
</body>
</html>
