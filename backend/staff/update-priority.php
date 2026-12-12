<?php
/* POST: a staff member changes the priority of an assigned complaint. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$priority = (string) ($data['priority'] ?? '');

if (!$id || !in_array($priority, RequestType::PRIORITIES, true)) {
    jsonError('Select a complaint and a valid priority.', 422);
}

if (!(new Staff($pdo))->updatePriority(CRFMiddleware::userId(), $id, $priority)) {
    jsonError('Assigned complaint not found.', 404);
}

jsonResponse(['success' => true, 'message' => 'Priority updated successfully.']);
