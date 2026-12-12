<?php
/* POST: a student deletes their own complaint while it is still Submitted. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);
CRFMiddleware::checkToken();

$data = readJsonBody();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    jsonError('Invalid complaint ID.', 422);
}

if (!(new Complaint($pdo))->deleteOwned($id, CRFMiddleware::userId())) {
    jsonError('Only your complaints with status Submitted can be deleted.', 409);
}

jsonResponse(['success' => true, 'message' => 'Complaint deleted successfully.']);
