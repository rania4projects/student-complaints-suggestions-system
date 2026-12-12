<?php
/*
 * POST: the signed-in user's profile.
 * action = update-name | change-password
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireLogin();
CRFMiddleware::checkToken();

$data = readJsonBody();
$userId = CRFMiddleware::userId();
$action = (string) ($data['action'] ?? '');
$user = User::forRole($pdo, (string) $_SESSION['user']['role']);

if ($action === 'update-name') {
    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 120) {
        jsonError('Enter a name up to 120 characters.', 422);
    }
    $user->updateName($userId, $name);
    $_SESSION['user']['name'] = $name;
    jsonResponse(['success' => true, 'message' => 'Profile updated successfully.', 'user' => $_SESSION['user']]);
}

if ($action === 'change-password') {
    $current = (string) ($data['currentPassword'] ?? '');
    $new = (string) ($data['newPassword'] ?? '');
    if (strlen($new) < 8) {
        jsonError('New password must be at least 8 characters.', 422);
    }
    if (!$user->changePassword($userId, $current, $new)) {
        jsonError('Current password is incorrect.', 409);
    }
    jsonResponse(['success' => true, 'message' => 'Password changed successfully.']);
}

jsonError('Unknown action.', 422);
