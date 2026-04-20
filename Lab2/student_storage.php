<?php
declare(strict_types=1);

function normalizeLineValue(string $value): string
{
	$value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
	return trim($value);
}

function toStudentText(array $student): string
{
	$skills = implode(', ', array_map('strval', (array)($student['skills'] ?? [])));

	$lines = [
		'id:' . normalizeLineValue((string)($student['id'] ?? '')),
		'first_name:' . normalizeLineValue((string)($student['first_name'] ?? '')),
		'last_name:' . normalizeLineValue((string)($student['last_name'] ?? '')),
		'department:' . normalizeLineValue((string)($student['department'] ?? '')),
		'country:' . normalizeLineValue((string)($student['country'] ?? '')),
		'address:' . normalizeLineValue((string)($student['address'] ?? '')),
		'gender:' . normalizeLineValue((string)($student['gender'] ?? '')),
		'username:' . normalizeLineValue((string)($student['username'] ?? '')),
		'masked_password:' . normalizeLineValue((string)($student['masked_password'] ?? '')),
		'skills:' . normalizeLineValue($skills),
		'image_path:' . normalizeLineValue((string)($student['image_path'] ?? '')),
		'created_at:' . normalizeLineValue((string)($student['created_at'] ?? '')),
		'---',
	];

	return implode(PHP_EOL, $lines) . PHP_EOL;
}

function normalizeStudent(array $raw): ?array
{
	$id = trim((string)($raw['id'] ?? ''));
	if ($id === '') {
		return null;
	}

	$skillsRaw = (string)($raw['skills'] ?? '');
	$skills = $skillsRaw === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $skillsRaw)), static function (string $skill): bool {
		return $skill !== '';
	}));

	return [
		'id' => $id,
		'first_name' => (string)($raw['first_name'] ?? ''),
		'last_name' => (string)($raw['last_name'] ?? ''),
		'department' => (string)($raw['department'] ?? ''),
		'country' => (string)($raw['country'] ?? ''),
		'address' => (string)($raw['address'] ?? ''),
		'gender' => (string)($raw['gender'] ?? ''),
		'username' => (string)($raw['username'] ?? ''),
		'masked_password' => (string)($raw['masked_password'] ?? ''),
		'skills' => $skills,
		'image_path' => (string)($raw['image_path'] ?? ''),
		'created_at' => (string)($raw['created_at'] ?? ''),
	];
}

function loadStudents(string $filePath): array
{
	if (!file_exists($filePath)) {
		return [];
	}

	$rows = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if ($rows === false) {
		return [];
	}

	$students = [];
	$current = [];

	foreach ($rows as $line) {
		$line = trim((string)$line);

		if ($line === '---') {
			if (count($current) > 0) {
				$student = normalizeStudent($current);
				if (is_array($student)) {
					$students[] = $student;
				}
				$current = [];
			}
			continue;
		}

		$parts = explode(':', $line, 2);
		if (count($parts) == 2) {
			$key = trim($parts[0]);
			$value = trim($parts[1]);
			$current[$key] = $value;
		}
	}

	if (count($current) > 0) {
		$student = normalizeStudent($current);
		if (is_array($student)) {
			$students[] = $student;
		}
	}

	return $students;
}

function saveStudents(string $filePath, array $students): bool
{
	$fh = fopen($filePath, 'w');
	if ($fh === false) {
		return false;
	}

	$ok = true;
	foreach ($students as $student) {
		if (fwrite($fh, toStudentText($student)) === false) {
			$ok = false;
			break;
		}
	}
	fclose($fh);

	return $ok;
}

function appendStudent(string $filePath, array $student): bool
{
	$fh = fopen($filePath, 'a');
	if ($fh === false) {
		return false;
	}

	$ok = fwrite($fh, toStudentText($student)) !== false;
	fclose($fh);

	return $ok;
}
