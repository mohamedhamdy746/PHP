<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

class CrudManager
{
    /**
     * @param array<string, mixed> $data
     * @return array<int, string>
     */
    public static function validateStudent(array $data, bool $requireImage): array
    {
        $errors = [];

        $firstName = trim((string)($data['first_name'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? ''));
        $department = trim((string)($data['department'] ?? ''));
        $country = trim((string)($data['country'] ?? ''));
        $address = trim((string)($data['address'] ?? ''));
        $gender = trim((string)($data['gender'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if ($firstName === '') {
            $errors[] = 'First name is required.';
        } elseif (strlen($firstName) <= 3) {
            $errors[] = 'First name must be more than 3 characters.';
        }

        if ($lastName === '') {
            $errors[] = 'Last name is required.';
        } elseif (strlen($lastName) <= 3) {
            $errors[] = 'Last name must be more than 3 characters.';
        }

        if ($department === '') {
            $errors[] = 'Department is required.';
        }

        if ($country === '') {
            $errors[] = 'Country is required.';
        }

        if ($address === '') {
            $errors[] = 'Address is required.';
        }

        if ($gender === '') {
            $errors[] = 'Gender is required.';
        }

        if ($username === '') {
            $errors[] = 'Email is required.';
        } else {
            $emailRegex = '/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i';
            if (!preg_match($emailRegex, $username)) {
                $errors[] = 'Email is invalid (regex validation failed).';
            }

            if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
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

        if ($requireImage) {
            $file = $data['profile_image'] ?? null;
            $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Profile picture is required.';
            } elseif ($error !== UPLOAD_ERR_OK) {
                $errors[] = 'Profile picture upload failed.';
            }
        }

        return $errors;
    }

    /**
     * @param mixed $skills
     * @return array<int, string>
     */
    private static function sanitizeSkills(mixed $skills): array
    {
        if (!is_array($skills)) {
            return [];
        }

        return array_values(array_map('strval', $skills));
    }

    /**
     * @param array<string, mixed> $file
     * @return array{path: string|null, error: string|null}
     */
    private static function uploadImage(array $file, string $uploadDir): array
    {
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Profile picture upload failed.'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            return ['path' => null, 'error' => 'Uploaded file is not valid.'];
        }

        if (@getimagesize($tmpPath) === false) {
            return ['path' => null, 'error' => 'Profile picture must be a valid image file.'];
        }

        $mime = (string)mime_content_type($tmpPath);
        if (!isset($allowedMimes[$mime])) {
            return ['path' => null, 'error' => 'Profile picture type must be JPG, PNG, GIF, or WEBP.'];
        }

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
            return ['path' => null, 'error' => 'Could not create uploads directory.'];
        }

        $baseName = pathinfo((string)($file['name'] ?? ''), PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
        $fileName = $safeBase . '_' . date('Ymd_His') . '.' . $allowedMimes[$mime];
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            return ['path' => null, 'error' => 'Failed to save profile picture.'];
        }

        return ['path' => 'uploads/' . $fileName, 'error' => null];
    }

    public static function registerStudent(array $data, array $file, string $projectRoot): array
    {
        $payload = $data;
        $payload['profile_image'] = $file;

        $errors = self::validateStudent($payload, true);
        if (count($errors) > 0) {
            return $errors;
        }

        $upload = self::uploadImage($file, $projectRoot . '/uploads');
        if ($upload['error'] !== null) {
            return [$upload['error']];
        }

        $skills = implode(', ', self::sanitizeSkills($data['skills'] ?? []));
        $imagePath = (string)($upload['path'] ?? '');

        $connection = AuthManager::db();
        $stmt = $connection->prepare(
            'INSERT INTO students (first_name, last_name, department, country, address, gender, username, password, skills, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare insert statement: ' . $connection->error);
        }

        $firstName = (string)$data['first_name'];
        $lastName = (string)$data['last_name'];
        $department = (string)$data['department'];
        $country = (string)$data['country'];
        $address = (string)$data['address'];
        $gender = (string)$data['gender'];
        $username = (string)$data['username'];
        $password = (string)$data['password'];

        $stmt->bind_param('ssssssssss', $firstName, $lastName, $department, $country, $address, $gender, $username, $password, $skills, $imagePath);

        if (!$stmt->execute()) {
            throw new RuntimeException('Failed to insert student: ' . $stmt->error);
        }

        $stmt->close();
        $connection->close();

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allStudents(): array
    {
        $connection = AuthManager::db();
        $result = $connection->query('SELECT * FROM students ORDER BY id DESC');

        if ($result === false) {
            throw new RuntimeException('Failed to fetch students: ' . $connection->error);
        }

        $students = [];
        while ($row = $result->fetch_assoc()) {
            $row['skills'] = $row['skills'] ? array_map('trim', explode(',', (string)$row['skills'])) : [];
            $students[] = $row;
        }

        $result->free();
        $connection->close();

        return $students;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findStudent(int $id): ?array
    {
        $connection = AuthManager::db();
        $stmt = $connection->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');

        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare statement: ' . $connection->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc() ?: null;

        $stmt->close();
        $connection->close();

        return $student;
    }

    public static function updateStudent(int $id, array $data, array $file, string $currentImagePath, string $projectRoot): array
    {
        $payload = $data;
        $payload['profile_image'] = $file;

        $errors = self::validateStudent($payload, false);
        if (count($errors) > 0) {
            return ['errors' => $errors, 'image_path' => $currentImagePath];
        }

        $nextImagePath = $currentImagePath;
        $upload = self::uploadImage($file, $projectRoot . '/uploads');
        if ($upload['error'] !== null) {
            return ['errors' => [$upload['error']], 'image_path' => $currentImagePath];
        }

        if ($upload['path'] !== null) {
            $nextImagePath = (string)$upload['path'];
        }

        $skills = implode(', ', self::sanitizeSkills($data['skills'] ?? []));

        $connection = AuthManager::db();
        $stmt = $connection->prepare(
            'UPDATE students SET first_name = ?, last_name = ?, department = ?, country = ?, address = ?, gender = ?, username = ?, password = ?, skills = ?, image_path = ? WHERE id = ?'
        );

        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare update statement: ' . $connection->error);
        }

        $firstName = (string)$data['first_name'];
        $lastName = (string)$data['last_name'];
        $department = (string)$data['department'];
        $country = (string)$data['country'];
        $address = (string)$data['address'];
        $gender = (string)$data['gender'];
        $username = (string)$data['username'];
        $password = (string)$data['password'];

        $stmt->bind_param('ssssssssssi', $firstName, $lastName, $department, $country, $address, $gender, $username, $password, $skills, $nextImagePath, $id);

        if (!$stmt->execute()) {
            throw new RuntimeException('Failed to update student: ' . $stmt->error);
        }

        $stmt->close();
        $connection->close();

        if ($nextImagePath !== $currentImagePath && $currentImagePath !== '') {
            self::deleteImage($currentImagePath, $projectRoot);
        }

        return ['errors' => [], 'image_path' => $nextImagePath];
    }

    public static function deleteStudent(int $id, string $projectRoot): void
    {
        $student = self::findStudent($id);
        $imagePath = (string)($student['image_path'] ?? '');

        $connection = AuthManager::db();
        $stmt = $connection->prepare('DELETE FROM students WHERE id = ?');

        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare delete statement: ' . $connection->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $connection->close();

        if ($imagePath !== '') {
            self::deleteImage($imagePath, $projectRoot);
        }
    }

    private static function deleteImage(string $relativePath, string $projectRoot): void
    {
        $trimmed = ltrim($relativePath, '/');
        if ($trimmed === '') {
            return;
        }

        $fullPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $trimmed);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
