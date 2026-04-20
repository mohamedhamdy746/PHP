<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';

function e(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$students = [];

requireAuth();
$loggedInName = currentUserDisplayName();

$conn = getDbConnection();

$result = $conn->query("SELECT * FROM students ORDER BY id DESC");
if ($result === false) {
	throw new RuntimeException('Failed to fetch students: ' . $conn->error);
}

$students = [];
while ($row = $result->fetch_assoc()) {
	$row['skills'] = $row['skills'] ? array_map('trim', explode(',', (string)$row['skills'])) : [];
	$students[] = $row;
}

$result->free();
$conn->close();


?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Students List</title>
	<style>
		:root {
			--line: #d8e1f2;
			--text: #1c2a44;
			--bad: #a32134;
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
			padding: 9px 11px;
			vertical-align: top;
			font-size: 0.92rem;
		}

		th {
			background: #f5f8ff;
			font-weight: 700;
		}

		.error {
			color: var(--bad);
			font-weight: 700;
		}

		img {
			display: block;
			width: 56px;
			height: 56px;
			object-fit: cover;
			border-radius: 8px;
			border: 1px solid #d0d9ee;
		}

		a {
			color: #2f5df3;
			text-decoration: none;
			font-weight: 700;
		}

		.action-links {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
		}

		.action-links a {
			font-size: 0.85rem;
		}

		.topbar {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 12px;
			margin-bottom: 8px;
			flex-wrap: wrap;
		}

		.welcome {
			margin: 0;
			font-weight: 700;
			color: #2c416f;
		}
	</style>
</head>
<body>
	<section class="panel">
		<div class="topbar">
			<h1>Students Table</h1>
			<p class="welcome">Welcome, <?= e($loggedInName) ?></p>
		</div>
		<p>
			<a href="/lab4.php">Add new student</a>
			|
			<a href="/auth/logout.php">Logout</a>
		</p>
		<table>
			<thead>
				<tr>
					<th>ID</th>
					<th>First Name</th>
					<th>Last Name</th>
					<th>Department</th>
					<th>Country</th>
					<th>Address</th>
					<th>Gender</th>
					<th>Email</th>
					<th>Skills</th>
					<th>Image</th>
					<th>Created At</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($students) === 0): ?>
					<tr>
						<td colspan="12">No students found.</td>
					</tr>
				<?php else: ?>
					<?php foreach ($students as $student): ?>
						<tr>
							<td><?= e((string)($student['id'] ?? '')) ?></td>
							<td><?= e((string)($student['first_name'] ?? '')) ?></td>
							<td><?= e((string)($student['last_name'] ?? '')) ?></td>
							<td><?= e((string)($student['department'] ?? '')) ?></td>
							<td><?= e((string)($student['country'] ?? '')) ?></td>
							<td><?= e((string)($student['address'] ?? '')) ?></td>
							<td><?= e((string)($student['gender'] ?? '')) ?></td>
							<td><?= e((string)($student['username'] ?? '')) ?></td>
							<td><?= e(implode(', ', array_map('strval', (array)($student['skills'] ?? [])))) ?></td>
							<td>
								<?php if ((string)($student['image_path'] ?? '') !== ''): ?>
									<img src="<?= e('/' . ltrim((string)$student['image_path'], '/')) ?>" alt="profile image">
								<?php endif; ?>
							</td>
							<td><?= e((string)($student['created_at'] ?? '')) ?></td>
							<td>
								<div class="action-links">
									<a href="show_student.php?id=<?= e((string)($student['id'] ?? '')) ?>">Show</a>
									<a href="edit_student.php?id=<?= e((string)($student['id'] ?? '')) ?>">Edit</a>
									<a href="delete_student.php?id=<?= e((string)($student['id'] ?? '')) ?>" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</section>
</body>
</html>
