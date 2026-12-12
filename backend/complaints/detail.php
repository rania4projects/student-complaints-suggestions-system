<?php
/* GET ?id= : one of the student's own complaints, with staff responses and rating. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

CRFMiddleware::requireRole(['student']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    jsonError('Invalid complaint ID.', 422);
}

$studentId = CRFMiddleware::userId();
$complaints = new Complaint($pdo);
$item = $complaints->findOwned($id, $studentId);
if (!$item) {
    jsonError('Complaint not found.', 404);
}

$item['responses'] = (new Response($pdo))->findForRequest(RequestType::COMPLAINT, $id);
$item['rating'] = $complaints->findRating($id, $studentId);

jsonResponse(['success' => true, 'complaint' => $item]);
