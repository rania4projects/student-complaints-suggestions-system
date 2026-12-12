<?php
/* POST: a staff member replies to one of their assigned requests. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$type = (string) ($data['type'] ?? '');
$message = trim((string) ($data['message'] ?? ''));

if (!$id || !RequestType::isValid($type) || $message === '' || mb_strlen($message) > 3000) {
    jsonError('Request and response message are required.', 422);
}

if (!(new Staff($pdo))->respond(CRFMiddleware::userId(), $type, $id, $message)) {
    jsonError('Assigned request not found.', 404);
}

jsonResponse(['success' => true, 'message' => 'Response sent successfully.']);
