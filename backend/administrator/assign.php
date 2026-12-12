<?php
/*
 * Administrator - requests and assignment.
 * GET  : all requests (All Requests and Assign Requests pages) and the active staff list
 * POST : assign one request to a staff member
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['system_admin']);
$assignment = new Assignment($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse([
        'success' => true,
        'requests' => $assignment->allRequests(),
        'staff' => $assignment->activeStaff(),
    ]);
}

CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$type = (string) ($data['type'] ?? '');
$staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT);

if (!$id || !RequestType::isValid($type) || !$staffId) {
    jsonError('Select a request and staff member.', 422);
}

try {
    $assigned = $assignment->assign($type, $id, $staffId);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
}

if (!$assigned) {
    jsonError('Request not found.', 404);
}

jsonResponse(['success' => true, 'message' => 'Request assigned successfully.']);
