<?php
/* POST: a staff member changes the status of an assigned complaint or suggestion. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$type = (string) ($data['type'] ?? '');
$status = trim((string) ($data['status'] ?? ''));

if (!$id || !RequestType::isValid($type)) {
    jsonError('Invalid request.', 422);
}

try {
    $updated = (new Staff($pdo))->updateStatus(CRFMiddleware::userId(), $type, $id, $status);
} catch (InvalidArgumentException $e) {
    jsonError('Invalid status.', 422);
}

if (!$updated) {
    jsonError('Assigned request not found.', 404);
}

jsonResponse(['success' => true, 'message' => 'Status updated successfully.']);
