<?php
declare(strict_types=1);

function e(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$students = [];

$conn = new mysqli("mysql", "app_user", "app_pass", "app_db", 3306);
if ($conn->connect_error) {
	throw new RuntimeException('Connection failed: ' . $conn->connect_error);
}

$result = $conn->query("SELECT * FROM students ORDER BY id DESC");
if ($result === false) {
	throw new RuntimeException('Failed to fetch students: ' . $conn->error);
}

$students = [];
while ($row = $result->fetch_assoc()) {
	$row['skills'] = $row['skills'] ? explode(',', (string)$row['skills']) : [];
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
	</style>
</head>
<body>
	<section class="panel">
		<h1>Students Table</h1>
		<p><a href="lab3.php">Add new student</a></p>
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
				</tr>
			</thead>
			<tbody>
				<?php if (count($students) === 0): ?>
					<tr>
						<td colspan="11">No students found.</td>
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
									<img src="<?= e((string)$student['image_path']) ?>" alt="profile image">
								<?php endif; ?>
							</td>
							<td><?= e((string)($student['created_at'] ?? '')) ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</section>
</body>
</html>
