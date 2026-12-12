<?php
/* POST: public registration. It always creates a Student account. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!(new Setting($pdo))->registrationAllowed()) {
    jsonError('Registration is closed. Please contact the administrator.', 403);
}

$data = readJsonBody();
$name = trim((string) ($data['name'] ?? ''));
$studentNumber = strtoupper(trim((string) ($data['studentNumber'] ?? '')));
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');

if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    jsonError('Enter a valid name, email, and password of at least 8 characters.', 422);
}

if (!User::isValidStudentNumber($studentNumber)) {
    jsonError('Enter a valid student ID (4 to 20 letters or digits).', 422);
}

$student = new Student($pdo);
if ($student->findByEmail($email)) {
    jsonError('This email is already registered.', 409);
}
if ($student->studentNumberTaken($studentNumber)) {
    jsonError('This student ID is already registered.', 409);
}

try {
    $id = $student->create($name, $email, $password, 'student', $studentNumber);
} catch (PDOException $e) {
    jsonError('Unable to create the account.', 500);
}

jsonResponse(['success' => true, 'message' => 'Student account created. Please log in.', 'userId' => $id]);
