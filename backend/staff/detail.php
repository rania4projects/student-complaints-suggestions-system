<?php
/* GET ?type=complaint|suggestion&id= : one assigned request with its responses (Manage Request page). */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['college_staff']);

$type = (string) filter_input(INPUT_GET, 'type');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || !RequestType::isValid($type)) {
    jsonError('Invalid request.', 422);
}

$item = (new Staff($pdo))->findAssigned(CRFMiddleware::userId(), $type, $id);
if (!$item) {
    jsonError('Assigned request not found.', 404);
}

$item['responses'] = (new Response($pdo))->findForRequest($type, $id);

jsonResponse(['success' => true, 'request' => $item]);
