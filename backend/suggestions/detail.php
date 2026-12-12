<?php
/* GET ?id= : one of the student's own suggestions, with staff responses. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    jsonError('Invalid suggestion ID.', 422);
}

$item = (new Suggestion($pdo))->findOwned($id, CRFMiddleware::userId());
if (!$item) {
    jsonError('Suggestion not found.', 404);
}

$item['responses'] = (new Response($pdo))->findForRequest(RequestType::SUGGESTION, $id);

jsonResponse(['success' => true, 'suggestion' => $item]);
