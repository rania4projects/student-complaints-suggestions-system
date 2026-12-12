<?php
/*
 * Administrator - System Settings.
 * GET  : all settings
 * POST : save collegeName, allowRegistration, maxOpenRequests
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);
$settings = new Setting($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse(['success' => true, 'settings' => $settings->all()]);
}

CRFMiddleware::checkToken();

$data = readJsonBody();
$collegeName = trim((string) ($data['collegeName'] ?? ''));
$allowRegistration = filter_var($data['allowRegistration'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
$maxOpen = filter_var($data['maxOpenRequests'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);

if ($collegeName === '' || mb_strlen($collegeName) > 120) {
    jsonError('Enter a college name up to 120 characters.', 422);
}
if ($allowRegistration === null || $maxOpen === false) {
    jsonError('Open requests limit must be a number from 0 to 100.', 422);
}

$settings->set('college_name', $collegeName);
$settings->set('allow_registration', $allowRegistration ? '1' : '0');
$settings->set('max_open_requests', (string) $maxOpen);

jsonResponse(['success' => true, 'message' => 'Settings saved successfully.', 'settings' => $settings->all()]);
