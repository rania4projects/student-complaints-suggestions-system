<?php
/*
 * Administrator - Manage Students / Manage College Staff.
 * GET  ?group=students|staff : list accounts
 * POST action = create (default) | update | set-active
 *
 * Students can also register themselves on the public page.
 * Deleting is a soft delete (deactivate), so the request history is kept.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);
$admin = new Administrator($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $group = (string) filter_input(INPUT_GET, 'group');
    $roles = $group === 'students' ? ['student'] : ['college_staff', 'system_admin'];
    jsonResponse(['success' => true, 'users' => $admin->listUsers($roles)]);
}

CRFMiddleware::checkToken();

$data = readJsonBody();
$action = (string) ($data['action'] ?? 'create');
$name = trim((string) ($data['name'] ?? ''));
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');
$studentNumber = strtoupper(trim((string) ($data['studentNumber'] ?? '')));

try {
    if ($action === 'create') {
        $role = (string) ($data['role'] ?? '');
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Enter a valid name and email address.', 422);
        }
        if (strlen($password) < 8) {
            jsonError('Password must be at least 8 characters.', 422);
        }
        if (!in_array($role, User::ROLES, true)) {
            jsonError('Select a valid role.', 422);
        }
        if ($role === 'student') {
            if (!User::isValidStudentNumber($studentNumber)) {
                jsonError('Enter a valid student ID (4 to 20 letters or digits).', 422);
            }
            if ($admin->studentNumberTaken($studentNumber)) {
                jsonError('This student ID is already registered.', 409);
            }
        }

        // User::create() hashes the password with password_hash().
        $id = $admin->create($name, $email, $password, $role, $role === 'student' ? $studentNumber : null);
        jsonResponse(['success' => true, 'message' => 'Account created successfully.', 'id' => $id]);
    }

    $userId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId) {
        jsonError('Select a user.', 422);
    }

    if ($action === 'update') {
        $role = isset($data['role']) ? (string) $data['role'] : null;
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Enter a valid name and email address.', 422);
        }
        if ($password !== '' && strlen($password) < 8) {
            jsonError('Password must be at least 8 characters.', 422);
        }
        if ($studentNumber !== '') {
            if (!User::isValidStudentNumber($studentNumber)) {
                jsonError('Enter a valid student ID (4 to 20 letters or digits).', 422);
            }
            if ($admin->studentNumberTaken($studentNumber, $userId)) {
                jsonError('This student ID is already registered.', 409);
            }
        }

        $admin->updateUser($userId, $name, $email, $role, $password, $studentNumber !== '' ? $studentNumber : null);
        jsonResponse(['success' => true, 'message' => 'User updated successfully.']);
    }

    if ($action === 'set-active') {
        $active = filter_var($data['active'] ?? null, FILTER_VALIDATE_BOOLEAN);
        $admin->setActive($userId, $active, CRFMiddleware::userId());
        jsonResponse([
            'success' => true,
            'message' => $active ? 'User activated successfully.' : 'User deactivated successfully.',
        ]);
    }
} catch (DomainException $e) {
    jsonError($e->getMessage(), 409);
} catch (PDOException $e) {
    // USERS.Email is UNIQUE, so a duplicate email is rejected by MySQL.
    jsonError('Email already exists.', 409);
}

jsonError('Unknown action.', 422);
