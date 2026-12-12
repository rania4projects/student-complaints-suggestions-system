<?php
/* POST: sign in with email and password. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$data = readJsonBody();
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');

$users = new User($pdo);
$user = $users->findByEmail($email);

if (!$user || !$users->verifyPassword($password, $user['PasswordHash'])) {
    jsonError('Invalid email or password.', 401);
}
if ((int) $user['IsActive'] !== 1) {
    jsonError('This account has been deactivated.', 403);
}

// New session ID at login (protects against session fixation).
session_regenerate_id(true);

// Polymorphism: the role-specific class supplies its own label.
$roleLabel = User::forRole($pdo, $user['Role'])->getRoleLabel();

$_SESSION['user'] = [
    'id' => (int) $user['UserID'],
    'name' => $user['Name'],
    'email' => $user['Email'],
    'role' => $user['Role'],
    'roleLabel' => $roleLabel,
    'studentNumber' => $user['StudentNumber'],
];

jsonResponse([
    'success' => true,
    'user' => $_SESSION['user'],
    'crf_token' => CRFMiddleware::token(),
]);
